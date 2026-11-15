<?php

namespace App\Domain\Match;

use App\Domain\Wallet\WalletLedger;
use App\Enums\MatchStatus;
use App\Enums\WalletTxType;
use App\Models\ClubDay;
use App\Models\DayPass;
use App\Models\GameMatch;
use App\Models\MatchPlayer;
use App\Models\User;
use App\Support\Audit;
use App\Support\Money;
use Carbon\CarbonInterface;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Club days and the daily fee.
 *
 * Staff open a day and close it with a button, so a session that runs past
 * midnight is still one day. While a day is open a member may pay the daily
 * fee once; every match they play that day is then free. Everyone else pays
 * the match fee per match (nothing at all when the match fee is 0). Fees are
 * always charged: a wallet without money goes negative and staff collect the
 * dues in cash later.
 */
class ClubDayService
{
    public function __construct(
        private WalletLedger $ledger,
    ) {}

    private function fail(string $key, array $r = []): never
    {
        throw ValidationException::withMessages(['day' => __($key, $r)]);
    }

    public function current(): ?ClubDay
    {
        return ClubDay::current();
    }

    /** Start of the playing day: the open club day, else midnight. */
    public function since(): CarbonInterface
    {
        return $this->current()?->started_at ?? today();
    }

    public function dayFee(): string
    {
        return number_format((float) setting('club.day_fee', 0), 2, '.', '');
    }

    public function dayFeeEnabled(): bool
    {
        return (float) $this->dayFee() > 0;
    }

    public function start(User $actor): ClubDay
    {
        abort_unless($actor->can('match.start'), 403);
        if ($this->current()) {
            $this->fail('match.day_already_open');
        }
        try {
            $day = ClubDay::query()->create(['started_at' => now(), 'started_by' => $actor->id, 'open_lock' => 1]);
        } catch (QueryException) {
            $this->fail('match.day_already_open');
        }
        Audit::log('day.started', $day);

        return $day;
    }

    public function end(User $actor): ClubDay
    {
        abort_unless($actor->can('match.start'), 403);
        $day = $this->current() ?? $this->fail('match.day_not_open');
        $day->forceFill(['ended_at' => now(), 'ended_by' => $actor->id, 'open_lock' => null])->save();
        Audit::log('day.ended', $day, $this->summary($day));

        return $day;
    }

    public function passFor(User $user, ?ClubDay $day = null): ?DayPass
    {
        $day ??= $this->current();

        return $day ? DayPass::query()->where('club_day_id', $day->id)->where('user_id', $user->id)->first() : null;
    }

    /** Pay the daily fee from the wallet for the open day. */
    public function buyPass(User $user, ?User $actor = null): DayPass
    {
        $actor ??= $user;
        if ($actor->isNot($user)) {
            abort_unless($actor->can('payment.collect'), 403);
        }
        if (! $user->isActive()) {
            $this->fail('match.queue_inactive');
        }
        if (! $this->dayFeeEnabled()) {
            $this->fail('match.day_fee_off');
        }

        return DB::transaction(function () use ($user, $actor) {
            $day = ClubDay::query()->whereNull('ended_at')->lockForUpdate()->latest('id')->first() ?? $this->fail('match.day_not_open');
            if ($this->passFor($user, $day)) {
                $this->fail('match.day_pass_exists');
            }
            $fee = $this->dayFee();
            $tx = $this->ledger->debit($user, WalletTxType::DayFee, $fee, "day:{$day->id}:user:{$user->id}", [
                'method' => 'wallet', 'source' => $day, 'actor_id' => $actor->id, 'allow_negative' => true,
                'note' => __('wallet.day_fee_note', ['date' => bn_digits($day->started_at->format('d/m/Y'))]),
            ]);
            $pass = DayPass::query()->create([
                'club_day_id' => $day->id, 'user_id' => $user->id, 'amount' => $fee,
                'wallet_transaction_id' => $tx->id, 'created_by' => $actor->id,
            ]);
            Audit::log('day.pass_bought', $user, ['day' => $day->id, 'amount' => $fee] + ($actor->isNot($user) ? ['by' => $actor->id] : []));

            return $pass;
        });
    }

    /** @return array{matches:int, passes:int, day_fees:int, match_fees:int, players:int} amounts in paisa */
    public function summary(ClubDay $day): array
    {
        $until = $day->ended_at ?? now();
        $matches = GameMatch::query()->where('status', MatchStatus::Completed)->whereBetween('ended_at', [$day->started_at, $until]);
        $matchIds = (clone $matches)->pluck('id');

        return [
            'matches' => $matchIds->count(),
            'passes' => $day->passes()->count(),
            'day_fees' => Money::sumToPaisa($day->passes()->sum('amount')),
            'match_fees' => Money::sumToPaisa(MatchPlayer::query()->whereIn('match_id', $matchIds)->sum('fee_amount')),
            'players' => MatchPlayer::query()->whereIn('match_id', $matchIds)->where('status', 'active')->distinct('user_id')->count('user_id'),
        ];
    }
}
