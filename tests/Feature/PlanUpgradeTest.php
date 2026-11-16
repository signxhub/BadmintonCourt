<?php

namespace Tests\Feature;

use App\Domain\Licensing\Plans;
use App\Livewire\Admin\Subscription;
use App\Livewire\Developer\Licenses;
use App\Models\License;
use App\Models\Order;
use App\Support\Settings;
use App\Support\Tenancy;
use Carbon\Carbon;
use Livewire\Livewire;
use ReflectionProperty;
use Tests\TestCase;

class PlanUpgradeTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        @unlink(Tenancy::registryPath());
    }

    protected function tearDown(): void
    {
        (new ReflectionProperty(Tenancy::class, 'current'))->setValue(null, null);
        @unlink(Tenancy::registryPath());
        parent::tearDown();
    }

    /** A club in a folder whose licence row lives in the same test database. */
    private function club(array $attrs): License
    {
        $l = License::query()->create($attrs + ['club_name' => 'উত্তরা ক্লাব', 'slug' => 'uttara', 'key' => 'K', 'secret' => 'S', 'monthly_fee' => 0, 'status' => 'active']);
        Tenancy::write(['uttara' => $l->id]);
        (new ReflectionProperty(Tenancy::class, 'current'))->setValue(null, 'uttara');
        app(Settings::class)->set('site.pay_bkash', '01700000000');

        return $l;
    }

    private function developerConfirms(): void
    {
        (new ReflectionProperty(Tenancy::class, 'current'))->setValue(null, null);
        $dev = $this->makeUser('admin');
        $dev->assignRole('developer');
        $this->actingAs($dev);
        Livewire::test(Licenses::class)->set('tab', 'orders')->call('orderStatus', Order::query()->latest('id')->value('id'), 'paid');
    }

    public function test_plans_and_what_an_upgrade_costs(): void
    {
        $this->assertSame(['starter' => 249, 'monthly' => 499, 'quarter' => 989], collect(Plans::all())->pluck('price', 'key')->all());
        $l = $this->club(['plan' => 'starter', 'plan_price' => 249, 'period_from' => today()->subDays(2), 'expires_at' => today()->addDays(5)]);
        $this->assertSame(['monthly' => 250, 'quarter' => 740], collect(Plans::upgrades($l))->pluck('pay', 'key')->all());
        $this->assertSame(['monthly', 'quarter'], collect(Plans::renewals())->pluck('key')->all());   // the starter is first-time only
        $this->assertSame('2026-01-08', Plans::end(Carbon::parse('2026-01-01'), Plans::find('starter'))->toDateString());
    }

    public function test_club_admin_upgrades_by_paying_the_difference_and_the_new_plan_counts_from_the_period_start(): void
    {
        $start = today()->subDays(2);
        $l = $this->club(['plan' => 'starter', 'plan_price' => 249, 'period_from' => $start, 'expires_at' => $start->copy()->addDays(7)]);
        $this->actingAs($this->makeUser('admin'));

        Livewire::test(Subscription::class)->assertSee('৳৭৪০')
            ->call('choose', 'upgrade', 'quarter')->assertSet('method', 'bkash')
            ->set('trx_id', 'up123456')->call('submit')->assertHasNoErrors()->assertDispatched('toast');
        $o = Order::query()->sole();
        $this->assertSame(['upgrade', 'quarter', 'starter', '740.00', 'UP123456', 'pending', $l->id],
            [$o->kind, $o->plan, $o->from_plan, (string) $o->amount, $o->trx_id, $o->status, $o->license_id]);

        $this->developerConfirms();
        $l->refresh();
        $this->assertSame(['quarter', '989.00', 'converted'], [$l->plan, (string) $l->plan_price, $o->fresh()->status]);
        $this->assertSame($start->copy()->addMonthsNoOverflow(3)->toDateString(), $l->expires_at->toDateString());
        $this->assertSame('740.00', (string) $l->payments()->value('amount'));
    }

    public function test_an_expired_club_can_still_reach_the_page_and_renew_from_today(): void
    {
        $l = $this->club(['plan' => 'quarter', 'plan_price' => 989, 'period_from' => today()->subMonths(4), 'expires_at' => today()->subDays(3)]);
        $admin = $this->makeUser('admin');
        $this->actingAs($admin)->get('/home')->assertRedirect(route('license.locked'));
        $this->actingAs($admin)->get('/admin/subscription')->assertOk()->assertSee(__('ui.sub_renew_help_expired'));

        Livewire::test(Subscription::class)->assertDontSee(__('ui.sub_upgrade'))
            ->call('choose', 'renew', 'monthly')->set('trx_id', 'RN999999')->call('submit')->assertHasNoErrors();
        $this->developerConfirms();
        $l->refresh();
        $this->assertSame(['monthly', today()->addMonthNoOverflow()->toDateString()], [$l->plan, $l->expires_at->toDateString()]);
        $this->assertTrue($l->isActive());
    }

    public function test_developer_sets_the_plan_of_an_older_club_so_it_can_upgrade(): void
    {
        $l = $this->club(['expires_at' => today()->addDays(20)]);              // no plan yet
        $this->assertSame([], Plans::upgrades($l));
        (new ReflectionProperty(Tenancy::class, 'current'))->setValue(null, null);
        $dev = $this->makeUser('admin');
        $dev->assignRole('developer');
        $this->actingAs($dev);

        Livewire::test(Licenses::class)->call('open', $l->id)
            ->set('clubPlan', 'monthly')->assertSet('clubPlanFrom', today()->addDays(20)->subMonthNoOverflow()->toDateString())
            ->call('savePlan')->assertHasNoErrors();
        $l->refresh();
        $this->assertSame(['monthly', '499.00', today()->addDays(20)->toDateString()], [$l->plan, (string) $l->plan_price, $l->expires_at->toDateString()]);
        $this->assertSame(['quarter' => 490], collect(Plans::upgrades($l))->pluck('pay', 'key')->all());
    }
}
