<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use App\Http\Middleware\RoleMiddleware;
use App\Models\StokBarangJadi;
use App\Models\RiwayatStokBarangJadi;
use App\Models\Pesanan;
use App\Models\Pola;
use App\Models\SpesifikasiUkuran;
use App\Models\Aksesoris;
use App\Models\Supplier;

class StokBarangJadiController extends Controller
{
    private function resolveUserId(Request $request): int
    {
        $cookieId = $_COOKIE['bong_garment_user_id'] ?? $request->cookie('bong_garment_user_id');
        if ($cookieId && is_numeric($cookieId)) {
            return (int) $cookieId;
        }
        if (session('auth_user_id')) {
            return (int) session('auth_user_id');
        }
        $legacyCookieId = $_COOKIE['bong_user_id'] ?? $request->cookie('bong_user_id');
        if ($legacyCookieId && is_numeric($legacyCookieId)) {
            return (int) $legacyCookieId;
        }

        return 1;
    }

    public static function getThresholds(): array
    {
        $defaults = [
            'min_stok_jadi' => 20,
            'min_stok_aksesoris' => 500,
        ];

        $path = storage_path('app/stock_thresholds.json');
        if (is_file($path)) {
            $raw = @file_get_contents($path);
            $decoded = $raw ? json_decode($raw, true) : null;
            if (is_array($decoded)) {
                return [
                    'min_stok_jadi' => max(0, (int) ($decoded['min_stok_jadi'] ?? $defaults['min_stok_jadi'])),
                    'min_stok_aksesoris' => max(0, (int) ($decoded['min_stok_aksesoris'] ?? $defaults['min_stok_aksesoris'])),
                ];
            }
        }

        return $defaults;
    }

    public function updateThresholds(Request $request)
    {
        $validated = $request->validate([
            'min_stok_jadi' => 'required|integer|min:0|max:1000000',
            'min_stok_aksesoris' => 'required|integer|min:0|max:1000000',
        ]);

        $thresholds = [
            'min_stok_jadi' => (int) $validated['min_stok_jadi'],
            'min_stok_aksesoris' => (int) $validated['min_stok_aksesoris'],
        ];

        $dir = storage_path('app');
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        file_put_contents($dir . DIRECTORY_SEPARATOR . 'stock_thresholds.json', json_encode($thresholds, JSON_PRETTY_PRINT));

        return response()->json([
            'success' => true,
            'message' => "Batas indikator stok rendah global disimpan: Barang Jadi <= {$thresholds['min_stok_jadi']} Pcs, Aksesoris < {$thresholds['min_stok_aksesoris']} Unit.",
            'data' => $thresholds,
        ]);
    }

