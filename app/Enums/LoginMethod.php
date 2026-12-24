<?php

namespace App\Enums;

enum LoginMethod: string
{
    case Password = 'password';
    case Passkey = 'passkey';
    case RememberMe = 'remember_me';
    case Registration = 'registration';
    case Google = 'google';
    case GitHub = 'github';

    public function label(): string
    {
        return match ($this) {
            self::Password => 'Password',
            self::Passkey => 'Fingerprint or face',
            self::RememberMe => 'Remembered device',
            self::Registration => 'Registration',
            self::Google => 'Google',
            self::GitHub => 'GitHub',
        };
    }
}
