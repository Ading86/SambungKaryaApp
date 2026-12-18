<?php

namespace App\Enums;

enum ApplicationStatus: string
{
    case Submitted = 'submitted';
    case Shortlisted = 'shortlisted';
    case Accepted = 'accepted';
    case Rejected = 'rejected';
    case Withdrawn = 'withdrawn';

    public function label(): string
    {
        return match ($this) {
            self::Submitted => 'Dikirim',
            self::Shortlisted => 'Dipertimbangkan',
            self::Accepted => 'Diterima',
            self::Rejected => 'Ditolak',
            self::Withdrawn => 'Ditarik',
        };
    }

    /** @return array<self> */
    public function allowedNext(): array
    {
        return match ($this) {
            self::Submitted => [self::Shortlisted, self::Accepted, self::Rejected, self::Withdrawn],
            self::Shortlisted => [self::Accepted, self::Rejected, self::Withdrawn],
            self::Accepted => [self::Shortlisted, self::Rejected], // dilepas (unpaid -> shortlisted; refund/wanprestasi -> rejected)
            self::Rejected, self::Withdrawn => [],
        };
    }

    public function canTransitionTo(self $to): bool
    {
        return in_array($to, $this->allowedNext(), true);
    }
}
