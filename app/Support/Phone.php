<?php

namespace App\Support;

class Phone
{
    /** Normalise Bangladeshi mobile numbers to the 11-digit 01XXXXXXXXX form. */
    public static function normalize(?string $input): string
    {
        $digits = preg_replace('/\D+/', '', self::asciiDigits((string) $input));

        if (str_starts_with($digits, '880')) {
            $digits = substr($digits, 2);
        } elseif (str_starts_with($digits, '88')) {
            $digits = substr($digits, 2);
        }

        return $digits;
    }

    public static function isValid(string $normalized): bool
    {
        return (bool) preg_match('/^01[3-9]\d{8}$/', $normalized);
    }

    /** Accept Bangla digits typed on a Bangla keyboard. */
    public static function asciiDigits(string $value): string
    {
        return strtr($value, ['০' => '0', '১' => '1', '২' => '2', '৩' => '3', '৪' => '4', '৫' => '5', '৬' => '6', '৭' => '7', '৮' => '8', '৯' => '9']);
    }
}
