@extends('layouts.app')

@section('title', 'Dashboard Analitik Pemilik - Bong Garment')

@section('content')
@php
  $summary = $ownerAnalytics['summary'] ?? [];
  $popular = $ownerAnalytics['popular'] ?? [];
  $distributions = $ownerAnalytics['distributions'] ?? [];

  $topBahan = $popular['bahan'][0] ?? null;
  $topPola = $popular['pola'][0] ?? null;
  $topMitra = $popular['mitra'][0] ?? null;
  $topWarna = $popular['warna'][0] ?? null;

  $maxBahanMetric = max(1, (float) collect($popular['bahan'] ?? [])->max(fn($b) => max((float)$b['kain_terpakai'], (float)$b['total_ukuran_diterima'])));
  $maxPolaOrders = max(1, (int) collect($popular['pola'] ?? [])->max('jumlah_pesanan'));
  $maxMitraOrders = max(1, (int) collect($popular['mitra'] ?? [])->max('jumlah_pesanan'));
  $maxProdukPcs = max(1, (int) collect($popular['produk_terlaris'] ?? [])->max('total_pcs'));
@endphp

<div class="space-y-6">
  <!-- Header & Timeframe Granularity Controls -->
  <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
    <div>
      <div class="flex items-center gap-2">
        <h2 class="text-2xl font-bold text-slate-900 tracking-tight">Dashboard Analitik &amp; Eksekutif Pemilik</h2>
        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-indigo-100 text-indigo-800">Owner View</span>
      </div>
      <p class="text-xs text-slate-500 mt-1">
        Grafik performa pesanan, produksi, mutu QC, bahan &amp; pola terpopuler, serta validasi pengeluaran stok Barang Rusak
        &bull; <span id="active-period-label" class="font-semibold text-indigo-700">{{ $ownerAnalytics['timeseries']['daily_14']['label'] ?? '-' }}</span>
      </p>
    </div>

    <div class="flex flex-wrap items-center gap-2">
      <div class="inline-flex items-center bg-white border border-slate-200 rounded-xl p-1 shadow-sm" role="group" aria-label="Pilih Periode Grafik">
        <button type="button" data-range="daily_14" onclick="switchAnalyticsRange('daily_14')"
          class="range-btn px-3 py-1.5 rounded-lg text-xs font-semibold transition-colors bg-indigo-600 text-white shadow-sm">
          Harian (14H)
        </button>
        <button type="button" data-range="daily_30" onclick="switchAnalyticsRange('daily_30')"
          class="range-btn px-3 py-1.5 rounded-lg text-xs font-semibold transition-colors text-slate-600 hover:bg-slate-100">
          Harian (30H)
        </button>
        <button type="button" data-range="monthly_6" onclick="switchAnalyticsRange('monthly_6')"
          class="range-btn px-3 py-1.5 rounded-lg text-xs font-semibold transition-colors text-slate-600 hover:bg-slate-100">
          Bulanan (6B)
        </button>
        <button type="button" data-range="monthly_12" onclick="switchAnalyticsRange('monthly_12')"
          class="range-btn px-3 py-1.5 rounded-lg text-xs font-semibold transition-colors text-slate-600 hover:bg-slate-100">
          Bulanan (12B)
        </button>
      </div>
    </div>
  </div>

  <!-- Owner Validation Queue Panel: Pending Barang Rusak -->
  @if(count($pendingValidations ?? []) > 0)
  <div id="owner-validation-panel" class="bg-amber-50/90 rounded-xl border-2 border-amber-300 shadow-sm p-5 space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-amber-200 pb-3">
      <div class="flex items-center gap-3">
        <div class="w-9 h-9 rounded-xl bg-amber-500 text-white flex items-center justify-center shadow-sm shrink-0">
          <i data-lucide="shield-alert" class="w-5 h-5"></i>
        </div>
        <div>
          <h3 class="font-bold text-amber-950 text-sm">
            Antrean Validasi Pengeluaran Stok Barang Rusak ({{ count($pendingValidations) }} Pengajuan)
          </h3>
          <p class="text-xs text-amber-800">
            Total <strong class="font-mono">{{ number_format($summary['pending_rusak_pcs'] ?? 0) }} pcs</strong> menunggu persetujuan Pemilik sebelum saldo gudang barang jadi dikurangi.
          </p>
        </div>
      </div>
      <a href="{{ route('stok.index', [], false) }}#riwayat-stok-section" class="px-3 py-1.5 bg-white hover:bg-amber-100 text-amber-900 border border-amber-300 rounded-lg text-xs font-semibold inline-flex items-center gap-1.5 transition-colors">
        <i data-lucide="external-link" class="w-3.5 h-3.5"></i>
        <span>Buka Tabel Riwayat Gudang</span>
      </a>
    </div>

    <div class="overflow-x-auto bg-white rounded-xl border border-amber-200">
      <table class="w-full text-left text-xs">
        <thead>
          <tr class="border-b border-amber-100 bg-amber-50/50 text-amber-900 uppercase font-semibold text-[11px]">
            <th class="py-2.5 px-3">Waktu Pengajuan</th>
            <th class="py-2.5 px-3">Pola / Ukuran / Warna</th>
            <th class="py-2.5 px-3">Jumlah Rusak</th>
            <th class="py-2.5 px-3">Stok Gudang Saat Ini</th>
            <th class="py-2.5 px-3">Keterangan &amp; Pengaju</th>
            <th class="py-2.5 px-3 text-right">Keputusan Pemilik</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
          @foreach($pendingValidations as $pv)
          @php
            $curStock = $pv->stokBarangJadi ? (int) $pv->stokBarangJadi->jumlah_stok_pcs : (int) $pv->stok_sebelum;
            $pvPola = $pv->pola->nama_pola ?? ('Pola #' . $pv->id_pola);
          @endphp
          <tr class="hover:bg-amber-50/40 transition-colors">
            <td class="py-3 px-3 font-mono text-[11px] text-slate-600 whitespace-nowrap">
              {{ $pv->tgl_transaksi ? $pv->tgl_transaksi->format('d/m/Y H:i') : '-' }}
            </td>
            <td class="py-3 px-3">
              <span class="font-bold text-slate-800 block">{{ $pvPola }}</span>
              <span class="text-[11px] text-slate-500">
                Ukuran <strong class="font-mono text-indigo-600">{{ $pv->spesifikasiUkuran->nama_ukuran ?? '-' }}</strong> &bull; {{ $pv->nama_warna }}
              </span>
            </td>
            <td class="py-3 px-3 whitespace-nowrap">
              <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-rose-100 text-rose-700 border border-rose-200 font-mono">
                -{{ number_format($pv->jumlah_pcs) }} pcs
              </span>
            </td>
            <td class="py-3 px-3 font-mono text-[11px] text-slate-700 whitespace-nowrap">
              <strong>{{ number_format($curStock) }} pcs</strong>
              <span class="text-slate-400">&rarr; {{ number_format(max(0, $curStock - $pv->jumlah_pcs)) }} pcs</span>
            </td>
            <td class="py-3 px-3 text-[11px]">
              <span class="font-semibold text-slate-800 block">{{ $pv->kategori_alasan }}</span>
              @if($pv->keterangan)
                <span class="text-slate-600 block">{{ $pv->keterangan }}</span>
              @endif
              <span class="text-[10px] text-slate-400">Diajukan oleh: {{ $pv->user->nama_user ?? 'Petugas Gudang' }}</span>
            </td>
            <td class="py-3 px-3 text-right whitespace-nowrap">
              <div class="inline-flex items-center justify-end gap-1.5">
                <button type="button"
                  data-action="validate-barang-rusak"
                  onclick="ownerValidateRusak({{ $pv->id_riwayat_stok }}, {{ $pv->jumlah_pcs }}, '{{ addslashes($pvPola) }}', '{{ addslashes($pv->nama_warna) }}')"
                  class="px-3 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg text-[11px] font-semibold inline-flex items-center gap-1 shadow-sm transition-colors">
                  <i data-lucide="check-circle" class="w-3.5 h-3.5"></i> Validasi &amp; Potong Stok
                </button>
                <button type="button"
                  data-action="reject-barang-rusak"
                  onclick="ownerRejectRusak({{ $pv->id_riwayat_stok }}, {{ $pv->jumlah_pcs }}, '{{ addslashes($pvPola) }}', '{{ addslashes($pv->nama_warna) }}')"
                  class="px-2.5 py-1.5 bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 rounded-lg text-[11px] font-semibold inline-flex items-center gap-1 transition-colors">
                  <i data-lucide="x-circle" class="w-3.5 h-3.5"></i> Tolak
                </button>
              </div>
            </td>
          </tr>
          @endforeach
        </tbody>
      </table>
    </div>
  </div>
  @else
  <div class="p-3.5 rounded-xl bg-emerald-50 border border-emerald-200 flex flex-wrap items-center justify-between gap-2 text-xs text-emerald-800">
    <div class="flex items-center gap-2 font-medium">
      <i data-lucide="check-circle-2" class="w-4 h-4 text-emerald-600 shrink-0"></i>
      <span><strong>Validasi Barang Rusak Bersih:</strong> Tidak ada pengajuan pengeluaran stok Barang Rusak yang menunggu persetujuan Pemilik saat ini.</span>
    </div>
    <a href="{{ route('stok.index', [], false) }}#riwayat-stok-section" class="text-emerald-700 hover:text-emerald-900 font-semibold underline underline-offset-2">
      Lihat Riwayat Stok Gudang &rarr;
    </a>
  </div>
  @endif

  <!-- Executive KPI Row (4 Cards) -->
  <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-5">
    <div class="bg-white rounded-xl p-5 border border-slate-200 shadow-sm">
      <div class="flex items-center justify-between">
        <span class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">Total Pesanan Produksi</span>
        <div class="w-8 h-8 rounded-lg bg-indigo-50 text-indigo-600 flex items-center justify-center">
          <i data-lucide="clipboard-list" class="w-4 h-4"></i>
        </div>
      </div>
      <div class="mt-2.5 flex items-baseline gap-2">
        <span class="text-3xl font-bold text-slate-900 font-mono">{{ number_format($summary['total_pesanan'] ?? 0) }}</span>
        <span class="text-xs font-medium text-slate-400">order</span>
      </div>
      <p class="text-[11px] text-slate-500 mt-1.5">
        <span class="font-semibold text-indigo-600">{{ number_format($summary['pesanan_aktif'] ?? 0) }} Aktif</span> &bull;
        <span class="font-semibold text-emerald-600">{{ number_format($summary['pesanan_selesai'] ?? 0) }} Selesai</span>
      </p>
    </div>

    <div class="bg-white rounded-xl p-5 border border-slate-200 shadow-sm">
      <div class="flex items-center justify-between">
        <span class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">Output Pemotongan Seri</span>
        <div class="w-8 h-8 rounded-lg bg-violet-50 text-violet-600 flex items-center justify-center">
          <i data-lucide="scissors" class="w-4 h-4"></i>
        </div>
      </div>
      <div class="mt-2.5 flex items-baseline gap-2">
        <span class="text-3xl font-bold text-slate-900 font-mono">{{ number_format($summary['total_lembar_potong'] ?? 0) }}</span>
        <span class="text-xs font-medium text-slate-400">lembar</span>
      </div>
      <p class="text-[11px] text-slate-500 mt-1.5">
        Kain terpakai: <strong class="font-mono text-slate-700">{{ number_format((float)($summary['total_kain_terpakai'] ?? 0), 2) }}</strong> &bull; {{ number_format($summary['total_roll_tersedia'] ?? 0) }} roll siap
      </p>
    </div>

    <div class="bg-white rounded-xl p-5 border border-slate-200 shadow-sm">
      <div class="flex items-center justify-between">
        <span class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">Tingkat Kelolosan QC</span>
        <div class="w-8 h-8 rounded-lg bg-emerald-50 text-emerald-600 flex items-center justify-center">
          <i data-lucide="shield-check" class="w-4 h-4"></i>
        </div>
      </div>
      <div class="mt-2.5 flex items-baseline gap-2">
        <span class="text-3xl font-bold text-emerald-700 font-mono">{{ number_format((float)($summary['pass_rate_pct'] ?? 0), 1) }}%</span>
        <span class="text-xs font-medium text-slate-400">lolos</span>
      </div>
      <p class="text-[11px] text-slate-500 mt-1.5">
        <span class="font-semibold text-emerald-600">{{ number_format($summary['total_qc_lolos'] ?? 0) }} Lolos</span> &bull;
        <span class="font-semibold text-rose-600">{{ number_format($summary['total_qc_cacat'] ?? 0) }} Cacat</span>
      </p>
    </div>

    <div class="bg-white rounded-xl p-5 border border-slate-200 shadow-sm">
      <div class="flex items-center justify-between">
        <span class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">Stok Barang Jadi &amp; Rusak</span>
        <div class="w-8 h-8 rounded-lg bg-blue-50 text-blue-600 flex items-center justify-center">
          <i data-lucide="boxes" class="w-4 h-4"></i>
        </div>
      </div>
      <div class="mt-2.5 flex items-baseline gap-2">
        <span class="text-3xl font-bold text-slate-900 font-mono">{{ number_format($summary['total_stok_jadi_pcs'] ?? 0) }}</span>
        <span class="text-xs font-medium text-slate-400">pcs</span>
      </div>
      <p class="text-[11px] text-slate-500 mt-1.5">
        Distribusi: <strong class="text-slate-700">{{ number_format($summary['total_outbound_pcs'] ?? 0) }} pcs</strong> &bull;
        Rusak: <strong class="text-rose-600">{{ number_format($summary['total_rusak_pcs'] ?? 0) }} pcs</strong>
      </p>
    </div>
  </div>

  <!-- Most Popular Champions Highlight Row -->
  <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
    <div class="bg-gradient-to-br from-indigo-600 to-indigo-700 rounded-xl p-4 text-white shadow-sm">
      <div class="flex items-center justify-between text-[10px] font-bold uppercase tracking-wider text-indigo-200">
        <span>#1 Bahan Kain Terpopuler</span>
        <i data-lucide="award" class="w-4 h-4 text-amber-300"></i>
      </div>
      <div class="mt-2 text-base font-bold truncate" title="{{ $topBahan['nama_kain'] ?? 'Belum ada data' }}">
        {{ $topBahan['nama_kain'] ?? 'Belum ada data' }}
      </div>
      <p class="text-[11px] text-indigo-100 mt-1">
        @if($topBahan)
          Terpakai <strong class="font-mono">{{ number_format((float)$topBahan['kain_terpakai'], 2) }} {{ $topBahan['satuan'] }}</strong> &bull; {{ $topBahan['jumlah_pesanan'] }} pesanan
        @else
          Belum ada catatan pemakaian bahan
        @endif
      </p>
    </div>

    <div class="bg-gradient-to-br from-violet-600 to-purple-700 rounded-xl p-4 text-white shadow-sm">
      <div class="flex items-center justify-between text-[10px] font-bold uppercase tracking-wider text-purple-200">
        <span>#1 Pola / Pesanan Terpopuler</span>
        <i data-lucide="trophy" class="w-4 h-4 text-amber-300"></i>
      </div>
      <div class="mt-2 text-base font-bold truncate" title="{{ $topPola['nama_pola'] ?? 'Belum ada data' }}">
        {{ $topPola ? ($topPola['nama_pola'] . ' (' . $topPola['kode_pola'] . ')') : 'Belum ada data' }}
      </div>
      <p class="text-[11px] text-purple-100 mt-1">
        @if($topPola)
          <strong class="font-mono">{{ $topPola['jumlah_pesanan'] }} pesanan</strong> &bull; {{ number_format($topPola['total_lembar_hasil']) }} lembar potong
        @else
          Belum ada catatan pesanan
        @endif
      </p>
    </div>

    <div class="bg-gradient-to-br from-emerald-600 to-teal-700 rounded-xl p-4 text-white shadow-sm">
      <div class="flex items-center justify-between text-[10px] font-bold uppercase tracking-wider text-emerald-100">
        <span>#1 Mitra / Klien Teraktif</span>
        <i data-lucide="building-2" class="w-4 h-4 text-amber-300"></i>
      </div>
      <div class="mt-2 text-base font-bold truncate" title="{{ $topMitra['nama_mitra'] ?? 'Belum ada data' }}">
        {{ $topMitra['nama_mitra'] ?? 'Belum ada data' }}
      </div>
      <p class="text-[11px] text-emerald-100 mt-1">
        @if($topMitra)
          <strong class="font-mono">{{ $topMitra['jumlah_pesanan'] }} pesanan</strong> &bull; {{ number_format($topMitra['total_pcs_diambil']) }} pcs diambil
        @else
          Belum ada data mitra
        @endif
      </p>
    </div>

    <div class="bg-gradient-to-br from-slate-800 to-slate-900 rounded-xl p-4 text-white shadow-sm">
      <div class="flex items-center justify-between text-[10px] font-bold uppercase tracking-wider text-slate-300">
        <span>#1 Warna Kain Terfavorit</span>
        <i data-lucide="palette" class="w-4 h-4 text-amber-300"></i>
      </div>
      <div class="mt-2 text-base font-bold truncate" title="{{ $topWarna['nama_warna'] ?? 'Belum ada data' }}">
        {{ $topWarna['nama_warna'] ?? 'Belum ada data' }}
      </div>
      <p class="text-[11px] text-slate-300 mt-1">
        @if($topWarna)
          Terpakai <strong class="font-mono">{{ number_format((float)$topWarna['kain_terpakai'], 2) }}</strong> &bull; {{ $topWarna['total_roll'] }} roll diterima
        @else
          Belum ada variasi warna tercatat
        @endif
      </p>
    </div>
  </div>

  <!-- Primary Time-Series Charts (2 Columns) -->
  <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-6">
      <div class="flex items-center justify-between pb-3 border-b border-slate-100 mb-4">
        <div>
          <h3 class="font-bold text-slate-900 text-sm">Tren Pesanan Masuk &amp; Output Pemotongan</h3>
          <p class="text-[11px] text-slate-500">Perbandingan jumlah pesanan masuk (bar) terhadap total lembar hasil potong (garis)</p>
        </div>
        <span class="chart-range-badge px-2.5 py-1 rounded-full text-[10px] font-bold bg-indigo-50 text-indigo-700">Harian 14H</span>
      </div>
      <div class="relative h-64">
        <canvas id="chart-orders-cutting"></canvas>
      </div>
    </div>

    <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-6">
      <div class="flex items-center justify-between pb-3 border-b border-slate-100 mb-4">
        <div>
          <h3 class="font-bold text-slate-900 text-sm">Tren Kualitas QC (Lolos vs Cacat)</h3>
          <p class="text-[11px] text-slate-500">Akumulasi unit lolos inspeksi QC dibandingkan jumlah cacat per periode</p>
        </div>
        <span class="chart-range-badge px-2.5 py-1 rounded-full text-[10px] font-bold bg-indigo-50 text-indigo-700">Harian 14H</span>
      </div>
      <div class="relative h-64">
        <canvas id="chart-qc-trend"></canvas>
      </div>
    </div>
  </div>

  <!-- Secondary Analytics Charts (3 Columns) -->
  <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-6">
      <div class="flex items-center justify-between pb-3 border-b border-slate-100 mb-4">
        <div>
          <h3 class="font-bold text-slate-900 text-sm">Arus Mutasi Stok Barang Jadi</h3>
          <p class="text-[11px] text-slate-500">Stok masuk, distribusi keluar, &amp; barang rusak tervalidasi</p>
        </div>
        <span class="chart-range-badge px-2 py-0.5 rounded-full text-[10px] font-bold bg-indigo-50 text-indigo-700">Harian 14H</span>
      </div>
      <div class="relative h-56">
        <canvas id="chart-stock-flow"></canvas>
      </div>
    </div>

    <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-6">
      <div class="pb-3 border-b border-slate-100 mb-4">
        <h3 class="font-bold text-slate-900 text-sm">Distribusi Sumber Inisiasi Pesanan</h3>
        <p class="text-[11px] text-slate-500">Proporsi Request Mitra, Produk Abadi, &amp; Tren Pasar</p>
      </div>
      <div class="relative h-48">
        <canvas id="chart-sumber-dist"></canvas>
      </div>
      <div class="mt-3 pt-3 border-t border-slate-100 flex flex-wrap gap-1.5">
        @foreach($distributions['status_pesanan'] ?? [] as $st)
          <span class="px-2 py-0.5 rounded-md bg-slate-100 text-slate-700 text-[10px] font-semibold">
            {{ $st['label'] }}: <strong class="font-mono text-indigo-700">{{ $st['count'] }}</strong>
          </span>
        @endforeach
      </div>
    </div>

    <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-6">
      <div class="pb-3 border-b border-slate-100 mb-4">
        <h3 class="font-bold text-slate-900 text-sm">Sebaran Kategori Cacat QC</h3>
        <p class="text-[11px] text-slate-500">Breakdown Cacat Potong, Cacat Jahit, dan Cacat Bahan</p>
      </div>
      <div class="relative h-56">
        <canvas id="chart-defect-dist"></canvas>
      </div>
    </div>
  </div>

  <!-- Detailed "Paling Populer" Leaderboards Grid (2x2) -->
  <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
    <!-- Top 5 Bahan Kain Terpopuler -->
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-6">
      <div class="flex items-center justify-between pb-3 border-b border-slate-100 mb-4">
        <div class="flex items-center gap-2.5">
          <div class="w-8 h-8 rounded-lg bg-indigo-50 text-indigo-600 flex items-center justify-center">
            <i data-lucide="layers" class="w-4 h-4"></i>
          </div>
          <div>
            <h3 class="font-bold text-slate-900 text-sm">Top 5 Bahan Kain Terpopuler</h3>
            <p class="text-[11px] text-slate-500">Berdasarkan konsumsi pemotongan, jumlah pesanan, &amp; volume penerimaan roll</p>
          </div>
        </div>
      </div>
      <div class="space-y-3.5">
        @forelse($popular['bahan'] ?? [] as $idx => $b)
          @php
            $metricVal = max((float)$b['kain_terpakai'], (float)$b['total_ukuran_diterima']);
            $pct = min(100, max(8, round(($metricVal / $maxBahanMetric) * 100)));
          @endphp
          <div>
            <div class="flex items-center justify-between text-xs mb-1">
              <div class="flex items-center gap-2 min-w-0">
                <span class="w-5 h-5 rounded-full {{ $idx === 0 ? 'bg-amber-100 text-amber-800' : 'bg-slate-100 text-slate-600' }} text-[10px] font-bold flex items-center justify-center shrink-0">
                  {{ $idx + 1 }}
                </span>
                <span class="font-semibold text-slate-800 truncate">{{ $b['nama_kain'] }}</span>
              </div>
              <span class="font-mono text-[11px] font-bold text-indigo-700 shrink-0 ml-2">
                {{ number_format((float)$b['kain_terpakai'], 2) }} {{ $b['satuan'] }} terpakai
              </span>
            </div>
            <div class="w-full h-2 bg-slate-100 rounded-full overflow-hidden">
              <div class="h-full bg-indigo-600 rounded-full" style="width: {{ $pct }}%"></div>
            </div>
            <div class="flex items-center justify-between text-[10px] text-slate-400 mt-1">
              <span>Dipakai pada {{ $b['jumlah_pesanan'] }} pesanan</span>
              <span>Total masuk: {{ $b['total_roll_diterima'] }} roll ({{ number_format((float)$b['total_ukuran_diterima'], 2) }} {{ $b['satuan'] }})</span>
            </div>
          </div>
        @empty
          <p class="text-xs text-slate-400 text-center py-6">Belum ada data penerimaan atau pemakaian bahan kain.</p>
        @endforelse
      </div>
    </div>

    <!-- Top 5 Pola & Pesanan Terpopuler -->
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-6">
      <div class="flex items-center justify-between pb-3 border-b border-slate-100 mb-4">
        <div class="flex items-center gap-2.5">
          <div class="w-8 h-8 rounded-lg bg-violet-50 text-violet-600 flex items-center justify-center">
            <i data-lucide="shirt" class="w-4 h-4"></i>
          </div>
          <div>
            <h3 class="font-bold text-slate-900 text-sm">Top 5 Pola &amp; Pesanan Terpopuler</h3>
            <p class="text-[11px] text-slate-500">Model pakaian dengan frekuensi pesanan dan output pemotongan tertinggi</p>
          </div>
        </div>
      </div>
      <div class="space-y-3.5">
        @forelse($popular['pola'] ?? [] as $idx => $pl)
          @php $pct = min(100, max(10, round(($pl['jumlah_pesanan'] / $maxPolaOrders) * 100))); @endphp
          <div>
            <div class="flex items-center justify-between text-xs mb-1">
              <div class="flex items-center gap-2 min-w-0">
                <span class="w-5 h-5 rounded-full {{ $idx === 0 ? 'bg-amber-100 text-amber-800' : 'bg-slate-100 text-slate-600' }} text-[10px] font-bold flex items-center justify-center shrink-0">
                  {{ $idx + 1 }}
                </span>
                <span class="font-semibold text-slate-800 truncate">{{ $pl['nama_pola'] }}</span>
                <span class="px-1.5 py-0.5 rounded bg-slate-100 text-slate-500 font-mono text-[10px]">{{ $pl['kode_pola'] }}</span>
              </div>
              <span class="font-mono text-[11px] font-bold text-violet-700 shrink-0 ml-2">
                {{ $pl['jumlah_pesanan'] }} Pesanan
              </span>
            </div>
            <div class="w-full h-2 bg-slate-100 rounded-full overflow-hidden">
              <div class="h-full bg-violet-600 rounded-full" style="width: {{ $pct }}%"></div>
            </div>
            <div class="flex items-center justify-between text-[10px] text-slate-400 mt-1">
              <span>Kategori: {{ $pl['nama_kategori'] }} &bull; {{ $pl['pesanan_selesai'] }} selesai</span>
              <span>Output potong: {{ number_format($pl['total_lembar_hasil']) }} lembar</span>
            </div>
          </div>
        @empty
          <p class="text-xs text-slate-400 text-center py-6">Belum ada data pesanan tercatat.</p>
        @endforelse
      </div>
    </div>

    <!-- Top 5 Mitra & Klien Teraktif -->
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-6">
      <div class="flex items-center justify-between pb-3 border-b border-slate-100 mb-4">
        <div class="flex items-center gap-2.5">
          <div class="w-8 h-8 rounded-lg bg-emerald-50 text-emerald-600 flex items-center justify-center">
            <i data-lucide="users" class="w-4 h-4"></i>
          </div>
          <div>
            <h3 class="font-bold text-slate-900 text-sm">Top 5 Mitra &amp; Klien Teraktif</h3>
            <p class="text-[11px] text-slate-500">Mitra dengan frekuensi pesanan CMT dan pengambilan barang jadi tertinggi</p>
          </div>
        </div>
      </div>
      <div class="space-y-3.5">
        @forelse($popular['mitra'] ?? [] as $idx => $mt)
          @php $pct = min(100, max(10, round(($mt['jumlah_pesanan'] / $maxMitraOrders) * 100))); @endphp
          <div>
            <div class="flex items-center justify-between text-xs mb-1">
              <div class="flex items-center gap-2 min-w-0">
                <span class="w-5 h-5 rounded-full {{ $idx === 0 ? 'bg-amber-100 text-amber-800' : 'bg-slate-100 text-slate-600' }} text-[10px] font-bold flex items-center justify-center shrink-0">
                  {{ $idx + 1 }}
                </span>
                <span class="font-semibold text-slate-800 truncate">{{ $mt['nama_mitra'] }}</span>
              </div>
              <span class="font-mono text-[11px] font-bold text-emerald-700 shrink-0 ml-2">
                {{ $mt['jumlah_pesanan'] }} Pesanan
              </span>
            </div>
            <div class="w-full h-2 bg-slate-100 rounded-full overflow-hidden">
              <div class="h-full bg-emerald-600 rounded-full" style="width: {{ $pct }}%"></div>
            </div>
            <div class="flex items-center justify-between text-[10px] text-slate-400 mt-1">
              <span>Pengambilan barang jadi (disetujui)</span>
              <span class="font-mono font-semibold text-slate-600">{{ number_format($mt['total_pcs_diambil']) }} pcs</span>
            </div>
          </div>
        @empty
          <p class="text-xs text-slate-400 text-center py-6">Belum ada data mitra tercatat.</p>
        @endforelse
      </div>
    </div>

    <!-- Top 5 Produk Barang Jadi Paling Laris + Ringkasan Barang Rusak -->
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-6 flex flex-col justify-between">
      <div>
        <div class="flex items-center justify-between pb-3 border-b border-slate-100 mb-4">
          <div class="flex items-center gap-2.5">
            <div class="w-8 h-8 rounded-lg bg-blue-50 text-blue-600 flex items-center justify-center">
              <i data-lucide="trending-up" class="w-4 h-4"></i>
            </div>
            <div>
              <h3 class="font-bold text-slate-900 text-sm">Top 5 Produk Barang Jadi Terlaris (Outbound)</h3>
              <p class="text-[11px] text-slate-500">Produk jadi dengan distribusi penjualan / serah terima Mitra tertinggi (di luar Barang Rusak)</p>
            </div>
          </div>
        </div>
        <div class="space-y-3.5">
          @forelse($popular['produk_terlaris'] ?? [] as $idx => $pr)
            @php $pct = min(100, max(10, round(($pr['total_pcs'] / $maxProdukPcs) * 100))); @endphp
            <div>
              <div class="flex items-center justify-between text-xs mb-1">
                <div class="flex items-center gap-2 min-w-0">
                  <span class="w-5 h-5 rounded-full {{ $idx === 0 ? 'bg-amber-100 text-amber-800' : 'bg-slate-100 text-slate-600' }} text-[10px] font-bold flex items-center justify-center shrink-0">
                    {{ $idx + 1 }}
                  </span>
                  <span class="font-semibold text-slate-800 truncate">{{ $pr['nama_pola'] }}</span>
                  <span class="text-[10px] text-slate-500 shrink-0">({{ $pr['nama_ukuran'] }} &bull; {{ $pr['nama_warna'] }})</span>
                </div>
                <span class="font-mono text-[11px] font-bold text-blue-700 shrink-0 ml-2">
                  {{ number_format($pr['total_pcs']) }} pcs
                </span>
              </div>
              <div class="w-full h-2 bg-slate-100 rounded-full overflow-hidden">
                <div class="h-full bg-blue-600 rounded-full" style="width: {{ $pct }}%"></div>
              </div>
              <div class="text-[10px] text-slate-400 mt-1">
                {{ $pr['jumlah_transaksi'] }} transaksi outbound tercatat
              </div>
            </div>
          @empty
            <p class="text-xs text-slate-400 text-center py-6">Belum ada transaksi distribusi outbound barang jadi.</p>
          @endforelse
        </div>
      </div>

      <div class="mt-5 pt-3 border-t border-slate-100 flex items-center justify-between text-xs bg-rose-50/60 rounded-lg px-3 py-2.5 border border-rose-100">
        <div class="flex items-center gap-2 text-rose-800">
          <i data-lucide="package-x" class="w-4 h-4 text-rose-600 shrink-0"></i>
          <span>Total Barang Rusak Tervalidasi Pemilik</span>
        </div>
        <span class="font-mono font-bold text-rose-700">
          {{ number_format($summary['total_rusak_pcs'] ?? 0) }} pcs ({{ $summary['total_rusak_trx'] ?? 0 }} trx)
        </span>
      </div>
    </div>
  </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>
