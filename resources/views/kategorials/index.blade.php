@extends('layouts.app')

@section('title', 'Master Kategorial')

@section('content')
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
        <div>
            <h1 class="text-xl font-bold text-slate-900">Master Kategorial Paroki</h1>
            <p class="text-sm text-slate-600 mt-0.5">
                Kelola daftar kategorial (PDKK, KEP, Legio Maria, dan sebagainya) untuk pengguna dan pemesanan.
            </p>
        </div>

        <a href="{{ route('kategorials.create') }}"
           class="inline-flex items-center justify-center rounded-xl bg-sky-900 px-4 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-sky-800 transition">
            + Tambah Kategorial
        </a>
    </div>

    <form method="GET" action="{{ route('kategorials.index') }}" class="bg-white rounded-2xl border border-slate-200 p-4 mb-5 shadow-sm flex flex-col sm:flex-row gap-3">
        <input
            type="text"
            name="q"
            value="{{ $search }}"
            placeholder="Cari nama atau kode kategorial..."
            class="flex-1 rounded-xl border border-slate-300 px-3.5 py-2 text-sm focus:border-sky-700 focus:outline-none focus:ring-2 focus:ring-sky-700/20"
        >

        <select name="status" class="rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm focus:border-sky-700 focus:outline-none focus:ring-2 focus:ring-sky-700/20">
            <option value="">Semua Status</option>
            <option value="active" {{ $currentStatus === 'active' ? 'selected' : '' }}>Aktif</option>
            <option value="inactive" {{ $currentStatus === 'inactive' ? 'selected' : '' }}>Nonaktif</option>
        </select>

        <button type="submit" class="rounded-xl bg-sky-900 px-4 py-2 text-sm font-semibold text-white hover:bg-sky-800 transition cursor-pointer">
            Filter
        </button>
    </form>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        @forelse ($kategorials as $kategorial)
            <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm flex flex-col justify-between gap-4">
                <div>
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <span class="inline-block rounded-md bg-slate-100 px-2 py-0.5 text-[11px] font-bold text-slate-700 tracking-wide uppercase">
                                {{ $kategorial->code }}
                            </span>
                            <h2 class="text-base font-bold text-slate-900 mt-1">{{ $kategorial->name }}</h2>
                            @if ($kategorial->description)
                                <p class="text-xs text-slate-500 mt-0.5">{{ $kategorial->description }}</p>
                            @endif
                        </div>

                        @if ($kategorial->status === 'active')
                            <span class="rounded-full bg-emerald-50 border border-emerald-200 px-2.5 py-0.5 text-xs font-semibold text-emerald-700">
                                Aktif
                            </span>
                        @else
                            <span class="rounded-full bg-slate-100 border border-slate-200 px-2.5 py-0.5 text-xs font-semibold text-slate-600">
                                Nonaktif
                            </span>
                        @endif
                    </div>
                </div>

                <div class="pt-3 border-t border-slate-100 flex items-center justify-end gap-2">
                    <a href="{{ route('kategorials.edit', $kategorial) }}"
                       class="rounded-lg border border-slate-300 hover:bg-slate-50 px-3 py-1.5 text-xs font-semibold text-slate-700">
                        Edit
                    </a>
                    <form method="POST" action="{{ route('kategorials.destroy', $kategorial) }}" onsubmit="return confirm('Hapus kategorial {{ $kategorial->name }}?')">
                        @csrf
                        @method('DELETE')
                        <button type="submit"
                                class="rounded-lg bg-rose-50 border border-rose-200 hover:bg-rose-100 px-3 py-1.5 text-xs font-semibold text-rose-700 cursor-pointer">
                            Hapus
                        </button>
                    </form>
                </div>
            </div>
        @empty
            <div class="md:col-span-2 bg-white rounded-2xl border border-slate-200 p-8 text-center text-sm text-slate-500">
                Belum ada kategorial yang sesuai dengan filter.
            </div>
        @endforelse
    </div>
@endsection