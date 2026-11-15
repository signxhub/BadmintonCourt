<div class="space-y-4 stagger">
    <div class="card-yellow flex items-center gap-4">
        <label class="relative cursor-pointer group shrink-0">
            <x-avatar :user="$user" size="size-20" class="text-2xl! ring-4! ring-ink!" />
            <span class="absolute -bottom-1 -right-1 grid place-items-center size-8 rounded-full bg-ink text-brand transition group-hover:scale-110">
                <x-lucide-camera class="size-4" wire:loading.remove wire:target="avatar" />
                <x-lucide-loader-circle class="size-4 animate-spin" wire:loading wire:target="avatar" />
            </span>
            <input type="file" accept="image/*" class="sr-only" wire:model="avatar">
        </label>
        <div class="min-w-0">
            <h1 class="text-2xl font-extrabold truncate">{{ $user->name }}</h1>
            <p class="font-medium num">{{ bn_digits($user->phone) }}</p>
            <div class="flex flex-wrap gap-1.5 mt-2">
                <span class="badge-black">{{ $user->roleLabel() }}</span>
                @if ($user->approved_at)
                    <span class="badge bg-paper/60">{{ __('ui.member_since') }} {{ bn_digits($user->approved_at->format('d/m/Y')) }}</span>
                @endif
            </div>
        </div>
    </div>
    @error('avatar') <p class="field-error">{{ $message }}</p> @enderror

    <form wire:submit="save" class="card space-y-4">
        <div>
            <label class="label" for="pname">{{ __('ui.full_name') }}</label>
            <input id="pname" wire:model="name" class="input">
            @error('name') <p class="field-error">{{ $message }}</p> @enderror
        </div>
        <div>
            <span class="label">{{ __('ui.playing_hand') }}</span>
            <div class="flex gap-2">
                @foreach (['right' => 'hand_right', 'left' => 'hand_left'] as $v => $l)
                    <button type="button" wire:click="$set('playingHand', '{{ $v }}')" class="chip {{ $playingHand === $v ? 'chip-active' : '' }}">
                        <x-lucide-hand class="size-4 {{ $v === 'left' ? '-scale-x-100' : '' }}" /> {{ __('ui.'.$l) }}
                    </button>
                @endforeach
            </div>
        </div>
        <button class="btn-dark w-full">
            <x-lucide-loader-circle wire:loading wire:target="save" class="size-4 animate-spin" /> {{ __('ui.save') }}
        </button>
    </form>

    <div class="card p-2!">
        <a href="{{ route('pin.change') }}" wire:navigate class="flex items-center gap-3 h-14 px-3 rounded-2xl hover:bg-ink-3 transition">
            <span class="grid place-items-center size-10 rounded-xl bg-ink-5"><x-lucide-key-round class="size-5" /></span>
            <span class="flex-1 font-medium">{{ __('ui.change_pin') }}</span>
            <x-lucide-chevron-right class="size-5 text-ink-40" />
        </a>
        <form method="POST" action="{{ route('logout') }}">@csrf
            <button class="w-full flex items-center gap-3 h-14 px-3 rounded-2xl hover:bg-ink-3 transition text-left">
                <span class="grid place-items-center size-10 rounded-xl bg-ink-5"><x-lucide-log-out class="size-5" /></span>
                <span class="flex-1 font-medium">{{ __('ui.logout') }}</span>
            </button>
        </form>
    </div>
</div>
