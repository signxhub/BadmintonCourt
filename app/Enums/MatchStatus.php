<?php

namespace App\Enums;

enum MatchStatus: string
{
    case Open = 'open';
    case Waiting = 'waiting';
    case Full = 'full';
    case Confirmed = 'confirmed';
    case Ready = 'ready';
    case InProgress = 'in_progress';
    case Completed = 'completed';
    case Cancelled = 'cancelled';
    case Abandoned = 'abandoned';
    case NoShow = 'no_show';

    /** Allowed transitions — anything else is rejected by the backend. */
    public function canTransitionTo(self $to): bool
    {
        return in_array($to, match ($this) {
            self::Open => [self::Waiting, self::Full, self::Cancelled],
            self::Waiting => [self::Full, self::Cancelled],
            self::Full => [self::Waiting, self::Confirmed, self::Ready, self::Cancelled],
            self::Confirmed => [self::Ready, self::Cancelled],
            self::Ready => [self::InProgress, self::Full, self::Cancelled, self::NoShow],
            self::InProgress => [self::Completed, self::Abandoned],
            default => [],
        }, true);
    }

    public function isTerminal(): bool
    {
        return in_array($this, [self::Completed, self::Cancelled, self::Abandoned, self::NoShow], true);
    }

    public function isPending(): bool
    {
        return in_array($this, [self::Open, self::Waiting, self::Full, self::Confirmed, self::Ready], true);
    }

    public function label(): string
    {
        return __('match.status_'.$this->value);
    }

    public static function pending(): array
    {
        return [self::Open, self::Waiting, self::Full, self::Confirmed, self::Ready];
    }
}
