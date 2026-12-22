@extends('layouts.guest_app')

@section('content')

<section class="mb-4 overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
    <div class="flex flex-col gap-4 bg-white p-4 sm:p-5 lg:flex-row lg:items-center lg:justify-between">
        <div class="min-w-0">
            <p class="mb-1 text-[10px] font-bold uppercase tracking-[0.16em] text-blue-700">QC Measurement Tools</p>
            <h1 class="text-lg font-bold leading-tight text-slate-900 sm:text-xl">Informasi Alat Ukur & Kualitas</h1>
            <p class="mt-1 max-w-3xl text-xs leading-relaxed text-slate-600 sm:text-sm">
                Aplikasi ini membantu operator melihat data alat ukur, jadwal pemeriksaan, hasil produksi, dan ringkasan NG.
                Pilih menu sesuai kebutuhan, lalu cari data berdasarkan nama atau tahun.
            </p>
        </div>
        <div class="flex shrink-0 items-center gap-2 self-start rounded-full border border-blue-200 bg-white px-3 py-2 text-xs font-semibold text-blue-800 lg:self-center">
            <span class="h-2 w-2 rounded-full bg-blue-600"></span> Mode lihat saja
        </div>
    </div>
    <div class="grid grid-cols-1 gap-3 border-t border-slate-200 bg-slate-50 p-3 sm:grid-cols-3 sm:p-4">
        <div class="rounded-lg border border-slate-200 bg-white p-3"><p class="text-xs font-semibold text-slate-800">1. Data alat</p><p class="mt-1 text-[11px] leading-relaxed text-slate-500">Cari master alat ukur dan lihat data produksi.</p></div>
        <div class="rounded-lg border border-slate-200 bg-white p-3"><p class="text-xs font-semibold text-slate-800">2. Jadwal pemeriksaan</p><p class="mt-1 text-[11px] leading-relaxed text-slate-500">Periksa jadwal verifikasi dan kalibrasi alat atau mesin.</p></div>
        <div class="rounded-lg border border-slate-200 bg-white p-3"><p class="text-xs font-semibold text-slate-800">3. Analisis kualitas</p><p class="mt-1 text-[11px] leading-relaxed text-slate-500">Lihat tren NG dan data List Up untuk tahun terpilih.</p></div>
    </div>
</section>

{{-- ============================================ --}}
{{-- CARD 2: FILTER --}}
{{-- ============================================ --}}
<div class="feature-toolbar mb-3 rounded-xl border border-slate-200 bg-white p-3 shadow-sm sm:p-4">
    <form method="GET" action="{{ route('guest.index') }}" class="grid min-w-0 grid-cols-1 items-end gap-3 sm:grid-cols-[minmax(0,1fr)_160px_auto]">
        <input type="hidden" name="tab" value="{{ $tab }}">

        <label class="min-w-0 text-[11px] font-semibold text-slate-600">
            Cari data
            <span class="mt-1 block">
                <input type="text" name="search" value="{{ $search }}"
                   placeholder="Nama alat, divisi, mesin, atau jadwal"
                   class="h-10 w-full rounded-lg border border-slate-200 bg-slate-50 px-3 text-sm font-normal text-slate-700 placeholder:text-slate-400 focus:border-blue-500 focus:bg-white focus:outline-none focus:ring-2 focus:ring-blue-500">
            </span>
        </label>

        <label class="text-[11px] font-semibold text-slate-600">
            Tahun data
            <select name="tahun" class="mt-1 h-10 w-full rounded-lg border border-slate-200 bg-slate-50 px-3 text-sm font-medium text-slate-700 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500">
                @for($y = date('Y'); $y >= date('Y') - 5; $y--)
                    <option value="{{ $y }}" {{ $tahun == $y ? 'selected' : '' }}>Tahun {{ $y }}</option>
                @endfor
            </select>
        </label>

        <button type="submit" class="inline-flex h-10 items-center justify-center gap-2 rounded-lg bg-blue-600 px-5 text-sm font-semibold text-white transition hover:bg-blue-700">
            <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
            </svg>
            <span>Cari</span>
        </button>
    </form>
</div>

{{-- ============================================ --}}
{{-- CARD 3: TAB --}}
{{-- ============================================ --}}
<div class="mb-4 rounded-xl border border-slate-200 bg-white p-3 shadow-sm sm:p-4">
    <div class="mb-3">
        <h2 class="text-sm font-bold text-slate-800">Pilih data yang ingin dilihat</h2>
        <p class="mt-1 text-xs text-slate-500">Menu dikelompokkan berdasarkan pekerjaan operator.</p>
    </div>
    <div class="grid grid-cols-1 gap-3 lg:grid-cols-3">
        @php
            $tabs = [
                'semua' => ['label' => 'Semua Data', 'icon' => 'M4 6h16M4 10h16M4 14h16M4 18h16'],
                'induk' => ['label' => 'Master Alat', 'icon' => 'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2'],
                'verifikasi' => ['label' => 'Jadwal Verifikasi', 'icon' => 'M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z'],
                'internal' => ['label' => 'Kalibrasi Internal', 'icon' => 'M12 8v8m-4-4h8m5-1a9 9 0 11-18 0 9 9 0 0118 0z'],
                'eksternal' => ['label' => 'Kalibrasi Eksternal', 'icon' => 'M9 17V7m0 10a2 2 0 01-2 2H5a2 2 0 01-2-2V7a2 2 0 012-2h2a2 2 0 012 2m0 10a2 2 0 002 2h2a2 2 0 002-2M9 7a2 2 0 012-2h2a2 2 0 012 2m0 10V7m0 10a2 2 0 002 2h2a2 2 0 002-2V7a2 2 0 00-2-2h-2a2 2 0 00-2 2'],
                'mesin' => ['label' => 'Jadwal Mesin', 'icon' => 'M12 8v8m-4-4h8m5-1a9 9 0 11-18 0 9 9 0 0118 0z'],
                'produksi' => ['label' => 'Data All Produksi', 'icon' => 'M4 5h16M4 10h16M4 15h10M4 20h10'],
                'ng' => ['label' => 'Analisis NG', 'icon' => 'M3 3v18h18M7 14l4-4 4 4 6-7'],
            ];
            $tabGroups = [
                'Data & Produksi' => ['description' => 'Lihat daftar alat dan hasil produksi.', 'tabs' => ['semua', 'induk', 'produksi']],
                'Jadwal Pemeriksaan' => ['description' => 'Lihat jadwal verifikasi, kalibrasi, dan mesin.', 'tabs' => ['verifikasi', 'internal', 'eksternal', 'mesin']],
                'Analisis Kualitas' => ['description' => 'Pantau jumlah NG dan sumber masalahnya.', 'tabs' => ['ng']],
            ];
        @endphp

        @foreach($tabGroups as $groupTitle => $group)
        <section class="flex min-w-0 flex-col rounded-lg border border-slate-200 bg-slate-50 p-3">
            <h2 class="text-xs font-bold text-slate-800">{{ $groupTitle }}</h2>
            <p class="mt-1 text-[11px] leading-relaxed text-slate-500">{{ $group['description'] }}</p>
            <div class="mt-3 flex flex-wrap gap-2">
                @foreach($group['tabs'] as $key)
                    @php $item = $tabs[$key]; $isActive = $tab == $key; @endphp
                    <a href="{{ route('guest.index', ['tab' => $key, 'search' => $search, 'tahun' => $tahun]) }}"
                       class="inline-flex h-9 items-center gap-2 rounded-lg border px-3 py-2 text-xs font-semibold transition {{ $isActive ? 'border-blue-600 text-white shadow-sm' : 'border-slate-200 bg-white text-slate-600 hover:border-blue-300 hover:bg-blue-50' }}"
                       @if($isActive) style="background-color:#0070f2;" aria-current="page" @endif>
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="{{ $item['icon'] }}" />
                        </svg>
                        <span>{{ $item['label'] }}</span>
                    </a>
                @endforeach
            </div>
        </section>
        @endforeach
    </div>
