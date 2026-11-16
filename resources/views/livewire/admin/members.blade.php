<div class="space-y-5">
    <div class="flex flex-wrap items-end justify-between gap-3 animate-fade-up">
        <div>
            <h1 class="text-3xl font-extrabold tracking-tight">{{ __('ui.members_title') }}</h1>
            <p class="text-sm text-ink-60 num">{{ bn_digits($members->total()) }} {{ __('ui.nav_members') }}</p>
        </div>
        @if (auth()->user()->isAdmin() || auth()->user()->can('member.approve'))
            <button wire:click="openAdd" class="btn-primary"><x-lucide-user-plus class="size-5" /> {{ __('ui.add_member') }}</button>
        @endif
    </div>

    <div class="card p-3! flex flex-col lg:flex-row gap-3 animate-fade-up">
        <div class="relative flex-1">
            <x-lucide-search class="absolute left-4 top-1/2 -translate-y-1/2 size-5 text-ink-40" />
            <input wire:model.live.debounce.300ms="q" placeholder="{{ __('ui.search_placeholder') }}" class="input pl-12">
        </div>
        <div class="flex gap-2 overflow-x-auto -mx-1 px-1 pb-1 lg:pb-0">
            <button wire:click="$set('status', '')" class="chip shrink-0 {{ $status === '' ? 'chip-active' : '' }}">{{ __('ui.all') }}</button>
            @foreach ($statuses as $s)
                <button wire:click="$set('status', '{{ $s->value }}')" class="chip shrink-0 {{ $status === $s->value ? 'chip-active' : '' }}">{{ $s->label() }}</button>
            @endforeach
            <span class="w-px bg-ink-10 shrink-0 mx-1"></span>
            @foreach (['admin' => 'role_admin', 'manager' => 'role_manager', 'member' => 'role_member'] as $r => $l)
                <button wire:click="$set('role', '{{ $role === $r ? '' : $r }}')" class="chip shrink-0 {{ $role === $r ? 'chip-active' : '' }}">{{ __('ui.'.$l) }}</button>
            @endforeach
        </div>
    </div>

    <div class="card p-0! overflow-hidden" wire:loading.class="opacity-60" wire:target="q,status,role">
        <ul class="divide-y divide-ink-5 stagger">
            @forelse ($members as $m)
                <li wire:key="m-{{ $m->id }}" class="flex items-center gap-3 px-4 py-3 hover:bg-ink-3 transition">
                    <button wire:click="select({{ $m->id }})" class="flex flex-1 min-w-0 items-center gap-3 text-left">
                        <x-avatar :user="$m" size="size-11" />
                        <div class="min-w-0 flex-1">
                            <p class="font-semibold truncate flex items-center gap-1.5">
                                {{ $m->name }}
                                @if ($m->security_locked || $m->isTemporarilyLocked()) <x-lucide-lock-keyhole class="size-3.5" /> @endif
                            </p>
                            <p class="text-xs text-ink-60 num">{{ bn_digits($m->phone) }}</p>
                        </div>
                        <div class="hidden sm:flex items-center gap-1.5">
                            @if (! $m->hasRole('member')) <span class="badge-black">{{ $m->roleLabel() }}</span> @endif
                            <span class="{{ $m->status->badgeClass() }}">{{ $m->status->label() }}</span>
                        </div>
                    </button>
                    @if ($canWallet)
                        <a href="{{ route('admin.wallets', ['member' => $m->id]) }}" wire:navigate class="hidden sm:inline-flex items-center gap-1.5 rounded-xl px-2.5 py-1.5 text-sm font-semibold num ring-1 ring-ink-10 hover:ring-ink transition shrink-0" title="{{ __('ui.open_wallet') }}">
                            <x-lucide-wallet class="size-4" /> {{ taka($m->walletBalance()) }}
                        </a>
                        <a href="{{ route('admin.wallets', ['member' => $m->id]) }}" wire:navigate class="sm:hidden btn-icon shrink-0" title="{{ __('ui.open_wallet') }}"><x-lucide-wallet class="size-5" /></a>
                    @endif
                    @if ($m->status === \App\Enums\UserStatus::Pending && auth()->user()->can('member.approve'))
                        <button wire:click="approve({{ $m->id }})" class="btn-primary btn-sm shrink-0">
                            <x-lucide-check class="size-4" /> <span class="hidden sm:inline">{{ __('ui.approve') }}</span>
                        </button>
                    @else
                        <x-lucide-chevron-right class="size-5 text-ink-40 shrink-0" />
                    @endif
                </li>
            @empty
                <li><x-empty icon="users-round" :title="__('ui.none_found')" /></li>
            @endforelse
        </ul>
    </div>
    {{ $members->links() }}

    <x-modal name="add-member" :title="__('ui.add_member')">
        @if ($created)
            @php $msg = __('ui.member_added_share', ['name' => $created['name'], 'url' => url('/login'), 'phone' => $created['phone'], 'pin' => $created['pin']]); @endphp
            <div class="space-y-4 animate-pop" x-data>
                <div class="card-yellow text-center">
                    <p class="text-sm font-semibold">{{ $created['name'] }} · <span class="num">{{ bn_digits($created['phone']) }}</span></p>
                    <p class="text-xs opacity-75 mt-2">{{ __('ui.temp_pin_title') }}</p>
                    <p class="text-5xl font-bold tracking-[.3em] num my-1">{{ $created['pin'] }}</p>
                    <p class="text-xs opacity-75">{{ __('ui.temp_pin_body') }}</p>
                </div>
                <button type="button" class="btn-dark w-full" @click="navigator.clipboard.writeText(@js($msg)); toast(@js(__('ops.copied')))"><x-lucide-share-2 class="size-5" /> {{ __('ui.copy_login_message') }}</button>
                <button type="button" wire:click="openAdd" class="btn-ghost w-full"><x-lucide-user-plus class="size-4" /> {{ __('ui.add_another') }}</button>
            </div>
        @else
            <form wire:submit="addMember" class="space-y-4">
                <div>
                    <label class="label">{{ __('ui.full_name') }}</label>
                    <input wire:model="newName" class="input" autocomplete="off">
                    @error('newName') <p class="field-error">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="label">{{ __('ui.phone') }}</label>
                    <input type="tel" inputmode="numeric" maxlength="11" data-phone wire:model="newPhone" class="input num" placeholder="01XXXXXXXXX">
                    @error('newPhone') <p class="field-error">{{ $message }}</p> @enderror
                </div>
                @if (auth()->user()->isAdmin())
                    <div>
                        <p class="label">{{ __('ui.make_role') }}</p>
                        <div class="flex gap-2">
                            @foreach (['member' => 'role_member', 'manager' => 'role_manager', 'admin' => 'role_admin'] as $r => $l)
                                <button type="button" wire:click="$set('newRole', '{{ $r }}')" class="chip {{ $newRole === $r ? 'chip-active' : '' }}">{{ __('ui.'.$l) }}</button>
                            @endforeach
                        </div>
                    </div>
                @endif
                <p class="text-xs text-ink-60">{{ __('ui.add_member_help') }}</p>
                <button class="btn-primary w-full"><x-lucide-loader-circle wire:loading wire:target="addMember" class="size-5 animate-spin" /> {{ __('ui.add_member') }}</button>
            </form>
        @endif
    </x-modal>

    <x-modal name="member">
        @if ($selected)
            <div wire:key="sel-{{ $selected->id }}">
                <div class="flex items-center gap-4 mb-5">
                    <x-avatar :user="$selected" size="size-16" class="text-xl!" />
                    <div class="min-w-0">
                        <h3 class="text-xl font-bold truncate">{{ $selected->name }}</h3>
                        <p class="text-ink-60 num">{{ bn_digits($selected->phone) }}</p>
                        <div class="flex gap-1.5 mt-1.5">
                            <span class="badge-black">{{ $selected->roleLabel() }}</span>
                            <span class="{{ $selected->status->badgeClass() }}">{{ $selected->status->label() }}</span>
                        </div>
                    </div>
                </div>

                <dl class="grid grid-cols-2 gap-2 text-sm mb-5">
                    <div class="rounded-2xl bg-ink-3 p-3"><dt class="text-ink-60 text-xs">{{ __('ui.joined') }}</dt><dd class="font-semibold num">{{ bn_digits($selected->created_at->format('d/m/Y')) }}</dd></div>
                    <div class="rounded-2xl bg-ink-3 p-3"><dt class="text-ink-60 text-xs">{{ __('ui.last_login') }}</dt><dd class="font-semibold">{{ ago($selected->last_login_at) ?: __('ui.never') }}</dd></div>
                    @if ($canWallet)
                        <a href="{{ route('admin.wallets', ['member' => $selected->id]) }}" wire:navigate class="col-span-2 flex items-center gap-3 rounded-2xl bg-ink text-paper p-3 lift">
                            <span class="grid place-items-center size-10 rounded-xl bg-brand text-ink"><x-lucide-wallet class="size-5" /></span>
                            <span class="flex-1"><span class="block text-xs text-white/60">{{ __('ui.wallet_balance') }}</span><span class="block text-lg font-bold num">{{ taka($selected->walletBalance()) }}</span></span>
                            <span class="text-sm font-semibold text-brand flex items-center gap-1">{{ __('ui.open_wallet') }} <x-lucide-arrow-right class="size-4" /></span>
                        </a>
                    @endif
                </dl>

                @if ($tempPin)
                    <div class="card-yellow text-center mb-4 animate-pop">
                        <p class="text-sm font-semibold">{{ __('ui.temp_pin_title') }}</p>
                        <p class="text-4xl font-extrabold tracking-[.3em] num my-2">{{ $tempPin }}</p>
                        <p class="text-xs opacity-75">{{ __('ui.temp_pin_body') }}</p>
                    </div>
                @endif

                <div class="space-y-2">
                    @if ($selected->status === \App\Enums\UserStatus::Pending && auth()->user()->can('member.approve'))
                        <button wire:click="approve({{ $selected->id }})" class="btn-primary w-full"><x-lucide-check class="size-5" /> {{ __('ui.approve') }}</button>
                    @endif
                    @can('member.reset_pin')
                        <div class="grid grid-cols-2 gap-2">
                            <button wire:click="resetPin" wire:confirm="{{ __('ui.reset_pin') }}?" class="btn-outline"><x-lucide-rotate-ccw-key class="size-4" /> {{ __('ui.reset_pin') }}</button>
                            <button wire:click="unlock" @disabled(! $selected->security_locked && ! $selected->isTemporarilyLocked()) class="btn-outline"><x-lucide-lock-keyhole-open class="size-4" /> {{ __('ui.unlock') }}</button>
                        </div>
                    @endcan

                    @if (auth()->user()->isAdmin() && ! $selected->is(auth()->user()))
                        <div class="pt-3 mt-3 border-t border-ink-5 space-y-3">
                            <input wire:model="reason" class="input h-11!" placeholder="{{ __('ui.reason_placeholder') }}">
                            <div>
                                <p class="label">{{ __('ui.make_role') }}</p>
                                <div class="flex flex-wrap gap-2">
                                    @foreach (['member' => 'role_member', 'manager' => 'role_manager', 'admin' => 'role_admin'] as $r => $l)
                                        <button wire:click="setRole('{{ $r }}')" class="chip {{ $selected->hasRole($r) ? 'chip-active' : '' }}">{{ __('ui.'.$l) }}</button>
                                    @endforeach
                                </div>
                            </div>
                            <div>
                                <p class="label">{{ __('ui.actions') }}</p>
                                <div class="flex flex-wrap gap-2">
                                    @if ($selected->status !== \App\Enums\UserStatus::Active)
                                        <button wire:click="setStatus('active')" class="chip"><x-lucide-circle-check class="size-4" /> {{ __('ui.activate') }}</button>
                                    @endif
                                    @if ($selected->status !== \App\Enums\UserStatus::Suspended)
                                        <button wire:click="setStatus('suspended')" class="chip"><x-lucide-ban class="size-4" /> {{ __('ui.suspend') }}</button>
                                    @endif
                                    @if ($selected->status !== \App\Enums\UserStatus::Left)
                                        <button wire:click="setStatus('left')" class="chip"><x-lucide-door-open class="size-4" /> {{ __('ui.mark_left') }}</button>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        @endif
    </x-modal>
</div>
