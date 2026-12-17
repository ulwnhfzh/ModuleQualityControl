@extends('layouts.app')

@section('content')
@php
    $canEdit = auth()->user()?->role === 'admin';
    $route = $sheet['route'];
@endphp

<div class="feature-toolbar mb-4 min-w-0 rounded-xl border border-slate-200 bg-white p-3 shadow-sm sm:p-4">
    <div class="flex min-w-0 flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div class="min-w-0">
            <p class="text-xs font-semibold uppercase tracking-wide text-blue-700">Data Inventory Alat Ukur</p>
            <h1 class="mt-1 text-lg font-bold text-slate-900 sm:text-xl">{{ $sheet['menu'] }}</h1>
        </div>

        <div class="flex min-w-0 flex-wrap items-end gap-2">
            <form method="GET" class="flex w-full flex-wrap items-end gap-2 sm:w-auto">
                @if($route === 'rekap-alat-ukur')
                    <input type="text" name="search" value="{{ $search ?? '' }}" placeholder="Cari kode / nama"
                           class="min-w-0 flex-1 rounded-md border-slate-300 text-sm sm:flex-none sm:text-xs">
                    <select name="kategori" class="min-w-0 flex-1 rounded-md border-slate-300 text-sm sm:flex-none sm:text-xs">
                        <option value="">Semua kategori</option>
                        @foreach($kategoriOptions ?? [] as $opt)
                            <option value="{{ $opt }}" @selected(($kategori ?? '') === $opt)>{{ $opt }}</option>
                        @endforeach
                    </select>
                @endif

                @if(!empty($sheet['filter_column']))
                    <select name="tahun" class="min-w-0 flex-1 rounded-md border-slate-300 text-sm sm:flex-none sm:text-xs">
                        <option value="">Semua tahun</option>
                        @foreach($tahunOptions as $y)
                            <option value="{{ $y }}" @selected($tahun === $y)>{{ $y }}</option>
                        @endforeach
                    </select>
                    @if($sheet['filter_column'] !== 'year')
                        <select name="bulan" class="min-w-0 flex-1 rounded-md border-slate-300 text-sm sm:flex-none sm:text-xs">
                            <option value="">Semua bulan</option>
                            @foreach(range(1, 12) as $m)
                                <option value="{{ $m }}" @selected($bulan === $m)>{{ $m }}</option>
                            @endforeach
                        </select>
                    @endif
                @endif

                <button class="rounded-lg bg-slate-900 px-3 py-2 text-sm font-semibold text-white hover:bg-slate-700 sm:py-1.5 sm:text-xs">Tampilkan</button>
            </form>

            @if($canEdit)
                <a href="{{ route('DataInventoryAlatUkur.import.form') }}"
                   class="flex-1 rounded-lg border border-slate-300 px-3 py-2 text-center text-sm font-semibold text-slate-700 hover:bg-slate-50 sm:flex-none sm:py-1.5 sm:text-xs">Impor Excel</a>
                <a href="{{ route('DataInventoryAlatUkur.' . $route . '.create') }}"
                   class="flex-1 rounded-lg bg-blue-600 px-3 py-2 text-center text-sm font-semibold text-white hover:bg-blue-700 sm:flex-none sm:py-1.5 sm:text-xs">+ Tambah</a>
            @endif
        </div>
    </div>
</div>

@if(session('success'))
    <div class="mb-3 rounded-md bg-green-50 px-3 py-2 text-xs text-green-700">{{ session('success') }}</div>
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
