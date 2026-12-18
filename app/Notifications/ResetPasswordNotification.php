<?php

namespace App\Notifications;

use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Notifications\Messages\MailMessage;
use RuntimeException;

class ResetPasswordNotification extends ResetPassword
{
    protected function resetUrl($notifiable): string
    {
        $baseUrl = rtrim((string) config('app.url'), '/');
        $base = parse_url($baseUrl);
        if (! $base || ! isset($base['scheme'], $base['host']) || ! in_array($base['scheme'], ['http', 'https'], true)) {
            throw new RuntimeException('APP_URL must be an absolute HTTP(S) URL to generate password reset links.');
        }

        $path = route('password.reset', [
            'token' => $this->token,
            'email' => $notifiable->getEmailForPasswordReset(),
        ], false);

        return $baseUrl.'/'.ltrim($path, '/');
    }

    public function toMail($notifiable): MailMessage
    {
        $minutes = config('auth.passwords.'.config('auth.defaults.passwords').'.expire');

        return (new MailMessage)->subject('Buat kata sandi baru · SambungKarya')
            ->view('emails.reset', ['url' => $this->resetUrl($notifiable), 'minutes' => $minutes, 'name' => $notifiable->name]);
    }
}
