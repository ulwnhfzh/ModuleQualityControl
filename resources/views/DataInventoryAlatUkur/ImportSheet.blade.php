@extends('layouts.app')

@section('content')
<div class="mx-auto max-w-3xl space-y-4">
    <header class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
        <p class="text-xs font-semibold uppercase tracking-wide text-blue-700">Data Inventory Alat Ukur</p>
        <h1 class="mt-1 text-lg font-bold text-slate-900 sm:text-xl">Impor Excel — {{ $sheet['menu'] }}</h1>
        <p class="mt-2 text-sm text-slate-600">Pilih workbook Excel. Aplikasi hanya membaca sheet <strong>{{ $sheet['excel_sheet'] }}</strong> untuk fitur ini; sheet lain akan dilewati. Header kolom dapat berada di 30 baris pertama.</p>
    </header>

    @if($errors->any())
        <div class="rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-700">
            <ul class="list-inside list-disc space-y-1">
                @foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('DataInventoryAlatUkur.' . $sheet['route'] . '.import.store') }}" enctype="multipart/form-data" class="space-y-4 rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
        @csrf
        <label class="block text-sm font-semibold text-slate-700" for="file">Pilih file Excel
            <input id="file" name="file" type="file" accept=".xlsx,.xls" required class="mt-2 block w-full rounded-lg border border-slate-300 p-2 text-sm">
        </label>
        <p class="text-xs text-slate-500">Baris valid pada sheet ini akan ditambahkan atau diperbarui. Sheet fitur lain dan sheet grafik tidak ikut diimpor; data tabel lain tetap tidak berubah.</p>
        <div class="flex flex-wrap gap-2">
            <button type="submit" class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">Impor {{ $sheet['menu'] }}</button>
            <a href="{{ $backUrl }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">Kembali</a>
        </div>
    </form>
</div>
@endsection