</div>

{{-- ============================================ --}}
{{-- HASIL PENCARIAN --}}
{{-- ============================================ --}}
@if($search !== '')
<div class="mb-4 px-4 py-2.5 bg-amber-50 border border-amber-200 rounded-lg text-sm text-amber-800">
    Hasil pencarian untuk: <strong>"{{ $search }}"</strong>
    @if($tahun)
        &middot; Tahun <strong>{{ $tahun }}</strong>
    @endif
</div>
@endif

{{-- ============================================ --}}
{{-- STYLE HEADER TABEL --}}
{{-- ============================================ --}}
@php
    $thStyle = 'background-color:#0070f2; color:#ffffff; font-weight:700; padding:10px 8px; font-size:10px; text-transform:uppercase; border:1px solid #0054b5;';
    $thStyleTotal = 'background-color:#0070f2; color:#ffffff; font-weight:700; padding:10px 8px; font-size:10px; text-transform:uppercase; border:1px solid #0054b5;';
    $tdStyle = 'padding:8px 8px; border:1px solid #d9d9d9;';
    $tfootStyle = 'background-color:#eaf3fc; color:#1d2d3e; font-weight:700; padding:12px 8px; font-size:11px; border:1px solid #d9d9d9;';
@endphp

{{-- ============ TAB: INDUK ============ --}}
@if(isset($data['induk']))
<div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden mb-4">
    <div class="px-5 py-3.5 border-b border-slate-100 flex items-center justify-between bg-blue-50">
        <div class="flex items-center gap-3">
            <div class="w-8 h-8 rounded-lg flex items-center justify-center text-white shrink-0" style="background-color:#2563eb;">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                </svg>
            </div>
            <h2 class="font-bold text-slate-800 text-sm">Daftar Induk Alat Ukur</h2>
        </div>
        <span class="text-xs font-semibold text-blue-700 bg-blue-100 px-3 py-1 rounded-full">{{ $data['induk']->count() }} alat</span>
    </div>
    <div class="overflow-x-auto table-sticky-scroll">
        <table class="data-grid w-full text-xs text-left whitespace-nowrap min-w-[1200px]">
            <thead>
                <tr>
                    <th style="{{ $thStyle }}">No</th>
                    <th style="{{ $thStyle }} min-width:180px;">Tool Name</th>
                    <th style="{{ $thStyle }}">Kategori</th>
                    <th style="{{ $thStyle }} text-align:center;">QA 1</th>
                    <th style="{{ $thStyle }} text-align:center;">QA 1.2</th>
                    <th style="{{ $thStyle }} text-align:center;">QA 2</th>
                    <th style="{{ $thStyle }} text-align:center;">QA INC</th>
                    <th style="{{ $thStyle }} text-align:center;">QA INSP</th>
                    <th style="{{ $thStyle }} text-align:center;">PPIC 1</th>
                    <th style="{{ $thStyle }} text-align:center;">PPIC 2</th>
                    <th style="{{ $thStyle }} text-align:center;">LINE SCC</th>
                    <th style="{{ $thStyle }} text-align:center;">P1</th>
                    <th style="{{ $thStyle }} text-align:center;">P2</th>
                    <th style="{{ $thStyle }} text-align:center;">P3</th>
                    <th style="{{ $thStyle }} text-align:center;">P5</th>
                    <th style="{{ $thStyle }} text-align:center;">P6</th>
                    <th style="{{ $thStyle }} text-align:center;">P7</th>
                    <th style="{{ $thStyle }} text-align:center;">P8</th>
                    <th style="{{ $thStyle }} text-align:center;">ENG</th>
                    <th style="{{ $thStyleTotal }} text-align:center;">Total</th>
                </tr>
            </thead>
            <tbody>
                @forelse($data['induk'] as $i => $row)
                <tr class="{{ $i % 2 == 0 ? 'bg-white' : 'bg-slate-50' }} hover:bg-blue-50 transition">
                    <td style="{{ $tdStyle }}" class="font-semibold">{{ $i + 1 }}</td>
                    <td style="{{ $tdStyle }}" class="font-medium">{{ strtoupper($row->tool_name) }}</td>
                    <td style="{{ $tdStyle }}" class="text-slate-600">{{ $row->category }}</td>
                    <td style="{{ $tdStyle }}" class="text-center">{{ $row->qa_1 ?: '-' }}</td>
                    <td style="{{ $tdStyle }}" class="text-center">{{ $row->qa_1_2 ?: '-' }}</td>
                    <td style="{{ $tdStyle }}" class="text-center">{{ $row->qa_2 ?: '-' }}</td>
                    <td style="{{ $tdStyle }}" class="text-center">{{ $row->qa_inc ?: '-' }}</td>
                    <td style="{{ $tdStyle }}" class="text-center">{{ $row->qa_insp ?: '-' }}</td>
                    <td style="{{ $tdStyle }}" class="text-center">{{ $row->ppic_1 ?: '-' }}</td>
                    <td style="{{ $tdStyle }}" class="text-center">{{ $row->ppic_2 ?: '-' }}</td>
                    <td style="{{ $tdStyle }}" class="text-center">{{ $row->line_scc ?: '-' }}</td>
                    <td style="{{ $tdStyle }}" class="text-center">{{ $row->p1 ?: '-' }}</td>
                    <td style="{{ $tdStyle }}" class="text-center">{{ $row->p2 ?: '-' }}</td>
                    <td style="{{ $tdStyle }}" class="text-center">{{ $row->p3 ?: '-' }}</td>
                    <td style="{{ $tdStyle }}" class="text-center">{{ $row->p5 ?: '-' }}</td>
                    <td style="{{ $tdStyle }}" class="text-center">{{ $row->p6 ?: '-' }}</td>
                    <td style="{{ $tdStyle }}" class="text-center">{{ $row->p7 ?: '-' }}</td>
                    <td style="{{ $tdStyle }}" class="text-center">{{ $row->p8 ?: '-' }}</td>
                    <td style="{{ $tdStyle }}" class="text-center">{{ $row->eng ?: '-' }}</td>
                    <td style="{{ $tdStyle }}" class="text-center font-bold text-gray-900 bg-gray-100">{{ $row->total ?? 0 }}</td>
                </tr>
                @empty
                <tr>
                    <td colspan="20" class="text-center py-8 text-slate-400 text-sm">Tidak ada data induk untuk filter ini.</td>
                </tr>
                @endforelse
            </tbody>
            @if($data['induk']->count() > 0)
            <tfoot>
                <tr style="background-color:#eaf3fc; color:#1d2d3e;">
                    <td colspan="3" style="{{ $tfootStyle }} text-align:center;">TOTAL</td>
                    <td style="{{ $tfootStyle }} text-align:center;">{{ $data['induk_total']['qa_1'] }}</td>
                    <td style="{{ $tfootStyle }} text-align:center;">{{ $data['induk_total']['qa_1_2'] }}</td>
                    <td style="{{ $tfootStyle }} text-align:center;">{{ $data['induk_total']['qa_2'] }}</td>
                    <td style="{{ $tfootStyle }} text-align:center;">{{ $data['induk_total']['qa_inc'] }}</td>
                    <td style="{{ $tfootStyle }} text-align:center;">{{ $data['induk_total']['qa_insp'] }}</td>
                    <td style="{{ $tfootStyle }} text-align:center;">{{ $data['induk_total']['ppic_1'] }}</td>
                    <td style="{{ $tfootStyle }} text-align:center;">{{ $data['induk_total']['ppic_2'] }}</td>
                    <td style="{{ $tfootStyle }} text-align:center;">{{ $data['induk_total']['line_scc'] }}</td>
                    <td style="{{ $tfootStyle }} text-align:center;">{{ $data['induk_total']['p1'] }}</td>
                    <td style="{{ $tfootStyle }} text-align:center;">{{ $data['induk_total']['p2'] }}</td>
                    <td style="{{ $tfootStyle }} text-align:center;">{{ $data['induk_total']['p3'] }}</td>
                    <td style="{{ $tfootStyle }} text-align:center;">{{ $data['induk_total']['p5'] }}</td>
                    <td style="{{ $tfootStyle }} text-align:center;">{{ $data['induk_total']['p6'] }}</td>
                    <td style="{{ $tfootStyle }} text-align:center;">{{ $data['induk_total']['p7'] }}</td>
                    <td style="{{ $tfootStyle }} text-align:center;">{{ $data['induk_total']['p8'] }}</td>
                    <td style="{{ $tfootStyle }} text-align:center;">{{ $data['induk_total']['eng'] }}</td>
                    <td style="{{ $tfootStyle }} text-align:center;">{{ $data['induk_total']['total'] }}</td>
                </tr>
            </tfoot>
            @endif
        </table>
    </div>
