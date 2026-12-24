<?php

namespace App\Enums;

enum KycLevel: int
{
    case Unverified = 0;
    case Contact = 1;
    case Identity = 2;
    case Full = 3;

    public function label(): string
    {
        return match ($this) {
            self::Unverified => 'Not verified',
            self::Contact => 'Contact details confirmed',
            self::Identity => 'Identity document checked',
            self::Full => 'Identity and address checked',
        };
    }
}
