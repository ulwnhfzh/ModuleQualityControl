@extends('layouts.app')

@section('content')
<style>
    .dash { display: flex; flex-direction: column; gap: 20px; padding-bottom: 32px; width: 100%; }
    .dash-hero {
        border-radius: 16px; padding: 24px; color: #ffffff;
        background: linear-gradient(135deg, #1e3a8a 0%, #2563eb 60%, #38bdf8 100%);
        display: flex; flex-wrap: wrap; gap: 16px; align-items: center; justify-content: space-between;
        box-shadow: 0 10px 25px rgba(30, 58, 138, .18);
    }
    .dash-hero small { display: block; font-size: 12px; letter-spacing: .14em; text-transform: uppercase; opacity: .85; font-weight: 600; }
    .dash-hero h1 { margin: 4px 0 0; font-size: 28px; font-weight: 700; }
    .dash-hero p { margin: 4px 0 0; font-size: 14px; opacity: .9; }
    .dash-hero select {
        background: #ffffff; color: #0f172a; border: 1px solid #cbd5e1; border-radius: 10px;
        padding: 8px 12px; font-size: 14px; font-weight: 600; min-width: 110px;
    }
    .dash-month-filter { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; padding: 14px 16px; border: 1px solid #e2e8f0; border-radius: 12px; background: #fff; }
    .dash-month-filter-label { margin-right: 4px; color: #475569; font-size: 12px; font-weight: 700; }
    .dash-month-button { display: inline-flex; min-width: 48px; justify-content: center; padding: 7px 10px; border: 1px solid #cbd5e1; border-radius: 8px; background: #fff; color: #475569; font-size: 12px; font-weight: 600; text-decoration: none; transition: .15s ease; }
    .dash-month-button:hover { border-color: #93c5fd; background: #eff6ff; }
    .dash-month-button.active { border-color: #2563eb; background: #2563eb; color: #fff; }
    .dash-section-heading { margin: 0 0 -8px; }
    .dash-section-heading h2 { margin: 0; color: #0f172a; font-size: 16px; font-weight: 700; }
    .dash-section-heading p { margin: 4px 0 0; color: #64748b; font-size: 12px; line-height: 1.5; }
    .dash-kpi-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(min(100%, 190px), 1fr)); gap: 14px; }
    .dash-kpi-card { min-width: 0; padding: 16px 18px; border: 1px solid #e2e8f0; border-left: 4px solid var(--kpi-color); border-radius: 12px; background: #fff; box-shadow: 0 1px 2px rgba(15, 23, 42, .05); }
    .dash-kpi-card span { display: block; color: #64748b; font-size: 11px; font-weight: 700; letter-spacing: .04em; text-transform: uppercase; }
    .dash-kpi-card strong { display: block; margin-top: 7px; color: var(--kpi-color); font-size: 30px; font-weight: 800; line-height: 1.1; }
    .dash-kpi-card small { display: block; margin-top: 5px; color: #94a3b8; font-size: 11px; line-height: 1.4; }
    .dash-kpi-detail-toggle { margin-top: 10px; padding: 0; border: 0; background: transparent; color: #2563eb; font: inherit; font-size: 11px; font-weight: 700; cursor: pointer; }
    .dash-kpi-detail-toggle:hover { text-decoration: underline; }
    .calibration-detail { padding: 16px; }
    .calibration-detail-filters { display: flex; flex-wrap: wrap; gap: 10px; margin-top: 14px; }
    .calibration-detail-filters label { display: grid; gap: 5px; color: #64748b; font-size: 11px; font-weight: 700; }
    .calibration-detail-filters select { min-width: 180px; padding: 8px 10px; border: 1px solid #cbd5e1; border-radius: 8px; background: #fff; color: #0f172a; font: inherit; font-size: 12px; }
    .calibration-detail-table-wrap { overflow-x: auto; margin-top: 12px; }
    .calibration-detail .dash-table { min-width: 680px; }
    .dash-chart-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(min(100%, 320px), 1fr)); gap: 16px; }
    .dash-chart-card { min-width: 0; min-height: 320px; padding: 18px; border: 1px solid #e2e8f0; border-radius: 14px; background: #fff; box-shadow: 0 1px 2px rgba(15, 23, 42, .05); }
    .dash-chart-card h3 { margin: 0; color: #0f172a; font-size: 14px; font-weight: 700; }
    .dash-chart-card p { margin: 4px 0 12px; color: #64748b; font-size: 11px; line-height: 1.4; }
    .dash-chart-canvas { position: relative; height: 250px; width: 100%; }
    .dash-chart-empty { display: flex; min-height: 190px; align-items: center; justify-content: center; padding: 20px; border: 1px dashed #cbd5e1; border-radius: 10px; background: #f8fafc; color: #64748b; font-size: 12px; line-height: 1.5; text-align: center; }
    .dash-advanced summary { color: #1d4ed8; font-size: 13px; font-weight: 700; cursor: pointer; }
    .dash-advanced[open] summary { margin-bottom: 16px; }

    .dash-expiry-grid {
        display: grid; grid-template-columns: repeat(auto-fit, minmax(min(100%, 210px), 1fr));
        gap: 16px; align-items: stretch; width: 100%;
    }
    .dash-expiry-card {
        min-width: 0; background: #ffffff; border: 1px solid #e2e8f0; border-left: 4px solid #e11d48;
        border-radius: 12px; padding: 16px 18px; display: flex; flex-direction: column;
        box-shadow: 0 1px 2px rgba(15, 23, 42, .05);
        font: inherit; color: inherit; text-align: left; cursor: pointer; width: 100%;
        transition: transform .15s ease, box-shadow .15s ease;
    }
    .dash-expiry-card:hover { transform: translateY(-2px); box-shadow: 0 6px 16px rgba(15, 23, 42, .08); }
    .dash-expiry-card.aktif { box-shadow: 0 0 0 2px #e11d48; }
    .dash-expiry-card > span { display: block; }
    .dash-expiry-card .title {
        min-height: 28px; margin-bottom: 10px; color: #475569; font-size: 11px; font-weight: 700;
        letter-spacing: .6px; text-transform: uppercase;
    }
    .dash-expiry-card .num { color: #e11d48; font-size: 34px; font-weight: 800; line-height: 1; }
    .dash-expiry-card .desc { margin: 6px 0 0; color: #64748b; font-size: 12px; line-height: 1.4; }
    .dash-summary-grid {
        display: grid; grid-template-columns: repeat(auto-fit, minmax(min(100%, 280px), 1fr));
        gap: 16px; align-items: stretch; width: 100%;
    }
    .dash-summary-card {
        min-width: 0; background: #ffffff; border: 1px solid #e2e8f0; border-left: 4px solid var(--card-color);
        border-radius: 12px; padding: 16px 18px; display: flex; flex-direction: column;
        box-shadow: 0 1px 2px rgba(15, 23, 42, .05);
    }
    .dash-summary-card .title {
        margin-bottom: 8px; color: #334155; font-size: 13px; font-weight: 700;
    }
    .dash-summary-card .big { color: var(--card-color); font-size: 34px; font-weight: 800; line-height: 1; }
    .dash-summary-card .desc { margin: 6px 0 12px; color: #64748b; font-size: 12px; line-height: 1.45; }
    .dash-summary-card .items { border-top: 1px solid #f1f5f9; padding-top: 4px; }
    .dash-summary-card .item {
        display: flex; justify-content: space-between; align-items: baseline; gap: 8px;
        padding: 7px 0; border-bottom: 1px dashed #e2e8f0; font-size: 13px;
    }
    .dash-summary-card .item:last-child { border-bottom: none; }
    .dash-summary-card .item span { color: #334155; }
    .dash-summary-card .item span small { display: block; color: #94a3b8; font-size: 11px; }
    .dash-summary-card .item b { color: var(--card-color); font-size: 16px; font-weight: 800; white-space: nowrap; }
    .dash-summary-card .item b.na { color: #94a3b8; font-size: 11px; font-weight: 600; }
    .dash-summary-card .section-label {
        margin: 14px 0 2px; color: #94a3b8; font-size: 11px; font-weight: 700;
        letter-spacing: .4px; text-transform: uppercase;
    }
    .dash-summary-card .note {
        margin-top: 10px; padding: 7px 9px; border: 1px solid #fde68a; border-radius: 8px;
        background: #fffbeb; color: #92400e; font-size: 11px; line-height: 1.4;
    }
    .dash-summary-card .source { margin-top: 12px; color: #94a3b8; font-size: 10px; line-height: 1.4; }
    .status-summary-item { padding: 9px 0; border-bottom: 1px solid #f1f5f9; }
    .status-summary-item:last-child { border-bottom: 0; }
    .status-summary-item > strong { display: block; margin-bottom: 6px; color: #475569; font-size: 11px; font-weight: 700; }
    .status-summary-counts { display: flex; flex-wrap: wrap; gap: 7px; }
    .status-summary-counts span { display: inline-flex; gap: 4px; align-items: center; padding: 4px 7px; border-radius: 6px; font-size: 11px; }
    .status-summary-counts .ok { color: #047857; background: #ecfdf5; }
    .status-summary-counts .ng { color: #be123c; background: #fff1f2; }
    .dash-split { display: grid; grid-template-columns: minmax(0, 2fr) minmax(0, 1fr); gap: 16px; }
    .dash-panel {
        background: #ffffff; border: 1px solid #e2e8f0; border-radius: 14px; padding: 20px;
        box-shadow: 0 1px 2px rgba(15, 23, 42, .05);
    }
    .dash-panel h2 { margin: 0; font-size: 17px; font-weight: 700; color: #0f172a; }
    .dash-panel .desc { margin: 4px 0 0; font-size: 13px; color: #64748b; }
    .dash-head { display: flex; flex-wrap: wrap; gap: 12px; justify-content: space-between; align-items: flex-start; }
    .dash-head select {
        border: 1px solid #cbd5e1; border-radius: 10px; padding: 8px 12px; font-size: 14px;
        font-weight: 600; color: #0f172a; background: #ffffff; min-width: 240px;
    }
    .legend { display: flex; flex-wrap: wrap; gap: 14px; align-items: center; font-size: 12px; color: #475569; margin-top: 12px; }
    .legend i { display: inline-block; width: 12px; height: 12px; border-radius: 3px; margin-right: 6px; vertical-align: -1px; }
    .legend b { color: #0f172a; }
    .chart-box { position: relative; height: 320px; margin-top: 8px; }
    .chart-empty {
        position: absolute; inset: 0; display: none; align-items: center; justify-content: center;
        color: #64748b; font-size: 14px;
    }

    .top-item { margin-top: 14px; }
    .top-row { display: flex; justify-content: space-between; font-size: 13px; color: #0f172a; font-weight: 600; }
    .top-row span:last-child { color: #64748b; font-weight: 500; }
    .bar-track { height: 8px; background: #e2e8f0; border-radius: 999px; margin-top: 6px; overflow: hidden; }
    .bar-fill { height: 8px; border-radius: 999px; background: linear-gradient(90deg, #38bdf8, #2563eb); }

    .dash-table { width: 100%; border-collapse: collapse; font-size: 13px; }
    .dash-table th {
        text-align: left; font-size: 11px; letter-spacing: .06em; text-transform: uppercase;
        color: #64748b; padding: 10px 8px; border-bottom: 2px solid #e2e8f0;
    }
    .dash-table td { padding: 11px 8px; border-bottom: 1px solid #f1f5f9; vertical-align: middle; }
    .dash-table .nama { font-weight: 700; color: #0f172a; }
    .dash-table .sub { display: block; font-size: 11px; color: #94a3b8; font-weight: 500; }
    .pill { display: inline-block; padding: 3px 10px; border-radius: 999px; font-size: 12px; font-weight: 700; }
    .pill-rose { background: #ffe4e6; color: #be123c; }
    .pill-amber { background: #fef3c7; color: #b45309; }
    .link { font-size: 13px; font-weight: 600; color: #2563eb; text-decoration: none; }
    .link:hover { text-decoration: underline; }
    .empty { text-align: center; padding: 28px 8px; color: #64748b; font-size: 14px; }

    .act { list-style: none; margin: 0; padding: 0; }
    .act li { display: flex; justify-content: space-between; gap: 12px; padding: 10px 0; border-bottom: 1px solid #f1f5f9; font-size: 13px; }
    .act li:last-child { border-bottom: none; }
    .act .waktu { color: #94a3b8; font-size: 12px; white-space: nowrap; }

    @media (max-width: 1100px) {
        .dash-split { grid-template-columns: 1fr; }
    }
    @media (max-width: 720px) {
        .dash-hero h1 { font-size: 22px; }
    }
    /* Compact, consistent dashboard layout across desktop and mobile. */
    .dash { gap: 14px; padding-bottom: 24px; }
    .dash-hero { padding: 18px 22px; border-radius: 12px; }
    .dash-kpi-grid { grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 12px; }
    .dash-kpi-card { padding: 14px 16px; }
    .dash-summary-grid { grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 12px; }
    .dash-expiry-grid { grid-template-columns: repeat(5, minmax(0, 1fr)); gap: 12px; }
    .dash-chart-grid { grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 12px; }
    .dash-chart-card { min-height: 290px; padding: 15px; border-radius: 12px; }
    .dash-chart-canvas { height: 220px; }
    .dash-panel { padding: 16px; border-radius: 12px; }
    .dash-split { grid-template-columns: minmax(0, 1.7fr) minmax(260px, .8fr); gap: 14px; }
    .dash-head select { min-width: 200px; }
    @media (max-width: 1100px) {
        .dash-expiry-grid { grid-template-columns: repeat(3, minmax(0, 1fr)); }
        .dash-kpi-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .dash-summary-grid, .dash-chart-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .dash-split { grid-template-columns: 1fr; }
    }
    @media (max-width: 640px) {
        .dash { gap: 12px; }
        .dash-hero { padding: 16px; }
        .dash-hero h1 { font-size: 22px; }
        .dash-kpi-grid, .dash-summary-grid, .dash-chart-grid, .dash-expiry-grid { grid-template-columns: 1fr; }
        .dash-chart-card { min-height: 250px; }
        .dash-chart-canvas { height: 190px; }
        .dash-head select { width: 100%; min-width: 0; }
    }
</style>

<div class="dash">

    {{-- HEADER --}}
    <div class="dash-hero">
        <div>
            <small>Quality Control</small>
            <h1>Dashboard</h1>
            <p>Ringkasan pemeriksaan, jadwal jatuh tempo, dan kualitas data tahun {{ $tahun }}.</p>
        </div>
        <form method="GET" action="{{ route('dashboard') }}">
            @if($bulan)<input type="hidden" name="bulan" value="{{ $bulan }}">@endif
            <label for="tahunSelect" style="display:none">Tahun laporan</label>
            <select id="tahunSelect" name="tahun" onchange="this.form.submit()">
                @for($y = date('Y'); $y >= date('Y') - 12; $y--)
                    <option value="{{ $y }}" {{ $tahun == $y ? 'selected' : '' }}>{{ $y }}</option>
                @endfor
            </select>
        </form>
    </div>

    @php($namaBulan = ['', 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'])
    <nav class="dash-month-filter" aria-label="Filter bulan Dashboard">
        <span class="dash-month-filter-label">Tampilkan bulan</span>
        <a class="dash-month-button {{ $bulan === null ? 'active' : '' }}" href="{{ route('dashboard', ['tahun' => $tahun]) }}" @if($bulan === null) aria-current="page" @endif>Semua</a>
        @foreach(array_slice($namaBulan, 1, null, true) as $nomorBulan => $labelBulan)
            <a class="dash-month-button {{ (int) $bulan === $nomorBulan ? 'active' : '' }}" href="{{ route('dashboard', ['tahun' => $tahun, 'bulan' => $nomorBulan]) }}" @if((int) $bulan === $nomorBulan) aria-current="page" @endif>{{ $labelBulan }}</a>
        @endforeach
    </nav>

    <div class="dash-kpi-grid" aria-label="Ringkasan utama Dashboard">
        <article class="dash-kpi-card" style="--kpi-color:#2563eb">
            <span>Jadwal Verifikasi</span>
            <strong>{{ number_format($dashboard_kpi['jadwal_verifikasi'], 0, ',', '.') }}</strong>
            <small>{{ $bulan ? 'Jatuh tempo ' . $namaBulan[$bulan] . ' ' . $tahun : 'Jatuh tempo sepanjang ' . $tahun }}</small>
        </article>
        <article class="dash-kpi-card" style="--kpi-color:#059669">
            <span>Jadwal Kalibrasi</span>
            <strong>{{ number_format($dashboard_kpi['jadwal_kalibrasi'], 0, ',', '.') }}</strong>
            <small>{{ $bulan ? 'Jatuh tempo ' . $namaBulan[$bulan] . ' ' . $tahun : 'Jatuh tempo sepanjang ' . $tahun }}</small>
            <button type="button" class="dash-kpi-detail-toggle" id="kalibrasiDetailToggle" aria-expanded="false" aria-controls="kalibrasiDetail">Lihat rincian jadwal</button>
        </article>
        <article class="dash-kpi-card" style="--kpi-color:#e11d48">
            <span>Jatuh Tempo</span>
            <strong>{{ number_format($dashboard_kpi['jatuh_tempo'], 0, ',', '.') }}</strong>
            <small>{{ $bulan ? 'Dalam pengingat pada ' . $namaBulan[$bulan] . ' ' . $tahun : 'Dalam batas pengingat tahun ' . $tahun }}</small>
        </article>
        <article class="dash-kpi-card" style="--kpi-color:#7c3aed">
            <span>Data NG · {{ $bulan ? $namaBulan[$bulan] : 'Semua bulan' }}</span>
            <strong>{{ number_format($dashboard_kpi['ng'], 0, ',', '.') }}</strong>
            <small>Baris List Up NG</small>
        </article>
    </div>

    <section class="dash-panel calibration-detail" id="kalibrasiDetail" hidden>
        <div class="dash-head">
            <div>
                <h2>Rincian jadwal kalibrasi</h2>
                <p class="desc">Daftar tanggal kalibrasi berikutnya untuk {{ $bulan ? $namaBulan[$bulan] . ' ' . $tahun : 'tahun ' . $tahun }}.</p>
            </div>
            <button type="button" class="link" id="kalibrasiDetailClose" style="background:none; border:0; cursor:pointer;">Tutup</button>
        </div>
        <div class="calibration-detail-filters">
            <label>Perusahaan
                <select id="kalibrasiFilterPerusahaan">
                    <option value="">Semua perusahaan</option>
                    @foreach($jadwal_kalibrasi_perusahaan as $perusahaan)
                        <option value="{{ mb_strtolower($perusahaan) }}">{{ $perusahaan }}</option>
                    @endforeach
                </select>
            </label>
            <label>Jenis kalibrasi
                <select id="kalibrasiFilterJenis">
                    <option value="">Semua jenis</option>
                    @foreach($jadwal_kalibrasi_jenis as $jenis)
                        <option value="{{ mb_strtolower($jenis) }}">{{ $jenis }}</option>
                    @endforeach
                </select>
            </label>
        </div>
        <div class="calibration-detail-table-wrap">
            <table class="dash-table">
                <thead><tr><th>Tanggal</th><th>Jenis</th><th>Perusahaan</th><th>Nama alat</th><th>Shop</th><th>Periode</th></tr></thead>
                <tbody id="kalibrasiDetailRows">
                    @forelse($jadwal_kalibrasi_daftar as $item)
                        <tr data-company="{{ mb_strtolower($item['perusahaan']) }}" data-type="{{ mb_strtolower($item['jenis']) }}">
                            <td>{{ $item['tanggal'] }}</td><td>{{ $item['jenis'] }}</td><td>{{ $item['perusahaan'] }}</td>
                            <td>{{ $item['alat'] }}</td><td>{{ $item['shop'] }}</td><td>{{ $item['periode'] ?: '—' }}</td>
                        </tr>
                    @empty
                        <tr class="calibration-empty"><td colspan="6" class="empty">Tidak ada jadwal kalibrasi untuk filter ini.</td></tr>
                    @endforelse
                    @if(count($jadwal_kalibrasi_daftar))
                        <tr class="calibration-empty" hidden><td colspan="6" class="empty">Tidak ada jadwal yang cocok dengan filter.</td></tr>
                    @endif
                </tbody>
            </table>
        </div>
    </section>

    {{-- RINGKASAN KALIBRASI, VERIFIKASI, DAN PENCAPAIAN --}}
    <div class="dash-section-heading">
        <h2>Ringkasan pemeriksaan{{ $bulan ? ' · ' . $namaBulan[$bulan] : ' tahunan' }}</h2>
        <p>{{ $bulan ? 'Rincian kalibrasi, verifikasi, dan hasil pemeriksaan pada ' . $namaBulan[$bulan] . ' ' . $tahun . '.' : 'Rincian kalibrasi, verifikasi, dan hasil pemeriksaan sepanjang ' . $tahun . '.' }}</p>
    </div>
    <div class="dash-summary-grid">
        <article class="dash-summary-card" style="--card-color:#059669">
            <div class="title">Kalibrasi Internal</div>
            <div class="big">{{ number_format($ringkasan['kalibrasi']['total'], 0, ',', '.') }}</div>
            <div class="desc">{{ $bulan ? 'Jumlah kalibrasi pada ' . $namaBulan[$bulan] . ' ' . $tahun . '.' : 'Jumlah kalibrasi sepanjang ' . $tahun . '.' }}</div>
            <div class="items">
                @forelse($ringkasan['kalibrasi']['perusahaan'] as $perusahaan)
                    <div class="item"><span>{{ $perusahaan['nama'] }}</span><b>{{ number_format($perusahaan['nilai'], 0, ',', '.') }}</b></div>
                @empty
                    <div class="item"><span>Belum ada data</span><b>0</b></div>
                @endforelse
            </div>
        </article>

        <article class="dash-summary-card" style="--card-color:#d97706">
            <div class="title">Verifikasi</div>
            <div class="big">{{ number_format($ringkasan['verifikasi']['total'], 0, ',', '.') }}</div>
            <div class="desc">{{ $bulan ? 'Jumlah unit yang diverifikasi pada ' . $namaBulan[$bulan] . ' ' . $tahun . '.' : 'Jumlah unit yang diverifikasi sepanjang ' . $tahun . '.' }}</div>
            <div class="section-label">Jumlah per perusahaan</div>
            <div class="items">
                @forelse($ringkasan['verifikasi']['realisasi'] as $realisasi)
                    <div class="item">
                        <span>{{ $realisasi['nama'] }}<small>{{ number_format($realisasi['data'], 0, ',', '.') }} data · {{ $realisasi['rincian'] }}</small></span>
                        <b>{{ number_format($realisasi['pcs'], 0, ',', '.') }}</b>
                    </div>
                @empty
                    <div class="item"><span>Belum ada data</span><b>0</b></div>
                @endforelse
            </div>
        </article>

        <article class="dash-summary-card" style="--card-color:#e11d48">
            <div class="title">Pencapaian Kalibrasi &amp; Verifikasi</div>
            <div class="big">
                {{ number_format(
                    $ringkasan['pencapaian']['kalibrasi']['rekap']['ok']
                    + $ringkasan['pencapaian']['verifikasi_internal']['rekap']['ok']
                    + $ringkasan['pencapaian']['qc2']['rekap']['ok'],
                    0,
                    ',',
                    '.'
                ) }}
            </div>
            <div class="desc">Jumlah hasil OK dari tiga jenis pemeriksaan.</div>
            @foreach(['kalibrasi' => 'Kalibrasi internal', 'verifikasi_internal' => 'Verifikasi internal', 'qc2' => 'Verifikasi QC2'] as $jenis => $judul)
                @php($rekap = $ringkasan['pencapaian'][$jenis]['rekap'])
                <div class="status-summary-item">
                    <strong>{{ $judul }}</strong>
                    <div class="status-summary-counts">
                        <span class="ok">OK <b>{{ number_format($rekap['ok'], 0, ',', '.') }}</b></span>
                        <span class="ng">NG <b>{{ number_format($rekap['ng'], 0, ',', '.') }}</b></span>
                    </div>
                </div>
            @endforeach
        </article>
    </div>

    {{-- JUMLAH ALAT EXPIRED (klik kartu untuk melihat daftarnya) --}}
    <div class="dash-section-heading">
        <h2>Jadwal yang perlu diperiksa</h2>
        <p>{{ $bulan ? 'Data ' . $namaBulan[$bulan] . ' ' . $tahun . '. Pilih kartu untuk melihat daftar alat yang terlambat.' : 'Data sepanjang ' . $tahun . '. Pilih kartu untuk melihat daftar alat yang terlambat.' }}</p>
    </div>
    <div class="dash-expiry-grid">
        <button type="button" class="dash-expiry-card" data-expired="eksternal_small_tool">
            <span class="title">Small Tool Eksternal Expired</span>
            <span class="num">{{ number_format($expired['eksternal_small_tool'], 0, ',', '.') }}</span>
            <span class="desc">Tanggal kalibrasi berikutnya sudah lewat dan belum diisi</span>
        </button>

        <button type="button" class="dash-expiry-card" data-expired="eksternal_mesin">
            <span class="title">Machine Alat Ukur Eksternal Expired</span>
            <span class="num">{{ number_format($expired['eksternal_mesin'], 0, ',', '.') }}</span>
            <span class="desc">Tanggal kalibrasi berikutnya sudah lewat dan belum diisi</span>
        </button>

        <button type="button" class="dash-expiry-card" data-expired="eksternal_master">
            <span class="title">Master Kalibrator Expired</span>
            <span class="num">{{ number_format($expired['eksternal_master'], 0, ',', '.') }}</span>
            <span class="desc">Tanggal kalibrasi berikutnya sudah lewat dan belum diisi</span>
        </button>

        <button type="button" class="dash-expiry-card" data-expired="kalibrasi_internal_hamatetsu">
            <span class="title">Kalibrasi Internal HAMATETSU Expired</span>
            <span class="num">{{ number_format($expired['kalibrasi_internal_hamatetsu'], 0, ',', '.') }}</span>
            <span class="desc">Tanggal kalibrasi berikutnya sudah lewat dan belum diisi</span>
        </button>

        <button type="button" class="dash-expiry-card" data-expired="kalibrasi_internal_nissho">
            <span class="title">Kalibrasi Internal NISSHO GIKEN Expired</span>
            <span class="num">{{ number_format($expired['kalibrasi_internal_nissho'], 0, ',', '.') }}</span>
            <span class="desc">Tanggal kalibrasi berikutnya sudah lewat dan belum diisi</span>
        </button>
    </div>

    {{-- DAFTAR ITEM EXPIRED (tampil setelah kartu diklik) --}}
    <section class="dash-panel" id="expiredPanel" hidden>
        <div class="dash-head">
            <div>
                <h2 id="expiredJudul">Daftar expired</h2>
                <p class="desc" id="expiredDeskripsi"></p>
            </div>
            <button type="button" class="link" id="expiredTutup" style="background:none; border:0; cursor:pointer;">Tutup</button>
        </div>
        <div id="expiredIsi" style="overflow-x:auto; margin-top:12px;"></div>
    </section>

    <div class="dash-section-heading">
        <h2>Analisis kualitas</h2>
        <p>Pantau perubahan NG, hasil pemeriksaan, dan divisi yang paling banyak mencatat NG.</p>
    </div>
    <div class="dash-chart-grid">
        <article class="dash-chart-card">
            <h3>{{ $bulan ? 'Data NG ' . $namaBulan[$bulan] : 'Tren NG per bulan' }}</h3>
            <p>{{ $bulan ? 'Jumlah baris List Up NG pada ' . $namaBulan[$bulan] . ' ' . $tahun . '.' : 'Jumlah baris List Up NG setiap bulan pada ' . $tahun . '.' }}</p>
            @if(array_sum($dashboard_charts['ng_bulanan']['values']) > 0)
                <div class="dash-chart-canvas"><canvas id="dashboardNgMonthly"></canvas></div>
            @else
                <div class="dash-chart-empty">{{ $bulan ? 'Belum ada data List Up NG pada ' . $namaBulan[$bulan] . ' ' . $tahun . '.' : 'Belum ada data List Up NG pada tahun ' . $tahun . '.' }}</div>
            @endif
        </article>
        <article class="dash-chart-card">
            <h3>Hasil pemeriksaan</h3>
            <p>Perbandingan OK, NG, dan belum diisi pada tiap jenis pemeriksaan.</p>
            @if(array_sum($dashboard_charts['status_pemeriksaan']['ok']) + array_sum($dashboard_charts['status_pemeriksaan']['ng']) + array_sum($dashboard_charts['status_pemeriksaan']['belum']) > 0)
                <div class="dash-chart-canvas"><canvas id="dashboardInspectionStatus"></canvas></div>
            @else
                <div class="dash-chart-empty">{{ $bulan ? 'Belum ada hasil pemeriksaan pada ' . $namaBulan[$bulan] . ' ' . $tahun . '.' : 'Belum ada hasil pemeriksaan pada tahun ' . $tahun . '.' }}</div>
            @endif
        </article>
        <article class="dash-chart-card">
            <h3>NG menurut divisi</h3>
            <p>Jumlah data List Up NG per divisi, hingga 12 divisi teratas.</p>
            @if(count($dashboard_charts['ng_divisi']['labels']))
                <div class="dash-chart-canvas"><canvas id="dashboardNgDivision"></canvas></div>
            @else
                <div class="dash-chart-empty">{{ $bulan ? 'Belum ada data NG per divisi pada ' . $namaBulan[$bulan] . ' ' . $tahun . '.' : 'Belum ada data NG per divisi pada tahun ' . $tahun . '.' }}</div>
            @endif
        </article>
    </div>

    <details class="dash-panel dash-advanced">
        <summary>Analisis Pareto lanjutan</summary>
        <p class="desc">Pilih kategori untuk melihat grafik Pareto dan lima penyumbang terbesar.</p>
        <div class="dash-split" style="margin-top:14px;">
            <section>
                <div class="dash-head">
                    <div>
                        <h2 id="paretoJudul">Grafik</h2>
                        <p class="desc" id="paretoDeskripsi"></p>
                    </div>
                    <select id="paretoPilih" aria-label="Pilih data grafik">
                        @foreach($pareto as $key => $p)
                            <option value="{{ $key }}" {{ $key === $defaultPareto ? 'selected' : '' }}>{{ $p['judul'] }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="legend">
                    <span><i style="background:#7dd3fc"></i>Batang: jumlah</span>
                    <span><i style="background:#f97316"></i>Garis: persentase kumulatif</span>
                    <span style="margin-left:auto">Total: <b id="paretoTotal">0</b></span>
                </div>

                <div class="chart-box">
                    <canvas id="paretoChart"></canvas>
                    <p id="paretoKosong" class="chart-empty">Belum ada data untuk grafik ini.</p>
                </div>
            </section>

            <section>
                <h2>Penyumbang terbesar</h2>
                <p class="desc">Lima teratas dari grafik yang dipilih, beserta persentasenya.</p>
                <div id="paretoTop"></div>
            </section>
        </div>
    </details>

    {{-- PERLU TINDAKAN --}}
    <section class="dash-panel">
        <div class="dash-head">
            <div>
                <h2>Perlu tindakan hari ini</h2>
                <p class="desc">{{ $bulan ? 'Jadwal paling mendesak pada ' . $namaBulan[$bulan] . ' ' . $tahun : 'Jadwal paling mendesak dari semua bulan tahun ' . $tahun }}.</p>
            </div>
            <a href="{{ route('notifikasi.index') }}" class="link">Lihat semua di halaman Notification</a>
        </div>

        @if(count($tindakan))
            <div style="overflow-x:auto; margin-top:12px;">
                <table class="dash-table">
                    <thead>
                        <tr>
                            <th style="width:22%">Jenis</th>
                            <th style="width:30%">Nama alat</th>
                            <th style="width:18%">Jatuh tempo</th>
                            <th style="width:18%">Keterangan</th>
                            <th style="width:12%; text-align:right"></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($tindakan as $r)
                            <tr>
                                <td>{{ $r['jenis'] }}</td>
                                <td>
                                    <span class="nama">{{ $r['nama'] }}</span>
                                    @if($r['detail'])<span class="sub">{{ $r['detail'] }}</span>@endif
                                </td>
                                <td>{{ $r['jatuh_tempo'] }}</td>
                                <td>
                                    <span class="pill {{ $r['sisa'] < 0 ? 'pill-rose' : 'pill-amber' }}">{{ $r['keterangan'] }}</span>
                                </td>
                                <td style="text-align:right">
                                    <a class="link" href="{{ route('notifikasi.index') }}">Buka</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <p class="empty">Tidak ada yang perlu ditindaklanjuti hari ini.</p>
        @endif
    </section>

    {{-- AKTIVITAS (admin) --}}
    @if($isAdmin)
        <section class="dash-panel">
            <h2>Aktivitas data terakhir</h2>
            <p class="desc">Perubahan data terbaru. Login dan logout tidak ditampilkan.</p>
            @if(count($aktivitas))
                <ul class="act" style="margin-top:10px;">
                    @foreach($aktivitas as $a)
                        <li>
                            <span>
                                <b>{{ $a['user'] }}</b>
                                {{ strtolower($a['aksi']) }} {{ $a['jenis'] }}
                                <span style="color:#64748b">· {{ $a['keterangan'] }}</span>
                            </span>
                            <span class="waktu">{{ $a['waktu'] }}</span>
                        </li>
                    @endforeach
                </ul>
            @else
                <p class="empty">Belum ada aktivitas data.</p>
            @endif
        </section>
    @endif
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
    const DASHBOARD_CHARTS = @json($dashboard_charts);
    const chartText = '#475569';
    const chartGrid = '#e2e8f0';
    const dashboardValueLabels = {
        id: 'dashboardValueLabels',
        afterDatasetsDraw(chart) {
            const context = chart.ctx;
            context.save();
            context.font = '600 10px system-ui, sans-serif';
            context.textAlign = 'center';
            context.textBaseline = 'middle';

            chart.data.datasets.forEach((dataset, datasetIndex) => {
                const meta = chart.getDatasetMeta(datasetIndex);
                if (meta.hidden || !chart.isDatasetVisible(datasetIndex)) return;

                meta.data.forEach((element, index) => {
                    const rawValue = Number(dataset.data[index] ?? 0);
                    if (!rawValue || !Number.isFinite(rawValue)) return;
                    const value = Math.round(rawValue).toLocaleString('id-ID');

                    if (chart.config.type === 'doughnut' || chart.config.type === 'pie') {
                        const arc = element.getProps(['x', 'y', 'startAngle', 'endAngle', 'innerRadius', 'outerRadius'], true);
                        const angle = (arc.startAngle + arc.endAngle) / 2;
                        const radius = (arc.innerRadius + arc.outerRadius) / 2;
                        const span = Math.abs(arc.endAngle - arc.startAngle);
                        if (span < 0.16) return;
                        context.fillStyle = '#ffffff';
                        context.fillText(value, arc.x + Math.cos(angle) * radius, arc.y + Math.sin(angle) * radius);
                        return;
                    }

                    if (dataset.type === 'line') {
                        context.fillStyle = '#9a3412';
                        context.fillText(`${Math.round(rawValue)}%`, element.x, element.y - 11);
                    } else if (chart.options.indexAxis === 'y') {
                        context.fillStyle = rawValue > 0 ? '#ffffff' : chartText;
                        context.fillText(value, element.x, element.y);
                    } else {
                        context.fillStyle = chartText;
                        context.fillText(value, element.x, element.y - 9);
                    }
                });
            });
            context.restore();
        }
    };
    Chart.register(dashboardValueLabels);

    if (document.getElementById('dashboardNgMonthly')) new Chart(document.getElementById('dashboardNgMonthly'), {
        type: 'bar',
        data: {
            labels: DASHBOARD_CHARTS.ng_bulanan.labels,
            datasets: [{ label: 'Jumlah NG', data: DASHBOARD_CHARTS.ng_bulanan.values, backgroundColor: '#4f81bd', borderRadius: 5, maxBarThickness: 38 }]
        },
        options: {
            responsive: true, maintainAspectRatio: false,
            plugins: { legend: { display: false }, tooltip: { callbacks: { label: context => ` ${context.parsed.y} data` } } },
            scales: {
                x: { grid: { display: false }, ticks: { color: chartText } },
                y: { beginAtZero: true, ticks: { precision: 0, color: chartText }, grid: { color: chartGrid } }
            }
        }
    });

    if (document.getElementById('dashboardInspectionStatus')) new Chart(document.getElementById('dashboardInspectionStatus'), {
        type: 'bar',
        data: {
            labels: DASHBOARD_CHARTS.status_pemeriksaan.labels,
            datasets: [
                { label: 'OK', data: DASHBOARD_CHARTS.status_pemeriksaan.ok, backgroundColor: '#22a06b', borderRadius: 3 },
                { label: 'NG', data: DASHBOARD_CHARTS.status_pemeriksaan.ng, backgroundColor: '#e5484d', borderRadius: 3 },
                { label: 'Belum diisi', data: DASHBOARD_CHARTS.status_pemeriksaan.belum, backgroundColor: '#cbd5e1', borderRadius: 3 }
            ]
        },
        options: {
            indexAxis: 'y', responsive: true, maintainAspectRatio: false,
            plugins: { legend: { position: 'bottom', labels: { usePointStyle: true, color: chartText } } },
            scales: {
                x: { beginAtZero: true, stacked: true, ticks: { precision: 0, color: chartText }, grid: { color: chartGrid } },
                y: { stacked: true, ticks: { color: chartText }, grid: { display: false } }
            }
        }
    });

    if (document.getElementById('dashboardNgDivision')) new Chart(document.getElementById('dashboardNgDivision'), {
        type: 'doughnut',
        data: {
            labels: DASHBOARD_CHARTS.ng_divisi.labels,
            datasets: [{
                label: 'Data NG', data: DASHBOARD_CHARTS.ng_divisi.values,
                backgroundColor: ['#70c1ff', '#ffb86b', '#7ed6a5', '#b99af5', '#72d2d0', '#ff8f9c', '#b4dc70', '#d6a4ea', '#f4dc68', '#7eb5ee', '#f29a72', '#aab6c4'],
                borderColor: '#ffffff', borderWidth: 2, hoverOffset: 5
            }]
        },
        options: {
            responsive: true, maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'right',
                    labels: {
                        boxWidth: 10, padding: 10, color: chartText,
                        generateLabels(chart) {
                            const values = chart.data.datasets[0].data;
                            return chart.data.labels.map((label, index) => ({
                                text: `${label}: ${Number(values[index] || 0).toLocaleString('id-ID')}`,
                                fillStyle: chart.data.datasets[0].backgroundColor[index % chart.data.datasets[0].backgroundColor.length],
                                strokeStyle: '#ffffff', lineWidth: 2, index
                            }));
                        }
                    }
                },
                tooltip: { callbacks: { label: context => ` ${context.label}: ${context.parsed} data` } }
            }
        }
    });

    const PARETO = @json($pareto);
    const pilih = document.getElementById('paretoPilih');
    let grafik = null;

    function tampilkan(kunci) {
        const d = PARETO[kunci];
        document.getElementById('paretoJudul').textContent = d.judul;
        document.getElementById('paretoDeskripsi').textContent = d.deskripsi;
        document.getElementById('paretoTotal').textContent = Number(d.total).toLocaleString('id-ID');

        // Penyumbang terbesar
        const daftar = document.getElementById('paretoTop');
        daftar.innerHTML = '';
        if (!d.labels.length) {
            daftar.innerHTML = '<p class="empty">Belum ada data.</p>';
        }
        d.labels.slice(0, 5).forEach((label, i) => {
            const persen = d.total ? Math.round(d.values[i] / d.total * 1000) / 10 : 0;
            daftar.insertAdjacentHTML('beforeend', `
                <div class="top-item">
                    <div class="top-row"><span>${i + 1}. ${label}</span><span>${d.values[i]} · ${persen}%</span></div>
                    <div class="bar-track"><div class="bar-fill" style="width:${Math.min(persen, 100)}%"></div></div>
                </div>`);
        });

        // Grafik Pareto
        const kosong = document.getElementById('paretoKosong');
        const kanvas = document.getElementById('paretoChart');
        if (grafik) grafik.destroy();

        if (!d.labels.length) {
            kanvas.style.visibility = 'hidden';
            kosong.style.display = 'flex';
            return;
        }
        kanvas.style.visibility = 'visible';
        kosong.style.display = 'none';

        grafik = new Chart(kanvas, {
            data: {
                labels: d.labels,
                datasets: [
                    { type: 'bar', label: 'Jumlah', data: d.values, backgroundColor: '#7dd3fc', hoverBackgroundColor: '#38bdf8', borderRadius: 6, yAxisID: 'y' },
                    { type: 'line', label: 'Kumulatif %', data: d.kumulatif, borderColor: '#f97316', backgroundColor: '#f97316', pointRadius: 4, tension: 0.25, yAxisID: 'y1' }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: { mode: 'index', intersect: false },
                plugins: {
                    legend: { display: false },
                    tooltip: { callbacks: { label: ctx => ctx.dataset.yAxisID === 'y1' ? ` ${ctx.parsed.y}%` : ` ${ctx.parsed.y}` } }
                },
                scales: {
                    x: { ticks: { autoSkip: false, maxRotation: 50, minRotation: 0 }, grid: { display: false } },
                    y: { beginAtZero: true, ticks: { precision: 0 }, grid: { color: '#f1f5f9' } },
                    y1: { beginAtZero: true, max: 100, position: 'right', grid: { drawOnChartArea: false }, ticks: { callback: v => v + '%' } }
                }
            }
        });
    }

    pilih.addEventListener('change', () => tampilkan(pilih.value));
    tampilkan(pilih.value);
    document.querySelector('.dash-advanced').addEventListener('toggle', event => {
        if (event.currentTarget.open && grafik) grafik.resize();
    });
</script>

<script>
    const EXPIRED = @json($expired_daftar);
    const EXPIRED_INFO = {
        eksternal_small_tool: { judul: 'Small Tool Eksternal Expired', deskripsi: 'Small tool pada kalibrasi eksternal (List Up Small Tool) yang tanggal kalibrasi berikutnya sudah lewat dan belum diisi.' },
        eksternal_mesin: { judul: 'Machine Alat Ukur Eksternal Expired', deskripsi: 'Mesin dan alat ukur pada kalibrasi eksternal (List Up Machine) yang tanggal kalibrasi berikutnya sudah lewat dan belum diisi.' },
        eksternal_master: { judul: 'Master Kalibrator Expired', deskripsi: 'Master kalibrator pada kalibrasi eksternal (List Up Master Kalibrator) yang tanggal kalibrasi berikutnya sudah lewat dan belum diisi.' },
        kalibrasi_internal_hamatetsu: { judul: 'Kalibrasi Internal HAMATETSU Expired', deskripsi: 'Kalibrasi internal HAMATETSU yang tanggal kalibrasi berikutnya sudah lewat dan belum diisi.' },
        kalibrasi_internal_nissho: { judul: 'Kalibrasi Internal NISSHO GIKEN Expired', deskripsi: 'Kalibrasi internal NISSHO GIKEN yang tanggal kalibrasi berikutnya sudah lewat dan belum diisi.' },
    };

    const panelExpired = document.getElementById('expiredPanel');
    const isiExpired = document.getElementById('expiredIsi');
    const kartuExpired = document.querySelectorAll('[data-expired]');

    function tampilkanExpired(kunci) {
        const info = EXPIRED_INFO[kunci];
        const daftar = EXPIRED[kunci] || [];

        document.getElementById('expiredJudul').textContent = info.judul + ' (' + daftar.length + ')';
        document.getElementById('expiredDeskripsi').textContent = info.deskripsi;

        isiExpired.innerHTML = '';

        if (!daftar.length) {
            const kosong = document.createElement('p');
            kosong.className = 'empty';
            kosong.textContent = 'Tidak ada item expired.';
            isiExpired.appendChild(kosong);
        } else {
            const tabel = document.createElement('table');
            tabel.className = 'dash-table';

            const thead = document.createElement('thead');
            const trHead = document.createElement('tr');
            ['Jenis', 'Nama alat', 'Detail', 'Jatuh tempo', 'Kalibrasi terakhir', 'Keterangan'].forEach(judulKolom => {
                const th = document.createElement('th');
                th.textContent = judulKolom;
                trHead.appendChild(th);
            });
            thead.appendChild(trHead);
            tabel.appendChild(thead);

            const tbody = document.createElement('tbody');
            daftar.forEach(r => {
                const tr = document.createElement('tr');

                const tdJenis = document.createElement('td');
                tdJenis.textContent = r.jenis;
                tr.appendChild(tdJenis);

                const tdNama = document.createElement('td');
                const namaSpan = document.createElement('span');
                namaSpan.className = 'nama';
                namaSpan.textContent = r.nama;
                tdNama.appendChild(namaSpan);
                tr.appendChild(tdNama);

                const tdDetail = document.createElement('td');
                tdDetail.textContent = r.detail || '-';
                tr.appendChild(tdDetail);

                const tdJatuhTempo = document.createElement('td');
                tdJatuhTempo.textContent = r.jatuh_tempo;
                tr.appendChild(tdJatuhTempo);

                const tdTerakhir = document.createElement('td');
                tdTerakhir.textContent = r.terakhir;
                tr.appendChild(tdTerakhir);

                const tdKeterangan = document.createElement('td');
                const pill = document.createElement('span');
                pill.className = 'pill pill-rose';
                pill.textContent = r.keterangan;
                tdKeterangan.appendChild(pill);
                tr.appendChild(tdKeterangan);

                tbody.appendChild(tr);
            });
            tabel.appendChild(tbody);
            isiExpired.appendChild(tabel);
        }

        kartuExpired.forEach(k => k.classList.toggle('aktif', k.dataset.expired === kunci));
        panelExpired.hidden = false;
        panelExpired.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    }

    function tutupExpired() {
        panelExpired.hidden = true;
        kartuExpired.forEach(k => k.classList.remove('aktif'));
    }

    kartuExpired.forEach(k => k.addEventListener('click', () => tampilkanExpired(k.dataset.expired)));
    document.getElementById('expiredTutup').addEventListener('click', tutupExpired);

    const kalibrasiPanel = document.getElementById('kalibrasiDetail');
    const kalibrasiToggle = document.getElementById('kalibrasiDetailToggle');
    const kalibrasiTutup = document.getElementById('kalibrasiDetailClose');
    const kalibrasiRows = [...document.querySelectorAll('#kalibrasiDetailRows tr[data-company]')];
    const kalibrasiKosong = document.querySelector('#kalibrasiDetailRows .calibration-empty[hidden]');
    const filterPerusahaan = document.getElementById('kalibrasiFilterPerusahaan');
    const filterJenis = document.getElementById('kalibrasiFilterJenis');

    function filterJadwalKalibrasi() {
        const perusahaan = filterPerusahaan.value;
        const jenis = filterJenis.value;
        let terlihat = 0;
        kalibrasiRows.forEach(row => {
            const cocok = (!perusahaan || row.dataset.company === perusahaan) && (!jenis || row.dataset.type === jenis);
            row.hidden = !cocok;
            if (cocok) terlihat++;
        });
        if (kalibrasiKosong) kalibrasiKosong.hidden = terlihat > 0;
    }

    function tutupJadwalKalibrasi() {
        kalibrasiPanel.hidden = true;
        kalibrasiToggle.setAttribute('aria-expanded', 'false');
        kalibrasiToggle.textContent = 'Lihat rincian jadwal';
    }

    kalibrasiToggle.addEventListener('click', () => {
        kalibrasiPanel.hidden = !kalibrasiPanel.hidden;
        kalibrasiToggle.setAttribute('aria-expanded', String(!kalibrasiPanel.hidden));
        kalibrasiToggle.textContent = kalibrasiPanel.hidden ? 'Lihat rincian jadwal' : 'Tutup rincian jadwal';
        if (!kalibrasiPanel.hidden) kalibrasiPanel.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    });
    kalibrasiTutup.addEventListener('click', tutupJadwalKalibrasi);
    filterPerusahaan.addEventListener('change', filterJadwalKalibrasi);
    filterJenis.addEventListener('change', filterJadwalKalibrasi);
</script>
@endsection

