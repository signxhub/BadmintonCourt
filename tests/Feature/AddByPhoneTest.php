<?php

namespace Tests\Feature;

use App\Enums\UserStatus;
use App\Livewire\Admin\Console;
use App\Livewire\Auth\Login;
use App\Models\QueueEntry;
use App\Models\User;
use Livewire\Livewire;
use Tests\Feature\Concerns\ClubFixtures;
use Tests\TestCase;

class AddByPhoneTest extends TestCase
{
    use ClubFixtures;

    public function test_staff_queue_someone_by_number_who_then_sets_name_and_pin_at_first_login(): void
    {
        $this->actingAs($this->staff());
        Livewire::test(Console::class)
            ->set('search', '01999888777')
            ->call('askPhone', 'queue')
            ->assertSet('guestPhone', '01999888777')
            ->call('addByPhone')
            ->assertHasNoErrors();

        $guest = User::query()->where('phone', '01999888777')->firstOrFail();
        $this->assertTrue($guest->needs_setup);
        $this->assertSame(UserStatus::Active, $guest->status);
        $this->assertTrue(QueueEntry::query()->where('user_id', $guest->id)->where('status', 'waiting')->exists());

        auth()->logout();
        Livewire::test(Login::class)
            ->set('phone', '01999888777')->call('continue')->assertSet('step', 3)
            ->set('name', 'রাফি')->call('setupName')->assertSet('step', 4)
            ->set('newPin', '1234')->call('setupPin')->assertHasErrors('newPin')   // weak PIN refused
            ->set('newPin', '5831')->call('setupPin')->assertSet('step', 5)
            ->set('newPinConfirm', '5831')->call('setupConfirm')
            ->assertRedirect(route('home'));

        $guest->refresh();
        $this->assertFalse($guest->needs_setup);
        $this->assertSame('রাফি', $guest->name);
        $this->assertAuthenticatedAs($guest);

        // From now on it is an ordinary PIN login.
        auth()->logout();
        Livewire::test(Login::class)->set('phone', '01999888777')->call('continue')->assertSet('step', 2);
    }

    public function test_existing_number_is_reused_and_pending_member_is_approved_when_staff_queue_them(): void
    {
        $staff = $this->staff();
        $pending = $this->makeUser('member', ['status' => UserStatus::Pending]);
        $this->actingAs($staff);
        Livewire::test(Console::class)->call('addToQueue', $pending->id);
        $this->assertSame(UserStatus::Active, $pending->fresh()->status);

        Livewire::test(Console::class)->set('guestPhone', $pending->phone)->call('addByPhone');
        $this->assertSame(1, User::query()->where('phone', $pending->phone)->count());
    }

    public function test_member_chips_show_before_any_search(): void
    {
        $this->actingAs($this->staff());
        [$a] = $this->players(1);
        Livewire::test(Console::class)->assertSee($a->name)->call('openManual')->assertSee($a->name);
    }

    public function test_members_cannot_add_people_by_number(): void
    {
        $this->actingAs($this->makeUser());
        $this->get(route('admin.console'))->assertForbidden();
    }
}
