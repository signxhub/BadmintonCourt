<?php

namespace App\Support;

use function Livewire\on;
use function Livewire\store;

/**
 * Demo club: every action works as usual (DemoLock rolls the changes back),
 * but outside the court console the visitor is told nothing is saved.
 */
final class DemoGuard
{
    public static function register(): void
    {
        on('call', function ($component, $method) {
            if (! Demo::active() || Demo::open($component->getName()) || Demo::viewOnly($method)) {
                return;
            }

            return function () use ($component) {
                // Swap the action's own "saved" toast for the demo notice.
                $events = array_filter(store($component)->get('dispatched', []), fn ($e) => $e->serialize()['name'] !== 'toast');
                store($component)->set('dispatched', array_values($events));
                $component->dispatch('toast', message: __('ui.demo_not_saved'), type: 'demo');
            };
        });
    }
}
