@extends('layouts.app')

@section('content')
@php
    $canEdit = auth()->user()?->role === 'admin';
    $route = $sheet['route'];
@endphp

<div class="feature-toolbar mb-4 min-w-0 rounded-xl border border-slate-200 bg-white p-3 shadow-sm sm:p-4">
    <div class="min-w-0">
        <div class="min-w-0">
            <p class="text-xs font-semibold uppercase tracking-wide text-blue-700">Data Inventory Alat Ukur</p>
            <h1 class="mt-1 text-lg font-bold text-slate-900 sm:text-xl">{{ $sheet['menu'] }}</h1>
        </div>

        <div class="inventory-toolbar-controls mt-3">
            <form method="GET" class="grid min-w-0 grid-cols-2 items-end gap-2 sm:flex sm:flex-wrap">
                

@if($route === 'spp')
                    <label class="min-w-0 text-[10px] font-medium uppercase tracking-wide text-slate-600 sm:w-32">
                        Status SPP
                        <select name="status_spp" class="mt-1 min-w-0 w-full rounded-md border-slate-300 text-sm sm:text-xs">
                            <option value="">Semua status</option>
                            @foreach(['OPEN', 'CLOSED', 'CANCEL', 'RE-SPP'] as $statusOption)
                                <option value="{{ $statusOption }}" @selected(($statusSpp ?? '') === $statusOption)>{{ $statusOption }}</option>
                            @endforeach
                        </select>
                    </label>
                @endif

                @if($route === 'rekap-alat-ukur')
                    <input type="text" name="search" value="{{ $search ?? '' }}" placeholder="Cari kode / nama"
                           class="min-w-0 w-full rounded-md border-slate-300 text-sm sm:w-40 sm:text-xs">
                    <select name="kategori" class="min-w-0 w-full rounded-md border-slate-300 text-sm sm:w-36 sm:text-xs">
                        <option value="">Semua kategori</option>
                        @foreach($kategoriOptions ?? [] as $opt)
                            <option value="{{ $opt }}" @selected(($kategori ?? '') === $opt)>{{ $opt }}</option>
                        @endforeach
                    </select>
                @endif

                @if($route === 'kedatangan')
                    <label class="min-w-0 text-[10px] font-medium uppercase tracking-wide text-slate-600 sm:w-64 md:w-72">
                        Tool Name
                        <input type="text" name="tool_name" value="{{ $toolName ?? '' }}" placeholder="Cari Tool Name"
                               class="mt-1 min-w-0 w-full rounded-md border-slate-300 text-sm sm:text-xs">
                    </label>
                @endif

                @if(!empty($sheet['filter_column']))
                    <label class="min-w-0 text-[10px] font-medium uppercase tracking-wide text-slate-600 sm:w-32">
                        Year
                        <select name="tahun" class="mt-1 min-w-0 w-full rounded-md border-slate-300 text-sm sm:text-xs">
                            @foreach($tahunOptions as $y)
                                <option value="{{ $y }}" @selected($tahun === $y)>{{ $y }}</option>
                            @endforeach
                        </select>
                    </label>
                    @if($sheet['filter_column'] !== 'year')
                        <label class="min-w-0 text-[10px] font-medium uppercase tracking-wide text-slate-600 sm:w-32">
                            Month
                            <select name="bulan" class="mt-1 min-w-0 w-full rounded-md border-slate-300 text-sm sm:text-xs">
                                <option value="">Semua bulan</option>
                                @foreach(range(1, 12) as $m)
                                    <option value="{{ $m }}" @selected($bulan === $m)>{{ $m }}</option>
                                @endforeach
                            </select>
                        </label>
                    @endif
                @endif

                <button class="col-span-2 inline-flex items-center justify-center whitespace-nowrap rounded-lg bg-blue-600 px-3 py-2 text-xs font-semibold text-white hover:bg-blue-700 sm:col-span-1 sm:py-1.5">Tampilkan</button>
            </form>

            @if($canEdit)
                <div class="inventory-toolbar-actions">
                <a href="{{ route('DataInventoryAlatUkur.' . $route . '.import.form') }}"
                   class="inline-flex min-w-0 items-center justify-center whitespace-nowrap rounded-lg border border-blue-600 px-2.5 py-2 text-[11px] font-semibold text-blue-700 transition hover:bg-blue-50 sm:px-3 sm:py-1.5 sm:text-xs">Impor Excel</a>
                <a href="{{ route('DataInventoryAlatUkur.' . $route . '.export', request()->query()) }}"
                   class="inline-flex min-w-0 items-center justify-center whitespace-nowrap rounded-lg bg-blue-600 px-2.5 py-2 text-[11px] font-semibold text-white transition hover:bg-blue-700 sm:px-3 sm:py-1.5 sm:text-xs">Ekspor Excel</a>
                <a href="{{ route('DataInventoryAlatUkur.' . $route . '.create') }}"
                   class="inline-flex min-w-0 items-center justify-center whitespace-nowrap rounded-lg bg-blue-600 px-2.5 py-2 text-[11px] font-semibold text-white transition hover:bg-blue-700 sm:px-3 sm:py-1.5 sm:text-xs">+ Tambah</a>
                </div>
            @endif
        </div>
    
