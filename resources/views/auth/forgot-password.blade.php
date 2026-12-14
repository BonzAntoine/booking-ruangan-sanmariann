@extends('layouts.auth')

@section('title', 'Lupa Password')

@section('content')
    <div class="mb-5">
        <h2 class="text-lg font-semibold text-slate-900">Lupa Password</h2>
        <p class="text-sm text-slate-500 mt-1">
            Anda dapat mengatur ulang password melalui email terdaftar atau menghubungi Sekretariat/Admin Paroki.
        </p>
    </div>

    @if (session('status'))
        <div class="mb-4 rounded-xl bg-emerald-50 border border-emerald-200 p-3.5 text-sm text-emerald-800">
            {{ session('status') }}
        </div>
    @endif

    @if ($errors->any())
        <div class="mb-4 rounded-xl bg-rose-50 border border-rose-200 p-3.5 text-sm text-rose-700">
            {{ $errors->first() }}
        </div>
    @endif

    <form method="POST" action="{{ route('password.email') }}" class="space-y-4">
        @csrf

        <div>
            <label for="email" class="block text-sm font-medium text-slate-700 mb-1">
                Opsi 1: Reset via Email Terdaftar
            </label>
            <input
                id="email"
                name="email"
                type="email"
                value="{{ old('email') }}"
                required
                autofocus
                placeholder="nama@email.com"
                class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm text-slate-900 placeholder-slate-400 focus:border-sky-700 focus:outline-none focus:ring-2 focus:ring-sky-700/20"
            >
        </div>

        <button
            type="submit"
            class="w-full rounded-xl bg-sky-900 px-4 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-sky-800 focus:outline-none focus:ring-2 focus:ring-sky-700 focus:ring-offset-2 transition cursor-pointer"
        >
            Kirim Tautan Reset Password
        </button>
    </form>

    <div class="mt-5 rounded-xl bg-slate-50 border border-slate-200 p-4 space-y-2.5">
        <p class="text-xs font-semibold uppercase tracking-wide text-slate-700">
            Opsi 2: Hubungi Sekretariat / Admin
        </p>
        <p class="text-xs text-slate-600 leading-relaxed">
            Jika Anda lupa email terdaftar atau tidak menerima tautan reset, silakan hubungi Sekretariat Paroki Santa Maria Annuntiata Sidoarjo ({{ $secretariatWa }}) untuk bantuan reset password manual.
        </p>
        @if ($secretariatWaUrl)
            <a href="{{ $secretariatWaUrl }}" target="_blank" rel="noopener"
               class="inline-flex w-full items-center justify-center rounded-xl bg-emerald-600 hover:bg-emerald-700 px-4 py-2 text-xs font-semibold text-white transition">
                Hubungi Sekretariat via WhatsApp &nearr;
            </a>
        @endif
    </div>

    <div class="mt-6 pt-5 border-t border-slate-100 text-center text-sm text-slate-600">
        <a href="{{ route('login') }}" class="font-semibold text-sky-900 hover:text-sky-700">
            &larr; Kembali ke halaman Masuk
        </a>
    </div>
@endsection
