<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Room;
use App\Models\Setting;
use App\Models\User;
use App\Services\GoogleCalendarService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request, GoogleCalendarService $googleCalendar): View
    {
        $user = $request->user();

        $todayBookings = Booking::query()
            ->with('rooms')
            ->whereDate('booking_date', today())
            ->whereIn('status', [Booking::STATUS_APPROVED, Booking::STATUS_PENDING])
            ->orderBy('start_time')
            ->limit(6)
            ->get();

        $myUpcoming = Booking::query()
            ->with('rooms')
            ->where('user_id', $user->id)
            ->whereDate('booking_date', '>=', today())
            ->orderBy('booking_date')
            ->orderBy('start_time')
            ->limit(5)
            ->get();

        $statYear = $request->integer('stat_year', (int) now()->year);
        if ($statYear < 2020 || $statYear > 2100) {
            $statYear = (int) now()->year;
        }

        return view('dashboard', [
            'user' => $user,
            'todayBookings' => $todayBookings,
            'myUpcoming' => $myUpcoming,
            'bookingWindowMode' => Setting::bookingWindowMode(),
            'secretariatWa' => Setting::secretariatWa(),
            'googleCalendarConfigured' => $googleCalendar->isConfigured(),
            'googleCalendarId' => $googleCalendar->calendarId(),
            'statYear' => $statYear,
            'pastoralStats' => $user->canApprove() ? $this->buildPastoralStats($statYear) : null,
            'stats' => [
                'active_rooms' => Room::query()->where('status', Room::STATUS_ACTIVE)->count(),
                'total_rooms' => Room::query()->count(),
                'pending_bookings' => $user->canApprove()
                    ? Booking::query()->where('status', Booking::STATUS_PENDING)->count()
                    : Booking::query()->where('user_id', $user->id)->where('status', Booking::STATUS_PENDING)->count(),
                'pending_users' => $user->canApprove()
                    ? User::query()->where('status', User::STATUS_PENDING)->count()
                    : 0,
            ],
        ]);
    }

    private function buildPastoralStats(int $year): array
    {
        $availableYears = Booking::query()
            ->select('booking_date')
            ->get()
            ->map(fn (Booking $b) => (int) $b->booking_date->format('Y'))
            ->push((int) now()->year, $year)
            ->unique()
            ->sortDesc()
            ->values()
            ->all();

        $yearBookings = Booking::query()
            ->with('rooms:id,name')
            ->whereYear('booking_date', $year)
            ->get(['id', 'kategori', 'booking_date', 'start_time', 'end_time', 'booking_type', 'status']);

        $pastoralBookings = $yearBookings->where('booking_type', '!=', Booking::TYPE_BLOCK);
        $approved = $pastoralBookings->where('status', Booking::STATUS_APPROVED);
        $rejectedCount = $pastoralBookings->where('status', Booking::STATUS_REJECTED)->count();
        $cancelledCount = $pastoralBookings->where('status', Booking::STATUS_CANCELLED)->count();
        $approvedCount = $approved->count();

        $totalMinutes = $approved->sum(function (Booking $booking): int {
            $start = Carbon::parse($booking->start_time);
            $end = Carbon::parse($booking->end_time);

            return max(0, (int) $start->diffInMinutes($end, false));
        });

        $decided = $approvedCount + $rejectedCount;
        $approvalRate = $decided > 0 ? (int) round(($approvedCount / $decided) * 100) : 0;

        $roomCounts = [];
        foreach ($approved as $booking) {
            foreach ($booking->rooms as $room) {
                $roomCounts[$room->name] = ($roomCounts[$room->name] ?? 0) + 1;
            }
        }
        arsort($roomCounts);
        $maxRoomCount = max([1, ...array_values($roomCounts)]);
        $topRooms = collect($roomCounts)->map(fn (int $count, string $name) => [
            'name' => $name,
            'count' => $count,
            'percent' => (int) round(($count / $maxRoomCount) * 100),
        ])->values()->all();

        $kategoriCounts = [];
        foreach ($approved as $booking) {
            $kat = $booking->kategori ?: 'Lainnya';
            $kategoriCounts[$kat] = ($kategoriCounts[$kat] ?? 0) + 1;
        }
        arsort($kategoriCounts);
        $maxKategoriCount = max([1, ...array_values($kategoriCounts)]);
        $byKategori = collect($kategoriCounts)->map(fn (int $count, string $name) => [
            'name' => $name,
            'count' => $count,
            'percent' => (int) round(($count / $maxKategoriCount) * 100),
        ])->values()->all();

        $monthNames = [1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr', 5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu', 9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des'];
        $monthBuckets = array_fill(1, 12, 0);
        foreach ($approved as $booking) {
            $month = (int) $booking->booking_date->format('n');
            $monthBuckets[$month]++;
        }
        $maxMonthCount = max([1, ...array_values($monthBuckets)]);
        $monthly = [];
        foreach ($monthNames as $monthNum => $label) {
            $count = $monthBuckets[$monthNum];
            $monthly[] = [
                'label' => $label,
                'count' => $count,
                'percent' => $count > 0 ? max(8, (int) round(($count / $maxMonthCount) * 100)) : 0,
            ];
        }

        return [
            'available_years' => $availableYears,
            'approved_count' => $approvedCount,
            'total_hours' => round($totalMinutes / 60, 1),
            'approval_rate' => $approvalRate,
            'rejected_cancelled' => $rejectedCount + $cancelledCount,
            'top_rooms' => $topRooms,
            'by_kategori' => $byKategori,
            'monthly' => $monthly,
        ];
    }

    public function updateBookingWindowMode(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'mode' => ['required', Rule::in([Setting::MODE_MIN_14, Setting::MODE_MAX_14])],
        ]);

        Setting::setValue(Setting::BOOKING_WINDOW_MODE_KEY, $validated['mode']);

        $label = $validated['mode'] === Setting::MODE_MIN_14
            ? 'Minimal H-14 (minimal 14 hari sebelum acara)'
            : 'Maksimal H+14 (maksimal 14 hari ke depan)';

        return back()->with('status', "Aturan waktu pemesanan reguler diubah ke mode: {$label}.");
    }

    public function updateSecretariatWa(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'secretariat_wa' => ['required', 'string', 'regex:/^08[0-9]{8,13}$/'],
        ], [
            'secretariat_wa.required' => 'Nomor WhatsApp Sekretariat wajib diisi.',
            'secretariat_wa.regex' => 'Nomor WhatsApp harus diawali 08 dan terdiri dari 10–15 digit angka.',
        ]);

        Setting::setValue(Setting::SECRETARY_WA_KEY, trim($validated['secretariat_wa']));

        return back()->with('status', 'Nomor WhatsApp Sekretariat berhasil diperbarui.');
    }

    public function updateGoogleCalendarId(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'google_calendar_id' => ['nullable', 'string', 'max:255'],
        ]);

        Setting::setValue('google_calendar_id', trim((string) ($validated['google_calendar_id'] ?? '')));

        return back()->with('status', 'ID Google Calendar Paroki berhasil diperbarui.');
    }
}
