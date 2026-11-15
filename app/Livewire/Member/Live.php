<?php

namespace App\Livewire\Member;

use App\Domain\Match\LiveFeed;
use App\Models\Court;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class Live extends Component
{
    public function render(LiveFeed $feed)
    {
        $court = Court::main();
        if (! is_file(public_path("feed/court-{$court->id}.json"))) {
            $feed->publish($court);
        }

        return view('livewire.member.live', ['court' => $court])->title(__('match.live_title'));
    }
}
