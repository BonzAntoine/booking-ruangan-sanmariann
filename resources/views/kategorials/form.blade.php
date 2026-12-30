@extends('layouts.app')

@section('title', $isEdit ? 'Edit Kategorial' : 'Tambah Kategorial')

@section('content')
    <div class="max-w-2xl mx-auto">
        <div class="mb-5">
            <a href="{{ route('kategorials.index') }}" class="text-xs font-semibold text-sky-900 hover:text-sky-700">
                &larr; Kembali ke Master Kategorial
            </a>
            <h1 class="text-xl font-bold text-slate-900 mt-1">
                {{ $isEdit ? 'Edit Kategorial: ' . $kategorial->name : 'Tambah Kategorial Baru' }}
            </h1>
        </div>

        <form method="POST"
              action="{{ $isEdit ? route('kategorials.update', $kategorial) : route('kategorials.store') }}"
              class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm space-y-4">
            @csrf
            @if ($isEdit)
                @method('PUT')
            @endif

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label for="code" class="block text-sm font-medium text-slate-700 mb-1">
                        Kode Kategorial <span class="text-rose-500">*</span>
                    </label>
                    <input
                        id="code"
                        name="code"
                        type="text"
                        value="{{ old('code', $kategorial->code) }}"
                        required
                        placeholder="Kode kategorial"
                        class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm uppercase focus:border-sky-700 focus:outline-none focus:ring-2 focus:ring-sky-700/20"
                    >
                </div>

                <div class="sm:col-span-2">
                    <label for="name" class="block text-sm font-medium text-slate-700 mb-1">
                        Nama Kategorial <span class="text-rose-500">*</span>
                    </label>
                    <input
                        id="name"
                        name="name"
                        type="text"
                        value="{{ old('name', $kategorial->name) }}"
                        required
                        class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-sky-700 focus:outline-none focus:ring-2 focus:ring-sky-700/20"
                    >
                </div>
            </div>

            <div>
                <label for="description" class="block text-sm font-medium text-slate-700 mb-1">Keterangan / Catatan</label>
                <textarea
                    id="description"
                    name="description"
                    rows="3"
                    placeholder="Deskripsi singkat kategorial..."
                    class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-sky-700 focus:outline-none focus:ring-2 focus:ring-sky-700/20"
                >{{ old('description', $kategorial->description) }}</textarea>
            </div>

            <div>
                <label for="status" class="block text-sm font-medium text-slate-700 mb-1">
                    Status Kategorial <span class="text-rose-500">*</span>
                </label>
                <select
                    id="status"
                    name="status"
                    required
                    class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm focus:border-sky-700 focus:outline-none focus:ring-2 focus:ring-sky-700/20"
                >
                    <option value="active" {{ old('status', $kategorial->status) === 'active' ? 'selected' : '' }}>Aktif (Bisa dipilih)</option>
                    <option value="inactive" {{ old('status', $kategorial->status) === 'inactive' ? 'selected' : '' }}>Nonaktif</option>
                </select>
            </div>

            <div class="pt-2 flex items-center justify-end gap-3">
                <a href="{{ route('kategorials.index') }}"
                   class="rounded-xl border border-slate-300 px-4 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-50">
                    Batal
                </a>
                <button type="submit"
                        class="rounded-xl bg-sky-900 px-5 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-sky-800 transition cursor-pointer">
                    {{ $isEdit ? 'Simpan Perubahan' : 'Simpan Kategorial' }}
                </button>
            </div>
        </form>
    </div>
@endsection