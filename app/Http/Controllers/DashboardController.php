<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Room;
use App\Models\Setting;
use App\Models\User;
use App\Services\GoogleCalendarService;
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

        return view('dashboard', [
            'user' => $user,
            'todayBookings' => $todayBookings,
            'myUpcoming' => $myUpcoming,
            'bookingWindowMode' => Setting::bookingWindowMode(),
            'secretariatWa' => Setting::secretariatWa(),
            'googleCalendarConfigured' => $googleCalendar->isConfigured(),
            'googleCalendarId' => $googleCalendar->calendarId(),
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