</div>
@endif

{{-- ============ TAB: VERIFIKASI ============ --}}
@if(isset($data['verifikasi']))
<div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden mb-4">
    <div class="px-5 py-3.5 border-b border-slate-100 flex items-center justify-between bg-blue-50">
        <div class="flex items-center gap-3">
            <div class="w-8 h-8 rounded-lg flex items-center justify-center text-white shrink-0" style="background-color:#0070f2;">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </div>
            <h2 class="font-bold text-slate-800 text-sm">Jadwal Verification</h2>
        </div>
        <span class="text-xs font-semibold text-blue-700 bg-blue-100 px-3 py-1 rounded-full">{{ $data['verifikasi']->count() }} jadwal</span>
    </div>
    <div class="overflow-x-auto table-sticky-scroll">
        <table class="data-grid w-full text-xs text-left whitespace-nowrap min-w-[900px]">
            <thead>
                <tr>
                    <th style="{{ $thStyle }} width:50px;">No</th>
                    <th style="{{ $thStyle }} min-width:180px;">Tool Name</th>
                    <th style="{{ $thStyle }} width:120px;">Type</th>
                    <th style="{{ $thStyle }} width:140px;">Tanggal</th>
                    <th style="{{ $thStyleTotal }} text-align:center; width:80px;">Total</th>
                </tr>
            </thead>
            <tbody>
                @forelse($data['verifikasi'] as $i => $row)
                <tr class="{{ $i % 2 == 0 ? 'bg-white' : 'bg-slate-50' }} hover:bg-blue-50 transition">
                    <td style="{{ $tdStyle }}" class="font-semibold">{{ $i + 1 }}</td>
                    <td style="{{ $tdStyle }}" class="font-medium">{{ strtoupper($row->tool_name) }}</td>
                    <td style="{{ $tdStyle }}" class="text-slate-600">{{ ucfirst($row->tipe ?? '-') }}</td>
                    <td style="{{ $tdStyle }}" class="text-slate-600">{{ $row->tanggal ?? '-' }}</td>
                    <td style="{{ $tdStyle }}" class="text-center font-bold text-gray-900 bg-gray-100">{{ $row->total ?? 0 }}</td>
                </tr>
                @empty
                <tr>
                    <td colspan="5" class="text-center py-8 text-slate-400 text-sm">Tidak ada data verifikasi untuk filter ini.</td>
                </tr>
                @endforelse
            </tbody>
            @if($data['verifikasi']->count() > 0)
            <tfoot>
                <tr style="background-color:#eaf3fc; color:#1d2d3e;">
                    <td colspan="4" style="{{ $tfootStyle }} text-align:center;">TOTAL</td>
                    <td style="{{ $tfootStyle }} text-align:center;">{{ $data['verifikasi_total']['total'] }}</td>
                </tr>
            </tfoot>
            @endif
        </table>
    </div>
</div>
@endif

