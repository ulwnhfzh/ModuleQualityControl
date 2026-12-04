@extends('layouts.app')

@section('content')

@if(session('success'))
<div data-auto-dismiss class="bg-blue-100 border border-blue-400 text-blue-700 rounded mb-3 md:mb-4 px-3 py-2 text-xs sm:px-4 sm:py-3 sm:text-sm">
    {{ session('success') }}
</div>
@endif

@if(session('error'))
<div class="bg-red-100 border border-red-400 text-red-700 rounded mb-3 md:mb-4 px-3 py-2 text-xs sm:px-4 sm:py-3 sm:text-sm">
    {{ session('error') }}
</div>
@endif

<div class="feature-toolbar bg-white rounded-lg shadow-sm mb-3 md:mb-4 px-3 py-2.5 sm:px-4 sm:py-3">
    <div class="flex flex-col gap-2.5">

        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
            <h1 class="text-sm sm:text-base font-bold text-gray-800 whitespace-nowrap">
                Jadwal Verification Internal
            </h1>

            @if($company === 'HAMATETSU')
            <div class="flex bg-gray-100 rounded-lg p-0.5 w-full sm:w-auto sm:inline-flex">
                <a href="{{ route('verifikasi.index', ['tahun' => $tahun, 'mode' => 'bulanan', 'company' => $company]) }}"
                class="flex-1 sm:flex-initial text-center rounded transition px-3 py-1 text-[11px] sm:text-xs font-semibold
                        {{ $mode == 'bulanan' ? 'bg-black text-white shadow' : 'text-gray-600 hover:text-black' }}">
                    Tahunan
                </a>
                <a href="{{ route('verifikasi.index', ['tahun' => $tahun, 'mode' => 'harian', 'company' => $company]) }}"
                class="flex-1 sm:flex-initial text-center rounded transition px-3 py-1 text-[11px] sm:text-xs font-semibold
                        {{ $mode == 'harian' ? 'bg-black text-white shadow' : 'text-gray-600 hover:text-black' }}">
                    📆 Bulanan
                </a>
            </div>
            @else
                <div class="rounded border border-blue-200 bg-blue-50 px-3 py-1.5 text-[11px] font-semibold text-blue-800 sm:text-xs">
                    Jadwal Tahunan NISSO GIKEN — jumlah verifikasi JAN–DEC
                </div>
            @endif
        </div>

        <div class="feature-toolbar-layout flex flex-col md:flex-row md:items-center md:justify-between gap-2 md:gap-3">

            <style>
                .verif-filter { display: flex; flex-wrap: wrap; align-items: flex-end; gap: 12px 20px; }
                .verif-item { display: flex; flex-direction: column; gap: 4px; }
                .verif-select { width: 100%; }
                .verif-company { min-width: 11rem; }
                .verif-year { min-width: 6.5rem; }
                .verif-periode { min-width: 8.5rem; }

                /* Toolbar lebar (fullscreen PC): label di kiri dropdown */
                @container feature-toolbar (min-width: 1024px) {
                    .verif-item { flex-direction: row; align-items: center; gap: 8px; }
                    .verif-select { width: auto; }
                }

                /* Toolbar sangat sempit (HP): filter ditumpuk satu kolom */
                @container feature-toolbar (max-width: 520px) {
                    .verif-filter { flex-direction: column; align-items: stretch; }
                    .verif-select { width: 100%; }
                }
            </style>

            <form method="GET" action="{{ route('verifikasi.index') }}" class="verif-filter min-w-0 md:flex-1">
                <input type="hidden" name="mode" value="{{ $mode }}">

                <div class="verif-item">
                    <label class="whitespace-nowrap text-[10px] sm:text-[11px] font-semibold uppercase tracking-wide text-gray-500">Perusahaan</label>
                    <select name="company" onchange="this.form.submit()"
                            class="verif-select verif-company border border-gray-300 rounded text-xs sm:text-sm bg-white px-2.5 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500">
                        @foreach(['HAMATETSU', 'NISSO GIKEN'] as $companyOption)
                            <option value="{{ $companyOption }}" @selected($company === $companyOption)>{{ $companyOption }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="verif-item">
                    <label class="whitespace-nowrap text-[10px] sm:text-[11px] font-semibold uppercase tracking-wide text-gray-500">Year</label>
                    <select name="tahun" onchange="this.form.submit()"
                            class="verif-select verif-year border border-gray-300 rounded text-xs sm:text-sm bg-white px-2.5 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500">
                        @for($y = date('Y'); $y >= date('Y') - 12; $y--)
                            <option value="{{ $y }}" @selected($tahun == $y)>{{ $y }}</option>
                        @endfor
                    </select>
                </div>

                {{-- Filter periode: hanya Bulanan HAMATETSU --}}
                @if($mode === 'harian' && $company === 'HAMATETSU')
                <div class="verif-item">
                    <label class="whitespace-nowrap text-[10px] sm:text-[11px] font-semibold uppercase tracking-wide text-gray-500">Periode</label>
                    <select name="periode" onchange="this.form.submit()"
                            class="verif-select verif-periode border border-gray-300 rounded text-xs sm:text-sm bg-white px-2.5 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <option value="1" @selected((string) $periode === '1')>Periode 1</option>
                        <option value="2" @selected((string) $periode === '2')>Periode 2</option>
                    </select>
                </div>
                @endif
            </form>

            <div class="flex items-center justify-between md:justify-end gap-2 sm:gap-3 shrink-0">
                <span class="shrink-0 whitespace-nowrap text-[10px] sm:text-xs text-gray-500">
                    Total <strong class="text-gray-700">{{ $schedules->count() }}</strong>
                </span>

                <div class="flex items-center gap-1.5 sm:gap-2">

                    @if(Auth::check() && Auth::user()->role === 'admin')

                        <!-- Tombol Import -->
                        <a href="{{ route('verifikasi.import.form', ['mode' => $mode, 'company' => $company, 'tahun' => $tahun]) }}"
                           class="bg-white border border-gray-300 text-gray-700 rounded font-semibold hover:bg-gray-50 transition inline-flex items-center gap-1 whitespace-nowrap
                                  px-2.5 py-1.5 text-[11px] sm:px-3 sm:py-2 sm:text-sm">
                            @include('components.icons.import') Import
                        </a>

                        <!-- Tombol Export Dropdown -->
                        <div class="relative inline-block" id="exportDropdownVerif">
                            <button type="button" onclick="toggleExportVerif()"
                                    class="bg-slate-800 text-white rounded font-semibold hover:bg-slate-900 transition inline-flex items-center gap-1 whitespace-nowrap
                                           px-2.5 py-1.5 text-[11px] sm:px-3 sm:py-2 sm:text-sm">
                                @include('components.icons.export') Export
                                <svg xmlns="http://www.w3.org/2000/svg" class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                                </svg>
                            </button>
                            <div id="exportMenuVerif"
                                 class="hidden absolute right-0 mt-1 w-48 bg-white border border-gray-200 rounded-lg shadow-lg z-50 overflow-hidden">

                                <a href="{{ route('verifikasi.export.excel', ['tahun' => $tahun, 'mode' => $mode, 'company' => $company]) }}"
                                   class="flex items-center gap-2.5 px-3 py-2.5 text-xs text-gray-700 hover:bg-blue-50 transition border-b border-gray-100">
                                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" class="w-5 h-5 shrink-0">
                                        <path fill="#1D6F42" d="M14.5 2H5a1 1 0 0 0-1 1v18a1 1 0 0 0 1 1h14a1 1 0 0 0 1-1V7.5L14.5 2z"/>
                                        <path fill="#FFFFFF" d="M14 2v6h6L14 2z" opacity=".3"/>
                                        <text x="12" y="17" text-anchor="middle" fill="#FFFFFF" font-family="Arial, sans-serif" font-weight="bold" font-size="9">X</text>
                                    </svg>
                                    <span class="font-medium">Export Excel</span>
                                </a>

                                <a href="{{ route('verifikasi.export.pdf', ['tahun' => $tahun, 'mode' => $mode, 'company' => $company]) }}"
                                   class="flex items-center gap-2.5 px-3 py-2.5 text-xs text-gray-700 hover:bg-red-50 transition">
                                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" class="w-5 h-5 shrink-0">
                                        <path fill="#DC2626" d="M14.5 2H5a1 1 0 0 0-1 1v18a1 1 0 0 0 1 1h14a1 1 0 0 0 1-1V7.5L14.5 2z"/>
                                        <path fill="#FFFFFF" d="M14 2v6h6L14 2z" opacity=".3"/>
                                        <text x="12" y="17" text-anchor="middle" fill="#FFFFFF" font-family="Arial, sans-serif" font-weight="bold" font-size="7">PDF</text>
                                    </svg>
                                    <span class="font-medium">Export PDF</span>
                                </a>
                            </div>
                        </div>

                        <!-- Tombol Tambah -->
                        <a href="{{ route('verifikasi.create', ['mode' => $mode, 'tahun' => $tahun, 'company' => $company]) }}"
                           class="inline-flex items-center justify-center gap-1 whitespace-nowrap rounded bg-black px-2.5 py-1.5 text-[11px] font-semibold text-white transition hover:bg-gray-800 sm:px-3 sm:py-2 sm:text-sm">
                            <span>+</span> Tambah
                        </a>

                    @endif
                </div>
            </div>
        </div>
    </div>
</div>

<p class="text-[10px] text-gray-400 mb-1 md:hidden flex items-center gap-1">
    <span>←</span> Geser tabel ke kanan untuk lihat semua kolom <span>→</span>
</p>

@php
    $needsConfimation = $schedules->contains(fn ($row) => !$row->verified_at && ($row->total ?? 0) > 0);
@endphp

<div class="bg-white rounded-lg shadow-sm overflow-hidden">
    <div class="overflow-x-auto" style="-webkit-overflow-scrolling: touch;">

        @if($mode == 'bulanan')
        <table class="w-full text-xs text-left whitespace-nowrap min-w-[1250px]">
            <thead class="table-header uppercase">
                <tr>
                    <th style="position: sticky; left: 0; z-index: 30; width: 48px;" class="bg-blue-600 px-2 py-2 md:py-3 border-r  border-gray-700 text-[10px] md:text-xs">NO</th>
                    <th style="posisition: sticky; left: 48px; z-index: 30; min-width: 180px;" class="bg-blue-600 px-2 py-2 md:py-3 border-r border-gray-700 text-[10px] md:text-xs">Tool Name</th>
                    <th class="px-2 py-2 md:py-3 border-r border-gray-700 text-[10px] md:text-xs text-center">Jan</th>
                    <th class="px-2 py-2 md:py-3 border-r border-gray-700 text-[10px] md:text-xs text-center">Feb</th>
                    <th class="px-2 py-2 md:py-3 border-r border-gray-700 text-[10px] md:text-xs text-center">Mar</th>
                    <th class="px-2 py-2 md:py-3 border-r border-gray-700 text-[10px] md:text-xs text-center">Apr</th>
                    <th class="px-2 py-2 md:py-3 border-r border-gray-700 text-[10px] md:text-xs text-center">May</th>
                    <th class="px-2 py-2 md:py-3 border-r border-gray-700 text-[10px] md:text-xs text-center">Jun</th>
                    <th class="px-2 py-2 md:py-3 border-r border-gray-700 text-[10px] md:text-xs text-center">Jul</th>
                    <th class="px-2 py-2 md:py-3 border-r border-gray-700 text-[10px] md:text-xs text-center">Aug</th>
                    <th class="px-2 py-2 md:py-3 border-r border-gray-700 text-[10px] md:text-xs text-center">Sep</th>
                    <th class="px-2 py-2 md:py-3 border-r border-gray-700 text-[10px] md:text-xs text-center">Oct</th>
                    <th class="px-2 py-2 md:py-3 border-r border-gray-700 text-[10px] md:text-xs text-center">Nov</th>
                    <th class="px-2 py-2 md:py-3 border-r border-gray-700 text-[10px] md:text-xs text-center">Dec</th>
                    <th class="px-2 py-2 md:py-3 text-[10px] md:text-xs text-center bg-blue-600 text-white">Total</th>
                    @if($needsConfimation)
                    <th class="px-2 py-2 md:py-3 text-[10px] md:text-xs text-center">Konfirmasi / Pemeriksa</th>
                    @endif
                    <th class="px-2 py-2 md:py-3 text-[10px] md:text-xs text-center bg-gray-800 text-white sticky right-0 z-10">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($schedules as $index => $item)
                <tr id="verifikasi-{{ $item->id }}" class="border-b {{ $index % 2 == 0 ? 'table-row-even' : 'table-row-odd' }} hover:bg-blue-50">
                    <td class="px-2 py-2 font-semibold text-[11px] md:text-xs">{{ $index + 1 }}</td>
                    <td class="px-2 py-2 font-medium text-[11px] md:text-xs">{{ strtoupper($item->tool_name) }}</td>
                    <td class="px-2 py-2 text-center text-[11px] md:text-xs">{{ $item->jan ?? 0 }}</td>
                    <td class="px-2 py-2 text-center text-[11px] md:text-xs">{{ $item->feb ?? 0 }}</td>
                    <td class="px-2 py-2 text-center text-[11px] md:text-xs">{{ $item->mar ?? 0 }}</td>
                    <td class="px-2 py-2 text-center text-[11px] md:text-xs">{{ $item->apr ?? 0 }}</td>
                    <td class="px-2 py-2 text-center text-[11px] md:text-xs">{{ $item->may ?? 0 }}</td>
                    <td class="px-2 py-2 text-center text-[11px] md:text-xs">{{ $item->jun ?? 0 }}</td>
                    <td class="px-2 py-2 text-center text-[11px] md:text-xs">{{ $item->jul ?? 0 }}</td>
                    <td class="px-2 py-2 text-center text-[11px] md:text-xs">{{ $item->aug ?? 0 }}</td>
                    <td class="px-2 py-2 text-center text-[11px] md:text-xs">{{ $item->sep ?? 0 }}</td>
                    <td class="px-2 py-2 text-center text-[11px] md:text-xs">{{ $item->oct ?? 0 }}</td>
                    <td class="px-2 py-2 text-center text-[11px] md:text-xs">{{ $item->nov ?? 0 }}</td>
                    <td class="px-2 py-2 text-center text-[11px] md:text-xs">{{ $item->dec ?? 0 }}</td>
                    <td class="px-2 py-2 text-center font-bold text-blue-700 bg-blue-50 text-[11px] md:text-xs">{{ $item->total ?? 0 }}</td>
                    @if($needsConfimation)
                    <td class="px-2 py-2 text-center text-[10px] md:text-xs">
                        @if($item->verified_at)
                            <span class="font-semibold text-blue-700">Sudah diverifikasi</span><br><span class="text-gray-500">{{ $item->verified_by }} · {{ $item->verified_at->format('d/m/Y') }}</span>
                        @else
                            <span class="text-amber-700">Belum dikonfirmasi</span>
                        @endif
                    </td>
                    @endif
                    <td class="px-2 py-2 text-center bg-white sticky right-0 z-10 border-l border-gray-200">
                        @if(Auth::check() && Auth::user()->role === 'admin')
                        <div class="flex justify-center gap-1">
                            @if($item->verified_at)
                            <form action="{{ route('verifikasi.reopen', $item->id) }}" method="POST" onsubmit="return confirm('Buka kembali konfirmasi {{ addslashes($item->tool_name) }}? Tindakan ini tercatat di log aktivitas.');">
                                @csrf
                                <button type="submit" class="rounded bg-amber-600 px-2 py-1 text-[10px] text-white transition hover:bg-amber-700">Buka ulang</button>
                            </form>
                            @endif
                            @if(!$item->verified_at && ($item->total ?? 0) > 0)
                            <form action="{{ route('verifikasi.confirm', $item->id) }}" method="POST" onsubmit="return confirm('Konfirmasi verifikasi {{ addslashes($item->tool_name) }} sebagai selesai?');">
                                @csrf
                                <button type="submit" class="rounded bg-blue-600 px-2 py-1 text-[10px] text-white transition hover:bg-blue-700">Konfirmasi</button>
                            </form>
                            @endif
                            <a href="{{ route('verifikasi.edit', $item->id) }}"
                               class="rounded bg-blue-600 px-2 py-1 text-[10px] text-white transition hover:bg-blue-700">Edit</a>
                            <form action="{{ route('verifikasi.destroy', $item->id) }}" method="POST" onsubmit="return confirm('Yakin ingin menghapus?');" class="inline">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="rounded bg-rose-600 px-2 py-1 text-[10px] text-white transition hover:bg-rose-700">Hapus</button>
                            </form>
                        </div>
                        @else
                        <span class="text-gray-400 text-[10px]">-</span>
                        @endif
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="{{ $needsConfimation ? 17 : 16 }}" class="text-center py-6 md:py-8 text-gray-500 text-xs md:text-sm px-4">
                        Belum ada data tahunan untuk tahun <strong>{{ $tahun }}</strong>.
                    </td>
                </tr>
                @endforelse
            </tbody>
            @if($schedules->count() > 0)
            <tfoot>
                <tr class="bg-blue-100 font-bold border-t-2 border-blue-300 text-blue-900">
                    <td class="px-2 py-2 md:py-3 text-[11px] md:text-xs" colspan="2">TOTAL</td>
                    <td class="px-2 py-2 md:py-3 text-center text-[11px] md:text-xs">{{ $schedules->sum('jan') }}</td>
                    <td class="px-2 py-2 md:py-3 text-center text-[11px] md:text-xs">{{ $schedules->sum('feb') }}</td>
                    <td class="px-2 py-2 md:py-3 text-center text-[11px] md:text-xs">{{ $schedules->sum('mar') }}</td>
                    <td class="px-2 py-2 md:py-3 text-center text-[11px] md:text-xs">{{ $schedules->sum('apr') }}</td>
                    <td class="px-2 py-2 md:py-3 text-center text-[11px] md:text-xs">{{ $schedules->sum('may') }}</td>
                    <td class="px-2 py-2 md:py-3 text-center text-[11px] md:text-xs">{{ $schedules->sum('jun') }}</td>
                    <td class="px-2 py-2 md:py-3 text-center text-[11px] md:text-xs">{{ $schedules->sum('jul') }}</td>
                    <td class="px-2 py-2 md:py-3 text-center text-[11px] md:text-xs">{{ $schedules->sum('aug') }}</td>
                    <td class="px-2 py-2 md:py-3 text-center text-[11px] md:text-xs">{{ $schedules->sum('sep') }}</td>
                    <td class="px-2 py-2 md:py-3 text-center text-[11px] md:text-xs">{{ $schedules->sum('oct') }}</td>
                    <td class="px-2 py-2 md:py-3 text-center text-[11px] md:text-xs">{{ $schedules->sum('nov') }}</td>
                    <td class="px-2 py-2 md:py-3 text-center text-[11px] md:text-xs">{{ $schedules->sum('dec') }}</td>
                    <td class="px-2 py-2 md:py-3 text-center bg-blue-200 text-[11px] md:text-xs">{{ $schedules->sum('total') }}</td>
                    <td class="px-2 py-2 md:py-3"></td>
                    <td class="px-2 py-2 md:py-3 bg-blue-100 sticky right-0 z-10 border-l border-blue-300"></td>
                </tr>
            </tfoot>
            @endif
        </table>

        @else
        <table class="w-full text-xs text-left whitespace-nowrap min-w-[1400px]">
            <thead class="table-header uppercase">
                <tr>
                    <th class="px-2 py-2 md:py-3 border-r border-gray-700 text-[10px] md:text-xs">No</th>
                    <th class="px-2 py-2 md:py-3 border-r border-gray-700 text-[10px] md:text-xs min-w-[150px]">Tool Name</th>
                    <th class="px-2 py-2 md:py-3 border-r border-gray-700 text-[10px] md:text-xs">Tanggal</th>
                    <th class="px-2 py-2 md:py-3 border-r border-gray-700 text-[10px] md:text-xs text-center">QA 1</th>
                    <th class="px-2 py-2 md:py-3 border-r border-gray-700 text-[10px] md:text-xs text-center">QA 1.2</th>
                    <th class="px-2 py-2 md:py-3 border-r border-gray-700 text-[10px] md:text-xs text-center">QA INC</th>
                    <th class="px-2 py-2 md:py-3 border-r border-gray-700 text-[10px] md:text-xs text-center">QA INSP</th>
                    <th class="px-2 py-2 md:py-3 border-r border-gray-700 text-[10px] md:text-xs text-center">PPIC 1</th>
                    <th class="px-2 py-2 md:py-3 border-r border-gray-700 text-[10px] md:text-xs text-center">PPIC 2</th>
                    <th class="px-2 py-2 md:py-3 border-r border-gray-700 text-[10px] md:text-xs text-center">LINE SCC</th>
                    <th class="px-2 py-2 md:py-3 border-r border-gray-700 text-[10px] md:text-xs text-center">P1</th>
                    <th class="px-2 py-2 md:py-3 border-r border-gray-700 text-[10px] md:text-xs text-center">P2</th>
                    <th class="px-2 py-2 md:py-3 border-r border-gray-700 text-[10px] md:text-xs text-center">P3</th>
                    <th class="px-2 py-2 md:py-3 border-r border-gray-700 text-[10px] md:text-xs text-center">P5</th>
                    <th class="px-2 py-2 md:py-3 border-r border-gray-700 text-[10px] md:text-xs text-center">P6</th>
                    <th class="px-2 py-2 md:py-3 border-r border-gray-700 text-[10px] md:text-xs text-center">P7</th>
                    <th class="px-2 py-2 md:py-3 border-r border-gray-700 text-[10px] md:text-xs text-center">P8</th>
                    <th class="px-2 py-2 md:py-3 border-r border-gray-700 text-[10px] md:text-xs text-center">ENG</th>
                    <th class="px-2 py-2 md:py-3 text-[10px] md:text-xs text-center bg-blue-600 text-white">Total</th>
                    <th class="px-2 py-2 md:py-3 text-[10px] md:text-xs text-center">Konfirmasi / Pemeriksa</th>
                    <th class="px-2 py-2 md:py-3 text-[10px] md:text-xs text-center bg-gray-800 text-white sticky right-0 z-10">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($schedules as $index => $item)
                <tr id="verifikasi-{{ $item->id }}" class="border-b {{ $index % 2 == 0 ? 'table-row-even' : 'table-row-odd' }} hover:bg-blue-50">
                    <td class="px-2 py-2 font-semibold text-[11px] md:text-xs">{{ $index + 1 }}</td>
                    <td class="px-2 py-2 font-medium text-[11px] md:text-xs">{{ strtoupper($item->tool_name) }}</td>
                    <td class="px-2 py-2 text-gray-600 text-[11px] md:text-xs">{{ $item->tanggal ?? '-' }}</td>
                    <td class="px-2 py-2 text-center text-[11px] md:text-xs">{{ $item->qa_1 ?? 0 }}</td>
                    <td class="px-2 py-2 text-center text-[11px] md:text-xs">{{ $item->qa_1_2 ?? 0 }}</td>
                    <td class="px-2 py-2 text-center text-[11px] md:text-xs">{{ $item->qa_inc ?? 0 }}</td>
                    <td class="px-2 py-2 text-center text-[11px] md:text-xs">{{ $item->qa_insp ?? 0 }}</td>
                    <td class="px-2 py-2 text-center text-[11px] md:text-xs">{{ $item->ppic_1 ?? 0 }}</td>
                    <td class="px-2 py-2 text-center text-[11px] md:text-xs">{{ $item->ppic_2 ?? 0 }}</td>
                    <td class="px-2 py-2 text-center text-[11px] md:text-xs">{{ $item->line_scc ?? 0 }}</td>
                    <td class="px-2 py-2 text-center text-[11px] md:text-xs">{{ $item->p1 ?? 0 }}</td>
                    <td class="px-2 py-2 text-center text-[11px] md:text-xs">{{ $item->p2 ?? 0 }}</td>
                    <td class="px-2 py-2 text-center text-[11px] md:text-xs">{{ $item->p3 ?? 0 }}</td>
                    <td class="px-2 py-2 text-center text-[11px] md:text-xs">{{ $item->p5 ?? 0 }}</td>
                    <td class="px-2 py-2 text-center text-[11px] md:text-xs">{{ $item->p6 ?? 0 }}</td>
                    <td class="px-2 py-2 text-center text-[11px] md:text-xs">{{ $item->p7 ?? 0 }}</td>
                    <td class="px-2 py-2 text-center text-[11px] md:text-xs">{{ $item->p8 ?? 0 }}</td>
                    <td class="px-2 py-2 text-center text-[11px] md:text-xs">{{ $item->eng ?? 0 }}</td>
                    <td class="px-2 py-2 text-center font-bold text-blue-700 bg-blue-50 text-[11px] md:text-xs">{{ $item->total ?? 0 }}</td>
                    <td class="px-2 py-2 text-center text-[10px] md:text-xs">
                        @if($item->verified_at)
                            <span class="font-semibold text-blue-700">Sudah diverifikasi</span><br><span class="text-gray-500">{{ $item->verified_by }} · {{ $item->verified_at->format('d/m/Y') }}</span>
                        @else
                            <span class="text-amber-700">Belum dikonfirmasi</span>
                        @endif
                    </td>
                    <td class="px-2 py-2 text-center bg-white sticky right-0 z-10 border-l border-gray-200">
                        @if(Auth::check() && Auth::user()->role === 'admin')
                        <div class="flex justify-center gap-1">
                            @if($item->verified_at)
                            <form action="{{ route('verifikasi.reopen', $item->id) }}" method="POST" onsubmit="return confirm('Buka kembali konfirmasi {{ addslashes($item->tool_name) }}? Tindakan ini tercatat di log aktivitas.');">
                                @csrf
                                <button type="submit" class="rounded bg-amber-600 px-2 py-1 text-[10px] text-white transition hover:bg-amber-700">Buka ulang</button>
                            </form>
                            @endif
                            @if(!$item->verified_at && ($item->total ?? 0) > 0)
                            <form action="{{ route('verifikasi.confirm', $item->id) }}" method="POST" onsubmit="return confirm('Konfirmasi verifikasi {{ addslashes($item->tool_name) }} sebagai selesai?');">
                                @csrf
                                <button type="submit" class="rounded bg-blue-600 px-2 py-1 text-[10px] text-white transition hover:bg-blue-700">Konfirmasi</button>
                            </form>
                            @endif
                            <a href="{{ route('verifikasi.edit', $item->id) }}"
                               class="rounded bg-blue-600 px-2 py-1 text-[10px] text-white transition hover:bg-blue-700">Edit</a>
                            <form action="{{ route('verifikasi.destroy', $item->id) }}" method="POST" onsubmit="return confirm('Yakin ingin menghapus?');" class="inline">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="rounded bg-rose-600 px-2 py-1 text-[10px] text-white transition hover:bg-rose-700">Hapus</button>
                            </form>
                        </div>
                        @else
                        <span class="text-gray-400 text-[10px]">-</span>
                        @endif
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="{{ $needsConfimation ? 21 : 20 }}" class="text-center py-6 md:py-8 text-gray-500 text-xs md:text-sm px-4">
                        Belum ada data bulanan untuk tahun <strong>{{ $tahun }}</strong>.
                    </td>
                </tr>
                @endforelse
            </tbody>
            @if($schedules->count() > 0)
            <tfoot>
                <tr class="bg-blue-100 font-bold border-t-2 border-blue-300 text-blue-900">
                    <td class="px-2 py-2 md:py-3 text-[11px] md:text-xs" colspan="3">TOTAL</td>
                    <td class="px-2 py-2 md:py-3 text-center text-[11px] md:text-xs">{{ $schedules->sum('qa_1') }}</td>
                    <td class="px-2 py-2 md:py-3 text-center text-[11px] md:text-xs">{{ $schedules->sum('qa_1_2') }}</td>
                    <td class="px-2 py-2 md:py-3 text-center text-[11px] md:text-xs">{{ $schedules->sum('qa_inc') }}</td>
                    <td class="px-2 py-2 md:py-3 text-center text-[11px] md:text-xs">{{ $schedules->sum('qa_insp') }}</td>
                    <td class="px-2 py-2 md:py-3 text-center text-[11px] md:text-xs">{{ $schedules->sum('ppic_1') }}</td>
                    <td class="px-2 py-2 md:py-3 text-center text-[11px] md:text-xs">{{ $schedules->sum('ppic_2') }}</td>
                    <td class="px-2 py-2 md:py-3 text-center text-[11px] md:text-xs">{{ $schedules->sum('line_scc') }}</td>
                    <td class="px-2 py-2 md:py-3 text-center text-[11px] md:text-xs">{{ $schedules->sum('p1') }}</td>
                    <td class="px-2 py-2 md:py-3 text-center text-[11px] md:text-xs">{{ $schedules->sum('p2') }}</td>
                    <td class="px-2 py-2 md:py-3 text-center text-[11px] md:text-xs">{{ $schedules->sum('p3') }}</td>
                    <td class="px-2 py-2 md:py-3 text-center text-[11px] md:text-xs">{{ $schedules->sum('p5') }}</td>
                    <td class="px-2 py-2 md:py-3 text-center text-[11px] md:text-xs">{{ $schedules->sum('p6') }}</td>
                    <td class="px-2 py-2 md:py-3 text-center text-[11px] md:text-xs">{{ $schedules->sum('p7') }}</td>
                    <td class="px-2 py-2 md:py-3 text-center text-[11px] md:text-xs">{{ $schedules->sum('p8') }}</td>
                    <td class="px-2 py-2 md:py-3 text-center text-[11px] md:text-xs">{{ $schedules->sum('eng') }}</td>
                    <td class="px-2 py-2 md:py-3 text-center bg-blue-200 text-[11px] md:text-xs">{{ $schedules->sum('total') }}</td>
                    @if($needsConfimation)<td class="px-2 py-2 md:py-3"></td>@endif
                    <td class="px-2 py-2 md:py-3 bg-blue-100 sticky right-0 z-10 border-l border-blue-300"></td>
                </tr>
            </tfoot>
            @endif
        </table>
        @endif
    </div>
</div>

@if($mode == 'bulanan')
    @php
        $chartMonths = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
        $chartValues = collect(['jan', 'feb', 'mar', 'apr', 'may', 'jun', 'jul', 'aug', 'sep', 'oct', 'nov', 'dec'])
            ->map(fn ($month) => $schedules->sum(fn ($row) => (int) ($row->{$month} ?? 0)))->all();
    @endphp
    <x-monthly-bar-chart chart-id="verification-monthly-chart" title="Verification per bulan"
        description="Jumlah aktivitas verifikasi pada setiap bulan tahun {{ $tahun }}."
        :labels="$chartMonths" :values="$chartValues" axis="Verification" />
@endif

@include('verification.achievement-panel')

<script>
function toggleExportVerif() {
    document.getElementById('exportMenuVerif').classList.toggle('hidden');
}
document.addEventListener('click', function(e) {
    const dropdown = document.getElementById('exportDropdownVerif');
    if (dropdown && !dropdown.contains(e.target)) {
        document.getElementById('exportMenuVerif').classList.add('hidden');
    }
});
</script>

@endsection