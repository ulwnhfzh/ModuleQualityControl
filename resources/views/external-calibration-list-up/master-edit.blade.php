@extends('layouts.app')

@section('content')
<div class="mx-auto max-w-5xl rounded-lg border border-slate-200 bg-white shadow-sm">
    <header class="border-b border-slate-200 px-5 py-4">
        <h1 class="text-lg font-semibold text-slate-800">Edit Master Kalibrator</h1>
        <p class="mt-1 text-sm text-slate-500">{{ $item->tool_name }} · Tahun {{ $year }}</p>
    </header>
    <form method="POST" enctype="multipart/form-data" action="{{ route('external-list-up.master.update', $item) }}" class="space-y-5 p-5">
        @csrf
        @method('PUT')
        @if($errors->any())<div class="rounded border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">{{ $errors->first() }}</div>@endif
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            <label class="text-sm font-medium text-slate-700">Tool Name<input readonly value="{{ $item->tool_name }}" class="mt-1 w-full rounded border border-slate-300 bg-slate-50 px-3 py-2"></label>
            <label class="text-sm font-medium text-slate-700">Specification<input readonly value="{{ $item->specification }}" class="mt-1 w-full rounded border border-slate-300 bg-slate-50 px-3 py-2"></label>
            <label class="text-sm font-medium text-slate-700">Number Seri<input readonly value="{{ $item->serial_number }}" class="mt-1 w-full rounded border border-slate-300 bg-slate-50 px-3 py-2"></label>
            <label class="text-sm font-medium text-slate-700">Number Registration<input readonly value="{{ $item->registration_number }}" class="mt-1 w-full rounded border border-slate-300 bg-slate-50 px-3 py-2"></label>
            <label class="text-sm font-medium text-slate-700">Shop<input readonly value="{{ $item->shop }}" class="mt-1 w-full rounded border border-slate-300 bg-slate-50 px-3 py-2"></label>
            <label class="text-sm font-medium text-slate-700">Calibration Date<input type="date" name="calibration_date" value="{{ old('calibration_date', $item->calibration_date?->format('Y-m-d')) }}" class="mt-1 w-full rounded border border-slate-300 px-3 py-2"></label>
            <label class="text-sm font-medium text-slate-700">Next Calibration Date<input type="date" name="next_calibration_date" value="{{ old('next_calibration_date', $item->next_calibration_date?->format('Y-m-d')) }}" class="mt-1 w-full rounded border border-slate-300 px-3 py-2"></label>
            <label class="text-sm font-medium text-slate-700">JGM<input type="text" name="jgm" value="{{ old('jgm', $item->jgm) }}" class="mt-1 w-full rounded border border-slate-300 px-3 py-2"></label>
            <label class="text-sm font-medium text-slate-700">No. Sertifikat Kalibrasi<input type="text" name="calibration_number" maxlength="100" placeholder="contoh: UAL/03391/26" value="{{ old('calibration_number', $item->calibration_number) }}" class="mt-1 w-full rounded border border-slate-300 px-3 py-2"></label>
        </div>
        <div class="rounded border border-slate-200 p-4">
            <label class="block text-sm font-medium text-slate-700">Scan Hasil Kalibrasi (PDF/JPG/PNG, maks 10 MB)
                <input type="file" name="scan" accept=".pdf,.jpg,.jpeg,.png" class="mt-1 w-full text-sm">
            </label>
            @if($item->scan_path)
                <p class="mt-2 text-sm text-slate-700">File saat ini: <a href="{{ $item->scan_url }}" target="_blank" class="text-blue-600 underline">Lihat scan</a>
                    <label class="ml-4 inline-flex items-center gap-1"><input type="checkbox" name="remove_scan" value="1"> Hapus scan</label>
                </p>
            @endif
        </div>
        <label class="block text-sm font-medium text-slate-700">Note<textarea name="note" rows="3" class="mt-1 w-full rounded border border-slate-300 px-3 py-2">{{ old('note', $item->note) }}</textarea></label>
        <div class="flex justify-end gap-2 border-t border-slate-200 pt-4"><a href="{{ route('external-list-up.master', ['tahun' => $year]) }}" class="rounded border border-slate-300 px-4 py-2 text-sm">Batal</a><button class="rounded bg-blue-600 px-4 py-2 text-sm font-semibold text-white">Simpan</button></div>
    </form>
</div>
@endsection
