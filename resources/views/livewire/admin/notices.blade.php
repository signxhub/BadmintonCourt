<div class="space-y-5">
    <div class="flex items-end justify-between animate-fade-up">
        <h1 class="text-3xl font-bold tracking-tight">{{ __('ops.notices_title') }}</h1>
        <button x-data @click="$dispatch('open-modal', 'notice')" class="btn-primary btn-sm"><x-lucide-plus class="size-4" /> {{ __('ops.new_notice') }}</button>
    </div>
    <div class="space-y-3 stagger">
        @forelse ($notices as $n)
            @php $expired = $n->expires_at && $n->expires_at->isPast(); @endphp
            <div class="card {{ $n->is_pinned ? 'ring-2! ring-brand!' : '' }} {{ ! $n->published_at || $expired ? 'opacity-60' : '' }}" x-data>
                <div class="flex items-start gap-3">
                    <div class="flex-1 min-w-0">
                        <p class="font-bold">{{ $n->title }}</p>
                        <p class="text-xs text-ink-40">{{ $n->author->name }} · {{ $n->published_at ? ago($n->published_at) : __('ops.draft') }}@if ($expired) · {{ __('ops.expired') }}@endif</p>
                        <p class="text-sm mt-2 whitespace-pre-line">{{ $n->body }}</p>
                    </div>
                    <div class="flex flex-col gap-1">
                        <button wire:click="togglePin({{ $n->id }})" class="btn-icon {{ $n->is_pinned ? 'bg-brand' : '' }}" title="{{ __('ops.pin') }}"><x-lucide-pin class="size-4" /></button>
                        <button wire:click="togglePublish({{ $n->id }})" class="btn-icon" title="{{ $n->published_at ? __('ops.unpublish') : __('ops.publish_now') }}"><x-dynamic-component :component="$n->published_at ? 'lucide-eye-off' : 'lucide-send'" class="size-4" /></button>
                        <button class="btn-icon" title="{{ __('ops.share') }}" @click="navigator.clipboard.writeText(@js('*'.$n->title."*\n\n".$n->body."\n\n— ".brand_name().' · '.url('/'))); toast(@js(__('ops.copied')))"><x-lucide-share-2 class="size-4" /></button>
                    </div>
                </div>
            </div>
        @empty
            <div class="card"><x-empty icon="megaphone" :title="__('ops.no_notices')" /></div>
        @endforelse
    </div>
    <x-modal name="notice" :title="__('ops.new_notice')">
        <form wire:submit="create" class="space-y-3">
            <input wire:model="title" class="input" placeholder="{{ __('ops.notice_title') }}">
            @error('title') <p class="field-error">{{ $message }}</p> @enderror
            <textarea wire:model="body" rows="5" class="input h-auto! py-3" placeholder="{{ __('ops.notice_body') }}"></textarea>
            @error('body') <p class="field-error">{{ $message }}</p> @enderror
            <div class="flex gap-4 text-sm">
                <label class="flex items-center gap-2"><input type="checkbox" wire:model="pinned" class="size-4 accent-black"> {{ __('ops.pin') }}</label>
                <label class="flex items-center gap-2"><input type="checkbox" wire:model="publishNow" class="size-4 accent-black"> {{ __('ops.publish_now') }}</label>
            </div>
            <div><label class="label">{{ __('ops.expires_at') }}</label><input wire:model="expiresAt" type="date" class="input"></div>
            <button class="btn-primary w-full"><x-lucide-send class="size-4" /> {{ __('ui.save') }}</button>
        </form>
    </x-modal>
</div>
