<?php

namespace App\Support;

use GdImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

/**
 * Stores uploaded images as small as possible.
 *
 * The image is resized to fit $maxSize, then encoded as AVIF (when the server's
 * GD supports it), WebP and — for images without transparency — JPEG. The
 * smallest result wins, and the original file is kept whenever it is already
 * smaller, so an upload never grows (a 102 KB JPEG never becomes a 200 KB AVIF).
 * Non-images (e.g. PDF receipts) are stored unchanged.
 */
class ImageStore
{
    public static function store(UploadedFile $file, string $dir, int $maxSize = 1600, string $disk = 'public'): string
    {
        $original = (string) file_get_contents($file->getRealPath());
        $mime = (string) $file->getMimeType();

        $best = ['bytes' => $original, 'ext' => strtolower($file->guessExtension() ?: $file->getClientOriginalExtension() ?: 'bin')];

        if (in_array($mime, ['image/jpeg', 'image/png', 'image/webp', 'image/avif', 'image/bmp'], true)) {
            try {
                foreach (self::candidates($original, $mime, $maxSize) as $ext => $bytes) {
                    if ($bytes !== '' && strlen($bytes) < strlen($best['bytes'])) {
                        $best = ['bytes' => $bytes, 'ext' => $ext];
                    }
                }
            } catch (Throwable $e) {
                report($e); // fall back to the original file
            }
        }

        $path = trim($dir, '/').'/'.Str::random(40).'.'.$best['ext'];
        Storage::disk($disk)->put($path, $best['bytes']);

        return $path;
    }

    /** @return array<string, string> extension => encoded bytes */
    public static function candidates(string $bytes, string $mime, int $maxSize): array
    {
        if (! function_exists('imagecreatefromstring')) {
            return [];
        }
        $src = @imagecreatefromstring($bytes);
        if (! $src instanceof GdImage) {
            return [];
        }

        if ($mime === 'image/jpeg') {
            $src = self::orient($src, $bytes);
        }
        $img = self::fit($src, $maxSize);
        $opaque = $mime === 'image/jpeg' || ! self::hasAlpha($img);

        $out = [];
        if (function_exists('imageavif') && (imagetypes() & IMG_AVIF)) {
            $out['avif'] = self::capture(fn () => imageavif($img, null, 52, 6));
        }
        if (function_exists('imagewebp')) {
            $out['webp'] = self::capture(fn () => imagewebp($img, null, 78));
        }
        if ($opaque) {
            imageinterlace($img, true);
            $out['jpg'] = self::capture(fn () => imagejpeg($img, null, 80));
        }

        return $out;
    }

    private static function capture(callable $encode): string
    {
        ob_start();
        try {
            $ok = $encode();
        } finally {
            $data = (string) ob_get_clean();
        }

        return $ok ? $data : '';
    }

    private static function fit(GdImage $src, int $max): GdImage
    {
        $w = imagesx($src);
        $h = imagesy($src);
        $scale = min(1, $max / max($w, $h));
        $nw = max(1, (int) round($w * $scale));
        $nh = max(1, (int) round($h * $scale));

        $dst = imagecreatetruecolor($nw, $nh);
        imagealphablending($dst, false);
        imagesavealpha($dst, true);
        imagefill($dst, 0, 0, imagecolorallocatealpha($dst, 0, 0, 0, 127));
        imagecopyresampled($dst, $src, 0, 0, 0, 0, $nw, $nh, $w, $h);

        return $dst;
    }

    /** Samples a grid of pixels: enough to tell a transparent logo from a photo. */
    private static function hasAlpha(GdImage $img): bool
    {
        $w = imagesx($img);
        $h = imagesy($img);
        $step = max(1, (int) floor(min($w, $h) / 24));
        for ($x = 0; $x < $w; $x += $step) {
            for ($y = 0; $y < $h; $y += $step) {
                if (((imagecolorat($img, $x, $y) >> 24) & 0x7F) > 0) {
                    return true;
                }
            }
        }

        return false;
    }

    /** Phone photos carry rotation in EXIF; bake it in before EXIF is dropped. */
    private static function orient(GdImage $img, string $bytes): GdImage
    {
        if (! function_exists('exif_read_data')) {
            return $img;
        }
        $exif = @exif_read_data('data://image/jpeg;base64,'.base64_encode($bytes));
        $angle = match ((int) ($exif['Orientation'] ?? 1)) {
            3 => 180, 6 => -90, 8 => 90, default => 0,
        };

        return $angle ? (imagerotate($img, $angle, 0) ?: $img) : $img;
    }
}
