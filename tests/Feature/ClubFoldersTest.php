<?php

namespace Tests\Feature;

use App\Domain\Licensing\ClubProvisioner;
use App\Domain\Licensing\LicenseClient;
use App\Livewire\Developer\Licenses;
use App\Models\Court;
use App\Models\License;
use App\Models\User;
use App\Support\Settings;
use App\Support\Tenancy;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

class ClubFoldersTest extends TestCase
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

    private function developer(): User
    {
        $u = $this->makeUser('admin');
        $u->assignRole('developer');

        return $u;
    }

    private function newClub(string $slug = 'clubone', string $phone = '01799999991'): array
    {
        return app(ClubProvisioner::class)->create([
            'club_name' => 'ক্লাব ওয়ান', 'slug' => $slug, 'monthly_fee' => '1500',
            'admin_name' => 'রাফি', 'admin_phone' => $phone,
        ], $this->developer());
    }

    public function test_developer_creates_a_club_with_its_own_tables_and_admin(): void
    {
        [$license, $pin] = $this->newClub();

        $this->assertSame(['clubone' => $license->id], Tenancy::all());
        $this->assertStringEndsWith('/clubone', $license->domain);
        $this->assertMatchesRegularExpression('/^\d{6}$/', $pin);

        // The main site does not know the club's admin…
        $this->assertNull(User::query()->where('phone', '01799999991')->first());

        // …the club does, with the one-time PIN, and gets its own name and court.
        Tenancy::run('clubone', function () use ($pin) {
            $admin = User::query()->where('phone', '01799999991')->firstOrFail();
            $this->assertTrue($admin->isAdmin());
            $this->assertTrue($admin->must_change_pin);
            $this->assertTrue(Hash::check($pin, $admin->password));
            $this->assertSame('ক্লাব ওয়ান', app(Settings::class)->get('brand.name'));
            $this->assertSame(1, User::query()->count());
            $this->assertSame(1, Court::query()->count());
        });

        // Back on the main site everything is as before.
        $this->assertNull(Tenancy::current());
        $this->assertNotSame('ক্লাব ওয়ান', app(Settings::class)->get('brand.name'));
    }

    public function test_same_person_has_separate_accounts_in_two_clubs(): void
    {
        $this->newClub('clubone', '01799999991');
        $this->newClub('clubtwo', '01799999991');

        Tenancy::run('clubone', fn () => User::query()->where('phone', '01799999991')->update(['name' => 'One']));
        $this->assertSame('রাফি', Tenancy::run('clubtwo', fn () => User::query()->where('phone', '01799999991')->value('name')));
        $this->assertSame('One', Tenancy::run('clubone', fn () => User::query()->where('phone', '01799999991')->value('name')));
    }

    public function test_folder_names_are_checked(): void
    {
        foreach (['admin', 'login', 'tv', 'build', 'ab', 'Club One', 'clubone-'] as $bad) {
            $this->assertFalse(Tenancy::validSlug($bad), $bad);
        }
        $this->assertTrue(Tenancy::validSlug('uttara-club'));

        $this->newClub('clubone');
        $this->expectException(ValidationException::class);
        $this->newClub('clubone', '01700000009');
    }

    public function test_request_urls_map_to_their_club(): void
    {
        $t = ['clubone' => 1];
        $this->assertSame('clubone', Tenancy::slugFromUri('/clubone/login?x=1', $t));
        $this->assertSame('clubone', Tenancy::slugFromUri('/clubone', $t));
        $this->assertNull(Tenancy::slugFromUri('/clubonex/login', $t));
        $this->assertNull(Tenancy::slugFromUri('/login', $t));
    }

    public function test_club_folder_is_the_base_path_with_or_without_trailing_slash(): void
    {
        // As the web server hands it over (front controller in the document root),
        // including the slash-less form Laravel uses when matching cached routes.
        foreach (['/clubone' => '/', '/clubone/' => '/', '/clubone/login' => '/login', '/clubone/admin/console?x=1' => '/admin/console'] as $uri => $path) {
            $server = Tenancy::mountServer(['SCRIPT_FILENAME' => '/home/u/site/index.php', 'SCRIPT_NAME' => '/index.php', 'REQUEST_URI' => $uri, 'HTTP_HOST' => 'example.com'], 'clubone', '/home/u/app');
            $request = Request::create($uri, 'GET', [], [], [], $server);
            $this->assertSame('/clubone', $request->getBaseUrl(), $uri);
            $this->assertSame($path, $request->getPathInfo(), $uri);
        }
    }

    public function test_club_is_locked_when_its_licence_lapses_or_is_suspended(): void
    {
        [$license] = $this->newClub();
        $check = fn () => Tenancy::run('clubone', fn () => app()->make(LicenseClient::class)->allowed());
        $this->assertTrue($check());

        $license->forceFill(['status' => 'suspended'])->save();
        $this->assertFalse($check());

        $license->forceFill(['status' => 'active', 'expires_at' => today()->subDay()])->save();
        $this->assertFalse($check());
    }

    public function test_developer_deletes_a_club_completely_after_typing_its_folder(): void
    {
        [$license] = $this->newClub('clubone');
        [$keep] = $this->newClub('clubtwo', '01799999993');
        $prefix = Tenancy::prefix('clubone');
        $this->assertTrue(Schema::hasTable('users'));

        $this->actingAs($dev = $this->developer());
        Livewire::test(Licenses::class)->call('open', $license->id)
            ->set('confirmDelete', 'wrong')->call('deleteClub')->assertHasErrors('confirmDelete')
            ->set('confirmDelete', 'clubone')->call('deleteClub')->assertHasNoErrors();

        $this->assertNull(License::query()->find($license->id));
        $this->assertSame(['clubtwo' => $keep->id], Tenancy::all());
        $left = collect(Schema::getTables())->pluck('name')->filter(fn ($t) => str_starts_with($t, $prefix));
        $this->assertCount(0, $left);
        // The other club and the main site are untouched.
        $this->assertSame(1, Tenancy::run('clubtwo', fn () => User::query()->count()));
        $this->assertTrue(User::query()->whereKey($dev->id)->exists());
    }

    public function test_developer_panel_creates_the_club_in_one_step(): void
    {
        $this->actingAs($this->developer());
        Livewire::test(Licenses::class)
            ->set('club_name', 'উত্তরা ক্লাব')->set('slug', 'Uttara')->set('monthly_fee', '1000')
            ->set('admin_name', 'করিম')->set('admin_phone', '01800000002')
            ->call('create')
            ->assertHasNoErrors()
            ->assertSet('created.url', rtrim(config('app.url'), '/').'/uttara');
        $this->assertTrue(License::query()->where('slug', 'uttara')->exists());

        Livewire::test(Licenses::class)->set('slug', 'admin')->set('club_name', 'x')->set('monthly_fee', '1')
            ->set('admin_name', 'ab')->set('admin_phone', '01800000003')->call('create')->assertHasErrors('slug');
    }

    public function test_a_club_folder_serves_its_service_worker(): void
    {
        $this->get('/sw.js')->assertOk()->assertHeader('Content-Type', 'application/javascript; charset=utf-8');
    }
}
