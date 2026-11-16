<?php

namespace Tests\Feature;

use App\Domain\Licensing\HqSplit;
use App\Livewire\Developer\Licenses;
use App\Livewire\Site\OrderForm;
use App\Models\License;
use App\Models\LicensePayment;
use App\Models\Order;
use App\Models\User;
use App\Support\Settings;
use App\Support\Tenancy;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class HqSiteTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        @unlink(Tenancy::registryPath());
    }

    protected function tearDown(): void
    {
        @unlink(Tenancy::registryPath());
        parent::tearDown();
    }

    /** Switch this (original) install into HQ mode the way the deploy does. */
    private function enterHq(): void
    {
        config(['chapde.hq' => true, 'chapde.landlord_prefix' => 'hq_']);
        DB::connection()->setTablePrefix('hq_');
        app()->forgetInstance(Settings::class);
        app()->singleton(Settings::class);
        app(PermissionRegistrar::class)->clearPermissionsCollection();
        Artisan::call('migrate', ['--force' => true]);
        Artisan::call('db:seed', ['--force' => true]);
    }

    public function test_split_keeps_the_original_club_in_place_and_copies_developers_and_licences(): void
    {
        // The original install: a member, a developer and a rented club's licence.
        $member = $this->makeUser('member', ['phone' => '01811111111']);
        $dev = $this->makeUser('admin', ['phone' => '01711111111']);
        $dev->assignRole('developer');
        $rented = License::query()->create(['club_name' => 'Uttara', 'slug' => 'uttara', 'key' => 'K1', 'secret' => 'S', 'monthly_fee' => 1000, 'status' => 'active', 'expires_at' => today()->addMonth()]);
        // Payments entered by the developer and by someone who won't exist on HQ.
        foreach ([$dev->id, $member->id] as $by) {
            LicensePayment::query()->create(['license_id' => $rented->id, 'amount' => 1000, 'months' => 1, 'method' => 'bkash', 'period_from' => today(), 'period_to' => today()->addMonth(), 'created_by' => $by]);
        }

        $this->enterHq();
        $this->assertSame('split: original club now at /chaapde, 1 developer account(s) copied', app(HqSplit::class)->run());
        $this->assertStringStartsWith('already split', app(HqSplit::class)->run());

        // HQ has the developer (same PIN) and the rented licence with the same id.
        $hqDev = User::query()->where('phone', '01711111111')->firstOrFail();
        $this->assertTrue($hqDev->hasRole('developer'));
        $this->assertTrue(Hash::check('739152', $hqDev->password));
        $this->assertNull(User::query()->where('phone', '01811111111')->first());
        $this->assertTrue(License::query()->whereKey($rented->id)->exists());
        $this->assertSame([$hqDev->id, null], LicensePayment::query()->orderBy('id')->pluck('created_by')->all());

        // /chaapde is the original data, untouched and never expiring.
        $entry = Tenancy::entry('chaapde');
        $this->assertSame('', $entry['prefix']);
        $this->assertTrue($entry['legacy']);
        $this->assertSame('2099-12-31', License::query()->find($entry['id'])->expires_at->toDateString());
        $this->assertSame($member->id, Tenancy::run('chaapde', fn () => User::query()->where('phone', '01811111111')->value('id')));
    }

    public function test_old_club_links_forward_to_the_club_folder_and_root_is_the_product_site(): void
    {
        $this->enterHq();
        app(HqSplit::class)->run();

        $this->get('/home')->assertRedirect('/chaapde/home');
        $this->get('/admin/console?x=1')->assertRedirect('/chaapde/admin/console?x=1');
        $this->get('/tv')->assertRedirect('/chaapde/tv');
        $this->get('/')->assertOk()->assertSee(__('site.hero_title_3'))->assertSee('চাপদে');
        $this->get('/login')->assertOk();
    }

    public function test_paid_order_is_verified_by_the_developer_and_becomes_a_club_for_the_paid_months(): void
    {
        $this->enterHq();
        app(Settings::class)->set('site.pay_bkash', '01700000000');

        $form = fn () => Livewire::test(OrderForm::class)
            ->set('club_name', 'মিরপুর ক্লাব')->set('contact_name', 'করিম')->set('phone', '01912345678')->set('slug', 'mirpur');
        $form()->call('next')->assertSet('step', 2)->assertSet('method', 'bkash')
            ->call('submit')->assertHasErrors('trx_id')                                   // payment is required
            ->set('trx_id', 'abc12345')->call('submit')->assertHasNoErrors()->assertSet('sent', true);
        $order = Order::query()->firstOrFail();
        $this->assertSame(['pending', 'quarter', '989.00', 3, 'bkash', 'ABC12345'],
            [$order->status, $order->plan, (string) $order->amount, $order->months, $order->method, $order->trx_id]);

        // The same transaction can't be used twice; bots filling the hidden field are ignored.
        $form()->call('next')->set('trx_id', 'ABC12345')->call('submit')->assertHasErrors('trx_id');
        $form()->call('next')->set('trx_id', 'ZZZ99999')->set('website', 'spam')->call('submit');
        $this->assertSame(1, Order::query()->count());

        $dev = $this->makeUser('admin');
        $dev->assignRole('developer');
        $this->actingAs($dev);
        Livewire::test(Licenses::class)->set('tab', 'orders')->assertSee('মিরপুর ক্লাব')->assertSee('ABC12345')
            ->call('orderStatus', $order->id, 'paid')
            ->call('orderToClub', $order->id)->assertSet('slug', 'mirpur')->assertSet('admin_phone', '01912345678')
            ->call('create')->assertHasNoErrors();
        $order->refresh();
        $this->assertSame('converted', $order->status);
        $this->assertNotNull($order->verified_at);
        // No trial: exactly the three paid months, with the payment on record.
        $this->assertSame(today()->addMonthsNoOverflow(3)->toDateString(), $order->license->expires_at->toDateString());
        $this->assertSame('989.00', (string) $order->license->payments()->value('amount'));
    }

    public function test_without_payment_options_the_order_waits_for_contact(): void
    {
        $this->enterHq();
        Livewire::test(OrderForm::class)->set('club_name', 'বনানী')->set('contact_name', 'রহিম')->set('phone', '01912345670')
            ->call('next')->call('submit')->assertHasNoErrors()->assertSet('sent', true);
        $this->assertNull(Order::query()->value('trx_id'));
    }

    public function test_developer_edits_the_site_name_and_plans(): void
    {
        $this->enterHq();
        $dev = $this->makeUser('admin');
        $dev->assignRole('developer');
        $this->actingAs($dev);
        Livewire::test(Licenses::class)->set('tab', 'site')->set('site_name', 'SmashDesk')
            ->set('plans.0.price', '1200')->call('saveSite')->assertHasNoErrors();
        $this->assertSame('SmashDesk', app(Settings::class)->get('site.name'));
        $this->assertSame(1200, app(Settings::class)->get('site.plans')[0]['price']);
        $this->get('/')->assertSee('SmashDesk')->assertSee('৳১,২০০');
    }

    public function test_developer_controls_the_meta_pixel_and_facebook_page_from_the_site_tab(): void
    {
        $this->enterHq();
        $dev = $this->makeUser('admin');
        $dev->assignRole('developer');
        $this->actingAs($dev);

        // Off by default: no pixel script, no Facebook hosts in the CSP; the page link is set.
        $this->get('/')->assertOk()->assertDontSee('fbevents.js')->assertSee('https://facebook.com/7bytesdigital');
        $this->assertStringNotContainsString('connect.facebook.net', $this->get('/')->headers->get('Content-Security-Policy'));

        $panel = Livewire::test(Licenses::class)->set('tab', 'site');
        $panel->set('meta_enabled', true)->set('meta_pixel_id', '')->call('saveSite')->assertHasErrors('meta_pixel_id');
        $panel->set('meta_pixel_id', '12ab')->call('saveSite')->assertHasErrors('meta_pixel_id');
        $panel->set('facebook', 'https://example.com/x')->call('saveSite')->assertHasErrors('facebook');
        $panel->set('facebook', 'https://facebook.com/7bytesdigital')->set('meta_pixel_id', '123456789012345')
            ->set('meta_capi_token', 'EAAB'.str_repeat('x', 40))->set('meta_test_code', 'test123')
            ->call('saveSite')->assertHasNoErrors()->assertSet('meta_capi_token', '')->assertSet('meta_test_code', 'TEST123');
        $s = app(Settings::class);
        $this->assertSame(['123456789012345', 'TEST123', 'EAAB'.str_repeat('x', 40)],
            [$s->get('site.meta_pixel_id'), $s->get('site.meta_test_code'), $s->get('site.meta_capi_token')]);
        // The token never goes back to the browser, and a blank field keeps it.
        Livewire::test(Licenses::class)->set('tab', 'site')->assertDontSee('xxxxxxxxxx')->call('saveSite');
        $this->assertSame('EAAB'.str_repeat('x', 40), $s->get('site.meta_capi_token'));

        $res = $this->get('/')->assertOk()->assertSee('fbevents.js')->assertSee('123456789012345')
            ->assertSee('data-pixel="Contact"', false)->assertSee('data-pixel-custom="OpenDemo"', false);
        $this->assertStringContainsString('https://connect.facebook.net', $res->headers->get('Content-Security-Policy'));

        // Domain verification: paste Meta's whole tag, the site serves just the code.
        Livewire::test(Licenses::class)->set('tab', 'site')->set('meta_domain_verify', '<meta name="facebook-domain-verification" content="abc123xyz" />')
            ->call('saveSite')->assertHasNoErrors()->assertSet('meta_domain_verify', 'abc123xyz');
        $this->get('/')->assertSee('<meta name="facebook-domain-verification" content="abc123xyz">', false);

        // Switched off again: gone, but the ID stays for next time.
        Livewire::test(Licenses::class)->set('tab', 'site')->set('meta_enabled', false)->call('saveSite')->assertHasNoErrors();
        $this->get('/')->assertDontSee('fbevents.js');
        $this->assertSame('123456789012345', $s->get('site.meta_pixel_id'));

        // A cleared token stops the server-side events.
        Livewire::test(Licenses::class)->set('tab', 'site')->set('meta_capi_clear', true)->call('saveSite');
        $this->assertSame('', $s->get('site.meta_capi_token'));
    }

    public function test_an_order_is_sent_to_meta_from_the_browser_and_the_server_with_one_event_id(): void
    {
        $this->enterHq();
        Http::fake(['graph.facebook.com/*' => Http::response(['events_received' => 1])]);
        $s = app(Settings::class);
        foreach (['site.meta_enabled' => true, 'site.meta_pixel_id' => '123456789012345', 'site.meta_capi_token' => 'EAAB-token-for-tests-000', 'site.meta_test_code' => 'TEST123'] as $k => $v) {
            $s->set($k, $v);
        }

        Livewire::test(OrderForm::class)->set('club_name', 'বনানী')->set('contact_name', 'রহিম উদ্দিন')->set('phone', '01912345670')->set('email', 'Rahim@Example.com')
            ->call('next')->assertDispatched('meta-pixel', name: 'InitiateCheckout', id: null)
            ->call('submit')->assertDispatched('meta-pixel', name: 'Purchase', id: 'order-'.Order::query()->value('id'));

        $id = Order::query()->value('id');
        Http::assertSentCount(1);
        Http::assertSent(function ($req) use ($id) {
            $e = $req['data'][0];

            return str_starts_with($req->url(), 'https://graph.facebook.com/v21.0/123456789012345/events?access_token=EAAB-token-for-tests-000')
                && $req['test_event_code'] === 'TEST123'
                && $e['event_name'] === 'Purchase' && $e['event_id'] === 'order-'.$id && $e['action_source'] === 'website'
                && $e['custom_data']['value'] === 989.0 && $e['custom_data']['currency'] === 'BDT'
                && $e['user_data']['ph'] === [hash('sha256', '8801912345670')]
                && $e['user_data']['em'] === [hash('sha256', 'rahim@example.com')]
                && $e['user_data']['fn'] === [hash('sha256', 'রহিম')];
        });
    }

    public function test_the_pixel_never_loads_in_a_club_app(): void
    {
        foreach (['site.meta_enabled' => true, 'site.meta_pixel_id' => '123456789012345'] as $k => $v) {
            app(Settings::class)->set($k, $v);
        }
        // Not the product site (a plain club install): nothing from Meta anywhere.
        $this->assertNull(\App\Support\MetaPixel::id());
        $this->get('/login')->assertOk()->assertDontSee('fbevents.js');
        $this->assertStringNotContainsString('facebook', $this->get('/login')->headers->get('Content-Security-Policy'));
    }
}
