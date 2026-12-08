@extends('layouts.app')

@section('content')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<style>
    .ach { display:flex; flex-direction:column; gap:16px; padding-bottom:28px; }
    .ach-hero {
        display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:16px;
        padding:20px; border-radius:14px; color:#fff;
        background:linear-gradient(135deg,#1e3a8a 0%,#2563eb 60%,#38bdf8 100%);
        box-shadow:0 10px 25px rgba(30,58,138,.18);
    }
    .ach-hero h1 { margin:2px 0 0; font-size:24px; font-weight:700; }
    .ach-hero p { margin:4px 0 0; font-size:13px; opacity:.9; }
    .ach-filter { display:flex; flex-wrap:wrap; align-items:end; gap:10px; }
    .ach-filter label { display:flex; flex-direction:column; gap:4px; font-size:11px; font-weight:600; }
    .ach-filter select,.ach-filter input {
        min-width:105px; border:1px solid #cbd5e1; border-radius:8px;
        padding:7px 10px; background:#fff; color:#0f172a; font-size:13px;
    }
    .ach-filter button,.ach-button {
        border:0; border-radius:8px; padding:8px 13px; background:#0f172a;
        color:#fff; font-size:12px; font-weight:700; cursor:pointer;
    }
    .ach-back {
        display:inline-flex; align-items:center; justify-content:center; border-radius:8px;
        padding:8px 13px; background:#fff; color:#1e3a8a; font-size:12px; font-weight:700;
    }
    .ach-summary { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:12px; }
    .ach-card,.ach-panel {
        background:#fff; border:1px solid #e2e8f0; border-radius:12px;
        min-width:0; padding:16px; box-shadow:0 1px 2px rgba(15,23,42,.05);
    }
    .ach-card h2,.ach-panel h2 { margin:0; color:#0f172a; font-size:15px; font-weight:700; }
    .ach-card p,.ach-panel .desc { margin:4px 0 0; color:#64748b; font-size:12px; }
    .ach-card-values { display:flex; flex-wrap:wrap; gap:18px; margin-top:12px; }
    .ach-card-values span { display:block; color:#64748b; font-size:10px; font-weight:700; text-transform:uppercase; }
    .ach-card-values strong { display:block; margin-top:2px; color:#0f172a; font-size:18px; }
    .ach-head { display:flex; flex-wrap:wrap; align-items:flex-start; justify-content:space-between; gap:12px; }
    .ach-legend { display:flex; flex-wrap:wrap; align-items:center; gap:14px; margin-top:12px; color:#475569; font-size:11px; }
    .ach-legend i { display:inline-block; width:11px; height:11px; margin-right:5px; border-radius:3px; vertical-align:-1px; }
    .ach-chart { position:relative; height:350px; margin-top:8px; }
    .ach-year-layout { display:grid; grid-template-columns:minmax(210px,.7fr) minmax(0,2fr); align-items:center; gap:16px; }
    .ach-week-layout { display:grid; grid-template-columns:minmax(220px,.7fr) minmax(0,2fr); align-items:center; gap:16px; }
    .ach-week-chart { position:relative; height:270px; }
    .ach-period-chart { position:relative; height:240px; margin-top:8px; }
    .ach-qty-table tbody tr:hover > td { box-shadow: inset 0 -2px 0 #94a3b8; }
    .ach-qty-table tbody tr:hover > td.ach-qty-plan { background-color: #4472c4 !important; color: #ffffff !important; }
    .ach-qty-table tbody tr:hover > td.ach-qty-actual { background-color: #00b050 !important; color: #0f172a !important; }
    .ach-qty-table tbody tr:hover > td.ach-qty-before { background-color: #ffff00 !important; color: #0f172a; }
    .ach-qty-table tbody tr:hover > td:not([class]) { background-color: #e8f0fe !important; }
    .ach-qty-table td { text-align:center; }
    .ach-table-wrap { overflow-x:auto; margin-top:12px; }
    .ach-table { width:100%; border-collapse:collapse; font-size:12px; }
    .ach-table th { padding:9px 8px; border-bottom:2px solid #e2e8f0; color:#64748b; font-size:10px; text-align:left; text-transform:uppercase; }
    .ach-table td { padding:9px 8px; border-bottom:1px solid #f1f5f9; color:#334155; }
    .ach-table td:first-child { color:#0f172a; font-weight:700; }
    .ach-before { font-weight:700; }
    .ach-empty { display:flex; min-height:80px; align-items:center; justify-content:center; color:#64748b; font-size:13px; }
    .ach-week-row input { width:100%; min-width:70px; border:1px solid #cbd5e1; border-radius:6px; padding:6px; text-align:center; }
    .ach-target-controls { display:flex; flex-wrap:wrap; align-items:center; gap:6px; margin-bottom:8px; }
    .ach-target-controls label { display:flex; align-items:center; gap:4px; color:#475569; font-size:10px; font-weight:600; white-space:nowrap; }
    .ach-inline-target { width:64px; min-width:64px; height:27px; border:1px solid #94a3b8; border-radius:5px; padding:3px 4px; text-align:center; font-size:11px; }
    .ach-target-save { border:0; border-radius:6px; padding:5px 8px; background:#0f172a; color:#fff; font-size:10px; font-weight:700; cursor:pointer; }
    .ach-remove { border:0; background:transparent; color:#be123c; font-size:11px; font-weight:700; cursor:pointer; }
    @media (max-width:640px) {
        .ach-summary,.ach-year-layout,.ach-week-layout { grid-template-columns:minmax(0,1fr); }
        .ach-summary > *,.ach-year-layout > *,.ach-week-layout > * { min-width:0; }
        .ach-hero h1 { font-size:20px; }
    }
</style>

@php
    $monthOptions = ['JAN', 'FEB', 'MAR', 'APR', 'MEI', 'JUN', 'JUL', 'AGU', 'SEP', 'OKT', 'NOV', 'DES'];
    $weekRows = array_values(old('weeks', $targetGrid['weeks']));
@endphp

<div class="ach">
    <header class="ach-hero">
        <div>
            <h1>Target Pencapaian {{ $jenisLabel }}</h1>
            <p>ACTUAL diambil dari List Up {{ $jenisLabel }} {{ $company }}; PLAN dapat diatur per tool atau untuk SEMUA tool.</p>
        </div>
        <a class="ach-back" href="{{ route('verifikasi.periode.index', ['tahun' => $tahun, 'jenis' => $jenis, 'company' => $company]) }}">← Kembali ke List Up</a>
        <form method="GET" action="{{ route('verifikasi.achievement') }}" class="ach-filter">
            <label>Perusahaan
                <select name="company">
                    @foreach(['HAMATETSU', 'NISSO GIKEN'] as $companyOption)
                        <option value="{{ $companyOption }}" @selected($company === $companyOption)>{{ $companyOption }}</option>
                    @endforeach
                </select>
            </label>
            @if($company === 'NISSO GIKEN')
                <input type="hidden" name="jenis" value="verifikasi">
                <label>Jenis List Up
                    <select disabled>
                        <option selected>Verification Internal</option>
                    </select>
                </label>
            @else
                <label>Jenis List Up
                    <select name="jenis">
                        <option value="verifikasi" @selected($jenis === 'verifikasi')>Verification Internal</option>
                        <option value="verifikasi_qc2" @selected($jenis === 'verifikasi_qc2')>Verification Internal QC2</option>
                    </select>
                </label>
            @endif
            <label>Tahun
                <input type="number" name="tahun" min="2000" max="2100" value="{{ $tahun }}">
            </label>
            <label>Jenis tool
                <select name="tool">
                    <option value="SEMUA" @selected($selected === 'SEMUA')>SEMUA</option>
                    @foreach($tools as $tool)
                        <option value="{{ $tool }}" @selected($selected === $tool)>{{ $tool }}</option>
                    @endforeach
                </select>
            </label>
            <label>Bulan detail
                <select name="bulan">
                    @foreach($monthOptions as $index => $label)
                        <option value="{{ $index + 1 }}" @selected($selectedMonth === $index + 1)>{{ $label }}</option>
                    @endforeach
                </select>
            </label>
            <button type="submit">Tampilkan</button>
        </form>
    </header>

    @if(session('success'))
        <div data-auto-dismiss class="rounded border border-green-200 bg-green-50 px-3 py-2 text-sm text-green-800">{{ session('success') }}</div>
    @endif
    @if($errors->any())
        <div class="rounded border border-rose-200 bg-rose-50 px-3 py-2 text-sm text-rose-800">
            <ul class="list-inside list-disc">
                @foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach
            </ul>
        </div>
    @endif

    @php($isAdmin = Auth::check() && Auth::user()->role === 'admin')
    @if($isAdmin)
        <form id="achievementTargetsForm" method="POST" action="{{ route('verifikasi.achievement.targets.update') }}">
            @csrf
            <input type="hidden" name="tahun" value="{{ $tahun }}">
            <input type="hidden" name="company" value="{{ $company }}">
            <input type="hidden" name="jenis" value="{{ $jenis }}">
            <input type="hidden" name="tool" value="{{ $selected }}">
            <input type="hidden" name="bulan" value="{{ $selectedMonth }}">
    @endif

    <section class="ach-panel">
        <div class="ach-head">
            <div>
                <h2>PENCAPAIAN VERIFIKASI TAHUN {{ $tahun }}</h2>
                <p class="desc">Perbarui PLAN dan BEFORE pada input di atas tabel. Nilai tabel dan grafik mengikuti data setelah disimpan.</p>
            </div>
        </div>
        <div class="ach-year-layout">
            <div class="ach-table-wrap">
                @if($isAdmin)
                    <div class="ach-target-controls">
                        <label>PLAN
                            <input class="ach-inline-target" aria-label="PLAN tahunan" name="annual_target" type="number" min="0" max="1000000" step="1" required value="{{ old('annual_target', $totalYear['plan']) }}">
                        </label>
                        <label>BEFORE
                            <input class="ach-inline-target" aria-label="BEFORE tahunan" name="annual_before" type="number" min="-1000000" max="1000000" step="1" required value="{{ old('annual_before', $totalYear['before']) }}">
                        </label>
                        <button type="submit" class="ach-target-save">Simpan</button>
                    </div>
                @endif
                <table class="ach-table ach-qty-table">
                    <thead><tr><th>Achievement</th><th>QTY</th><th>Percentage</th></tr></thead>
                    <tbody>
                        <tr>
                            <td class="ach-qty-plan">PLAN</td>
                            <td>{{ number_format($totalYear['plan']) }}</td>
                            <td>{{ $totalYear['plan'] > 0 ? '100%' : '-' }}</td>
                        </tr>
                        <tr><td class="ach-qty-actual">ACTUAL</td><td>{{ number_format($totalYear['actual']) }}</td><td>{{ $totalYear['pct'] !== null ? $totalYear['pct'].'%' : '-' }}</td></tr>
                        <tr>
                            <td class="ach-qty-before">BEFORE</td>
                            <td>{{ number_format($totalYear['before']) }}</td>
                            <td>{{ $totalYear['plan'] > 0 ? round($totalYear['before'] / $totalYear['plan'] * 100, 1).'%' : '-' }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <div class="ach-chart"><canvas id="yearAchievementChart"></canvas></div>
        </div>
    </section>

    <div class="ach-summary">
        @foreach([
            ['Periode 1 (Jan–Jun)', $total1, 'periodAchievementChart1'],
            ['Periode 2 (Jul–Des)', $total2, 'periodAchievementChart2'],
        ] as [$periodTitle, $period, $chartId])
            <section class="ach-card">
                <h2>{{ $periodTitle }}</h2>
                <p>Ringkasan {{ $selected }} pada {{ $tahun }}</p>
                <div class="ach-table-wrap">
                    <table class="ach-table ach-qty-table">
                        <thead><tr><th>Achievement</th><th>QTY</th><th>Percentage</th></tr></thead>
                        <tbody>
                            <tr><td class="ach-qty-plan">PLAN</td><td>{{ number_format($period['plan']) }}</td><td>{{ $period['plan'] > 0 ? '100%' : '-' }}</td></tr>
                            <tr><td class="ach-qty-actual">ACTUAL</td><td>{{ number_format($period['actual']) }}</td><td>{{ $period['pct'] !== null ? $period['pct'].'%' : '-' }}</td></tr>
                            <tr><td class="ach-qty-before">BEFORE</td><td>{{ number_format($period['before']) }}</td><td>{{ $period['plan'] > 0 ? round($period['before'] / $period['plan'] * 100, 1).'%' : '-' }}</td></tr>
                        </tbody>
                    </table>
                </div>
                <div class="ach-period-chart"><canvas id="{{ $chartId }}"></canvas></div>
            </section>
        @endforeach
    </div>

    <section class="ach-panel">
        <h2>Rekap Bulanan {{ $tahun }} — {{ $selected }}</h2>
        <div class="ach-table-wrap">
            <table class="ach-table">
                <thead><tr><th>Bulan</th><th>Plan</th><th>Actual</th><th>Achievement</th><th>Before (Plan − Actual)</th></tr></thead>
                <tbody>
                    @foreach($month as $monthNumber => $figures)
                        <tr>
                            <td>{{ $monthOptions[$monthNumber - 1] }}</td>
                            <td>{{ number_format($figures['plan']) }}</td>
                            <td>{{ number_format($figures['actual']) }}</td>
                            <td>{{ $figures['pct'] !== null ? $figures['pct'].'%' : '-' }}</td>
                            <td class="ach-before">{{ number_format($figures['before']) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>

    <section class="ach-panel">
        <div class="ach-head">
            <div>
                <h2>Rincian Mingguan {{ $monthOptions[$selectedMonth - 1] }} {{ $tahun }}</h2>
                <p class="desc">Setiap minggu memiliki tabel PLAN, ACTUAL, BEFORE dan grafik QTY/PERCENTAGE tersendiri.</p>
            </div>
        </div>
        <div class="ach" id="weekAchievementCards">
            @foreach($weekRows as $weekIndex => $weekRow)
                @php($weekNumber = $weekIndex + 1)
                @php($figures = $week[$weekNumber] ?? ['actual' => 0])
                @php($planQty = (int) $weekRow['target_qty'])
                @php($beforeQty = (int) $weekRow['before_qty'])
                @php($weekPct = $planQty > 0 ? round($figures['actual'] / $planQty * 100, 1) : null)
                <article class="ach-card" data-week-card>
                    <h2 data-week-title>PENCAPAIAN VERIFIKASI {{ $monthOptions[$selectedMonth - 1] }} MINGGU KE {{ $weekNumber }}</h2>
                    <p class="desc" data-week-date>Tanggal {{ $weekRow['from_day'] }}–{{ $weekRow['to_day'] }}</p>
                    <div class="ach-week-layout">
                        <div class="ach-table-wrap">
                            @if($isAdmin)
                                <div class="ach-target-controls">
                                    <label>PLAN
                                        <input data-week-field="target_qty" class="ach-inline-target" aria-label="PLAN minggu {{ $weekNumber }}" name="weeks[{{ $weekIndex }}][target_qty]" type="number" min="0" max="1000000" step="1" required value="{{ $weekRow['target_qty'] }}">
                                    </label>
                                    <label>BEFORE
                                        <input data-week-field="before_qty" class="ach-inline-target" aria-label="BEFORE minggu {{ $weekNumber }}" name="weeks[{{ $weekIndex }}][before_qty]" type="number" min="-1000000" max="1000000" step="1" required value="{{ $weekRow['before_qty'] }}">
                                    </label>
                                    <button type="submit" class="ach-target-save">Simpan</button>
                                </div>
                            @endif
                            <table class="ach-table ach-qty-table">
                                <thead><tr><th>Achievement</th><th>QTY</th><th>Percentage</th></tr></thead>
                                <tbody>
                                    <tr><td class="ach-qty-plan">PLAN</td><td>{{ number_format($planQty) }}</td><td>{{ $planQty > 0 ? '100%' : '-' }}</td></tr>
                                    <tr><td class="ach-qty-actual">ACTUAL</td><td>{{ number_format($figures['actual']) }}</td><td>{{ $weekPct !== null ? $weekPct.'%' : '-' }}</td></tr>
                                    <tr><td class="ach-qty-before">BEFORE</td><td>{{ number_format($beforeQty) }}</td><td>{{ $planQty > 0 ? round($beforeQty / $planQty * 100, 1).'%' : '-' }}</td></tr>
                                </tbody>
                            </table>
                        </div>
                        <div class="ach-week-chart"><canvas id="weekAchievementChart{{ $weekNumber }}"></canvas></div>
                    </div>
                </article>
            @endforeach
        </div>
    </section>

    @if($isAdmin)
        <details class="ach-panel">
            <summary class="cursor-pointer text-sm font-bold text-slate-800">Atur rentang minggu dan target bulanan</summary>
            <p class="desc">
                Atur rentang tanggal minggu dan target bulanan di sini.
                Setelah mengubah nilai atau menambah/menghapus minggu, klik tombol simpan di bawah untuk menambahkan atau memperbarui data.
                @if($selected === 'SEMUA')
                    Target ini berlaku untuk gabungan semua jenis tool.
                @else
                    Rentang tanggal berlaku untuk semua tool pada bulan ini.
                @endif
            </p>
            <div class="mt-4 flex flex-wrap items-end gap-4">
                <label for="monthly-target" class="text-sm font-semibold text-slate-700">
                    Target bulanan
                    <input id="monthly-target" name="monthly_target" type="number" min="0" max="1000000" step="1" required
                        value="{{ old('monthly_target', $targetGrid['monthly']) }}"
                        class="mt-1 block w-40 rounded border-slate-300 text-sm">
                </label>
            </div>
            <div class="ach-table-wrap">
                <table class="ach-table">
                    <thead><tr><th>Minggu</th><th>Mulai hari</th><th>Sampai hari</th><th></th></tr></thead>
                    <tbody id="targetWeekRows">
                        @foreach($weekRows as $weekIndex => $weekRow)
                            <tr class="ach-week-row">
                                <td data-week-label>W{{ $weekIndex + 1 }}</td>
                                <td><input data-field="from_day" aria-label="Hari mulai minggu {{ $weekIndex + 1 }}" type="number" min="1" max="{{ $daysInMonth }}" required name="weeks[{{ $weekIndex }}][from_day]" value="{{ $weekRow['from_day'] }}"></td>
                                <td><input data-field="to_day" aria-label="Hari akhir minggu {{ $weekIndex + 1 }}" type="number" min="1" max="{{ $daysInMonth }}" required name="weeks[{{ $weekIndex }}][to_day]" value="{{ $weekRow['to_day'] }}"></td>
                                <td><button type="button" data-remove-week class="ach-remove">Hapus</button></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="mt-3 flex flex-wrap items-center gap-3">
                <button id="addTargetWeek" type="button" class="rounded border border-slate-300 bg-white px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50">Tambah minggu</button>
                <button id="saveAchievementTargets" type="submit" form="achievementTargetsForm" class="rounded bg-blue-700 px-4 py-2 text-xs font-bold text-white hover:bg-blue-800">
                    Simpan target dan rentang minggu
                </button>
            </div>
        </details>
    @endif

    @if($isAdmin)
        </form>
    @endif

</div>

<script>
(function () {
    const annual = @json($totalYear);
    const period1 = @json($total1);
    const period2 = @json($total2);
    const weekly = @json($week);

    const achievementValueLabels = {
        id: 'achievementValueLabels',
        afterDatasetsDraw: function (chart) {
            const context = chart.ctx;
            context.save();
            context.font = 'bold 11px sans-serif';
            context.textAlign = 'center';

            chart.data.datasets.forEach(function (dataset, datasetIndex) {
                const meta = chart.getDatasetMeta(datasetIndex);
                meta.data.forEach(function (element, index) {
                    const value = dataset.data[index];
                    if (value === null || value === undefined) return;

                    const point = element.tooltipPosition();
                    if (dataset.type === 'line') {
                        const percent = (Number(value) * 100).toLocaleString('id-ID', { maximumFractionDigits: 1 }) + '%';
                        const nearBaseline = Number(value) < 0.18;
                        const labelX = point.x - (nearBaseline ? 34 : 0);
                        const labelY = nearBaseline ? point.y - 10 : point.y + 18;
                        const width = context.measureText(percent).width;
                        const boxWidth = width + 8;
                        const boxHeight = 16;
                        const boxX = labelX - boxWidth / 2;
                        const boxY = labelY - 12;
                        context.fillStyle = '#dbeafe';
                        context.fillRect(boxX, boxY, boxWidth, boxHeight);
                        context.strokeStyle = '#60a5fa';
                        context.strokeRect(boxX, boxY, boxWidth, boxHeight);
                        context.fillStyle = '#c2410c';
                        context.textBaseline = 'alphabetic';
                        context.fillText(percent, labelX, labelY);
                        return;
                    }

                    const quantity = Number(value);
                    if (quantity <= 0) return;
                    const label = quantity.toLocaleString('id-ID');
                    const boxWidth = context.measureText(label).width + 8;
                    const boxHeight = 16;
                    const boxX = point.x - boxWidth / 2;
                    const boxY = point.y - 25;
                    context.fillStyle = '#fef3c7';
                    context.fillRect(boxX, boxY, boxWidth, boxHeight);
                    context.strokeStyle = '#f59e0b';
                    context.strokeRect(boxX, boxY, boxWidth, boxHeight);
                    context.fillStyle = '#0f172a';
                    context.textBaseline = 'middle';
                    context.fillText(label, point.x, boxY + boxHeight / 2);
                });
            });

            context.restore();
        },
    };

    function renderAchievementChart(canvasId, figures) {
        const canvas = document.getElementById(canvasId);
        if (!canvas || !window.Chart) return;

        const plan = Number(figures.plan || 0);
        const actual = Number(figures.actual || 0);
        const before = Number(figures.before || 0);
        const percentages = [
            plan > 0 ? 1 : null,
            plan > 0 ? Math.min(actual / plan, 1) : null,
            plan > 0 && before > 0 ? before / plan : null,
        ];

        new Chart(canvas, {
            type: 'bar',
            data: {
                labels: ['PLAN', 'ACTUAL', 'BEFORE'],
                datasets: [
                    { type: 'bar', label: 'QTY', data: [plan, actual, Math.max(before, 0)], backgroundColor: ['#4472c4', '#00b050', '#ffff00'], borderColor: ['#4472c4', '#00b050', '#d4d400'], borderWidth: 1, barPercentage: 0.8, categoryPercentage: 0.8, maxBarThickness: 38, yAxisID: 'y' },
                    { type: 'line', label: 'PERCENTAGE', data: percentages, borderColor: '#ff6600', backgroundColor: '#ff6600', borderWidth: 2, pointRadius: 4, tension: 0, yAxisID: 'y1' },
                ],
            },
            plugins: [achievementValueLabels],
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: { mode: 'index', intersect: false },
                layout: { padding: { top: 20 } },
                plugins: {
                    legend: { position: 'top', align: 'center' },
                    tooltip: { callbacks: { label: function (context) {
                        return context.dataset.yAxisID === 'y1'
                            ? ' ' + (context.parsed.y * 100).toLocaleString('id-ID', { maximumFractionDigits: 1 }) + '%'
                            : ' ' + context.parsed.y.toLocaleString('id-ID');
                    } } },
                },
                scales: {
                    x: { grid: { display: false } },
                    y: { beginAtZero: true, title: { display: true, text: 'QTY' }, ticks: { precision: 0 }, grid: { color: '#f1f5f9' } },
                    y1: { beginAtZero: true, max: 1, position: 'right', title: { display: true, text: 'PERCENTAGE' }, grid: { drawOnChartArea: false }, ticks: { stepSize: 0.2, callback: function (value) { return Math.round(value * 100) + '%'; } } },
                },
            },
        });
    }

    renderAchievementChart('periodAchievementChart1', period1);
    renderAchievementChart('periodAchievementChart2', period2);
    renderAchievementChart('yearAchievementChart', annual);
    Object.keys(weekly).forEach(function (weekNumber) {
        renderAchievementChart('weekAchievementChart' + weekNumber, weekly[weekNumber]);
    });

    const weekRows = document.getElementById('targetWeekRows');
    const weekCards = document.getElementById('weekAchievementCards');
    const addButton = document.getElementById('addTargetWeek');
    const daysInMonth = @json($daysInMonth);
    const monthLabel = @json($monthOptions[$selectedMonth - 1]);
    if (!weekRows || !weekCards || !addButton) return;

    function updateTargetForm() {
        const rows = Array.from(weekRows.querySelectorAll('tr'));
        const cards = Array.from(weekCards.querySelectorAll('[data-week-card]'));
        rows.forEach(function (row, index) {
            row.querySelector('[data-week-label]').textContent = 'W' + (index + 1);
            row.querySelectorAll('[data-field]').forEach(function (input) {
                input.name = 'weeks[' + index + '][' + input.dataset.field + ']';
            });
            const fromDay = row.querySelector('[data-field="from_day"]').value;
            const toDay = row.querySelector('[data-field="to_day"]').value;
            const card = cards[index];
            if (card) {
                card.querySelector('[data-week-title]').textContent = 'PENCAPAIAN VERIFIKASI ' + monthLabel + ' MINGGU KE ' + (index + 1);
                card.querySelector('[data-week-date]').textContent = 'Tanggal ' + fromDay + '–' + toDay;
                card.querySelectorAll('[data-week-field]').forEach(function (input) {
                    input.name = 'weeks[' + index + '][' + input.dataset.weekField + ']';
                    input.setAttribute('aria-label', input.dataset.weekField === 'target_qty'
                        ? 'PLAN minggu ' + (index + 1)
                        : 'BEFORE minggu ' + (index + 1));
                });
                card.querySelector('canvas').id = 'weekAchievementChart' + (index + 1);
            }
        });
        addButton.disabled = rows.length >= 6;
        addButton.classList.toggle('opacity-50', addButton.disabled);
    }

    addButton.addEventListener('click', function () {
        const rows = Array.from(weekRows.querySelectorAll('tr'));
        if (rows.length >= 6 || !rows.length) return;
        const lastRow = rows[rows.length - 1];
        const fromInput = lastRow.querySelector('[data-field="from_day"]');
        const toInput = lastRow.querySelector('[data-field="to_day"]');
        const oldEnd = Number(toInput.value);
        const split = Math.floor((Number(fromInput.value) + oldEnd) / 2);
        if (split < Number(fromInput.value) || split >= oldEnd) return;
        toInput.value = split;

        const row = document.createElement('tr');
        row.className = 'ach-week-row';
        row.innerHTML = '<td data-week-label></td>' +
            '<td><input data-field="from_day" type="number" min="1" max="' + daysInMonth + '" required value="' + (split + 1) + '"></td>' +
            '<td><input data-field="to_day" type="number" min="1" max="' + daysInMonth + '" required value="' + oldEnd + '"></td>' +
            '<td><button type="button" data-remove-week class="ach-remove">Hapus</button></td>';
        weekRows.appendChild(row);

        const card = document.createElement('article');
        card.className = 'ach-card';
        card.setAttribute('data-week-card', '');
        card.innerHTML = '<h2 data-week-title></h2>' +
            '<p class="desc" data-week-date></p>' +
            '<div class="ach-week-layout">' +
                '<div class="ach-table-wrap">' +
                    '<div class="ach-target-controls">' +
                        '<label>PLAN<input data-week-field="target_qty" class="ach-inline-target" type="number" min="0" max="1000000" step="1" required value="0"></label>' +
                        '<label>BEFORE<input data-week-field="before_qty" class="ach-inline-target" type="number" min="-1000000" max="1000000" step="1" required value="0"></label>' +
                        '<button type="submit" class="ach-target-save">Simpan</button>' +
                    '</div>' +
                    '<table class="ach-table ach-qty-table">' +
                    '<thead><tr><th>Achievement</th><th>QTY</th><th>Percentage</th></tr></thead>' +
                    '<tbody>' +
                        '<tr><td class="ach-qty-plan">PLAN</td><td>0</td><td>-</td></tr>' +
                        '<tr><td class="ach-qty-actual">ACTUAL</td><td>0</td><td>-</td></tr>' +
                        '<tr><td class="ach-qty-before">BEFORE</td><td>0</td><td>-</td></tr>' +
                    '</tbody>' +
                    '</table>' +
                '</div>' +
                '<div class="ach-week-chart"><canvas></canvas></div>' +
            '</div>';
        weekCards.appendChild(card);
        updateTargetForm();
        renderAchievementChart(card.querySelector('canvas').id, { plan: 0, actual: 0, before: 0 });
    });

    weekRows.addEventListener('click', function (event) {
        const removeButton = event.target.closest('[data-remove-week]');
        if (!removeButton) return;
        const rows = Array.from(weekRows.querySelectorAll('tr'));
        if (rows.length <= 1) return;
        const row = removeButton.closest('tr');
        const index = rows.indexOf(row);
        if (index === 0) {
            const nextStart = row.querySelector('[data-field="from_day"]').value;
            rows[1].querySelector('[data-field="from_day"]').value = nextStart;
        } else {
            const removedEnd = row.querySelector('[data-field="to_day"]').value;
            rows[index - 1].querySelector('[data-field="to_day"]').value = removedEnd;
        }
        const card = weekCards.querySelectorAll('[data-week-card]')[index];
        const canvas = card.querySelector('canvas');
        const chart = window.Chart && Chart.getChart(canvas);
        if (chart) chart.destroy();
        card.remove();
        row.remove();
        updateTargetForm();
    });

    weekRows.addEventListener('input', function (event) {
        if (event.target.matches('[data-field="from_day"], [data-field="to_day"]')) updateTargetForm();
    });
    updateTargetForm();
})();
</script>
@endsection