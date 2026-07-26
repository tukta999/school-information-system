<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class ValidThaiCitizenId implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || ! preg_match('/^\d{13}$/', $value)) {
            return;
        }

        $sum = 0;

        for ($index = 0; $index < 12; $index++) {
            $sum += ((int) $value[$index]) * (13 - $index);
        }

        $checkDigit = (11 - ($sum % 11)) % 10;

        if ((int) $value[12] !== $checkDigit) {
            $fail('เลขประจำตัวประชาชนไม่ถูกต้อง');
        }
    }
}
