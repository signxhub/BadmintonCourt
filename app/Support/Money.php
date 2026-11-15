<?php

namespace App\Support;

/** Integer-paisa arithmetic so money never touches floating point maths. */
final class Money
{
    public static function toPaisa(string|int|float|null $amount): int
    {
        $s = trim((string) ($amount ?? '0'));
        $neg = str_starts_with($s, '-');
        $s = ltrim($s, '-+');
        [$int, $frac] = array_pad(explode('.', $s, 2), 2, '0');
        $frac = substr(str_pad(preg_replace('/\D/', '', $frac), 2, '0'), 0, 2);
        $value = ((int) preg_replace('/\D/', '', $int ?: '0')) * 100 + (int) $frac;

        return $neg ? -$value : $value;
    }

    public static function fromPaisa(int $paisa): string
    {
        $sign = $paisa < 0 ? '-' : '';
        $paisa = abs($paisa);

        return $sign.intdiv($paisa, 100).'.'.str_pad((string) ($paisa % 100), 2, '0', STR_PAD_LEFT);
    }

    /** DB SUM() results can come back as floats (SQLite); round to the nearest paisa. */
    public static function sumToPaisa(mixed $sum): int
    {
        return (int) round(((float) ($sum ?? 0)) * 100);
    }
}
