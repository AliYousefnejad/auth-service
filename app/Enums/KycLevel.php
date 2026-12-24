<?php

namespace App\Enums;

enum KycLevel: int
{
    case Unverified = 0;
    case Shahkar = 1;
    case Identity = 2;
    case Full = 3;

    public function label(): string
    {
        return match ($this) {
            self::Unverified => 'Not verified',
            self::Shahkar => 'Phone and national code matched',
            self::Identity => 'Identity document checked',
            self::Full => 'Identity and address checked',
        };
    }
}
