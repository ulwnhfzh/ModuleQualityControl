@extends('layouts.app')

@section('content')
@if(session('success'))<div data-auto-dismiss class="mb-3 rounded border border-blue-200 bg-blue-50 px-4 py-3 text-sm text-blue-800">{{ session('success') }}</div>@endif
@if(session('error'))<div class="mb-3 rounded border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">{{ session('error') }}</div>@endif
@if($errors->any())<div class="mb-3 rounded border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">{{ $errors->first() }}</div>@endif

<div class="feature-toolbar mb-4 rounded-xl border border-slate-200 bg-white p-3 shadow-sm sm:p-4 lg:px-5">
    <div class="feature-toolbar-layout flex flex-col gap-3">

        {{-- BAGIAN KIRI: FILTER --}}
        <div class="flex flex-wrap items-center gap-3">
            <label for="external-category" class="text-xs font-semibold text-slate-500">CATEGORY</label>
            <select id="external-category" onchange="location.href=this.value" class="rounded-lg border-slate-300 bg-white px-3 py-2 text-sm">
                <option value="{{ route('external-list-up.index', ['tahun' => $year]) }}">SMALL TOOL</option>
                <option value="{{ route('external-list-up.machine', ['tahun' => $year]) }}">MACHINE ALAT UKUR</option>
                <option value="{{ route('external-list-up.master', ['tahun' => $year]) }}" selected>MASTER KALIBRATOR</option>
            </select>
            <form method="GET" action="{{ route('external-list-up.master') }}" class="responsive-filter-grid flex flex-wrap items-center gap-2">
                <label for="master-year" class="text-xs font-semibold text-slate-500">YEAR</label>
                <select id="master-year" name="tahun" onchange="this.form.submit()" class="rounded-lg border-slate-300 bg-white px-3 py-2 text-sm">
                    @for($y = date('Y'); $y >= date('Y') - 12; $y--)
                        <option value="{{ $y }}" @selected($year == $y)> {{ $y }}</option>
                    @endfor
                </select>
                <label for="master-shop" class="text-xs font-semibold text-slate-500">SHOP</label>
                <select id="master-shop" name="shop" onchange="this.form.submit()" class="rounded-lg border-slate-300 bg-white px-3 py-2 text-sm">
                    <option value="">ALL SHOP</option>
                    @foreach($shops as $shopOption)
                        <option value="{{ $shopOption }}" @selected($shop === $shopOption)>{{ $shopOption }}</option>
                    @endforeach
                </select>
                <label for="master-tool-name" class="text-xs font-semibold text-slate-500">TOOL NAME</label>
                <select id="master-tool-name" name="tool_name" class="w-40 rounded-lg border-slate-300 bg-white px-3 py-2 text-sm sm:w-48">
                    <option value="">ALL TOOL</option>
                    @foreach($toolNameList as $toolOption)
                        <option value="{{ $toolOption }}" @selected($toolName === $toolOption)>{{ $toolOption }}</option>
                    @endforeach
                </select>
                <button type="submit" class="rounded-lg bg-slate-800 px-3 py-2 text-sm font-semibold text-white hover:bg-slate-700">Cari</button>
            </form>
        </div>

        {{-- BAGIAN KANAN: TOMBOL AKSI --}}
        <div class="flex items-center gap-2 sm:gap-3 flex-wrap justify-end">
            <p class="text-xs text-slate-500 mr-1">Halaman ini {{ $schedules->count() }} jadwal (maks. 100)</p>
            @if(Auth::check() && Auth::user()->role === 'admin')
                <a href="{{ route('external-list-up.master.import.form', ['tahun' => $year]) }}"
                   class="border border-blue-600 text-blue-600 hover:bg-blue-50 font-semibold rounded-lg px-4 py-2 text-sm transition inline-flex items-center gap-2">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="w-4 h-4">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5m-13.5-9L12 3m0 0l4.5 4.5M12 3v13.5" />
                    </svg>
                    Import
                </a>
                <a href="{{ route('external-list-up.master.export', ['tahun' => $year]) }}"
                   class="inline-flex items-center gap-2 rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-blue-700">
                    <svg fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="h-4 w-4"><path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5M16.5 12L12 16.5m0 0L7.5 12m4.5 4.5V3"/></svg>
                    Export
                </a>
            @endif
        </div>
    </div>
</div>

<div class="mb-4">
    @include('verification.achievement-panel', [
        'jenis' => 'kalibrasi_eksternal',
        'tahun' => $year,
        'company' => 'HAMATETSU',
    ])
</div>

