<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class Bic implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $v = strtoupper(trim((string) $value));
        if (!preg_match('/^[A-Z0-9]{8}([A-Z0-9]{3})?$/', $v)) {
            $fail('The :attribute format is invalid.');
        }
    }
}

