<?php

namespace App\Support;

/**
 * The public demo club (/demo by default). Visitors may look at everything and
 * run matches from the court console; nothing else they do is saved.
 */
final class Demo
{
    /** Livewire components whose actions are saved in the demo. */
    public const OPEN = ['admin.console', 'auth.login', 'auth.confirm-pin'];

    public static function active(): bool
    {
        $slug = Tenancy::current();

        return $slug !== null && $slug === config('chapde.demo_club');
    }

    public static function open(string $component): bool
    {
        return in_array($component, self::OPEN, true);
    }

    /** Methods that only change what is on screen (tabs, modals, paging) – allowed everywhere. */
    public static function viewOnly(string $method): bool
    {
        return (bool) preg_match('/^(\$|open|close|show|hide|select|tab|filter|sort|search|load|refresh|cancel|back|view|toggle|expand|collapse|gotoPage|nextPage|previousPage|setPage|resetPage)/', $method);
    }
}
