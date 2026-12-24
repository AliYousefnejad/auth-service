<?php

namespace App\Enums;

enum LoginStatus: string
{
    case Succeeded = 'succeeded';
    case Failed = 'failed';
    case Blocked = 'blocked';

    public function label(): string
    {
        return ucfirst($this->value);
    }
}