{{-- ============ TAB: INTERNAL ============ --}}
@if(isset($data['internal']))
<div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden mb-4">
    <div class="px-5 py-3.5 border-b border-slate-100 flex items-center justify-between bg-purple-50">
        <div class="flex items-center gap-3">
            <div class="w-8 h-8 rounded-lg flex items-center justify-center text-white shrink-0" style="background-color:#9333ea;">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" />
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                </svg>
            </div>
            <h2 class="font-bold text-slate-800 text-sm">Kalibrasi Internal</h2>
        </div>
        <span class="text-xs font-semibold text-purple-700 bg-purple-100 px-3 py-1 rounded-full">{{ $data['internal']->count() }} jadwal</span>
    </div>
    <div class="overflow-x-auto table-sticky-scroll">
        <table class="data-grid w-full text-xs text-left whitespace-nowrap min-w-[1000px]">
            <thead>
                <tr>
                    <th style="{{ $thStyle }} width:50px;">No</th>
                    <th style="{{ $thStyle }} min-width:180px;">Tool Name</th>
                    <th style="{{ $thStyle }} text-align:center;">Jan</th>
                    <th style="{{ $thStyle }} text-align:center;">Feb</th>
                    <th style="{{ $thStyle }} text-align:center;">Mar</th>
                    <th style="{{ $thStyle }} text-align:center;">Apr</th>
                    <th style="{{ $thStyle }} text-align:center;">May</th>
                    <th style="{{ $thStyle }} text-align:center;">Jun</th>
                    <th style="{{ $thStyle }} text-align:center;">Jul</th>
                    <th style="{{ $thStyle }} text-align:center;">Aug</th>
                    <th style="{{ $thStyle }} text-align:center;">Sep</th>
                    <th style="{{ $thStyle }} text-align:center;">Oct</th>
                    <th style="{{ $thStyle }} text-align:center;">Nov</th>
                    <th style="{{ $thStyle }} text-align:center;">Dec</th>
                    <th style="{{ $thStyleTotal }} text-align:center;">Qty</th>
                </tr>
            </thead>
            <tbody>
                @forelse($data['internal'] as $i => $row)
                <tr class="{{ $i % 2 == 0 ? 'bg-white' : 'bg-slate-50' }} hover:bg-purple-50 transition">
                    <td style="{{ $tdStyle }}" class="font-semibold">{{ $i + 1 }}</td>
                    <td style="{{ $tdStyle }}" class="font-medium">{{ strtoupper($row->tool_name) }}</td>
                    <td style="{{ $tdStyle }}" class="text-center">{{ $row->jan ?: '-' }}</td>
                    <td style="{{ $tdStyle }}" class="text-center">{{ $row->feb ?: '-' }}</td>
                    <td style="{{ $tdStyle }}" class="text-center">{{ $row->mar ?: '-' }}</td>
                    <td style="{{ $tdStyle }}" class="text-center">{{ $row->apr ?: '-' }}</td>
                    <td style="{{ $tdStyle }}" class="text-center">{{ $row->may ?: '-' }}</td>
                    <td style="{{ $tdStyle }}" class="text-center">{{ $row->jun ?: '-' }}</td>
                    <td style="{{ $tdStyle }}" class="text-center">{{ $row->jul ?: '-' }}</td>
                    <td style="{{ $tdStyle }}" class="text-center">{{ $row->aug ?: '-' }}</td>
                    <td style="{{ $tdStyle }}" class="text-center">{{ $row->sep ?: '-' }}</td>
                    <td style="{{ $tdStyle }}" class="text-center">{{ $row->oct ?: '-' }}</td>
                    <td style="{{ $tdStyle }}" class="text-center">{{ $row->nov ?: '-' }}</td>
                    <td style="{{ $tdStyle }}" class="text-center">{{ $row->dec ?: '-' }}</td>
                    <td style="{{ $tdStyle }}" class="text-center font-bold text-gray-900 bg-gray-100">{{ $row->qty ?? 0 }}</td>
                </tr>
                @empty
                <tr>
                    <td colspan="15" class="text-center py-8 text-slate-400 text-sm">Tidak ada data internal untuk filter ini.</td>
                </tr>
                @endforelse
            </tbody>
            @if($data['internal']->count() > 0)
            <tfoot>
                <tr style="background-color:#eaf3fc; color:#1d2d3e;">
                    <td colspan="2" style="{{ $tfootStyle }} text-align:center;">TOTAL</td>
                    <td style="{{ $tfootStyle }} text-align:center;">{{ $data['internal_total']['jan'] }}</td>
                    <td style="{{ $tfootStyle }} text-align:center;">{{ $data['internal_total']['feb'] }}</td>
                    <td style="{{ $tfootStyle }} text-align:center;">{{ $data['internal_total']['mar'] }}</td>
                    <td style="{{ $tfootStyle }} text-align:center;">{{ $data['internal_total']['apr'] }}</td>
                    <td style="{{ $tfootStyle }} text-align:center;">{{ $data['internal_total']['may'] }}</td>
                    <td style="{{ $tfootStyle }} text-align:center;">{{ $data['internal_total']['jun'] }}</td>
                    <td style="{{ $tfootStyle }} text-align:center;">{{ $data['internal_total']['jul'] }}</td>
                    <td style="{{ $tfootStyle }} text-align:center;">{{ $data['internal_total']['aug'] }}</td>
                    <td style="{{ $tfootStyle }} text-align:center;">{{ $data['internal_total']['sep'] }}</td>
                    <td style="{{ $tfootStyle }} text-align:center;">{{ $data['internal_total']['oct'] }}</td>
                    <td style="{{ $tfootStyle }} text-align:center;">{{ $data['internal_total']['nov'] }}</td>
                    <td style="{{ $tfootStyle }} text-align:center;">{{ $data['internal_total']['dec'] }}</td>
                    <td style="{{ $tfootStyle }} text-align:center;">{{ $data['internal_total']['qty'] }}</td>
                </tr>
            </tfoot>
            @endif
        </table>
    </div>
</div>
@endif

