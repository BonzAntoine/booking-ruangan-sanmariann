<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\BookingLog;
use App\Models\Room;
use App\Models\Setting;
use App\Models\User;
use App\Services\BookingConflictService;
use App\Services\GoogleCalendarService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class BookingController extends Controller
{
    public function __construct(
        private readonly BookingConflictService $conflictService,
        private readonly GoogleCalendarService $googleCalendar
    ) {}

    public function myBookings(Request $request): View
    {
        $status = $request->string('status')->toString();
        $search = trim($request->string('q')->toString());

        $bookings = Booking::query()
            ->with(['rooms', 'approver', 'logs.actor'])
            ->where(function ($q) use ($request) {
                $q->where('user_id', $request->user()->id)
                    ->orWhere('created_by', $request->user()->id);
            })
            ->when(
                in_array($status, [
                    Booking::STATUS_PENDING,
                    Booking::STATUS_APPROVED,
                    Booking::STATUS_REJECTED,
                    Booking::STATUS_CANCELLED,
                ], true),
                fn ($q) => $q->where('status', $status)
            )
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sq) use ($search) {
                    $sq->where('booking_code', 'like', "%{$search}%")
                        ->orWhere('event_name', 'like', "%{$search}%")
                        ->orWhere('nama_unit', 'like', "%{$search}%");
                });
            })
            ->orderByDesc('booking_date')
            ->orderByDesc('start_time')
            ->paginate(15)
            ->withQueryString();

        return view('bookings.my', [
            'bookings' => $bookings,
            'currentStatus' => $status,
            'search' => $search,
        ]);
    }

    public function create(Request $request): View
    {
        $rooms = Room::query()
            ->where('status', Room::STATUS_ACTIVE)
            ->orderBy('name')
            ->get();

        return view('bookings.create', [
            'rooms' => $rooms,
            'defaultDate' => $request->string('date')->toString() ?: now()->toDateString(),
            'equipmentList' => Booking::STANDARD_EQUIPMENT,
            'bookingWindowMode' => Setting::bookingWindowMode(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateRegularBooking($request);

        $result = $this->conflictService->withDateLocks(
            [$validated['booking_date']],
            fn () => DB::transaction(function () use ($request, $validated) {
                $conflicts = $this->conflictService->findConflicts(
                    $validated['booking_date'],
                    $validated['start_time'],
                    $validated['end_time'],
                    $validated['room_ids']
                );

                if ($conflicts->isNotEmpty()) {
                    return $this->conflictService->formatConflictMessage($conflicts, $validated['room_ids']);
                }

                $booking = Booking::query()->create([
                    'booking_code' => Booking::generateCode(),
                    'user_id' => $request->user()->id,
                    'created_by' => $request->user()->id,
                    'event_name' => trim($validated['event_name']),
                    'kategori' => $request->user()->kategori,
                    'nama_unit' => trim($validated['nama_unit']),
                    'contact_name' => trim($validated['contact_name']),
                    'contact_wa' => trim($validated['contact_wa']),
                    'booking_date' => $validated['booking_date'],
                    'start_time' => $validated['start_time'],
                    'end_time' => $validated['end_time'],
                    'estimated_participants' => $validated['estimated_participants'] ?? null,
                    'equipment' => array_values($validated['equipment'] ?? []),
                    'notes' => $validated['notes'] ?? null,
                    'booking_type' => Booking::TYPE_REGULAR,
                    'status' => Booking::STATUS_PENDING,
                ]);

                $booking->rooms()->sync($validated['room_ids']);

                BookingLog::query()->create([
                    'booking_id' => $booking->id,
                    'user_id' => $request->user()->id,
                    'action' => 'created',
                    'description' => 'Mengajukan pemesanan ruangan (menunggu approval).',
                ]);

                return $booking;
            })
        );

        if (is_string($result)) {
            return back()
                ->withInput()
                ->withErrors(['booking_date' => $result]);
        }

        $booking = $result;

        return redirect()
            ->route('bookings.my')
            ->with('status', "Pengajuan pemesanan ({$booking->booking_code}) berhasil dikirim dan menunggu persetujuan Sekretariat/Admin.");
    }

    public function edit(Request $request, Booking $booking): View
    {
        if ($booking->user_id !== $request->user()->id && ! $request->user()->canApprove()) {
            abort(403);
        }

        if ($booking->status !== Booking::STATUS_PENDING) {
            abort(403, 'Hanya pengajuan berstatus Pending yang dapat diubah oleh pemohon.');
        }

        $booking->load('rooms');

        return view('bookings.edit', [
            'booking' => $booking,
            'rooms' => Room::query()->where('status', Room::STATUS_ACTIVE)->orderBy('name')->get(),
            'equipmentList' => Booking::STANDARD_EQUIPMENT,
            'bookingWindowMode' => Setting::bookingWindowMode(),
        ]);
    }

    public function update(Request $request, Booking $booking): RedirectResponse
    {
        if ($booking->user_id !== $request->user()->id && ! $request->user()->canApprove()) {
            abort(403);
        }

        if ($booking->status !== Booking::STATUS_PENDING) {
            return back()->withErrors(['booking' => 'Hanya pengajuan berstatus Pending yang dapat diubah.']);
        }

        $validated = $this->validateRegularBooking($request);

        $conflictError = $this->conflictService->withDateLocks(
            [$validated['booking_date']],
            fn () => DB::transaction(function () use ($request, $booking, $validated) {
                $conflicts = $this->conflictService->findConflicts(
                    $validated['booking_date'],
                    $validated['start_time'],
                    $validated['end_time'],
                    $validated['room_ids'],
                    $booking->id
                );

                if ($conflicts->isNotEmpty()) {
                    return $this->conflictService->formatConflictMessage($conflicts, $validated['room_ids']);
                }

                $booking->update([
                    'event_name' => trim($validated['event_name']),
                    'nama_unit' => trim($validated['nama_unit']),
                    'contact_name' => trim($validated['contact_name']),
                    'contact_wa' => trim($validated['contact_wa']),
                    'booking_date' => $validated['booking_date'],
                    'start_time' => $validated['start_time'],
                    'end_time' => $validated['end_time'],
                    'estimated_participants' => $validated['estimated_participants'] ?? null,
                    'equipment' => array_values($validated['equipment'] ?? []),
                    'notes' => $validated['notes'] ?? null,
                ]);

                $booking->rooms()->sync($validated['room_ids']);

                BookingLog::query()->create([
                    'booking_id' => $booking->id,
                    'user_id' => $request->user()->id,
                    'action' => 'updated',
                    'description' => 'Memperbarui data pengajuan pemesanan.',
                ]);

                return null;
            })
        );

        if ($conflictError !== null) {
            return back()
                ->withInput()
                ->withErrors(['booking_date' => $conflictError]);
        }

        return redirect()
            ->route('bookings.my')
            ->with('status', "Pengajuan {$booking->booking_code} berhasil diperbarui.");
    }

    public function cancel(Request $request, Booking $booking): RedirectResponse
    {
        if (! $booking->canBeCancelledBy($request->user())) {
            return back()->withErrors([
                'booking' => 'Pemesanan yang sudah disetujui hanya dapat dibatalkan maksimal H-1 atau melalui Sekretariat.',
            ]);
        }

        $validated = $request->validate([
            'cancellation_reason' => ['nullable', 'string', 'max:500'],
        ]);

        $reason = ($validated['cancellation_reason'] ?? null) ?: 'Dibatalkan oleh ' . $request->user()->name;

        $booking->update([
            'status' => Booking::STATUS_CANCELLED,
            'cancelled_by' => $request->user()->id,
            'cancelled_at' => now(),
            'cancellation_reason' => $reason,
        ]);

        BookingLog::query()->create([
            'booking_id' => $booking->id,
            'user_id' => $request->user()->id,
            'action' => 'cancelled',
            'description' => "Pemesanan dibatalkan. Alasan: {$reason}",
        ]);

        $this->googleCalendar->deleteBookingEvent($booking);

        return back()->with('status', "Pemesanan {$booking->booking_code} telah dibatalkan.");
    }

    public function cancelBatch(Request $request, string $batchId): RedirectResponse
    {
        $validated = $request->validate([
            'cancellation_reason' => ['nullable', 'string', 'max:500'],
        ]);

        $reason = ($validated['cancellation_reason'] ?? null) ?: 'Rangkaian jadwal dibatalkan oleh ' . $request->user()->name;

        $bookings = Booking::query()
            ->where('batch_id', $batchId)
            ->whereIn('status', [Booking::STATUS_PENDING, Booking::STATUS_APPROVED])
            ->get();

        if ($bookings->isEmpty()) {
            return back()->withErrors(['booking' => 'Tidak ada jadwal aktif dalam rangkaian tersebut.']);
        }

        DB::transaction(function () use ($bookings, $request, $reason) {
            foreach ($bookings as $item) {
                $item->update([
                    'status' => Booking::STATUS_CANCELLED,
                    'cancelled_by' => $request->user()->id,
                    'cancelled_at' => now(),
                    'cancellation_reason' => $reason,
                ]);

                BookingLog::query()->create([
                    'booking_id' => $item->id,
                    'user_id' => $request->user()->id,
                    'action' => 'cancelled',
                    'description' => "Dibatalkan massal (rangkaian). Alasan: {$reason}",
                ]);
            }
        });

        foreach ($bookings as $item) {
            $this->googleCalendar->deleteBookingEvent($item);
        }

        return back()->with('status', "{$bookings->count()} jadwal dalam rangkaian berhasil dibatalkan.");
    }

    public function createCustom(Request $request): View
    {
        $rooms = Room::query()
            ->whereIn('status', [Room::STATUS_ACTIVE, Room::STATUS_MAINTENANCE])
            ->orderBy('name')
            ->get();

        return view('bookings.custom', [
            'rooms' => $rooms,
            'defaultDate' => $request->string('date')->toString() ?: now()->toDateString(),
            'kategoriList' => User::KATEGORI_LIST,
            'equipmentList' => Booking::STANDARD_EQUIPMENT,
        ]);
    }

    public function storeCustom(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'custom_mode' => ['required', Rule::in(['single', 'multi_day', 'recurring', 'block'])],
            'room_ids' => ['required', 'array', 'min:1'],
            'room_ids.*' => ['integer', 'exists:rooms,id'],
            'booking_date' => ['required', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:booking_date'],
            'recurrence_pattern' => ['nullable', Rule::in(['daily', 'weekly', 'monthly'])],
            'recurrence_until' => ['nullable', 'date', 'after_or_equal:booking_date'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
            'event_name' => ['required', 'string', 'max:180'],
            'kategori' => ['required', 'string', Rule::in(User::KATEGORI_LIST)],
            'nama_unit' => ['required', 'string', 'max:120'],
            'contact_name' => ['required', 'string', 'max:120'],
            'contact_wa' => ['required', 'string', 'regex:/^08[0-9]{8,13}$/'],
            'estimated_participants' => ['nullable', 'integer', 'min:1', 'max:5000'],
            'equipment' => ['nullable', 'array'],
            'equipment.*' => ['string', 'max:80'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ], [
            'room_ids.required' => 'Pilih minimal 1 ruangan.',
            'end_time.after' => 'Jam selesai harus lebih akhir dari jam mulai.',
            'contact_wa.regex' => 'Nomor WhatsApp harus diawali 08 dan terdiri dari 10–15 digit angka.',
        ]);

        $dates = $this->generateCustomDates($validated);
        if (empty($dates)) {
            return back()->withInput()->withErrors(['booking_date' => 'Rentang tanggal tidak menghasilkan jadwal yang valid.']);
        }

        if (count($dates) > 366) {
            return back()->withInput()->withErrors(['booking_date' => 'Maksimal 366 jadwal dalam sekali input pemesanan kustom.']);
        }

        $startTime = $validated['start_time'] . ':00';
        $endTime = $validated['end_time'] . ':00';

        $batchId = count($dates) > 1 ? (string) Str::uuid() : null;
        $sharedBookingCode = Booking::generateCode();
        $bookingType = $validated['custom_mode'] === 'block' ? Booking::TYPE_BLOCK : Booking::TYPE_CUSTOM;

        $conflictError = $this->conflictService->withDateLocks(
            $dates,
            fn () => DB::transaction(function () use ($request, $validated, $dates, $startTime, $endTime, $batchId, $sharedBookingCode, $bookingType) {
                foreach ($dates as $dateStr) {
                    $conflicts = $this->conflictService->findConflicts($dateStr, $startTime, $endTime, $validated['room_ids']);
                    if ($conflicts->isNotEmpty()) {
                        return $this->conflictService->formatConflictMessage($conflicts, $validated['room_ids']);
                    }
                }

                $created = [];
                foreach ($dates as $dateStr) {
                    $booking = Booking::query()->create([
                        'booking_code' => $sharedBookingCode,
                        'batch_id' => $batchId,
                        'user_id' => $request->user()->id,
                        'created_by' => $request->user()->id,
                        'event_name' => trim($validated['event_name']),
                        'kategori' => $validated['kategori'],
                        'nama_unit' => trim($validated['nama_unit']),
                        'contact_name' => trim($validated['contact_name']),
                        'contact_wa' => trim($validated['contact_wa']),
                        'booking_date' => $dateStr,
                        'start_time' => $startTime,
                        'end_time' => $endTime,
                        'estimated_participants' => $validated['estimated_participants'] ?? null,
                        'equipment' => array_values($validated['equipment'] ?? []),
                        'notes' => $validated['notes'] ?? null,
                        'booking_type' => $bookingType,
                        'status' => Booking::STATUS_APPROVED,
                        'approved_by' => $request->user()->id,
                        'approved_at' => now(),
                    ]);

                    $booking->rooms()->sync($validated['room_ids']);

                    BookingLog::query()->create([
                        'booking_id' => $booking->id,
                        'user_id' => $request->user()->id,
                        'action' => 'approved',
                        'description' => $bookingType === Booking::TYPE_BLOCK
                            ? 'Blokir ruangan dibuat dan langsung aktif.'
                            : 'Pemesanan kustom dibuat dan langsung disetujui.',
                    ]);

                    $created[] = $booking;
                }

                return $created;
            })
        );

        if (is_string($conflictError)) {
            return back()
                ->withInput()
                ->withErrors(['booking_date' => $conflictError]);
        }

        foreach ($conflictError as $createdBooking) {
            $this->googleCalendar->syncBooking($createdBooking);
        }

        $count = count($dates);

        return redirect()
            ->route('calendar.index', ['date' => $dates[0]])
            ->with('status', "{$count} jadwal pemesanan kustom berhasil disimpan dan langsung berstatus Disetujui.");
    }

    private function validateRegularBooking(Request $request): array
    {
        $mode = Setting::bookingWindowMode();

        $dateRules = $mode === Setting::MODE_MAX_14
            ? ['required', 'date', 'after_or_equal:today', 'before_or_equal:' . now()->addDays(14)->toDateString()]
            : ['required', 'date', 'after_or_equal:' . now()->addDays(14)->toDateString()];

        $dateMessages = $mode === Setting::MODE_MAX_14
            ? [
                'booking_date.after_or_equal' => 'Tanggal pemesanan tidak boleh di masa lalu.',
                'booking_date.before_or_equal' => 'Pemesanan reguler hanya dapat dilakukan maksimal 14 hari ke depan (H+14). Untuk pemesanan berulang atau jangka panjang, silakan ajukan surat kepada Kepala Paroki terlebih dahulu.',
            ]
            : [
                'booking_date.after_or_equal' => 'Pemesanan ruangan reguler hanya dapat dilakukan minimal 14 hari sebelum acara (H-14). Jika mendesak, silakan hubungi Sekretariat Paroki.',
            ];

        $validated = $request->validate([
            'room_ids' => ['required', 'array', 'min:1'],
            'room_ids.*' => [
                'integer',
                Rule::exists('rooms', 'id')->where('status', Room::STATUS_ACTIVE),
            ],
            'booking_date' => $dateRules,
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
            'event_name' => ['required', 'string', 'max:180'],
            'nama_unit' => ['required', 'string', 'max:120'],
            'contact_name' => ['required', 'string', 'max:120'],
            'contact_wa' => ['required', 'string', 'regex:/^08[0-9]{8,13}$/'],
            'estimated_participants' => ['nullable', 'integer', 'min:1', 'max:5000'],
            'equipment' => ['nullable', 'array'],
            'equipment.*' => ['string', 'max:80'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ], array_merge([
            'room_ids.required' => 'Pilih minimal 1 ruangan aktif.',
            'room_ids.*.exists' => 'Salah satu ruangan yang dipilih sedang tidak aktif atau dalam perbaikan.',
            'end_time.after' => 'Jam selesai harus lebih akhir dari jam mulai.',
            'event_name.required' => 'Nama acara/kegiatan wajib diisi.',
            'contact_wa.regex' => 'Nomor WhatsApp harus diawali 08 dan terdiri dari 10–15 digit angka.',
        ], $dateMessages));

        $validated['start_time'] .= ':00';
        $validated['end_time'] .= ':00';

        return $validated;
    }

    /**
     * @return array<int, string>
     */
    private function generateCustomDates(array $validated): array
    {
        $start = Carbon::parse($validated['booking_date'])->startOfDay();
        $mode = $validated['custom_mode'];

        if (in_array($mode, ['single', 'block'], true) && empty($validated['end_date'])) {
            return [$start->toDateString()];
        }

        if ($mode === 'multi_day' || ($mode === 'block' && ! empty($validated['end_date']))) {
            $end = Carbon::parse($validated['end_date'] ?? $validated['booking_date'])->startOfDay();
            $dates = [];
            $cursor = $start->copy();
            while ($cursor->lte($end) && count($dates) <= 367) {
                $dates[] = $cursor->toDateString();
                $cursor->addDay();
            }

            return $dates;
        }

        if ($mode === 'recurring') {
            $until = Carbon::parse($validated['recurrence_until'] ?? $validated['booking_date'])->startOfDay();
            $pattern = $validated['recurrence_pattern'] ?? 'weekly';
            $dates = [];
            $cursor = $start->copy();

            while ($cursor->lte($until) && count($dates) <= 367) {
                $dates[] = $cursor->toDateString();
                match ($pattern) {
                    'daily' => $cursor->addDay(),
                    'monthly' => $cursor->addMonthNoOverflow(),
                    default => $cursor->addWeek(),
                };
            }

            return $dates;
        }

        return [$start->toDateString()];
    }
}
