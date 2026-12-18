<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class VerifyEmailOtpNotification extends Notification
{
    public function __construct(
        public string $code,
        public int $expiresMinutes = 5,
    ) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Kode OTP Verifikasi Email · SambungKarya')
            ->view('emails.verify-otp', [
                'code' => $this->code,
                'name' => $notifiable->name,
                'expiresMinutes' => $this->expiresMinutes,
            ]);
    }
}
