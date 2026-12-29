<x-guest-layout>

    <div class="text-center mb-6">
        <h2 class="text-lg sm:text-xl font-bold text-slate-800">
            Login Admin
        </h2>
        <p class="text-xs sm:text-sm text-slate-500 mt-1">
            Masukkan kredensial Anda untuk melanjutkan
        </p>
    </div>

    <!-- Session Status -->
    @if (session('status'))
        <div class="mb-4 rounded-lg border border-blue-200 bg-blue-50 px-3 py-2 text-xs text-blue-800 sm:text-sm">
            {{ session('status') }}
        </div>
    @endif

    <form method="POST" action="{{ route('login') }}">
        @csrf

        <!-- Email -->
        <div class="mb-4">
            <label for="email" class="block text-xs sm:text-sm font-semibold text-slate-700 mb-1.5">
                Email
            </label>
            <input id="email"
                   type="email"
                   name="email"
                   value="{{ old('email') }}"
                   required
                   autofocus
                   autocomplete="username"
                   placeholder="admin@hamatetsu.com"
                   class="w-full border border-slate-300 rounded-lg px-3 py-2.5 text-sm
                          focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500
                          transition">
            @error('email')
                <p class="text-rose-500 text-xs mt-1">{{ $message }}</p>
            @enderror
        </div>

        <!-- Password -->
        <div class="mb-4">
            <label for="password" class="block text-xs sm:text-sm font-semibold text-slate-700 mb-1.5">
                Password
            </label>
            <input id="password"
                   type="password"
                   name="password"
                   required
                   autocomplete="current-password"
                   placeholder="••••••••"
                   class="w-full border border-slate-300 rounded-lg px-3 py-2.5 text-sm
                          focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500
                          transition">
            @error('password')
                <p class="text-rose-500 text-xs mt-1">{{ $message }}</p>
            @enderror
        </div>

        <!-- Remember Me -->
        <div class="flex items-center justify-between gap-3 mb-5">
            <label for="remember_me" class="flex items-center text-xs sm:text-sm text-slate-600">
                <input id="remember_me" type="checkbox" name="remember" class="rounded border-slate-300 text-blue-600 focus:ring-blue-500">
                <span class="ml-2">Ingat saya</span>
            </label>
            <a href="{{ route('password.request') }}" class="text-xs sm:text-sm font-semibold text-blue-600 hover:text-blue-800">Lupa password?</a>
        </div>

        <!-- Tombol Login -->
        <button type="submit"
                class="w-full rounded-lg bg-blue-600 py-2.5 text-sm font-bold text-white shadow-sm transition hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2 active:scale-[0.98]">
            Masuk
        </button>

    </form>

</x-guest-layout>
