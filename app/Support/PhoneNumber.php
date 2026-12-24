<?php

namespace App\Support;

class PhoneNumber
{
    /**
     * The international format, such as +989121234567.
     */
    public const PATTERN = '/^\+[1-9]\d{7,14}$/D';

    /**
     * Turn the common ways to write a number into the international format.
     * Iranian mobile numbers may start with 09.
     */
    public static function normalize(string $phone): string
    {
        $phone = preg_replace('/[\s().-]+/', '', Digits::toEnglish($phone)) ?? '';

        return preg_replace(['/^00/', '/^0(9\d{9})$/D'], ['+', '+98$1'], $phone) ?? '';
    }

    /**
     * Get the local form of an Iranian mobile number, such as 09121234567, or null for other numbers.
     */
    public static function toIranianMobile(string $phone): ?string
    {
        return preg_match('/^\+98(9\d{9})$/D', $phone, $matches) === 1 ? '0'.$matches[1] : null;
    }
}
