<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Room;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CalendarController extends Controller
{
    public function index(Request $request): View
    {
        $monthParam = $request->string('month')->toString();
        $dateParam = $request->string('date')->toString();
        $roomId = $request->integer('room_id') ?: null;

        try {
            $monthDate = $monthParam !== ''
                ? Carbon::createFromFormat('Y-m', $monthParam)->startOfMonth()
                : now()->startOfMonth();
        } catch (\Throwable) {
            $monthDate = now()->startOfMonth();
        }

        try {
            $selectedDate = $dateParam !== ''
                ? Carbon::parse($dateParam)->startOfDay()
                : ($monthDate->isSameMonth(now()) ? now()->startOfDay() : $monthDate->copy());
        } catch (\Throwable) {
            $selectedDate = now()->startOfDay();
        }

        $startOfGrid = $monthDate->copy()->startOfWeek(Carbon::MONDAY);
        $endOfGrid = $monthDate->copy()->endOfMonth()->endOfWeek(Carbon::SUNDAY);

        $rooms = Room::query()
            ->whereIn('status', [Room::STATUS_ACTIVE, Room::STATUS_MAINTENANCE])
            ->orderBy('name')
            ->get();

        $monthBookings = Booking::query()
            ->with('rooms')
            ->whereBetween('booking_date', [$monthDate->toDateString(), $monthDate->copy()->endOfMonth()->toDateString()])
            ->whereIn('status', [Booking::STATUS_PENDING, Booking::STATUS_APPROVED])
            ->when($roomId, fn ($q) => $q->whereHas('rooms', fn ($rq) => $rq->where('rooms.id', $roomId)))
            ->orderBy('start_time')
            ->get();

        $bookingsByDate = $monthBookings->groupBy(fn (Booking $b) => $b->booking_date->toDateString());

        $timelineBookings = Booking::query()
            ->with('rooms')
            ->whereDate('booking_date', $selectedDate->toDateString())
            ->whereIn('status', [Booking::STATUS_PENDING, Booking::STATUS_APPROVED])
            ->when($roomId, fn ($q) => $q->whereHas('rooms', fn ($rq) => $rq->where('rooms.id', $roomId)))
            ->orderBy('start_time')
            ->get();

        $calendarDays = [];
        $cursor = $startOfGrid->copy();
        while ($cursor->lte($endOfGrid)) {
            $calendarDays[] = $cursor->copy();
            $cursor->addDay();
        }

        return view('calendar.index', [
            'monthDate' => $monthDate,
            'prevMonth' => $monthDate->copy()->subMonth()->format('Y-m'),
            'nextMonth' => $monthDate->copy()->addMonth()->format('Y-m'),
            'calendarDays' => $calendarDays,
            'bookingsByDate' => $bookingsByDate,
            'selectedDate' => $selectedDate,
            'rooms' => $rooms,
            'selectedRoomId' => $roomId,
            'timelineBookings' => $timelineBookings,
            'hours' => range(0, 23),
        ]);
    }
}
