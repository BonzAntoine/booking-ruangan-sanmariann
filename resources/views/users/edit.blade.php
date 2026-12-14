@extends('layouts.app')

@section('title', 'Edit Profil User')

@section('content')
    <div class="max-w-2xl mx-auto">
        <div class="mb-5">
            <a href="{{ route('users.index') }}" class="text-xs font-semibold text-sky-900 hover:text-sky-700">
                &larr; Kembali ke Verifikasi &amp; User
            </a>
            <h1 class="text-xl font-bold text-slate-900 mt-1">
                Edit Profil: {{ $editedUser->name }}
            </h1>
        </div>

        <form method="POST" action="{{ route('users.update', $editedUser) }}"
              class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm space-y-4">
            @csrf
            @method('PUT')

            <div>
                <label for="name" class="block text-sm font-medium text-slate-700 mb-1">
                    Nama Lengkap <span class="text-rose-500">*</span>
                </label>
                <input
                    id="name"
                    name="name"
                    type="text"
                    value="{{ old('name', $editedUser->name) }}"
                    required
                    class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-sky-700 focus:outline-none focus:ring-2 focus:ring-sky-700/20"
                >
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="username" class="block text-sm font-medium text-slate-700 mb-1">
                        Username <span class="text-rose-500">*</span>
                    </label>
                    <input
                        id="username"
                        name="username"
                        type="text"
                        value="{{ old('username', $editedUser->username) }}"
                        required
                        class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-sky-700 focus:outline-none focus:ring-2 focus:ring-sky-700/20"
                    >
                </div>

                <div>
                    <label for="no_wa" class="block text-sm font-medium text-slate-700 mb-1">
                        No. Telepon / WhatsApp <span class="text-rose-500">*</span>
                    </label>
                    <input
                        id="no_wa"
                        name="no_wa"
                        type="tel"
                        value="{{ old('no_wa', $editedUser->no_wa) }}"
                        required
                        pattern="08[0-9]{8,13}"
                        class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-sky-700 focus:outline-none focus:ring-2 focus:ring-sky-700/20"
                    >
                </div>
            </div>

            <div>
                <label for="email" class="block text-sm font-medium text-slate-700 mb-1">
                    Email <span class="text-rose-500">*</span>
                </label>
                <input
                    id="email"
                    name="email"
                    type="email"
                    value="{{ old('email', $editedUser->email) }}"
                    required
                    class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-sky-700 focus:outline-none focus:ring-2 focus:ring-sky-700/20"
                >
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="kategori" class="block text-sm font-medium text-slate-700 mb-1">
                        Kategori <span class="text-rose-500">*</span>
                    </label>
                    <select
                        id="kategori"
                        name="kategori"
                        required
                        class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm focus:border-sky-700 focus:outline-none focus:ring-2 focus:ring-sky-700/20"
                    >
                        @foreach ($kategoriList as $kat)
                            <option value="{{ $kat }}" {{ old('kategori', $editedUser->kategori) === $kat ? 'selected' : '' }}>
                                {{ $kat }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="nama_unit" class="block text-sm font-medium text-slate-700 mb-1">
                        Seksi / Sub-seksi <span class="text-rose-500">*</span>
                    </label>
                    <input
                        id="nama_unit"
                        name="nama_unit"
                        type="text"
                        value="{{ old('nama_unit', $editedUser->nama_unit) }}"
                        required
                        class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-sky-700 focus:outline-none focus:ring-2 focus:ring-sky-700/20"
                    >
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="role" class="block text-sm font-medium text-slate-700 mb-1">Role</label>
                    <select
                        id="role"
                        name="role"
                        {{ $editedUser->id === auth()->id() ? 'disabled' : '' }}
                        class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm disabled:bg-slate-100"
                    >
                        <option value="user" {{ old('role', $editedUser->role) === 'user' ? 'selected' : '' }}>User</option>
                        <option value="sekretariat" {{ old('role', $editedUser->role) === 'sekretariat' ? 'selected' : '' }}>Sekretariat</option>
                        <option value="admin" {{ old('role', $editedUser->role) === 'admin' ? 'selected' : '' }}>Admin</option>
                    </select>
                    @if ($editedUser->id === auth()->id())
                        <input type="hidden" name="role" value="{{ $editedUser->role }}">
                        <p class="text-[11px] text-slate-500 mt-1">Role akun sendiri tidak dapat diubah.</p>
                    @endif
                </div>

                <div>
                    <label for="status" class="block text-sm font-medium text-slate-700 mb-1">Status Akun</label>
                    <select
                        id="status"
                        name="status"
                        {{ $editedUser->id === auth()->id() ? 'disabled' : '' }}
                        class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm disabled:bg-slate-100"
                    >
                        <option value="active" {{ old('status', $editedUser->status) === 'active' ? 'selected' : '' }}>Aktif</option>
                        <option value="pending" {{ old('status', $editedUser->status) === 'pending' ? 'selected' : '' }}>Menunggu Verifikasi</option>
                        <option value="rejected" {{ old('status', $editedUser->status) === 'rejected' ? 'selected' : '' }}>Ditolak</option>
                    </select>
                    @if ($editedUser->id === auth()->id())
                        <input type="hidden" name="status" value="{{ $editedUser->status }}">
                    @endif
                </div>
            </div>

            <div class="pt-2 flex items-center justify-end gap-3">
                <a href="{{ route('users.index') }}"
                   class="rounded-xl border border-slate-300 px-4 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-50">
                    Batal
                </a>
                <button type="submit"
                        class="rounded-xl bg-sky-900 px-5 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-sky-800 transition cursor-pointer">
                    Simpan Perubahan
                </button>
            </div>
        </form>
    </div>
@endsection
