<?php

namespace App\Enums;

enum PaymentMethod: string
{
    case Cash = 'cash';
    case Bkash = 'bkash';
    case Nagad = 'nagad';
    case Bank = 'bank';

    public function label(): string
    {
        return __('wallet.method_'.$this->value);
    }

    public function isDigital(): bool
    {
        return $this !== self::Cash;
    }

    public static function digital(): array
    {
        return [self::Bkash, self::Nagad, self::Bank];
    }
}
