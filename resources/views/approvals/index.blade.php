@extends('layouts.app')

@section('title', 'Antrean Approval Pemesanan')

@section('content')
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
        <div>
            <h1 class="text-xl font-bold text-slate-900">Antrean Approval Pemesanan</h1>
            <p class="text-sm text-slate-600 mt-0.5">
                Setujui, sesuaikan ruangan/jam, tolak pengajuan, atau kirim info langsung ke WhatsApp pemohon.
            </p>
        </div>

        <a href="{{ route('bookings.custom.create') }}"
           class="inline-flex items-center rounded-xl bg-sky-900 px-4 py-2.5 text-sm font-semibold text-white hover:bg-sky-800 transition">
            + Pemesanan Kustom
        </a>
    </div>

    {{-- Export Rekap Excel Giat Pastoral --}}
    <form method="GET" action="{{ route('approvals.export') }}"
          class="bg-white rounded-2xl border border-slate-200 p-4 mb-5 shadow-sm space-y-3">
        <div>
            <div class="text-sm font-bold text-slate-900">Export Rekap Data Giat Pastoral (Excel)</div>
            <div class="text-xs text-slate-500">Unduh rekap kegiatan paroki per tahun dalam format Excel (.xls).</div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-2">
            <select name="year" class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs font-medium text-slate-700">
                @foreach ($availableYears as $yr)
                    <option value="{{ $yr }}" {{ (int) now()->year === (int) $yr ? 'selected' : '' }}>Tahun {{ $yr }}</option>
                @endforeach
            </select>

            <select name="export_status" class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs font-medium text-slate-700">
                <option value="approved" selected>Disetujui</option>
                <option value="all">Semua Status</option>
                <option value="pending">Pending</option>
                <option value="rejected">Ditolak</option>
                <option value="cancelled">Dibatalkan</option>
            </select>

            <select name="room_id" class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs font-medium text-slate-700">
                <option value="">Semua Ruangan</option>
                @foreach ($rooms as $r)
                    <option value="{{ $r->id }}">{{ $r->name }}</option>
                @endforeach
            </select>

            <select name="kategori" class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs font-medium text-slate-700">
                <option value="">Semua Kategori</option>
                @foreach ($kategoriList as $kat)
                    <option value="{{ $kat }}">{{ $kat }}</option>
                @endforeach
            </select>

            <select name="sort" class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs font-medium text-slate-700">
                <option value="asc" selected>Terlama &rarr; Terbaru</option>
                <option value="desc">Terbaru &rarr; Terlama</option>
            </select>

            <button type="submit"
                    class="w-full rounded-xl bg-emerald-700 hover:bg-emerald-800 px-4 py-2 text-xs font-semibold text-white transition cursor-pointer whitespace-nowrap">
                Download Excel
            </button>
        </div>
    </form>

    {{-- Tabs --}}
    <div class="flex flex-wrap items-center gap-2 mb-4">
        @php
            $tabs = [
                'pending' => ['label' => 'Menunggu Approval', 'count' => $counts['pending']],
                'approved' => ['label' => 'Disetujui', 'count' => $counts['approved']],
                'rejected' => ['label' => 'Ditolak', 'count' => $counts['rejected']],
                'cancelled' => ['label' => 'Dibatalkan', 'count' => $counts['cancelled']],
                'all' => ['label' => 'Semua', 'count' => $counts['all']],
            ];
        @endphp

        @foreach ($tabs as $key => $tab)
            <a href="{{ route('approvals.index', array_filter(['status' => $key, 'q' => $search])) }}"
               class="px-3.5 py-2 rounded-xl text-xs font-semibold border transition inline-flex items-center gap-2 {{ $currentStatus === $key ? 'bg-sky-900 text-white border-sky-900' : 'bg-white text-slate-700 border-slate-200 hover:bg-slate-50' }}">
                <span>{{ $tab['label'] }}</span>
                <span class="rounded-full px-2 py-0.5 text-[11px] {{ $currentStatus === $key ? 'bg-sky-800 text-white' : 'bg-slate-100 text-slate-600' }}">
                    {{ $tab['count'] }}
                </span>
            </a>
        @endforeach
    </div>

    {{-- Search --}}
    <form method="GET" action="{{ route('approvals.index') }}" class="bg-white rounded-2xl border border-slate-200 p-4 mb-5 shadow-sm flex flex-col sm:flex-row gap-3">
        <input type="hidden" name="status" value="{{ $currentStatus }}">
        <input type="text" name="q" value="{{ $search }}" placeholder="Cari kode booking, nama acara, unit, atau penanggung jawab..."
               class="flex-1 rounded-xl border border-slate-300 px-3.5 py-2 text-sm">
        <button type="submit" class="rounded-xl bg-sky-900 px-4 py-2 text-sm font-semibold text-white hover:bg-sky-800 cursor-pointer">Cari</button>
    </form>

    <div class="space-y-4">
        @forelse ($bookings as $booking)
            @php
                $waUrl = $booking->whatsappNotificationUrl();
            @endphp

            <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
                <div class="flex flex-col lg:flex-row lg:items-start lg:justify-between gap-4">
                    <div class="space-y-1.5">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="rounded-md bg-slate-100 px-2 py-0.5 text-xs font-bold text-slate-700">{{ $booking->booking_code }}</span>
                            @if ($booking->status === 'approved')
                                <span class="rounded-full bg-emerald-50 border border-emerald-200 px-2.5 py-0.5 text-xs font-semibold text-emerald-700">Disetujui</span>
                            @elseif ($booking->status === 'pending')
                                <span class="rounded-full bg-amber-50 border border-amber-200 px-2.5 py-0.5 text-xs font-semibold text-amber-700">Pending</span>
                            @elseif ($booking->status === 'rejected')
                                <span class="rounded-full bg-rose-50 border border-rose-200 px-2.5 py-0.5 text-xs font-semibold text-rose-700">Ditolak</span>
                            @else
                                <span class="rounded-full bg-slate-100 border border-slate-200 px-2.5 py-0.5 text-xs font-semibold text-slate-600">Dibatalkan</span>
                            @endif
                        </div>

                        <h2 class="text-base font-bold text-slate-900">{{ $booking->event_name }}</h2>
                        <div class="text-xs text-slate-700">
                            <strong>Tanggal &amp; Jam:</strong> {{ $booking->booking_date->translatedFormat('l, d F Y') }} ({{ $booking->timeRangeLabel() }} WIB)
                        </div>
                        <div class="text-xs text-slate-700">
                            <strong>Ruangan:</strong> {{ $booking->rooms->pluck('name')->implode(', ') }}
                        </div>
                        <div class="text-xs text-slate-600">
                            <strong>Seksi / Sub-seksi:</strong> {{ $booking->kategori }} &mdash; {{ $booking->nama_unit }}
                            &bull; <strong>PJ:</strong> {{ $booking->contact_name }} ({{ $booking->contact_wa }})
                            @if ($booking->estimated_participants)
                                &bull; <strong>Peserta:</strong> {{ $booking->estimated_participants }} org
                            @endif
                        </div>

                        @if (!empty($booking->equipment))
                            <div class="pt-1 flex flex-wrap gap-1">
                                @foreach ($booking->equipment as $eq)
                                    <span class="rounded bg-sky-50 border border-sky-100 px-2 py-0.5 text-[11px] text-sky-900">{{ $eq }}</span>
                                @endforeach
                            </div>
                        @endif

                        @if ($booking->notes)
                            <div class="text-xs text-slate-600 italic pt-1">Catatan: "{{ $booking->notes }}"</div>
                        @endif

                        @if ($booking->logs->isNotEmpty())
                            <details class="pt-2">
                                <summary class="text-xs font-semibold text-sky-900 cursor-pointer">Riwayat Perubahan ({{ $booking->logs->count() }})</summary>
                                <ul class="mt-1.5 space-y-1 text-[11px] text-slate-600 pl-3 border-l-2 border-slate-200">
                                    @foreach ($booking->logs as $log)
                                        <li>
                                            <strong>{{ $log->created_at->format('d/m H:i') }}</strong> &mdash; {{ $log->description }}
                                        </li>
                                    @endforeach
                                </ul>
                            </details>
                        @endif
                    </div>

                    <div class="flex flex-col items-start lg:items-end gap-2 shrink-0">
                        @if ($booking->status === 'pending')
                            <div class="flex flex-wrap items-center gap-2">
                                <form method="POST" action="{{ route('approvals.approve', $booking) }}">
                                    @csrf
                                    <button type="submit"
                                            class="rounded-xl bg-emerald-600 hover:bg-emerald-700 px-3.5 py-2 text-xs font-semibold text-white cursor-pointer">
                                        Setujui
                                    </button>
                                </form>

                                <details class="relative">
                                    <summary class="list-none cursor-pointer rounded-xl bg-rose-50 border border-rose-200 hover:bg-rose-100 px-3.5 py-2 text-xs font-semibold text-rose-700">
                                        Tolak
                                    </summary>
                                    <form method="POST" action="{{ route('approvals.reject', $booking) }}"
                                          class="mt-2 p-3 rounded-xl bg-slate-50 border border-slate-200 w-72 space-y-2">
                                        @csrf
                                        <textarea name="rejection_reason" rows="2" required placeholder="Alasan penolakan (wajib diisi)..."
                                                  class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs"></textarea>
                                        <button type="submit" class="w-full rounded-lg bg-rose-600 hover:bg-rose-700 px-3 py-1.5 text-xs font-semibold text-white cursor-pointer">
                                            Konfirmasi Tolak
                                        </button>
                                    </form>
                                </details>
                            </div>
                        @endif

                        @if (in_array($booking->status, ['pending', 'approved'], true))
                            <details class="w-full lg:w-auto text-left">
                                <summary class="list-none cursor-pointer rounded-xl border border-slate-300 hover:bg-slate-50 px-3.5 py-1.5 text-xs font-semibold text-slate-700 inline-block">
                                    Sesuaikan Ruangan / Jam &amp; Setujui
                                </summary>
                                <form method="POST" action="{{ route('approvals.adjust', $booking) }}"
                                      class="mt-2 p-3.5 rounded-xl bg-slate-50 border border-slate-200 w-full sm:w-80 space-y-2.5">
                                    @csrf
                                    <div>
                                        <label class="block text-[11px] font-semibold text-slate-700 mb-1">Ruangan</label>
                                        <div class="space-y-1 max-h-32 overflow-y-auto">
                                            @foreach ($rooms as $r)
                                                <label class="flex items-center gap-2 text-xs">
                                                    <input type="checkbox" name="room_ids[]" value="{{ $r->id }}"
                                                           {{ $booking->rooms->contains('id', $r->id) ? 'checked' : '' }}
                                                           class="h-3.5 w-3.5 rounded border-slate-300 text-sky-900">
                                                    <span>{{ $r->name }}</span>
                                                </label>
                                            @endforeach
                                        </div>
                                    </div>
                                    <div class="grid grid-cols-2 gap-2">
                                        <div class="col-span-2">
                                            <label class="block text-[11px] font-semibold text-slate-700">Tanggal</label>
                                            <input type="date" name="booking_date" value="{{ $booking->booking_date->toDateString() }}" required
                                                   class="datepicker-id w-full rounded-lg border border-slate-300 px-2 py-1 text-xs">
                                        </div>
                                        <div>
                                            <label class="block text-[11px] font-semibold text-slate-700">Mulai</label>
                                            <x-time-select name="start_time" :value="substr($booking->start_time, 0, 5)" class="rounded-lg px-2 py-1 text-xs" />
                                        </div>
                                        <div>
                                            <label class="block text-[11px] font-semibold text-slate-700">Selesai</label>
                                            <x-time-select name="end_time" :value="substr($booking->end_time, 0, 5)" class="rounded-lg px-2 py-1 text-xs" />
                                        </div>
                                    </div>
                                    <input type="text" name="adjustment_note" placeholder="Catatan penyesuaian (opsional)"
                                           class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs">
                                    <button type="submit" class="w-full rounded-lg bg-sky-900 hover:bg-sky-800 px-3 py-1.5 text-xs font-semibold text-white cursor-pointer">
                                        Simpan Penyesuaian &amp; Setujui
                                    </button>
                                </form>
                            </details>
                        @endif

                        @if ($booking->batch_id && in_array($booking->status, ['pending', 'approved'], true))
                            <form method="POST" action="{{ route('bookings.cancel-batch', $booking->batch_id) }}"
                                  onsubmit="return confirm('Batalkan seluruh rangkaian jadwal berulang untuk {{ $booking->event_name }}?')">
                                @csrf
                                <button type="submit"
                                        class="rounded-xl bg-rose-50 border border-rose-200 hover:bg-rose-100 px-3.5 py-1.5 text-xs font-semibold text-rose-700 cursor-pointer">
                                    Batalkan Rangkaian
                                </button>
                            </form>
                        @endif

                        @if ($waUrl)
                            <a href="{{ $waUrl }}" target="_blank" rel="noopener"
                               class="rounded-xl bg-emerald-50 border border-emerald-200 hover:bg-emerald-100 px-3.5 py-1.5 text-xs font-semibold text-emerald-800">
                                Kirim Info via WA &nearr;
                            </a>
                        @endif
                    </div>
                </div>
            </div>
        @empty
            <div class="bg-white rounded-2xl border border-slate-200 p-8 text-center text-sm text-slate-500">
                Tidak ada pemesanan pada kategori ini.
            </div>
        @endforelse
    </div>

    @if ($bookings->hasPages())
        <div class="mt-5">{{ $bookings->links() }}</div>
    @endif
@endsection
