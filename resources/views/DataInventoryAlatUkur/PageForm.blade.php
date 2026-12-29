@extends('layouts.app')

@section('content')
<div class="mb-4 rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
    <p class="text-xs font-semibold uppercase tracking-wide text-blue-700">Data Inventory Alat Ukur</p>
    <h1 class="mt-1 text-lg font-bold text-slate-900">{{ $isEdit ? 'Ubah' : 'Tambah' }} {{ $sheet['menu'] }}</h1>
</div>

<form method="POST" enctype="multipart/form-data" action="{{ $action }}" class="grid grid-cols-1 gap-4 rounded-xl border border-slate-200 bg-white p-4 shadow-sm sm:grid-cols-2">
    @csrf
    @if($method !== 'POST')
        @method($method)
    @endif

    @foreach($fields as $field)
        <label class="flex flex-col gap-1 text-xs font-semibold text-slate-600">
            <span>{{ $field['label'] }}@if($field['required']) <span class="text-red-500">*</span>@endif</span>

            @if($field['type'] === 'select')
                <select name="{{ $field['key'] }}" class="rounded-md border-slate-300 text-sm" @required($field['required'])>
                    <option value="">-- pilih --</option>
                    @foreach($field['options'] as $opt)
                        <option value="{{ $opt }}" @selected(old($field['key'], $values[$field['key']] ?? '') === $opt)>{{ $opt }}</option>
                    @endforeach
                </select>
            @else
                <input
                    type="{{ $field['type'] === 'date' ? 'date' : ($field['type'] === 'number' ? 'number' : 'text') }}"
                    name="{{ $field['key'] }}"
                    id="{{ $field['key'] }}"
                    value="{{ old($field['key'], $values[$field['key']] ?? '') }}"
                    @if($field['type'] === 'number') min="0" @endif
                    @if($field['type'] === 'lookup') list="kode-list" autocomplete="off" @endif
                    @readonly($field['readonly'])
                    @required($field['required'] && !$field['readonly'])
                    class="rounded-md border-slate-300 text-sm {{ $field['readonly'] ? 'bg-slate-100 text-slate-600' : '' }}">
                @if($field['type'] === 'lookup')
                    <span id="lookup-status" class="text-[11px] font-normal text-slate-500">Ketik atau pilih kode, data lain terisi otomatis dari REKAP ALAT UKUR.</span>
                @endif
            @endif

            @error($field['key'])
                <span class="text-[11px] font-normal text-red-600">{{ $message }}</span>
            @enderror
        </label>
    @endforeach

    @if($sheet['route'] === 'spp' && $isEdit)
        <div class="rounded-lg border border-slate-200 p-4 sm:col-span-2">
            <label class="flex flex-col gap-1 text-xs font-semibold text-slate-600">Scan Dokumen SPP (PDF/JPG/PNG, maks 10 MB)
                <input type="file" name="scan" accept=".pdf,.jpg,.jpeg,.png" class="mt-1 w-full text-sm">
            </label>
            @if(!empty($extra['scanUrl']))
                <p class="mt-2 text-sm">File saat ini: <a href="{{ $extra['scanUrl'] }}" target="_blank" class="font-semibold text-blue-700 underline">Lihat scan</a>
                    <label class="ml-3 inline-flex items-center gap-1 font-normal"><input type="checkbox" name="remove_scan" value="1"> Hapus scan</label>
                </p>
            @endif
        </div>
    @endif

    @if($sheet['route'] === 'kedatangan' && $isEdit)
        <div class="rounded-lg border border-slate-200 p-4 sm:col-span-2">
            <label class="flex flex-col gap-1 text-xs font-semibold text-slate-600">Scan Bukti Penerimaan (PDF/JPG/PNG, maks 10 MB)
                <input type="file" name="scan" accept=".pdf,.jpg,.jpeg,.png" class="mt-1 w-full text-sm">
            </label>
            @if(!empty($extra['scanUrl']))
                <p class="mt-2 text-sm">File saat ini: <a href="{{ $extra['scanUrl'] }}" target="_blank" class="font-semibold text-blue-700 underline">Lihat scan</a>
                    <label class="ml-3 inline-flex items-center gap-1 font-normal"><input type="checkbox" name="remove_scan" value="1"> Hapus scan</label>
                </p>
            @endif
        </div>
    @endif

    @if($sheet['route'] === 'keluar' && $isEdit)
        <div class="rounded-lg border border-slate-200 p-4 sm:col-span-2">
            <label class="flex flex-col gap-1 text-xs font-semibold text-slate-600">Scan Bukti Pengeluaran (PDF/JPG/PNG, maks 10 MB)
                <input type="file" name="scan" accept=".pdf,.jpg,.jpeg,.png" class="mt-1 w-full text-sm">
            </label>
            @if(!empty($extra['scanUrl']))
                <p class="mt-2 text-sm">File saat ini: <a href="{{ $extra['scanUrl'] }}" target="_blank" class="font-semibold text-blue-700 underline">Lihat scan</a>
                    <label class="ml-3 inline-flex items-center gap-1 font-normal"><input type="checkbox" name="remove_scan" value="1"> Hapus scan</label>
                </p>
            @endif
        </div>
    @endif

    @if(!empty($extra['kodeList']))
        <datalist id="kode-list">
            @foreach($extra['kodeList'] as $kode)
                <option value="{{ $kode }}"></option>
            @endforeach
        </datalist>
    @endif

    <div class="flex items-center gap-2 sm:col-span-2">
        <button type="submit" class="rounded-lg bg-blue-600 px-4 py-2 text-xs font-semibold text-white hover:bg-blue-700">Simpan</button>
        <a href="{{ $backUrl }}" class="rounded-lg border border-slate-300 px-4 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50">Batal</a>
    </div>
</form>

@if(collect($fields)->contains('type', 'lookup'))
<script>
document.addEventListener('DOMContentLoaded', function () {
    const kodeInput = document.getElementById('kode_alat_ukur');
    if (!kodeInput) return;

    const autoFields = ['nama_alat_ukur', 'kategori', 'type', 'size', 'number_seri', 'number_reg', 'number_order'];
    const status = document.getElementById('lookup-status');
    const baseUrl = {{ Js::from(url('data-inventory-alat-ukur/rekap-alat-ukur/lookup')) }};

    function clearAuto() {
        autoFields.forEach(function (name) {
            const el = document.querySelector('[name="' + name + '"]');
            if (el) el.value = '';
        });
    }

    kodeInput.addEventListener('change', async function () {
        const kode = this.value.trim();
        if (!kode) { clearAuto(); return; }

        const res = await fetch(baseUrl + '/' + encodeURIComponent(kode), { headers: { 'Accept': 'application/json' } });
        if (!res.ok) {
            clearAuto();
            status.textContent = 'Kode tidak ditemukan di REKAP ALAT UKUR.';
            status.className = 'text-[11px] font-normal text-red-600';
            return;
        }

        const data = await res.json();
        autoFields.forEach(function (name) {
            const el = document.querySelector('[name="' + name + '"]');
            if (el) el.value = data[name] ?? '';
        });
        status.textContent = 'Stok akhir saat ini: ' + data.stock_akhir;
        status.className = 'text-[11px] font-normal text-slate-600';
    });
});
</script>
@endif
@endsection
