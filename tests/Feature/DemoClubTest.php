<?php

namespace Tests\Feature;

use App\Domain\Demo\DemoClub;
use App\Enums\MatchStatus;
use App\Http\Middleware\DemoLock;
use App\Livewire\Admin\Settings as SettingsPage;
use App\Models\GameMatch;
use App\Models\Notice;
use App\Models\User;
use App\Support\Tenancy;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use ReflectionProperty;
use Tests\TestCase;

class DemoClubTest extends TestCase
{
    private function asDemo(?string $slug = 'demo'): void
    {
        (new ReflectionProperty(Tenancy::class, 'current'))->setValue(null, $slug);
    }

    protected function tearDown(): void
    {
        $this->asDemo(null);
        parent::tearDown();
    }

    public function test_demo_data_has_the_published_login_a_live_match_and_a_queue_and_is_idempotent(): void
    {
        $first = app(DemoClub::class)->ensure();
        $admin = User::query()->where('phone', DemoClub::ADMIN_PHONE)->firstOrFail();
        $this->assertTrue(Hash::check(DemoClub::ADMIN_PIN, $admin->password));
        $this->assertTrue($admin->hasRole('admin'));
        $this->assertSame(DemoClub::CLUB_NAME, brand_name());
        $this->assertNotNull(brand_logo_url());
        $live = GameMatch::query()->where('status', MatchStatus::InProgress)->sole();
        $this->assertGreaterThanOrEqual(5, GameMatch::query()->where('status', MatchStatus::Completed)->count());
        $this->assertMatchesRegularExpression('/12 members, \d+ finished matches, live match #\d+, [1-9]\d* waiting/', $first);

        // Running it again (hourly) adds nothing new while the match is still on.
        $users = User::query()->count();
        app(DemoClub::class)->ensure();
        $this->assertSame($users, User::query()->count());
        $this->assertSame($live->id, GameMatch::query()->where('status', MatchStatus::InProgress)->sole()->id);
        $this->assertSame(2, Notice::query()->count());
    }

    public function test_outside_the_console_changes_are_rolled_back_with_a_notice(): void
    {
        $this->asDemo();
        $lock = new DemoLock;
        $by = $this->makeUser('admin')->id;
        $write = fn () => Notice::query()->create(['title' => 'x', 'body' => 'y', 'published_at' => now(), 'created_by' => $by]) ? response('ok') : null;

        // Any ordinary request: done, then undone.
        $lock->handle(Request::create('/admin/notices', 'POST'), $write);
        $this->assertSame(0, Notice::query()->count());

        // A Livewire request from the court console is kept.
        $console = Request::create('/livewire/update', 'POST', ['components' => [['snapshot' => json_encode(['memo' => ['name' => 'admin.console']])]]]);
        $console->headers->set('X-Livewire', '1');
        $lock->handle($console, $write);
        $this->assertSame(1, Notice::query()->count());

        // …but not when another component rides along.
        $mixed = Request::create('/livewire/update', 'POST', ['components' => [
            ['snapshot' => json_encode(['memo' => ['name' => 'admin.console']])],
            ['snapshot' => json_encode(['memo' => ['name' => 'admin.settings']])],
        ]]);
        $mixed->headers->set('X-Livewire', '1');
        $lock->handle($mixed, $write);
        $this->assertSame(1, Notice::query()->count());

        // The page itself works as usual and tells the visitor nothing is saved.
        $this->actingAs($this->makeUser('admin'));
        Livewire::test(SettingsPage::class)->call('save')
            ->assertDispatched('toast', type: 'demo', message: __('ui.demo_not_saved'))
            ->assertNotDispatched('toast', message: __('ui.settings_saved'));
    }

    public function test_other_clubs_are_not_affected(): void
    {
        $this->asDemo('clubone');
        $by = $this->makeUser('admin')->id;
        (new DemoLock)->handle(Request::create('/admin/notices', 'POST'), fn () => Notice::query()->create(['title' => 'x', 'body' => 'y', 'published_at' => now(), 'created_by' => $by]) ? response('ok') : null);
        $this->assertSame(1, Notice::query()->count());
    }
}
