<?php

namespace Tests\Feature;

use App\Enums\UserStatus;
use App\Livewire\Admin\Members;
use App\Livewire\Admin\Permissions;
use App\Livewire\Admin\Settings;
use App\Livewire\Admin\Texts;
use Livewire\Livewire;
use Tests\TestCase;

class AdminAccessTest extends TestCase
{
    public function test_members_cannot_open_admin(): void
    {
        $this->actingAs($this->makeUser())->get('/admin')->assertForbidden();
    }

    public function test_manager_without_permission_cannot_manage_members(): void
    {
        $manager = $this->makeUser('manager');
        $this->actingAs($manager)->get('/admin')->assertOk();
        $this->actingAs($manager)->get('/admin/members')->assertForbidden();
        $this->actingAs($manager)->get('/admin/settings')->assertForbidden();
        $this->actingAs($manager)->get('/admin/permissions')->assertForbidden();
    }

    public function test_manager_with_approve_permission_can_approve(): void
    {
        $manager = $this->makeUser('manager');
        $manager->givePermissionTo('member.approve');
        $pending = $this->makeUser('member', ['status' => UserStatus::Pending]);

        Livewire::actingAs($manager)->test(Members::class)->call('approve', $pending->id);
        $this->assertSame(UserStatus::Active, $pending->fresh()->status);
        $this->assertSame($manager->id, $pending->fresh()->approved_by);
    }

    public function test_manager_cannot_reset_pin_without_permission(): void
    {
        $manager = $this->makeUser('manager');
        $manager->givePermissionTo('member.approve');
        $member = $this->makeUser();

        Livewire::actingAs($manager)->test(Members::class)
            ->call('select', $member->id)->call('resetPin')->assertForbidden();
    }

    public function test_admin_resets_pin_and_member_must_change_it(): void
    {
        $admin = $this->makeUser('admin');
        $member = $this->makeUser();
        $c = Livewire::actingAs($admin)->test(Members::class)->call('select', $member->id)->call('resetPin');

        $temp = $c->get('tempPin');
        $this->assertMatchesRegularExpression('/^\d{4}$/', $temp);
        $this->assertTrue($member->fresh()->must_change_pin);
        $this->assertDatabaseHas('activity_log', ['event' => 'member.pin_reset', 'subject_id' => $member->id]);
    }

    public function test_admin_grants_manager_permissions_and_cannot_grant_admin_only(): void
    {
        $admin = $this->makeUser('admin');
        $manager = $this->makeUser('manager');

        Livewire::actingAs($admin)->test(Permissions::class)
            ->call('toggle', $manager->id, 'score.edit')
            ->call('toggle', $manager->id, 'refund.approve'); // admin-only: silently dropped

        $manager->refresh();
        $this->assertTrue($manager->can('score.edit'));
        $this->assertFalse($manager->hasDirectPermission('refund.approve'));
        $this->assertFalse($manager->can('refund.approve'));
    }

    public function test_admin_can_change_brand_name(): void
    {
        $admin = $this->makeUser('admin');
        Livewire::actingAs($admin)->test(Settings::class)->set('brand_name', 'Smash Club')->call('save')->assertHasNoErrors();
        $this->assertSame('Smash Club', setting('brand.name'));
        $this->actingAs($admin)->get('/admin/settings')->assertSee('Smash Club');
    }

    public function test_admin_can_customise_bangla_text(): void
    {
        $admin = $this->makeUser('admin');
        Livewire::actingAs($admin)->test(Texts::class)->call('edit', 'nav_home')->set('value', 'মূল পাতা')->call('save');
        $this->assertSame('মূল পাতা', __('ui.nav_home'));
        $this->actingAs($admin)->get('/home')->assertSee('মূল পাতা');

        Livewire::actingAs($admin)->test(Texts::class)->call('resetText', 'nav_home');
        app('translator')->setLoaded([]);
        $this->assertSame('হোম', __('ui.nav_home'));
    }

    public function test_admin_cannot_demote_self(): void
    {
        $admin = $this->makeUser('admin');
        Livewire::actingAs($admin)->test(Members::class)->call('select', $admin->id)->call('setRole', 'member');
        $this->assertTrue($admin->fresh()->isAdmin());
    }
}
