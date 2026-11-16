<?php

namespace App\Support;

use function Livewire\on;

/**
 * Every phone-number field anywhere (site, clubs, panels) is kept as 11 English
 * digits however it was typed (Bangla digits, spaces, +88…), and folder links
 * never carry spaces. The browser does the same while typing (resources/js/fx.js).
 */
final class InputNormalizer
{
    public const PHONE_FIELDS = ['phone', 'newPhone', 'guestPhone', 'sender', 'admin_phone', 'contact_phone', 'whatsapp', 'pay_bkash', 'pay_nagad', 'demo_phone'];

    public static function register(): void
    {
        on('update', function ($component, $path, $value) {
            if (! is_string($value) || str_contains($path, '.')) {
                return;
            }
            if (in_array($path, self::PHONE_FIELDS, true)) {
                return fn () => $component->{$path} = substr(Phone::normalize($value), 0, 11);
            }
            if ($path === 'slug') {
                return fn () => $component->{$path} = self::slug($value);
            }
        });
    }

    public static function slug(string $value): string
    {
        $s = (string) preg_replace('/\s+/', '-', strtolower(trim($value)));

        return (string) preg_replace(['/[^a-z0-9-]/', '/-{2,}/'], ['', '-'], $s);
    }
}
