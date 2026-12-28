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

<div class="feature-toolbar bg-white rounded-lg shadow-sm mb-3 md:mb-4 p-3 sm:p-4">
    <div class="feature-toolbar-layout flex flex-col gap-3">

        <form method="GET" action="{{ route('master-calibrator.index') }}" class="flex items-center gap-2 flex-wrap">
            @if(request('sidebar_context') === 'external-list-up')
                <input type="hidden" name="sidebar_context" value="external-list-up">
            @endif
            <div class="flex items-center gap-2">
                <label for="jenis-kalibrasi" class="text-[10px] sm:text-xs font-semibold text-gray-500 whitespace-nowrap">JENIS</label>
                <select id="jenis-kalibrasi" name="jenis"
                        onchange="if (this.value === 'internal') this.form.action = '{{ route('eksternal.small') }}'; this.form.submit()"
                        class="border border-gray-300 rounded text-xs sm:text-sm bg-white px-2 py-1.5 sm:px-3 sm:py-2 focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <option value="eksternal" selected>Kalibrasi Eksternal</option>
                    <option value="internal">Kalibrasi Internal</option>
                </select>
            </div>
            <div class="flex items-center gap-2">
                <label for="kategori" class="text-[10px] sm:text-xs font-semibold text-gray-500 whitespace-nowrap">KATEGORI</label>
                <select id="kategori" aria-label="Kategori kalibrasi eksternal"
                        onchange="this.form.action = this.value; this.form.submit()"
                        class="border border-gray-300 rounded text-xs sm:text-sm bg-white px-2 py-1.5 sm:px-3 sm:py-2 focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <option value="{{ route('eksternal.small', ['tahun' => $tahun] + (request('sidebar_context') === 'external-list-up' ? ['sidebar_context' => 'external-list-up'] : [])) }}">Small Tool</option>
                    <option value="{{ route('mesin.index', ['tahun' => $tahun] + (request('sidebar_context') === 'external-list-up' ? ['sidebar_context' => 'external-list-up'] : [])) }}">Machine Alat Ukur</option>
                    <option value="{{ route('master-calibrator.index') }}" selected>Master Kalibrator</option>
                </select>
            </div>

            <div class="flex items-center gap-2">
                <label for="tahun" class="text-[10px] sm:text-xs font-semibold text-gray-500 whitespace-nowrap">TAHUN</label>
                <select id="tahun" name="tahun" onchange="this.form.submit()" class="border border-gray-300 rounded text-xs sm:text-sm bg-white px-2 py-1.5 sm:px-3 sm:py-2 focus:outline-none focus:ring-2 focus:ring-blue-500">
                    @for($y = date('Y'); $y >= date('Y') - 5; $y--)
                        <option value="{{ $y }}" {{ $tahun == $y ? 'selected' : '' }}>YEAR {{ $y }}</option>
                    @endfor
                </select>
            </div>
        </form>

        <div class="feature-toolbar-actions flex items-center justify-between sm:justify-end gap-2 sm:gap-3 flex-wrap">
            <p class="text-gray-600 text-[10px] sm:text-xs whitespace-nowrap">
                Total {{ $schedules->count() }} alat
            </p>

            @if(Auth::check() && Auth::user()->role === 'admin')
                <a href="{{ route('master-calibrator.import.form', ['tahun' => $tahun] + (request('sidebar_context') === 'external-list-up' ? ['sidebar_context' => 'external-list-up'] : [])) }}"
                   class="bg-white border border-gray-300 text-gray-700 rounded font-semibold hover:bg-gray-50 transition inline-flex items-center gap-1 whitespace-nowrap px-2.5 py-1.5 text-[11px] sm:px-3 sm:py-2 sm:text-sm">
                    @include('components.icons.import') Import
                </a>

                <a href="{{ route('master-calibrator.export', ['tahun' => $tahun]) }}" class="inline-flex items-center gap-1 whitespace-nowrap rounded bg-blue-600 px-2.5 py-1.5 text-[11px] font-semibold text-white transition hover:bg-blue-700 sm:px-3 sm:py-2 sm:text-sm">@include('components.icons.export') Excel</a>
            @endif

            <a href="{{ route('master-calibrator.create', ['tahun' => $tahun]) }}"
               class="inline-flex items-center justify-center gap-1 whitespace-nowrap rounded bg-black px-2.5 py-1.5 text-[11px] font-semibold text-white transition hover:bg-gray-800 sm:px-3 sm:py-2 sm:text-sm">
                <span>+</span> Tambah Kalibrator
            </a>
        </div>
    </div>
</div>

