<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class FrSiren implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $s = preg_replace('/\D+/', '', (string) $value);
        if (strlen($s) !== 9) {
            $fail('The :attribute must be 9 digits.');
            return;
        }
        if (! $this->luhn($s)) {
            $fail('The :attribute is invalid.');
        }
    }

    private function luhn(string $digits): bool
    {
        $sum = 0; $alt = false;
        for ($i = strlen($digits) - 1; $i >= 0; $i--) {
            $n = intval($digits[$i]);
            if ($alt) { $n *= 2; if ($n > 9) $n -= 9; }
            $sum += $n; $alt = ! $alt;
        }
        return $sum % 10 === 0;
    }
}

