<?php

namespace Tests\Feature;

use App\Support\Settings;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AutoOgTest extends TestCase
{
    public function test_staff_browser_uploads_the_clubs_own_preview_image(): void
    {
        Storage::fake('public');
        app(Settings::class)->set('brand.name', 'স্ম্যাশ ক্লাব');
        $admin = $this->makeUser('admin');

        // The layout asks the browser to draw one while it's missing.
        $this->actingAs($admin)->get('/home')->assertSee('ogAuto(', false);

        $img = fn () => UploadedFile::fake()->image('og.jpg', 1200, 630);
        $this->actingAs($this->makeUser('member'))->post('/og-auto', ['image' => $img(), 'sig' => og_auto_sig()])->assertForbidden();
        $this->actingAs($admin)->post('/og-auto', ['image' => $img(), 'sig' => str_repeat('a', 32)])->assertNoContent();
        $this->assertNull(setting('brand.og_auto'));                       // a drawing of an old name is ignored

        $this->actingAs($admin)->post('/og-auto', ['image' => $img(), 'sig' => og_auto_sig()])->assertNoContent();
        $path = setting('brand.og_auto');
        Storage::disk('public')->assertExists($path);
        $this->assertStringContainsString($path, og_image_url());
        $this->actingAs($admin)->get('/home')->assertDontSee('ogAuto(', false);

        // Renaming the club asks for a new one.
        app(Settings::class)->set('brand.name', 'নতুন নাম');
        $this->actingAs($admin)->get('/home')->assertSee('ogAuto(', false);
    }

    public function test_chapde_keeps_its_designed_image(): void
    {
        $this->assertStringContainsString('brand/og.jpg', og_image_url());
        $this->actingAs($this->makeUser('admin'))->get('/home')->assertDontSee('ogAuto(', false);
    }
}
