<?php

namespace App\Livewire\Member;

use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
class Notifications extends Component
{
    use WithPagination;

    public function markAll(): void
    {
        auth()->user()->unreadNotifications->markAsRead();
    }

    public function open(string $id)
    {
        $n = auth()->user()->notifications()->findOrFail($id);
        $n->markAsRead();

        return $n->data['url'] ? $this->redirect($n->data['url'], navigate: true) : null;
    }

    public function render()
    {
        return view('livewire.member.notifications', [
            'items' => auth()->user()->notifications()->paginate(20),
        ])->title(__('notify.title'));
    }
}
