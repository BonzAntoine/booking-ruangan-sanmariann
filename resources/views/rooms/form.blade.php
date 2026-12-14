@extends('layouts.app')

@section('title', $isEdit ? 'Edit Ruangan' : 'Tambah Ruangan')

@section('content')
    <div class="max-w-2xl mx-auto">
        <div class="mb-5">
            <a href="{{ route('rooms.index') }}" class="text-xs font-semibold text-sky-900 hover:text-sky-700">
                &larr; Kembali ke Master Ruangan
            </a>
            <h1 class="text-xl font-bold text-slate-900 mt-1">
                {{ $isEdit ? 'Edit Ruangan: ' . $room->name : 'Tambah Ruangan Baru' }}
            </h1>
        </div>

        <form method="POST"
              action="{{ $isEdit ? route('rooms.update', $room) : route('rooms.store') }}"
              class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm space-y-4">
            @csrf
            @if ($isEdit)
                @method('PUT')
            @endif

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label for="code" class="block text-sm font-medium text-slate-700 mb-1">
                        Kode Ruangan <span class="text-rose-500">*</span>
                    </label>
                    <input
                        id="code"
                        name="code"
                        type="text"
                        value="{{ old('code', $room->code) }}"
                        required
                        placeholder="contoh: AULA"
                        class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm uppercase focus:border-sky-700 focus:outline-none focus:ring-2 focus:ring-sky-700/20"
                    >
                </div>

                <div class="sm:col-span-2">
                    <label for="name" class="block text-sm font-medium text-slate-700 mb-1">
                        Nama Ruangan <span class="text-rose-500">*</span>
                    </label>
                    <input
                        id="name"
                        name="name"
                        type="text"
                        value="{{ old('name', $room->name) }}"
                        required
                        placeholder="contoh: Aula Paroki Santa Maria Annuntiata"
                        class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-sky-700 focus:outline-none focus:ring-2 focus:ring-sky-700/20"
                    >
                </div>
            </div>

            <div>
                <label for="location" class="block text-sm font-medium text-slate-700 mb-1">Lokasi / Gedung</label>
                <input
                    id="location"
                    name="location"
                    type="text"
                    value="{{ old('location', $room->location) }}"
                    placeholder="contoh: Gedung Pastoral Lantai 1"
                    class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-sky-700 focus:outline-none focus:ring-2 focus:ring-sky-700/20"
                >
            </div>

            <div>
                <label class="block text-sm font-medium text-slate-700 mb-2">Fasilitas Tersedia</label>
                @php
                    $selectedFacilities = old('facilities', $room->facilities ?? []);
                @endphp
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                    @foreach ($defaultFacilities as $facility)
                        <label class="flex items-center gap-2 rounded-xl border border-slate-200 px-3 py-2 text-sm hover:bg-slate-50 cursor-pointer">
                            <input
                                type="checkbox"
                                name="facilities[]"
                                value="{{ $facility }}"
                                {{ in_array($facility, $selectedFacilities, true) ? 'checked' : '' }}
                                class="h-4 w-4 rounded border-slate-300 text-sky-900 focus:ring-sky-700"
                            >
                            <span>{{ $facility }}</span>
                        </label>
                    @endforeach
                </div>
            </div>

            <div>
                <label for="status" class="block text-sm font-medium text-slate-700 mb-1">
                    Status Ruangan <span class="text-rose-500">*</span>
                </label>
                <select
                    id="status"
                    name="status"
                    required
                    class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm focus:border-sky-700 focus:outline-none focus:ring-2 focus:ring-sky-700/20"
                >
                    <option value="active" {{ old('status', $room->status) === 'active' ? 'selected' : '' }}>Aktif (Bisa dipesan)</option>
                    <option value="maintenance" {{ old('status', $room->status) === 'maintenance' ? 'selected' : '' }}>Maintenance (Sedang perbaikan)</option>
                    <option value="inactive" {{ old('status', $room->status) === 'inactive' ? 'selected' : '' }}>Nonaktif</option>
                </select>
            </div>

            <div>
                <label for="description" class="block text-sm font-medium text-slate-700 mb-1">Keterangan / Catatan</label>
                <textarea
                    id="description"
                    name="description"
                    rows="3"
                    placeholder="Deskripsi singkat ruangan atau aturan pemakaian..."
                    class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-sky-700 focus:outline-none focus:ring-2 focus:ring-sky-700/20"
                >{{ old('description', $room->description) }}</textarea>
            </div>

            <div class="pt-2 flex items-center justify-end gap-3">
                <a href="{{ route('rooms.index') }}"
                   class="rounded-xl border border-slate-300 px-4 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-50">
                    Batal
                </a>
                <button type="submit"
                        class="rounded-xl bg-sky-900 px-5 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-sky-800 transition cursor-pointer">
                    {{ $isEdit ? 'Simpan Perubahan' : 'Simpan Ruangan' }}
                </button>
            </div>
        </form>
    </div>
@endsection
