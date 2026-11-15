<?php

namespace Tests\Feature;

use App\Livewire\Auth\ConfirmPin;
use Livewire\Livewire;
use Tests\TestCase;

class SecurityTest extends TestCase
{
    public function test_security_headers_are_sent(): void
    {
        $res = $this->get('/login');
        $res->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $res->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertStringContainsString("frame-ancestors 'self'", $res->headers->get('Content-Security-Policy'));
        $this->assertStringContainsString("object-src 'none'", $res->headers->get('Content-Security-Policy'));
    }

    public function test_money_pages_ask_for_the_pin_again(): void
    {
        $admin = $this->makeUser('admin');
        $this->flushSession();
        $this->actingAs($admin)->get('/admin/finance')->assertRedirect(route('pin.confirm'));

        Livewire::actingAs($admin)->test(ConfirmPin::class)->set('pin', '0000')->call('confirm')->assertHasErrors('pin');
        Livewire::actingAs($admin)->test(ConfirmPin::class)->set('pin', '739152')->call('confirm')->assertRedirect();
        $this->actingAs($admin)->get('/admin/finance')->assertOk();
    }

    public function test_pin_confirmation_is_rate_limited(): void
    {
        $admin = $this->makeUser('admin');
        foreach (range(1, 5) as $_) {
            Livewire::actingAs($admin)->test(ConfirmPin::class)->set('pin', '0000')->call('confirm');
        }
        Livewire::actingAs($admin)->test(ConfirmPin::class)->set('pin', '739152')->call('confirm')
            ->assertHasErrors('pin')->assertNoRedirect();
    }
}