{{-- ============ TAB: EKSTERNAL SMALL ============ --}}
@if(isset($data['eksternal']))
<div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden mb-4">
    <div class="px-5 py-3.5 border-b border-slate-100 flex items-center justify-between bg-amber-50">
        <div class="flex items-center gap-3">
            <div class="w-8 h-8 rounded-lg flex items-center justify-center text-white shrink-0" style="background-color:#d97706;">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 17V7m0 10a2 2 0 01-2 2H5a2 2 0 01-2-2V7a2 2 0 012-2h2a2 2 0 012 2m0 10a2 2 0 002 2h2a2 2 0 002-2M9 7a2 2 0 012-2h2a2 2 0 012 2m0 10V7m0 10a2 2 0 002 2h2a2 2 0 002-2V7a2 2 0 00-2-2h-2a2 2 0 00-2 2" />
                </svg>
            </div>
            <h2 class="font-bold text-slate-800 text-sm">Kalibrasi External (Small Tool)</h2>
        </div>
        <span class="text-xs font-semibold text-amber-700 bg-amber-100 px-3 py-1 rounded-full">{{ $data['eksternal']->count() }} jadwal</span>
    </div>
    <div class="overflow-x-auto table-sticky-scroll">
        <table class="data-grid w-full text-xs text-left whitespace-nowrap min-w-[1000px]">
            <thead>
                <tr>
                    <th style="{{ $thStyle }} width:50px;">No</th>
                    <th style="{{ $thStyle }} min-width:180px;">Tool Name</th>
                    <th style="{{ $thStyle }} text-align:center;">Jan</th>
                    <th style="{{ $thStyle }} text-align:center;">Feb</th>
                    <th style="{{ $thStyle }} text-align:center;">Mar</th>
                    <th style="{{ $thStyle }} text-align:center;">Apr</th>
                    <th style="{{ $thStyle }} text-align:center;">May</th>
                    <th style="{{ $thStyle }} text-align:center;">Jun</th>
                    <th style="{{ $thStyle }} text-align:center;">Jul</th>
                    <th style="{{ $thStyle }} text-align:center;">Aug</th>
                    <th style="{{ $thStyle }} text-align:center;">Sep</th>
                    <th style="{{ $thStyle }} text-align:center;">Oct</th>
                    <th style="{{ $thStyle }} text-align:center;">Nov</th>
                    <th style="{{ $thStyle }} text-align:center;">Dec</th>
                    <th style="{{ $thStyleTotal }} text-align:center;">Qty Set</th>
                </tr>
            </thead>
            <tbody>
                @forelse($data['eksternal'] as $i => $row)
                <tr class="{{ $i % 2 == 0 ? 'bg-white' : 'bg-slate-50' }} hover:bg-amber-50 transition">
                    <td style="{{ $tdStyle }}" class="font-semibold">{{ $i + 1 }}</td>
                    <td style="{{ $tdStyle }}" class="font-medium">{{ strtoupper($row->tool_name) }}</td>
                    <td style="{{ $tdStyle }}" class="text-center">{{ $row->jan ?: '-' }}</td>
                    <td style="{{ $tdStyle }}" class="text-center">{{ $row->feb ?: '-' }}</td>
                    <td style="{{ $tdStyle }}" class="text-center">{{ $row->mar ?: '-' }}</td>
                    <td style="{{ $tdStyle }}" class="text-center">{{ $row->apr ?: '-' }}</td>
                    <td style="{{ $tdStyle }}" class="text-center">{{ $row->may ?: '-' }}</td>
                    <td style="{{ $tdStyle }}" class="text-center">{{ $row->jun ?: '-' }}</td>
                    <td style="{{ $tdStyle }}" class="text-center">{{ $row->jul ?: '-' }}</td>
                    <td style="{{ $tdStyle }}" class="text-center">{{ $row->aug ?: '-' }}</td>
                    <td style="{{ $tdStyle }}" class="text-center">{{ $row->sep ?: '-' }}</td>
                    <td style="{{ $tdStyle }}" class="text-center">{{ $row->oct ?: '-' }}</td>
                    <td style="{{ $tdStyle }}" class="text-center">{{ $row->nov ?: '-' }}</td>
                    <td style="{{ $tdStyle }}" class="text-center">{{ $row->dec ?: '-' }}</td>
                    <td style="{{ $tdStyle }}" class="text-center font-bold text-gray-900 bg-gray-100">{{ $row->qty_set ?? 0 }}</td>
                </tr>
                @empty
                <tr>
                    <td colspan="15" class="text-center py-8 text-slate-400 text-sm">Tidak ada data eksternal untuk filter ini.</td>
                </tr>
                @endforelse
            </tbody>
            @if($data['eksternal']->count() > 0)
            <tfoot>
                <tr style="background-color:#eaf3fc; color:#1d2d3e;">
                    <td colspan="2" style="{{ $tfootStyle }} text-align:center;">TOTAL</td>
                    <td style="{{ $tfootStyle }} text-align:center;">{{ $data['eksternal_total']['jan'] }}</td>
                    <td style="{{ $tfootStyle }} text-align:center;">{{ $data['eksternal_total']['feb'] }}</td>
                    <td style="{{ $tfootStyle }} text-align:center;">{{ $data['eksternal_total']['mar'] }}</td>
                    <td style="{{ $tfootStyle }} text-align:center;">{{ $data['eksternal_total']['apr'] }}</td>
                    <td style="{{ $tfootStyle }} text-align:center;">{{ $data['eksternal_total']['may'] }}</td>
                    <td style="{{ $tfootStyle }} text-align:center;">{{ $data['eksternal_total']['jun'] }}</td>
                    <td style="{{ $tfootStyle }} text-align:center;">{{ $data['eksternal_total']['jul'] }}</td>
                    <td style="{{ $tfootStyle }} text-align:center;">{{ $data['eksternal_total']['aug'] }}</td>
                    <td style="{{ $tfootStyle }} text-align:center;">{{ $data['eksternal_total']['sep'] }}</td>
                    <td style="{{ $tfootStyle }} text-align:center;">{{ $data['eksternal_total']['oct'] }}</td>
                    <td style="{{ $tfootStyle }} text-align:center;">{{ $data['eksternal_total']['nov'] }}</td>
                    <td style="{{ $tfootStyle }} text-align:center;">{{ $data['eksternal_total']['dec'] }}</td>
                    <td style="{{ $tfootStyle }} text-align:center;">{{ $data['eksternal_total']['qty_set'] }}</td>
                </tr>
            </tfoot>
            @endif
        </table>
    </div>
</div>
@endif

