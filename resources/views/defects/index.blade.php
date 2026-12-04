@extends('layouts.app')

@section('content')
@php
    // Kolom AKSI hanya relevan jika rekap diisi manual (bukan otomatis dari List Up NG)
    $showAksi = !$isListUpNgRecap;
@endphp

<div class="feature-toolbar relative z-10 mb-3 overflow-visible bg-white px-3 py-2.5 shadow-sm sm:mb-4 sm:px-4 sm:py-3">
    <div class="feature-toolbar-layout flex flex-col gap-3 md:flex-row md:items-center md:justify-between">
        <div class="flex min-w-0 flex-wrap items-center gap-3">
            <h1 class="text-sm font-bold uppercase text-slate-800 sm:text-base">Data NG</h1>
            <form method="GET" action="{{ route('defects.index') }}" class="flex flex-wrap items-center gap-2 sm:gap-3">
                <label class="flex items-center gap-1.5 text-[10px] font-semibold text-slate-500 sm:text-xs">
                    YEAR
                    <select name="tahun" onchange="this.form.submit()" class="rounded-md border border-slate-300 bg-white px-2 py-1 text-xs sm:px-2.5 sm:py-1.5 sm:text-sm">
                        @for($y = date('Y'); $y >= 2014; $y--)
                            <option value="{{ $y }}" {{ $tahun == $y ? 'selected' : '' }}> {{ $y }}</option>
                        @endfor
                    </select>
                </label>
                <label class="flex items-center gap-1.5 text-[10px] font-semibold text-slate-500 sm:text-xs">
                    MONTH
                    <select name="bulan" onchange="this.form.submit()" class="rounded-md border border-slate-300 bg-white px-2 py-1 text-xs sm:px-2.5 sm:py-1.5 sm:text-sm">
                        @foreach(['JAN'=>'JANUARI','FEB'=>'FEBRUARI','MAR'=>'MARET','APR'=>'APRIL','MAY'=>'MEI','JUN'=>'JUNI','JUL'=>'JULI','AUG'=>'AGUSTUS','SEP'=>'SEPTEMBER','OCT'=>'OKTOBER','NOV'=>'NOVEMBER','DEC'=>'DESEMBER'] as $k => $v)
                            <option value="{{ $k }}" {{ $bulanFilter == $k ? 'selected' : '' }}>{{ $v }}</option>
                        @endforeach
                    </select>
                </label>
            </form>
        </div>

        <div class="feature-toolbar-actions flex flex-wrap items-center justify-end gap-2">
            <a href="{{ route('defects.import.form') }}" class="inline-flex items-center justify-center gap-1.5 whitespace-nowrap rounded border border-blue-600 bg-white px-2.5 py-1.5 text-[11px] font-semibold text-blue-700 transition hover:bg-blue-50 sm:px-3 sm:py-2 sm:text-sm">
                @include('components.icons.import') Import
            </a>
            <div class="relative inline-block" id="exportDropdownNg">
                <button type="button" onclick="toggleExportNg()" aria-controls="exportMenuNg" aria-expanded="false"
                        class="inline-flex items-center justify-center gap-1.5 whitespace-nowrap rounded bg-blue-600 px-2.5 py-1.5 text-[11px] font-semibold text-white transition hover:bg-blue-700 sm:px-3 sm:py-2 sm:text-sm">
                    @include('components.icons.export') Export
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-3 w-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                    </svg>
                </button>
                <div id="exportMenuNg"
                     class="absolute right-0 z-50 mt-1 hidden w-44 overflow-hidden rounded-lg border border-gray-200 bg-white shadow-lg">
                    <a href="{{ route('defects.export.excel', ['tahun' => $tahun, 'bulan' => $bulanFilter]) }}"
                       class="flex items-center gap-2 px-3 py-2.5 text-xs font-medium text-slate-700 transition hover:bg-blue-50">
                        <span class="inline-flex h-5 w-5 shrink-0 items-center justify-center rounded bg-blue-700 text-[10px] font-bold text-white" aria-hidden="true">X</span> Export Excel
                    </a>
                    <a href="{{ route('defects.export.pdf', ['tahun' => $tahun, 'bulan' => $bulanFilter]) }}"
                       class="flex items-center gap-2 border-t border-gray-100 px-3 py-2.5 text-xs font-medium text-slate-700 transition hover:bg-blue-50">
                        <span class="inline-flex h-5 w-5 shrink-0 items-center justify-center rounded bg-rose-600 text-[8px] font-bold text-white" aria-hidden="true">PDF</span> Export PDF
                    </a>
                </div>
            </div>
            @if($isListUpNgRecap)
                <span class="rounded bg-emerald-50 px-3 py-2 text-xs font-semibold text-emerald-700">Rekap otomatis</span>
            @else
                <a href="{{ route('defects.create') }}" class="inline-flex items-center justify-center gap-1 whitespace-nowrap rounded bg-blue-600 px-3 py-1.5 text-[11px] font-semibold text-white transition hover:bg-blue-700 sm:px-4 sm:py-2 sm:text-sm">
                    <span>+</span> Tambah
                </a>
            @endif
        </div>
    </div>
