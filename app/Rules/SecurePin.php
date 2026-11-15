<?php

namespace App\Rules;

use App\Support\Phone;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * A 4- or 6-digit PIN that is not trivially guessable.
 * Staff (admin/manager) must use 6 digits.
 */
class SecurePin implements ValidationRule
{
    public function __construct(private ?string $phone = null, private bool $requireSix = false) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $pin = Phone::asciiDigits((string) $value);

        if (! preg_match('/^\d{4}$|^\d{6}$/', $pin)) {
            $fail(__('ui.pin_rule_length'));

            return;
        }

        if ($this->requireSix && strlen($pin) !== 6) {
            $fail(__('ui.pin_rule_staff_six'));

            return;
        }

        if (self::isWeak($pin, $this->phone)) {
            $fail(__('ui.pin_rule_weak'));
        }
    }

    public static function isWeak(string $pin, ?string $phone = null): bool
    {
        if (count(array_unique(str_split($pin))) === 1) {
            return true; // 0000, 111111
        }

        $asc = '01234567890';
        $desc = '09876543210';
        if (str_contains($asc, $pin) || str_contains($desc, $pin)) {
            return true; // 1234, 654321
        }

        // Repeating pairs/triples: 1212, 121212, 123123
        $len = strlen($pin);
        foreach ([2, 3] as $chunk) {
            if ($len % $chunk === 0 && $len > $chunk && str_repeat(substr($pin, 0, $chunk), intdiv($len, $chunk)) === $pin) {
                return true;
            }
        }

        if (in_array($pin, ['1004', '2580', '0852', '1122', '112233', '0007', '7777', '2000', '2001', '1998', '1999'], true)) {
            return true;
        }

        if ($phone && str_ends_with($phone, $pin)) {
            return true;
        }

        return false;
    }
}
