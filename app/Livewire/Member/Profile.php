<?php

namespace App\Livewire\Member;

use App\Support\ImageStore;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('layouts.app')]
class Profile extends Component
{
    use WithFileUploads;

    public string $name = '';

    public ?string $playingHand = null;

    public $avatar;

    public function mount(): void
    {
        $user = auth()->user();
        $this->name = $user->name;
        $this->playingHand = $user->playing_hand;
    }

    public function updatedAvatar(): void
    {
        $this->validate(['avatar' => ['image', 'max:8192']]);
        $user = auth()->user();
        $old = $user->avatar_path;
        $user->forceFill(['avatar_path' => ImageStore::store($this->avatar, 'avatars', 400)])->save();
        if ($old) {
            Storage::disk('public')->delete($old);
        }
        $this->reset('avatar');
        $this->dispatch('toast', message: __('ui.profile_saved'));
    }

    public function save(): void
    {
        $this->validate([
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'playingHand' => ['nullable', 'in:right,left'],
        ]);
        auth()->user()->forceFill(['name' => trim($this->name), 'playing_hand' => $this->playingHand])->save();
        $this->dispatch('toast', message: __('ui.profile_saved'));
    }

    public function render()
    {
        return view('livewire.member.profile', ['user' => auth()->user()])->title(__('ui.profile_title'));
    }
}