<section class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
    <header class="border-b border-slate-200 px-4 py-3">
        <h1 class="font-semibold text-slate-800">List Up Master Kalibrator</h1>
        <p class="mt-1 text-xs text-slate-500">PT Hamatetsu Indonesia · Tahun {{ $year }} · {{ $schedules->count() }} baris pada halaman ini</p>
    </header>
    <div class="overflow-x-auto table-sticky-scroll table-fill-screen">
        <table class="period-grid data-grid w-full min-w-[1500px] border-collapse text-xs text-slate-700">
            <thead class="uppercase">
                <tr class="bg-blue-600 text-white">
                    @foreach(['NO','TOOL NAME','SPECIFICATION','NUMBER SERI','NUMBER REGISTRATION','SHOP'] as $heading)
                        <th rowspan="2" class="border border-blue-700 px-3 py-3 text-center">{{ $heading }}</th>
                    @endforeach
                    <th colspan="4" class="border border-blue-700 px-3 py-2 text-center">YEAR {{ $year }}</th>
                    <th rowspan="2" class="border border-blue-700 px-3 py-3 text-center">NOTE</th>
                    <th rowspan="2" class="border border-blue-700 px-3 py-3 text-center">AKSI</th>
                </tr>
                <tr class="bg-blue-100 text-slate-700">
                    @foreach(['CALIBRATION DATE','NEXT CALIBRATION DATE','JGM','NUMBER KALIBRASI'] as $heading)
                        <th class="border border-slate-300 px-3 py-2 text-center">{{ $heading }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @forelse($schedules as $index => $item)
                    @php($hasNg = strtoupper(trim((string) $item->jgm)) === 'NG')
                    <tr class="{{ $hasNg ? 'bg-rose-100 text-rose-900 hover:bg-rose-200' : ($index % 2 ? 'bg-slate-50' : 'bg-white') . ' hover:bg-blue-50' }}">
                        <td class="border border-slate-200 px-3 py-2 text-center">{{ ($schedules->firstItem() ?? 1) + $index }}</td>
                        <td class="border border-slate-200 px-3 py-2 font-semibold {{ $hasNg ? 'text-rose-950' : '' }}">{{ $item->tool_name }}</td>
                        <td class="border border-slate-200 px-3 py-2">{{ $item->specification ?: '-' }}</td>
                        <td class="border border-slate-200 px-3 py-2 text-center">{{ $item->serial_number ?: '-' }}</td>
                        <td class="border border-slate-200 px-3 py-2 text-center">{{ $item->registration_number ?: '-' }}</td>
                        <td class="border border-slate-200 px-3 py-2 text-center">{{ $item->shop ?: '-' }}</td>
                        <td class="border border-slate-200 px-3 py-2 text-center">{{ $item->calibration_date?->format('d F Y') ?? '-' }}</td>
                        <td class="border border-slate-200 px-3 py-2 text-center">{{ $item->next_calibration_date?->format('d F Y') ?? '-' }}</td>
                        <td class="border border-slate-200 px-3 py-2 text-center">
                            @if(strtoupper(trim((string) $item->jgm)) === 'NG')
                                <span class="rounded bg-rose-600 px-2 py-1 font-bold text-white">NG</span>
                            @elseif(strtoupper(trim((string) $item->jgm)) === 'OK')
                                <span class="rounded bg-blue-600 px-2 py-1 font-semibold text-white">OK</span>
                            @else
                                {{ $item->jgm ?: '-' }}
                            @endif
                        </td>
                        <td class="border border-slate-200 px-3 py-2 text-center">@if($item->scan_path)<a href="{{ $item->scan_url }}" target="_blank" class="font-semibold text-blue-700 underline">{{ $item->calibration_number ?: 'Lihat scan' }}</a>@else{{ $item->calibration_number ?: '-' }}@endif</td>
                        <td class="max-w-xs whitespace-normal border border-slate-200 px-3 py-2">{{ $item->note ?: '-' }}</td>
                        <td class="border border-slate-200 px-3 py-2 text-center"><div class="flex justify-center gap-1"><a href="{{ route('external-list-up.master.edit', $item) }}" class="rounded bg-blue-600 px-2 py-1 text-white">Edit</a>@if(Auth::check() && Auth::user()->role === 'admin')<form action="{{ route('external-list-up.master.destroy', $item) }}" method="POST" onsubmit="return confirm('Hapus data ini?')">@csrf @method('DELETE')<button class="rounded bg-rose-600 px-2 py-1 text-white">Hapus</button></form>@endif</div></td>
                    </tr>
                @empty
                    <tr><td colspan="11" class="border border-slate-200 px-4 py-10 text-center text-slate-500">Belum ada data Master Kalibrator tahun {{ $year }}. Klik Import untuk mengunggah file Excel.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>

<div class="mt-4 rounded-xl border border-slate-200 bg-white px-4 py-3 shadow-sm">
    {{ $schedules->links() }}
</div>
@endsection
