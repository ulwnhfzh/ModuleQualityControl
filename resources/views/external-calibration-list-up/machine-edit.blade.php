@extends('layouts.app')

@section('content')
<div class="mx-auto max-w-5xl rounded-lg border border-slate-200 bg-white shadow-sm">
    <header class="border-b border-slate-200 px-5 py-4">
        <h1 class="text-lg font-semibold text-slate-800">Edit Machine Alat Ukur</h1>
        <p class="mt-1 text-sm text-slate-500">{{ $item->tool_name }} · Tahun {{ $item->tahun }}</p>
    </header>
    <form method="POST" enctype="multipart/form-data" action="{{ route('external-list-up.machine.update', $item) }}" class="space-y-5 p-5">
        @csrf @method('PUT')
        @if($errors->any())<div class="rounded border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">{{ $errors->first() }}</div>@endif
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @foreach(['tool_name'=>'Tool Name','machine_model'=>'Machine Model','code_number'=>'Code Number','serial_number'=>'Number Seri','machine_number'=>'Number Machine','shop'=>'Shop'] as $field=>$label)
                <label class="text-sm font-medium text-slate-700">{{ $label }}<input readonly value="{{ $item->$field }}" class="mt-1 w-full rounded border border-slate-300 bg-slate-50 px-3 py-2"></label>
            @endforeach
            <label class="text-sm font-medium text-slate-700">Calibration Date<input readonly value="{{ $item->calibration_date?->format('d F Y') }}" class="mt-1 w-full rounded border border-slate-300 bg-slate-50 px-3 py-2"></label>
            <label class="text-sm font-medium text-slate-700">Next Calibration Date<input readonly value="{{ $item->next_calibration_date?->format('d F Y') }}" class="mt-1 w-full rounded border border-slate-300 bg-slate-50 px-3 py-2"></label>
            <label class="text-sm font-medium text-slate-700">JGM<input name="jgm" value="{{ old('jgm', $item->jgm) }}" class="mt-1 w-full rounded border border-slate-300 px-3 py-2"></label>
            <label class="text-sm font-medium text-slate-700">No. Sertifikat Kalibrasi<input name="certificate_number" maxlength="255" value="{{ old('certificate_number', $item->certificate_number) }}" placeholder="contoh: UAL/03391/26" class="mt-1 w-full rounded border border-slate-300 px-3 py-2"></label>
        </div>
        <div class="rounded border border-slate-200 p-4">
            <label class="block text-sm font-medium text-slate-700">Scan Hasil Kalibrasi (PDF/JPG/PNG, maks 10 MB)<input type="file" name="scan" accept=".pdf,.jpg,.jpeg,.png" class="mt-1 w-full text-sm"></label>
            @if($item->scan_path)<p class="mt-2 text-sm">File saat ini: <a href="{{ $item->scan_url }}" target="_blank" class="text-blue-600 underline">Lihat scan</a> <label class="ml-4"><input type="checkbox" name="remove_scan" value="1"> Hapus scan</label></p>@endif
        </div>
        <label class="block text-sm font-medium text-slate-700">Note<textarea name="note" rows="3" class="mt-1 w-full rounded border border-slate-300 px-3 py-2">{{ old('note', $item->note) }}</textarea></label>
        <div class="flex justify-end gap-2 border-t border-slate-200 pt-4"><a href="{{ route('external-list-up.machine', ['tahun'=>$item->tahun]) }}" class="rounded border border-slate-300 px-4 py-2 text-sm">Batal</a><button class="rounded bg-blue-600 px-4 py-2 text-sm font-semibold text-white">Simpan</button></div>
    </form>
</div>
@endsection
