<?php

namespace Tests\Feature;

use App\Enums\UserStatus;
use App\Livewire\Auth\Login;
use App\Livewire\Auth\Register;
use App\Models\User;
use Livewire\Livewire;
use Tests\TestCase;

class PinLoginTest extends TestCase
{
    private function attempt(string $phone, string $pin)
    {
        return Livewire::test(Login::class)->set('phone', $phone)->call('continue')->set('pin', $pin)->call('login');
    }

    public function test_member_logs_in_with_phone_and_pin(): void
    {
        $user = $this->makeUser();
        $this->attempt($user->phone, '5831')->assertHasNoErrors()->assertRedirect(route('home'));
        $this->assertAuthenticatedAs($user);
        $this->assertNotNull($user->fresh()->last_login_at);
    }

    public function test_staff_lands_on_admin_dashboard(): void
    {
        $admin = $this->makeUser('admin');
        $this->attempt($admin->phone, '739152')->assertRedirect(route('admin.dashboard'));
    }

    public function test_wrong_pin_is_rejected_and_counted(): void
    {
        $user = $this->makeUser();
        $this->attempt($user->phone, '9999')->assertHasErrors('pin');
        $this->assertGuest();
        $this->assertSame(1, $user->fresh()->failed_pin_attempts);
    }

    public function test_five_wrong_pins_lock_the_account_temporarily(): void
    {
        $user = $this->makeUser();
        foreach (range(1, 5) as $_) {
            $this->attempt($user->phone, '9999');
        }
        $this->assertTrue($user->fresh()->isTemporarilyLocked());

        // Even the correct PIN is refused while locked.
        $this->attempt($user->phone, '5831')->assertHasErrors('pin');
        $this->assertGuest();
    }

    public function test_repeated_lockouts_require_admin_unlock(): void
    {
        $user = $this->makeUser();
        foreach (range(1, 3) as $_) {
            foreach (range(1, 5) as $__) {
                $this->attempt($user->phone, '9999');
            }
            $user->fresh()->forceFill(['locked_until' => null])->save();
        }
        $this->assertTrue($user->fresh()->security_locked);
        $this->attempt($user->phone, '5831')->assertHasErrors('pin');
        $this->assertGuest();
    }

    public function test_pending_member_cannot_log_in(): void
    {
        $user = $this->makeUser('member', ['status' => UserStatus::Pending]);
        $this->attempt($user->phone, '5831')->assertHasErrors('pin');
        $this->assertGuest();
    }

    public function test_registration_creates_pending_member(): void
    {
        Livewire::test(Register::class)
            ->set('name', 'নতুন সদস্য')->set('phone', '01799999999')->set('pinLength', 6)
            ->call('details')->assertSet('step', 2)
            ->set('pin', '482915')->call('choosePin')->assertSet('step', 3)
            ->set('pinConfirm', '482915')->call('confirmPin')->assertSet('step', 4);

        $user = User::query()->where('phone', '01799999999')->firstOrFail();
        $this->assertSame(UserStatus::Pending, $user->status);
        $this->assertSame(6, $user->pin_length);
        $this->assertTrue($user->hasRole('member'));
    }

    public function test_registration_rejects_weak_pin(): void
    {
        Livewire::test(Register::class)
            ->set('name', 'X Y')->set('phone', '01799999998')->call('details')
            ->set('pin', '1234')->call('choosePin')->assertHasErrors('pin')->assertSet('step', 2);
    }

    public function test_must_change_pin_redirects_everywhere(): void
    {
        $user = $this->makeUser('member', ['must_change_pin' => true]);
        $this->actingAs($user)->get('/home')->assertRedirect(route('pin.change'));
        $this->actingAs($user)->get('/pin/change')->assertOk();
    }

    public function test_staff_with_four_digit_pin_must_upgrade(): void
    {
        $manager = $this->makeUser('manager', ['password' => '5831', 'pin_length' => 4]);
        $this->actingAs($manager)->get('/admin')->assertRedirect(route('pin.change'));
    }

    public function test_suspended_user_is_logged_out(): void
    {
        $user = $this->makeUser();
        $user->forceFill(['status' => UserStatus::Suspended])->save();
        $this->actingAs($user)->get('/home')->assertRedirect(route('login'));
        $this->assertGuest();
    }
}