</div>
</div>

@if(in_array($route, ['spp', 'kedatangan'], true))
    <section class="mt-4 mb-5 flex min-w-0 flex-col gap-3 rounded-xl border border-blue-200 bg-blue-50 p-4 shadow-sm sm:flex-row sm:items-center sm:justify-between">
        <div class="min-w-0"><h2 class="text-sm font-semibold text-blue-900">Grafik {{ $route === 'spp' ? 'SPP' : 'Kedatangan' }} — {{ $tahun }}</h2><p class="mt-1 text-xs text-blue-800">Grafik mengikuti data List Up tahun yang dipilih.</p></div>
        <a href="{{ route('DataInventoryAlatUkur.chart', ['jenis' => $route, 'tahun' => $tahun]) }}" class="inline-flex w-full shrink-0 items-center justify-center rounded bg-blue-700 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-800 sm:w-auto">Lihat grafik {{ $route === 'spp' ? 'SPP' : 'Kedatangan' }}</a>
    </section>
@endif


@if($route === 'spp')
    <div class="spp-status-legend mb-4 flex flex-wrap items-center gap-2 rounded-xl border border-slate-200 bg-white px-3 py-2.5 shadow-sm" aria-label="Legenda status SPP">
        <span class="mr-1 text-xs font-semibold text-slate-600">MARKING STATUS</span>
        @foreach([
            'OPEN' => '#FFFFFF',
            'RE-SPP' => '#FF66FF',
            'CLOSED' => '#00B0F0',
            'CANCEL' => '#FFFF00',
        ] as $statusLabel => $statusColor)
            <span class="inline-flex items-center gap-1.5 rounded border border-slate-200 px-2 py-1 text-[11px] font-medium text-slate-800">
                <span class="h-3.5 w-4 rounded-sm border border-slate-400" style="background-color: {{ $statusColor }}"></span>
                {{ $statusLabel }}
            </span>
        @endforeach
    </div>
@endif

@if(session('success'))
    <div data-auto-dismiss class="mb-3 rounded-md bg-green-50 px-3 py-2 text-xs text-green-700">{{ session('success') }}</div>
@endif
@if(session('error'))
    <div class="mb-3 rounded-md bg-red-50 px-3 py-2 text-xs text-red-700">{{ session('error') }}</div>
@endif
@if(session('importWarnings'))
    <details class="mb-3 rounded-xl border border-amber-200 bg-white p-4">
        <summary class="cursor-pointer text-xs font-semibold text-amber-800">Catatan impor ({{ count(session('importWarnings')) }})</summary>
        <ul class="mt-3 list-inside list-disc space-y-1 text-xs text-slate-600">
            @foreach(session('importWarnings') as $warning)<li>{{ $warning }}</li>@endforeach
        </ul>
    </details>
@endif

@include('DataInventoryAlatUkur.TableGeneric')
@endsection







