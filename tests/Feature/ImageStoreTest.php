<?php

namespace Tests\Feature;

use App\Support\ImageStore;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ImageStoreTest extends TestCase
{
    private function photo(int $w, int $h, int $quality): string
    {
        $img = imagecreatetruecolor($w, $h);
        for ($x = 0; $x < $w; $x += 4) {
            for ($y = 0; $y < $h; $y += 4) {
                $c = imagecolorallocate($img, ($x * 3 + $y) % 256, ($y * 2) % 256, (int) (128 + 127 * sin($x / 30)));
                imagefilledrectangle($img, $x, $y, $x + 3, $y + 3, $c);
            }
        }
        $path = tempnam(sys_get_temp_dir(), 'img').'.jpg';
        imagejpeg($img, $path, $quality);

        return $path;
    }

    public function test_large_photo_is_resized_and_gets_smaller(): void
    {
        Storage::fake('public');
        $src = $this->photo(3000, 2000, 90);
        $stored = ImageStore::store(new UploadedFile($src, 'photo.jpg', 'image/jpeg', null, true), 'avatars', 400);

        $this->assertLessThan(filesize($src), Storage::disk('public')->size($stored));
        [$w, $h] = getimagesizefromstring(Storage::disk('public')->get($stored));
        $this->assertSame(400, max($w, $h));
    }

    public function test_never_grows_an_already_small_file(): void
    {
        Storage::fake('public');
        $src = $this->photo(120, 80, 30); // tiny, heavily compressed
        $stored = ImageStore::store(new UploadedFile($src, 'tiny.jpg', 'image/jpeg', null, true), 'receipts', 1600);

        $this->assertLessThanOrEqual(filesize($src), Storage::disk('public')->size($stored));
    }

    public function test_transparent_png_keeps_transparency(): void
    {
        Storage::fake('public');
        $img = imagecreatetruecolor(800, 800);
        imagesavealpha($img, true);
        imagefill($img, 0, 0, imagecolorallocatealpha($img, 0, 0, 0, 127));
        imagefilledellipse($img, 400, 400, 500, 500, imagecolorallocate($img, 255, 211, 0));
        $src = tempnam(sys_get_temp_dir(), 'png').'.png';
        imagepng($img, $src, 0); // uncompressed, so re-encoding should win

        $stored = ImageStore::store(new UploadedFile($src, 'logo.png', 'image/png', null, true), 'brand', 512);
        $this->assertStringEndsNotWith('.jpg', $stored); // JPEG would lose the transparency
        $out = imagecreatefromstring(Storage::disk('public')->get($stored));
        $this->assertSame(127, (imagecolorat($out, 2, 2) >> 24) & 0x7F);
    }

    public function test_pdf_receipt_is_stored_unchanged(): void
    {
        Storage::fake('public');
        $src = tempnam(sys_get_temp_dir(), 'pdf');
        file_put_contents($src, "%PDF-1.4\n%test\n");
        $stored = ImageStore::store(new UploadedFile($src, 'r.pdf', 'application/pdf', null, true), 'finance');
        $this->assertSame("%PDF-1.4\n%test\n", Storage::disk('public')->get($stored));
    }
}
