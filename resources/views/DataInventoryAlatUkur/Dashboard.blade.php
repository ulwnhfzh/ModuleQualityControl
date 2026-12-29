@extends('layouts.app')

@section('content')
@php
    $sppMax = max(1, (int) $spp->max('total'));
    $arrivalMax = max(1, (int) collect($arrivals)->max('total'));
@endphp
<div class="space-y-5">
    <header class="flex flex-col gap-3 rounded-xl border border-slate-200 bg-white p-5 shadow-sm sm:flex-row sm:items-end sm:justify-between">
        <div><p class="text-xs font-semibold uppercase tracking-wide text-blue-700">Data Inventory Alat Ukur</p><h1 class="mt-1 text-xl font-bold text-slate-900">Ringkasan SPP & Kedatangan</h1><p class="mt-1 text-sm text-slate-500">Ringkasan operasional dari sheet grafik pada workbook.</p></div>
        <form method="GET" class="flex items-center gap-2"><label for="tahun" class="text-sm font-medium text-slate-600">Tahun</label><select id="tahun" name="tahun" class="rounded-lg border-slate-300 text-sm" onchange="this.form.submit()">@foreach($years as $option)<option value="{{ $option }}" @selected($year === (int) $option)>{{ $option }}</option>@endforeach</select></form>
    </header>

    @if($requiresMigration)
        <div class="rounded-xl border border-amber-300 bg-amber-50 p-4 text-sm text-amber-950">
            <strong>Database inventaris belum disiapkan.</strong>
            <p class="mt-1">Jalankan <code class="rounded bg-amber-100 px-1 py-0.5">php artisan migrate</code> dari folder proyek, lalu muat ulang halaman ini.</p>
        </div>
    @endif

    <div class="grid gap-3 sm:grid-cols-3">
        <div class="min-h-32 rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
            <p class="text-sm text-slate-500">Data SPP</p>
            <p class="mt-1 text-2xl font-bold text-slate-900">{{ number_format($totalCount) }}</p>
            <p class="mt-1 text-xs text-slate-500">Total data SPP</p>
        </div>

        <div class="min-h-32 rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
            <p class="text-sm text-slate-500">Total item alat ukur</p>
            <p class="mt-1 text-2xl font-bold text-slate-900">{{ number_format($toolCount) }}</p>
            <p class="mt-1 text-xs text-slate-500">Seluruh alat ukur</p>
        </div>

        <div class="min-h-32 rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
            <div class="flex items-baseline justify-between gap-3">
                <p class="text-sm text-slate-500">Data status SPP</p>
                <p class="text-2xl font-bold text-slate-900">{{ number_format($sppCount) }}</p>
            </div>
            <div class="mt-4 flex flex-wrap items-center justify-between gap-x-4 gap-y-2 border-t border-slate-200 pt-3">
                @foreach(['CANCEL' => 'Cancel', 'CLOSE' => 'Closed', 'OPEN' => 'Open'] as $prefix => $label)
                    <div class="flex items-center gap-2 text-sm">
                        <span class="text-slate-500">{{ $label }}</span>
                        <strong class="text-slate-900">{{ number_format($spp->filter(fn ($item) => str_starts_with(strtoupper(trim((string) $item->status_spp)), $prefix))->sum('total')) }}</strong>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    <div class="grid gap-5 xl:grid-cols-2">
        <section class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <h2 class="font-bold text-slate-900">SPP menurut status — {{ $year }}</h2>
            <p class="mb-5 mt-1 text-xs text-slate-500">Rekap dari sheet GRAFIK SPP.</p>
            @forelse($spp as $item)
                @php
                    $statusKey = strtoupper(trim((string) $item->status_spp));
                    $statusColor = match (true) {
                        str_starts_with($statusKey, 'CANCEL') => '#EAB308',
                        str_starts_with($statusKey, 'CLOSED'), str_starts_with($statusKey, 'CLOSE') => '#0EA5E9',
                        str_starts_with($statusKey, 'RE-SPP') => '#D946EF',
                        str_starts_with($statusKey, 'OPEN') => '#94A3B8',
                        default => '#64748B',
                    };
                @endphp
                <div class="mb-4 grid grid-cols-[minmax(72px,110px)_minmax(48px,1fr)_36px] items-center gap-3 text-sm"><span class="truncate text-slate-600">{{ $item->status_spp ?: 'Belum ada status' }}</span><div class="h-2.5 overflow-hidden rounded-full bg-slate-100"><div class="h-full rounded-full" style="width: {{ round($item->total / $sppMax * 100) }}%;background-color: {{ $statusColor }}"></div></div><strong class="text-right tabular-nums text-slate-800">{{ $item->total }}</strong></div>
            @empty<p class="py-8 text-center text-sm text-slate-500">Belum ada data SPP untuk tahun ini.</p>@endforelse
        </section>

        <section class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <h2 class="font-bold text-slate-900">Kedatangan per bulan — {{ $year }}</h2>
            <p class="mb-5 mt-1 text-xs text-slate-500">Jumlah Number Reg unik pada tanggal penerimaan per bulan.</p>
            <div class="flex h-52 items-end gap-2 border-b border-slate-200 px-1">
                @foreach($arrivals as $month)
                    <div class="flex h-full min-w-0 flex-1 flex-col items-center justify-end gap-1"><span class="text-[10px] text-slate-500">{{ $month['total'] ?: '' }}</span><div class="w-full max-w-8 rounded-t bg-emerald-500" style="height: {{ $month['total'] ? max(3, round($month['total'] / $arrivalMax * 75)) : 1 }}%"></div><span class="mb-1 text-[10px] text-slate-500">{{ $month['label'] }}</span></div>
                @endforeach
            </div>
        </section>
    </div>
</div>
@endsection
