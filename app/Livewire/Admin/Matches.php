<?php

namespace App\Livewire\Admin;

use App\Livewire\Admin\Concerns\StaffAction;
use App\Models\GameMatch;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.admin')]
class Matches extends Component
{
    use StaffAction, WithPagination;

    #[Url]
    public string $status = '';

    public function mount(): void
    {
        $this->authorizeAny(['match.start', 'match.complete', 'score.edit', 'score.correct_completed', 'queue.edit']);
    }

    public function render()
    {
        return view('livewire.admin.matches', [
            'matches' => GameMatch::query()->with(['activePlayers.user', 'games', 'tournament', 'team1', 'team2'])
                ->when($this->status, fn ($q) => $q->where('status', $this->status))->latest('id')->paginate(25),
        ])->title(__('match.matches_title'));
    }
}
