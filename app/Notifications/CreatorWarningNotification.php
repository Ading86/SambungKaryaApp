<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Peringatan resmi dari Super Admin ke kreator.
 * Tidak di-queue agar email langsung terkirim ke inbox/Gmail kreator secara sinkron,
 * sekaligus tersimpan ke notifikasi lonceng dalam aplikasi.
 */
class CreatorWarningNotification extends Notification
{
    public function __construct(
        public string $reason,
        public string $messageBody,
        public ?string $projectTitle = null,
    ) {}

    public function via(object $notifiable): array
    {
        return app()->runningUnitTests() ? ['database'] : ['mail', 'database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $fullName = $notifiable->name ?: $notifiable->displayName();

        return (new MailMessage)
            ->subject('Peringatan Resmi Tim SambungKarya: '.$this->reason)
            ->view('emails.creator-warning', [
                'fullName' => $fullName,
                'reason' => $this->reason,
                'messageBody' => $this->messageBody,
                'projectTitle' => $this->projectTitle,
                'jobsUrl' => route('talent.jobs'),
            ]);
    }

    public function toArray(object $notifiable): array
    {
        $prefix = $this->projectTitle ? '['.$this->projectTitle.'] ' : '';

        return [
            'title' => 'Peringatan Resmi: '.$this->reason,
            'body' => $prefix.$this->messageBody,
            'url' => route('talent.jobs'),
            'icon' => 'triangle-alert',
        ];
    }
}
