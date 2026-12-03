@extends('layouts.app')

@section('content')

@php
    $jenis = $jenis ?? 'eksternal';
    $isInternal = $jenis === 'internal';
    $qtyField = $isInternal ? 'qty' : 'qty_set';
    $jenisLabel = $isInternal ? 'internal' : 'eksternal';
    $routeParams = ['tahun' => $tahun, 'company' => $company];
    $urlCreate = $isInternal ? route('internal.create', $routeParams) : route('eksternal.small.create', $routeParams);
    $urlImport = $isInternal ? route('internal.import.form', $routeParams) : route('eksternal.small.import.form', $routeParams);
    $urlExcel = $isInternal ? route('internal.export.excel', $routeParams) : route('eksternal.small.export.excel', $routeParams);
    $urlPdf = $isInternal ? route('internal.export.pdf', $routeParams) : route('eksternal.small.export.pdf', $routeParams);
@endphp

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
    <div class="feature-toolbar-layout flex flex-col sm:flex-row sm:justify-between sm:items-center gap-3">
        <form method="GET" action="{{ route('eksternal.small') }}" class="flex items-center gap-2 flex-wrap">
            @if(request('sidebar_context') === 'external-list-up')
                <input type="hidden" name="sidebar_context" value="external-list-up">
            @endif

            {{-- JENIS (type): kalibrasi eksternal / internal --}}
            <div class="flex items-center gap-2">
                <label for="jenis-kalibrasi" class="text-[10px] sm:text-xs font-semibold text-gray-500 whitespace-nowrap">JENIS</label>
                <select id="jenis-kalibrasi" name="jenis" onchange="this.form.submit()"
                        class="border border-gray-300 rounded text-xs sm:text-sm bg-white px-2 py-1.5 sm:px-3 sm:py-2 focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <option value="eksternal" {{ !$isInternal ? 'selected' : '' }}>Kalibrasi Eksternal</option>
                    <option value="internal" {{ $isInternal ? 'selected' : '' }}>Kalibrasi Internal</option>
                </select>
            </div>

            {{-- CATEGORY: hanya untuk kalibrasi eksternal --}}
            @unless($isInternal)
            <div class="flex items-center gap-2">
                <label for="kategori-eksternal" class="text-[10px] sm:text-xs font-semibold text-gray-500 whitespace-nowrap">CATEGORY</label>
                <select id="kategori-eksternal" aria-label="Kategori kalibrasi eksternal"
                        onchange="this.form.action = this.value; this.form.submit()"
                        class="border border-gray-300 rounded text-xs sm:text-sm bg-white px-2 py-1.5 sm:px-3 sm:py-2 focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <option value="{{ route('eksternal.small') }}" selected>SMALL TOOL</option>
                    <option value="{{ route('mesin.index', request('sidebar_context') === 'external-list-up' ? ['sidebar_context' => 'external-list-up'] : []) }}">MACHINE ALAT UKUR</option>
                    <option value="{{ route('master-calibrator.index', request('sidebar_context') === 'external-list-up' ? ['sidebar_context' => 'external-list-up'] : []) }}">MASTER KALIBRATOR</option>
                </select>
            </div>
            @endunless

            {{-- PERUSAHAAN: hanya untuk kalibrasi internal --}}
            @if($isInternal)
            <div class="flex items-center gap-2">
                <label for="perusahaan" class="text-[10px] sm:text-xs font-semibold text-gray-500 whitespace-nowrap">PERUSAHAAN</label>
                <select id="perusahaan" name="company" onchange="this.form.submit()"
                        class="border border-gray-300 rounded text-xs sm:text-sm bg-white px-2 py-1.5 sm:px-3 sm:py-2 focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <option value="HAMATETSU" {{ $company == 'HAMATETSU' ? 'selected' : '' }}>HAMATETSU</option>
                    <option value="NISSO GIKEN" {{ $company == 'NISSO GIKEN' ? 'selected' : '' }}>NISSHO GIKEN</option>
                </select>
            </div>
            @endif

            {{-- YEAR --}}
            <div class="flex items-center gap-2">
                <label for="tahun-eksternal" class="text-[10px] sm:text-xs font-semibold text-gray-500 whitespace-nowrap">YEAR</label>
                <select id="tahun-eksternal" name="tahun" onchange="this.form.submit()"
                        class="border border-gray-300 rounded text-xs sm:text-sm bg-white px-2 py-1.5 sm:px-3 sm:py-2 focus:outline-none focus:ring-2 focus:ring-blue-500">
                    @for($y = date('Y'); $y >= date('Y') - 12; $y--)
                        <option value="{{ $y }}" {{ $tahun == $y ? 'selected' : '' }}> {{ $y }}</option>
                    @endfor
                </select>
            </div>
        </form>

        <div class="feature-toolbar-actions flex items-center justify-between sm:justify-end gap-2 sm:gap-3 flex-wrap">
            <p class="text-gray-600 text-[10px] sm:text-xs whitespace-nowrap">
                Total {{ $schedules->count() }} jadwal
            </p>

            @if(Auth::check() && Auth::user()->role === 'admin')
                <a href="{{ $urlImport }}"
                   class="bg-white border border-gray-300 text-gray-700 rounded font-semibold hover:bg-gray-50 transition inline-flex items-center gap-1 whitespace-nowrap
                          px-2.5 py-1.5 text-[11px] sm:px-3 sm:py-2 sm:text-sm">
                    @include('components.icons.import') Import
                </a>

                <div class="relative inline-block" id="exportDropdownEks">
                    <button type="button" onclick="toggleExportEks()"
                            class="bg-blue-600 text-white rounded font-semibold hover:bg-blue-700 transition inline-flex items-center gap-1 whitespace-nowrap
                                   px-2.5 py-1.5 text-[11px] sm:px-3 sm:py-2 sm:text-sm">
                        @include('components.icons.export') Export
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                        </svg>
                    </button>
                    <div id="exportMenuEks"
                         class="hidden absolute right-0 mt-1 w-48 bg-white border border-gray-200 rounded-lg shadow-lg z-50 overflow-hidden">

                        <a href="{{ $urlExcel }}"
                           class="flex items-center gap-2.5 px-3 py-2.5 text-xs text-gray-700 hover:bg-blue-50 transition border-b border-gray-100">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" class="w-5 h-5 shrink-0">
                                <path fill="#1D6F42" d="M14.5 2H5a1 1 0 0 0-1 1v18a1 1 0 0 0 1 1h14a1 1 0 0 0 1-1V7.5L14.5 2z"/>
                                <path fill="#FFFFFF" d="M14 2v6h6L14 2z" opacity=".3"/>
                                <text x="12" y="17" text-anchor="middle" fill="#FFFFFF" font-family="Arial, sans-serif" font-weight="bold" font-size="9">X</text>
                            </svg>
                            <span class="font-medium">Export Excel</span>
                        </a>

                        <a href="{{ $urlPdf }}"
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
            @endif

            <a href="{{ $urlCreate }}"
               class="inline-flex items-center justify-center gap-1 whitespace-nowrap rounded bg-black px-2.5 py-1.5 text-[11px] font-semibold text-white transition hover:bg-gray-800 sm:px-3 sm:py-2 sm:text-sm">
                <span>+</span> Tambah Jadwal
            </a>
        </div>
    </div>
