<?php

namespace App\Enums;

enum WalletTxType: string
{
    case Deposit = 'deposit';
    case MatchFee = 'match_fee';
    case Refund = 'refund';
    case Adjustment = 'adjustment';
    case TournamentFee = 'tournament_fee';
    case DayFee = 'day_fee';

    public function label(): string
    {
        return __('wallet.type_'.$this->value);
    }

    public function icon(): string
    {
        return match ($this) {
            self::Deposit => 'arrow-down-left',
            self::MatchFee => 'feather',
            self::Refund => 'undo-2',
            self::Adjustment => 'scale',
            self::TournamentFee => 'trophy',
            self::DayFee => 'calendar-check',
        };
    }
}
