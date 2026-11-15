<?php

namespace App\Livewire\Member;

use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class ComingSoon extends Component
{
    public string $titleKey = 'coming_soon';

    public function mount(string $titleKey = 'coming_soon'): void
    {
        $this->titleKey = $titleKey;
    }

    public function render()
    {
        return view('livewire.member.coming-soon')->title(__('ui.'.$this->titleKey));
    }
}