</div>

<p class="text-[10px] text-gray-400 mb-1 md:hidden flex items-center gap-1">
    <span>←</span> Geser tabel ke kanan untuk lihat semua kolom <span>→</span>
</p>

<div class="bg-white rounded-lg shadow-sm overflow-hidden">
    <div class="overflow-x-auto table-sticky-scroll table-fill-screen" style="-webkit-overflow-scrolling: touch;">
        <table class="data-grid w-full text-xs text-left whitespace-nowrap min-w-[1100px] border-collapse">
            <thead class="table-header uppercase">
                <tr>
                    <th class="px-2 py-2 md:py-3 border-r border-gray-700 text-[10px] md:text-xs">No</th>
                    <th class="px-2 py-2 md:py-3 border-r border-gray-700 text-[10px] md:text-xs min-w-[180px]">Tool Name</th>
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
                    <th class="px-2 py-2 md:py-3 text-[10px] md:text-xs text-center bg-blue-600 text-white">QTY SET</th>
                    <th class="px-2 py-2 md:py-3 text-[10px] md:text-xs text-center bg-gray-800 text-white sticky right-0 z-10">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($schedules as $index => $item)
                @php
                    $editUrl = $isInternal ? route('internal.edit', $item->id) : route('eksternal.small.edit', $item->id);
                    $deleteUrl = $isInternal ? route('internal.destroy', $item->id) : route('eksternal.small.destroy', $item->id);
                @endphp
                <tr class="border-b {{ $index % 2 == 0 ? 'table-row-even' : 'table-row-odd' }} hover:bg-blue-50">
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
                    <td class="px-2 py-2 text-center font-bold text-blue-700 bg-blue-50 text-[11px] md:text-xs">{{ $item->{$qtyField} ?? 0 }}</td>
                    <td class="px-2 py-2 text-center bg-white sticky right-0 z-10 border-l border-gray-200">
                        @if(Auth::check() && Auth::user()->role === 'admin')
                        <div class="flex justify-center gap-1">
                            <a href="{{ $editUrl }}"
                               class="rounded bg-blue-600 px-2 py-1 text-[10px] text-white transition hover:bg-blue-700">Edit</a>
                            <form action="{{ $deleteUrl }}" method="POST" onsubmit="return confirm('Yakin ingin menghapus?');" class="inline">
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
                    <td colspan="16" class="text-center py-6 md:py-8 text-gray-500 text-xs md:text-sm px-4">
                        Belum ada jadwal kalibrasi {{ $jenisLabel }} untuk tahun <strong>{{ $tahun }}</strong>.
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
                    <td class="px-2 py-2 md:py-3 text-center bg-blue-200 text-[11px] md:text-xs">{{ $schedules->sum($qtyField) }}</td>
                    <td class="px-2 py-2 md:py-3 bg-blue-100 sticky right-0 z-10 border-l border-blue-300"></td>
                </tr>
            </tfoot>
            @endif
        </table>
    </div>
</div>

@php
    $chartMonths = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    $chartValues = collect(['jan', 'feb', 'mar', 'apr', 'may', 'jun', 'jul', 'aug', 'sep', 'oct', 'nov', 'dec'])
        ->map(fn ($month) => $schedules->sum(fn ($row) => (int) ($row->{$month} ?? 0)))->all();
@endphp
<x-monthly-bar-chart chart-id="external-monthly-chart" title="Kalibrasi {{ $jenisLabel }} per bulan"
    description="Jumlah aktivitas kalibrasi {{ $jenisLabel }} Small Tool pada setiap bulan tahun {{ $tahun }}."
    :labels="$chartMonths" :values="$chartValues" axis="Kalibrasi" />

<script>
function toggleExportEks() {
    document.getElementById('exportMenuEks').classList.toggle('hidden');
}
document.addEventListener('click', function(e) {
    const dropdown = document.getElementById('exportDropdownEks');
    if (dropdown && !dropdown.contains(e.target)) {
        document.getElementById('exportMenuEks').classList.add('hidden');
    }
});
</script>

@endsection