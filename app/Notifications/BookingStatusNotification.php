<?php

namespace App\Notifications;

use App\Models\Booking;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class BookingStatusNotification extends Notification
{
    use Queueable;

    public function __construct(
        public Booking $booking,
        public string $headline,
        public string $bodyMessage
    ) {
        $this->booking->loadMissing('rooms');
    }

    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $rooms = $this->booking->rooms->pluck('name')->implode(', ');

        return (new MailMessage)
            ->subject("[Paroki Sanmariann] {$this->headline} — {$this->booking->booking_code}")
            ->greeting("Shalom {$notifiable->name},")
            ->line($this->bodyMessage)
            ->line("Kode Booking: {$this->booking->booking_code}")
            ->line("Acara: {$this->booking->event_name}")
            ->line("Ruangan: {$rooms}")
            ->line("Tanggal: {$this->booking->booking_date->format('d/m/Y')} ({$this->booking->timeRangeLabel()})")
            ->action('Lihat Detail Pemesanan', route('bookings.my'))
            ->salutation('Terima kasih, Sekretariat Paroki Santa Maria Annuntiata Sidoarjo');
    }

    public function toArray(object $notifiable): array
    {
        return [
            'booking_id' => $this->booking->id,
            'booking_code' => $this->booking->booking_code,
            'status' => $this->booking->status,
            'headline' => $this->headline,
            'message' => $this->bodyMessage,
            'booking_date' => $this->booking->booking_date->toDateString(),
            'time_range' => $this->booking->timeRangeLabel(),
        ];
    }
}
