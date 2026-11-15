<?php

namespace App\Livewire\Member;

use App\Domain\Rating\PlayerStats;
use App\Models\User;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class PlayerProfile extends Component
{
    public User $user;

    public function render(PlayerStats $stats)
    {
        $data = $stats->for($this->user);
        $ach = array_keys(array_filter($stats->achievements(), fn ($uid) => $uid === $this->user->id));

        return view('livewire.member.player-profile', $data + ['achievements' => $ach])->title($this->user->name);
    }
}
