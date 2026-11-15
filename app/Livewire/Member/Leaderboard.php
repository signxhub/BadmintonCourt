<?php

namespace App\Livewire\Member;

use App\Domain\Rating\PlayerStats;
use App\Domain\Rating\RatingService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('layouts.app')]
class Leaderboard extends Component
{
    #[Url]
    public string $tab = 'qualified';

    public function render(RatingService $ratings, PlayerStats $stats)
    {
        $rows = $ratings->leaderboard($this->tab === 'qualified');

        return view('livewire.member.leaderboard', [
            'rows' => $rows,
            'min' => (int) setting('club.qualified_min_matches'),
            'achievements' => $stats->achievements(),
        ])->title(__('match.leaderboard_title'));
    }
}
