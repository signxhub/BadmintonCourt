<?php

namespace Tests\Feature;

use App\Domain\Licensing\LicenseClient;
use App\Domain\Licensing\LicenseServer;
use App\Livewire\Developer\Licenses;
use App\Models\License;
use App\Support\Settings;
use App\Support\Tenancy;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

class LicensingTest extends TestCase
{
    private function developer()
    {
        $u = $this->makeUser('admin');
        $u->assignRole('developer');

        return $u;
    }

    public function test_developer_panel_is_only_for_developers(): void
    {
        $this->actingAs($this->makeUser('admin'))->get('/developer')->assertForbidden();
        $this->actingAs($this->developer())->get('/developer')->assertOk();
    }

    public function test_create_club_pay_and_extend(): void
    {
        @unlink(Tenancy::registryPath());
        $dev = $this->developer();
        Livewire::actingAs($dev)->test(Licenses::class)
            ->set('club_name', 'Uttara Smashers')->set('slug', 'uttara')->set('monthly_fee', '1500')
            ->set('admin_name', 'Admin')->set('admin_phone', '01799999992')->call('create');
        $l = License::query()->firstOrFail();
        $this->assertSame(today()->addMonth()->toDateString(), $l->expires_at->toDateString());

        app(LicenseServer::class)->recordPayment($l, '3000', 2, 'bkash', 'TX1', null, $dev);
        $this->assertSame(today()->addMonth()->addMonthsNoOverflow(2)->toDateString(), $l->fresh()->expires_at->toDateString());
        $this->assertDatabaseCount('license_payments', 1);
        @unlink(Tenancy::registryPath());
    }

    public function test_check_endpoint_returns_signed_answer(): void
    {
        $l = app(LicenseServer::class)->create(['club_name' => 'X', 'monthly_fee' => 1000], $this->developer());
        $res = $this->getJson('/api/license/check?key='.$l->key)->assertOk()->json();
        $this->assertSame(LicenseServer::sign($res, $l->secret), $res['sig']);
        $this->assertNotNull($l->fresh()->last_seen_at);
        $this->getJson('/api/license/check?key=CHD-AAAAAAAAAAAAAAAAAAAAAAAA')->assertNotFound();
    }

    private function clientConfigured(License $l): void
    {
        config(['chapde.license' => ['url' => 'https://server.test', 'key' => $l->key, 'secret' => $l->secret]]);
        Http::fake(['server.test/*' => fn ($req) => Http::response(app(LicenseServer::class)->check($l->key, '1.1.1.1'))]);
    }

    public function test_rented_copy_runs_while_paid_and_locks_when_expired(): void
    {
        $l = app(LicenseServer::class)->create(['club_name' => 'X', 'monthly_fee' => 1000], $this->developer());
        $this->clientConfigured($l);
        $member = $this->makeUser();

        $this->actingAs($member)->get('/home')->assertOk();

        $l->forceFill(['expires_at' => today()->subDay()])->save();
        app(LicenseClient::class)->refresh();
        $this->actingAs($member)->get('/home')->assertRedirect(route('license.locked'));
        $this->get(route('license.locked'))->assertOk()->assertSee(__('developer.locked_title'));

        // Payment on the server → recheck unlocks.
        app(LicenseServer::class)->recordPayment($l->fresh(), '1000', 1, 'bkash', null, null, $this->developer());
        $this->post(route('license.locked'))->assertRedirect('/');
        $this->actingAs($member)->get('/home')->assertOk();
    }

    public function test_forged_answer_is_ignored_and_offline_does_not_extend(): void
    {
        $l = app(LicenseServer::class)->create(['club_name' => 'X', 'monthly_fee' => 1000], $this->developer());
        config(['chapde.license' => ['url' => 'https://server.test', 'key' => $l->key, 'secret' => $l->secret]]);
        app(Settings::class)->set('license.status', 'active');
        app(Settings::class)->set('license.expires_at', today()->subDay()->toDateString());

        Http::fake(['server.test/*' => Http::response(['key' => $l->key, 'status' => 'active', 'expires_at' => '2099-01-01', 'server_time' => now()->toIso8601String(), 'contact' => '', 'sig' => 'forged'])]);
        $this->assertFalse(app(LicenseClient::class)->refresh());
        $this->assertFalse(app(LicenseClient::class)->allowed());

        Http::fake(['server.test/*' => Http::response(null, 500)]);
        $this->assertFalse(app(LicenseClient::class)->allowed());
    }

    public function test_own_install_without_key_is_never_limited(): void
    {
        $this->assertTrue(app(LicenseClient::class)->allowed());
        $this->actingAs($this->makeUser())->get('/home')->assertOk();
    }
}
