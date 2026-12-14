<?php

namespace App\Services;

use App\Models\Booking;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

class BookingConflictService
{
    public function findConflicts(
        string $date,
        string $startTime,
        string $endTime,
        array $roomIds,
        ?int $excludeBookingId = null
    ): Collection {
        if (empty($roomIds)) {
            return collect();
        }

        return Booking::query()
            ->with('rooms')
            ->whereDate('booking_date', $date)
            ->whereIn('status', [Booking::STATUS_PENDING, Booking::STATUS_APPROVED])
            ->where('start_time', '<', $endTime)
            ->where('end_time', '>', $startTime)
            ->when($excludeBookingId, fn ($q) => $q->where('id', '!=', $excludeBookingId))
            ->whereHas('rooms', fn ($q) => $q->whereIn('rooms.id', $roomIds))
            ->lockForUpdate()
            ->get();
    }

    public function withDateLocks(array $dates, callable $callback): mixed
    {
        $uniqueDates = array_values(array_unique($dates));
        sort($uniqueDates);

        $runner = array_reduce(
            array_reverse($uniqueDates),
            fn (callable $next, string $date) => fn () => Cache::lock("booking_lock_{$date}", 10)->block(5, $next),
            $callback
        );

        return $runner();
    }

    public function formatConflictMessage(Collection $conflicts, array $requestedRoomIds): string
    {
        $first = $conflicts->first();
        $conflictingRooms = $first->rooms
            ->whereIn('id', array_map('intval', $requestedRoomIds))
            ->pluck('name')
            ->implode(', ');

        $statusLabel = $first->status === Booking::STATUS_APPROVED ? 'Disetujui' : 'Menunggu Approval';

        return sprintf(
            'Jadwal bentrok pada %s (%s) di ruangan %s dengan acara "%s" (%s).',
            $first->booking_date->format('d/m/Y'),
            $first->timeRangeLabel(),
            $conflictingRooms ?: 'terpilih',
            $first->event_name,
            $statusLabel
        );
    }
}
