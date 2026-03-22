<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Validate Italian VAT number (Partita IVA) — 11 digits with checksum.
 */
class ItVatNumber implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $s = preg_replace('/[^0-9]/', '', (string) $value ?? '');
        if (strlen($s) !== 11) {
            $fail(__('validation.custom.it_vat.invalid'));
            return;
        }
        // Compute checksum: odd positions (1-indexed) simple sum; even positions doubled (subtract 9 if >9)
        $sum = 0;
        for ($i = 0; $i < 10; $i++) {
            $d = (int) $s[$i];
            if ((($i + 1) % 2) === 1) { // odd position
                $sum += $d;
            } else {
                $x = $d * 2;
                if ($x > 9) $x -= 9;
                $sum += $x;
            }
        }
        $check = (10 - ($sum % 10)) % 10;
        $valid = $check === (int) $s[10];
        if (! $valid) {
            $fail(__('validation.custom.it_vat.invalid'));
        }
    }
}

