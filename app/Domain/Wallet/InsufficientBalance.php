<?php

namespace App\Domain\Wallet;

use App\Models\User;
use RuntimeException;

class InsufficientBalance extends RuntimeException
{
    public function __construct(public User $user, public string $needed, public string $balance)
    {
        parent::__construct(__('wallet.insufficient', ['name' => $user->name, 'needed' => taka($needed), 'balance' => taka($balance)]));
    }
}