<div class="bg-white rounded-lg shadow-sm overflow-hidden">
    <div class="p-4 border-b border-slate-200">
        <h2 class="text-lg font-bold text-slate-800">Master Kalibrator — {{ $tahun }}</h2>
        <p class="text-xs text-slate-500 mt-1">Struktur kolom mengikuti workbook: masa retensi, tahun kalibrasi, dan jadwal bulanan.</p>
    </div>

    <div class="overflow-x-auto table-sticky-scroll" style="-webkit-overflow-scrolling: touch;">
        <table class="data-grid w-full text-xs text-left whitespace-nowrap min-w-[1300px] border-collapse">
            <thead class="table-header uppercase bg-blue-600 text-white">
                <tr>
                    <th class="px-2 py-2 md:py-3 border-r border-blue-700 text-[10px] md:text-xs">No</th>
                    <th class="px-2 py-2 md:py-3 border-r border-blue-700 text-[10px] md:text-xs">Tool Name</th>
                    <th class="px-2 py-2 md:py-3 border-r border-blue-700 text-[10px] md:text-xs">Retention Calibration</th>
                    <th class="px-2 py-2 md:py-3 border-r border-blue-700 text-[10px] md:text-xs">Start Calibration</th>
                    <th class="px-2 py-2 md:py-3 border-r border-blue-700 text-[10px] md:text-xs">Next Calibration</th>
                    @foreach(['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'] as $month)
                        <th class="px-2 py-2 md:py-3 border-r border-blue-700 text-center text-[10px] md:text-xs">{{ $month }}</th>
                    @endforeach
                    <th class="px-2 py-2 md:py-3 border-r border-blue-700 text-center text-[10px] md:text-xs whitespace-nowrap">Qty (Set)</th>
                    @if(Auth::check() && Auth::user()->role === 'admin')
                        <th class="px-2 py-2 md:py-3 text-[10px] md:text-xs text-center sticky right-0 bg-blue-700">Aksi</th>
                    @endif
                </tr>
            </thead>
            <tbody>
                @forelse($schedules as $index => $item)
                @php
                    $qtySet = collect(['jan','feb','mar','apr','may','jun','jul','aug','sep','oct','nov','dec'])
                        ->sum(fn ($m) => (int) ($item->{$m} ?? 0));
                @endphp
                <tr class="border-b {{ $index % 2 == 0 ? 'bg-white' : 'bg-gray-50' }} hover:bg-blue-50">
                    <td class="px-2 py-2 font-semibold text-[11px] md:text-xs">{{ $index + 1 }}</td>
                    <td class="px-2 py-2 font-medium text-[11px] md:text-xs">{{ $item->tool_name }}</td>
                    <td class="px-2 py-2 text-center text-[11px] md:text-xs">{{ $item->retention_calibration ?? '-' }}</td>
                    <td class="px-2 py-2 text-center text-[11px] md:text-xs">{{ $item->start_calibration ?? '-' }}</td>
                    <td class="px-2 py-2 text-center text-[11px] md:text-xs">{{ $item->next_calibration ?? '-' }}</td>
                    @foreach(['jan','feb','mar','apr','may','jun','jul','aug','sep','oct','nov','dec'] as $month)
                        <td class="px-2 py-2 text-center text-[11px] md:text-xs">{{ $item->{$month} ?? 0 }}</td>
                    @endforeach
                    <td class="px-2 py-2 text-center text-[11px] md:text-xs font-semibold">{{ $qtySet }}</td>
                    @if(Auth::check() && Auth::user()->role === 'admin')
                    <td class="px-2 py-2 text-center bg-white sticky right-0 border-l border-gray-200">
                        <div class="flex justify-center gap-1">
                            <a href="{{ route('master-calibrator.edit', $item->id) }}" class="rounded bg-blue-600 px-2 py-1 text-[10px] text-white hover:bg-blue-700">Edit</a>
                            <form action="{{ route('master-calibrator.destroy', $item->id) }}" method="POST" onsubmit="return confirm('Yakin ingin menghapus?');" class="inline">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="rounded bg-rose-600 px-2 py-1 text-[10px] text-white hover:bg-rose-700">Hapus</button>
                            </form>
                        </div>
                    </td>
                    @endif
                </tr>
                @empty
                <tr>
                    <td colspan="{{ Auth::check() && Auth::user()->role === 'admin' ? 19 : 18 }}" class="text-center py-6 md:py-8 text-gray-500 text-xs md:text-sm px-4">
                        Belum ada data Master Kalibrator untuk tahun <strong>{{ $tahun }}</strong>.
                    </td>
                </tr>
                @endforelse
            </tbody>
            @if($schedules->isNotEmpty())
                <tfoot>
                    <tr class="border-t-2 border-slate-400 bg-slate-100 font-bold">
                        <td colspan="5" class="px-2 py-2 text-right">TOTAL</td>
                        @foreach(['jan','feb','mar','apr','may','jun','jul','aug','sep','oct','nov','dec'] as $month)
                            <td class="px-2 py-2 text-center">{{ $schedules->sum(fn ($row) => (int) $row->{$month}) }}</td>
                        @endforeach
                        <td class="px-2 py-2 text-center whitespace-nowrap">{{ $schedules->sum(fn ($row) => collect(['jan','feb','mar','apr','may','jun','jul','aug','sep','oct','nov','dec'])->sum(fn ($m) => (int) ($row->{$m} ?? 0))) }}</td>
                        @if(Auth::check() && Auth::user()->role === 'admin')
                            <td class="sticky right-0 bg-slate-100"></td>
                        @endif
                    </tr>
                </tfoot>
            @endif
        </table>
    </div>
</div>

<script>
</script>
@endsection