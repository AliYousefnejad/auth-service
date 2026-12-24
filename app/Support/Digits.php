<?php

namespace App\Support;

class Digits
{
    /**
     * Turn Persian and Arabic digits into English ones.
     */
    public static function toEnglish(string $value): string
    {
        return str_replace(
            ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹', '٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩'],
            [...range('0', '9'), ...range('0', '9')],
            $value,
        );
    }
}
