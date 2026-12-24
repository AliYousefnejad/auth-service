<?php

namespace App\Enums;

enum OtpPurpose: string
{
    case Login = 'login';
    case VerifyPhone = 'verify_phone';
    case ResetPassword = 'reset_password';
}
