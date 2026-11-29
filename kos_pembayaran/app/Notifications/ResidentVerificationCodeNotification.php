<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ResidentVerificationCodeNotification extends Notification
{
    use Queueable;

    public function __construct(public readonly string $code)
    {
    }

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Kode verifikasi akun KosKu')
            ->greeting('Halo, '.$notifiable->name)
            ->line('Kode verifikasi akun KosKu Anda:')
            ->line($this->code)
            ->line('Kode ini berlaku selama 10 menit.')
            ->line('Jangan bagikan kode ini kepada siapa pun.');
    }
}
