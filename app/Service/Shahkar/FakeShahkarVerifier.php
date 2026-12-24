<?php

namespace App\Service\Shahkar;

/**
 * Gives a fixed answer during development.
 */
class FakeShahkarVerifier implements ShahkarVerifier
{
    public function __construct(private bool $answer) {}

    public function matches(string $mobile, #[\SensitiveParameter] string $nationalCode): bool
    {
        if (app()->isProduction()) {
            throw new ShahkarException('Set SHAHKAR_DRIVER to a real provider. The fake driver confirms everyone.');
        }

        return $this->answer;
    }
}
