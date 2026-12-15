<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\BookingLog;
use App\Models\Room;
use App\Models\User;
use App\Notifications\BookingStatusNotification;
use App\Services\BookingConflictService;
use App\Services\GoogleCalendarService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ApprovalController extends Controller
{
    public function __construct(
        private readonly BookingConflictService $conflictService,
        private readonly GoogleCalendarService $googleCalendar
    ) {}

    public function index(Request $request): View
    {
        $status = $request->string('status')->toString() ?: Booking::STATUS_PENDING;
        $search = trim($request->string('q')->toString());

        $query = Booking::query()
            ->with(['rooms', 'user', 'approver', 'logs.actor'])
            ->orderBy('booking_date')
            ->orderBy('start_time');

        if ($status !== 'all' && in_array($status, [
            Booking::STATUS_PENDING,
            Booking::STATUS_APPROVED,
            Booking::STATUS_REJECTED,
            Booking::STATUS_CANCELLED,
        ], true)) {
            $query->where('status', $status);
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('booking_code', 'like', "%{$search}%")
                    ->orWhere('event_name', 'like', "%{$search}%")
                    ->orWhere('nama_unit', 'like', "%{$search}%")
                    ->orWhere('contact_name', 'like', "%{$search}%");
            });
        }

        $counts = [
            'pending' => Booking::query()->where('status', Booking::STATUS_PENDING)->count(),
            'approved' => Booking::query()->where('status', Booking::STATUS_APPROVED)->count(),
            'rejected' => Booking::query()->where('status', Booking::STATUS_REJECTED)->count(),
            'cancelled' => Booking::query()->where('status', Booking::STATUS_CANCELLED)->count(),
            'all' => Booking::query()->count(),
        ];

        $years = Booking::query()
            ->selectRaw('DISTINCT YEAR(booking_date) as yr')
            ->orderByDesc('yr')
            ->pluck('yr')
            ->filter()
            ->values();

        if (! $years->contains((int) now()->year)) {
            $years->prepend((int) now()->year);
        }

        return view('approvals.index', [
            'bookings' => $query->paginate(15)->withQueryString(),
            'counts' => $counts,
            'currentStatus' => $status,
            'search' => $search,
            'availableYears' => $years,
            'kategoriList' => User::KATEGORI_LIST,
            'rooms' => Room::query()->where('status', Room::STATUS_ACTIVE)->orderBy('name')->get(),
        ]);
    }

    public function exportExcel(Request $request): Response
    {
        $year = $request->integer('year') ?: (int) now()->year;
        $status = $request->string('export_status')->toString() ?: Booking::STATUS_APPROVED;
        $roomId = $request->integer('room_id') ?: null;
        $kategori = $request->string('kategori')->toString();
        $sort = $request->string('sort')->toString() === 'desc' ? 'desc' : 'asc';

        $bookings = Booking::query()
            ->with(['rooms', 'approver'])
            ->whereYear('booking_date', $year)
            ->when(
                $status !== 'all' && in_array($status, [
                    Booking::STATUS_APPROVED,
                    Booking::STATUS_PENDING,
                    Booking::STATUS_REJECTED,
                    Booking::STATUS_CANCELLED,
                ], true),
                fn ($q) => $q->where('status', $status)
            )
            ->when($roomId, fn ($q) => $q->whereHas('rooms', fn ($rq) => $rq->where('rooms.id', $roomId)))
            ->when($kategori !== '' && in_array($kategori, User::KATEGORI_LIST, true), fn ($q) => $q->where('kategori', $kategori))
            ->orderBy('booking_date', $sort)
            ->orderBy('start_time', $sort)
            ->get();

        $xmlEscape = static fn (?string $val): string => htmlspecialchars((string) ($val ?? ''), ENT_XML1 | ENT_COMPAT, 'UTF-8');

        $rowsXml = '';
        $headers = [
            'No',
            'Kode Booking',
            'Tanggal',
            'Hari',
            'Jam',
            'Nama Acara / Giat Pastoral',
            'Ruangan',
            'Kategori',
            'Seksi / Sub-seksi',
            'Penanggung Jawab',
            'No. WhatsApp PJ',
            'Estimasi Peserta',
            'Perlengkapan',
            'Jenis',
            'Status',
            'Disetujui Oleh',
            'Catatan',
        ];

        $rowsXml .= '<Row>';
        foreach ($headers as $h) {
            $rowsXml .= '<Cell ss:StyleID="Header"><Data ss:Type="String">' . $xmlEscape($h) . '</Data></Cell>';
        }
        $rowsXml .= '</Row>' . "\n";

        foreach ($bookings as $index => $b) {
            $statusLabel = match ($b->status) {
                Booking::STATUS_APPROVED => 'Disetujui',
                Booking::STATUS_PENDING => 'Menunggu Approval',
                Booking::STATUS_REJECTED => 'Ditolak',
                Booking::STATUS_CANCELLED => 'Dibatalkan',
                default => $b->status,
            };

            $typeLabel = match ($b->booking_type) {
                Booking::TYPE_CUSTOM => 'Kustom',
                Booking::TYPE_BLOCK => 'Blokir',
                default => 'Reguler',
            };

            $cells = [
                ['type' => 'Number', 'val' => (string) ($index + 1)],
                ['type' => 'String', 'val' => $b->booking_code],
                ['type' => 'String', 'val' => $b->booking_date->format('d/m/Y')],
                ['type' => 'String', 'val' => $b->booking_date->translatedFormat('l')],
                ['type' => 'String', 'val' => $b->timeRangeLabel() . ' WIB'],
                ['type' => 'String', 'val' => $b->event_name],
                ['type' => 'String', 'val' => $b->rooms->pluck('name')->implode(', ')],
                ['type' => 'String', 'val' => $b->kategori],
                ['type' => 'String', 'val' => $b->nama_unit],
                ['type' => 'String', 'val' => $b->contact_name],
                ['type' => 'String', 'val' => $b->contact_wa],
                ['type' => 'String', 'val' => $b->estimated_participants ? (string) $b->estimated_participants : '-'],
                ['type' => 'String', 'val' => ! empty($b->equipment) ? implode(', ', $b->equipment) : '-'],
                ['type' => 'String', 'val' => $typeLabel],
                ['type' => 'String', 'val' => $statusLabel],
                ['type' => 'String', 'val' => $b->approver?->name ?? '-'],
                ['type' => 'String', 'val' => $b->notes ?? '-'],
            ];

            $rowsXml .= '<Row>';
            foreach ($cells as $c) {
                $rowsXml .= '<Cell><Data ss:Type="' . $c['type'] . '">' . $xmlEscape($c['val']) . '</Data></Cell>';
            }
            $rowsXml .= '</Row>' . "\n";
        }

        $xml = <<<XML
<?xml version="1.0" encoding="UTF-8"?>
<?mso-application progid="Excel.Sheet"?>
<Workbook xmlns="urn:schemas-microsoft-com:office:spreadsheet"
 xmlns:ss="urn:schemas-microsoft-com:office:spreadsheet">
 <Styles>
  <Style ss:ID="Header">
   <Font ss:Bold="1" ss:Color="#FFFFFF"/>
   <Interior ss:Color="#0C4A6E" ss:Pattern="Solid"/>
  </Style>
 </Styles>
 <Worksheet ss:Name="Rekap {$year}">
  <Table>
   {$rowsXml}
  </Table>
 </Worksheet>
</Workbook>
XML;

        $filename = "rekap-giat-pastoral-{$year}.xls";

        return response($xml, 200, [
            'Content-Type' => 'application/vnd.ms-excel; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ]);
    }

    public function approve(Request $request, Booking $booking): RedirectResponse
    {
        if ($booking->status !== Booking::STATUS_PENDING) {
            return back()->withErrors(['approval' => 'Hanya pemesanan berstatus Pending yang dapat disetujui.']);
        }

        $booking->load('rooms');

        $booking->update([
            'status' => Booking::STATUS_APPROVED,
            'rejection_reason' => null,
            'approved_by' => $request->user()->id,
            'approved_at' => now(),
        ]);

        BookingLog::query()->create([
            'booking_id' => $booking->id,
            'user_id' => $request->user()->id,
            'action' => 'approved',
            'description' => 'Disetujui oleh ' . $request->user()->name . '.',
        ]);

        $this->notifyRequester(
            $booking,
            'Pemesanan Disetujui',
            "Pengajuan pemesanan ruangan Anda telah disetujui oleh {$request->user()->name}."
        );

        $this->googleCalendar->syncBooking($booking);

        return back()->with('status', "Pemesanan {$booking->booking_code} berhasil disetujui.");
    }

    public function adjustAndApprove(Request $request, Booking $booking): RedirectResponse
    {
        if (! in_array($booking->status, [Booking::STATUS_PENDING, Booking::STATUS_APPROVED], true)) {
            return back()->withErrors(['approval' => 'Pemesanan yang sudah ditolak/dibatalkan tidak dapat disesuaikan.']);
        }

        $validated = $request->validate([
            'room_ids' => ['required', 'array', 'min:1'],
            'room_ids.*' => ['integer', Rule::exists('rooms', 'id')->where('status', Room::STATUS_ACTIVE)],
            'booking_date' => ['required', 'date'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
            'adjustment_note' => ['nullable', 'string', 'max:500'],
        ], [
            'room_ids.required' => 'Pilih minimal 1 ruangan.',
            'end_time.after' => 'Jam selesai harus lebih akhir dari jam mulai.',
        ]);

        $startTime = $validated['start_time'] . ':00';
        $endTime = $validated['end_time'] . ':00';

        $booking->load('rooms');
        $oldRooms = $booking->rooms->pluck('name')->implode(', ');
        $oldSchedule = $booking->booking_date->format('d/m/Y') . ' ' . $booking->timeRangeLabel();

        $conflictError = $this->conflictService->withDateLocks(
            array_unique([$booking->booking_date->toDateString(), $validated['booking_date']]),
            fn () => DB::transaction(function () use ($request, $booking, $validated, $startTime, $endTime, $oldRooms, $oldSchedule) {
                $conflicts = $this->conflictService->findConflicts(
                    $validated['booking_date'],
                    $startTime,
                    $endTime,
                    $validated['room_ids'],
                    $booking->id
                );

                if ($conflicts->isNotEmpty()) {
                    return $this->conflictService->formatConflictMessage($conflicts, $validated['room_ids']);
                }

                $booking->update([
                    'booking_date' => $validated['booking_date'],
                    'start_time' => $startTime,
                    'end_time' => $endTime,
                    'status' => Booking::STATUS_APPROVED,
                    'rejection_reason' => null,
                    'approved_by' => $request->user()->id,
                    'approved_at' => now(),
                ]);

                $booking->rooms()->sync($validated['room_ids']);
                $booking->load('rooms');

                $newRooms = $booking->rooms->pluck('name')->implode(', ');
                $newSchedule = $booking->booking_date->format('d/m/Y') . ' ' . $booking->timeRangeLabel();
                $note = $validated['adjustment_note'] ? " Catatan: {$validated['adjustment_note']}" : '';

                BookingLog::query()->create([
                    'booking_id' => $booking->id,
                    'user_id' => $request->user()->id,
                    'action' => 'adjusted',
                    'description' => "Jadwal/ruangan disesuaikan dan disetujui oleh {$request->user()->name}.{$note}",
                    'changes' => [
                        'old_rooms' => $oldRooms,
                        'new_rooms' => $newRooms,
                        'old_schedule' => $oldSchedule,
                        'new_schedule' => $newSchedule,
                    ],
                ]);

                return null;
            })
        );

        if ($conflictError !== null) {
            return back()->withErrors(['approval' => $conflictError]);
        }

        $freshBooking = $booking->fresh('rooms');

        $this->notifyRequester(
            $freshBooking,
            'Pemesanan Disesuaikan & Disetujui',
            "Pengajuan Anda disesuaikan jadwal/ruangannya dan telah disetujui oleh {$request->user()->name}."
        );

        $this->googleCalendar->syncBooking($freshBooking);

        return back()->with('status', "Pemesanan {$booking->booking_code} berhasil disesuaikan dan disetujui.");
    }

    public function reject(Request $request, Booking $booking): RedirectResponse
    {
        if ($booking->status !== Booking::STATUS_PENDING) {
            return back()->withErrors(['approval' => 'Hanya pemesanan berstatus Pending yang dapat ditolak.']);
        }

        $validated = $request->validate([
            'rejection_reason' => ['required', 'string', 'max:500'],
        ], [
            'rejection_reason.required' => 'Alasan penolakan wajib diisi agar pemohon mengetahui alasannya.',
        ]);

        $booking->load('rooms');

        $booking->update([
            'status' => Booking::STATUS_REJECTED,
            'rejection_reason' => trim($validated['rejection_reason']),
            'approved_by' => $request->user()->id,
            'approved_at' => now(),
        ]);

        BookingLog::query()->create([
            'booking_id' => $booking->id,
            'user_id' => $request->user()->id,
            'action' => 'rejected',
            'description' => "Ditolak oleh {$request->user()->name}. Alasan: {$booking->rejection_reason}",
        ]);

        $this->notifyRequester(
            $booking,
            'Pemesanan Ditolak',
            "Pengajuan pemesanan ruangan Anda ditolak. Alasan: {$booking->rejection_reason}"
        );

        return back()->with('status', "Pemesanan {$booking->booking_code} telah ditolak.");
    }

    private function notifyRequester(Booking $booking, string $headline, string $message): void
    {
        $recipient = $booking->user;
        if (! $recipient) {
            return;
        }

        $recipient->notify(new BookingStatusNotification($booking, $headline, $message));
    }
}
