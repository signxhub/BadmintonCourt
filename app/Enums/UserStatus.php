<?php

namespace App\Enums;

enum UserStatus: string
{
    case Pending = 'pending';
    case Active = 'active';
    case Suspended = 'suspended';
    case Left = 'left';

    public function label(): string
    {
        return __('ui.status_'.$this->value);
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Active => 'badge-yellow',
            self::Pending => 'badge-outline',
            self::Suspended => 'badge-black',
            self::Left => 'badge-muted',
        };
    }
}
