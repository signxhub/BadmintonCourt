<?php

namespace Tests;

use App\Enums\UserStatus;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        // Most scoring tests play long one-sided games; the 15–0 shutout rule has its own tests.
        config(['chapde.defaults' => array_replace(config('chapde.defaults'), ['scoring.shutout_points' => 0, 'scoring.serve_mode' => 'rally'])]);
        $this->seed(DatabaseSeeder::class);
        // Sensitive pages ask for the PIN again; tests start "recently confirmed".
        $this->withSession(['pin_confirmed_at' => time()]);
    }

    protected function makeUser(string $role = 'member', array $attrs = []): User
    {
        static $n = 0;
        $n++;
        $user = User::query()->create(array_merge([
            'name' => "User $n",
            'phone' => '017'.str_pad((string) $n, 8, '0', STR_PAD_LEFT),
            'password' => $role === 'member' ? '5831' : '739152',
            'pin_length' => $role === 'member' ? 4 : 6,
            'status' => UserStatus::Active,
        ], $attrs));
        $user->assignRole($role);

        return $user;
    }
}
