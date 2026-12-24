<?php

namespace App\Enums;

enum Permission: string
{
    case ViewUsers = 'users.view';
    case ViewLoginAttempts = 'login_attempts.view';
    case AssignRoles = 'roles.assign';
    case BlockUsers = 'users.block';
    case UpdateKyc = 'kyc.update';
    case ResetTwoFactor = 'two_factor.reset';
}
