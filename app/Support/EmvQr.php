<?php

namespace App\Support;

use InvalidArgumentException;

/**
 * Bangla QR (EMVCo merchant-presented QR) payloads.
 *
 * The admin uploads the club's QR once; we keep its text payload and, for each
 * top-up, rebuild it as a dynamic QR carrying the amount (tag 54) with a fresh
 * CRC (tag 63), so the payer's app shows the amount already filled in.
 */
final class EmvQr
{
    /** @param array<string, string> $fields tag => value, in payload order */
    private function __construct(private array $fields) {}

    public static function parse(string $payload): self
    {
        $payload = trim($payload);
        if (! self::crcValid($payload)) {
            throw new InvalidArgumentException('Bad QR checksum');
        }
        $fields = self::tlv($payload);
        if (($fields['00'] ?? null) !== '01' || ($fields['53'] ?? null) !== '050') {
            throw new InvalidArgumentException('Not a Bangla QR (BDT) payload');
        }

        return new self($fields);
    }

    public static function isValid(?string $payload): bool
    {
        try {
            self::parse((string) $payload);

            return true;
        } catch (InvalidArgumentException) {
            return false;
        }
    }

    /** @return array<string, string> */
    private static function tlv(string $data): array
    {
        $out = [];
        $i = 0;
        $len = strlen($data);
        while ($i < $len) {
            if ($i + 4 > $len) {
                throw new InvalidArgumentException('Truncated QR');
            }
            $tag = substr($data, $i, 2);
            $n = substr($data, $i + 2, 2);
            if (! ctype_digit($tag) || ! ctype_digit($n) || $i + 4 + (int) $n > $len) {
                throw new InvalidArgumentException('Malformed QR');
            }
            $out[$tag] = substr($data, $i + 4, (int) $n);
            $i += 4 + (int) $n;
        }

        return $out;
    }

    public static function crc16(string $data): string
    {
        $crc = 0xFFFF;
        foreach (str_split($data) as $ch) {
            $crc ^= ord($ch) << 8;
            for ($b = 0; $b < 8; $b++) {
                $crc = ($crc & 0x8000) ? (($crc << 1) ^ 0x1021) : ($crc << 1);
                $crc &= 0xFFFF;
            }
        }

        return sprintf('%04X', $crc);
    }

    private static function crcValid(string $payload): bool
    {
        return strlen($payload) > 8 && substr($payload, -8, 4) === '6304'
            && strtoupper(substr($payload, -4)) === self::crc16(substr($payload, 0, -4));
    }

    public function get(string $tag): ?string
    {
        return $this->fields[$tag] ?? null;
    }

    public function merchantName(): ?string
    {
        return $this->get('59');
    }

    public function city(): ?string
    {
        return $this->get('60');
    }

    /** The account (wallet number) inside the first merchant-account template that has one. */
    public function account(): ?string
    {
        foreach (range(26, 51) as $t) {
            $v = $this->get((string) $t);
            if ($v !== null) {
                try {
                    $sub = self::tlv($v);
                } catch (InvalidArgumentException) {
                    continue;
                }
                if (isset($sub['03'])) {
                    return $sub['03'];
                }
            }
        }

        return null;
    }

    public function amount(): ?string
    {
        return $this->get('54');
    }

    /** A dynamic payload for the given amount (taka), CRC recomputed. */
    public function withAmount(string|float $amount): string
    {
        $fields = $this->fields;
        unset($fields['63']);
        $fields['01'] = '12';
        $value = number_format((float) $amount, 2, '.', '');
        if ((float) $value <= 0) {
            throw new InvalidArgumentException('Amount must be positive');
        }
        $fields['54'] = $value;
        ksort($fields, SORT_STRING); // EMV fields are ordered by tag

        $body = '';
        foreach ($fields as $tag => $v) {
            $body .= $tag.sprintf('%02d', strlen($v)).$v;
        }
        $body .= '6304';

        return $body.self::crc16($body);
    }
}
