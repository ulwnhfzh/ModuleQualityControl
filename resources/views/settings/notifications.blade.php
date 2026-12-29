@extends('layouts.app')

@section('content')

@if(session('success'))
<div data-auto-dismiss class="bg-blue-100 border border-blue-400 text-blue-700 rounded mb-3 px-4 py-3 text-sm">
    {{ session('success') }}
</div>
@endif

@if(session('error'))
<div class="bg-red-100 border border-red-400 text-red-700 rounded mb-3 px-4 py-3 text-sm">
    {{ session('error') }}
</div>
@endif
@if($errors->any())
<div class="bg-red-50 border border-red-200 text-red-700 rounded-lg mb-4 px-4 py-3 text-sm">
    <ul class="list-disc list-inside">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
</div>
@endif

{{-- HEADER --}}
<header class="mb-4 rounded-2xl border border-slate-200 bg-white px-5 py-4 shadow-sm">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <p class="text-[10px] font-bold uppercase tracking-[.16em] text-blue-700">Administrasi</p>
            <h1 class="mt-1 text-xl font-bold text-slate-900">Email &amp; notifikasi</h1>
            <p class="mt-1 text-sm text-slate-500">Atur penerima reminder dan waktu munculnya pengingat.</p>
        </div>
        <a href="{{ route('settings.index') }}"
           class="inline-flex items-center justify-center rounded-lg border border-slate-200 px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50">
            ← Pengaturan aplikasi
        </a>
    </div>
</header>

