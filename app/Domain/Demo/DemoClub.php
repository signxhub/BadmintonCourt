<?php

namespace App\Domain\Demo;

use App\Domain\Match\MatchService;
use App\Domain\Match\QueueService;
use App\Domain\Match\ScoreState;
use App\Domain\Tournament\TournamentService;
use App\Domain\Wallet\WalletService;
use App\Enums\MatchStatus;
use App\Enums\TournamentStatus;
use App\Enums\UserStatus;
use App\Models\GameMatch;
use App\Models\InventoryItem;
use App\Models\Notice;
use App\Models\Tournament;
use App\Models\User;
use App\Support\Settings;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Fills the public demo club and keeps it alive: members with wallets, a few
 * finished matches, a match being played and people waiting in the queue.
 * Safe to run again and again (hourly) – it only adds what is missing.
 */
class DemoClub
{
    public const ADMIN_PHONE = '01901234567';

    public const ADMIN_PIN = '334455';

    public const CLUB_NAME = 'শাটল সিটি';

    private const NAMES = ['তানভীর আহমেদ', 'সাকিব রহমান', 'নুসরাত জাহান', 'ফাহিম চৌধুরী', 'আরিফ হোসেন', 'মিতু আক্তার',
        'জুবায়ের ইসলাম', 'রুবেল মিয়া', 'সাদিয়া সুলতানা', 'ইমরান খান', 'রাফি হাসান', 'তাসনিম আরা'];

    public function __construct(private MatchService $matches, private QueueService $queue, private WalletService $wallets) {}

    public function ensure(): string
    {
        $this->brand();
        $admin = $this->admin();
        Auth::login($admin);
        try {
            $members = $this->members($admin);
            $played = $this->history($admin, $members);
            $live = $this->live($admin, $members);
            $waiting = $this->waiting($members);
            $this->extras($admin);
        } finally {
            Auth::logout();
            app(Settings::class)->flush(); // the website must see the demo's name at once
        }

        return sprintf('demo: %d members, %d finished matches, live match #%d, %d waiting', $members->count(), $played, $live?->id ?? 0, $waiting);
    }

    private function admin(): User
    {
        $u = User::query()->where('phone', self::ADMIN_PHONE)->first()
            ?? User::query()->create(['name' => 'ডেমো ম্যানেজার', 'phone' => self::ADMIN_PHONE, 'password' => self::ADMIN_PIN,
                'pin_length' => strlen(self::ADMIN_PIN), 'status' => UserStatus::Active, 'approved_at' => now()]);
        // The PIN is published on the product site: keep it working.
        if (! Hash::check(self::ADMIN_PIN, $u->password) || $u->status !== UserStatus::Active || $u->must_change_pin) {
            $u->forceFill(['password' => self::ADMIN_PIN, 'pin_length' => strlen(self::ADMIN_PIN), 'status' => UserStatus::Active, 'must_change_pin' => false])->save();
        }
        if (! $u->hasRole('admin')) {
            $u->assignRole('admin');
        }

        return $u;
    }

    /** @return Collection<int, User> */
    private function members(User $admin): Collection
    {
        return collect(self::NAMES)->map(function ($name, $i) use ($admin) {
            $phone = '0181200'.str_pad((string) $i, 4, '0', STR_PAD_LEFT);
            $u = User::query()->where('phone', $phone)->first();
            if (! $u) {
                $u = User::query()->create(['name' => $name, 'phone' => $phone, 'password' => '5831', 'status' => UserStatus::Active, 'approved_at' => now()->subDays(40 - $i)]);
                $u->assignRole('member');
                $this->wallets->cashDeposit($u, (string) (400 + $i * 50), $admin, null, 'demo-'.$u->id);
            }

            return $u;
        });
    }

    private function history(User $admin, Collection $members): int
    {
        $done = GameMatch::query()->where('status', MatchStatus::Completed)->count();
        for ($n = $done; $n < 5; $n++) {
            if ($this->running()) {
                break;              // never disturb a match someone is playing
            }
            $four = $members->shuffle()->take(4);
            $m = $this->matches->createManual($four->pluck('id')->all(), $four->take(2)->pluck('id')->all(), $admin);
            $this->play($m, $admin, random_int(10, 20), random_int(1, 2), true);
            try {
                $this->matches->complete($m->fresh(), $admin);
            } catch (Throwable) {
                break;
            }
        }

        return GameMatch::query()->where('status', MatchStatus::Completed)->count();
    }

    private function live(User $admin, Collection $members): ?GameMatch
    {
        if ($m = $this->running()) {
            return $m;
        }
        // Free players: not waiting in the queue and not in a ready match.
        $busy = $this->queue->ordered()->pluck('user_id')->all();
        $four = $members->reject(fn ($u) => in_array($u->id, $busy, true))->shuffle()->take(4);
        if ($four->count() < 4) {
            return null;
        }
        try {
            $m = $this->matches->createManual($four->pluck('id')->all(), $four->take(2)->pluck('id')->all(), $admin);
            $this->play($m, $admin, random_int(9, 15), random_int(1, 2), false);

            return $m->fresh();
        } catch (Throwable) {
            return null;
        }
    }

