<?php

namespace App\Livewire\Member;

use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class Home extends Component
{
    public function render()
    {
        $hour = now()->hour;
        $greeting = match (true) {
            $hour < 12 => __('ui.greeting_morning'),
            $hour < 17 => __('ui.greeting_afternoon'),
            default => __('ui.greeting_evening'),
        };

        return view('livewire.member.home', ['user' => auth()->user(), 'greeting' => $greeting])
            ->title(__('ui.nav_home'));
    }
}