</div>

<div class="overflow-hidden rounded-lg bg-white p-3 shadow-sm sm:p-6">
    @if(session('success'))
        <div class="mb-4 rounded-lg border border-blue-200 bg-blue-50 p-3 text-sm text-blue-800">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="mb-4 rounded-lg border border-rose-200 bg-rose-50 p-3 text-sm text-rose-800">{{ session('error') }}</div>
    @endif
    @if($isListUpNgRecap)
        <div class="mb-4 rounded-lg border border-emerald-200 bg-emerald-50 p-3 text-sm text-emerald-800">
            Nilai impor Master Rekap dipertahankan. Penambahan, perubahan, atau penghapusan di List Up NG akan memperbarui rekap secara otomatis.
        </div>
    @endif

    <!-- Garis tabel rekap digambar per sel (box-shadow), supaya tidak hilang saat tabel digeser ke samping -->
    <style>
        .defect-grid { border-collapse: separate !important; border-spacing: 0 !important; }
        .defect-grid th,
        .defect-grid td { border: 0 !important; box-shadow: inset -1px -1px 0 #cbd5e1; }
        .defect-grid tr > :first-child { box-shadow: inset 1px 0 0 #cbd5e1, inset -1px -1px 0 #cbd5e1; }
        .defect-grid thead th tr:not(:first-child) th { box-shadow: inset -1px -1px 0 #cbd5e1; }
        .defect-grid thead tr:first-child th { box-shadow: inset -1px 0 0 rgba(255, 255, 255, 0.35), inset 0 -1px 0 #0058c2, inset 0 1px 0 #0058c2; }
    </style>

    <!-- TABEL REKAPITULASI -->
    <div class="overflow-x-auto rounded-lg border border-slate-200" style="isolation:isolate">
        <table class="defect-grid w-full min-w-[1040px] table-fixed border-collapse text-center text-[11px] text-slate-700">
            <colgroup>
                <col style="width:40px">
                <col style="width:125px">
                @foreach($jenisKerusakan as $jenis)
                    <col style="width:54px">
                @endforeach
                <col style="width:64px">
                <col style="width:76px">
                @if($showAksi)<col style="width:88px">@endif
            </colgroup>
            <thead>
                <tr class="font-bold uppercase">
                    <th class="sticky-col border border-slate-600 px-1 py-2 leading-tight" rowspan="2" style="position:sticky;left:0;z-index:6">NO</th>
                    <th class="sticky-col border border-slate-600 px-1 py-2 leading-tight" rowspan="2" style="position:sticky;left:40px;z-index:6">DIVISION</th>
                    <th class="border border-slate-600 px-1 py-2 leading-tight" colspan="12">{{ $bulanFilter }}</th>
                    <th class="border border-slate-600 px-1 py-2 leading-tight" rowspan="2">TOTAL</th>
                    <th class="border border-slate-600 px-1 py-2 leading-tight" rowspan="2">GRAND TOTAL</th>
                    @if($showAksi)
                        <th class="border border-slate-600 px-1 py-2 leading-tight" rowspan="2">AKSI</th>
                    @endif
                </tr>
                <tr class="font-semibold uppercase">
                    @foreach($jenisKerusakan as $jenis)
                        <th class="border border-slate-300 px-1 py-2 text-[10px] leading-tight break-words">{{ strtoupper(str_replace('_', ' ', $jenis)) }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @if($hasYearData)
                    @php $no = 1; @endphp
                    @foreach($sortedData as $division => $data)
                    @php
                        // Ambil record DB sekali saja per divisi (hindari N+1 di dalam loop sel)
                        $dbData = $existingDefects[$division] ?? null;
                    @endphp
                    <tr class="{{ $no % 2 ? 'bg-white' : 'bg-slate-50' }} hover:bg-blue-50">
                        <td class="sticky-col border border-slate-200 px-1 py-2 font-semibold" style="position:sticky;left:0;z-index:5;background:inherit">{{ $no++ }}</td>
                        <td class="sticky-col border border-slate-200 whitespace-nowrap px-2 py-2 text-left font-semibold" style="position:sticky;left:40px;z-index:5;background:inherit">{{ $division }}</td>

                        @foreach($jenisKerusakan as $jenis)
                            <td class="border border-slate-200 px-1 py-2">{{ $data[$jenis] ?: '' }}</td>
                        @endforeach

                        <td class="border border-slate-200 px-1 py-2 font-bold">{{ $data['total'] ?: '' }}</td>
                        <td class="border border-slate-200 px-1 py-2 font-bold">{{ $data['grand_total'] ?: '' }}</td>

                        @if($showAksi)
                            <td class="border border-slate-200 px-1 py-2 text-center whitespace-nowrap">
                                @if($dbData)
                                    <div class="flex justify-center gap-1">
                                        <a href="{{ route('defects.edit', $dbData->id) }}?tahun={{ $tahun }}&bulan={{ $bulanFilter }}"
                                           class="rounded bg-blue-600 px-1.5 py-0.5 text-[10px] font-bold text-white hover:bg-blue-700">EDIT</a>
                                        <form action="{{ route('defects.destroy', $dbData->id) }}" method="POST"
                                              onsubmit="return confirm('Hapus data untuk divisi {{ $division }} bulan {{ $bulanFilter }}?')" class="inline">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="rounded bg-rose-600 px-1.5 py-0.5 text-[10px] font-bold text-white hover:bg-rose-700">HAPUS</button>
                                        </form>
                                    </div>
                                @else
                                    <span class="text-[10px] italic text-gray-400">-</span>
                                @endif
                            </td>
                        @endif
                    </tr>
                    @endforeach
                @else
                    <tr>
                        <td colspan="{{ count($jenisKerusakan) + 4 + ($showAksi ? 1 : 0) }}" class="px-4 py-10 text-center text-slate-500">
                            Belum ada data rekap NG untuk YEAR <strong>{{ $tahun }}</strong>.
                        </td>
                    </tr>
                @endif
            </tbody>
            @if($hasYearData)
                <tfoot>
                    <tr class="font-bold">
                        <td colspan="2" class="border border-slate-300 px-2 py-2 text-right uppercase" style="position:sticky;left:0;z-index:5;background:#eaf3fc">TOTAL</td>
                        @foreach($jenisKerusakan as $jenis)
                            <td class="border border-slate-300 px-1 py-2">{{ $footerTotals[$jenis] ?: '' }}</td>
                        @endforeach
                        <td class="border border-slate-300 px-1 py-2">{{ $footerTotals['total'] ?: '' }}</td>
                        <td class="border border-slate-300 px-1 py-2">{{ $footerTotals['grand_total'] ?: '' }}</td>
                        @if($showAksi)
                            <td class="border border-slate-300 px-1 py-2"></td>
                        @endif
                    </tr>
                </tfoot>
            @endif
        </table>
    </div>
</div>

@if($hasYearData)
<style>
    .rekap-ng-card { border: 1px solid #e2e8f0; border-radius: 8px; background: #ffffff; padding: 12px; box-shadow: 0 1px 2px rgba(15, 23, 42, 0.05); }
    .rekap-ng-title { font-size: 13px; font-weight: 700; text-transform: uppercase; letter-spacing: .02em; color: #222; text-align: center; margin-bottom: 8px; }
    .rekap-ng-section-title { font-weight: 700; text-transform: uppercase; color: #222; }
</style>
<section class="mb-5 mt-6">
    @php
        $isAdmin = Auth::check() && Auth::user()->role === 'admin';
        $ngCards = [
            ['key' => 'monthly', 'canvas' => 'ngMonthlyChart', 'ranked' => false],
            ['key' => 'defect', 'canvas' => 'ngDefectChart', 'ranked' => true],
            ['key' => 'division', 'canvas' => 'ngDivisionChart', 'ranked' => true],
            ['key' => 'tool', 'canvas' => 'ngToolChart', 'ranked' => true],
        ];
    @endphp
    <div class="mb-3">
        <h2 class="text-base rekap-ng-section-title">Analisis NG {{ $tahun }}</h2>
        <p class="text-xs text-slate-500">Tren bulanan dan kontribusi kerusakan berdasarkan rekap tahunan.</p>
    </div>
    <div class="grid grid-cols-1 gap-4 xl:grid-cols-2">
        @foreach($ngCards as $card)
            @php $key = $card['key']; @endphp
            <article class="rekap-ng-card">
                <div class="mb-2 flex items-start justify-between gap-2">
                    <h3 class="rekap-ng-title flex-1 text-left">{{ $chartTitles[$key] }}</h3>
                    @if($isAdmin)
                        <button type="button" onclick="toggleChartTitleForm('{{ $key }}')" class="shrink-0 text-xs font-semibold text-blue-600 hover:underline">Ubah judul</button>
                    @endif
                </div>

                @if($isAdmin)
                    <form id="chartTitleForm-{{ $key }}" method="POST" action="{{ route('defects.chart-title.update') }}" class="mb-3 flex hidden items-center gap-2">
                        @csrf
                        <input type="hidden" name="chart_key" value="{{ $key }}">
                        <input type="text" name="title" value="{{ $chartTitles[$key] }}" maxlength="200" required
                               class="min-w-0 flex-1 rounded border border-slate-300 px-2 py-1 text-xs focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <button type="submit" class="rounded bg-blue-600 px-3 py-1 text-xs font-semibold text-white hover:bg-blue-700">Simpan</button>
                    </form>
                @endif

                @if($card['ranked'])
                    <div class="mb-2 flex items-center gap-2 text-xs text-slate-600">
                        <label for="ngFilter-{{ $key }}" class="font-semibold">Tampilkan</label>
                        <select id="ngFilter-{{ $key }}" class="rounded border border-slate-300 bg-white px-2 py-1 text-xs focus:outline-none focus:ring-2 focus:ring-blue-500"></select>
                        <span class="text-slate-400">diurutkan dari terbesar</span>
                    </div>
                @endif

                @if($key === 'tool' && !count($toolNameTotals))
                    <div class="flex h-64 items-center justify-center rounded-md bg-slate-50 px-6 text-center text-sm text-slate-500">
                        Belum ada detail nama alat. Impor workbook yang berisi sheet <strong class="mx-1">LIST UP NG</strong> untuk mengisi grafik ini.
                    </div>
                @else
                    <div class="h-64"><canvas id="{{ $card['canvas'] }}"></canvas></div>
                @endif
            </article>
        @endforeach
    </div>
</section>
@else
<div class="mt-4 rounded-lg border border-slate-200 bg-white p-6 text-center text-sm text-slate-500">
    Analisis NG untuk YEAR {{ $tahun }} akan tampil setelah data tahun tersebut tersedia.
</div>
@endif
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chartjs-plugin-datalabels@2"></script>
<script>
    const ngMonths = @json(array_values($monthLabels));
    const ngMonthlyValues = @json(array_values($monthlyTotals));
    const ngDefectLabels = @json(collect(array_keys($defectTotals))->map(fn ($key) => strtoupper(str_replace('_', ' ', $key)))->values());
    const ngDefectValues = @json(array_values($defectTotals));
    const ngDivisionLabels = @json(array_keys($divisionTotals));
    const ngDivisionValues = @json(array_values($divisionTotals));
    const ngToolRows = @json($toolNameTotals);
    const ngPercentShare = values => {
        const total = values.reduce((sum, value) => sum + Number(value || 0), 0);
        return values.map(value => total
            ? Math.round((Number(value || 0) / total) * 1000) / 10
            : 0);
    };
    const LABEL_BOX = (bg) => ({ anchor: ctx => (Number(ctx.dataset.data[ctx.dataIndex]) === 0 ? 'center' : 'end'), align: ctx => (Number(ctx.dataset.data[ctx.dataIndex]) === 0 ? 'top' : 'end'), offset: ctx => (Number(ctx.dataset.data[ctx.dataIndex]) === 0 ? 14 : 0), backgroundColor: bg, borderColor: '#7f7f7f', borderWidth: 1, borderRadius: 2, color: '#000000', font: { weight: 'bold', size: 11 }, padding: 3 });
    const LINE_LABEL = { display: ctx => Number(ctx.dataset.data[ctx.dataIndex]) !== 0, anchor: 'center', align: ctx => (Number(ctx.dataset.data[ctx.dataIndex]) === 0 ? 'bottom' : 'top'), offset: 4, backgroundColor: '#b7dee8', borderColor: '#7f7f7f', borderWidth: 1, borderRadius: 2, color: '#000000', font: { size: 10, weight: 'bold' }, padding: 2, formatter: v => Math.round(v) + '%' };
    if (window.Chart && window.ChartDataLabels) Chart.register(ChartDataLabels);

    const ngCanvasIds = { defect: 'ngDefectChart', division: 'ngDivisionChart', tool: 'ngToolChart' };
    const ngRanked = {
        defect: { labels: ngDefectLabels, values: ngDefectValues, barBox: '#ffff99', lineColor: '#c0504d' },
        division: { labels: ngDivisionLabels, values: ngDivisionValues, barBox: '#ffff99', lineColor: '#4f81bd' },
        tool: { labels: ngToolRows.map(row => row.label), values: ngToolRows.map(row => row.value), barBox: '#d99694', lineColor: '#4f81bd' },
    };
    const ngCharts = {};

    const makePareto = (canvasId, labels, values, percents, opt = {}) => {
        const canvas = document.getElementById(canvasId);
        if (!canvas || !window.Chart) return null;
        return new Chart(canvas, {
            data: {
                labels,
                datasets: [
                    { type: 'bar', label: 'Frekuensi', data: values, backgroundColor: opt.barColor ?? '#c4d79b', borderRadius: 2, maxBarThickness: 48, yAxisID: 'y', datalabels: LABEL_BOX(opt.barBox ?? '#ffff99') },
                    { type: 'line', label: '% dari Total NG', data: percents, borderColor: opt.lineColor ?? '#4f81bd', backgroundColor: opt.lineColor ?? '#4f81bd', pointRadius: 3, tension: 0.25, yAxisID: 'y1', datalabels: LINE_LABEL }
                ]
            },
            options: {
                responsive: true, maintainAspectRatio: false,
                plugins: { legend: { position: 'top', align: 'end' } },
                scales: {
                    x: { ticks: { autoSkip: false, maxRotation: 55, minRotation: 0 } },
                    y: { beginAtZero: true, title: { display: true, text: 'Frekuensi' }, ticks: { precision: 0 } },
                    y1: { beginAtZero: true, max: 100, position: 'right', grid: { drawOnChartArea: false }, ticks: { callback: value => value + '%' } }
                }
            }
        });
    };

    // Data diurutkan dari terbesar ke terkecil. Persentase selalu dihitung terhadap total seluruh data.
    const ngSortedRows = (key) => ngRanked[key].labels
        .map((label, index) => ({ label, value: Number(ngRanked[key].values[index] || 0) }))
        .sort((a, b) => b.value - a.value);

    const ngPercentOfTotal = (rows, grandTotal) => rows.map(row => grandTotal
        ? Math.round((row.value / grandTotal) * 1000) / 10
        : 0);

    const renderRanked = (key, limit) => {
        const chart = ngCharts[key];
        if (!chart) return;
        const rows = ngSortedRows(key);
        const grandTotal = rows.reduce((sum, row) => sum + row.value, 0);
        const shown = limit ? rows.slice(0, limit) : rows;
        chart.data.labels = shown.map(row => row.label);
        chart.data.datasets[0].data = shown.map(row => row.value);
        chart.data.datasets[1].data = ngPercentOfTotal(shown, grandTotal);
        chart.update();
    };

    const setupRankedChart = (key) => {
        if (!document.getElementById(ngCanvasIds[key])) return;

        const rows = ngSortedRows(key);
        const grandTotal = rows.reduce((sum, row) => sum + row.value, 0);
        ngCharts[key] = makePareto(
            ngCanvasIds[key],
            rows.map(row => row.label),
            rows.map(row => row.value),
            ngPercentOfTotal(rows, grandTotal),
            { barBox: ngRanked[key].barBox, lineColor: ngRanked[key].lineColor }
        );

        const select = document.getElementById('ngFilter-' + key);
        if (!select) return;
        if (!rows.length) {
            select.closest('.mb-2')?.classList.add('hidden');
            return;
        }

        for (let i = 1; i <= rows.length; i++) {
            select.add(new Option(i + ' data', String(i)));
        }
        select.add(new Option('Semua (' + rows.length + ')', 'all'));
        select.value = 'all';
        select.addEventListener('change', () => {
            renderRanked(key, select.value === 'all' ? null : Number(select.value));
        });
    };

    function toggleChartTitleForm(key) {
        document.getElementById('chartTitleForm-' + key)?.classList.toggle('hidden');
    }

    if (window.Chart) {
        Chart.defaults.font.family = 'Inter, ui-sans-serif, system-ui, sans-serif';
        Chart.defaults.color = '#333333';

        const monthlyCanvas = document.getElementById('ngMonthlyChart');
        if (monthlyCanvas) {
            ngCharts.monthly = new Chart(monthlyCanvas, {
                data: { labels: ngMonths, datasets: [
                    { type: 'bar', label: 'Frekuensi NG', data: ngMonthlyValues, backgroundColor: '#9bbb59', borderRadius: 2, yAxisID: 'y', datalabels: LABEL_BOX('#ffff99') },
                    { type: 'line', label: '% dari Total NG Tahunan', data: ngPercentShare(ngMonthlyValues), borderColor: '#4f81bd', backgroundColor: '#4f81bd', pointRadius: 3, datalabels: { display: false }, tension: 0.2, yAxisID: 'y1' }
                ] },
                options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'top', align: 'end' } }, scales: {
                    y: { beginAtZero: true, ticks: { precision: 0 } },
                    y1: { beginAtZero: true, max: 100, position: 'right', grid: { drawOnChartArea: false }, ticks: { callback: value => value + '%' } }
                } }
            });
        }

        ['defect', 'division', 'tool'].forEach(setupRankedChart);
    }

    function toggleExportNg() {
        const dropdown = document.getElementById('exportDropdownNg');
        const menu = document.getElementById('exportMenuNg');
        const button = dropdown?.querySelector('button[aria-controls="exportMenuNg"]');

        if (!menu || !button) {
            return;
        }

        const isOpen = menu.classList.toggle('hidden') === false;
        button.setAttribute('aria-expanded', String(isOpen));
    }

    document.addEventListener('click', function (event) {
        const dropdown = document.getElementById('exportDropdownNg');
        const menu = document.getElementById('exportMenuNg');
        const button = dropdown?.querySelector('button[aria-controls="exportMenuNg"]');

        if (dropdown && menu && !dropdown.contains(event.target)) {
            menu.classList.add('hidden');
            button?.setAttribute('aria-expanded', 'false');
        }
    });
</script>
@endsection