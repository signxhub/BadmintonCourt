<?php

namespace App\Actions\Members;

use App\Enums\UserStatus;
use App\Models\User;
use App\Support\Audit;
use App\Support\Phone;

class RegisterMember
{
    public function handle(string $name, string $phone, string $pin): User
    {
        $pin = Phone::asciiDigits($pin);

        $user = User::query()->create([
            'name' => trim($name),
            'phone' => Phone::normalize($phone),
            'password' => $pin,
            'pin_length' => strlen($pin),
            'status' => UserStatus::Pending,
        ]);
        $user->assignRole(User::ROLE_MEMBER);

        Audit::log('member.registered', $user);

        return $user;
    }
}
