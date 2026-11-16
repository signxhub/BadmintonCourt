<div class="space-y-5" wire:poll.20s>
    <div class="animate-fade-up">
        <h1 class="text-3xl font-bold tracking-tight">{{ __('wallet.topups_title') }}</h1>
        <p class="text-ink-60">{{ __('wallet.topups_subtitle') }}</p>
    </div>
    <div class="flex gap-2">
        @foreach (['pending', 'approved', 'rejected'] as $s)
            <button wire:click="$set('status', '{{ $s }}')" class="chip {{ $status === $s ? 'chip-active' : '' }}">{{ __('wallet.status_'.$s) }} <span class="num opacity-70">{{ bn_digits($counts[$s] ?? 0) }}</span></button>
        @endforeach
    </div>
    <div class="grid md:grid-cols-2 xl:grid-cols-3 gap-4 stagger">
        @forelse ($requests as $r)
            <div class="card space-y-3" wire:key="t-{{ $r->id }}">
                <div class="flex items-center gap-3">
                    <x-avatar :user="$r->user" size="size-10" />
                    <div class="flex-1 min-w-0"><p class="font-semibold truncate">{{ $r->user->name }}</p><p class="text-xs text-ink-60 num">{{ bn_digits($r->user->phone) }}</p></div>
                    <p class="text-2xl font-bold num">{{ taka($r->amount) }}</p>
                </div>
                <dl class="grid grid-cols-2 gap-2 text-sm">
                    <div class="rounded-xl bg-ink-3 p-2.5"><dt class="text-xs text-ink-60">{{ __('wallet.method') }}</dt><dd class="font-semibold">{{ $r->method->label() }}</dd></div>
                    <div class="rounded-xl bg-ink-3 p-2.5"><dt class="text-xs text-ink-60">{{ __('wallet.trx_id') }}</dt><dd class="font-mono font-semibold truncate">{{ $r->trx_id ?? '–' }}</dd></div>
                    @if ($r->sender_number)<div class="rounded-xl bg-ink-3 p-2.5 col-span-2"><dt class="text-xs text-ink-60">{{ __('wallet.sender_number') }}</dt><dd class="font-semibold num">{{ $r->sender_number }}</dd></div>@endif
                </dl>
                @if ($r->receipt_path)
                    <a href="{{ route('files.receipt', ['topup', $r->id]) }}" target="_blank" class="block rounded-2xl overflow-hidden ring-1 ring-ink-10"><img src="{{ route('files.receipt', ['topup', $r->id]) }}" class="w-full h-32 object-cover" alt=""></a>
                @endif
                <p class="text-xs text-ink-40">{{ ago($r->created_at) }}@if ($r->reviewer) · {{ $r->reviewer->name }}@endif @if ($r->review_note) · {{ $r->review_note }}@endif</p>
                @if ($r->status === 'pending')
                    <div class="grid grid-cols-2 gap-2">
                        <button wire:click="approve({{ $r->id }})" wire:confirm="{{ taka($r->amount) }} → {{ $r->user->name }}?" class="btn-primary"><x-lucide-check class="size-5" /> {{ __('wallet.verify') }}</button>
                        <button wire:click="askReject({{ $r->id }})" class="btn-outline"><x-lucide-x class="size-5" /> {{ __('wallet.reject') }}</button>
                    </div>
                @endif
            </div>
        @empty
            <div class="card md:col-span-2 xl:col-span-3"><x-empty icon="inbox" :title="__('wallet.no_pending')" /></div>
        @endforelse
    </div>
    {{ $requests->links() }}

    <x-modal name="reject" :title="__('wallet.reject')">
        <form wire:submit="reject" class="space-y-3">
            <input wire:model="note" class="input" placeholder="{{ __('wallet.reject_reason') }}">
            @error('note') <p class="field-error">{{ $message }}</p> @enderror
            <button class="btn-dark w-full">{{ __('wallet.reject') }}</button>
        </form>
    </x-modal>
</div>
