@extends('layouts.app')

@section('title', 'Verifikasi Akun & Manajemen User')

@section('content')
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
        <div>
            <h1 class="text-xl font-bold text-slate-900">Verifikasi Akun &amp; Manajemen User</h1>
            <p class="text-sm text-slate-600 mt-0.5">
                Setujui atau tolak pendaftaran akun baru serta bantu reset password pengguna.
            </p>
        </div>
    </div>

    {{-- Status Tabs --}}
    <div class="flex flex-wrap items-center gap-2 mb-4">
        @php
            $tabs = [
                '' => ['label' => 'Semua', 'count' => $counts['all']],
                'pending' => ['label' => 'Menunggu Verifikasi', 'count' => $counts['pending']],
                'active' => ['label' => 'Aktif', 'count' => $counts['active']],
                'rejected' => ['label' => 'Ditolak', 'count' => $counts['rejected']],
            ];
        @endphp

        @foreach ($tabs as $key => $tab)
            <a href="{{ route('users.index', array_filter(['status' => $key, 'kategori' => $currentKategori, 'q' => $search])) }}"
               class="px-3.5 py-2 rounded-xl text-xs font-semibold border transition inline-flex items-center gap-2 {{ $currentStatus === $key ? 'bg-sky-900 text-white border-sky-900' : 'bg-white text-slate-700 border-slate-200 hover:bg-slate-50' }}">
                <span>{{ $tab['label'] }}</span>
                <span class="rounded-full px-2 py-0.5 text-[11px] {{ $currentStatus === $key ? 'bg-sky-800 text-white' : 'bg-slate-100 text-slate-600' }}">
                    {{ $tab['count'] }}
                </span>
            </a>
        @endforeach
    </div>

    {{-- Search & Filter --}}
    <form method="GET" action="{{ route('users.index') }}" class="bg-white rounded-2xl border border-slate-200 p-4 mb-5 shadow-sm flex flex-col sm:flex-row gap-3">
        @if ($currentStatus !== '')
            <input type="hidden" name="status" value="{{ $currentStatus }}">
        @endif

        <input
            type="text"
            name="q"
            value="{{ $search }}"
            placeholder="Cari nama, username, email, unit, atau No. WA..."
            class="flex-1 rounded-xl border border-slate-300 px-3.5 py-2 text-sm focus:border-sky-700 focus:outline-none focus:ring-2 focus:ring-sky-700/20"
        >

        <select
            name="kategori"
            class="rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm focus:border-sky-700 focus:outline-none focus:ring-2 focus:ring-sky-700/20"
        >
            <option value="">Semua Kategori</option>
            @foreach ($kategoriList as $kat)
                <option value="{{ $kat }}" {{ $currentKategori === $kat ? 'selected' : '' }}>{{ $kat }}</option>
            @endforeach
        </select>

        <button type="submit" class="rounded-xl bg-sky-900 px-4 py-2 text-sm font-semibold text-white hover:bg-sky-800 transition cursor-pointer">
            Filter
        </button>

        @if ($search !== '' || $currentKategori !== '')
            <a href="{{ route('users.index', array_filter(['status' => $currentStatus])) }}"
               class="rounded-xl border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50 text-center">
                Reset
            </a>
        @endif
    </form>

    {{-- Users Table --}}
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-4 py-3.5">Pengguna</th>
                        <th class="px-4 py-3.5">Kategori &amp; Seksi / Sub-seksi</th>
                        <th class="px-4 py-3.5">Kontak</th>
                        <th class="px-4 py-3.5">Role &amp; Status</th>
                        <th class="px-4 py-3.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($users as $item)
                        @php
                            $waNumber = preg_replace('/^0/', '62', $item->no_wa);
                        @endphp
                        <tr class="hover:bg-slate-50/70 align-top">
                            <td class="px-4 py-3.5">
                                <div class="font-semibold text-slate-900">{{ $item->name }}</div>
                                <div class="text-xs text-slate-500">{{ '@' . $item->username }}</div>
                                <div class="text-xs text-slate-500">{{ $item->email }}</div>
                            </td>
                            <td class="px-4 py-3.5">
                                <span class="inline-flex items-center rounded-lg bg-slate-100 px-2.5 py-0.5 text-xs font-medium text-slate-700">
                                    {{ $item->kategori }}
                                </span>
                                <div class="text-xs text-slate-700 mt-1 font-medium">{{ $item->nama_unit }}</div>
                            </td>
                            <td class="px-4 py-3.5">
                                <div class="text-xs font-medium text-slate-700">{{ $item->no_wa }}</div>
                                <a href="https://wa.me/{{ $waNumber }}" target="_blank" rel="noopener"
                                   class="inline-block mt-1 text-xs font-semibold text-emerald-700 hover:text-emerald-600">
                                    Chat WA &nearr;
                                </a>
                            </td>
                            <td class="px-4 py-3.5 space-y-1.5">
                                <div>
                                    @if ($item->status === 'active')
                                        <span class="inline-flex rounded-full bg-emerald-50 border border-emerald-200 px-2.5 py-0.5 text-xs font-semibold text-emerald-700">
                                            Aktif
                                        </span>
                                    @elseif ($item->status === 'pending')
                                        <span class="inline-flex rounded-full bg-amber-50 border border-amber-200 px-2.5 py-0.5 text-xs font-semibold text-amber-700">
                                            Menunggu Verifikasi
                                        </span>
                                    @else
                                        <span class="inline-flex rounded-full bg-rose-50 border border-rose-200 px-2.5 py-0.5 text-xs font-semibold text-rose-700">
                                            Ditolak
                                        </span>
                                    @endif
                                </div>

                                <div class="text-xs text-slate-600">
                                    Role: <strong class="uppercase text-slate-800">{{ $item->role }}</strong>
                                </div>

                                @if ($item->status === 'rejected' && $item->rejection_reason)
                                    <div class="text-xs text-rose-600 max-w-xs">
                                        Alasan: {{ $item->rejection_reason }}
                                    </div>
                                @endif
                            </td>
                            <td class="px-4 py-3.5 text-right align-top">
                                <div class="flex flex-col items-end gap-2">
                                    @if ($item->status !== 'active')
                                        <form method="POST" action="{{ route('users.approve', $item) }}" class="flex flex-wrap items-center justify-end gap-1.5">
                                            @csrf
                                            @if (auth()->user()->isAdmin())
                                                <select name="role" class="rounded-lg border border-slate-300 bg-white px-2 py-1.5 text-xs">
                                                    <option value="user" {{ $item->kategori !== 'Sekretariat' ? 'selected' : '' }}>User</option>
                                                    <option value="sekretariat" {{ $item->kategori === 'Sekretariat' ? 'selected' : '' }}>Sekretariat</option>
                                                    <option value="admin">Admin</option>
                                                </select>
                                            @endif
                                            <button type="submit"
                                                    class="rounded-lg bg-emerald-600 hover:bg-emerald-700 px-3 py-1.5 text-xs font-semibold text-white cursor-pointer">
                                                Setujui
                                            </button>
                                        </form>
                                    @endif

                                    @if (auth()->user()->isAdmin() && $item->status === 'active' && $item->id !== auth()->id())
                                        <form method="POST" action="{{ route('users.update-role', $item) }}" class="flex items-center justify-end gap-1.5">
                                            @csrf
                                            @method('PATCH')
                                            <select name="role" class="rounded-lg border border-slate-300 bg-white px-2 py-1.5 text-xs">
                                                <option value="user" {{ $item->role === 'user' ? 'selected' : '' }}>User</option>
                                                <option value="sekretariat" {{ $item->role === 'sekretariat' ? 'selected' : '' }}>Sekretariat</option>
                                                <option value="admin" {{ $item->role === 'admin' ? 'selected' : '' }}>Admin</option>
                                            </select>
                                            <button type="submit" class="rounded-lg border border-slate-300 bg-white hover:bg-slate-100 px-2.5 py-1.5 text-xs font-semibold text-slate-700 cursor-pointer">
                                                Ubah Role
                                            </button>
                                        </form>
                                    @endif

                                    <div class="flex flex-wrap items-center justify-end gap-1.5">
                                        @if (auth()->user()->isAdmin())
                                            <a href="{{ route('users.edit', $item) }}"
                                               class="rounded-lg border border-sky-200 bg-sky-50 hover:bg-sky-100 px-2.5 py-1.5 text-xs font-semibold text-sky-900">
                                                Edit Profil
                                            </a>
                                        @endif

                                        @if ($item->status === 'pending' && (auth()->user()->isAdmin() || $item->role === 'user'))
                                            <details class="text-left">
                                                <summary class="list-none cursor-pointer rounded-lg border border-rose-200 bg-rose-50 hover:bg-rose-100 px-2.5 py-1.5 text-xs font-semibold text-rose-700">
                                                    Tolak
                                                </summary>
                                                <form method="POST" action="{{ route('users.reject', $item) }}" class="mt-2 p-2.5 rounded-xl bg-slate-50 border border-slate-200 w-64 space-y-2">
                                                    @csrf
                                                    <input type="text" name="rejection_reason" placeholder="Alasan penolakan (opsional)"
                                                           class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs">
                                                    <button type="submit" class="w-full rounded-lg bg-rose-600 hover:bg-rose-700 px-3 py-1.5 text-xs font-semibold text-white cursor-pointer">
                                                        Konfirmasi Tolak
                                                    </button>
                                                </form>
                                            </details>
                                        @endif

                                        @if ($item->status === 'active' && (auth()->user()->isAdmin() || $item->role === 'user'))
                                            <details class="text-left">
                                                <summary class="list-none cursor-pointer rounded-lg border border-slate-300 bg-white hover:bg-slate-100 px-2.5 py-1.5 text-xs font-semibold text-slate-700">
                                                    Reset Password
                                                </summary>
                                                <form method="POST" action="{{ route('users.reset-password', $item) }}" class="mt-2 p-2.5 rounded-xl bg-slate-50 border border-slate-200 w-64 space-y-2">
                                                    @csrf
                                                    <input type="text" name="new_password" required minlength="8" placeholder="Password baru (min. 8 karakter)"
                                                           class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs">
                                                    <button type="submit" class="w-full rounded-lg bg-sky-900 hover:bg-sky-800 px-3 py-1.5 text-xs font-semibold text-white cursor-pointer">
                                                        Simpan Password Baru
                                                    </button>
                                                </form>
                                            </details>
                                        @endif

                                        @if (auth()->user()->isAdmin() && $item->id !== auth()->id())
                                            <form method="POST" action="{{ route('users.destroy', $item) }}"
                                                  onsubmit="return confirm('Yakin ingin menghapus akun {{ addslashes($item->name) }} ({{ $item->username }})? Data pemesanan yang dibuat oleh akun ini juga akan ikut terhapus.')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit"
                                                        class="rounded-lg border border-rose-200 bg-rose-50 hover:bg-rose-100 px-2.5 py-1.5 text-xs font-semibold text-rose-700 cursor-pointer">
                                                    Hapus
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-4 py-8 text-center text-sm text-slate-500">
                                Tidak ada data pengguna untuk filter yang dipilih.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($users->hasPages())
            <div class="px-4 py-3 border-t border-slate-100">
                {{ $users->links() }}
            </div>
        @endif
    </div>
@endsection
