<?php

namespace Tests\Feature\Concerns;

use App\Domain\Wallet\WalletLedger;
use App\Enums\WalletTxType;
use App\Models\User;
use Illuminate\Support\Str;

trait ClubFixtures
{
    protected function fund(User $u, string $amount = '300'): void
    {
        app(WalletLedger::class)->credit($u, WalletTxType::Deposit, $amount, 'test:'.Str::uuid(), ['method' => 'cash']);
    }

    /** @return array<int, User> */
    protected function players(int $n = 4, string $balance = '300'): array
    {
        $out = [];
        for ($i = 0; $i < $n; $i++) {
            $u = $this->makeUser();
            if ($balance !== '0') {
                $this->fund($u, $balance);
            }
            $out[] = $u;
        }

        return $out;
    }

    protected function staff(): User
    {
        return $this->makeUser('admin');
    }
}
