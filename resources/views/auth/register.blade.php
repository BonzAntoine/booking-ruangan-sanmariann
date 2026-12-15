@extends('layouts.auth')

@section('title', 'Daftar Akun')
@section('card_width', 'sm:max-w-lg')

@section('content')
    <div class="mb-6">
        <h2 class="text-lg font-semibold text-slate-900">Pendaftaran Akun Baru</h2>
        <p class="text-sm text-slate-500 mt-1">
            Setelah mendaftar, akun Anda akan diverifikasi terlebih dahulu oleh <strong>Admin</strong> atau <strong>Sekretariat Paroki</strong>.
        </p>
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

    <form method="POST" action="{{ route('register.store') }}" class="space-y-4">
        @csrf

        <div>
            <label for="name" class="block text-sm font-medium text-slate-700 mb-1">
                Nama Lengkap <span class="text-rose-500">*</span>
            </label>
            <input
                id="name"
                name="name"
                type="text"
                value="{{ old('name') }}"
                required
                autofocus
                placeholder="Nama lengkap sesuai KTP / panggilan paroki"
                class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm text-slate-900 placeholder-slate-400 focus:border-sky-700 focus:outline-none focus:ring-2 focus:ring-sky-700/20"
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
                    value="{{ old('username') }}"
                    required
                    autocomplete="username"
                    placeholder="contoh: yosef_omk"
                    class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm text-slate-900 placeholder-slate-400 focus:border-sky-700 focus:outline-none focus:ring-2 focus:ring-sky-700/20"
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
                    value="{{ old('no_wa') }}"
                    required
                    inputmode="numeric"
                    pattern="08[0-9]{8,13}"
                    placeholder="08xxxxxxxxxx"
                    class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm text-slate-900 placeholder-slate-400 focus:border-sky-700 focus:outline-none focus:ring-2 focus:ring-sky-700/20"
                >
                <p class="mt-1 text-xs text-slate-500">Wajib diawali <code class="font-semibold">08</code> (10–15 digit angka).</p>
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
                value="{{ old('email') }}"
                required
                autocomplete="email"
                placeholder="nama@email.com"
                class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm text-slate-900 placeholder-slate-400 focus:border-sky-700 focus:outline-none focus:ring-2 focus:ring-sky-700/20"
            >
            <p class="mt-1 text-xs text-slate-500">Email resmi <code class="font-semibold">@sanmariann.org</code> akan langsung menerima tautan verifikasi aktif otomatis tanpa menunggu verifikasi manual Sekretariat.</p>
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
                    class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-sky-700 focus:outline-none focus:ring-2 focus:ring-sky-700/20"
                >
                    <option value="" disabled {{ old('kategori') ? '' : 'selected' }}>-- Pilih Kategori --</option>
                    @foreach ($kategoriList as $kat)
                        <option value="{{ $kat }}" {{ old('kategori') === $kat ? 'selected' : '' }}>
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
                    value="{{ old('nama_unit') }}"
                    required
                    placeholder="misal: St. Petrus / OMK / Liturgi"
                    class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm text-slate-900 placeholder-slate-400 focus:border-sky-700 focus:outline-none focus:ring-2 focus:ring-sky-700/20"
                >
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label for="password" class="block text-sm font-medium text-slate-700 mb-1">
                    Password <span class="text-rose-500">*</span>
                </label>
                <div class="relative">
                    <input
                        id="password"
                        name="password"
                        type="password"
                        required
                        minlength="8"
                        autocomplete="new-password"
                        placeholder="Minimal 8 karakter"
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

            <div>
                <label for="password_confirmation" class="block text-sm font-medium text-slate-700 mb-1">
                    Konfirmasi Password <span class="text-rose-500">*</span>
                </label>
                <div class="relative">
                    <input
                        id="password_confirmation"
                        name="password_confirmation"
                        type="password"
                        required
                        minlength="8"
                        autocomplete="new-password"
                        placeholder="Ulangi password"
                        class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 pr-16 text-sm text-slate-900 placeholder-slate-400 focus:border-sky-700 focus:outline-none focus:ring-2 focus:ring-sky-700/20"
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
        </div>

        <button
            type="submit"
            class="w-full rounded-xl bg-sky-900 px-4 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-sky-800 focus:outline-none focus:ring-2 focus:ring-sky-700 focus:ring-offset-2 transition cursor-pointer"
        >
            Daftar Sekarang
        </button>
    </form>

    <div class="mt-6 pt-5 border-t border-slate-100 text-center text-sm text-slate-600">
        Sudah punya akun aktif?
        <a href="{{ route('login') }}" class="font-semibold text-sky-900 hover:text-sky-700">
            Masuk di sini
        </a>
    </div>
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
