<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class TextByteLimit implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        // MySQL TEXT dibatasi dalam byte, bukan jumlah karakter.
        if (is_string($value) && strlen($value) > 65535) {
            $fail('Ukuran :attribute tidak boleh lebih dari 65.535 byte.');
        }
    }
}