<script>
  const ownerAnalyticsData = @json($ownerAnalytics);
  const ownerCsrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

  const rangeTitles = {
    daily_14: 'Harian 14H',
    daily_30: 'Harian 30H',
    monthly_6: 'Bulanan 6B',
    monthly_12: 'Bulanan 12B'
  };

  let chartOrdersCutting = null;
  let chartQcTrend = null;
  let chartStockFlow = null;

  function renderTimeSeriesCharts(rangeKey) {
    const ts = ownerAnalyticsData.timeseries?.[rangeKey] || ownerAnalyticsData.timeseries?.daily_14;
    if (!ts || typeof Chart === 'undefined') return;

    const periodLabelEl = document.getElementById('active-period-label');
    if (periodLabelEl) periodLabelEl.textContent = ts.label || '-';

    document.querySelectorAll('.chart-range-badge').forEach(function (el) {
      el.textContent = rangeTitles[rangeKey] || rangeKey;
    });

    document.querySelectorAll('.range-btn').forEach(function (btn) {
      const active = btn.getAttribute('data-range') === rangeKey;
      btn.className = active
        ? 'range-btn px-3 py-1.5 rounded-lg text-xs font-semibold transition-colors bg-indigo-600 text-white shadow-sm'
        : 'range-btn px-3 py-1.5 rounded-lg text-xs font-semibold transition-colors text-slate-600 hover:bg-slate-100';
    });

    // 1. Orders & Cutting Output Combo Chart
    if (chartOrdersCutting) chartOrdersCutting.destroy();
    const ctx1 = document.getElementById('chart-orders-cutting');
    if (ctx1) {
      chartOrdersCutting = new Chart(ctx1, {
        data: {
          labels: ts.labels,
          datasets: [
            {
              type: 'bar',
              label: 'Pesanan Masuk (Order)',
              data: ts.pesanan_count,
              backgroundColor: 'rgba(79, 70, 229, 0.78)',
              borderRadius: 5,
              yAxisID: 'yOrders',
              order: 2
            },
            {
              type: 'line',
              label: 'Output Pemotongan (Lembar)',
              data: ts.lembar_potong,
              borderColor: '#7c3aed',
              backgroundColor: 'rgba(124, 58, 237, 0.14)',
              borderWidth: 2.5,
              tension: 0.3,
              fill: true,
              pointRadius: 3,
              yAxisID: 'ySheets',
              order: 1
            }
          ]
        },
        options: {
          responsive: true,
          maintainAspectRatio: false,
          interaction: { mode: 'index', intersect: false },
          plugins: {
            legend: { position: 'bottom', labels: { boxWidth: 12, font: { size: 11 } } }
          },
          scales: {
            yOrders: {
              type: 'linear',
              position: 'left',
              beginAtZero: true,
              ticks: { precision: 0, font: { size: 10 } },
              title: { display: true, text: 'Pesanan', font: { size: 10 } }
            },
            ySheets: {
              type: 'linear',
              position: 'right',
              beginAtZero: true,
              grid: { drawOnChartArea: false },
              ticks: { precision: 0, font: { size: 10 } },
              title: { display: true, text: 'Lembar Potong', font: { size: 10 } }
            },
            x: { ticks: { font: { size: 10 } } }
          }
        }
      });
    }

    // 2. QC Trend Chart (Lolos vs Cacat)
    if (chartQcTrend) chartQcTrend.destroy();
    const ctx2 = document.getElementById('chart-qc-trend');
    if (ctx2) {
      chartQcTrend = new Chart(ctx2, {
        type: 'bar',
        data: {
          labels: ts.labels,
          datasets: [
            {
              label: 'Lolos QC (Pcs)',
              data: ts.qc_lolos,
              backgroundColor: 'rgba(16, 185, 129, 0.82)',
              borderRadius: 5
            },
            {
              label: 'Cacat QC (Pcs)',
              data: ts.qc_cacat,
              backgroundColor: 'rgba(244, 63, 94, 0.85)',
              borderRadius: 5
            }
          ]
        },
        options: {
          responsive: true,
          maintainAspectRatio: false,
          interaction: { mode: 'index', intersect: false },
          plugins: {
            legend: { position: 'bottom', labels: { boxWidth: 12, font: { size: 11 } } }
          },
          scales: {
            y: { beginAtZero: true, ticks: { precision: 0, font: { size: 10 } } },
            x: { ticks: { font: { size: 10 } } }
          }
        }
      });
    }

    // 3. Stock Flow Chart (Inbound vs Outbound Distribusi vs Barang Rusak)
    if (chartStockFlow) chartStockFlow.destroy();
    const ctx3 = document.getElementById('chart-stock-flow');
    if (ctx3) {
      chartStockFlow = new Chart(ctx3, {
        type: 'bar',
        data: {
          labels: ts.labels,
          datasets: [
            {
              label: 'Stok Masuk (Pcs)',
              data: ts.stok_masuk,
              backgroundColor: 'rgba(16, 185, 129, 0.78)',
              borderRadius: 4
            },
            {
              label: 'Keluar / Distribusi (Pcs)',
              data: ts.stok_keluar,
              backgroundColor: 'rgba(59, 130, 246, 0.80)',
              borderRadius: 4
            },
            {
              label: 'Barang Rusak Tervalidasi (Pcs)',
              data: ts.barang_rusak,
              backgroundColor: 'rgba(244, 63, 94, 0.85)',
              borderRadius: 4
            }
          ]
        },
        options: {
          responsive: true,
          maintainAspectRatio: false,
          interaction: { mode: 'index', intersect: false },
          plugins: {
            legend: { position: 'bottom', labels: { boxWidth: 10, font: { size: 10 } } }
          },
          scales: {
            y: { beginAtZero: true, ticks: { precision: 0, font: { size: 10 } } },
            x: { ticks: { font: { size: 10 } } }
          }
        }
      });
    }
  }

  function renderDistributionCharts() {
    if (typeof Chart === 'undefined') return;

    // 4. Sumber Inisiasi Doughnut
    const sumberList = ownerAnalyticsData.distributions?.sumber_inisiasi || [];
    const ctx4 = document.getElementById('chart-sumber-dist');
    if (ctx4) {
      new Chart(ctx4, {
        type: 'doughnut',
        data: {
          labels: sumberList.map(s => s.label),
          datasets: [{
            data: sumberList.map(s => s.count),
            backgroundColor: ['#4f46e5', '#10b981', '#f59e0b', '#8b5cf6', '#06b6d4'],
            borderWidth: 2,
            borderColor: '#ffffff'
          }]
        },
        options: {
          responsive: true,
          maintainAspectRatio: false,
          cutout: '62%',
          plugins: {
            legend: { position: 'bottom', labels: { boxWidth: 10, font: { size: 10 } } }
          }
        }
      });
    }

    // 5. Defect Categories Horizontal Bar
    const defectList = ownerAnalyticsData.distributions?.defect_categories || [];
    const ctx5 = document.getElementById('chart-defect-dist');
    if (ctx5) {
      new Chart(ctx5, {
        type: 'bar',
        data: {
          labels: defectList.map(d => d.label),
          datasets: [{
            label: 'Total Cacat (Pcs)',
            data: defectList.map(d => d.count),
            backgroundColor: ['#f97316', '#ef4444', '#eab308'],
            borderRadius: 6
          }]
        },
        options: {
          indexAxis: 'y',
          responsive: true,
          maintainAspectRatio: false,
          plugins: {
            legend: { display: false }
          },
          scales: {
            x: { beginAtZero: true, ticks: { precision: 0, font: { size: 10 } } },
            y: { ticks: { font: { size: 11, weight: '600' } } }
          }
        }
      });
    }
  }

  window.switchAnalyticsRange = function (rangeKey) {
    renderTimeSeriesCharts(rangeKey);
  };

  window.ownerValidateRusak = function (id, qty, pola, warna) {
    if (!confirm(`Validasi pengeluaran Barang Rusak #${id} (${pola} · ${warna}) sebesar -${qty} pcs?\nSaldo stok barang jadi akan langsung dikurangi setelah Anda menyetujui.`)) return;

    fetch('/stok/riwayat/' + id + '/validate', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'Accept': 'application/json',
        'X-CSRF-TOKEN': ownerCsrfToken
      }
    })
    .then(res => res.json())
    .then(data => {
      if (data.success) {
        alert(data.message || 'Validasi Pemilik berhasil dan saldo stok telah dikurangi.');
        window.location.reload();
      } else {
        alert('Gagal memvalidasi pengeluaran Barang Rusak: ' + (data.message || 'Terjadi kesalahan'));
      }
    })
    .catch(err => {
      console.error(err);
      alert('Terjadi kesalahan saat memvalidasi pengeluaran Barang Rusak.');
    });
  };

  window.ownerRejectRusak = function (id, qty, pola, warna) {
    const alasan = prompt(`Tolak pengajuan pengeluaran Barang Rusak #${id} (${pola} · ${warna}, ${qty} pcs)?\nMasukkan catatan penolakan (opsional):`, '');
    if (alasan === null) return;

    fetch('/stok/riwayat/' + id + '/reject', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'Accept': 'application/json',
        'X-CSRF-TOKEN': ownerCsrfToken
      },
      body: JSON.stringify({ alasan_penolakan: alasan.trim() })
    })
    .then(res => res.json())
    .then(data => {
      if (data.success) {
        alert(data.message || 'Pengajuan Barang Rusak telah ditolak.');
        window.location.reload();
      } else {
        alert('Gagal menolak pengajuan: ' + (data.message || 'Terjadi kesalahan'));
      }
    })
    .catch(err => {
      console.error(err);
      alert('Terjadi kesalahan saat menolak pengajuan Barang Rusak.');
    });
  };

  document.addEventListener('DOMContentLoaded', function () {
    renderTimeSeriesCharts('daily_14');
    renderDistributionCharts();
  });
</script>
@endpush
