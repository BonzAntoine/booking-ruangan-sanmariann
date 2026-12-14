@extends('layouts.app')

@section('title', 'Kalender & Ketersediaan Ruangan')

@section('content')
    <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4 mb-5">
        <div>
            <h1 class="text-xl font-bold text-slate-900">Kalender &amp; Ketersediaan Ruangan</h1>
            <p class="text-sm text-slate-600 mt-0.5">
                Klik tanggal pada kalender untuk melihat timeline jam per ruangan (slot kosong, menunggu approval, atau sudah disetujui).
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('bookings.create', ['date' => $selectedDate->toDateString()]) }}"
               class="inline-flex items-center rounded-xl bg-sky-900 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-sky-800 transition">
                + Ajukan Pemesanan
            </a>
            @if (auth()->user()->canApprove())
                <a href="{{ route('bookings.custom.create', ['date' => $selectedDate->toDateString()]) }}"
                   class="inline-flex items-center rounded-xl border border-sky-900 bg-white px-4 py-2 text-sm font-semibold text-sky-900 hover:bg-sky-50 transition">
                    + Pemesanan Kustom
                </a>
            @endif
        </div>
    </div>

    {{-- Filter & Legend --}}
    <div class="bg-white rounded-2xl border border-slate-200 p-4 mb-5 shadow-sm flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('calendar.index', array_filter(['month' => $prevMonth, 'room_id' => $selectedRoomId])) }}"
               class="rounded-xl border border-slate-300 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                &larr; Sebelumnya
            </a>
            <span class="px-3 py-1.5 text-sm font-bold text-slate-900">
                {{ $monthDate->translatedFormat('F Y') }}
            </span>
            <a href="{{ route('calendar.index', array_filter(['month' => $nextMonth, 'room_id' => $selectedRoomId])) }}"
               class="rounded-xl border border-slate-300 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                Berikutnya &rarr;
            </a>
            <a href="{{ route('calendar.index', array_filter(['room_id' => $selectedRoomId])) }}"
               class="rounded-xl bg-slate-100 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-200">
                Hari Ini
            </a>
        </div>

        <form method="GET" action="{{ route('calendar.index') }}" class="flex items-center gap-2">
            <input type="hidden" name="month" value="{{ $monthDate->format('Y-m') }}">
            <input type="hidden" name="date" value="{{ $selectedDate->toDateString() }}">
            <select name="room_id" onchange="this.form.submit()"
                    class="rounded-xl border border-slate-300 bg-white px-3 py-1.5 text-xs font-medium text-slate-700">
                <option value="">Semua Ruangan</option>
                @foreach ($rooms as $room)
                    <option value="{{ $room->id }}" {{ $selectedRoomId === $room->id ? 'selected' : '' }}>
                        {{ $room->name }}
                    </option>
                @endforeach
            </select>
        </form>

        <div class="flex flex-wrap items-center gap-3 text-xs">
            <span class="inline-flex items-center gap-1.5">
                <span class="h-3 w-3 rounded bg-emerald-500"></span> Disetujui
            </span>
            <span class="inline-flex items-center gap-1.5">
                <span class="h-3 w-3 rounded bg-amber-400"></span> Menunggu Approval
            </span>
            <span class="inline-flex items-center gap-1.5">
                <span class="h-3 w-3 rounded bg-rose-500"></span> Blokir / Maintenance
            </span>
        </div>
    </div>

    {{-- Monthly Calendar Grid --}}
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden mb-6">
        <div class="grid grid-cols-7 bg-slate-50 border-b border-slate-200 text-center text-xs font-semibold text-slate-600">
            @foreach (['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'] as $dayName)
                <div class="py-2.5">{{ $dayName }}</div>
            @endforeach
        </div>

        <div class="grid grid-cols-7 divide-x divide-y divide-slate-100">
            @foreach ($calendarDays as $day)
                @php
                    $dateKey = $day->toDateString();
                    $inMonth = $day->month === $monthDate->month;
                    $isSelected = $day->isSameDay($selectedDate);
                    $isToday = $day->isToday();
                    $dayBookings = $bookingsByDate->get($dateKey, collect());
                @endphp
                <a href="{{ route('calendar.index', array_filter(['month' => $monthDate->format('Y-m'), 'date' => $dateKey, 'room_id' => $selectedRoomId])) }}#timeline"
                   class="min-h-[96px] p-2 transition flex flex-col justify-between {{ $inMonth ? 'bg-white hover:bg-sky-50/50' : 'bg-slate-50/70 text-slate-400' }} {{ $isSelected ? 'ring-2 ring-inset ring-sky-800 bg-sky-50/40' : '' }}">
                    <div class="flex items-center justify-between">
                        <span class="inline-flex h-6 w-6 items-center justify-center rounded-full text-xs font-semibold {{ $isToday ? 'bg-sky-900 text-white' : '' }}">
                            {{ $day->day }}
                        </span>
                        @if ($dayBookings->isNotEmpty())
                            <span class="text-[10px] font-semibold text-slate-500">{{ $dayBookings->count() }} jadwal</span>
                        @endif
                    </div>

                    <div class="mt-1.5 space-y-1">
                        @foreach ($dayBookings->take(2) as $item)
                            @php
                                $pillClass = match (true) {
                                    $item->booking_type === 'block' => 'bg-rose-100 text-rose-800 border-rose-200',
                                    $item->status === 'approved' => 'bg-emerald-100 text-emerald-800 border-emerald-200',
                                    default => 'bg-amber-100 text-amber-800 border-amber-200',
                                };
                            @endphp
                            <div class="truncate rounded px-1.5 py-0.5 text-[10px] font-medium border {{ $pillClass }}">
                                {{ substr($item->start_time, 0, 5) }} {{ $item->event_name }}
                            </div>
                        @endforeach
                        @if ($dayBookings->count() > 2)
                            <div class="text-[10px] font-semibold text-sky-800 pl-1">
                                +{{ $dayBookings->count() - 2 }} lainnya
                            </div>
                        @endif
                    </div>
                </a>
            @endforeach
        </div>
    </div>

    {{-- Daily Timeline per Room --}}
    <div id="timeline" class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-200 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h2 class="text-base font-bold text-slate-900">
                    Timeline Ruangan — {{ $selectedDate->translatedFormat('l, d F Y') }}
                </h2>
                <p class="text-xs text-slate-500 mt-0.5">
                    Slot putih menandakan ruangan masih kosong.
                </p>
            </div>
            <a href="{{ route('bookings.create', ['date' => $selectedDate->toDateString()]) }}"
               class="inline-flex items-center rounded-xl bg-sky-900 px-3.5 py-2 text-xs font-semibold text-white hover:bg-sky-800 transition">
                + Pesan di Tanggal Ini
            </a>
        </div>

        <div class="overflow-x-auto">
            <div class="min-w-[1140px]">
                {{-- Header Hours --}}
                <div class="grid border-b border-slate-200 bg-slate-50 text-[11px] font-semibold text-slate-500"
                     style="grid-template-columns: 220px repeat(24, minmax(38px, 1fr));">
                    <div class="px-4 py-2.5 border-r border-slate-200">Ruangan</div>
                    @foreach ($hours as $h)
                        <div class="py-2.5 text-center border-r border-slate-100">{{ sprintf('%02d:00', $h) }}</div>
                    @endforeach
                </div>

                {{-- Room Rows --}}
                @forelse ($rooms as $room)
                    @if ($selectedRoomId && $room->id !== $selectedRoomId)
                        @continue
                    @endif
                    @php
                        $roomBookings = $timelineBookings->filter(fn ($b) => $b->rooms->contains('id', $room->id));
                    @endphp
                    <div class="grid border-b border-slate-100 items-stretch"
                         style="grid-template-columns: 220px repeat(24, minmax(38px, 1fr));">
                        <div class="px-4 py-3 border-r border-slate-200 bg-white">
                            <div class="text-xs font-bold text-slate-900">{{ $room->name }}</div>
                            <div class="text-[11px] text-slate-500 mt-0.5">
                                {{ $room->location ?: 'Paroki' }}
                                @if ($room->status === 'maintenance')
                                    <span class="ml-1 rounded bg-amber-100 px-1.5 py-0.5 text-[10px] font-semibold text-amber-800">Maintenance</span>
                                @endif
                            </div>
                        </div>

                        <div class="col-span-24 relative min-h-[60px] bg-white">
                            {{-- Background Hour Lines --}}
                            <div class="absolute inset-0 grid grid-cols-24 pointer-events-none">
                                @foreach ($hours as $h)
                                    <div class="border-r border-slate-100 h-full"></div>
                                @endforeach
                            </div>

                            {{-- Booked Blocks --}}
                            @foreach ($roomBookings as $booking)
                                @php
                                    [$sh, $sm] = array_map('intval', explode(':', substr($booking->start_time, 0, 5)));
                                    [$eh, $em] = array_map('intval', explode(':', substr($booking->end_time, 0, 5)));
                                    $startMinutes = max(0, $sh * 60 + $sm);
                                    $endMinutes = min(24 * 60, $eh * 60 + $em);
                                    $totalMinutes = 24 * 60;
                                    $leftPct = ($startMinutes / $totalMinutes) * 100;
                                    $widthPct = max(3, (($endMinutes - $startMinutes) / $totalMinutes) * 100);

                                    $blockClass = match (true) {
                                        $booking->booking_type === 'block' => 'bg-rose-100 border-rose-400 text-rose-900',
                                        $booking->status === 'approved' => 'bg-emerald-100 border-emerald-500 text-emerald-950',
                                        default => 'bg-amber-100 border-amber-400 text-amber-950',
                                    };
                                @endphp
                                <div
                                    style="left: {{ $leftPct }}%; width: {{ $widthPct }}%;"
                                    title="{{ $booking->event_name }} ({{ $booking->kategori }} - {{ $booking->nama_unit }}) • {{ $booking->timeRangeLabel() }} • {{ strtoupper($booking->status) }}"
                                    class="absolute top-1.5 bottom-1.5 rounded-lg border-l-4 px-2 py-1 overflow-hidden shadow-xs {{ $blockClass }}"
                                >
                                    <div class="text-[11px] font-bold truncate">{{ $booking->event_name }}</div>
                                    <div class="text-[10px] truncate opacity-85">
                                        {{ $booking->timeRangeLabel() }} &bull; {{ $booking->kategori }} ({{ $booking->nama_unit }})
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @empty
                    <div class="p-6 text-center text-sm text-slate-500">Belum ada ruangan aktif.</div>
                @endforelse
            </div>
        </div>

        {{-- Detailed List for Selected Date --}}
        <div class="p-5 bg-slate-50/60 border-t border-slate-200">
            <h3 class="text-xs font-bold uppercase tracking-wide text-slate-600 mb-3">
                Daftar Kegiatan pada {{ $selectedDate->translatedFormat('d F Y') }}
            </h3>
            @if ($timelineBookings->isEmpty())
                <p class="text-sm text-slate-500">Semua ruangan kosong pada tanggal ini.</p>
            @else
                <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                    @foreach ($timelineBookings as $booking)
                        <div class="rounded-xl bg-white border border-slate-200 p-3.5 text-sm">
                            <div class="flex items-start justify-between gap-2">
                                <div>
                                    <div class="font-bold text-slate-900">{{ $booking->event_name }}</div>
                                    <div class="text-xs text-slate-600 mt-0.5">
                                        {{ $booking->kategori }} &mdash; {{ $booking->nama_unit }}
                                    </div>
                                </div>
                                @if ($booking->booking_type === 'block')
                                    <span class="rounded-full bg-rose-50 border border-rose-200 px-2 py-0.5 text-[11px] font-semibold text-rose-700">Blokir</span>
                                @elseif ($booking->status === 'approved')
                                    <span class="rounded-full bg-emerald-50 border border-emerald-200 px-2 py-0.5 text-[11px] font-semibold text-emerald-700">Disetujui</span>
                                @else
                                    <span class="rounded-full bg-amber-50 border border-amber-200 px-2 py-0.5 text-[11px] font-semibold text-amber-700">Pending</span>
                                @endif
                            </div>
                            <div class="mt-2 text-xs text-slate-700">
                                <strong>Jam:</strong> {{ $booking->timeRangeLabel() }} WIB &bull;
                                <strong>Ruangan:</strong> {{ $booking->rooms->pluck('name')->implode(', ') }}
                            </div>
                            @if (auth()->user()->canApprove() || $booking->user_id === auth()->id())
                                <div class="mt-1 text-xs text-slate-500">
                                    PJ: {{ $booking->contact_name }} ({{ $booking->contact_wa }})
                                </div>
                            @endif
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
@endsection
