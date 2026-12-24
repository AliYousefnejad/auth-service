<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Checks the length and control digit of an Iranian national code.
 */
class NationalCode implements ValidationRule
{
    /**
     * Run the validation rule.
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || ! $this->isValid($value)) {
            $fail('This national code is not valid.');
        }
    }

    private function isValid(string $code): bool
    {
        if (preg_match('/^\d{10}$/D', $code) !== 1 || preg_match('/^(\d)\1{9}$/D', $code) === 1) {
            return false;
        }

        $sum = 0;

        for ($position = 0; $position < 9; $position++) {
            $sum += (int) $code[$position] * (10 - $position);
        }

        $remainder = $sum % 11;

        return (int) $code[9] === ($remainder < 2 ? $remainder : 11 - $remainder);
    }
}
