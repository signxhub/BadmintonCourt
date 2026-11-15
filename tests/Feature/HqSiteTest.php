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
        $this->get('/')->assertOk()->assertSee(__('site.hero_title_3'))->assertSee('CourtPilot');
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
}
