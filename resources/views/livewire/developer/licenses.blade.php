<div class="space-y-6">
    <div class="flex flex-wrap items-end justify-between gap-3 animate-fade-up">
        <div>
            <h1 class="text-3xl font-bold tracking-tight">{{ __('developer.title') }}</h1>
            <p class="text-ink-60">{{ __('developer.subtitle') }}</p>
        </div>
        <button x-data @click="$dispatch('open-modal', 'new-club')" class="btn-primary"><x-lucide-plus class="size-5" /> {{ __('developer.new_club') }}</button>
    </div>

    {{-- Tabs --}}
    <div class="flex flex-wrap gap-2">
        @foreach (['clubs' => ['building-2', 'developer.tab_clubs'], 'orders' => ['inbox', 'developer.tab_orders'], 'site' => ['globe', 'developer.tab_site']] as $k => [$icon, $label])
            <button wire:click="$set('tab', '{{ $k }}')" class="chip {{ $tab === $k ? 'chip-active' : '' }}">
                <x-dynamic-component :component="'lucide-'.$icon" class="size-4" /> {{ __($label) }}
                @if ($k === 'orders' && $newOrders)<span class="badge-yellow py-0! px-1.5!">{{ bn_digits($newOrders) }}</span>@endif
            </button>
        @endforeach
    </div>

    @if ($tab === 'orders')
        <div class="card p-0! divide-y divide-ink-5 animate-fade-up">
            @forelse ($orders as $o)
                <div class="p-4 sm:p-5 flex flex-col sm:flex-row gap-3 sm:items-start" wire:key="o-{{ $o->id }}">
                    <div class="flex-1 min-w-0">
                        <p class="font-bold flex flex-wrap items-center gap-2">{{ $o->club_name }}
                            <span class="{{ ['new' => 'badge-yellow', 'pending' => 'badge-yellow', 'paid' => 'badge-black', 'contacted' => 'badge-black', 'converted' => 'badge-muted', 'rejected' => 'badge-muted'][$o->status] ?? 'badge-muted' }}">{{ __('developer.order_'.$o->status) }}</span>
                            @php $planName = fn ($k) => \App\Domain\Licensing\Plans::find($k)['name'] ?? $k; @endphp
                            @if (($o->kind ?? 'new') !== 'new')
                                <span class="badge-black"><x-dynamic-component :component="$o->kind === 'upgrade' ? 'lucide-trending-up' : 'lucide-refresh-cw'" class="size-3.5" /> {{ __('developer.order_kind_'.$o->kind) }}</span>
                            @endif
                            @if ($o->plan)<span class="badge-muted">@if ($o->from_plan){{ $planName($o->from_plan) }} → @endif{{ $planName($o->plan) }}</span>@endif
                        </p>
                        <p class="text-sm text-ink-60 mt-1">{{ $o->contact_name }} · <a href="tel:{{ $o->phone }}" class="num font-semibold text-ink">{{ $o->phone }}</a>@if ($o->email) · {{ $o->email }}@endif</p>
                        <p class="text-xs text-ink-40 mt-0.5">@if ($o->area){{ $o->area }} · @endif @if ($o->slug)/{{ $o->slug }} · @endif{{ ago($o->created_at) }}</p>
                        @if ($o->amount !== null)
                            {{-- Payment the buyer says they made: check it in your bKash/Nagad/bank app --}}
                            <div class="mt-2 inline-flex flex-wrap items-center gap-x-3 gap-y-1 rounded-xl bg-brand-soft px-3 py-2 text-sm">
                                <span class="font-extrabold num">{{ taka($o->amount) }}</span>
                                <span>{{ $o->days ? __('developer.days_n', ['n' => bn_digits($o->days)]) : __('developer.months', ['n' => bn_digits($o->months)]) }}</span>
                                @if ($o->method)<span>{{ __('wallet.method_'.$o->method) }}</span>@endif
                                @if ($o->trx_id)<span class="font-mono font-semibold">{{ $o->trx_id }}</span>@endif
                                @if ($o->sender)<span class="num text-ink-60">{{ __('wallet.sender_number') }}: {{ $o->sender }}</span>@endif
                            </div>
                        @endif
                        @if ($o->message)<p class="text-sm mt-2 rounded-xl bg-ink-3 px-3 py-2">{{ $o->message }}</p>@endif
                    </div>
                    <div class="flex flex-wrap gap-2 sm:justify-end">
                        <a href="https://wa.me/88{{ $o->phone }}" target="_blank" class="btn-outline btn-sm"><x-lucide-message-circle class="size-4" /> WhatsApp</a>
                        @if ($o->status !== 'converted')
                            @if (in_array($o->status, ['pending', 'new', 'contacted'], true))
                                <button wire:click="orderStatus({{ $o->id }}, 'paid')" wire:confirm="{{ __('developer.order_verify_confirm', ['amount' => taka($o->amount ?? 0), 'trx' => $o->trx_id ?? '–']) }}" class="btn-dark btn-sm"><x-lucide-badge-check class="size-4" /> {{ __('developer.order_verify') }}</button>
                            @endif
                            @if ($o->status === 'paid' && ($o->kind ?? 'new') === 'new')
                                <button wire:click="orderToClub({{ $o->id }})" class="btn-primary btn-sm"><x-lucide-rocket class="size-4" /> {{ __('developer.order_make_club') }}</button>
                            @endif
                            @if ($o->status !== 'rejected')<button wire:click="orderStatus({{ $o->id }}, 'rejected')" wire:confirm="{{ __('developer.order_reject') }}?" class="btn-ghost btn-sm">{{ __('developer.order_reject') }}</button>@endif
                        @elseif ($o->license)
                            <span class="text-sm font-semibold flex items-center gap-1"><x-lucide-circle-check class="size-4" /> /{{ $o->license->slug }}</span>
                        @endif
                    </div>
                </div>
            @empty
                <x-empty icon="inbox" :title="__('developer.no_orders')" />
            @endforelse
        </div>
    @elseif ($tab === 'site')
        <form wire:submit="saveSite" class="space-y-5 animate-fade-up">
            <div class="card space-y-4">
                <h2 class="font-bold flex items-center gap-2"><x-lucide-globe class="size-5" /> {{ __('developer.site_section') }}
                    <a href="{{ url('/') }}" target="_blank" class="ml-auto btn-ghost btn-sm"><x-lucide-external-link class="size-4" /> {{ __('developer.site_open') }}</a></h2>
                <div class="grid sm:grid-cols-2 gap-3">
                    <div><label class="label">{{ __('developer.site_name') }}</label><input wire:model="site_name" class="input">@error('site_name') <p class="field-error">{{ $message }}</p> @enderror</div>
                    <div><label class="label">{{ __('developer.site_tagline') }}</label><input wire:model="site_tagline" class="input"></div>
                    <div><label class="label">{{ __('developer.site_whatsapp') }}</label><input type="tel" inputmode="numeric" maxlength="11" data-phone wire:model="whatsapp" class="input num"></div>
                    <div><label class="label">{{ __('developer.site_email') }}</label><input wire:model="site_email" type="email" class="input">@error('site_email') <p class="field-error">{{ $message }}</p> @enderror</div>
                    <div class="sm:col-span-2"><label class="label">{{ __('developer.site_facebook') }}</label><input wire:model="facebook" type="url" class="input" placeholder="https://facebook.com/…">@error('facebook') <p class="field-error">{{ $message }}</p> @enderror</div>
                </div>
            </div>
            <div class="card space-y-4">
                <h2 class="font-bold flex items-center gap-2"><x-lucide-play class="size-5" /> {{ __('developer.site_demo') }}</h2>
                <div class="grid sm:grid-cols-3 gap-3">
                    <div><label class="label">{{ __('developer.site_demo_url') }}</label><input wire:model="demo_url" class="input" placeholder="/demo"></div>
                    <div><label class="label">{{ __('developer.site_demo_phone') }}</label><input type="tel" inputmode="numeric" maxlength="11" data-phone wire:model="demo_phone" class="input num"></div>
                    <div><label class="label">{{ __('developer.site_demo_pin') }}</label><input wire:model="demo_pin" class="input num"></div>
                </div>
                <p class="text-xs text-ink-60">{{ __('developer.site_demo_help') }}</p>
            </div>
            <div class="card space-y-4">
                <h2 class="font-bold flex items-center gap-2"><x-lucide-chart-line class="size-5" /> {{ __('developer.meta_section') }}
                    <label class="ml-auto flex items-center gap-2 text-sm font-semibold"><input type="checkbox" wire:model.live="meta_enabled" class="size-5 accent-black"> {{ __('developer.meta_enabled') }}</label></h2>
                <div class="grid sm:grid-cols-2 gap-3">
                    <div><label class="label">{{ __('developer.meta_pixel_id') }}</label><input wire:model="meta_pixel_id" inputmode="numeric" class="input num font-mono" placeholder="123456789012345" autocomplete="off">
                        @error('meta_pixel_id') <p class="field-error">{{ $message }}</p> @enderror</div>
                    <div><label class="label">{{ __('developer.meta_test_code') }}</label><input wire:model="meta_test_code" class="input font-mono uppercase" placeholder="TEST12345" autocomplete="off">
                        @error('meta_test_code') <p class="field-error">{{ $message }}</p> @enderror</div>
                </div>
                <p class="text-xs text-ink-60">{{ __('developer.meta_pixel_help') }}</p>
                <div>
                    <label class="label">{{ __('developer.meta_capi_token') }}</label>
                    @php $hasToken = (string) setting('site.meta_capi_token') !== ''; @endphp
                    <input wire:model="meta_capi_token" type="password" class="input font-mono" autocomplete="new-password" placeholder="{{ $hasToken ? __('developer.meta_capi_saved') : 'EAAB…' }}">
                    @error('meta_capi_token') <p class="field-error">{{ $message }}</p> @enderror
                    @if ($hasToken)<label class="mt-2 flex items-center gap-2 text-sm"><input type="checkbox" wire:model="meta_capi_clear" class="size-4 accent-black"> {{ __('developer.meta_capi_clear') }}</label>@endif
                    <p class="text-xs text-ink-60 mt-1">{{ __('developer.meta_capi_help') }}</p>
                </div>
                <div>
                    <label class="label">{{ __('developer.meta_domain_verify') }}</label>
                    <input wire:model="meta_domain_verify" class="input font-mono" placeholder="&lt;meta name=&quot;facebook-domain-verification&quot; content=&quot;…&quot; /&gt;" autocomplete="off">
                    @error('meta_domain_verify') <p class="field-error">{{ $message }}</p> @enderror
                    <p class="text-xs text-ink-60 mt-1">{{ __('developer.meta_domain_help') }}</p>
                </div>
                <p class="text-xs text-ink-60 rounded-2xl bg-ink-3 p-3">{{ __('developer.meta_events') }}</p>
            </div>
            @php $siteQr = setting('site.bangla_qr'); $sq = \App\Support\EmvQr::isValid($siteQr) ? \App\Support\EmvQr::parse($siteQr) : null; @endphp
            <div class="card space-y-4">
                <h2 class="font-bold flex items-center gap-2"><x-lucide-wallet class="size-5" /> {{ __('developer.site_payment') }}</h2>
                <div class="grid sm:grid-cols-2 gap-3">
                    <div><label class="label">{{ __('wallet.method_bkash') }}</label><input type="tel" inputmode="numeric" maxlength="11" data-phone wire:model="pay_bkash" class="input num" placeholder="01XXXXXXXXX"></div>
                    <div><label class="label">{{ __('wallet.method_nagad') }}</label><input type="tel" inputmode="numeric" maxlength="11" data-phone wire:model="pay_nagad" class="input num" placeholder="01XXXXXXXXX"></div>
                </div>
                <div class="rounded-2xl ring-1 ring-ink-10 p-4" x-data="qrReader({ method: 'saveSiteQr', errorText: @js(__('wallet.bangla_qr_unreadable')) })">
                    <p class="font-semibold flex items-center gap-2"><x-lucide-qr-code class="size-5" /> {{ __('wallet.bangla_qr') }}</p>
                    @if ($sq)
                        <div class="mt-3 flex items-center gap-4" wire:key="sq-{{ md5($siteQr) }}">
                            <div x-data="qrImage()" x-init="draw(@js($siteQr))" class="size-24 shrink-0 rounded-2xl bg-paper ring-1 ring-ink-10 p-1 [&_svg]:size-full" x-html="svg"></div>
                            <div class="min-w-0 text-sm"><p class="font-bold truncate">{{ $sq->merchantName() }}</p>@if ($sq->account())<p class="num text-ink-60">{{ $sq->account() }}</p>@endif</div>
                        </div>
                    @endif
                    <div class="mt-3 flex flex-wrap gap-2">
                        <label class="btn-dark btn-sm cursor-pointer"><x-lucide-upload class="size-4" /> {{ $sq ? __('wallet.bangla_qr_replace') : __('wallet.bangla_qr_upload') }}
                            <input type="file" accept="image/*" class="sr-only" @change="read($event)"></label>
                        @if ($sq)<button type="button" wire:click="removeSiteQr" class="btn-ghost btn-sm"><x-lucide-trash-2 class="size-4" /> {{ __('wallet.bangla_qr_remove') }}</button>@endif
                    </div>
                    <p x-show="error" x-text="error" class="field-error" x-cloak></p>
                </div>
                <p class="text-xs text-ink-60">{{ __('developer.site_payment_help') }}</p>
            </div>

            <div class="card space-y-3">
                <h2 class="font-bold flex items-center gap-2"><x-lucide-tags class="size-5" /> {{ __('developer.site_plans') }}</h2>
                @foreach ($plans as $i => $p)
                    <div class="rounded-2xl bg-ink-3 p-3 grid grid-cols-3 sm:grid-cols-[1fr_6rem_4.5rem_4.5rem_6rem_1fr_auto_auto_auto] gap-2 items-center" wire:key="plan-{{ $i }}">
                        <input wire:model="plans.{{ $i }}.name" class="input bg-paper! col-span-3 sm:col-span-1" placeholder="{{ __('developer.plan_name') }}">
                        <input wire:model="plans.{{ $i }}.price" type="number" class="input bg-paper! num" placeholder="৳">
                        <input wire:model="plans.{{ $i }}.months" type="number" min="0" class="input bg-paper! num" placeholder="{{ __('developer.plan_months') }}" title="{{ __('developer.plan_months') }}">
                        <input wire:model="plans.{{ $i }}.days" type="number" min="0" class="input bg-paper! num" placeholder="{{ __('developer.plan_days') }}" title="{{ __('developer.plan_days') }}">
                        <input wire:model="plans.{{ $i }}.per" class="input bg-paper!" placeholder="{{ __('developer.plan_per') }}">
                        <input wire:model="plans.{{ $i }}.note" class="input bg-paper! col-span-3 sm:col-span-1" placeholder="{{ __('developer.plan_note') }}">
                        <label class="flex items-center gap-1.5 text-sm font-semibold"><input type="checkbox" wire:model="plans.{{ $i }}.popular" class="size-4 accent-black"> {{ __('site.popular') }}</label>
                        <label class="flex items-center gap-1.5 text-sm font-semibold" title="{{ __('developer.plan_first_only_help') }}"><input type="checkbox" wire:model="plans.{{ $i }}.first_only" class="size-4 accent-black"> {{ __('developer.plan_first_only') }}</label>
                        <button type="button" wire:click="removePlan({{ $i }})" class="btn-icon justify-self-end"><x-lucide-trash-2 class="size-4" /></button>
                        @error('plans.'.$i.'.name') <p class="field-error col-span-full">{{ $message }}</p> @enderror
                        @error('plans.'.$i.'.price') <p class="field-error col-span-full">{{ $message }}</p> @enderror
                        @error('plans.'.$i.'.months') <p class="field-error col-span-full">{{ $message }}</p> @enderror
                    </div>
                @endforeach
                <button type="button" wire:click="addPlan" class="btn-outline btn-sm"><x-lucide-plus class="size-4" /> {{ __('developer.plan_add') }}</button>
            </div>
            <button class="btn-primary"><x-lucide-save class="size-5" /> {{ __('ui.save') }}</button>
        </form>
    @else

    <div class="grid grid-cols-2 lg:grid-cols-5 gap-3 stagger">
        <div class="card-dark"><p class="text-sm text-white/60">{{ __('developer.clubs') }}</p><p class="text-3xl font-bold num">{{ bn_digits($stats['clubs']) }}</p></div>
        <div class="card-yellow"><p class="text-sm opacity-70">{{ __('developer.active') }}</p><p class="text-3xl font-bold num">{{ bn_digits($stats['active']) }}</p></div>
        <div class="card"><p class="text-sm text-ink-60">{{ __('developer.expired') }}</p><p class="text-3xl font-bold num">{{ bn_digits($stats['expired']) }}</p></div>
        <div class="card"><p class="text-sm text-ink-60">{{ __('developer.mrr') }}</p><p class="text-3xl font-bold num">{{ taka($stats['mrr']) }}</p></div>
        <div class="card"><p class="text-sm text-ink-60">{{ __('developer.month_income') }}</p><p class="text-3xl font-bold num">{{ taka($stats['month_income']) }}</p></div>
    </div>

    <div class="flex gap-2">
        @foreach (['all', 'active', 'expiring', 'expired'] as $f)
            <button wire:click="$set('filter', '{{ $f }}')" class="chip {{ $filter === $f ? 'chip-active' : '' }}">{{ __('developer.filter_'.$f) }}</button>
        @endforeach
    </div>

    <div class="card p-0! divide-y divide-ink-5">
        @forelse ($licenses as $l)
            @php $days = $l->daysLeft(); $on = $l->isActive(); @endphp
            <button wire:click="open({{ $l->id }})" class="w-full flex items-center gap-4 px-5 py-4 text-left hover:bg-ink-3 transition">
                <span class="grid place-items-center size-11 rounded-2xl {{ $on ? 'bg-brand' : 'bg-ink text-paper' }}"><x-lucide-building-2 class="size-5" /></span>
                <div class="flex-1 min-w-0">
                    <p class="font-bold truncate">{{ $l->club_name }}</p>
                    <p class="text-xs text-ink-60 truncate">@if ($l->slug)<span class="font-semibold text-ink">/{{ $l->slug }}/</span>@else{{ $l->domain ?: '–' }}@endif · {{ $l->contact_name }} {{ $l->contact_phone }}</p>
                </div>
                <div class="text-right">
                    <p class="text-sm font-semibold num">{{ bn_digits($l->expires_at->format('d/m/Y')) }}</p>
                    <p class="text-xs {{ $on ? ($days <= 7 ? 'font-bold' : 'text-ink-60') : 'font-bold' }}">
                        @if ($l->status === 'suspended') {{ __('developer.suspended') }}
                        @elseif (! $on) {{ __('developer.expired') }}
                        @else {{ __('developer.days_left', ['n' => bn_digits($days)]) }} @endif
                    </p>
                </div>
                <span class="{{ $on ? 'badge-yellow' : 'badge-black' }}">{{ taka($l->monthly_fee) }}</span>
                <span class="hidden md:block text-[11px] text-ink-40 w-24 text-right">{{ $l->last_seen_at ? ago($l->last_seen_at) : '–' }}</span>
            </button>
        @empty
            <x-empty icon="building-2" :title="__('developer.no_clubs')" />
        @endforelse
    </div>

    <div class="card flex flex-wrap items-end gap-3">
        <div class="flex-1 min-w-60"><label class="label">{{ __('developer.contact') }}</label><input wire:model="contact" class="input" placeholder="01XXXXXXXXX / email"></div>
        <button wire:click="saveContact" class="btn-dark">{{ __('ui.save') }}</button>
        <p class="w-full text-xs text-ink-60">{{ __('developer.contact_help') }}</p>
    </div>

    @endif

    <x-modal name="new-club" :title="__('developer.new_club')">
        <form wire:submit="create" class="space-y-3">
            <input wire:model="club_name" class="input" placeholder="{{ __('developer.club_name') }}">
            @error('club_name') <p class="field-error">{{ $message }}</p> @enderror
            <div class="grid grid-cols-2 gap-2">
                <input wire:model="contact_name" class="input" placeholder="{{ __('developer.contact_name') }}">
                <input type="tel" inputmode="numeric" maxlength="11" data-phone wire:model="contact_phone" class="input" placeholder="{{ __('ui.phone') }}">
            </div>
            {{-- The club's address: a folder on this site, created instantly --}}
            <div>
                <label class="label">{{ __('developer.folder') }}</label>
                <div class="flex items-stretch rounded-2xl ring-1 ring-ink-10 bg-ink-3 overflow-hidden focus-within:ring-2 focus-within:ring-ink">
                    <span class="flex items-center pl-4 pr-1 text-sm text-ink-40 whitespace-nowrap">{{ parse_url(config('app.url'), PHP_URL_HOST) }}/</span>
                    <input data-slug wire:model.live.debounce.300ms="slug" class="min-w-0 flex-1 bg-transparent h-12 pr-4 text-base font-semibold lowercase outline-none" placeholder="clubone" autocapitalize="off" autocomplete="off" spellcheck="false">
                </div>
                <p class="text-xs text-ink-40 mt-1">{{ __('developer.folder_help') }}</p>
                @error('slug') <p class="field-error">{{ $message }}</p> @enderror
            </div>
            <x-money-input model="monthly_fee" :label="__('developer.monthly_fee')" />
            <p class="font-semibold text-sm pt-1">{{ __('developer.first_admin') }}</p>
            <div class="grid grid-cols-2 gap-2">
                <div><input wire:model="admin_name" class="input" placeholder="{{ __('ui.full_name') }}">@error('admin_name') <p class="field-error">{{ $message }}</p> @enderror</div>
                <div><input type="tel" inputmode="numeric" maxlength="11" data-phone wire:model="admin_phone" class="input num" placeholder="{{ __('ui.phone') }}">@error('admin_phone') <p class="field-error">{{ $message }}</p> @enderror</div>
            </div>
            <p class="text-xs text-ink-60">{{ __('developer.new_club_help') }}</p>
            <button class="btn-primary w-full">
                <x-lucide-loader-circle wire:loading wire:target="create" class="size-5 animate-spin" />
                <x-lucide-rocket wire:loading.remove wire:target="create" class="size-5" /> {{ __('developer.create_club') }}
            </button>
        </form>
    </x-modal>

    {{-- Shown once: the new club's address and the admin's one-time PIN --}}
    <x-modal name="club-created" :title="__($created['reset'] ?? false ? 'developer.pin_reset_title' : 'developer.club_ready')">
        @if ($created)
            @php
                $msg = __('developer.welcome_message', ['club' => $created['club'], 'url' => $created['url'], 'phone' => $created['admin_phone'], 'pin' => $created['pin']]);
            @endphp
            <div class="space-y-3" x-data>
                <a href="{{ $created['url'] }}" target="_blank" class="flex items-center gap-3 rounded-2xl bg-ink text-paper p-4">
                    <x-lucide-globe class="size-5 text-brand shrink-0" /><span class="font-semibold break-all">{{ $created['url'] }}</span>
                </a>
                <div class="grid grid-cols-2 gap-2">
                    <div class="rounded-2xl bg-ink-3 p-3"><p class="text-xs text-ink-60">{{ __('developer.admin_login') }}</p><p class="font-bold num">{{ $created['admin_phone'] }}</p></div>
                    <div class="rounded-2xl bg-brand p-3"><p class="text-xs opacity-70">{{ __('developer.one_time_pin') }}</p><p class="font-extrabold text-2xl tracking-[.25em] num">{{ $created['pin'] }}</p></div>
                </div>
                <p class="text-xs text-ink-60">{{ __('developer.one_time_pin_help') }}</p>
                <div class="grid grid-cols-2 gap-2">
                    <button type="button" class="btn-outline btn-sm" @click="navigator.clipboard.writeText(@js($msg)); toast(@js(__('ops.copied')))"><x-lucide-copy class="size-4" /> {{ __('developer.copy_message') }}</button>
                    <a class="btn-primary btn-sm" target="_blank" href="https://wa.me/?text={{ rawurlencode($msg) }}"><x-lucide-send class="size-4" /> WhatsApp</a>
                </div>
            </div>
        @endif
    </x-modal>

    <x-modal name="club" max-width="max-w-2xl" :title="$selected?->club_name">
        @if ($selected)
            <div class="space-y-5" wire:key="club-{{ $selected->id }}">
                <div class="grid grid-cols-3 gap-2 text-sm">
                    <div class="rounded-2xl bg-ink-3 p-3"><p class="text-xs text-ink-60">{{ __('developer.expires') }}</p><p class="font-bold num">{{ bn_digits($selected->expires_at->format('d/m/Y')) }}</p></div>
                    <div class="rounded-2xl bg-ink-3 p-3"><p class="text-xs text-ink-60">{{ __('developer.status') }}</p><p class="font-bold">{{ $selected->isActive() ? __('developer.active') : ($selected->status === 'suspended' ? __('developer.suspended') : __('developer.expired')) }}</p></div>
                    <div class="rounded-2xl bg-ink-3 p-3"><p class="text-xs text-ink-60">{{ __('developer.last_seen') }}</p><p class="font-bold">{{ $selected->last_seen_at ? ago($selected->last_seen_at) : '–' }}</p></div>
                </div>

                {{-- Mark paid --}}
                <form wire:submit="pay" class="card-yellow space-y-3">
                    <p class="font-bold flex items-center gap-2"><x-lucide-badge-check class="size-5" /> {{ __('developer.mark_paid') }}</p>
                    <div class="grid grid-cols-2 sm:grid-cols-3 gap-2">
                        <input wire:model="amount" type="number" step="0.01" class="input bg-paper! num col-span-2 sm:col-span-1" placeholder="{{ __('wallet.amount') }}">
                        <select wire:model="months" class="input bg-paper!">@foreach ([1, 2, 3, 6, 12] as $m)<option value="{{ $m }}">{{ __('developer.months', ['n' => bn_digits($m)]) }}</option>@endforeach</select>
                        <select wire:model="method" class="input bg-paper!">@foreach (['bkash', 'nagad', 'bangla_qr', 'bank', 'cash'] as $m)<option value="{{ $m }}">{{ __('wallet.method_'.$m) }}</option>@endforeach</select>
                    </div>
                    <input wire:model="reference" class="input bg-paper!" placeholder="{{ __('wallet.trx_id') }}">
                    <button class="btn-dark w-full"><x-lucide-calendar-plus class="size-5" /> {{ __('developer.extend') }}</button>
                </form>

                {{-- Plan: lets older clubs upgrade later (pay the difference) --}}
                <form wire:submit="savePlan" class="rounded-2xl ring-1 ring-ink-10 p-4 space-y-3">
                    <p class="font-bold flex items-center gap-2"><x-lucide-crown class="size-5" /> {{ __('developer.club_plan') }}
                        @if ($selected->plan)<span class="badge-yellow">{{ \App\Domain\Licensing\Plans::find($selected->plan)['name'] ?? $selected->plan }}</span>@else<span class="badge-muted">{{ __('developer.club_plan_none') }}</span>@endif
                    </p>
                    <div class="grid sm:grid-cols-2 gap-2">
                        <select wire:model.live="clubPlan" class="input">
                            <option value="">{{ __('developer.club_plan_pick') }}</option>
                            @foreach (\App\Domain\Licensing\Plans::all() as $p)<option value="{{ $p['key'] }}">{{ $p['name'] }} · {{ taka($p['price']) }}</option>@endforeach
                        </select>
                        <input wire:model="clubPlanFrom" type="date" class="input num" title="{{ __('developer.club_plan_from') }}">
                    </div>
                    @error('clubPlan') <p class="field-error">{{ $message }}</p> @enderror
                    @error('clubPlanFrom') <p class="field-error">{{ $message }}</p> @enderror
                    <p class="text-xs text-ink-60">{{ __('developer.club_plan_help') }}</p>
                    <button class="btn-outline btn-sm w-full sm:w-auto"><x-lucide-check class="size-4" /> {{ __('developer.club_plan_save') }}</button>
                </form>

                @if ($selected->slug)
                    {{-- Club hosted in a folder of this site --}}
                    <div class="rounded-2xl bg-ink text-paper p-4 space-y-3">
                        <a href="{{ $selected->domain }}" target="_blank" class="flex items-center gap-2 font-semibold break-all"><x-lucide-globe class="size-4 text-brand shrink-0" /> {{ $selected->domain }}</a>
                        <form wire:submit="resetAdminPin" class="flex flex-col sm:flex-row gap-2">
                            <input type="tel" inputmode="numeric" maxlength="11" data-phone wire:model="admin_phone" class="input min-w-0 flex-1 bg-white/10! text-paper! ring-white/15! placeholder:text-white/45! focus:ring-brand! num" placeholder="{{ __('developer.admin_phone') }}">
                            <button class="btn-primary sm:shrink-0"><x-lucide-rotate-ccw-key class="size-4" /> {{ __('developer.new_admin_pin') }}</button>
                        </form>
                        @error('admin_phone') <p class="text-sm text-brand">{{ $message }}</p> @enderror
                    </div>
                @else
                {{-- Install details (a copy on another server) --}}
                <div x-data class="rounded-2xl bg-ink text-brand p-4 text-xs font-mono space-y-1 relative">
                    <p>CHAPDE_LICENSE_URL={{ $serverUrl }}</p>
                    <p>CHAPDE_LICENSE_KEY={{ $selected->key }}</p>
                    <p>CHAPDE_LICENSE_SECRET={{ $selected->secret }}</p>
                    <button type="button" class="absolute top-3 right-3 text-white/60 hover:text-brand" @click="navigator.clipboard.writeText(@js("CHAPDE_LICENSE_URL={$serverUrl}\nCHAPDE_LICENSE_KEY={$selected->key}\nCHAPDE_LICENSE_SECRET={$selected->secret}")); toast(@js(__('ops.copied')))"><x-lucide-copy class="size-4" /></button>
                </div>
                <p class="text-xs text-ink-60">{{ __('developer.env_help') }}</p>
                @endif

                <div class="grid sm:grid-cols-2 gap-3">
                    <div class="space-y-2">
                        <label class="label">{{ __('developer.set_expiry') }}</label>
                        <input wire:model="expiry" type="date" class="input">
                        <input wire:model="note" class="input" placeholder="{{ __('ui.reason_placeholder') }}">
                        @error('note') <p class="field-error">{{ $message }}</p> @enderror
                        <button wire:click="saveExpiry" class="btn-outline btn-sm w-full">{{ __('ui.save') }}</button>
                    </div>
                    <div class="space-y-2">
                        <label class="label">{{ __('developer.actions') }}</label>
                        <button wire:click="toggle" wire:confirm="{{ __('ui.confirm') }}?" class="{{ $selected->status === 'active' ? 'btn-dark' : 'btn-primary' }} btn-sm w-full">
                            {{ $selected->status === 'active' ? __('developer.suspend') : __('developer.resume') }}
                        </button>
                        @unless ($selected->slug)
                            <button wire:click="rotate" wire:confirm="{{ __('developer.rotate_confirm') }}" class="btn-ghost btn-sm w-full"><x-lucide-key-round class="size-4" /> {{ __('developer.rotate') }}</button>
                        @endunless
                    </div>
                </div>

                {{-- Danger zone: permanent delete, confirmed by typing the folder/club name --}}
                <div class="rounded-2xl ring-2 ring-ink p-4 space-y-2" x-data="{ open: false }">
                    <button type="button" @click="open = ! open" class="w-full flex items-center justify-between font-bold">
                        <span class="flex items-center gap-2"><x-lucide-trash-2 class="size-5" /> {{ __('developer.delete_club') }}</span>
                        <x-lucide-chevron-down class="size-5 transition" ::class="open && 'rotate-180'" />
                    </button>
                    <div x-show="open" x-collapse x-cloak class="space-y-2">
                        <p class="text-sm text-ink-60">{{ __('developer.delete_help') }}</p>
                        <input wire:model="confirmDelete" class="input" autocomplete="off" placeholder="{{ $selected->slug ?: $selected->club_name }}">
                        @error('confirmDelete') <p class="field-error">{{ $message }}</p> @enderror
                        <button wire:click="deleteClub" class="btn-dark w-full"><x-lucide-trash-2 class="size-4" /> {{ __('developer.delete_forever') }}</button>
                    </div>
                </div>

                <div>
                    <p class="font-bold mb-2">{{ __('developer.payments') }}</p>
                    @forelse ($selected->payments as $p)
                        <div class="flex items-center justify-between py-2 border-t border-ink-5 text-sm">
                            <span>{{ bn_digits($p->period_from->format('d/m/y')) }} → {{ bn_digits($p->period_to->format('d/m/y')) }} · {{ $p->method ? __('wallet.method_'.$p->method) : '' }} {{ $p->reference }}</span>
                            <span class="font-bold num">{{ taka($p->amount) }}</span>
                        </div>
                    @empty
                        <p class="text-sm text-ink-40">–</p>
                    @endforelse
                </div>
            </div>
        @endif
    </x-modal>
</div>
