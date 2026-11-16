<?php

use App\Support\Money;
use App\Support\Settings;
use App\Support\Tenancy;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;

if (! function_exists('setting')) {
    function setting(string $key, mixed $default = null): mixed
    {
        return app(Settings::class)->get($key, $default);
    }
}

if (! function_exists('bn_digits')) {
    /** Convert ASCII digits to Bangla digits when the UI locale is Bangla. */
    function bn_digits(string|int|float|null $value): string
    {
        $value = (string) $value;
        if (app()->getLocale() !== 'bn') {
            return $value;
        }

        return strtr($value, ['0' => '০', '1' => '১', '2' => '২', '3' => '৩', '4' => '৪', '5' => '৫', '6' => '৬', '7' => '৭', '8' => '৮', '9' => '৯']);
    }
}

if (! function_exists('taka')) {
    function taka(string|int|float|null $amount, int $decimals = 0): string
    {
        $v = (float) $amount;

        return ($v < 0 ? '-' : '').'৳'.bn_digits(number_format(abs($v), $decimals));
    }
}

if (! function_exists('brand_name')) {
    function brand_name(): string
    {
        // HQ root: the product's own name; clubs: their own name.
        if (Tenancy::hq() && ! Tenancy::current()) {
            return (string) setting('site.name', 'CourtPilot');
        }

        return (string) setting('brand.name', 'ChapDe');
    }
}

if (! function_exists('public_url')) {
    /** URL of a file on the public disk – each club folder has its own (storage/t/<club>/…). */
    function public_url(string $path): string
    {
        return Storage::disk('public')->url($path);
    }
}

if (! function_exists('og_auto_sig')) {
    /** What the automatic link-preview image depends on – it is redrawn when this changes. */
    function og_auto_sig(): string
    {
        return md5(implode('|', ['og1', brand_name(), (string) setting('brand.logo'), (string) setting('brand.logo_version'), (string) setting('brand.tagline'), url('/')]));
    }
}

if (! function_exists('og_image_url')) {
    /**
     * The link-preview image: the product's own on the HQ root; else an uploaded
     * one; else the club's automatic one (its name and logo); ChapDe keeps its
     * designed image; any other club waits for its automatic one with the product's.
     */
    function og_image_url(): string
    {
        if (Tenancy::hq() && ! Tenancy::current()) {
            return asset('brand/og-site.jpg').'?v=2';
        }
        if ($custom = setting('brand.og_image')) {
            return public_url($custom).'?v='.setting('brand.og_version', 1);
        }
        if ($auto = setting('brand.og_auto')) {
            return public_url($auto);
        }

        return brand_name() === 'ChapDe' ? asset('brand/og.jpg').'?v=5' : asset('brand/og-site.jpg').'?v=2';
    }
}

if (! function_exists('brand_logo_url')) {
    function brand_logo_url(): ?string
    {
        $path = setting('brand.logo');

        return $path ? public_url($path).'?v='.setting('brand.logo_version', 1) : null;
    }
}

if (! function_exists('ago')) {
    function ago(?DateTimeInterface $date): string
    {
        return $date ? bn_digits(Carbon::instance($date)->diffForHumans()) : '';
    }
}

if (! function_exists('bcmul_safe')) {
    /** Multiply a money string by an integer without floats. */
    function bcmul_safe(string|int|float $amount, int $times): string
    {
        return Money::fromPaisa(Money::toPaisa((string) $amount) * $times);
    }
}

if (! function_exists('feed_url')) {
    /** Public URL of a live-feed file (each club in a folder has its own feed folder). */
    function feed_url(string $file): string
    {
        return rtrim((string) (config('chapde.feed_url') ?: asset('feed')), '/').'/'.ltrim($file, '/');
    }
}
