<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ResetPasswordNotification extends Notification
{
    use Queueable;

    public function __construct(
        public string $token
    ) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $url = url(route('password.reset', [
            'token' => $this->token,
            'email' => $notifiable->getEmailForPasswordReset(),
        ], false));

        $expireMinutes = config('auth.passwords.' . config('auth.defaults.passwords') . '.expire', 60);

        return (new MailMessage)
            ->subject('[Paroki SanMariAnn] Permintaan Reset Password')
            ->greeting("Shalom {$notifiable->name},")
            ->line('Kami menerima permintaan untuk mengatur ulang (reset) password akun Anda di Sistem Pemesanan Ruangan Paroki Santa Maria Annuntiata Sidoarjo.')
            ->action('Atur Ulang Password', $url)
            ->line("Tautan reset password ini akan kedaluwarsa dalam {$expireMinutes} menit.")
            ->line('Jika Anda tidak merasa meminta reset password, abaikan email ini.')
            ->salutation('Terima kasih, Sekretariat Paroki Santa Maria Annuntiata Sidoarjo');
    }
}
