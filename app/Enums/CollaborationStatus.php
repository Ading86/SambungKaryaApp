<?php

namespace App\Enums;

enum CollaborationStatus: string
{
    case AwaitingPayment = 'awaiting_payment';
    case Active = 'active';
    case Submitted = 'submitted';
    case RevisionRequested = 'revision_requested';
    case Completed = 'completed';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::AwaitingPayment => 'Menunggu pembayaran',
            self::Active => 'Sedang dikerjakan',
            self::Submitted => 'Hasil dikirim',
            self::RevisionRequested => 'Perlu revisi',
            self::Completed => 'Selesai',
            self::Cancelled => 'Dibatalkan',
        };
    }

    /** @return array<self> */
    public function allowedNext(): array
    {
        return match ($this) {
            self::AwaitingPayment => [self::Active, self::Cancelled],
            self::Active => [self::Submitted, self::Cancelled],
            self::Submitted => [self::RevisionRequested, self::Completed, self::Cancelled],
            self::RevisionRequested => [self::Submitted, self::Cancelled],
            self::Completed => [],
            self::Cancelled => [self::AwaitingPayment], // dipakai ulang bila slot dipilih lagi
        };
    }

    public function canTransitionTo(self $to): bool
    {
        return in_array($to, $this->allowedNext(), true);
    }
}