    private function waiting(Collection $members): int
    {
        $inMatch = GameMatch::query()->whereIn('status', [MatchStatus::InProgress, MatchStatus::Ready])
            ->with('activePlayers')->get()->flatMap(fn ($m) => $m->activePlayers->pluck('user_id'))->all();
        foreach ($members->shuffle() as $u) {
            if ($this->queue->ordered()->count() >= 5) {
                break;
            }
            if (in_array($u->id, $inMatch, true) || $this->queue->activeEntry($u)) {
                continue;
            }
            try {
                $this->queue->join($u);
            } catch (Throwable) {
            }
        }

        return $this->queue->ordered()->count();
    }

    /** The demo has its own identity – not the ChapDe club's. */
    private function brand(): void
    {
        $settings = app(Settings::class);
        $logo = 'brand/demo-club-icon.svg';
        if (! Storage::disk('public')->exists($logo)) {
            Storage::disk('public')->put($logo, (string) file_get_contents(resource_path('demo/club-logo.svg')));
        }
        foreach (['brand.name' => self::CLUB_NAME, 'brand.name_bn' => self::CLUB_NAME, 'brand.tagline' => 'ব্যাডমিন্টন ক্লাব – ডেমো', 'brand.logo' => $logo] as $key => $value) {
            if (setting($key) !== $value) {
                $settings->set($key, $value);
                if ($key === 'brand.logo') {
                    $settings->set('brand.logo_version', (int) setting('brand.logo_version', 1) + 1);
                }
            }
        }
    }

    private function extras(User $admin): void
    {
        if (! Notice::query()->exists()) {
            Notice::query()->create(['title' => 'শুক্রবার সন্ধ্যায় বিশেষ সেশন', 'body' => "এই শুক্রবার সন্ধ্যা ৭টা থেকে রাত ১১টা পর্যন্ত কোর্ট খোলা থাকবে।\nসবাইকে আমন্ত্রণ!", 'is_pinned' => true, 'published_at' => now(), 'created_by' => $admin->id]);
            Notice::query()->create(['title' => 'নতুন শাটলকক এসেছে', 'body' => 'Yonex Mavis 350 এখন থেকে ব্যবহার হবে।', 'published_at' => now()->subDay(), 'created_by' => $admin->id]);
        }
        if (! InventoryItem::query()->exists()) {
            InventoryItem::query()->create(['name' => 'Yonex Mavis 350', 'category' => 'shuttlecock', 'quantity' => 4, 'low_stock_at' => 6, 'condition' => 'new', 'unit_cost' => 725]);
            InventoryItem::query()->create(['name' => 'Li-Ning র‍্যাকেট', 'category' => 'racket', 'quantity' => 6, 'condition' => 'good', 'unit_cost' => 1800]);
        }
        if (! Tournament::query()->exists()) {
            $t = app(TournamentService::class)->create(['name' => 'শীতকালীন কাপ ২০২৬', 'description' => 'ক্লাবের বার্ষিক ডাবলস টুর্নামেন্ট', 'format' => 'knockout', 'entry_fee' => 100, 'fee_mode' => 'wallet', 'registration_ends_at' => now()->addDays(10)], $admin);
            app(TournamentService::class)->setStatus($t, TournamentStatus::Registration, $admin);
        }
    }

    private function running(): ?GameMatch
    {
        return GameMatch::query()->where('status', MatchStatus::InProgress)->latest('id')->first();
    }

    /**
     * Plays rallies the way the console does (service over in side-out scoring).
     * With `$finish` it keeps going – mostly for `$winner` – until the match is decided.
     */
    private function play(GameMatch $m, User $admin, int $rallies, int $winner, bool $finish): void
    {
        $ids = $m->activePlayers()->get()->groupBy('team')->map->pluck('user_id');
        for ($i = 0; $finish ? $i < 300 : $i < $rallies; $i++) {
            $s = ScoreState::for($m->fresh());
            if ($s->isDecided()) {
                return;
            }
            $team = $finish && $i >= $rallies ? (random_int(1, 10) <= 8 ? $winner : 3 - $winner) : random_int(1, 2);
            try {
                if (! $s->rules->isSideOut()) {
                    $this->matches->recordPoint($m, $ids[$team][random_int(0, count($ids[$team]) - 1)], $admin);

                    continue;
                }
                if ($s->serveNeedsSetup || ! $s->servingTeam) {
                    $this->matches->setServe($m, $ids[1][0], $ids[2][0], $admin);
                    $s = ScoreState::for($m->fresh());
                }
                $team === $s->servingTeam
                    ? $this->matches->recordPoint($m, $s->server, $admin)
                    : $this->matches->serviceOver($m, $admin);
            } catch (Throwable) {
                return;
            }
        }
    }
}
