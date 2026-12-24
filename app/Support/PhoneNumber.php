<?php

namespace App\Support;

class PhoneNumber
{
    /**
     * The international format, such as +491701234567.
     */
    public const PATTERN = '/^\+[1-9]\d{7,14}$/D';

    /**
     * Remove formatting characters and turn a leading "00" into "+".
     */
    public static function normalize(string $phone): string
    {
        $phone = preg_replace('/[\s().-]+/', '', $phone) ?? '';

        return preg_replace('/^00/', '+', $phone) ?? '';
    }
}
