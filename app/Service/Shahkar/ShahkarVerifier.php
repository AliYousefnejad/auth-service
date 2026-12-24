<?php

namespace App\Service\Shahkar;

interface ShahkarVerifier
{
    /**
     * Whether the mobile number is registered to the person with this national code.
     *
     * @param  string  $mobile  Local format, such as 09121234567
     *
     * @throws ShahkarException when the service gives no clear answer
     */
    public function matches(string $mobile, #[\SensitiveParameter] string $nationalCode): bool;
}
