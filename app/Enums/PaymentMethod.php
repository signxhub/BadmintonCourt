<?php

namespace App\Enums;

use App\Support\EmvQr;

enum PaymentMethod: string
{
    case Cash = 'cash';
    case Bkash = 'bkash';
    case Nagad = 'nagad';
    case Bank = 'bank'; // no longer offered; kept for old records
    case BanglaQr = 'bangla_qr';

    public function label(): string
    {
        return __('wallet.method_'.$this->value);
    }

    public function isDigital(): bool
    {
        return $this !== self::Cash;
    }

    /** What a member can pick when topping up (Bangla QR only once the admin uploaded one). */
    public static function forTopup(): array
    {
        return array_values(array_filter([self::Cash, self::Bkash, self::Nagad, self::BanglaQr],
            fn ($m) => $m !== self::BanglaQr || EmvQr::isValid(setting('payment.bangla_qr'))));
    }

    public static function digital(): array
    {
        return [self::Bkash, self::Nagad, self::BanglaQr];
    }
}
