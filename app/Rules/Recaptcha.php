<?php

namespace App\Rules;

use App\Service\Auth\RecaptchaVerifier;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class Recaptcha implements ValidationRule
{
    /**
     * Run the validation rule.
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || ! app(RecaptchaVerifier::class)->verify($value)) {
            $fail('We could not confirm that you are human. Please try the captcha again.');
        }
    }
}
