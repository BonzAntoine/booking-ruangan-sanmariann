@extends('layouts.app')

@section('title', 'Pemesanan Saya')

@section('content')
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
        <div>
            <h1 class="text-xl font-bold text-slate-900">Pemesanan Ruangan Saya</h1>
            <p class="text-sm text-slate-600 mt-0.5">
                Pantau status pengajuan, edit pengajuan Pending, atau batalkan jadwal (maksimal H-1 untuk yang sudah Disetujui).
            </p>
        </div>

        <a href="{{ route('bookings.create') }}"
           class="inline-flex items-center rounded-xl bg-sky-900 px-4 py-2.5 text-sm font-semibold text-white hover:bg-sky-800 transition">
            + Ajukan Pemesanan Baru
        </a>
    </div>

    {{-- Filter Status & Pencarian --}}
    <form method="GET" action="{{ route('bookings.my') }}"
          class="bg-white rounded-2xl border border-slate-200 p-4 mb-5 shadow-sm flex flex-col sm:flex-row gap-3">
        <input type="text" name="q" value="{{ $search }}" placeholder="Cari kode booking, nama acara, atau seksi..."
               class="flex-1 rounded-xl border border-slate-300 px-3.5 py-2 text-sm">

        <select name="status" class="rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm">
            <option value="">Semua Status</option>
            <option value="pending" {{ $currentStatus === 'pending' ? 'selected' : '' }}>Menunggu Approval</option>
            <option value="approved" {{ $currentStatus === 'approved' ? 'selected' : '' }}>Disetujui</option>
            <option value="rejected" {{ $currentStatus === 'rejected' ? 'selected' : '' }}>Ditolak</option>
            <option value="cancelled" {{ $currentStatus === 'cancelled' ? 'selected' : '' }}>Dibatalkan</option>
        </select>

        <button type="submit" class="rounded-xl bg-sky-900 px-4 py-2 text-sm font-semibold text-white hover:bg-sky-800 cursor-pointer">Filter</button>
    </form>

    <div class="space-y-4">
        @forelse ($bookings as $booking)
            <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
                <div class="flex flex-col md:flex-row md:items-start md:justify-between gap-4">
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="rounded-md bg-slate-100 px-2 py-0.5 text-xs font-bold text-slate-700">
                                {{ $booking->booking_code }}
                            </span>
                            @if ($booking->status === 'approved')
                                <span class="rounded-full bg-emerald-50 border border-emerald-200 px-2.5 py-0.5 text-xs font-semibold text-emerald-700">Disetujui</span>
                            @elseif ($booking->status === 'pending')
                                <span class="rounded-full bg-amber-50 border border-amber-200 px-2.5 py-0.5 text-xs font-semibold text-amber-700">Menunggu Approval</span>
                            @elseif ($booking->status === 'rejected')
                                <span class="rounded-full bg-rose-50 border border-rose-200 px-2.5 py-0.5 text-xs font-semibold text-rose-700">Ditolak</span>
                            @else
                                <span class="rounded-full bg-slate-100 border border-slate-200 px-2.5 py-0.5 text-xs font-semibold text-slate-600">Dibatalkan</span>
                            @endif

                            @if ($booking->booking_type !== 'regular')
                                <span class="rounded-full bg-sky-50 border border-sky-200 px-2.5 py-0.5 text-xs font-semibold text-sky-900">
                                    {{ $booking->booking_type === 'block' ? 'Blokir Ruangan' : 'Pemesanan Kustom' }}
                                </span>
                            @endif
                        </div>

                        <h2 class="text-base font-bold text-slate-900 mt-2">{{ $booking->event_name }}</h2>
                        <div class="text-xs text-slate-600 mt-1">
                            <strong>Tanggal &amp; Jam:</strong> {{ $booking->booking_date->translatedFormat('l, d F Y') }} ({{ $booking->timeRangeLabel() }} WIB)
                        </div>
                        <div class="text-xs text-slate-600 mt-0.5">
                            <strong>Ruangan:</strong> {{ $booking->rooms->pluck('name')->implode(', ') }}
                        </div>
                        <div class="text-xs text-slate-600 mt-0.5">
                            <strong>Seksi / Sub-seksi:</strong> {{ $booking->kategori }} &mdash; {{ $booking->nama_unit }}
                            @if ($booking->estimated_participants)
                                &bull; <strong>Peserta:</strong> {{ $booking->estimated_participants }} org
                            @endif
                        </div>

                        @if (!empty($booking->equipment))
                            <div class="mt-2 flex flex-wrap gap-1">
                                @foreach ($booking->equipment as $eq)
                                    <span class="rounded bg-slate-100 px-2 py-0.5 text-[11px] text-slate-700">{{ $eq }}</span>
                                @endforeach
                            </div>
                        @endif

                        @if ($booking->status === 'rejected' && $booking->rejection_reason)
                            <div class="mt-2 text-xs text-rose-700 bg-rose-50 border border-rose-200 rounded-lg px-3 py-2">
                                <strong>Alasan Penolakan:</strong> {{ $booking->rejection_reason }}
                            </div>
                        @endif
                    </div>

                    <div class="flex flex-wrap items-center gap-2 shrink-0">
                        @if ($booking->status === 'approved')
                            <a href="{{ $booking->googleCalendarAddUrl() }}" target="_blank" rel="noopener"
                               class="rounded-lg bg-sky-50 border border-sky-200 hover:bg-sky-100 px-3 py-1.5 text-xs font-semibold text-sky-900">
                                + Google Calendar &nearr;
                            </a>
                        @endif

                        @if ($booking->status === 'pending')
                            <a href="{{ route('bookings.edit', $booking) }}"
                               class="rounded-lg border border-slate-300 hover:bg-slate-50 px-3 py-1.5 text-xs font-semibold text-slate-700">
                                Edit
                            </a>
                        @endif

                        @if ($booking->canBeCancelledBy(auth()->user()))
                            <form method="POST" action="{{ route('bookings.cancel', $booking) }}"
                                  onsubmit="return confirm('Batalkan pemesanan {{ $booking->booking_code }}?')">
                                @csrf
                                <button type="submit"
                                        class="rounded-lg bg-rose-50 border border-rose-200 hover:bg-rose-100 px-3 py-1.5 text-xs font-semibold text-rose-700 cursor-pointer">
                                    Batalkan
                                </button>
                            </form>
                        @endif
                    </div>
                </div>
            </div>
        @empty
            <div class="bg-white rounded-2xl border border-slate-200 p-8 text-center text-sm text-slate-500">
                Anda belum memiliki riwayat pemesanan ruangan.
            </div>
        @endforelse
    </div>

    @if ($bookings->hasPages())
        <div class="mt-5">{{ $bookings->links() }}</div>
    @endif
@endsection
