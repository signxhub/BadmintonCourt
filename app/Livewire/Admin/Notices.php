<?php

namespace App\Livewire\Admin;

use App\Domain\Notify\Notifier;
use App\Livewire\Admin\Concerns\StaffAction;
use App\Models\Notice;
use App\Models\User;
use App\Support\Audit;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.admin')]
class Notices extends Component
{
    use StaffAction;

    public string $title = '';

    public string $body = '';

    public bool $pinned = false;

    public bool $publishNow = true;

    public ?string $expiresAt = null;

    public function mount(): void
    {
        $this->authorizeAny(['notice.manage']);
    }

    public function create(Notifier $notifier): void
    {
        $this->validate(['title' => 'required|string|max:150', 'body' => 'required|string|max:5000', 'expiresAt' => 'nullable|date|after:today']);
        $n = Notice::query()->create([
            'title' => $this->title, 'body' => $this->body, 'is_pinned' => $this->pinned,
            'published_at' => $this->publishNow ? now() : null, 'expires_at' => $this->expiresAt, 'created_by' => auth()->id(),
        ]);
        Audit::log('notice.created', $n);
        if ($n->published_at) {
            $notifier->send(User::query()->where('status', 'active')->get(), __('notify.notice_title'), $n->title, route('home'), 'megaphone');
        }
        $this->reset('title', 'body', 'pinned', 'expiresAt');
        $this->dispatch('close-modal', name: 'notice');
        $this->dispatch('toast', message: __('ops.saved'));
    }

    public function togglePin(int $id): void
    {
        $n = Notice::query()->findOrFail($id);
        $n->forceFill(['is_pinned' => ! $n->is_pinned])->save();
    }

    public function togglePublish(int $id, Notifier $notifier): void
    {
        $n = Notice::query()->findOrFail($id);
        $publishing = ! $n->published_at;
        $n->forceFill(['published_at' => $publishing ? now() : null])->save();
        Audit::log($publishing ? 'notice.published' : 'notice.unpublished', $n);
        if ($publishing) {
            $notifier->send(User::query()->where('status', 'active')->get(), __('notify.notice_title'), $n->title, route('home'), 'megaphone');
        }
    }

    public function render()
    {
        return view('livewire.admin.notices', ['notices' => Notice::query()->with('author')->latest()->limit(50)->get()])->title(__('ops.notices_title'));
    }
}
