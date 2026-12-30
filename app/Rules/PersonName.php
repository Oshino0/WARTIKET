<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/** Nama orang: minimal dua huruf, tanpa angka atau simbol aneh. */
class PersonName implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || ! preg_match('/^[\p{L}\p{M} .,\'’-]+$/u', $value) || preg_match_all('/\p{L}/u', $value) < 2) {
            $fail('Isi nama dengan huruf, minimal 2 huruf.');
        }
    }
}
