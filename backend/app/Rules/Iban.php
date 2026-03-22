<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class Iban implements ValidationRule
{
    public function __construct(private readonly ?string $country = null) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $v = strtoupper(preg_replace('/\s+/', '', (string) $value));
        if ($this->country && !str_starts_with($v, $this->country)) {
            $fail('The :attribute must start with '.$this->country.'.');
            return;
        }
        // Basic IBAN check: length between 15 and 34 and alphanum
        if (!preg_match('/^[A-Z0-9]{15,34}$/', $v)) {
            $fail('The :attribute format is invalid.');
            return;
        }
    }
}

