@extends('layouts.app')

@section('content')
@php($isAdmin = Auth::check() && Auth::user()->role === 'admin')
@foreach(['success', 'error'] as $key)
    @if(session($key))<div class="mb-3 rounded border bg-white px-4 py-3 text-sm">{{ session($key) }}</div>@endif
@endforeach
@if($errors->any())<div class="mb-3 rounded border bg-white px-4 py-3 text-sm text-red-700">{{ $errors->first() }}</div>@endif

<div class="mb-4 flex flex-wrap items-center gap-3 rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
    <label for="machine-category" class="text-xs font-semibold text-slate-500">CATEGORY</label>
    <select id="machine-category" onchange="location.href=this.value" class="rounded-lg border-slate-300 bg-white px-3 py-2 text-sm">
        <option value="{{ route('external-list-up.index', ['tahun' => $year]) }}">SMALL TOOL</option>
        <option value="{{ route('external-list-up.machine', ['tahun' => $year]) }}" selected>MACHINE ALAT UKUR</option>
        <option value="{{ route('master-calibrator.index', ['tahun' => $year, 'sidebar_context' => 'external-list-up']) }}">MASTER KALIBRATOR</option>
    </select>

    <form method="GET" action="{{ route('external-list-up.machine') }}" class="flex flex-wrap items-center gap-2">
        <label for="machine-year" class="text-xs font-semibold text-slate-500">YEAR</label>
        <select id="machine-year" name="tahun" onchange="this.form.submit()" class="rounded-lg border-slate-300 bg-white px-3 py-2 text-sm">
            @for($y = date('Y'); $y >= date('Y') - 12; $y--)
                <option value="{{ $y }}" @selected($year == $y)>{{ $y }}</option>
            @endfor
        </select>

        <label for="machine-shop" class="text-xs font-semibold text-slate-500">SHOP</label>
        <select id="machine-shop" name="shop" onchange="this.form.submit()" class="rounded-lg border-slate-300 bg-white px-3 py-2 text-sm">
            <option value="">ALL SHOP</option>
            @foreach($shops as $option)
                <option value="{{ $option }}" @selected($shop === $option)>{{ $option }}</option>
            @endforeach
        </select>

        <label for="machine-tool" class="text-xs font-semibold text-slate-500">TOOL NAME</label>
        <select id="machine-tool" name="tool_name" class="w-48 rounded-lg border-slate-300 bg-white px-3 py-2 text-sm">
            <option value="">ALL TOOL</option>
            @foreach($toolNames as $option)
                <option value="{{ $option }}" @selected($toolName === $option)>{{ $option }}</option>
            @endforeach
        </select>

        <button type="submit" class="rounded-lg bg-slate-800 px-3 py-2 text-sm font-semibold text-white hover:bg-slate-700">Cari</button>
    </form>

    @if($isAdmin)
        <div class="flex items-center gap-3" style="margin-left: auto;">
            <a href="{{ route('external-list-up.machine.import.form', ['tahun' => $year]) }}" class="inline-flex items-center gap-2 rounded-lg border border-blue-600 px-4 py-2 text-sm font-semibold text-blue-600 hover:bg-blue-50">
                <svg fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="h-4 w-4"><path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5m-13.5-9L12 3m0 0l4.5 4.5M12 3v13.5"/></svg>
                Import
            </a>
            <a href="{{ route('external-list-up.machine.export', array_filter(['tahun' => $year, 'shop' => $shop, 'tool_name' => $toolName], fn ($value) => $value !== null && $value !== '')) }}" class="inline-flex items-center gap-2 rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-blue-700">
                <svg fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="h-4 w-4"><path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5M16.5 12L12 16.5m0 0L7.5 12m4.5 4.5V3"/></svg>
                Export
            </a>
        </div>
    @endif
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
        <h1 class="font-semibold text-slate-800">List Up Machine Alat Ukur</h1>
        <p class="mt-1 text-xs text-slate-500">PT Hamatetsu Indonesia · Tahun {{ $year }} · {{ $items->count() }} baris pada halaman ini</p>
    </header>
    <div class="overflow-x-auto table-sticky-scroll table-fill-screen">
        <table class="period-grid data-grid w-full min-w-[1500px] border-collapse text-xs text-slate-700">
            <thead class="uppercase">
                <tr class="bg-blue-600 text-white">
                    @foreach(['No','Tool Name','Machine Model','Code Number','Number Seri','Number Machine','Shop'] as $heading)
                        <th rowspan="2" class="border border-blue-700 px-3 py-3">{{ $heading }}</th>
                    @endforeach
                    <th colspan="4" class="border border-blue-700 px-3 py-2">Year {{ $year }}</th>
                    <th rowspan="2" class="border border-blue-700 px-3 py-3">Note</th>
                    <th rowspan="2" class="border border-blue-700 px-3 py-3 text-center">Aksi</th>
                </tr>
                <tr class="bg-blue-100 text-slate-700">
                    @foreach(['Calibration Date','Next Calibration Date','JGM','Number Sertifikat'] as $heading)
                        <th class="border border-slate-300 px-3 py-2">{{ $heading }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @forelse($items as $item)
                    <tr class="text-center hover:bg-blue-50">
                        <td class="border border-slate-200 px-3 py-2">{{ $loop->iteration }}</td>
                        @foreach(['tool_name','machine_model','code_number','serial_number','machine_number','shop'] as $field)
                            <td class="border border-slate-200 px-3 py-2">{{ $item->$field ?? '-' }}</td>
                        @endforeach
                        <td class="border border-slate-200 px-3 py-2">{{ $item->calibration_date?->format('d F Y') ?? '-' }}</td>
                        <td class="border border-slate-200 px-3 py-2">{{ $item->next_calibration_date?->format('d F Y') ?? '-' }}</td>
                        <td class="border border-slate-200 px-3 py-2">{{ $item->jgm ?? '-' }}</td>
                        <td class="border border-slate-200 px-3 py-2">@if($item->scan_path)<a href="{{ $item->scan_url }}" target="_blank" class="font-semibold text-blue-700 underline">{{ $item->certificate_number ?: 'Lihat scan' }}</a>@else{{ $item->certificate_number ?: '-' }}@endif</td>
                        <td class="border border-slate-200 px-3 py-2">{{ $item->note ?? '-' }}</td>
                        <td class="border border-slate-200 px-3 py-2 text-center"><div class="flex justify-center gap-1"><a href="{{ route('external-list-up.machine.edit', $item) }}" class="rounded bg-blue-600 px-2 py-1 text-white">Edit</a>@if($isAdmin)<form method="POST" action="{{ route('external-list-up.machine.destroy', $item) }}" onsubmit="return confirm('Hapus data ini?')">@csrf @method('DELETE')<button class="rounded bg-rose-600 px-2 py-1 text-white">Hapus</button></form>@endif</div></td>
                    </tr>
                @empty
                    <tr><td colspan="12" class="px-4 py-10 text-center text-slate-500">Belum ada data untuk filter atau tahun ini.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>
@endsection
