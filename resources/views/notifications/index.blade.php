@extends('layouts.app')

@section('title', 'Notifikasi')

@section('content')
    <div class="max-w-3xl mx-auto">
        <div class="flex items-center justify-between gap-4 mb-5">
            <div>
                <h1 class="text-xl font-bold text-slate-900">Notifikasi</h1>
                <p class="text-sm text-slate-600 mt-0.5">Pembaruan status pemesanan ruangan Anda.</p>
            </div>

            <form method="POST" action="{{ route('notifications.read-all') }}">
                @csrf
                <button type="submit"
                        class="rounded-xl border border-slate-300 hover:bg-slate-50 px-3.5 py-2 text-xs font-semibold text-slate-700 cursor-pointer">
                    Tandai Semua Dibaca
                </button>
            </form>
        </div>

        <div class="space-y-3">
            @forelse ($notifications as $notification)
                @php $data = $notification->data; @endphp
                <div class="rounded-2xl border p-4 shadow-sm {{ $notification->read_at ? 'bg-white border-slate-200' : 'bg-sky-50/70 border-sky-200' }}">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <div class="text-sm font-bold text-slate-900">
                                {{ $data['headline'] ?? 'Notifikasi Pemesanan' }}
                                @if (! $notification->read_at)
                                    <span class="ml-1.5 rounded-full bg-sky-900 px-2 py-0.5 text-[10px] font-semibold text-white">Baru</span>
                                @endif
                            </div>
                            <p class="text-xs text-slate-700 mt-1">{{ $data['message'] ?? '' }}</p>
                            <div class="text-[11px] text-slate-500 mt-1.5">
                                Kode: <strong>{{ $data['booking_code'] ?? '-' }}</strong> &bull;
                                {{ $data['booking_date'] ?? '' }} ({{ $data['time_range'] ?? '' }})
                            </div>
                        </div>
                        <span class="text-[11px] text-slate-400 shrink-0">{{ $notification->created_at->diffForHumans() }}</span>
                    </div>
                </div>
            @empty
                <div class="bg-white rounded-2xl border border-slate-200 p-8 text-center text-sm text-slate-500">
                    Belum ada notifikasi.
                </div>
            @endforelse
        </div>

        @if ($notifications->hasPages())
            <div class="mt-5">{{ $notifications->links() }}</div>
        @endif
    </div>
@endsection