{{-- FORM --}}
<form action="{{ route('settings.notifikasi.update') }}" method="POST">
    @csrf

    <section class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm mb-4">
        <div class="mb-4">
            <h2 class="font-bold text-slate-800">Penerima email notifikasi</h2>
            <p class="text-xs text-slate-500 mt-1">Email pengingat harian dan rekap mingguan otomatis dikirim ke alamat di bawah ini.</p>
        </div>
        <label for="reminder_emails" class="block text-sm font-semibold text-slate-700 mb-1">Alamat email penerima</label>
        <textarea id="reminder_emails" name="reminder_emails" rows="3" placeholder="qc@perusahaan.com, supervisor@perusahaan.com"
                  class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-blue-500 focus:ring-2 focus:ring-blue-100">{{ old('reminder_emails', $pengaturan['reminder_emails']) }}</textarea>
        <p class="mt-1 text-xs text-slate-500">Pisahkan beberapa alamat dengan koma atau baris baru. Jika dikosongkan, email dikirim ke semua akun Admin. Verifikasi dan reset password tetap dikirim ke email akun masing-masing.</p>
    </section>

    {{-- KATEGORI WARNING --}}
    <div class="bg-white rounded-xl border border-slate-200 p-6 shadow-sm mb-4">
        <h2 class="mb-1 font-bold text-slate-800">Jadwal pengingat</h2>
        <p class="mb-4 text-xs text-slate-500">Tentukan kapan reminder mulai muncul sebelum tanggal kalibrasi atau verifikasi.</p>

        <div class="grid grid-cols-1 gap-3 lg:grid-cols-3">

            {{-- Warning Cepat --}}
            <div class="h-full rounded-xl border border-orange-200 bg-orange-50 p-4">
                <div class="flex items-start gap-3">
                    <span class="mt-1 h-2.5 w-2.5 shrink-0 rounded-full bg-orange-500" aria-hidden="true"></span>
                    <div class="flex-1">
                        <label class="block text-sm font-semibold text-orange-800 mb-1">
                            Warning Cepat (Warna Oranye)
                        </label>
                        <p class="text-xs text-orange-600 mb-2">
                            Notifikasi muncul untuk alat yang mendekati batas waktu dalam beberapa hari ke depan.
                        </p>
                        <div class="flex items-center gap-2">
                            <input type="number" name="warning_days_cepat"
                                   value="{{ $pengaturan['warning_days_cepat'] }}"
                                   min="1" max="365"
                                   class="w-24 border border-orange-300 rounded px-3 py-2 text-sm font-bold text-center focus:outline-none focus:ring-2 focus:ring-orange-500">
                            <span class="text-sm text-orange-700 font-medium">hari</span>
                        </div>
                        <p class="text-[10px] text-orange-600 mt-1">
                            Contoh: Jika diisi <strong>7</strong>, alat dengan batas waktu dalam 7 hari akan muncul dengan warna oranye.
                        </p>
                    </div>
                </div>
            </div>

            {{-- Warning Standar --}}
            <div class="h-full rounded-xl border border-blue-200 bg-blue-50 p-4">
                <div class="flex items-start gap-3">
                    <span class="mt-1 h-2.5 w-2.5 shrink-0 rounded-full bg-blue-600" aria-hidden="true"></span>
                    <div class="flex-1">
                        <label class="block text-sm font-semibold text-blue-800 mb-1">
                            Warning Standar (Warna Biru)
                        </label>
                        <p class="text-xs text-blue-600 mb-2">
                            Notifikasi aplikasi dan pengingat email untuk alat yang batas waktunya mendekat dalam beberapa hari/minggu ke depan.
                        </p>
                        <div class="flex items-center gap-2">
                            <input type="number" name="warning_days_standar"
                                   value="{{ $pengaturan['warning_days_standar'] }}"
                                   min="1" max="365"
                                   class="w-24 border border-blue-300 rounded px-3 py-2 text-sm font-bold text-center focus:outline-none focus:ring-2 focus:ring-blue-500">
                            <span class="text-sm text-blue-700 font-medium">hari</span>
                        </div>
                        <p class="text-[10px] text-blue-600 mt-1">
                            Contoh: Jika diisi <strong>30</strong>, notifikasi aplikasi muncul dengan warna biru dan pengingat email mulai dikirim saat tenggat tersisa ≤ 30 hari.
                        </p>
                    </div>
                </div>
            </div>

            {{-- Info Terlambat --}}
            <div class="h-full rounded-xl border border-rose-200 bg-rose-50 p-4">
                <div class="flex items-start gap-3">
                    <span class="mt-1 h-2.5 w-2.5 shrink-0 rounded-full bg-rose-600" aria-hidden="true"></span>
                    <div class="flex-1">
                        <label class="block text-sm font-semibold text-rose-800 mb-1">
                            Terlambat (Warna Merah)
                        </label>
                        <p class="text-xs text-rose-600">
                            <strong>Otomatis</strong> — Alat yang sudah melewati batas waktu akan selalu muncul dengan warna merah.
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- TAMPILAN NOTIFIKASI --}}
    <div class="bg-white rounded-xl border border-slate-200 p-6 shadow-sm mb-4">
        <h2 class="mb-1 font-bold text-slate-800">Notifikasi dalam aplikasi</h2>
        <p class="mb-4 text-xs text-slate-500">Pilih lokasi untuk menampilkan pengingat kepada admin.</p>

        <div class="space-y-3">

            <label class="flex items-center gap-3 cursor-pointer">
                <input type="checkbox" name="notif_dashboard" value="1"
                       {{ $pengaturan['notif_dashboard'] == 1 ? 'checked' : '' }}
                       class="w-4 h-4 text-blue-600 border-gray-300 rounded focus:ring-blue-500">
                <span class="text-sm text-gray-700">Tampilkan notifikasi di <strong>Dashboard</strong></span>
            </label>

            <label class="flex items-center gap-3 cursor-pointer">
                <input type="checkbox" name="notif_header" value="1"
                       {{ $pengaturan['notif_header'] == 1 ? 'checked' : '' }}
                       class="w-4 h-4 text-blue-600 border-gray-300 rounded focus:ring-blue-500">
                <span class="text-sm text-gray-700">Tampilkan badge notifikasi di <strong>Header</strong> (ikon bell)</span>
            </label>
        </div>
    </div>

    {{-- TOMBOL SIMPAN --}}
    <div class="sticky bottom-3 flex flex-col gap-3 rounded-xl border border-slate-200 bg-white/95 p-4 shadow-lg backdrop-blur sm:flex-row sm:items-center sm:justify-between">
        <p class="text-xs text-slate-500">Perubahan pengaturan berlaku setelah disimpan.</p>
        <div class="flex justify-end gap-2">
            <a href="{{ route('settings.index') }}"
               class="rounded-lg border border-slate-200 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                Batal
            </a>
            <button type="submit"
                    class="rounded-lg bg-blue-700 px-5 py-2 text-sm font-semibold text-white hover:bg-blue-800">
                Simpan pengaturan
            </button>
        </div>
    </div>

</form>

@endsection
