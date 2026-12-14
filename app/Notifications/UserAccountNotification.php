<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class UserAccountNotification extends Notification
{
    use Queueable;

    public function __construct(
        public string $subjectTitle,
        public string $bodyMessage,
        public ?string $actionText = null,
        public ?string $actionUrl = null
    ) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $mail = (new MailMessage)
            ->subject("[Paroki Sanmariann] {$this->subjectTitle}")
            ->greeting("Shalom {$notifiable->name},")
            ->line($this->bodyMessage)
            ->line("Username: {$notifiable->username}")
            ->line("Seksi / Sub-seksi: {$notifiable->kategori} — {$notifiable->nama_unit}");

        if ($this->actionText && $this->actionUrl) {
            $mail->action($this->actionText, $this->actionUrl);
        }

        return $mail->salutation('Terima kasih, Sekretariat Paroki Santa Maria Annuntiata Sidoarjo');
    }
}
