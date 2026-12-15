@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
        <div>
            <h1 class="text-xl font-bold text-slate-900">Selamat datang, {{ $user->name }}!</h1>
            <p class="text-sm text-slate-600 mt-0.5">
                Seksi / Sub-seksi: <span class="font-semibold">{{ $user->kategori }} — {{ $user->nama_unit }}</span>
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('calendar.index') }}"
               class="rounded-xl border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50 transition">
                Lihat Kalender
            </a>
            <a href="{{ route('bookings.create') }}"
               class="rounded-xl bg-sky-900 px-4 py-2 text-sm font-semibold text-white hover:bg-sky-800 transition">
                + Ajukan Pemesanan
            </a>
            @if ($user->canApprove())
                <a href="{{ route('bookings.custom.create') }}"
                   class="rounded-xl border border-sky-900 bg-white px-4 py-2 text-sm font-semibold text-sky-900 hover:bg-sky-50 transition">
                    + Pemesanan Kustom
                </a>
            @endif
        </div>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
        <a href="{{ route('calendar.index') }}" class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm hover:border-sky-300 transition block">
            <div class="text-xs font-medium text-slate-500 uppercase tracking-wide">Ruangan Aktif</div>
            <div class="mt-2 text-2xl font-bold text-slate-900">{{ $stats['active_rooms'] }}</div>
            <div class="mt-1 text-xs text-slate-500">dari total {{ $stats['total_rooms'] }} ruangan &bull; Lihat jadwal &rarr;</div>
        </a>

        @if ($user->canApprove())
            <a href="{{ route('approvals.index', ['status' => 'pending']) }}"
               class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm hover:border-amber-300 transition block">
                <div class="text-xs font-medium text-amber-700 uppercase tracking-wide">Pemesanan Pending</div>
                <div class="mt-2 text-2xl font-bold text-amber-600">{{ $stats['pending_bookings'] }}</div>
                <div class="mt-1 text-xs text-slate-500">Antrean approval ruangan &rarr;</div>
            </a>

            <a href="{{ route('users.index', ['status' => 'pending']) }}"
               class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm hover:border-amber-300 transition block">
                <div class="text-xs font-medium text-amber-700 uppercase tracking-wide">Akun Pending</div>
                <div class="mt-2 text-2xl font-bold text-amber-600">{{ $stats['pending_users'] }}</div>
                <div class="mt-1 text-xs text-slate-500">Verifikasi pendaftar baru &rarr;</div>
            </a>
        @else
            <a href="{{ route('bookings.my') }}"
               class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm hover:border-amber-300 transition block">
                <div class="text-xs font-medium text-amber-700 uppercase tracking-wide">Pengajuan Pending Saya</div>
                <div class="mt-2 text-2xl font-bold text-amber-600">{{ $stats['pending_bookings'] }}</div>
                <div class="mt-1 text-xs text-slate-500">Pantau status pengajuan &rarr;</div>
            </a>
        @endif

        @if ($user->canApprove())
            <a href="{{ route('rooms.index') }}"
               class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm hover:border-sky-300 transition block">
                <div class="text-xs font-medium text-slate-500 uppercase tracking-wide">Master Ruangan</div>
                <div class="mt-2 text-sm font-semibold text-sky-900">Kelola Ruangan &rarr;</div>
                <div class="mt-1 text-xs text-slate-500">Lokasi, fasilitas &amp; status</div>
            </a>
        @endif
    </div>

    @if ($user->isAdmin())
        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm mb-6">
            <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
                <div>
                    <h2 class="text-sm font-bold text-slate-900">Pengaturan Batas Waktu Pemesanan Reguler</h2>
                    <p class="text-xs text-slate-600 mt-0.5">
                        Mode aktif saat ini:
                        @if ($bookingWindowMode === 'min_14')
                            <span class="font-bold text-sky-900">Minimal H-14</span> (hanya boleh pesan mulai 14 hari sebelum acara ke depan)
                        @else
                            <span class="font-bold text-amber-700">Maksimal H+14</span> (hanya boleh pesan dari hari ini sampai maksimal 14 hari ke depan)
                        @endif
                    </p>
                </div>

                <div class="inline-flex rounded-xl bg-slate-100 p-1 gap-1 shrink-0">
                    <form method="POST" action="{{ route('settings.booking-window') }}">
                        @csrf
                        <input type="hidden" name="mode" value="min_14">
                        <button type="submit"
                                class="rounded-lg px-3.5 py-2 text-xs font-semibold transition cursor-pointer {{ $bookingWindowMode === 'min_14' ? 'bg-sky-900 text-white shadow-xs' : 'text-slate-600 hover:text-slate-900' }}">
                            Minimal H-14
                        </button>
                    </form>
                    <form method="POST" action="{{ route('settings.booking-window') }}">
                        @csrf
                        <input type="hidden" name="mode" value="max_14">
                        <button type="submit"
                                class="rounded-lg px-3.5 py-2 text-xs font-semibold transition cursor-pointer {{ $bookingWindowMode === 'max_14' ? 'bg-amber-600 text-white shadow-xs' : 'text-slate-600 hover:text-slate-900' }}">
                            Maksimal H+14
                        </button>
                    </form>
                </div>
            </div>

            <form method="POST" action="{{ route('settings.secretariat-wa') }}"
                  class="mt-4 pt-4 border-t border-slate-100 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                @csrf
                <div>
                    <label for="secretariat_wa" class="text-xs font-bold text-slate-800">No. WhatsApp Bantuan Sekretariat</label>
                    <div class="text-[11px] text-slate-500">Ditampilkan pada tombol cepat di halaman Lupa Password.</div>
                </div>
                <div class="flex items-center gap-2">
                    <input id="secretariat_wa" name="secretariat_wa" type="tel" value="{{ old('secretariat_wa', $secretariatWa) }}"
                           required pattern="08[0-9]{8,13}" placeholder="08xxxxxxxxxx"
                           class="rounded-xl border border-slate-300 px-3 py-1.5 text-xs w-44">
                    <button type="submit"
                            class="rounded-xl bg-sky-900 hover:bg-sky-800 px-3.5 py-1.5 text-xs font-semibold text-white cursor-pointer">
                        Simpan WA
                    </button>
                </div>
            </form>

            <form method="POST" action="{{ route('settings.google-calendar') }}"
                  class="mt-4 pt-4 border-t border-slate-100 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                @csrf
                <div>
                    <div class="flex items-center gap-2">
                        <label for="google_calendar_id" class="text-xs font-bold text-slate-800">Integrasi Google Calendar Paroki (Real-Time)</label>
                        @if ($googleCalendarConfigured)
                            <span class="rounded-full bg-emerald-50 border border-emerald-200 px-2 py-0.5 text-[10px] font-semibold text-emerald-700">Aktif</span>
                        @else
                            <span class="rounded-full bg-amber-50 border border-amber-200 px-2 py-0.5 text-[10px] font-semibold text-amber-700">Belum Dikonfigurasi</span>
                        @endif
                    </div>
                    <div class="text-[11px] text-slate-500">
                        Isi Calendar ID Google Paroki (misal: <code>...@group.calendar.google.com</code>) dan pastikan file Service Account JSON ada di <code>storage/app/private/google-calendar.json</code>.
                    </div>
                </div>
                <div class="flex items-center gap-2">
                    <input id="google_calendar_id" name="google_calendar_id" type="text" value="{{ old('google_calendar_id', $googleCalendarId) }}"
                           placeholder="xxxx@group.calendar.google.com"
                           class="rounded-xl border border-slate-300 px-3 py-1.5 text-xs w-56">
                    <button type="submit"
                            class="rounded-xl bg-sky-900 hover:bg-sky-800 px-3.5 py-1.5 text-xs font-semibold text-white cursor-pointer">
                        Simpan ID
                    </button>
                </div>
            </form>
        </div>
    @endif

    @if ($user->canApprove() && $pastoralStats)
        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm mb-6">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-4">
                <div>
                    <h2 class="text-base font-bold text-slate-900">Statistik Pemakaian Ruangan (BGKP / DPP)</h2>
                    <p class="text-xs text-slate-500">Ringkasan data giat pastoral yang telah disetujui pada tahun {{ $statYear }}.</p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <form method="GET" action="{{ route('dashboard') }}" class="flex items-center gap-2">
                        <label for="stat_year" class="text-xs font-medium text-slate-600">Tahun:</label>
                        <select id="stat_year" name="stat_year" onchange="this.form.submit()"
                                class="rounded-xl border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-800">
                            @foreach ($pastoralStats['available_years'] as $y)
                                <option value="{{ $y }}" {{ $statYear === $y ? 'selected' : '' }}>{{ $y }}</option>
                            @endforeach
                        </select>
                    </form>
                    <a href="{{ route('approvals.export', ['year' => $statYear]) }}"
                       class="rounded-xl bg-emerald-700 hover:bg-emerald-800 px-3 py-1.5 text-xs font-semibold text-white transition">
                        Export Excel {{ $statYear }}
                    </a>
                </div>
            </div>

            <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 mb-5">
                <div class="rounded-xl border border-slate-200 bg-slate-50 p-3.5">
                    <div class="text-[11px] font-medium text-slate-500 uppercase">Giat Disetujui</div>
                    <div class="mt-1 text-xl font-bold text-emerald-700">{{ $pastoralStats['approved_count'] }}</div>
                </div>
                <div class="rounded-xl border border-slate-200 bg-slate-50 p-3.5">
                    <div class="text-[11px] font-medium text-slate-500 uppercase">Total Jam Terpakai</div>
                    <div class="mt-1 text-xl font-bold text-sky-900">{{ number_format($pastoralStats['total_hours'], 1, ',', '.') }} jam</div>
                </div>
                <div class="rounded-xl border border-slate-200 bg-slate-50 p-3.5">
                    <div class="text-[11px] font-medium text-slate-500 uppercase">Rasio Persetujuan</div>
                    <div class="mt-1 text-xl font-bold text-slate-900">{{ $pastoralStats['approval_rate'] }}%</div>
                </div>
                <div class="rounded-xl border border-slate-200 bg-slate-50 p-3.5">
                    <div class="text-[11px] font-medium text-slate-500 uppercase">Ditolak / Dibatalkan</div>
                    <div class="mt-1 text-xl font-bold text-rose-700">{{ $pastoralStats['rejected_cancelled'] }}</div>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-5">
                <div>
                    <h3 class="text-xs font-bold text-slate-700 uppercase tracking-wide mb-2.5">Ruangan Paling Sering Dipakai</h3>
                    @if (empty($pastoralStats['top_rooms']))
                        <p class="text-xs text-slate-500">Belum ada data pemakaian ruangan pada tahun {{ $statYear }}.</p>
                    @else
                        <div class="space-y-2.5">
                            @foreach ($pastoralStats['top_rooms'] as $roomStat)
                                <div>
                                    <div class="flex items-center justify-between text-xs mb-1">
                                        <span class="font-medium text-slate-800">{{ $roomStat['name'] }}</span>
                                        <span class="font-semibold text-sky-900">{{ $roomStat['count'] }} giat</span>
                                    </div>
                                    <div class="h-2 w-full rounded-full bg-slate-100 overflow-hidden">
                                        <div class="h-full rounded-full bg-sky-800" style="width: {{ $roomStat['percent'] }}%"></div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>

                <div>
                    <h3 class="text-xs font-bold text-slate-700 uppercase tracking-wide mb-2.5">Kategori / Seksi Paling Aktif</h3>
                    @if (empty($pastoralStats['by_kategori']))
                        <p class="text-xs text-slate-500">Belum ada data kategori pada tahun {{ $statYear }}.</p>
                    @else
                        <div class="space-y-2.5">
                            @foreach ($pastoralStats['by_kategori'] as $katStat)
                                <div>
                                    <div class="flex items-center justify-between text-xs mb-1">
                                        <span class="font-medium text-slate-800">{{ $katStat['name'] }}</span>
                                        <span class="font-semibold text-emerald-700">{{ $katStat['count'] }} giat</span>
                                    </div>
                                    <div class="h-2 w-full rounded-full bg-slate-100 overflow-hidden">
                                        <div class="h-full rounded-full bg-emerald-600" style="width: {{ $katStat['percent'] }}%"></div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>

            <div class="pt-4 border-t border-slate-100">
                <h3 class="text-xs font-bold text-slate-700 uppercase tracking-wide mb-3">Tren Kegiatan Bulanan ({{ $statYear }})</h3>
                <div class="grid grid-cols-6 sm:grid-cols-12 gap-2 items-end h-28">
                    @foreach ($pastoralStats['monthly'] as $m)
                        <div class="flex flex-col items-center justify-end h-full">
                            <span class="text-[10px] font-semibold text-slate-600 mb-1">{{ $m['count'] > 0 ? $m['count'] : '' }}</span>
                            <div class="w-full max-w-6 rounded-t-md {{ $m['count'] > 0 ? 'bg-sky-800' : 'bg-slate-100' }}"
                                 style="height: {{ $m['count'] > 0 ? $m['percent'] : 6 }}%"></div>
                            <span class="text-[10px] text-slate-500 mt-1">{{ $m['label'] }}</span>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
            <div class="flex items-center justify-between mb-3">
                <h2 class="text-base font-bold text-slate-900">Jadwal Ruangan Hari Ini</h2>
                <a href="{{ route('calendar.index', ['date' => today()->toDateString()]) }}" class="text-xs font-semibold text-sky-900 hover:text-sky-700">
                    Lihat Timeline &rarr;
                </a>
            </div>
            @if ($todayBookings->isEmpty())
                <p class="text-sm text-slate-500">Tidak ada jadwal kegiatan hari ini.</p>
            @else
                <div class="space-y-2.5">
                    @foreach ($todayBookings as $item)
                        <div class="rounded-xl border border-slate-100 bg-slate-50 p-3 text-xs">
                            <div class="flex items-center justify-between gap-2">
                                <span class="font-bold text-slate-900">{{ $item->event_name }}</span>
                                <span class="font-semibold {{ $item->status === 'approved' ? 'text-emerald-700' : 'text-amber-700' }}">
                                    {{ strtoupper($item->status) }}
                                </span>
                            </div>
                            <div class="text-slate-600 mt-0.5">
                                {{ $item->timeRangeLabel() }} WIB &bull; {{ $item->rooms->pluck('name')->implode(', ') }}
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
            <div class="flex items-center justify-between mb-3">
                <h2 class="text-base font-bold text-slate-900">Pemesanan Saya Mendatang</h2>
                <a href="{{ route('bookings.my') }}" class="text-xs font-semibold text-sky-900 hover:text-sky-700">
                    Semua Riwayat &rarr;
                </a>
            </div>
            @if ($myUpcoming->isEmpty())
                <p class="text-sm text-slate-500">Belum ada pemesanan ruangan mendatang.</p>
            @else
                <div class="space-y-2.5">
                    @foreach ($myUpcoming as $item)
                        <div class="rounded-xl border border-slate-100 bg-slate-50 p-3 text-xs">
                            <div class="flex items-center justify-between gap-2">
                                <span class="font-bold text-slate-900">{{ $item->event_name }}</span>
                                <span class="font-semibold {{ $item->status === 'approved' ? 'text-emerald-700' : ($item->status === 'pending' ? 'text-amber-700' : 'text-rose-700') }}">
                                    {{ strtoupper($item->status) }}
                                </span>
                            </div>
                            <div class="text-slate-600 mt-0.5">
                                {{ $item->booking_date->format('d/m/Y') }} ({{ $item->timeRangeLabel() }}) &bull; {{ $item->rooms->pluck('name')->implode(', ') }}
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
@endsection