    public function index(Request $request)
    {
        $activeRole = RoleMiddleware::resolveActiveRole($request) ?? 'Admin';
        $isOwner = ($activeRole === 'Pemilik');

        $stok = StokBarangJadi::with(['pola', 'spesifikasiUkuran'])
            ->orderBy('tgl_update_terakhir', 'desc')
            ->get();

        $pola = Pola::with(['spesifikasiUkuran', 'detailAksesorisPola.aksesoris'])->get();
        $aksesoris = Aksesoris::with('supplier')->get();
        $suppliers = Supplier::all();
        $thresholds = self::getThresholds();

        $riwayatStok = collect();
        $pendingValidationsCount = 0;
        if (Schema::hasTable('Riwayat_Stok_Barang_Jadi')) {
            $query = RiwayatStokBarangJadi::with(['pola', 'spesifikasiUkuran', 'user', 'validator']);
            if (Schema::hasColumn('Riwayat_Stok_Barang_Jadi', 'status_validasi')) {
                $query->orderByRaw("CASE WHEN status_validasi = 'Menunggu Validasi' THEN 0 ELSE 1 END ASC");
            }
            $riwayatStok = $query
                ->orderBy('tgl_transaksi', 'desc')
                ->orderBy('id_riwayat_stok', 'desc')
                ->limit(100)
                ->get();

            $pendingValidationsCount = $riwayatStok->filter(fn ($r) => $r->isPendingValidation())->count();
        }

        $mitraFromPesanan = Pesanan::whereNotNull('nama_mitra')
            ->where('nama_mitra', '!=', '')
            ->distinct()
            ->pluck('nama_mitra');
        $mitraFromRiwayat = $riwayatStok->pluck('nama_mitra')->filter()->unique();
        $mitraList = $mitraFromPesanan->merge($mitraFromRiwayat)->unique()->values();

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'data' => compact('stok', 'aksesoris', 'pola', 'riwayatStok', 'thresholds', 'isOwner', 'pendingValidationsCount'),
            ]);
        }

        return view('bong.gudang', compact('stok', 'pola', 'aksesoris', 'suppliers', 'riwayatStok', 'mitraList', 'thresholds', 'isOwner', 'pendingValidationsCount'));
    }

    public function adjustStock(Request $request)
    {
        $validated = $request->validate([
            'id_pola' => 'required|integer|exists:Pola,id_pola',
            'id_spesifikasi' => 'required|integer|exists:Spesifikasi_Ukuran,id_spesifikasi',
            'nama_warna' => 'required|string|max:50',
            'delta_pcs' => 'required|integer',
            'alasan_penyesuaian' => 'nullable|string|max:150',
            'nama_mitra' => 'nullable|string|max:100',
            'keterangan' => 'nullable|string|max:255',
        ]);

        $alasan = $validated['alasan_penyesuaian'] ?? 'Transaksi Gudang';
        $namaMitra = !empty($validated['nama_mitra']) ? trim($validated['nama_mitra']) : null;
        $keterangan = !empty($validated['keterangan']) ? trim($validated['keterangan']) : null;
        $userId = $this->resolveUserId($request);

        if (stripos($alasan, 'Mitra') !== false && empty($namaMitra)) {
            return response()->json([
                'success' => false,
                'message' => 'Nama Mitra wajib diisi ketika mencatat pengambilan barang oleh Mitra.',
            ], 422);
        }

        $isBarangRusak = stripos($alasan, 'Rusak') !== false;
        if ($isBarangRusak) {
            if ((int) $validated['delta_pcs'] >= 0) {
                return response()->json([
                    'success' => false,
                    'message' => 'Alasan Barang Rusak hanya berlaku untuk pengeluaran / pengurangan stok gudang.',
                ], 422);
            }

            $qty = abs((int) $validated['delta_pcs']);

            $result = DB::transaction(function () use ($validated, $qty, $alasan, $namaMitra, $keterangan, $userId) {
                $stock = StokBarangJadi::where([
                    'id_pola' => $validated['id_pola'],
                    'id_spesifikasi' => $validated['id_spesifikasi'],
                    'nama_warna' => $validated['nama_warna'],
                ])->lockForUpdate()->first();

                $stokSebelum = (int) ($stock->jumlah_stok_pcs ?? 0);

                $pendingQty = 0;
                if (Schema::hasTable('Riwayat_Stok_Barang_Jadi') && Schema::hasColumn('Riwayat_Stok_Barang_Jadi', 'status_validasi')) {
                    $pendingQty = (int) RiwayatStokBarangJadi::where([
                        'id_pola' => $validated['id_pola'],
                        'id_spesifikasi' => $validated['id_spesifikasi'],
                        'nama_warna' => $validated['nama_warna'],
                        'jenis_transaksi' => 'KELUAR',
                        'status_validasi' => 'Menunggu Validasi',
                    ])->sum('jumlah_pcs');
                }

                if (!$stock || ($stokSebelum - $pendingQty) < $qty) {
                    return [
                        'error' => true,
                        'message' => "Stok barang jadi tidak mencukupi untuk pengajuan Barang Rusak (stok tersedia {$stokSebelum} pcs, sedang menunggu validasi {$pendingQty} pcs).",
                    ];
                }

                $riwayat = RiwayatStokBarangJadi::create([
                    'id_stok' => $stock->id_stok,
                    'id_pola' => $stock->id_pola,
                    'id_spesifikasi' => $stock->id_spesifikasi,
                    'nama_warna' => $stock->nama_warna,
                    'jenis_transaksi' => 'KELUAR',
                    'jumlah_pcs' => $qty,
                    'stok_sebelum' => $stokSebelum,
                    'stok_sesudah' => $stokSebelum,
                    'kategori_alasan' => $alasan,
                    'nama_mitra' => $namaMitra,
                    'keterangan' => $keterangan,
                    'id_user' => $userId,
                    'tgl_transaksi' => now(),
                    'status_validasi' => 'Menunggu Validasi',
                    'id_user_validator' => null,
                    'tgl_validasi' => null,
                ]);

                $stock->load(['pola', 'spesifikasiUkuran']);

                return [
                    'error' => false,
                    'stock' => $stock,
                    'riwayat' => $riwayat,
                    'stok_sebelum' => $stokSebelum,
                ];
            });

            if ($result['error']) {
                return response()->json([
                    'success' => false,
                    'message' => $result['message'],
                ], 422);
            }

            return response()->json([
                'success' => true,
                'pending_validation' => true,
                'message' => "Pengajuan pengeluaran Barang Rusak sebesar {$qty} pcs berhasil dicatat dan menunggu validasi Pemilik. Saldo stok saat ini tetap {$result['stok_sebelum']} pcs hingga divalidasi.",
                'data' => $result['stock'],
                'riwayat' => $result['riwayat'],
            ]);
        }

        $stock = StokBarangJadi::firstOrNew([
            'id_pola' => $validated['id_pola'],
            'id_spesifikasi' => $validated['id_spesifikasi'],
            'nama_warna' => $validated['nama_warna'],
        ]);

        $stokSebelum = (int) ($stock->jumlah_stok_pcs ?? 0);
        $newPcs = $stokSebelum + (int) $validated['delta_pcs'];
        if ($newPcs < 0) {
            return response()->json([
                'success' => false,
                'message' => "Stok barang jadi tidak mencukupi (tersedia {$stokSebelum} pcs, tidak boleh bernilai negatif).",
            ], 422);
        }

        $stock->jumlah_stok_pcs = $newPcs;
        $stock->tgl_update_terakhir = now();
        $stock->save();

        if (Schema::hasTable('Riwayat_Stok_Barang_Jadi')) {
            RiwayatStokBarangJadi::create([
                'id_stok' => $stock->id_stok,
                'id_pola' => $stock->id_pola,
                'id_spesifikasi' => $stock->id_spesifikasi,
                'nama_warna' => $stock->nama_warna,
                'jenis_transaksi' => $validated['delta_pcs'] < 0 ? 'KELUAR' : 'MASUK',
                'jumlah_pcs' => abs((int) $validated['delta_pcs']),
                'stok_sebelum' => $stokSebelum,
                'stok_sesudah' => $newPcs,
                'kategori_alasan' => $alasan,
                'nama_mitra' => $namaMitra,
                'keterangan' => $keterangan,
                'id_user' => $userId,
                'tgl_transaksi' => now(),
                'status_validasi' => 'Disetujui',
            ]);
        }

        $stock->load(['pola', 'spesifikasiUkuran']);

        $mitraInfo = $namaMitra ? " [Mitra: {$namaMitra}]" : '';
        $alasanText = !empty($alasan) ? " ({$alasan}{$mitraInfo})" : '';
        $jenisText = $validated['delta_pcs'] < 0
            ? 'Pengeluaran stok ' . abs($validated['delta_pcs']) . ' pcs'
            : 'Penambahan stok +' . $validated['delta_pcs'] . ' pcs';

        return response()->json([
            'success' => true,
            'message' => "{$jenisText}{$alasanText} berhasil disimpan ke Riwayat_Stok_Barang_Jadi. Sisa stok: {$stock->jumlah_stok_pcs} pcs.",
            'data' => $stock,
        ]);
    }

    public function validateRiwayat(Request $request, $id)
    {
        if (RoleMiddleware::resolveActiveRole($request) !== 'Pemilik') {
            return response()->json([
                'success' => false,
                'message' => 'Akses ditolak. Validasi penghapusan stok Barang Rusak hanya dapat dilakukan oleh Pemilik.',
            ], 403);
        }

        $validatorId = $this->resolveUserId($request);

        $result = DB::transaction(function () use ($id, $validatorId) {
            $riwayat = RiwayatStokBarangJadi::with('pola')->lockForUpdate()->findOrFail($id);

            if (!$riwayat->isPendingValidation()) {
                return [
                    'error' => true,
                    'status' => 422,
                    'message' => "Riwayat transaksi #{$id} sudah diproses sebelumnya dengan status: {$riwayat->status_validasi}.",
                ];
            }

            $stock = null;
            if ($riwayat->id_stok) {
                $stock = StokBarangJadi::where('id_stok', $riwayat->id_stok)->lockForUpdate()->first();
            }
            if (!$stock) {
                $stock = StokBarangJadi::where([
                    'id_pola' => $riwayat->id_pola,
                    'id_spesifikasi' => $riwayat->id_spesifikasi,
                    'nama_warna' => $riwayat->nama_warna,
                ])->lockForUpdate()->first();
            }

            $qty = (int) $riwayat->jumlah_pcs;
            $stokSebelum = $stock ? (int) $stock->jumlah_stok_pcs : 0;

            if (!$stock || $stokSebelum < $qty) {
                return [
                    'error' => true,
                    'status' => 422,
                    'message' => "Validasi gagal: saldo stok saat ini ({$stokSebelum} pcs) tidak mencukupi untuk dikurangi {$qty} pcs.",
                ];
            }

            $stokSesudah = $stokSebelum - $qty;
            $stock->jumlah_stok_pcs = $stokSesudah;
            $stock->tgl_update_terakhir = now();
            $stock->save();

            $riwayat->id_stok = $stock->id_stok;
            $riwayat->stok_sebelum = $stokSebelum;
            $riwayat->stok_sesudah = $stokSesudah;
            $riwayat->status_validasi = 'Disetujui';
            $riwayat->id_user_validator = $validatorId;
            $riwayat->tgl_validasi = now();
            $riwayat->save();

            $polaNama = $riwayat->pola->nama_pola ?? ('Pola #' . $riwayat->id_pola);

            return [
                'error' => false,
                'riwayat' => $riwayat->load(['pola', 'spesifikasiUkuran', 'user', 'validator']),
                'message' => "Validasi Pemilik berhasil! Pengeluaran Barang Rusak sebesar {$qty} pcs ({$polaNama} - {$riwayat->nama_warna}) telah disetujui. Saldo stok diperbarui: {$stokSebelum} -> {$stokSesudah} pcs.",
            ];
        });

        if ($result['error']) {
            return response()->json([
                'success' => false,
                'message' => $result['message'],
            ], $result['status']);
        }

        return response()->json([
            'success' => true,
            'message' => $result['message'],
            'data' => $result['riwayat'],
        ]);
    }

    public function rejectRiwayat(Request $request, $id)
    {
        if (RoleMiddleware::resolveActiveRole($request) !== 'Pemilik') {
            return response()->json([
                'success' => false,
                'message' => 'Akses ditolak. Penolakan pengajuan Barang Rusak hanya dapat dilakukan oleh Pemilik.',
            ], 403);
        }

        $validatorId = $this->resolveUserId($request);
        $alasanPenolakan = trim((string) $request->input('alasan_penolakan', ''));

        $result = DB::transaction(function () use ($id, $validatorId, $alasanPenolakan) {
            $riwayat = RiwayatStokBarangJadi::with('pola')->lockForUpdate()->findOrFail($id);

            if (!$riwayat->isPendingValidation()) {
                return [
                    'error' => true,
                    'status' => 422,
                    'message' => "Riwayat transaksi #{$id} sudah diproses sebelumnya dengan status: {$riwayat->status_validasi}.",
                ];
            }

            if ($alasanPenolakan !== '') {
                $note = '[Ditolak Pemilik: ' . $alasanPenolakan . ']';
                $combined = trim(($riwayat->keterangan ? $riwayat->keterangan . ' ' : '') . $note);
                $riwayat->keterangan = mb_substr($combined, 0, 255);
            }

            $riwayat->status_validasi = 'Ditolak';
            $riwayat->id_user_validator = $validatorId;
            $riwayat->tgl_validasi = now();
            $riwayat->save();

            $polaNama = $riwayat->pola->nama_pola ?? ('Pola #' . $riwayat->id_pola);

            return [
                'error' => false,
                'riwayat' => $riwayat->load(['pola', 'spesifikasiUkuran', 'user', 'validator']),
                'message' => "Pengajuan pengeluaran Barang Rusak #{$riwayat->id_riwayat_stok} ({$polaNama} - {$riwayat->nama_warna}, {$riwayat->jumlah_pcs} pcs) telah ditolak oleh Pemilik. Saldo stok gudang tidak berubah.",
            ];
        });

        if ($result['error']) {
            return response()->json([
                'success' => false,
                'message' => $result['message'],
            ], $result['status']);
        }

        return response()->json([
            'success' => true,
            'message' => $result['message'],
            'data' => $result['riwayat'],
        ]);
    }

    public function update(Request $request, $id)
    {
        $stock = StokBarangJadi::findOrFail($id);

        $validated = $request->validate([
            'id_pola' => 'required|integer|exists:Pola,id_pola',
            'id_spesifikasi' => 'required|integer|exists:Spesifikasi_Ukuran,id_spesifikasi',
            'nama_warna' => 'required|string|max:50',
            'jumlah_stok_pcs' => 'required|integer|min:0',
        ]);

        $stokSebelum = (int) $stock->jumlah_stok_pcs;
        $stokSesudah = (int) $validated['jumlah_stok_pcs'];
        $delta = $stokSesudah - $stokSebelum;

        $stock->update([
            'id_pola' => $validated['id_pola'],
            'id_spesifikasi' => $validated['id_spesifikasi'],
            'nama_warna' => $validated['nama_warna'],
            'jumlah_stok_pcs' => $stokSesudah,
            'tgl_update_terakhir' => now(),
        ]);

        if ($delta !== 0 && Schema::hasTable('Riwayat_Stok_Barang_Jadi')) {
            $userId = $this->resolveUserId($request);
            RiwayatStokBarangJadi::create([
                'id_stok' => $stock->id_stok,
                'id_pola' => $stock->id_pola,
                'id_spesifikasi' => $stock->id_spesifikasi,
                'nama_warna' => $stock->nama_warna,
                'jenis_transaksi' => $delta < 0 ? 'KELUAR' : 'MASUK',
                'jumlah_pcs' => abs($delta),
                'stok_sebelum' => $stokSebelum,
                'stok_sesudah' => $stokSesudah,
                'kategori_alasan' => 'Revisi / Koreksi Data Stok Gudang',
                'nama_mitra' => null,
                'keterangan' => 'Edit langsung pada tabel Stok Barang Jadi',
                'id_user' => $userId,
                'tgl_transaksi' => now(),
                'status_validasi' => 'Disetujui',
            ]);
        }

        $stock->load(['pola', 'spesifikasiUkuran']);

        return response()->json([
            'success' => true,
            'message' => "Data Stok Barang Jadi #{$stock->id_stok} ({$stock->nama_warna}) berhasil diperbarui menjadi {$stock->jumlah_stok_pcs} Pcs.",
            'data' => $stock,
        ]);
    }

    public function destroyRiwayat(Request $request, $id)
    {
        $riwayat = RiwayatStokBarangJadi::with('pola')->findOrFail($id);

        $result = DB::transaction(function () use ($riwayat) {
            $wasApproved = $riwayat->isApproved();
            $statusBefore = $riwayat->status_validasi ?? 'Disetujui';
            $qty = (int) $riwayat->jumlah_pcs;
            $jenis = $riwayat->jenis_transaksi;
            $polaNama = $riwayat->pola->nama_pola ?? ('Pola #' . $riwayat->id_pola);
            $stock = null;

            if ($wasApproved) {
                if ($riwayat->id_stok) {
                    $stock = StokBarangJadi::where('id_stok', $riwayat->id_stok)->lockForUpdate()->first();
                }
                if (!$stock) {
                    $stock = StokBarangJadi::where([
                        'id_pola' => $riwayat->id_pola,
                        'id_spesifikasi' => $riwayat->id_spesifikasi,
                        'nama_warna' => $riwayat->nama_warna,
                    ])->lockForUpdate()->first();
                }

                if ($jenis === 'KELUAR') {
                    if (!$stock) {
                        $stock = StokBarangJadi::create([
                            'id_pola' => $riwayat->id_pola,
                            'id_spesifikasi' => $riwayat->id_spesifikasi,
                            'nama_warna' => $riwayat->nama_warna,
                            'jumlah_stok_pcs' => $qty,
                            'tgl_update_terakhir' => now(),
                        ]);
                    } else {
                        $stock->jumlah_stok_pcs = (int) $stock->jumlah_stok_pcs + $qty;
                        $stock->tgl_update_terakhir = now();
                        $stock->save();
                    }
                } else {
                    if ($stock) {
                        $stock->jumlah_stok_pcs = max(0, (int) $stock->jumlah_stok_pcs - $qty);
                        $stock->tgl_update_terakhir = now();
                        $stock->save();
                    }
                }
            }

            $riwayatId = $riwayat->id_riwayat_stok;
            $riwayat->delete();

            return [
                'id' => $riwayatId,
                'jenis' => $jenis,
                'qty' => $qty,
                'pola' => $polaNama,
                'was_approved' => $wasApproved,
                'status_before' => $statusBefore,
                'new_stock' => $stock ? (int) $stock->jumlah_stok_pcs : null,
            ];
        });

        if (!$result['was_approved']) {
            return response()->json([
                'success' => true,
                'message' => "Pengajuan riwayat #{$result['id']} ({$result['pola']}) berstatus {$result['status_before']} dihapus tanpa mengubah saldo stok.",
            ]);
        }

        $reverseAction = $result['jenis'] === 'KELUAR' ? "+{$result['qty']} pcs dikembalikan" : "-{$result['qty']} pcs dibatalkan";

        return response()->json([
            'success' => true,
            'message' => "Riwayat #{$result['id']} ({$result['pola']}) dihapus dan mutasi {$reverseAction}. Stok saat ini: " . ($result['new_stock'] ?? 0) . " pcs.",
        ]);
    }

    public function destroy($id)
    {
        $stock = StokBarangJadi::with('pola')->findOrFail($id);
        $polaNama = $stock->pola->nama_pola ?? ('Pola #' . $stock->id_pola);
        $warna = $stock->nama_warna;

        DB::transaction(function () use ($stock) {
            if (Schema::hasTable('Riwayat_Stok_Barang_Jadi')) {
                RiwayatStokBarangJadi::where('id_stok', $stock->id_stok)->delete();
            }
            $stock->delete();
        });

        return response()->json([
            'success' => true,
            'message' => "Baris Stok Barang Jadi #{$id} ({$polaNama} - {$warna}) beserta riwayat terkait berhasil dihapus.",
        ]);
    }
}
