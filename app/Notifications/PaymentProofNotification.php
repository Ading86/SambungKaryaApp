<?php

namespace App\Notifications;

use App\Models\User;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Storage;

/**
 * Mengirim bukti pembayaran payout (ke talenta) atau refund (ke UMKM) secara sinkron ke email/Gmail penerima.
 */
class PaymentProofNotification extends Notification
{
    public function __construct(
        public string $kind,
        public string $projectTitle,
        public int $amount,
        public ?string $proofPath,
        public ?string $detailNote = null,
        public ?string $invoiceNo = null,
        public ?string $actionUrl = null,
    ) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $isPayout = $this->kind === 'payout';
        $subject = ($isPayout ? 'Bukti Transfer Payout' : 'Bukti Transfer Refund')
            .' · '.$this->projectTitle.' · SambungKarya';

        $hasAttachment = filled($this->proofPath) && Storage::disk('local')->exists($this->proofPath);

        $mail = (new MailMessage)
            ->subject($subject)
            ->view('emails.payment-proof', [
                'fullName' => $notifiable->name ?: $notifiable->displayName(),
                'kind' => $this->kind,
                'projectTitle' => $this->projectTitle,
                'amountFormatted' => rupiah($this->amount),
                'detailNote' => $this->detailNote,
                'invoiceNo' => $this->invoiceNo,
                'actionUrl' => $this->actionUrl,
                'hasAttachment' => $hasAttachment,
            ]);

        if ($hasAttachment) {
            $ext = pathinfo((string) $this->proofPath, PATHINFO_EXTENSION) ?: 'bin';
            $filename = ($isPayout ? 'bukti-payout' : 'bukti-refund').'.'.$ext;
            $mail->attach(Storage::disk('local')->path((string) $this->proofPath), [
                'as' => $filename,
            ]);
        }

        return $mail;
    }

    public static function sendSafely(?User $recipient, self $notification): ?string
    {
        if (! $recipient || ! filled($recipient->email)) {
            return 'Alamat email penerima tidak tersedia.';
        }

        try {
            $recipient->notify($notification);
        } catch (\Throwable $e) {
            report($e);

            return $e->getMessage();
        }

        return null;
    }
}
