@extends('layouts.auth')

@section('title', 'Reset Password')

@section('content')
    <div class="mb-5">
        <h2 class="text-lg font-semibold text-slate-900">Buat Password Baru</h2>
        <p class="text-sm text-slate-500 mt-1">Masukkan password baru untuk akun Anda di bawah ini.</p>
    </div>

    @if ($errors->any())
        <div class="mb-4 rounded-xl bg-rose-50 border border-rose-200 p-3.5 text-sm text-rose-700">
            <ul class="list-disc list-inside space-y-1">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('password.update') }}" class="space-y-4">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">

        <div>
            <label for="username" class="block text-sm font-medium text-slate-700 mb-1">Username</label>
            <input
                id="username"
                type="text"
                value="{{ $username ?? '-' }}"
                readonly
                class="w-full rounded-xl border border-slate-200 bg-slate-100 px-3.5 py-2.5 text-sm text-slate-600 cursor-not-allowed focus:outline-none"
            >
        </div>

        <div>
            <label for="email" class="block text-sm font-medium text-slate-700 mb-1">Email</label>
            <input
                id="email"
                name="email"
                type="email"
                value="{{ old('email', $email) }}"
                readonly
                required
                class="w-full rounded-xl border border-slate-200 bg-slate-100 px-3.5 py-2.5 text-sm text-slate-600 cursor-not-allowed focus:outline-none"
            >
        </div>

        <div>
            <label for="password" class="block text-sm font-medium text-slate-700 mb-1">Password Baru</label>
            <div class="relative">
                <input
                    id="password"
                    name="password"
                    type="password"
                    required
                    minlength="8"
                    autofocus
                    placeholder="Minimal 8 karakter"
                    class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 pr-16 text-sm text-slate-900 focus:border-sky-700 focus:outline-none focus:ring-2 focus:ring-sky-700/20"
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

        <div>
            <label for="password_confirmation" class="block text-sm font-medium text-slate-700 mb-1">Konfirmasi Password Baru</label>
            <div class="relative">
                <input
                    id="password_confirmation"
                    name="password_confirmation"
                    type="password"
                    required
                    minlength="8"
                    placeholder="Ulangi password baru"
                    class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 pr-16 text-sm text-slate-900 focus:border-sky-700 focus:outline-none focus:ring-2 focus:ring-sky-700/20"
                >
                <button
                    type="button"
                    data-toggle-password="password_confirmation"
                    class="absolute inset-y-0 right-0 px-3 text-xs font-medium text-slate-500 hover:text-slate-700"
                >
                    Lihat
                </button>
            </div>
        </div>

        <button
            type="submit"
            class="w-full rounded-xl bg-sky-900 px-4 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-sky-800 transition cursor-pointer"
        >
            Simpan Password Baru
        </button>
    </form>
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
