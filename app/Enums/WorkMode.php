<?php

namespace App\Enums;

enum WorkMode: string
{
    case Onsite = 'onsite';
    case Remote = 'remote';
    case Hybrid = 'hybrid';

    public function label(): string
    {
        return match ($this) {
            self::Onsite => 'Di lokasi',
            self::Remote => 'Jarak jauh',
            self::Hybrid => 'Campuran',
        };
    }
}
