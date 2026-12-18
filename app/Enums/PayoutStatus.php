<?php

namespace App\Enums;

enum PayoutStatus: string
{
    case Queued = 'queued';
    case Processing = 'processing';
    case Transferred = 'transferred';
    case Failed = 'failed';

    public function label(): string
    {
        return match ($this) {
            self::Queued => 'Antre',
            self::Processing => 'Diproses',
            self::Transferred => 'Sudah ditransfer',
            self::Failed => 'Gagal',
        };
    }

    /** @return array<self> */
    public function allowedNext(): array
    {
        return match ($this) {
            self::Queued => [self::Processing, self::Transferred, self::Failed],
            self::Processing => [self::Transferred, self::Failed],
            self::Failed => [self::Queued],
            self::Transferred => [],
        };
    }

    public function canTransitionTo(self $to): bool
    {
        return in_array($to, $this->allowedNext(), true);
    }
}
