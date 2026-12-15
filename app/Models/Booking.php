<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

#[Fillable([
    'booking_code',
    'batch_id',
    'user_id',
    'created_by',
    'event_name',
    'kategori',
    'nama_unit',
    'contact_name',
    'contact_wa',
    'booking_date',
    'start_time',
    'end_time',
    'estimated_participants',
    'equipment',
    'notes',
    'booking_type',
    'status',
    'rejection_reason',
    'approved_by',
    'approved_at',
    'cancelled_by',
    'cancelled_at',
    'cancellation_reason',
    'google_event_id',
])]
class Booking extends Model
{
    public const TYPE_REGULAR = 'regular';
    public const TYPE_CUSTOM = 'custom';
    public const TYPE_BLOCK = 'block';

    public const STATUS_PENDING = 'pending';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_REJECTED = 'rejected';
    public const STATUS_CANCELLED = 'cancelled';

    public const STANDARD_EQUIPMENT = [
        'Sound System',
        'Mikrofon Wireless',
        'LCD Proyektor & Layar',
        'Kursi Tambahan',
        'Meja Tambahan',
        'Papan Tulis & Spidol',
    ];

    protected function casts(): array
    {
        return [
            'booking_date' => 'date',
            'estimated_participants' => 'integer',
            'equipment' => 'array',
            'approved_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    public static function generateCode(): string
    {
        return 'BK-' . now()->format('ymd') . '-' . strtoupper(Str::random(5));
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function canceller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cancelled_by');
    }

    public function rooms(): BelongsToMany
    {
        return $this->belongsToMany(Room::class, 'booking_room');
    }

    public function logs(): HasMany
    {
        return $this->hasMany(BookingLog::class)->latest();
    }

    public function canBeCancelledBy(User $actor): bool
    {
        if ($actor->canApprove()) {
            return in_array($this->status, [self::STATUS_PENDING, self::STATUS_APPROVED], true);
        }

        if ($this->user_id !== $actor->id) {
            return false;
        }

        if ($this->status === self::STATUS_PENDING) {
            return true;
        }

        // Approved booking can be cancelled by user up to H-1 (strictly before the booking date)
        if ($this->status === self::STATUS_APPROVED) {
            return $this->booking_date->isAfter(today());
        }

        return false;
    }

    public function timeRangeLabel(): string
    {
        return substr($this->start_time, 0, 5) . ' - ' . substr($this->end_time, 0, 5);
    }

    public function whatsappNotificationUrl(): ?string
    {
        $digits = preg_replace('/[^0-9]/', '', $this->contact_wa ?? '');
        if ($digits === '') {
            return null;
        }

        if (str_starts_with($digits, '0')) {
            $digits = '62' . substr($digits, 1);
        }

        $rooms = $this->rooms->pluck('name')->implode(', ');
        $date = $this->booking_date->translatedFormat('d F Y');
        $time = $this->timeRangeLabel();

        $statusText = match ($this->status) {
            self::STATUS_APPROVED => "TELAH DISETUJUI (APPROVED)",
            self::STATUS_REJECTED => "DITOLAK (REJECTED)" . ($this->rejection_reason ? "\nAlasan: {$this->rejection_reason}" : ''),
            self::STATUS_CANCELLED => "DIBATALKAN",
            default => "MENUNGGU PERSETUJUAN (PENDING)",
        };

        $message = "Shalom {$this->contact_name},\n\n"
            . "Informasi pemesanan ruangan Paroki Santa Maria Annuntiata Sidoarjo:\n"
            . "• Kode: {$this->booking_code}\n"
            . "• Acara: {$this->event_name}\n"
            . "• Unit: {$this->kategori} - {$this->nama_unit}\n"
            . "• Ruangan: {$rooms}\n"
            . "• Tanggal: {$date}\n"
            . "• Jam: {$time}\n"
            . "• Status: {$statusText}\n\n"
            . "Terima kasih, Tuhan memberkati.\n— Sekretariat Paroki";

        return 'https://wa.me/' . $digits . '?text=' . rawurlencode($message);
    }

    public function googleCalendarAddUrl(): string
    {
        $this->loadMissing('rooms');
        $date = $this->booking_date->format('Ymd');
        $start = str_replace(':', '', substr($this->start_time, 0, 5)) . '00';
        $end = str_replace(':', '', substr($this->end_time, 0, 5)) . '00';
        $rooms = $this->rooms->pluck('name')->implode(', ');

        $params = [
            'action' => 'TEMPLATE',
            'text' => $this->event_name,
            'dates' => "{$date}T{$start}/{$date}T{$end}",
            'ctz' => 'Asia/Jakarta',
            'location' => $rooms,
            'details' => "Kode: {$this->booking_code}\nUnit: {$this->kategori} - {$this->nama_unit}\nPJ: {$this->contact_name} ({$this->contact_wa})",
        ];

        return 'https://calendar.google.com/calendar/render?' . http_build_query($params);
    }
}
