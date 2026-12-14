@extends('layouts.app')

@section('title', 'Edit Pengajuan Pemesanan')

@section('content')
    <div class="max-w-3xl mx-auto">
        <div class="mb-5">
            <a href="{{ route('bookings.my') }}" class="text-xs font-semibold text-sky-900 hover:text-sky-700">
                &larr; Kembali ke Pemesanan Saya
            </a>
            <h1 class="text-xl font-bold text-slate-900 mt-1">Edit Pengajuan ({{ $booking->booking_code }})</h1>
        </div>

        <form method="POST" action="{{ route('bookings.update', $booking) }}" class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm space-y-5">
            @csrf
            @method('PUT')

            <div>
                <label class="block text-sm font-semibold text-slate-800 mb-2">
                    Pilih Ruangan <span class="text-rose-500">*</span>
                </label>
                @php $selectedRooms = array_map('intval', old('room_ids', $booking->rooms->pluck('id')->all())); @endphp
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                    @foreach ($rooms as $room)
                        <label class="flex items-start gap-2.5 rounded-xl border border-slate-200 p-3 hover:bg-slate-50 cursor-pointer">
                            <input
                                type="checkbox"
                                name="room_ids[]"
                                value="{{ $room->id }}"
                                {{ in_array($room->id, $selectedRooms, true) ? 'checked' : '' }}
                                class="mt-0.5 h-4 w-4 rounded border-slate-300 text-sky-900"
                            >
                            <div class="text-xs">
                                <div class="font-bold text-slate-900">{{ $room->name }}</div>
                                @if ($room->location)
                                    <div class="text-slate-500 mt-0.5">{{ $room->location }}</div>
                                @endif
                            </div>
                        </label>
                    @endforeach
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label for="booking_date" class="block text-sm font-medium text-slate-700 mb-1">Tanggal *</label>
                    @php
                        $isMaxMode = $bookingWindowMode === 'max_14';
                        $minBookingDate = $isMaxMode ? now()->toDateString() : now()->addDays(14)->toDateString();
                        $maxBookingDate = $isMaxMode ? now()->addDays(14)->toDateString() : null;
                    @endphp
                    <input id="booking_date" name="booking_date" type="date"
                           min="{{ $minBookingDate }}"
                           @if ($maxBookingDate) max="{{ $maxBookingDate }}" @endif
                           value="{{ old('booking_date', $booking->booking_date->toDateString()) }}" required
                           class="datepicker-id w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
                </div>
                <div>
                    <label for="start_time" class="block text-sm font-medium text-slate-700 mb-1">Jam Mulai *</label>
                    <x-time-select id="start_time" name="start_time" :value="old('start_time', substr($booking->start_time, 0, 5))" />
                </div>
                <div>
                    <label for="end_time" class="block text-sm font-medium text-slate-700 mb-1">Jam Selesai *</label>
                    <x-time-select id="end_time" name="end_time" :value="old('end_time', substr($booking->end_time, 0, 5))" />
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div class="sm:col-span-2">
                    <label for="event_name" class="block text-sm font-medium text-slate-700 mb-1">Nama Acara *</label>
                    <input id="event_name" name="event_name" type="text" value="{{ old('event_name', $booking->event_name) }}" required
                           class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
                </div>
                <div>
                    <label for="estimated_participants" class="block text-sm font-medium text-slate-700 mb-1">Estimasi Peserta</label>
                    <input id="estimated_participants" name="estimated_participants" type="number" min="1"
                           value="{{ old('estimated_participants', $booking->estimated_participants) }}"
                           class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
                </div>
            </div>

            <div>
                <label for="nama_unit" class="block text-sm font-medium text-slate-700 mb-1">Seksi / Sub-seksi *</label>
                <input id="nama_unit" name="nama_unit" type="text" value="{{ old('nama_unit', $booking->nama_unit) }}" required
                       class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="contact_name" class="block text-sm font-medium text-slate-700 mb-1">Penanggung Jawab *</label>
                    <input id="contact_name" name="contact_name" type="text" value="{{ old('contact_name', $booking->contact_name) }}" required
                           class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
                </div>
                <div>
                    <label for="contact_wa" class="block text-sm font-medium text-slate-700 mb-1">No. WhatsApp PJ *</label>
                    <input id="contact_wa" name="contact_wa" type="tel" value="{{ old('contact_wa', $booking->contact_wa) }}" required pattern="08[0-9]{8,13}"
                           class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
                </div>
            </div>

            <div>
                <label class="block text-sm font-medium text-slate-700 mb-2">Kebutuhan Perlengkapan</label>
                @php $selectedEquipment = old('equipment', $booking->equipment ?? []); @endphp
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                    @foreach ($equipmentList as $eq)
                        <label class="flex items-center gap-2 rounded-xl border border-slate-200 px-3 py-2 text-xs cursor-pointer">
                            <input type="checkbox" name="equipment[]" value="{{ $eq }}" {{ in_array($eq, $selectedEquipment, true) ? 'checked' : '' }} class="h-4 w-4 rounded border-slate-300 text-sky-900">
                            <span>{{ $eq }}</span>
                        </label>
                    @endforeach
                </div>
            </div>

            <div>
                <label for="notes" class="block text-sm font-medium text-slate-700 mb-1">Catatan</label>
                <textarea id="notes" name="notes" rows="3" class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">{{ old('notes', $booking->notes) }}</textarea>
            </div>

            <div class="pt-2 flex items-center justify-end gap-3">
                <a href="{{ route('bookings.my') }}" class="rounded-xl border border-slate-300 px-4 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-50">Batal</a>
                <button type="submit" class="rounded-xl bg-sky-900 px-5 py-2.5 text-sm font-semibold text-white hover:bg-sky-800 cursor-pointer">Simpan Perubahan</button>
            </div>
        </form>
    </div>
@endsection
