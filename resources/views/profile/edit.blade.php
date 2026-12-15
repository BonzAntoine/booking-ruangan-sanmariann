@extends('layouts.app')

@section('title', 'Profil Saya')

@section('content')
    <div class="max-w-2xl mx-auto space-y-6">
        <div>
            <h1 class="text-xl font-bold text-slate-900">Profil Saya</h1>
            <p class="text-sm text-slate-600 mt-0.5">Perbarui informasi kontak, seksi/sub-seksi, atau ganti password akun Anda.</p>
        </div>

        {{-- Update Profile Form --}}
        <form method="POST" action="{{ route('profile.update') }}"
              class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm space-y-4">
            @csrf
            @method('PUT')

            <h2 class="text-base font-bold text-slate-900">Informasi Akun</h2>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Username</label>
                    <input type="text" value="{{ $user->username }}" readonly
                           class="w-full rounded-xl border border-slate-200 bg-slate-100 px-3.5 py-2.5 text-sm text-slate-600 cursor-not-allowed">
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Email</label>
                    <input type="email" value="{{ $user->email }}" readonly
                           class="w-full rounded-xl border border-slate-200 bg-slate-100 px-3.5 py-2.5 text-sm text-slate-600 cursor-not-allowed">
                </div>
            </div>

            <div>
                <label for="name" class="block text-sm font-medium text-slate-700 mb-1">Nama Lengkap *</label>
                <input id="name" name="name" type="text" value="{{ old('name', $user->name) }}" required
                       class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-sky-700 focus:outline-none focus:ring-2 focus:ring-sky-700/20">
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="no_wa" class="block text-sm font-medium text-slate-700 mb-1">No. Telepon / WhatsApp *</label>
                    <input id="no_wa" name="no_wa" type="tel" value="{{ old('no_wa', $user->no_wa) }}" required pattern="08[0-9]{8,13}"
                           class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-sky-700 focus:outline-none focus:ring-2 focus:ring-sky-700/20">
                </div>
                <div>
                    <label for="nama_unit" class="block text-sm font-medium text-slate-700 mb-1">
                        Seksi / Sub-seksi ({{ $user->kategori }}) *
                    </label>
                    <input id="nama_unit" name="nama_unit" type="text" value="{{ old('nama_unit', $user->nama_unit) }}" required
                           class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-sky-700 focus:outline-none focus:ring-2 focus:ring-sky-700/20">
                </div>
            </div>

            <div class="pt-1 flex justify-end">
                <button type="submit"
                        class="rounded-xl bg-sky-900 px-5 py-2.5 text-sm font-semibold text-white hover:bg-sky-800 transition cursor-pointer">
                    Simpan Profil
                </button>
            </div>
        </form>

        {{-- Update Password Form --}}
        <form method="POST" action="{{ route('profile.password') }}"
              class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm space-y-4">
            @csrf
            @method('PUT')

            <h2 class="text-base font-bold text-slate-900">Ganti Password</h2>

            <div>
                <label for="current_password" class="block text-sm font-medium text-slate-700 mb-1">Password Saat Ini *</label>
                <input id="current_password" name="current_password" type="password" required
                       class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-sky-700 focus:outline-none focus:ring-2 focus:ring-sky-700/20">
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="password" class="block text-sm font-medium text-slate-700 mb-1">Password Baru *</label>
                    <input id="password" name="password" type="password" required minlength="8" placeholder="Minimal 8 karakter"
                           class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-sky-700 focus:outline-none focus:ring-2 focus:ring-sky-700/20">
                </div>
                <div>
                    <label for="password_confirmation" class="block text-sm font-medium text-slate-700 mb-1">Konfirmasi Password Baru *</label>
                    <input id="password_confirmation" name="password_confirmation" type="password" required minlength="8" placeholder="Ulangi password baru"
                           class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-sky-700 focus:outline-none focus:ring-2 focus:ring-sky-700/20">
                </div>
            </div>

            <div class="pt-1 flex justify-end">
                <button type="submit"
                        class="rounded-xl bg-sky-900 px-5 py-2.5 text-sm font-semibold text-white hover:bg-sky-800 transition cursor-pointer">
                    Perbarui Password
                </button>
            </div>
        </form>
    </div>
@endsection