{{-- ============ TAB: MESIN ============ --}}
@if(isset($data['mesin']))
<div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden mb-4">
    <div class="px-5 py-3.5 border-b border-slate-100 flex items-center justify-between bg-rose-50">
        <div class="flex items-center gap-3">
            <div class="w-8 h-8 rounded-lg flex items-center justify-center text-white shrink-0" style="background-color:#e11d48;">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" />
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                </svg>
            </div>
            <h2 class="font-bold text-slate-800 text-sm">Kalibrasi External (Machine)</h2>
        </div>
        <span class="text-xs font-semibold text-rose-700 bg-rose-100 px-3 py-1 rounded-full">{{ $data['mesin']->count() }} mesin</span>
    </div>
    <div class="overflow-x-auto table-sticky-scroll">
        <table class="data-grid w-full text-xs text-left whitespace-nowrap min-w-[1400px]">
            <thead>
                <tr>
                    <th style="{{ $thStyle }} width:50px;">No</th>
                    <th style="{{ $thStyle }} min-width:150px;">Tool / Machine Name</th>
                    <th style="{{ $thStyle }}">Model</th>
                    <th style="{{ $thStyle }}">Code</th>
                    <th style="{{ $thStyle }}">Serial</th>
                    <th style="{{ $thStyle }}">Maker</th>
                    <th style="{{ $thStyle }}">No. Machine</th>
                    <th style="{{ $thStyle }}">Retension</th>
                    <th style="{{ $thStyle }}">Start Calibration</th>
                    <th style="{{ $thStyle }}">Next Calibration</th>
                    <th style="{{ $thStyle }} text-align:center;">Jan</th>
                    <th style="{{ $thStyle }} text-align:center;">Feb</th>
                    <th style="{{ $thStyle }} text-align:center;">Mar</th>
                    <th style="{{ $thStyle }} text-align:center;">Apr</th>
                    <th style="{{ $thStyle }} text-align:center;">May</th>
                    <th style="{{ $thStyle }} text-align:center;">Jun</th>
                    <th style="{{ $thStyle }} text-align:center;">Jul</th>
                    <th style="{{ $thStyle }} text-align:center;">Aug</th>
                    <th style="{{ $thStyle }} text-align:center;">Sep</th>
                    <th style="{{ $thStyle }} text-align:center;">Oct</th>
                    <th style="{{ $thStyle }} text-align:center;">Nov</th>
                    <th style="{{ $thStyle }} text-align:center;">Dec</th>
                    <th style="{{ $thStyleTotal }} text-align:center;">QTY (SET)</th>
                </tr>
            </thead>
            <tbody>
                @forelse($data['mesin'] as $i => $row)
                <tr class="{{ $i % 2 == 0 ? 'bg-white' : 'bg-slate-50' }} hover:bg-rose-50 transition">
                    <td style="{{ $tdStyle }}" class="font-semibold">{{ $i + 1 }}</td>
                    <td style="{{ $tdStyle }}" class="font-medium">{{ strtoupper($row->tool_name) }}</td>
                    <td style="{{ $tdStyle }}" class="text-slate-600">{{ $row->machine_model ?? '-' }}</td>
                    <td style="{{ $tdStyle }}" class="text-slate-600">{{ $row->code_number ?? '-' }}</td>
                    <td style="{{ $tdStyle }}" class="text-slate-600">{{ $row->serial_number ?? '-' }}</td>
                    <td style="{{ $tdStyle }}" class="text-slate-600">{{ $row->maker ?? '-' }}</td>
                    <td style="{{ $tdStyle }}" class="text-slate-600">{{ $row->no_machine ?? '-' }}</td>
                    <td style="{{ $tdStyle }}" class="text-slate-600">{{ $row->retension ?? '-' }}</td>
                    <td style="{{ $tdStyle }}" class="text-slate-600">{{ $row->start_date ?? '-' }}</td>
                    <td style="{{ $tdStyle }}" class="text-slate-600">{{ $row->next_date ?? '-' }}</td>
                    <td style="{{ $tdStyle }}" class="text-center">{{ $row->jan ?: '-' }}</td>
                    <td style="{{ $tdStyle }}" class="text-center">{{ $row->feb ?: '-' }}</td>
                    <td style="{{ $tdStyle }}" class="text-center">{{ $row->mar ?: '-' }}</td>
                    <td style="{{ $tdStyle }}" class="text-center">{{ $row->apr ?: '-' }}</td>
                    <td style="{{ $tdStyle }}" class="text-center">{{ $row->may ?: '-' }}</td>
                    <td style="{{ $tdStyle }}" class="text-center">{{ $row->jun ?: '-' }}</td>
                    <td style="{{ $tdStyle }}" class="text-center">{{ $row->jul ?: '-' }}</td>
                    <td style="{{ $tdStyle }}" class="text-center">{{ $row->aug ?: '-' }}</td>
                    <td style="{{ $tdStyle }}" class="text-center">{{ $row->sep ?: '-' }}</td>
                    <td style="{{ $tdStyle }}" class="text-center">{{ $row->oct ?: '-' }}</td>
                    <td style="{{ $tdStyle }}" class="text-center">{{ $row->nov ?: '-' }}</td>
                    <td style="{{ $tdStyle }}" class="text-center">{{ $row->dec ?: '-' }}</td>
                    <td style="{{ $tdStyle }}" class="text-center font-bold text-gray-900 bg-gray-100">{{ $row->qty_set ?? 0 }}</td>
                </tr>
                @empty
                <tr>
                    <td colspan="23" class="text-center py-8 text-slate-400 text-sm">Tidak ada data mesin untuk filter ini.</td>
                </tr>
                @endforelse
            </tbody>
            @if($data['mesin']->count() > 0)
            <tfoot>
                <tr style="background-color:#eaf3fc; color:#1d2d3e;">
                    <td colspan="10" style="{{ $tfootStyle }} text-align:center;">TOTAL</td>
                    <td style="{{ $tfootStyle }} text-align:center;">{{ $data['mesin_total']['jan'] }}</td>
                    <td style="{{ $tfootStyle }} text-align:center;">{{ $data['mesin_total']['feb'] }}</td>
                    <td style="{{ $tfootStyle }} text-align:center;">{{ $data['mesin_total']['mar'] }}</td>
                    <td style="{{ $tfootStyle }} text-align:center;">{{ $data['mesin_total']['apr'] }}</td>
                    <td style="{{ $tfootStyle }} text-align:center;">{{ $data['mesin_total']['may'] }}</td>
                    <td style="{{ $tfootStyle }} text-align:center;">{{ $data['mesin_total']['jun'] }}</td>
                    <td style="{{ $tfootStyle }} text-align:center;">{{ $data['mesin_total']['jul'] }}</td>
                    <td style="{{ $tfootStyle }} text-align:center;">{{ $data['mesin_total']['aug'] }}</td>
                    <td style="{{ $tfootStyle }} text-align:center;">{{ $data['mesin_total']['sep'] }}</td>
                    <td style="{{ $tfootStyle }} text-align:center;">{{ $data['mesin_total']['oct'] }}</td>
                    <td style="{{ $tfootStyle }} text-align:center;">{{ $data['mesin_total']['nov'] }}</td>
                    <td style="{{ $tfootStyle }} text-align:center;">{{ $data['mesin_total']['dec'] }}</td>
                    <td style="{{ $tfootStyle }} text-align:center;">{{ $data['mesin_total']['qty_set'] }}</td>
                </tr>
            </tfoot>
            @endif
        </table>
    </div>
</div>
@endif

