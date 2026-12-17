@extends('layouts.app')

@section('content')
<div class="mx-auto max-w-3xl space-y-4">
    <header class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
        <p class="text-xs font-semibold uppercase tracking-wide text-blue-700">Data Inventory Alat Ukur</p>
        <h1 class="mt-1 text-xl font-bold text-slate-900">Impor workbook Excel</h1>
        <p class="mt-2 text-sm text-slate-600">Impor SPP, kedatangan, daftar alat ukur, dan transaksi stok. Nama sheet harus mengikuti workbook sumber.</p>
    </header>

    @if($errors->any())
        <div class="rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-700">{{ $errors->first() }}</div>
    @endif

    <form method="POST" action="{{ route('DataInventoryAlatUkur.import.store') }}" enctype="multipart/form-data" class="space-y-4 rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
        @csrf
        <label class="block text-sm font-semibold text-slate-700" for="file">Pilih file Excel
            <input id="file" name="file" type="file" accept=".xlsx,.xls" required class="mt-2 block w-full rounded-lg border border-slate-300 p-2 text-sm">
        </label>
        <label class="flex items-start gap-3 rounded-lg border border-amber-200 bg-amber-50 p-3 text-sm text-amber-900">
            <input name="fresh" type="checkbox" value="1" class="mt-0.5 rounded border-amber-400">
            <span><strong>Ganti data yang sebelumnya diimpor</strong><br>Hapus baris hasil impor workbook sebelumnya sebelum memuat ulang. Input manual tetap dipertahankan.</span>
        </label>
        <div class="flex flex-wrap gap-2">
            <button class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">Mulai impor</button>
            <a href="{{ route('DataInventoryAlatUkur.rekap-alat-ukur.index') }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700">Kembali ke inventaris</a>
        </div>
    </form>

    @if(session('importWarnings'))
        <details class="rounded-xl border border-amber-200 bg-white p-4">
            <summary class="cursor-pointer text-sm font-semibold text-amber-800">Catatan impor ({{ count(session('importWarnings')) }})</summary>
            <ul class="mt-3 list-inside list-disc space-y-1 text-xs text-slate-600">
                @foreach(session('importWarnings') as $warning)<li>{{ $warning }}</li>@endforeach
            </ul>
        </details>
    @endif
</div>
@endsection
