<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class FrVat implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $v = strtoupper(trim((string) $value));
        if (!preg_match('/^FR[0-9A-Z]{2}[0-9]{9}$/', $v)) {
            $fail('The :attribute format is invalid.');
        }
    }
}

