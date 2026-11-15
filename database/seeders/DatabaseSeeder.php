<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class DatabaseSeeder extends Seeder
{
    /** Idempotent: safe to run on every deploy. */
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $names = collect(config('chapde.permissions'))->flatten()->merge(config('chapde.admin_only'));
        foreach ($names as $name) {
            Permission::findOrCreate($name, 'web');
        }

        foreach ([User::ROLE_ADMIN, User::ROLE_MANAGER, User::ROLE_MEMBER, 'developer'] as $role) {
            Role::findOrCreate($role, 'web');
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
