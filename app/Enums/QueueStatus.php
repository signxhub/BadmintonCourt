<?php

namespace App\Enums;

enum QueueStatus: string
{
    case Waiting = 'waiting';
    case Assigned = 'assigned';
    case Done = 'done';
    case Left = 'left';
    case Removed = 'removed';

    public function isActive(): bool
    {
        return $this === self::Waiting || $this === self::Assigned;
    }
}
