<div class="space-y-5">
    <div class="animate-fade-up">
        <h1 class="text-3xl font-extrabold tracking-tight">{{ __('ui.permissions_title') }}</h1>
        <p class="text-ink-60 mt-1">{{ __('ui.permissions_subtitle') }}</p>
    </div>
    <div class="flex items-start gap-3 rounded-2xl bg-brand-soft p-4 text-sm animate-fade-up">
        <x-lucide-shield-alert class="size-5 shrink-0" /> <p>{{ __('ui.admin_only_note') }}</p>
    </div>

    @forelse ($managers as $m)
        @php $granted = $grants[$m->id] ?? []; $total = collect($groups)->flatten()->count(); @endphp
        <div class="card animate-fade-up" wire:key="mgr-{{ $m->id }}" x-data="{ open: {{ $loop->first ? 'true' : 'false' }} }">
            <button class="w-full flex items-center gap-3 text-left" @click="open = ! open">
                <x-avatar :user="$m" size="size-11" />
                <div class="flex-1 min-w-0">
                    <p class="font-bold truncate">{{ $m->name }}</p>
                    <div class="flex items-center gap-2 mt-1">
                        <span class="h-1.5 w-28 rounded-full bg-ink-10 overflow-hidden"><span class="block h-full bg-ink transition-all duration-500" style="width: {{ $total ? round(count($granted) / $total * 100) : 0 }}%"></span></span>
                        <span class="text-xs text-ink-60 num">{{ bn_digits(count($granted)) }}/{{ bn_digits($total) }}</span>
                    </div>
                </div>
                <x-lucide-chevron-down class="size-5 transition-transform duration-300" ::class="open && 'rotate-180'" />
            </button>
            <div x-show="open" x-collapse>
                <div class="flex gap-2 mt-4">
                    <button wire:click="toggleAll({{ $m->id }}, true)" class="chip"><x-lucide-check-check class="size-4" /> {{ __('ui.all') }}</button>
                    <button wire:click="toggleAll({{ $m->id }}, false)" class="chip"><x-lucide-x class="size-4" /> {{ __('ui.reset') }}</button>
                </div>
                <div class="grid sm:grid-cols-2 gap-x-6 gap-y-5 mt-5">
                    @foreach ($groups as $group => $perms)
                        <div>
                            <p class="text-xs font-bold uppercase tracking-wider text-ink-40 mb-2">{{ __('permissions.group_'.$group) }}</p>
                            <div class="space-y-1">
                                @foreach ($perms as $p)
                                    @php $on = in_array($p, $granted, true); @endphp
                                    <label class="flex items-center justify-between gap-3 rounded-xl px-3 py-2 hover:bg-ink-3 cursor-pointer transition">
                                        <span class="text-sm font-medium">{{ __('permissions.'.str_replace('.', '_', $p)) }}</span>
                                        <button type="button" role="switch" aria-checked="{{ $on ? 'true' : 'false' }}" class="switch"
                                                wire:click="toggle({{ $m->id }}, '{{ $p }}')"><span></span></button>
                                    </label>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    @empty
        <div class="card"><x-empty icon="user-cog" :title="__('ui.no_managers')">
            <a href="{{ route('admin.members') }}" wire:navigate class="btn-dark mt-4">{{ __('ui.nav_members') }}</a>
        </x-empty></div>
    @endforelse
</div>
