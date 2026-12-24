<?php

namespace App\Enums;

enum SocialProvider: string
{
    case Google = 'google';
    case GitHub = 'github';

    public function label(): string
    {
        return $this->name;
    }

    public function isConfigured(): bool
    {
        return filled(config("services.{$this->value}.client_id"));
    }

    /**
     * @return list<self>
     */
    public static function configured(): array
    {
        return array_values(array_filter(self::cases(), fn (self $provider): bool => $provider->isConfigured()));
    }
}
