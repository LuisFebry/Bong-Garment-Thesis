<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Carbon\Carbon;
use App\Http\Middleware\RoleMiddleware;
use App\Models\Pesanan;
use App\Models\PenerimaanBahan;
use App\Models\DetailBahanWarna;
use App\Models\DetailRollBahan;
use App\Models\PemotonganSeri;
use App\Models\DetailPemotonganWarna;
use App\Models\Qc;
use App\Models\StokBarangJadi;
use App\Models\RiwayatStokBarangJadi;
use App\Models\Aksesoris;
use App\Models\SumberInisiasi;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $thresholds = StokBarangJadiController::getThresholds();
        $kpi = [
            'total_pesanan_aktif' => Pesanan::whereNotIn('status_pesanan', ['Selesai', 'Dibatalkan'])->count(),
            'total_roll_tersedia' => DetailRollBahan::where('status_roll', 'Tersedia')->count(),
            'total_potong_seri' => PemotonganSeri::count(),
            'total_stok_jadi_pcs' => (int) StokBarangJadi::sum('jumlah_stok_pcs'),
            'total_qc_need_rework' => Qc::where('status_qc', 'Need Rework')->count(),
            'total_aksesoris_low' => Aksesoris::where('stok', '<', $thresholds['min_stok_aksesoris'])->count(),
        ];

        // EDF Cutter Queue
        $edfQueue = Pesanan::with(['pola', 'sumberInisiasi'])
            ->whereIn('status_pesanan', ['Antrean', 'Pemotongan'])
            ->orderByRaw('COALESCE(deadline_terbaru, deadline_awal) ASC')
            ->take(5)
            ->get();

        $recentQc = Qc::with('pesanan')
            ->orderBy('tgl_pemeriksaan', 'desc')
            ->take(5)
            ->get();

        $activeRole = RoleMiddleware::resolveActiveRole($request) ?? 'Admin';

        if ($activeRole === 'Pemilik') {
            $pendingValidations = $this->getPendingDamagedValidations();
            $ownerAnalytics = $this->buildOwnerAnalytics($pendingValidations);

            if ($request->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'data' => compact('kpi', 'edfQueue', 'recentQc', 'ownerAnalytics', 'pendingValidations'),
                ]);
            }

            return view('bong.dashboard_pemilik', compact('kpi', 'edfQueue', 'recentQc', 'ownerAnalytics', 'pendingValidations'));
        }

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'data' => compact('kpi', 'edfQueue', 'recentQc'),
            ]);
        }

        return view('bong.dashboard', compact('kpi', 'edfQueue', 'recentQc'));
    }

    private function getPendingDamagedValidations()
    {
        if (
            !Schema::hasTable('Riwayat_Stok_Barang_Jadi')
            || !Schema::hasColumn('Riwayat_Stok_Barang_Jadi', 'status_validasi')
        ) {
            return collect();
        }

        return RiwayatStokBarangJadi::with(['pola', 'spesifikasiUkuran', 'user', 'stokBarangJadi'])
            ->where('status_validasi', 'Menunggu Validasi')
            ->orderBy('tgl_transaksi', 'desc')
            ->orderBy('id_riwayat_stok', 'desc')
            ->get();
    }

    private function buildOwnerAnalytics($pendingValidations): array
    {
        $hasRiwayat = Schema::hasTable('Riwayat_Stok_Barang_Jadi');

        $pesananAll = Pesanan::with(['pola.kategori', 'sumberInisiasi', 'penerimaanBahan', 'pemotonganSeri'])->get();
        $pemotonganAll = PemotonganSeri::all();
        $potongWarnaAll = DetailPemotonganWarna::with(['detailBahanWarna.penerimaanBahan'])->get();
        $bahanWarnaAll = DetailBahanWarna::with(['penerimaanBahan'])->get();
        $qcAll = Qc::all();
        $riwayatAll = $hasRiwayat
            ? RiwayatStokBarangJadi::with(['pola', 'spesifikasiUkuran'])->get()
            : collect();

        // Determine dynamic anchor date so charts always cover real activity even on historical/seeded data
        $maxDates = collect([
            $pesananAll->max('tgl_order'),
            $pemotonganAll->max('tgl_potong'),
            $qcAll->max('tgl_pemeriksaan'),
            $riwayatAll->max('tgl_transaksi'),
            PenerimaanBahan::max('tgl_nota'),
        ])->filter()->map(fn ($d) => Carbon::parse($d)->startOfDay());

        $today = Carbon::today('Asia/Jakarta');
        $latestActivity = $maxDates->isNotEmpty() ? $maxDates->max() : $today;
        $anchorDate = $latestActivity->diffInDays($today, false) <= 14
            ? ($latestActivity->gt($today) ? $latestActivity : $today)
            : $latestActivity;

        // Approved stock ledger entries only
        $approvedRiwayat = $riwayatAll->filter(fn ($r) => ($r->status_validasi ?? 'Disetujui') === 'Disetujui');
        $approvedKeluar = $approvedRiwayat->where('jenis_transaksi', 'KELUAR');
        $approvedRusak = $approvedKeluar->filter(fn ($r) => stripos((string) $r->kategori_alasan, 'Rusak') !== false);
        $approvedDistribusi = $approvedKeluar->filter(fn ($r) => stripos((string) $r->kategori_alasan, 'Rusak') === false);

        // Executive KPI Summary
        $totalOrders = $pesananAll->count();
        $ordersAktif = $pesananAll->whereNotIn('status_pesanan', ['Selesai', 'Dibatalkan'])->count();
        $ordersSelesai = $pesananAll->where('status_pesanan', 'Selesai')->count();

        $totalLembarPotong = (int) $pemotonganAll->sum('total_lembar_hasil');
        $totalKainTerpakai = round((float) $potongWarnaAll->sum('kain_terpakai'), 2);
        $totalRollTersedia = DetailRollBahan::where('status_roll', 'Tersedia')->count();
        $totalRollTerpakai = DetailRollBahan::whereIn('status_roll', ['Dipotong', 'Habis'])->count();

        $totalQcDiperiksa = (int) $qcAll->sum('jumlah_diperiksa');
        $totalQcLolos = (int) $qcAll->sum('jumlah_lolos');
        $totalQcCacat = (int) $qcAll->sum('jumlah_cacat');
        $passRatePct = $totalQcDiperiksa > 0 ? round(($totalQcLolos / $totalQcDiperiksa) * 100, 1) : 0.0;

        $summary = [
            'total_pesanan' => $totalOrders,
            'pesanan_aktif' => $ordersAktif,
            'pesanan_selesai' => $ordersSelesai,
            'total_lembar_potong' => $totalLembarPotong,
            'total_kain_terpakai' => $totalKainTerpakai,
            'total_roll_tersedia' => $totalRollTersedia,
            'total_roll_terpakai' => $totalRollTerpakai,
            'total_qc_diperiksa' => $totalQcDiperiksa,
            'total_qc_lolos' => $totalQcLolos,
            'total_qc_cacat' => $totalQcCacat,
            'pass_rate_pct' => $passRatePct,
            'total_stok_jadi_pcs' => (int) StokBarangJadi::sum('jumlah_stok_pcs'),
            'total_outbound_pcs' => (int) $approvedDistribusi->sum('jumlah_pcs'),
            'total_rusak_pcs' => (int) $approvedRusak->sum('jumlah_pcs'),
            'total_rusak_trx' => $approvedRusak->count(),
            'pending_rusak_count' => $pendingValidations->count(),
            'pending_rusak_pcs' => (int) $pendingValidations->sum('jumlah_pcs'),
        ];

        // Pre-index records by day (Y-m-d) and month (Y-m)
        $pesananByDay = [];
        $pesananByMonth = [];
        foreach ($pesananAll as $ord) {
            if (!$ord->tgl_order) {
                continue;
            }
            $dt = Carbon::parse($ord->tgl_order);
            $dKey = $dt->format('Y-m-d');
            $mKey = $dt->format('Y-m');
            $pesananByDay[$dKey] = ($pesananByDay[$dKey] ?? 0) + 1;
            $pesananByMonth[$mKey] = ($pesananByMonth[$mKey] ?? 0) + 1;
        }

        $potongByDay = [];
        $potongByMonth = [];
        foreach ($pemotonganAll as $ps) {
            if (!$ps->tgl_potong) {
                continue;
            }
            $dt = Carbon::parse($ps->tgl_potong);
            $dKey = $dt->format('Y-m-d');
            $mKey = $dt->format('Y-m');
            $potongByDay[$dKey] = ($potongByDay[$dKey] ?? 0) + (int) $ps->total_lembar_hasil;
            $potongByMonth[$mKey] = ($potongByMonth[$mKey] ?? 0) + (int) $ps->total_lembar_hasil;
        }

        $qcLolosByDay = [];
        $qcCacatByDay = [];
        $qcLolosByMonth = [];
        $qcCacatByMonth = [];
        foreach ($qcAll as $q) {
            if (!$q->tgl_pemeriksaan) {
                continue;
            }
            $dt = Carbon::parse($q->tgl_pemeriksaan);
            $dKey = $dt->format('Y-m-d');
            $mKey = $dt->format('Y-m');
            $qcLolosByDay[$dKey] = ($qcLolosByDay[$dKey] ?? 0) + (int) $q->jumlah_lolos;
            $qcCacatByDay[$dKey] = ($qcCacatByDay[$dKey] ?? 0) + (int) $q->jumlah_cacat;
            $qcLolosByMonth[$mKey] = ($qcLolosByMonth[$mKey] ?? 0) + (int) $q->jumlah_lolos;
            $qcCacatByMonth[$mKey] = ($qcCacatByMonth[$mKey] ?? 0) + (int) $q->jumlah_cacat;
        }

        $stokMasukByDay = [];
        $stokKeluarByDay = [];
        $rusakByDay = [];
        $stokMasukByMonth = [];
        $stokKeluarByMonth = [];
        $rusakByMonth = [];
        foreach ($approvedRiwayat as $rw) {
            if (!$rw->tgl_transaksi) {
                continue;
            }
            $dt = Carbon::parse($rw->tgl_transaksi);
            $dKey = $dt->format('Y-m-d');
            $mKey = $dt->format('Y-m');
            $pcs = (int) $rw->jumlah_pcs;
            if ($rw->jenis_transaksi === 'MASUK') {
                $stokMasukByDay[$dKey] = ($stokMasukByDay[$dKey] ?? 0) + $pcs;
                $stokMasukByMonth[$mKey] = ($stokMasukByMonth[$mKey] ?? 0) + $pcs;
            } elseif (stripos((string) $rw->kategori_alasan, 'Rusak') !== false) {
                $rusakByDay[$dKey] = ($rusakByDay[$dKey] ?? 0) + $pcs;
                $rusakByMonth[$mKey] = ($rusakByMonth[$mKey] ?? 0) + $pcs;
            } else {
                $stokKeluarByDay[$dKey] = ($stokKeluarByDay[$dKey] ?? 0) + $pcs;
                $stokKeluarByMonth[$mKey] = ($stokKeluarByMonth[$mKey] ?? 0) + $pcs;
            }
        }

        $buildDailyWindow = function (int $days) use (
            $anchorDate,
            $pesananByDay,
            $potongByDay,
            $qcLolosByDay,
            $qcCacatByDay,
            $stokMasukByDay,
            $stokKeluarByDay,
            $rusakByDay
        ): array {
            $start = $anchorDate->copy()->subDays($days - 1);
            $labels = [];
            $pesananSeries = [];
            $potongSeries = [];
            $qcLolosSeries = [];
            $qcCacatSeries = [];
            $masukSeries = [];
            $keluarSeries = [];
            $rusakSeries = [];

            for ($i = 0; $i < $days; $i++) {
                $cursor = $start->copy()->addDays($i);
                $k = $cursor->format('Y-m-d');
                $labels[] = $cursor->locale('id')->translatedFormat('d M');
                $pesananSeries[] = $pesananByDay[$k] ?? 0;
                $potongSeries[] = $potongByDay[$k] ?? 0;
                $qcLolosSeries[] = $qcLolosByDay[$k] ?? 0;
                $qcCacatSeries[] = $qcCacatByDay[$k] ?? 0;
                $masukSeries[] = $stokMasukByDay[$k] ?? 0;
                $keluarSeries[] = $stokKeluarByDay[$k] ?? 0;
                $rusakSeries[] = $rusakByDay[$k] ?? 0;
            }

            return [
                'label' => $start->locale('id')->translatedFormat('d M Y') . ' – ' . $anchorDate->locale('id')->translatedFormat('d M Y'),
                'labels' => $labels,
                'pesanan_count' => $pesananSeries,
                'lembar_potong' => $potongSeries,
                'qc_lolos' => $qcLolosSeries,
                'qc_cacat' => $qcCacatSeries,
                'stok_masuk' => $masukSeries,
                'stok_keluar' => $keluarSeries,
                'barang_rusak' => $rusakSeries,
            ];
        };

        $buildMonthlyWindow = function (int $months) use (
            $anchorDate,
            $pesananByMonth,
            $potongByMonth,
            $qcLolosByMonth,
            $qcCacatByMonth,
            $stokMasukByMonth,
            $stokKeluarByMonth,
            $rusakByMonth
        ): array {
            $endMonth = $anchorDate->copy()->startOfMonth();
            $startMonth = $endMonth->copy()->subMonths($months - 1);
            $labels = [];
            $pesananSeries = [];
            $potongSeries = [];
            $qcLolosSeries = [];
            $qcCacatSeries = [];
            $masukSeries = [];
            $keluarSeries = [];
            $rusakSeries = [];

            for ($i = 0; $i < $months; $i++) {
                $cursor = $startMonth->copy()->addMonths($i);
                $k = $cursor->format('Y-m');
                $labels[] = $cursor->locale('id')->translatedFormat('M Y');
                $pesananSeries[] = $pesananByMonth[$k] ?? 0;
                $potongSeries[] = $potongByMonth[$k] ?? 0;
                $qcLolosSeries[] = $qcLolosByMonth[$k] ?? 0;
                $qcCacatSeries[] = $qcCacatByMonth[$k] ?? 0;
                $masukSeries[] = $stokMasukByMonth[$k] ?? 0;
                $keluarSeries[] = $stokKeluarByMonth[$k] ?? 0;
                $rusakSeries[] = $rusakByMonth[$k] ?? 0;
            }

            return [
                'label' => $startMonth->locale('id')->translatedFormat('M Y') . ' – ' . $endMonth->locale('id')->translatedFormat('M Y'),
                'labels' => $labels,
                'pesanan_count' => $pesananSeries,
                'lembar_potong' => $potongSeries,
                'qc_lolos' => $qcLolosSeries,
                'qc_cacat' => $qcCacatSeries,
                'stok_masuk' => $masukSeries,
                'stok_keluar' => $keluarSeries,
                'barang_rusak' => $rusakSeries,
            ];
        };

        $timeseries = [
            'daily_14' => $buildDailyWindow(14),
            'daily_30' => $buildDailyWindow(30),
            'monthly_6' => $buildMonthlyWindow(6),
            'monthly_12' => $buildMonthlyWindow(12),
        ];

        // Distributions
        $sumberCounts = [];
        foreach (SumberInisiasi::all() as $s) {
            $sumberCounts[$s->nama_sumber] = 0;
        }
        foreach ($pesananAll as $ord) {
            $sName = $ord->sumberInisiasi->nama_sumber ?? 'Lainnya';
            $sumberCounts[$sName] = ($sumberCounts[$sName] ?? 0) + 1;
        }
        $sumberDist = [];
        foreach ($sumberCounts as $label => $cnt) {
            $sumberDist[] = ['label' => $label, 'count' => $cnt];
        }

        $statusLabels = ['Antrean', 'Pemotongan', 'Dalam QC', 'Jahit', 'Finishing', 'Selesai', 'Dibatalkan'];
        $statusDist = [];
        foreach ($statusLabels as $st) {
            $cnt = $pesananAll->where('status_pesanan', $st)->count();
            if ($cnt > 0 || in_array($st, ['Antrean', 'Pemotongan', 'Dalam QC', 'Selesai'], true)) {
                $statusDist[] = ['label' => $st, 'count' => $cnt];
            }
        }

        $defectCategories = [
            ['label' => 'Cacat Potong', 'count' => (int) $qcAll->where('jenis_cacat', 'Cacat Potong')->sum('jumlah_cacat')],
            ['label' => 'Cacat Jahit', 'count' => (int) $qcAll->where('jenis_cacat', 'Cacat Jahit')->sum('jumlah_cacat')],
            ['label' => 'Cacat Bahan', 'count' => (int) $qcAll->where('jenis_cacat', 'Cacat Bahan')->sum('jumlah_cacat')],
        ];

        // Popular 1: Bahan Kain Terpopuler (by kain_terpakai, order usage, and received volume)
        $bahanMap = [];
        foreach ($bahanWarnaAll as $bw) {
            $namaKain = trim((string) ($bw->penerimaanBahan->nama_kain ?? ''));
            if ($namaKain === '') {
                continue;
            }
            if (!isset($bahanMap[$namaKain])) {
                $bahanMap[$namaKain] = [
                    'nama_kain' => $namaKain,
                    'kain_terpakai' => 0.0,
                    'jumlah_pesanan' => 0,
                    'total_roll_diterima' => 0,
                    'total_ukuran_diterima' => 0.0,
                    'satuan' => $bw->satuan_ukur ?: 'Kg',
                ];
            }
            $bahanMap[$namaKain]['total_roll_diterima'] += (int) $bw->total_roll;
            $bahanMap[$namaKain]['total_ukuran_diterima'] = round($bahanMap[$namaKain]['total_ukuran_diterima'] + (float) $bw->total_ukuran, 2);
        }
        foreach ($potongWarnaAll as $pw) {
            $namaKain = trim((string) ($pw->detailBahanWarna?->penerimaanBahan?->nama_kain ?? ''));
            if ($namaKain === '') {
                continue;
            }
            if (!isset($bahanMap[$namaKain])) {
                $bahanMap[$namaKain] = [
                    'nama_kain' => $namaKain,
                    'kain_terpakai' => 0.0,
                    'jumlah_pesanan' => 0,
                    'total_roll_diterima' => 0,
                    'total_ukuran_diterima' => 0.0,
                    'satuan' => $pw->detailBahanWarna?->satuan_ukur ?: 'Kg',
                ];
            }
            $bahanMap[$namaKain]['kain_terpakai'] = round($bahanMap[$namaKain]['kain_terpakai'] + (float) $pw->kain_terpakai, 2);
        }
        foreach ($pesananAll as $ord) {
            $namaKain = trim((string) ($ord->penerimaanBahan?->nama_kain ?? ''));
            if ($namaKain === '') {
                continue;
            }
            if (!isset($bahanMap[$namaKain])) {
                $bahanMap[$namaKain] = [
                    'nama_kain' => $namaKain,
                    'kain_terpakai' => 0.0,
                    'jumlah_pesanan' => 0,
                    'total_roll_diterima' => 0,
                    'total_ukuran_diterima' => 0.0,
                    'satuan' => 'Kg',
                ];
            }
            $bahanMap[$namaKain]['jumlah_pesanan']++;
        }
        $popularBahan = collect($bahanMap)
            ->sort(function ($a, $b) {
                return ($b['kain_terpakai'] <=> $a['kain_terpakai'])
                    ?: ($b['jumlah_pesanan'] <=> $a['jumlah_pesanan'])
                    ?: ($b['total_ukuran_diterima'] <=> $a['total_ukuran_diterima']);
            })
            ->take(5)
            ->values()
            ->all();

        // Popular 2: Pola & Pesanan Terpopuler
        $polaMap = [];
        foreach ($pesananAll as $ord) {
            $idPola = (int) $ord->id_pola;
            if (!isset($polaMap[$idPola])) {
                $polaMap[$idPola] = [
                    'id_pola' => $idPola,
                    'kode_pola' => $ord->pola->kode_pola ?? ('#' . $idPola),
                    'nama_pola' => $ord->pola->nama_pola ?? $ord->jenis_pesanan,
                    'nama_kategori' => $ord->pola?->kategori?->nama_kategori ?? 'Umum',
                    'jumlah_pesanan' => 0,
                    'pesanan_selesai' => 0,
                    'total_lembar_hasil' => 0,
                ];
            }
            $polaMap[$idPola]['jumlah_pesanan']++;
            if ($ord->status_pesanan === 'Selesai') {
                $polaMap[$idPola]['pesanan_selesai']++;
            }
            foreach ($ord->pemotonganSeri ?? [] as $ps) {
                $polaMap[$idPola]['total_lembar_hasil'] += (int) $ps->total_lembar_hasil;
            }
        }
        $popularPola = collect($polaMap)
            ->sort(function ($a, $b) {
                return ($b['jumlah_pesanan'] <=> $a['jumlah_pesanan'])
                    ?: ($b['total_lembar_hasil'] <=> $a['total_lembar_hasil']);
            })
            ->take(5)
            ->values()
            ->all();

        // Popular 3: Mitra / Klien Teraktif
        $mitraMap = [];
        foreach ($pesananAll as $ord) {
            $mName = trim((string) ($ord->nama_mitra ?? ''));
            if ($mName === '') {
                $mName = 'Internal (Produk Abadi / Tren)';
            }
            if (!isset($mitraMap[$mName])) {
                $mitraMap[$mName] = [
                    'nama_mitra' => $mName,
                    'jumlah_pesanan' => 0,
                    'total_pcs_diambil' => 0,
                ];
            }
            $mitraMap[$mName]['jumlah_pesanan']++;
        }
        foreach ($approvedDistribusi as $rw) {
            $mName = trim((string) ($rw->nama_mitra ?? ''));
            if ($mName === '') {
                continue;
            }
            if (!isset($mitraMap[$mName])) {
                $mitraMap[$mName] = [
                    'nama_mitra' => $mName,
                    'jumlah_pesanan' => 0,
                    'total_pcs_diambil' => 0,
                ];
            }
            $mitraMap[$mName]['total_pcs_diambil'] += (int) $rw->jumlah_pcs;
        }
        $popularMitra = collect($mitraMap)
            ->sort(function ($a, $b) {
                return ($b['jumlah_pesanan'] <=> $a['jumlah_pesanan'])
                    ?: ($b['total_pcs_diambil'] <=> $a['total_pcs_diambil']);
            })
            ->take(5)
            ->values()
            ->all();

        // Popular 4: Variasi Warna Kain Terfavorit
        $warnaMap = [];
        foreach ($bahanWarnaAll as $bw) {
            $wName = trim((string) $bw->nama_warna);
            if ($wName === '') {
                continue;
            }
            if (!isset($warnaMap[$wName])) {
                $warnaMap[$wName] = [
                    'nama_warna' => $wName,
                    'total_roll' => 0,
                    'kain_terpakai' => 0.0,
                    'total_lembar' => 0,
                ];
            }
            $warnaMap[$wName]['total_roll'] += (int) $bw->total_roll;
        }
        foreach ($potongWarnaAll as $pw) {
            $wName = trim((string) ($pw->detailBahanWarna?->nama_warna ?? ''));
            if ($wName === '') {
                continue;
            }
            if (!isset($warnaMap[$wName])) {
                $warnaMap[$wName] = [
                    'nama_warna' => $wName,
                    'total_roll' => 0,
                    'kain_terpakai' => 0.0,
                    'total_lembar' => 0,
                ];
            }
            $warnaMap[$wName]['kain_terpakai'] = round($warnaMap[$wName]['kain_terpakai'] + (float) $pw->kain_terpakai, 2);
            $warnaMap[$wName]['total_lembar'] += (int) $pw->total_lembar_direncanakan;
        }
        $popularWarna = collect($warnaMap)
            ->sort(function ($a, $b) {
                return ($b['kain_terpakai'] <=> $a['kain_terpakai'])
                    ?: ($b['total_roll'] <=> $a['total_roll']);
            })
            ->take(5)
            ->values()
            ->all();

        // Popular 5: Produk Barang Jadi Paling Laris (Distribusi / Terjual / Diambil Mitra, non-Rusak)
        $produkMap = [];
        foreach ($approvedDistribusi as $rw) {
            $polaNama = $rw->pola->nama_pola ?? ('Pola #' . $rw->id_pola);
            $ukuranNama = $rw->spesifikasiUkuran->nama_ukuran ?? '-';
            $warnaNama = $rw->nama_warna ?: '-';
            $key = $rw->id_pola . '|' . $ukuranNama . '|' . $warnaNama;
            if (!isset($produkMap[$key])) {
                $produkMap[$key] = [
                    'nama_pola' => $polaNama,
                    'nama_ukuran' => $ukuranNama,
                    'nama_warna' => $warnaNama,
                    'total_pcs' => 0,
                    'jumlah_transaksi' => 0,
                ];
            }
            $produkMap[$key]['total_pcs'] += (int) $rw->jumlah_pcs;
            $produkMap[$key]['jumlah_transaksi']++;
        }
        $popularProduk = collect($produkMap)
            ->sort(fn ($a, $b) => $b['total_pcs'] <=> $a['total_pcs'])
            ->take(5)
            ->values()
            ->all();

        return [
            'anchor_date' => $anchorDate->toDateString(),
            'summary' => $summary,
            'timeseries' => $timeseries,
            'distributions' => [
                'sumber_inisiasi' => $sumberDist,
                'status_pesanan' => $statusDist,
                'defect_categories' => $defectCategories,
            ],
            'popular' => [
                'bahan' => $popularBahan,
                'pola' => $popularPola,
                'mitra' => $popularMitra,
                'warna' => $popularWarna,
                'produk_terlaris' => $popularProduk,
            ],
        ];
    }
}
