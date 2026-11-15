<?php

namespace Database\Seeders;

use App\Domain\Finance\FinanceBook;
use App\Domain\Match\MatchService;
use App\Domain\Match\QueueService;
use App\Domain\Tournament\TournamentService;
use App\Domain\Wallet\WalletService;
use App\Enums\PaymentMethod;
use App\Enums\TournamentStatus;
use App\Enums\UserStatus;
use App\Models\FinanceCategory;
use App\Models\FinancialAccount;
use App\Models\GameMatch;
use App\Models\InventoryItem;
use App\Models\Notice;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Auth;
use RuntimeException;

/** Local demo data: php artisan db:seed --class=DemoSeeder (never in production). */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->environment('production')) {
            throw new RuntimeException('Demo data is not allowed in production.');
        }
        $this->call(DatabaseSeeder::class);

        $admin = User::query()->create(['name' => 'রাকিব হাসান', 'phone' => '01711000001', 'password' => '482915', 'pin_length' => 6, 'status' => UserStatus::Active, 'approved_at' => now()]);
        $admin->assignRole('admin');
        $manager = User::query()->create(['name' => 'মাহমুদুল করিম', 'phone' => '01611000009', 'password' => '739152', 'pin_length' => 6, 'status' => UserStatus::Active, 'approved_at' => now()]);
        $manager->assignRole('manager');
        $manager->givePermissionTo(['member.approve', 'score.edit', 'match.start', 'match.complete', 'topup.verify', 'payment.collect', 'queue.edit']);
        Auth::login($admin);

        $names = ['তানভীর আহমেদ', 'সাকিব রহমান', 'নুসরাত জাহান', 'ফাহিম চৌধুরী', 'আরিফ হোসেন', 'মিতু আক্তার', 'জুবায়ের ইসলাম', 'রুবেল মিয়া', 'সাদিয়া সুলতানা', 'ইমরান খান'];
        $members = collect($names)->map(function ($n, $i) {
            $u = User::query()->create(['name' => $n, 'phone' => '0181100000'.$i, 'password' => '5831', 'status' => UserStatus::Active, 'approved_at' => now()->subDays(30 - $i)]);
            $u->assignRole('member');

            return $u;
        });
        foreach (['নতুন সদস্য ১', 'নতুন সদস্য ২'] as $i => $n) {
            User::query()->create(['name' => $n, 'phone' => '0191100000'.$i, 'password' => '5831', 'status' => UserStatus::Pending])->assignRole('member');
        }

        $wallets = app(WalletService::class);
        foreach ($members as $i => $m) {
            $wallets->cashDeposit($m, (string) (300 + $i * 50), $admin, null, 'demo-'.$m->id);
        }
        $wallets->requestTopup($members[0], '500', PaymentMethod::Bkash, 'BK7X9QK2', '01811000000', null);
        $wallets->requestTopup($members[3], '300', PaymentMethod::Nagad, 'NG55TT01', null, null);

        $queue = app(QueueService::class);
        $matches = app(MatchService::class);
        // Six completed matches to build ratings.
        for ($round = 0; $round < 6; $round++) {
            $group = $members->shuffle()->take(4);
            foreach ($group as $p) {
                $queue->join($p);
            }
            $m = GameMatch::query()->where('status', 'ready')->latest('id')->first();
            $matches->start($m, $admin);
            $ids = $m->activePlayers()->get()->groupBy('team')->map->pluck('user_id');
            $winner = random_int(1, 2);
            $loserPts = random_int(8, 19);
            for ($i = 0; $i < 21 + $loserPts; $i++) {
                $team = $i < $loserPts * 2 ? ($i % 2 ? $winner : 3 - $winner) : $winner;
                $matches->recordPoint($m, $ids[$team][random_int(0, 1)], $admin);
            }
            $matches->complete($m, $admin);
        }
        // One live match + people waiting.
        foreach ($members->take(8) as $p) {
            if (! $queue->activeEntry($p)) {
                try {
                    $queue->join($p);
                } catch (\Throwable) {
                }
            }
        }
        $live = GameMatch::query()->where('status', 'ready')->oldest('id')->first();
        if ($live) {
            $matches->start($live, $admin);
            $ids = $live->activePlayers()->get()->groupBy('team')->map->pluck('user_id');
            foreach ([1, 2, 1, 1, 2, 1, 2, 2, 1, 1, 1, 2, 1] as $t) {
                $matches->recordPoint($live, $ids[$t][random_int(0, 1)], $admin);
            }
        }
        foreach ($members->slice(8) as $p) {
            try {
                $queue->join($p);
            } catch (\Throwable) {
            }
        }

        $book = app(FinanceBook::class);
        $cash = FinancialAccount::forMethod('cash')->id;
        $cat = fn ($s) => FinanceCategory::query()->where('slug', $s)->value('id');
        $book->record(['kind' => 'expense', 'direction' => 'out', 'amount' => '1450', 'financial_account_id' => $cash, 'category_id' => $cat('shuttlecock'), 'note' => 'Yonex Mavis 350 × 2']);
        $book->record(['kind' => 'expense', 'direction' => 'out', 'amount' => '800', 'financial_account_id' => $cash, 'category_id' => $cat('electricity')]);
        $book->record(['kind' => 'income', 'direction' => 'in', 'amount' => '2000', 'financial_account_id' => $cash, 'category_id' => $cat('donation'), 'party' => 'স্থানীয় শুভানুধ্যায়ী']);

        InventoryItem::query()->create(['name' => 'Yonex Mavis 350', 'category' => 'shuttlecock', 'quantity' => 4, 'low_stock_at' => 6, 'condition' => 'new', 'unit_cost' => 725]);
        InventoryItem::query()->create(['name' => 'Li-Ning র‍্যাকেট', 'category' => 'racket', 'quantity' => 6, 'condition' => 'good', 'unit_cost' => 1800]);
        InventoryItem::query()->create(['name' => 'কোর্ট নেট', 'category' => 'net', 'quantity' => 1, 'condition' => 'fair']);

        Notice::query()->create(['title' => 'শুক্রবার সন্ধ্যায় বিশেষ সেশন', 'body' => "এই শুক্রবার সন্ধ্যা ৭টা থেকে রাত ১১টা পর্যন্ত কোর্ট খোলা থাকবে।\nসবাইকে আমন্ত্রণ!", 'is_pinned' => true, 'published_at' => now(), 'created_by' => $admin->id]);
        Notice::query()->create(['title' => 'নতুন শাটলকক এসেছে', 'body' => 'Yonex Mavis 350 এখন থেকে ব্যবহার হবে।', 'published_at' => now()->subDay(), 'created_by' => $admin->id]);

        $t = app(TournamentService::class)->create(['name' => 'শীতকালীন কাপ ২০২৬', 'description' => 'ক্লাবের বার্ষিক ডাবলস টুর্নামেন্ট', 'format' => 'knockout', 'entry_fee' => 100, 'fee_mode' => 'wallet', 'registration_ends_at' => now()->addDays(10)], $admin);
        app(TournamentService::class)->setStatus($t, TournamentStatus::Registration, $admin);
        Auth::logout();
    }
}
