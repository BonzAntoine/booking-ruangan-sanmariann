@extends('layouts.app')

@section('title', 'Pemesanan Kustom (Sekretariat / Admin)')

@section('content')
    <div class="max-w-3xl mx-auto">
        <div class="mb-5">
            <a href="{{ route('calendar.index', ['date' => $defaultDate]) }}" class="text-xs font-semibold text-sky-900 hover:text-sky-700">
                &larr; Kembali ke Kalender Ruangan
            </a>
            <h1 class="text-xl font-bold text-slate-900 mt-1">Pemesanan Kustom (Sekretariat &amp; Admin)</h1>
            <p class="text-sm text-slate-600 mt-0.5">
                Mendukung pemesanan atas nama pihak lain, jadwal berulang, multi-hari, serta blokir ruangan. Status otomatis <strong>Disetujui</strong>.
                <span class="block text-xs text-amber-800 mt-1">Catatan: Pemesanan berulang/jangka panjang diinput setelah ada surat persetujuan Kepala Paroki.</span>
            </p>
        </div>

        <form method="POST" action="{{ route('bookings.custom.store') }}" class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm space-y-5">
            @csrf

            <div>
                <label for="custom_mode" class="block text-sm font-semibold text-slate-800 mb-1">
                    Mode Pemesanan Kustom <span class="text-rose-500">*</span>
                </label>
                <select id="custom_mode" name="custom_mode" required
                        class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm font-medium">
                    <option value="single" {{ old('custom_mode') === 'single' ? 'selected' : '' }}>1 Hari / Atas Nama Pihak Lain (Auto-Approved)</option>
                    <option value="multi_day" {{ old('custom_mode') === 'multi_day' ? 'selected' : '' }}>Multi-Hari Berturut-turut (Retret / Rekoleksi / Acara Paroki)</option>
                    <option value="recurring" {{ old('custom_mode') === 'recurring' ? 'selected' : '' }}>Jadwal Berulang (Harian / Mingguan / Bulanan)</option>
                    <option value="block" {{ old('custom_mode') === 'block' ? 'selected' : '' }}>Blokir Ruangan (Maintenance / Hari Besar Paroki)</option>
                </select>
            </div>

            <div>
                <label class="block text-sm font-semibold text-slate-800 mb-2">
                    Pilih Ruangan <span class="text-rose-500">*</span>
                </label>
                @php $selectedRooms = array_map('intval', old('room_ids', [])); @endphp
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                    @foreach ($rooms as $room)
                        <label class="flex items-start gap-2.5 rounded-xl border border-slate-200 p-3 hover:bg-slate-50 cursor-pointer">
                            <input type="checkbox" name="room_ids[]" value="{{ $room->id }}"
                                   {{ in_array($room->id, $selectedRooms, true) ? 'checked' : '' }}
                                   class="mt-0.5 h-4 w-4 rounded border-slate-300 text-sky-900">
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
                    <label for="booking_date" class="block text-sm font-medium text-slate-700 mb-1">Tanggal Mulai *</label>
                    <input id="booking_date" name="booking_date" type="date" value="{{ old('booking_date', $defaultDate) }}" required
                           class="datepicker-id w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
                </div>
                <div>
                    <label for="start_time" class="block text-sm font-medium text-slate-700 mb-1">Jam Mulai *</label>
                    <x-time-select id="start_time" name="start_time" :value="old('start_time', '08:00')" />
                </div>
                <div>
                    <label for="end_time" class="block text-sm font-medium text-slate-700 mb-1">Jam Selesai *</label>
                    <x-time-select id="end_time" name="end_time" :value="old('end_time', '10:00')" />
                </div>
            </div>

            {{-- Multi-day / Block End Date --}}
            <div id="multiDayFields" class="hidden rounded-xl bg-slate-50 border border-slate-200 p-4">
                <label for="end_date" class="block text-sm font-medium text-slate-700 mb-1">
                    Sampai Tanggal (opsional untuk Blokir 1 hari, wajib untuk Multi-Hari)
                </label>
                <input id="end_date" name="end_date" type="date" value="{{ old('end_date') }}"
                       class="datepicker-id w-full sm:w-64 rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm">
            </div>

            {{-- Recurring Fields --}}
            <div id="recurringFields" class="hidden rounded-xl bg-slate-50 border border-slate-200 p-4 grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="recurrence_pattern" class="block text-sm font-medium text-slate-700 mb-1">Pola Pengulangan</label>
                    <select id="recurrence_pattern" name="recurrence_pattern" class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm">
                        <option value="weekly" {{ old('recurrence_pattern') === 'weekly' ? 'selected' : '' }}>Mingguan (Setiap hari yang sama)</option>
                        <option value="daily" {{ old('recurrence_pattern') === 'daily' ? 'selected' : '' }}>Harian</option>
                        <option value="monthly" {{ old('recurrence_pattern') === 'monthly' ? 'selected' : '' }}>Bulanan (Tanggal yang sama)</option>
                    </select>
                </div>
                <div>
                    <label for="recurrence_until" class="block text-sm font-medium text-slate-700 mb-1">Berulang Sampai Tanggal</label>
                    <input id="recurrence_until" name="recurrence_until" type="date" value="{{ old('recurrence_until') }}"
                           class="datepicker-id w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div class="sm:col-span-2">
                    <label for="event_name" class="block text-sm font-medium text-slate-700 mb-1">Nama Acara / Keterangan Blokir *</label>
                    <input id="event_name" name="event_name" type="text" value="{{ old('event_name') }}" required
                           placeholder="contoh: Latihan Koor Wilayah / Maintenance AC"
                           class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
                </div>
                <div>
                    <label for="estimated_participants" class="block text-sm font-medium text-slate-700 mb-1">Estimasi Peserta</label>
                    <input id="estimated_participants" name="estimated_participants" type="number" min="1" value="{{ old('estimated_participants') }}"
                           class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="kategori" class="block text-sm font-medium text-slate-700 mb-1">Kategori *</label>
                    <select id="kategori" name="kategori" required class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm">
                        @foreach ($kategoriList as $kat)
                            <option value="{{ $kat }}" {{ old('kategori', 'Sekretariat') === $kat ? 'selected' : '' }}>{{ $kat }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="nama_unit" class="block text-sm font-medium text-slate-700 mb-1">Atas Nama / Seksi / Sub-seksi *</label>
                    <input id="nama_unit" name="nama_unit" type="text" value="{{ old('nama_unit', auth()->user()->nama_unit) }}" required
                           class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="contact_name" class="block text-sm font-medium text-slate-700 mb-1">Penanggung Jawab *</label>
                    <input id="contact_name" name="contact_name" type="text" value="{{ old('contact_name', auth()->user()->name) }}" required
                           class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
                </div>
                <div>
                    <label for="contact_wa" class="block text-sm font-medium text-slate-700 mb-1">No. WhatsApp PJ *</label>
                    <input id="contact_wa" name="contact_wa" type="tel" value="{{ old('contact_wa', auth()->user()->no_wa) }}" required pattern="08[0-9]{8,13}"
                           class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
                </div>
            </div>

            <div>
                <label class="block text-sm font-medium text-slate-700 mb-2">Kebutuhan Perlengkapan</label>
                @php $selectedEquipment = old('equipment', []); @endphp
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
                <textarea id="notes" name="notes" rows="2" class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">{{ old('notes') }}</textarea>
            </div>

            <div class="pt-2 flex items-center justify-end gap-3">
                <a href="{{ route('calendar.index', ['date' => $defaultDate]) }}" class="rounded-xl border border-slate-300 px-4 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-50">Batal</a>
                <button type="submit" class="rounded-xl bg-sky-900 px-5 py-2.5 text-sm font-semibold text-white hover:bg-sky-800 cursor-pointer">
                    Simpan &amp; Setujui Otomatis
                </button>
            </div>
        </form>
    </div>
@endsection

@push('scripts')
<script>
    const modeSelect = document.getElementById('custom_mode');
    const multiDayFields = document.getElementById('multiDayFields');
    const recurringFields = document.getElementById('recurringFields');

    function syncCustomMode() {
        const mode = modeSelect.value;
        multiDayFields.classList.toggle('hidden', mode !== 'multi_day' && mode !== 'block');
        recurringFields.classList.toggle('hidden', mode !== 'recurring');
    }

    modeSelect.addEventListener('change', syncCustomMode);
    syncCustomMode();
</script>
@endpush
