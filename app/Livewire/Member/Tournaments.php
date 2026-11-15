<?php

namespace App\Livewire\Member;

use App\Models\Tournament;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class Tournaments extends Component
{
    public function render()
    {
        return view('livewire.member.tournaments', [
            'tournaments' => Tournament::query()->where('status', '!=', 'draft')->withCount(['teams' => fn ($q) => $q->where('status', 'confirmed')])
                ->with('champion')->latest()->get(),
        ])->title(__('tournament.title'));
    }
}