{{-- ============ TAB: DATA ALL PRODUKSI (GUEST) ============ --}}
@if(isset($data['produksi']))
    <section class="mb-5 min-w-0">
        <div class="mb-3 flex flex-wrap items-end justify-between gap-2">
            <div>
                <h2 class="text-base font-bold text-slate-800 sm:text-lg">Data All Produksi</h2>
                <p class="text-xs text-slate-500">Tahun {{ $tahun }} · {{ number_format($data['produksi']->total()) }} data alat dari seluruh divisi.</p>
            </div>
            <p class="text-[11px] text-slate-500 sm:hidden">Geser tabel ke samping untuk kolom lainnya.</p>
        </div>

        <div class="mb-3 flex flex-wrap items-center gap-x-4 gap-y-2 rounded-lg border border-slate-200 bg-white px-3 py-2 text-[11px] text-slate-600">
            <span class="font-semibold text-slate-700">Arti warna Adjustment:</span>
            <span class="inline-flex items-center gap-1.5"><span class="h-3 w-3 rounded-sm border border-amber-300 bg-yellow-200"></span>On Progress</span>
            <span class="inline-flex items-center gap-1.5"><span class="h-3 w-3 rounded-sm border border-green-300 bg-green-200"></span>Diverifikasi / Kalibrasi</span>
            <span class="inline-flex items-center gap-1.5"><span class="h-3 w-3 rounded-sm border border-orange-300 bg-orange-200"></span>Adjustment lainnya</span>
        </div>

        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
            <div class="table-sticky-scroll overflow-x-auto">
                <table class="data-grid min-w-[1280px] w-full table-fixed border-collapse text-xs text-slate-700">
                    <colgroup>
                        <col style="width:54px"><col style="width:110px"><col style="width:178px">
                        <col style="width:88px"><col style="width:92px"><col style="width:125px">
                        <col style="width:118px"><col style="width:170px"><col style="width:175px"><col style="width:180px">
                    </colgroup>
                    <thead>
                        <tr>
                            @foreach(['NO', 'DIVISION', 'TOOL NAME', 'TYPE', 'SIZE', 'NUMBER SERI', 'NUMBER REG', 'PART NAME', 'PART NUMBER', 'ADJUSTMENT'] as $heading)
                                <th class="whitespace-normal border border-blue-700 bg-blue-600 px-2 py-2 text-center text-[10px] font-bold text-white sm:text-xs">{{ $heading }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($data['produksi'] as $index => $item)
                            <tr class="{{ $index % 2 ? 'bg-slate-50' : 'bg-white' }} hover:bg-blue-50">
                                <td class="border border-slate-200 px-2 py-2 text-center">{{ ($data['produksi']->firstItem() ?? 1) + $index }}</td>
                                <td class="border border-slate-200 px-2 py-2 text-center font-semibold text-blue-700"><span class="block truncate" title="{{ $item->division }}">{{ $item->division }}</span></td>
                                <td class="border border-slate-200 px-2 py-2 font-semibold text-slate-800"><span class="block truncate" title="{{ $item->tool_name }}">{{ $item->tool_name }}</span></td>
                                <td class="border border-slate-200 px-2 py-2 text-center"><span class="block truncate" title="{{ $item->type }}">{{ $item->type }}</span></td>
                                <td class="border border-slate-200 px-2 py-2 text-center"><span class="block truncate" title="{{ $item->size }}">{{ $item->size }}</span></td>
                                <td class="border border-slate-200 px-2 py-2 text-center"><span class="block truncate" title="{{ $item->number_seri ?: '-' }}">{{ $item->number_seri ?: '-' }}</span></td>
                                <td class="border border-slate-200 px-2 py-2 text-center"><span class="block truncate" title="{{ $item->number_reg ?: '-' }}">{{ $item->number_reg ?: '-' }}</span></td>
                                <td class="border border-slate-200 px-2 py-2 text-center"><span class="block truncate" title="{{ $item->part_name ?: '-' }}">{{ $item->part_name ?: '-' }}</span></td>
                                <td class="border border-slate-200 px-2 py-2 text-center"><span class="block truncate" title="{{ $item->part_number ?: '-' }}">{{ $item->part_number ?: '-' }}</span></td>
                                <td class="border border-slate-200 px-2 py-2 text-center font-semibold" style="{{ $item->adjustmentMarkingStyle() }}"><span class="block truncate" title="{{ $item->adjustment ?: '-' }}">{{ $item->adjustment ?: '-' }}</span></td>
                            </tr>
                        @empty
                            <tr><td colspan="10" class="border border-slate-200 px-4 py-10 text-center text-slate-500">Belum ada data produksi untuk tahun {{ $tahun }}.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        <div class="mt-3">{{ $data['produksi']->links() }}</div>
    </section>
@endif

{{-- ============ TAB: RINGKASAN GRAFIK NG ============ --}}
@if(isset($data['ng']))
    @php
        $guestNgCharts = [
            ['key' => 'monthly', 'canvas' => 'guestNgMonthlyChart', 'title' => $data['ng']['chart_titles']['monthly'], 'ranked' => false],
            ['key' => 'defect', 'canvas' => 'guestNgDefectChart', 'title' => $data['ng']['chart_titles']['defect'], 'ranked' => true],
            ['key' => 'division', 'canvas' => 'guestNgDivisionChart', 'title' => $data['ng']['chart_titles']['division'], 'ranked' => true],
            ['key' => 'tool', 'canvas' => 'guestNgToolChart', 'title' => $data['ng']['chart_titles']['tool'], 'ranked' => true],
        ];
        $guestNgMonths = array_keys($data['ng']['monthly']);
        $guestNgMonthlyValues = array_values($data['ng']['monthly']);
        $guestNgRankedData = [
            'defect' => ['labels' => array_map(fn ($key) => strtoupper(str_replace('_', ' ', $key)), array_keys($data['ng']['defects'])), 'values' => array_values($data['ng']['defects']), 'barBox' => '#ffff99', 'lineColor' => '#c0504d'],
            'division' => ['labels' => array_keys($data['ng']['divisions']), 'values' => array_values($data['ng']['divisions']), 'barBox' => '#ffff99', 'lineColor' => '#4f81bd'],
            'tool' => ['labels' => array_column($data['ng']['list_up_tools'], 'label'), 'values' => array_column($data['ng']['list_up_tools'], 'value'), 'barBox' => '#d99694', 'lineColor' => '#4f81bd'],
        ];
        $guestNgLegend = [];
        foreach (['monthly', 'defect', 'division', 'tool'] as $chartKey) {
            $guestNgLegend[$chartKey] = [
                'bar' => $data['ng']['chart_titles'][$chartKey . '_legend_bar'],
                'line' => $data['ng']['chart_titles'][$chartKey . '_legend_line'],
            ];
        }
    @endphp

    @if(!$data['ng']['has_year_data'])
        <div class="mt-4 rounded-lg border border-slate-200 bg-white p-6 text-center text-sm text-slate-500">
            Analisis NG untuk YEAR {{ $tahun }} akan tampil setelah data tahun tersebut tersedia.
        </div>
    @else
    <style>
        .guest-rekap-ng-card { border: 1px solid #e2e8f0; border-radius: 8px; background: #ffffff; padding: 12px; box-shadow: 0 1px 2px rgba(15, 23, 42, 0.05); }
        .guest-rekap-ng-title { font-size: 13px; font-weight: 700; text-transform: uppercase; letter-spacing: .02em; color: #222; text-align: center; margin-bottom: 8px; }
    </style>
    <section class="mb-5 min-w-0">
        <div class="mb-4 flex flex-wrap items-end justify-between gap-2">
            <div>
                <h2 class="text-base font-bold text-slate-800 sm:text-lg">Ringkasan NG {{ $tahun }}</h2>
                <p class="text-xs text-slate-500">Tren bulanan dan kontribusi kerusakan berdasarkan rekap tahunan.</p>
            </div>
            <div class="rounded-lg border border-rose-100 bg-rose-50 px-3 py-2 text-xs font-semibold text-rose-700">Total NG: {{ number_format($data['ng']['total']) }}</div>
        </div>

        <div class="grid grid-cols-1 gap-4 xl:grid-cols-2">
            @foreach($guestNgCharts as $card)
                <article class="guest-rekap-ng-card min-w-0">
                    <div class="mb-2 flex items-start justify-between gap-2">
                        <h3 class="guest-rekap-ng-title flex-1 text-left">{{ $card['title'] }}</h3>
                    </div>

                    @if($card['ranked'])
                        <div class="mb-2 flex items-center gap-2 text-xs text-slate-600">
                            <label for="guest-ng-filter-{{ $card['key'] }}" class="font-semibold">Tampilkan</label>
                            <select id="guest-ng-filter-{{ $card['key'] }}" class="rounded border border-slate-300 bg-white px-2 py-1 text-xs"></select>
                            <span class="text-slate-400">diurutkan dari terbesar</span>
                        </div>
                    @endif

                    @if($card['key'] === 'tool' && !count($data['ng']['list_up_tools']))
                        <div class="flex h-64 items-center justify-center rounded-md bg-slate-50 px-6 text-center text-sm text-slate-500">
                            Belum ada detail nama alat untuk tahun {{ $tahun }}.
                        </div>
                    @else
                        <div class="relative h-64 w-full min-w-0"><canvas id="{{ $card['canvas'] }}"></canvas></div>
                    @endif
                </article>
            @endforeach
        </div>
    </section>

    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chartjs-plugin-datalabels@2"></script>
    <script>
        const guestNgMonths = @json($guestNgMonths);
        const guestNgMonthlyValues = @json($guestNgMonthlyValues);
        const guestNgRanked = @json($guestNgRankedData);
        const guestNgCanvasIds = { defect: 'guestNgDefectChart', division: 'guestNgDivisionChart', tool: 'guestNgToolChart' };
        const guestNgLegend = @json($guestNgLegend);
        const guestNgLabelBox = (bg) => ({ anchor: ctx => Number(ctx.dataset.data[ctx.dataIndex]) === 0 ? 'center' : 'end', align: ctx => Number(ctx.dataset.data[ctx.dataIndex]) === 0 ? 'top' : 'end', offset: ctx => Number(ctx.dataset.data[ctx.dataIndex]) === 0 ? 14 : 0, backgroundColor: bg, borderColor: '#7f7f7f', borderWidth: 1, borderRadius: 2, color: '#000000', font: { weight: 'bold', size: 11 }, padding: 3 });
        const guestNgLineLabel = { display: ctx => Number(ctx.dataset.data[ctx.dataIndex]) !== 0, anchor: 'center', align: ctx => Number(ctx.dataset.data[ctx.dataIndex]) === 0 ? 'bottom' : 'top', offset: 4, backgroundColor: '#b7dee8', borderColor: '#7f7f7f', borderWidth: 1, borderRadius: 2, color: '#000000', font: { size: 10, weight: 'bold' }, padding: 2, formatter: value => Math.round(value) + '%' };
        const guestNgCharts = {};

        if (window.Chart && window.ChartDataLabels) Chart.register(ChartDataLabels);

        const guestNgPercentShare = values => {
            const total = values.reduce((sum, value) => sum + Number(value || 0), 0);
            return values.map(value => total ? Math.round((Number(value || 0) / total) * 1000) / 10 : 0);
        };

        const guestNgMakePareto = (canvasId, labels, values, percents, options = {}) => {
            const canvas = document.getElementById(canvasId);
            if (!canvas || !window.Chart) return null;
            return new Chart(canvas, {
                data: { labels, datasets: [
                    { type: 'bar', label: options.legend.bar, data: values, backgroundColor: options.barColor || '#c4d79b', borderRadius: 2, maxBarThickness: 48, yAxisID: 'y', datalabels: guestNgLabelBox(options.barBox) },
                    { type: 'line', label: options.legend.line, data: percents, borderColor: options.lineColor, backgroundColor: options.lineColor, pointRadius: 3, tension: 0.25, yAxisID: 'y1', datalabels: guestNgLineLabel }
                ] },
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

        const guestNgSortedRows = key => guestNgRanked[key].labels
            .map((label, index) => ({ label, value: Number(guestNgRanked[key].values[index] || 0) }))
            .sort((a, b) => b.value - a.value);

        const guestNgPercentOfTotal = (rows, total) => rows.map(row => total ? Math.round((row.value / total) * 1000) / 10 : 0);

        const guestNgRenderRanked = (key, limit) => {
            const chart = guestNgCharts[key];
            if (!chart) return;
            const rows = guestNgSortedRows(key);
            const total = rows.reduce((sum, row) => sum + row.value, 0);
            const shown = limit ? rows.slice(0, limit) : rows;
            chart.data.labels = shown.map(row => row.label);
            chart.data.datasets[0].data = shown.map(row => row.value);
            chart.data.datasets[1].data = guestNgPercentOfTotal(shown, total);
            chart.update();
        };

        const guestNgSetupRanked = key => {
            if (!document.getElementById(guestNgCanvasIds[key])) return;
            const rows = guestNgSortedRows(key);
            const total = rows.reduce((sum, row) => sum + row.value, 0);
            guestNgCharts[key] = guestNgMakePareto(
                guestNgCanvasIds[key], rows.map(row => row.label), rows.map(row => row.value), guestNgPercentOfTotal(rows, total),
                { barBox: guestNgRanked[key].barBox, lineColor: guestNgRanked[key].lineColor, legend: guestNgLegend[key] }
            );

            const select = document.getElementById('guest-ng-filter-' + key);
            if (!select) return;
            if (!rows.length) {
                select.closest('.mb-2')?.classList.add('hidden');
                return;
            }
            for (let i = 1; i <= rows.length; i++) select.add(new Option(i + ' data', String(i)));
            select.add(new Option('Semua (' + rows.length + ')', 'all'));
            select.value = 'all';
            select.addEventListener('change', () => guestNgRenderRanked(key, select.value === 'all' ? null : Number(select.value)));
        };

        if (window.Chart) {
            Chart.defaults.font.family = 'Inter, ui-sans-serif, system-ui, sans-serif';
            Chart.defaults.color = '#333333';

            const monthlyCanvas = document.getElementById('guestNgMonthlyChart');
            if (monthlyCanvas) {
                guestNgCharts.monthly = new Chart(monthlyCanvas, {
                    data: { labels: guestNgMonths, datasets: [
                        { type: 'bar', label: guestNgLegend.monthly.bar, data: guestNgMonthlyValues, backgroundColor: '#9bbb59', borderRadius: 2, yAxisID: 'y', datalabels: guestNgLabelBox('#ffff99') },
                        { type: 'line', label: guestNgLegend.monthly.line, data: guestNgPercentShare(guestNgMonthlyValues), borderColor: '#4f81bd', backgroundColor: '#4f81bd', pointRadius: 3, datalabels: { display: false }, tension: 0.2, yAxisID: 'y1' }
                    ] },
                    options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'top', align: 'end' } }, scales: {
                        y: { beginAtZero: true, ticks: { precision: 0 } },
                        y1: { beginAtZero: true, max: 100, position: 'right', grid: { drawOnChartArea: false }, ticks: { callback: value => value + '%' } }
                    } }
                });
            }

            ['defect', 'division', 'tool'].forEach(guestNgSetupRanked);
        }
    </script>
    @endif
@endif

@endsection
