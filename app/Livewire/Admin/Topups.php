<?php

namespace App\Livewire\Admin;

use App\Domain\Wallet\WalletService;
use App\Livewire\Admin\Concerns\StaffAction;
use App\Models\TopupRequest;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.admin')]
class Topups extends Component
{
    use StaffAction, WithPagination;

    #[Url]
    public string $status = 'pending';

    public ?int $rejecting = null;

    public string $note = '';

    public function mount(): void
    {
        $this->authorizeAny(['topup.verify']);
    }

    public function approve(int $id, WalletService $wallets): void
    {
        $this->attempt(fn () => $wallets->approveTopup(TopupRequest::query()->findOrFail($id), auth()->user()), 'wallet.topup_approved');
    }

    public function askReject(int $id): void
    {
        $this->rejecting = $id;
        $this->note = '';
        $this->dispatch('open-modal', name: 'reject');
    }

    public function reject(WalletService $wallets): void
    {
        $this->validate(['note' => ['required', 'string', 'max:300']]);
        if ($this->attempt(fn () => $wallets->rejectTopup(TopupRequest::query()->findOrFail($this->rejecting), auth()->user(), $this->note), 'wallet.topup_rejected')) {
            $this->dispatch('close-modal', name: 'reject');
        }
    }

    public function render()
    {
        return view('livewire.admin.topups', [
            'requests' => TopupRequest::query()->with(['user.wallet', 'reviewer'])->where('status', $this->status)->latest()->paginate(20),
            'counts' => TopupRequest::query()->selectRaw('status, count(*) c')->groupBy('status')->pluck('c', 'status'),
        ])->title(__('wallet.topups_title'));
    }
}
