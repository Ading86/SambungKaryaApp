<?php

namespace App\Enums;

enum UserRole: string
{
    case SuperAdmin = 'super_admin';
    case Umkm = 'umkm';
    case Talent = 'talent';

    public function label(): string
    {
        return match ($this) {
            self::SuperAdmin => 'Super Admin',
            self::Umkm => 'UMKM',
            self::Talent => 'Kreator',
        };
    }
}
