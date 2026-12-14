@extends('layouts.app')

@section('title', 'Ajukan Pemesanan Ruangan')

@section('content')
    <div class="max-w-3xl mx-auto">
        <div class="mb-5">
            <a href="{{ route('calendar.index', ['date' => $defaultDate]) }}" class="text-xs font-semibold text-sky-900 hover:text-sky-700">
                &larr; Kembali ke Kalender Ruangan
            </a>
            <h1 class="text-xl font-bold text-slate-900 mt-1">Ajukan Pemesanan Ruangan</h1>
            <p class="text-sm text-slate-600 mt-0.5">
                Pengajuan akan diverifikasi oleh Sekretariat/Admin dan tidak boleh bentrok dengan jadwal lain (baik Pending maupun Disetujui).
            </p>
            <div class="mt-3 rounded-xl bg-amber-50 border border-amber-200 px-4 py-3 text-xs text-amber-900 leading-relaxed">
                @if ($bookingWindowMode === 'max_14')
                    <strong>Ketentuan Pemesanan:</strong> Pemesanan ruangan hanya dapat dilakukan maksimal <strong>14 hari ke depan (H+14)</strong>.
                @else
                    <strong>Ketentuan Pemesanan:</strong> Pemesanan ruangan hanya dapat dilakukan <strong>minimal 14 hari sebelum acara (H-14)</strong>.
                @endif
                Tidak diperkenankan memesan berulang atau jangka panjang langsung (misal 6 bulan atau 1 tahun berturut-turut) tanpa mengirimkan surat permohonan kepada <strong>Kepala Paroki</strong> terlebih dahulu.
            </div>
        </div>

        <form method="POST" action="{{ route('bookings.store') }}" class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm space-y-5">
            @csrf

            <div>
                <label class="block text-sm font-semibold text-slate-800 mb-2">
                    Pilih Ruangan (boleh lebih dari 1) <span class="text-rose-500">*</span>
                </label>
                @php $selectedRooms = array_map('intval', old('room_ids', [])); @endphp
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                    @forelse ($rooms as $room)
                        <label class="flex items-start gap-2.5 rounded-xl border border-slate-200 p-3 hover:bg-slate-50 cursor-pointer">
                            <input
                                type="checkbox"
                                name="room_ids[]"
                                value="{{ $room->id }}"
                                {{ in_array($room->id, $selectedRooms, true) ? 'checked' : '' }}
                                class="mt-0.5 h-4 w-4 rounded border-slate-300 text-sky-900 focus:ring-sky-700"
                            >
                            <div class="text-xs">
                                <div class="font-bold text-slate-900">{{ $room->name }}</div>
                                @if ($room->location)
                                    <div class="text-slate-500 mt-0.5">{{ $room->location }}</div>
                                @endif
                            </div>
                        </label>
                    @empty
                        <p class="text-sm text-rose-600">Belum ada ruangan aktif yang tersedia.</p>
                    @endforelse
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label for="booking_date" class="block text-sm font-medium text-slate-700 mb-1">
                        Tanggal <span class="text-rose-500">*</span>
                    </label>
                    @php
                        $isMaxMode = $bookingWindowMode === 'max_14';
                        $minBookingDate = $isMaxMode ? now()->toDateString() : now()->addDays(14)->toDateString();
                        $maxBookingDate = $isMaxMode ? now()->addDays(14)->toDateString() : null;
                        $initialDate = $defaultDate >= $minBookingDate && (! $maxBookingDate || $defaultDate <= $maxBookingDate)
                            ? $defaultDate
                            : $minBookingDate;
                    @endphp
                    <input
                        id="booking_date"
                        name="booking_date"
                        type="date"
                        min="{{ $minBookingDate }}"
                        @if ($maxBookingDate) max="{{ $maxBookingDate }}" @endif
                        value="{{ old('booking_date', $initialDate) }}"
                        required
                        class="datepicker-id w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-sky-700 focus:outline-none focus:ring-2 focus:ring-sky-700/20"
                    >
                </div>

                <div>
                    <label for="start_time" class="block text-sm font-medium text-slate-700 mb-1">
                        Jam Mulai <span class="text-rose-500">*</span>
                    </label>
                    <x-time-select id="start_time" name="start_time" :value="old('start_time', '08:00')" />
                </div>

                <div>
                    <label for="end_time" class="block text-sm font-medium text-slate-700 mb-1">
                        Jam Selesai <span class="text-rose-500">*</span>
                    </label>
                    <x-time-select id="end_time" name="end_time" :value="old('end_time', '10:00')" />
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div class="sm:col-span-2">
                    <label for="event_name" class="block text-sm font-medium text-slate-700 mb-1">
                        Nama Acara / Kegiatan <span class="text-rose-500">*</span>
                    </label>
                    <input
                        id="event_name"
                        name="event_name"
                        type="text"
                        value="{{ old('event_name') }}"
                        required
                        placeholder="contoh: Rapat Koordinasi Panitia Paskah"
                        class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-sky-700 focus:outline-none focus:ring-2 focus:ring-sky-700/20"
                    >
                </div>

                <div>
                    <label for="estimated_participants" class="block text-sm font-medium text-slate-700 mb-1">
                        Estimasi Peserta
                    </label>
                    <input
                        id="estimated_participants"
                        name="estimated_participants"
                        type="number"
                        min="1"
                        value="{{ old('estimated_participants') }}"
                        placeholder="misal: 35"
                        class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-sky-700 focus:outline-none focus:ring-2 focus:ring-sky-700/20"
                    >
                </div>
            </div>

            <div>
                <label for="nama_unit" class="block text-sm font-medium text-slate-700 mb-1">
                    Seksi / Sub-seksi <span class="text-rose-500">*</span>
                </label>
                <input
                    id="nama_unit"
                    name="nama_unit"
                    type="text"
                    value="{{ old('nama_unit', auth()->user()->nama_unit) }}"
                    required
                    class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-sky-700 focus:outline-none focus:ring-2 focus:ring-sky-700/20"
                >
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="contact_name" class="block text-sm font-medium text-slate-700 mb-1">
                        Penanggung Jawab <span class="text-rose-500">*</span>
                    </label>
                    <input
                        id="contact_name"
                        name="contact_name"
                        type="text"
                        value="{{ old('contact_name', auth()->user()->name) }}"
                        required
                        class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-sky-700 focus:outline-none focus:ring-2 focus:ring-sky-700/20"
                    >
                </div>

                <div>
                    <label for="contact_wa" class="block text-sm font-medium text-slate-700 mb-1">
                        No. WhatsApp PJ <span class="text-rose-500">*</span>
                    </label>
                    <input
                        id="contact_wa"
                        name="contact_wa"
                        type="tel"
                        value="{{ old('contact_wa', auth()->user()->no_wa) }}"
                        required
                        pattern="08[0-9]{8,13}"
                        class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-sky-700 focus:outline-none focus:ring-2 focus:ring-sky-700/20"
                    >
                </div>
            </div>

            <div>
                <label class="block text-sm font-medium text-slate-700 mb-2">Kebutuhan Perlengkapan</label>
                @php $selectedEquipment = old('equipment', []); @endphp
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                    @foreach ($equipmentList as $eq)
                        <label class="flex items-center gap-2 rounded-xl border border-slate-200 px-3 py-2 text-xs hover:bg-slate-50 cursor-pointer">
                            <input
                                type="checkbox"
                                name="equipment[]"
                                value="{{ $eq }}"
                                {{ in_array($eq, $selectedEquipment, true) ? 'checked' : '' }}
                                class="h-4 w-4 rounded border-slate-300 text-sky-900"
                            >
                            <span>{{ $eq }}</span>
                        </label>
                    @endforeach
                </div>
            </div>

            <div>
                <label for="notes" class="block text-sm font-medium text-slate-700 mb-1">Catatan Tambahan</label>
                <textarea
                    id="notes"
                    name="notes"
                    rows="3"
                    placeholder="Tambahkan catatan khusus atau perlengkapan lain jika ada..."
                    class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-sky-700 focus:outline-none focus:ring-2 focus:ring-sky-700/20"
                >{{ old('notes') }}</textarea>
            </div>

            <div class="pt-2 flex items-center justify-end gap-3">
                <a href="{{ route('calendar.index', ['date' => $defaultDate]) }}"
                   class="rounded-xl border border-slate-300 px-4 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-50">
                    Batal
                </a>
                <button type="submit"
                        class="rounded-xl bg-sky-900 px-5 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-sky-800 transition cursor-pointer">
                    Kirim Pengajuan
                </button>
            </div>
        </form>
    </div>
@endsection
