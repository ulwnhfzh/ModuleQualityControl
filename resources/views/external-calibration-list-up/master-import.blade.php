@extends('layouts.app')

@section('content')
<div class="mx-auto mt-10 max-w-xl rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
    <h2 class="mb-1 text-lg font-bold text-slate-800">Import List Up Master Kalibrator</h2>
    <p class="mb-2 text-sm text-slate-500">Pilih file Excel (.xlsx / .xls) untuk diunggah.</p>
    <p class="mb-6 text-xs text-slate-500">
        Bisa berupa file asli (sheet "MASTER CALIBRATOR") atau file hasil Export.
        Import akan <b>mengganti seluruh data tahun {{ $tahun }}</b> dengan isi file.
    </p>

    @if(session('error'))
        <div class="mb-4 rounded border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">{{ session('error') }}</div>
    @endif
    @if($errors->any())
        <div class="mb-4 rounded border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">{{ $errors->first() }}</div>
    @endif

    <form action="{{ route('external-list-up.master.import') }}" method="POST" enctype="multipart/form-data" class="space-y-4">
        @csrf
        <input type="hidden" name="tahun" value="{{ $tahun }}">

        <div>
            <label class="mb-1 block text-sm font-semibold text-slate-700">Tahun</label>
            <input type="text" value="{{ $tahun }}" readonly class="w-full cursor-not-allowed rounded-lg border border-slate-300 bg-slate-100 px-3 py-2 text-sm text-slate-600">
        </div>

        <div>
            <label class="mb-1 block text-sm font-semibold text-slate-700">Pilih File Excel</label>
            <input type="file" name="file" accept=".xls,.xlsx" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm file:mr-4 file:rounded-lg file:border-0 file:bg-blue-50 file:px-4 file:py-2 file:text-sm file:font-semibold file:text-blue-700 hover:file:bg-blue-100">
        </div>

        <div class="flex justify-end gap-3 border-t border-slate-100 pt-4">
            <a href="{{ route('external-list-up.master', ['tahun' => $tahun]) }}" class="px-4 py-2 text-sm font-semibold text-slate-600 hover:text-slate-800">Batal</a>
            <button type="submit" class="rounded-lg bg-blue-600 px-5 py-2 text-sm font-semibold text-white hover:bg-blue-700">Upload &amp; Import</button>
        </div>
    </form>
</div>
@endsection