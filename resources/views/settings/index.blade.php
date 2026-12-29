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
@if(session('warning'))
<div class="bg-amber-50 border border-amber-200 text-amber-800 rounded mb-3 px-4 py-3 text-sm">
    {{ session('warning') }}
</div>
@endif

<header class="mb-5 border-b border-slate-200 pb-4">
    <h1 class="text-xl font-semibold text-slate-900">Pengaturan</h1>
    <p class="mt-1 text-sm text-slate-500">Akun administrator dan pengaturan notifikasi aplikasi.</p>
</header>

<div class="grid grid-cols-1 items-start gap-5 xl:grid-cols-[minmax(0,0.9fr)_minmax(0,1.1fr)]">
    <section class="min-w-0 rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
        <div class="border-b border-slate-100 pb-4">
            <h2 class="text-sm font-semibold text-slate-900">Akun administrator</h2>
            <p class="mt-1 text-xs text-slate-500">Informasi akun yang digunakan untuk masuk ke aplikasi.</p>
        </div>

        <dl class="divide-y divide-slate-100">
            <div class="grid grid-cols-[120px_minmax(0,1fr)] gap-3 py-3">
                <dt class="text-xs text-slate-500">Nama</dt>
                <dd class="text-xs font-medium text-slate-800">{{ $user->name }}</dd>
            </div>
            <div class="grid grid-cols-[120px_minmax(0,1fr)] gap-3 py-3">
                <dt class="text-xs text-slate-500">Email akun</dt>
                <dd class="break-all text-xs font-medium text-slate-800">{{ $user->email }}</dd>
            </div>
            <div class="grid grid-cols-[120px_minmax(0,1fr)] gap-3 py-3">
                <dt class="text-xs text-slate-500">Verifikasi</dt>
                <dd class="text-xs font-medium {{ $user->hasVerifiedEmail() ? 'text-emerald-700' : 'text-amber-700' }}">{{ $user->hasVerifiedEmail() ? 'Terverifikasi' : 'Belum diverifikasi' }}</dd>
            </div>
            <div class="grid grid-cols-[120px_minmax(0,1fr)] gap-3 py-3">
                <dt class="text-xs text-slate-500">Terdaftar</dt>
                <dd class="text-xs font-medium text-slate-800">{{ $user->created_at?->format('d M Y') ?? '-' }}</dd>
            </div>
        </dl>

        <div class="mt-2 flex flex-wrap items-center gap-3 border-t border-slate-100 pt-4">
            <a href="{{ route('settings.user.edit', $user) }}" class="inline-flex items-center rounded-md bg-blue-700 px-3.5 py-2 text-xs font-semibold text-white hover:bg-blue-800">Edit akun</a>
            @unless($user->hasVerifiedEmail())
                <form action="{{ route('settings.user.verify-email', $user) }}" method="POST">
                    @csrf
                    <button type="submit" class="text-xs font-semibold text-blue-700 hover:underline">Kirim ulang verifikasi</button>
                </form>
            @endunless
            <form action="{{ route('settings.user.password-reset', $user) }}" method="POST">
                @csrf
                <button type="submit" class="inline-flex items-center rounded-md bg-blue-700 px-3.5 py-2 text-xs font-semibold text-white hover:bg-blue-800">Kirim tautan reset password</button>
            </form>
        </div>
    </section>

    <section class="min-w-0 rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
        <div class="flex flex-wrap items-start justify-between gap-3 border-b border-slate-100 pb-4">
            <div>
                <h2 class="text-sm font-semibold text-slate-900">Pengingat dan notifikasi</h2>
                <p class="mt-1 text-xs text-slate-500">Ringkasan pengaturan reminder untuk aplikasi.</p>
            </div>
            <a href="{{ route('settings.notifikasi') }}" class="text-xs font-semibold text-blue-700 hover:underline">Ubah pengaturan</a>
        </div>

        <div class="py-4">
            <h3 class="text-xs font-semibold text-slate-700">Penerima email reminder</h3>
            @if($notificationSummary['uses_admin_default'])
                <p class="mt-1 text-xs text-slate-600">Email dikirim ke akun administrator: {{ $user->email }}</p>
            @else
                <ul class="mt-2 space-y-1.5">
                    @foreach($notificationSummary['recipients'] as $email)
                        <li class="break-all text-xs text-slate-700">{{ $email }}</li>
                    @endforeach
                </ul>
            @endif
        </div>

        <div class="grid grid-cols-1 divide-y divide-slate-100 border-y border-slate-100 sm:grid-cols-2 sm:divide-x sm:divide-y-0">
            <div class="py-3 sm:pr-4">
                <p class="text-xs text-slate-500">Pengingat cepat</p>
                <p class="mt-1 text-sm font-semibold text-slate-800">{{ $notificationSummary['warning_fast'] }} hari sebelum batas</p>
            </div>
            <div class="py-3 sm:pl-4">
                <p class="text-xs text-slate-500">Pengingat standar</p>
                <p class="mt-1 text-sm font-semibold text-slate-800">{{ $notificationSummary['warning_standard'] }} hari sebelum batas</p>
            </div>
        </div>

        <div class="flex flex-wrap gap-x-5 gap-y-2 pt-4 text-xs text-slate-600">
            <span>Dashboard: <strong class="font-semibold {{ $notificationSummary['dashboard'] ? 'text-emerald-700' : 'text-slate-500' }}">{{ $notificationSummary['dashboard'] ? 'Aktif' : 'Nonaktif' }}</strong></span>
            <span>Header: <strong class="font-semibold {{ $notificationSummary['header'] ? 'text-emerald-700' : 'text-slate-500' }}">{{ $notificationSummary['header'] ? 'Aktif' : 'Nonaktif' }}</strong></span>
        </div>
    </section>
</div>

@endsection
