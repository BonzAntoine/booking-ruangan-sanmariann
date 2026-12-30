@extends('layouts.auth')

@section('title', 'Masuk')

@section('content')
    <div class="mb-6">
        <h2 class="text-lg font-semibold text-slate-900">Masuk ke Akun Anda</h2>
        <p class="text-sm text-slate-500 mt-1">Gunakan username atau email yang telah terdaftar dan diverifikasi.</p>
    </div>

    @if (session('status'))
        <div class="mb-4 rounded-xl bg-emerald-50 border border-emerald-200 p-3.5 text-sm text-emerald-800">
            {{ session('status') }}
        </div>
    @endif

    @if (session('pending_warning'))
        <div class="mb-4 rounded-xl bg-amber-50 border border-amber-200 p-3.5 text-sm text-amber-800">
            <strong class="font-semibold">Menunggu Verifikasi:</strong> {{ session('pending_warning') }}
        </div>
    @endif

    @if ($errors->any())
        <div class="mb-4 rounded-xl bg-rose-50 border border-rose-200 p-3.5 text-sm text-rose-700">
            {{ $errors->first() }}
        </div>
    @endif

    <form method="POST" action="{{ route('login.attempt') }}" class="space-y-4">
        @csrf

        <div>
            <label for="login" class="block text-sm font-medium text-slate-700 mb-1">
                Username atau Email
            </label>
            <input
                id="login"
                name="login"
                type="text"
                value="{{ old('login') }}"
                required
                autofocus
                autocomplete="username"
                placeholder="contoh: umat_omk atau email@domain.com"
                class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm text-slate-900 placeholder-slate-400 focus:border-sky-700 focus:outline-none focus:ring-2 focus:ring-sky-700/20"
            >
        </div>

        <div>
            <div class="flex items-center justify-between mb-1">
                <label for="password" class="block text-sm font-medium text-slate-700">
                    Password
                </label>
                <a href="{{ route('password.request') }}" class="text-xs font-medium text-sky-800 hover:text-sky-600">
                    Lupa password?
                </a>
            </div>
            <div class="relative">
                <input
                    id="password"
                    name="password"
                    type="password"
                    required
                    autocomplete="current-password"
                    placeholder="Masukkan password"
                    class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 pr-16 text-sm text-slate-900 placeholder-slate-400 focus:border-sky-700 focus:outline-none focus:ring-2 focus:ring-sky-700/20"
                >
                <button
                    type="button"
                    data-toggle-password="password"
                    class="absolute inset-y-0 right-0 px-3 text-xs font-medium text-slate-500 hover:text-slate-700"
                >
                    Lihat
                </button>
            </div>
        </div>

        <div class="flex items-center">
            <input
                id="remember"
                name="remember"
                type="checkbox"
                {{ old('remember') ? 'checked' : '' }}
                class="h-4 w-4 rounded border-slate-300 text-sky-800 focus:ring-sky-700"
            >
            <label for="remember" class="ml-2 block text-sm text-slate-600">
                Ingat saya di perangkat ini
            </label>
        </div>

        <button
            type="submit"
            class="w-full rounded-xl bg-sky-900 px-4 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-sky-800 focus:outline-none focus:ring-2 focus:ring-sky-700 focus:ring-offset-2 transition cursor-pointer"
        >
            Masuk
        </button>
    </form>

    <div class="mt-6 pt-5 border-t border-slate-100 text-center text-sm text-slate-600">
        Belum punya akun?
        <a href="{{ route('register') }}" class="font-semibold text-sky-900 hover:text-sky-700">
            Daftar di sini
        </a>
    </div>

    <details class="mt-4 pt-4 border-t border-slate-100 text-center" {{ $errors->has('resend_email') || str_contains((string) session('pending_warning'), '@sanmariann.org') ? 'open' : '' }}>
        <summary class="list-none cursor-pointer text-xs font-medium text-sky-800 hover:text-sky-600">
            Belum menerima tautan verifikasi <code class="font-semibold">@sanmariann.org</code>?
        </summary>
        <form method="POST" action="{{ route('register.resend-verification') }}" class="mt-3 text-left space-y-2.5 rounded-xl bg-slate-50 border border-slate-200 p-3.5">
            @csrf
            <label for="resend_email" class="block text-xs font-medium text-slate-700">
                Masukkan email <code class="font-semibold">@sanmariann.org</code> Anda
            </label>
            <input
                id="resend_email"
                name="resend_email"
                type="email"
                value="{{ old('resend_email') }}"
                required
                placeholder="nama@sanmariann.org"
                class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs text-slate-900 placeholder-slate-400 focus:border-sky-700 focus:outline-none focus:ring-2 focus:ring-sky-700/20"
            >
            <button
                type="submit"
                class="w-full rounded-xl bg-slate-800 hover:bg-slate-700 px-3 py-2 text-xs font-semibold text-white transition cursor-pointer"
            >
                Kirim Ulang Tautan Verifikasi
            </button>
        </form>
    </details>
@endsection

@push('scripts')
<script>
    document.querySelectorAll('[data-toggle-password]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const input = document.getElementById(btn.dataset.togglePassword);
            if (!input) return;
            const isHidden = input.type === 'password';
            input.type = isHidden ? 'text' : 'password';
            btn.textContent = isHidden ? 'Tutup' : 'Lihat';
        });
    });
</script>
@endpush
