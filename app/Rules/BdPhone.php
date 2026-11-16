<?php

namespace App\Rules;

use App\Support\Phone;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/** An 11-digit Bangladeshi mobile number (01XXXXXXXXX), Bangla or English digits. */
class BdPhone implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! Phone::isValid(Phone::normalize((string) $value))) {
            $fail(__('ui.phone_invalid'));
        }
    }
}
