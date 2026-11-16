<?php

namespace Tests\Feature;

use App\Models\TopupRequest;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PrivateFilesTest extends TestCase
{
    public function test_receipts_are_private_and_only_shown_to_the_sender_and_staff(): void
    {
        Storage::fake('local');
        Storage::fake('public');
        $owner = $this->makeUser('member');
        Storage::disk('local')->put('receipts/r.jpg', 'img');
        $r = TopupRequest::query()->create(['user_id' => $owner->id, 'amount' => 100, 'method' => 'bkash', 'trx_id' => 'T1', 'receipt_path' => 'receipts/r.jpg']);
        $url = route('files.receipt', ['topup', $r->id]);

        $this->get($url)->assertRedirect();                                    // guests sign in first
        $this->actingAs($this->makeUser('member'))->get($url)->assertNotFound();
        $this->actingAs($owner)->get($url)->assertOk()->assertHeader('Cache-Control', 'no-store, private');
        $this->actingAs($this->makeUser('admin'))->get($url)->assertOk();
        Storage::disk('public')->assertMissing('receipts/r.jpg');
    }

    public function test_browser_files_never_become_the_previous_page(): void
    {
        $this->get('/sw.js')->assertOk();
        $this->get('/manifest.webmanifest')->assertOk();
        $this->assertNull(session('_previous.url'));
        $this->assertStringEndsWith('/home', back_url());
    }
}
