<div class="space-y-5 max-w-3xl">
    <h1 class="text-3xl font-extrabold tracking-tight animate-fade-up">{{ __('ui.settings_title') }}</h1>

    <div class="card animate-fade-up">
        <h2 class="font-bold flex items-center gap-2 mb-5"><x-lucide-palette class="size-5" /> {{ __('ui.brand_section') }}</h2>
        <div class="flex flex-col sm:flex-row gap-5 sm:items-center">
            <div class="relative size-28 rounded-[1.75rem] bg-ink-3 ring-1 ring-ink-10 grid place-items-center overflow-hidden shrink-0">
                @if ($brandLogo)
                    <img src="{{ $brandLogo }}" class="size-full object-contain p-2 animate-pop" alt="">
                @else
                    <x-brand size="xl" :show-name="false" />
                @endif
                <div wire:loading wire:target="logo" class="absolute inset-0 grid place-items-center bg-paper/80"><x-lucide-loader-circle class="size-6 animate-spin" /></div>
            </div>
            <div class="space-y-2">
                <p class="font-semibold">{{ __('ui.brand_logo') }}</p>
                <p class="text-sm text-ink-60">{{ __('ui.brand_logo_help') }}</p>
                <div class="flex gap-2">
                    <label class="btn-dark btn-sm cursor-pointer"><x-lucide-image-up class="size-4" /> {{ __('ui.change_photo') }}
                        <input type="file" class="sr-only" wire:model="logo" accept=".png,.jpg,.jpeg,.webp,.avif">
                    </label>
                    @if ($brandLogo)
                        <button wire:click="removeLogo" wire:confirm="{{ __('ui.remove_logo') }}?" class="btn-ghost btn-sm"><x-lucide-trash-2 class="size-4" /> {{ __('ui.remove_logo') }}</button>
                    @endif
                </div>
                @error('logo') <p class="field-error">{{ $message }}</p> @enderror
            </div>
        </div>
    </div>

    <div class="card animate-fade-up">
        <h2 class="font-bold flex items-center gap-2 mb-1"><x-lucide-share-2 class="size-5" /> {{ __('ui.og_section') }}</h2>
        <p class="text-sm text-ink-60 mb-4">{{ __('ui.og_help') }}</p>
        @php $og = setting('brand.og_image') ? asset('storage/'.setting('brand.og_image')).'?v='.setting('brand.og_version', 1) : asset('brand/og.jpg').'?v=5'; @endphp
        <div class="relative rounded-2xl overflow-hidden ring-1 ring-ink-10 aspect-[1200/630] max-w-xl">
            <img src="{{ $og }}" alt="" class="size-full object-cover">
            <div wire:loading wire:target="ogImage" class="absolute inset-0 grid place-items-center bg-paper/80"><x-lucide-loader-circle class="size-6 animate-spin" /></div>
        </div>
        <div class="flex gap-2 mt-3">
            <label class="btn-dark btn-sm cursor-pointer"><x-lucide-image-up class="size-4" /> {{ __('ui.change_photo') }}
                <input type="file" class="sr-only" wire:model="ogImage" accept=".png,.jpg,.jpeg,.webp">
            </label>
            @if (setting('brand.og_image'))
                <button wire:click="removeOgImage" class="btn-ghost btn-sm"><x-lucide-undo-2 class="size-4" /> {{ __('ui.default') }}</button>
            @endif
        </div>
        @error('ogImage') <p class="field-error">{{ $message }}</p> @enderror
    </div>

    <form wire:submit="save" class="space-y-5">
        <div class="card grid sm:grid-cols-2 gap-4 animate-fade-up">
            <div>
                <label class="label">{{ __('ui.brand_name') }}</label>
                <input wire:model="brand_name" class="input">
                @error('brand_name') <p class="field-error">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="label">{{ __('ui.brand_name_bn') }}</label>
                <input wire:model="brand_name_bn" class="input">
            </div>
            <div class="sm:col-span-2">
                <label class="label">{{ __('ui.brand_tagline') }}</label>
                <input wire:model="brand_tagline" class="input">
            </div>
        </div>

        <div class="card space-y-4 animate-fade-up">
            <h2 class="font-bold flex items-center gap-2"><x-lucide-landmark class="size-5" /> {{ __('ui.club_section') }}</h2>
            <div class="grid sm:grid-cols-2 gap-4">
                <div>
                    <label class="label">{{ __('ui.match_fee') }}</label>
                    <div class="relative">
                        <span class="absolute left-4 top-1/2 -translate-y-1/2 font-bold">৳</span>
                        <input wire:model="match_fee" type="number" step="0.01" min="0" inputmode="decimal" class="input pl-9 num">
                    </div>
                    <p class="text-xs text-ink-40 mt-1.5">{{ __('ui.match_fee_help') }}</p>
                    @error('match_fee') <p class="field-error">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="label">{{ __('ui.day_fee') }}</label>
                    <div class="relative">
                        <span class="absolute left-4 top-1/2 -translate-y-1/2 font-bold">৳</span>
                        <input wire:model="day_fee" type="number" step="0.01" min="0" inputmode="decimal" class="input pl-9 num">
                    </div>
                    <p class="text-xs text-ink-40 mt-1.5">{{ __('ui.day_fee_help') }}</p>
                    @error('day_fee') <p class="field-error">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="label">{{ __('ui.qualified_min') }}</label>
                    <input wire:model="qualified_min" type="number" min="1" class="input num">
                </div>
            </div>
            <div class="flex items-center justify-between rounded-2xl bg-ink-3 p-4">
                <span class="font-medium">{{ __('ui.registration_open') }}</span>
                <button type="button" role="switch" class="switch" x-data :aria-checked="$wire.registration_open ? 'true' : 'false'"
                        @click="$wire.registration_open = ! $wire.registration_open"><span></span></button>
            </div>
        </div>

        <div class="card space-y-4 animate-fade-up">
            <h2 class="font-bold flex items-center gap-2"><x-icon.shuttle class="size-5" /> {{ __('ui.scoring_section') }}</h2>
            <p class="text-xs text-ink-60">{{ __('ui.scoring_help') }}</p>
            <div class="grid sm:grid-cols-3 gap-4">
                <div><label class="label">{{ __('ui.points_per_game') }}</label><input wire:model="points_per_game" type="number" class="input num"></div>
                <div><label class="label">{{ __('ui.best_of') }}</label>
                    <div class="grid grid-cols-3 gap-2">@foreach ([1, 3, 5] as $b)<button type="button" wire:click="$set('best_of', {{ $b }})" class="h-12 rounded-2xl font-semibold ring-1 {{ $best_of === $b ? 'bg-ink text-paper ring-ink' : 'ring-ink-10' }}">{{ bn_digits($b) }}</button>@endforeach</div></div>
                <div class="flex items-center justify-between rounded-2xl bg-ink-3 p-4 self-end">
                    <span class="font-medium">{{ __('ui.deuce') }}</span>
                    <button type="button" role="switch" class="switch" x-data :aria-checked="$wire.deuce ? 'true' : 'false'" @click="$wire.deuce = ! $wire.deuce"><span></span></button>
                </div>
                <div><label class="label">{{ __('ui.winning_margin') }}</label><input wire:model="margin" type="number" class="input num"></div>
                <div><label class="label">{{ __('ui.max_points') }}</label><input wire:model="max_points" type="number" class="input num">@error('max_points') <p class="field-error">{{ $message }}</p> @enderror</div>
                <div><label class="label">{{ __('ui.last_point') }}</label><input wire:model="last_point" type="number" min="0" class="input num">
                    <p class="text-xs text-ink-40 mt-1.5">{{ __('ui.last_point_help') }}</p>@error('last_point') <p class="field-error">{{ $message }}</p> @enderror</div>
                <div><label class="label">{{ __('ui.shutout_points') }}</label><input wire:model="shutout_points" type="number" min="0" class="input num">
                    <p class="text-xs text-ink-40 mt-1.5">{{ __('ui.shutout_help') }}</p>@error('shutout_points') <p class="field-error">{{ $message }}</p> @enderror</div>
            </div>
            <div class="grid sm:grid-cols-2 gap-4">
                <div>
                    <label class="label">{{ __('ui.serve_mode') }}</label>
                    <div class="grid grid-cols-2 gap-2">
                        @foreach (['side_out', 'rally'] as $mode)
                            <button type="button" wire:click="$set('serve_mode', '{{ $mode }}')" class="min-h-12 rounded-2xl px-3 py-2 text-sm font-semibold ring-1 {{ $serve_mode === $mode ? 'bg-ink text-paper ring-ink' : 'ring-ink-10' }}">{{ __('match.serve_mode_'.$mode) }}</button>
                        @endforeach
                    </div>
                    <p class="text-xs text-ink-40 mt-1.5">{{ __('ui.serve_mode_help_'.$serve_mode) }}</p>
                </div>
                @if ($serve_mode === 'side_out')
                    <div class="flex items-center justify-between gap-3 rounded-2xl bg-ink-3 p-4 self-start">
                        <span><span class="block font-medium">{{ __('ui.first_hand_single') }}</span><span class="block text-xs text-ink-60">{{ __('ui.first_hand_single_help') }}</span></span>
                        <button type="button" role="switch" class="switch shrink-0" x-data :aria-checked="$wire.first_hand_single ? 'true' : 'false'" @click="$wire.first_hand_single = ! $wire.first_hand_single"><span></span></button>
                    </div>
                @endif
            </div>
        </div>

        <div class="card space-y-4 animate-fade-up">
            <h2 class="font-bold flex items-center gap-2"><x-lucide-smartphone class="size-5" /> {{ __('wallet.pay_numbers') }}</h2>
            <div class="grid sm:grid-cols-2 gap-4">
                <div><label class="label">{{ __('wallet.method_bkash') }}</label><input wire:model="pay_bkash" class="input num"></div>
                <div><label class="label">{{ __('wallet.method_nagad') }}</label><input wire:model="pay_nagad" class="input num"></div>
            </div>

            {{-- Bangla QR: the browser reads the uploaded image; only the QR text is stored --}}
            @php $qrPayload = setting('payment.bangla_qr'); $qr = \App\Support\EmvQr::isValid($qrPayload) ? \App\Support\EmvQr::parse($qrPayload) : null; @endphp
            <div class="rounded-3xl ring-1 ring-ink-10 p-4" x-data="qrReader({ errorText: @js(__('wallet.bangla_qr_unreadable')) })">
                <p class="font-semibold flex items-center gap-2"><x-lucide-qr-code class="size-5" /> {{ __('wallet.bangla_qr') }}</p>
                <p class="text-xs text-ink-60 mt-1">{{ __('wallet.bangla_qr_help') }}</p>
                @if ($qr)
                    <div class="mt-3 flex items-center gap-4" wire:key="qr-{{ md5($qrPayload) }}">
                        <div x-data="qrImage()" x-init="draw(@js($qrPayload))" class="size-28 shrink-0 rounded-2xl bg-paper ring-1 ring-ink-10 p-1 [&_svg]:size-full" x-html="svg"></div>
                        <div class="min-w-0 text-sm">
                            <p class="font-bold truncate">{{ $qr->merchantName() }}</p>
                            @if ($qr->account())<p class="num text-ink-60">{{ __('wallet.bangla_qr_account') }}: {{ $qr->account() }}</p>@endif
                            @if ($qr->city())<p class="text-ink-40">{{ $qr->city() }}</p>@endif
                        </div>
                    </div>
                    @if ($qr->amount())
                        <p class="mt-3 rounded-2xl bg-brand-soft p-3 text-xs">{{ __('wallet.bangla_qr_has_amount', ['amount' => bn_digits($qr->amount())]) }}</p>
                    @endif
                @endif
                <div class="mt-3 flex flex-wrap gap-2">
                    <label class="btn-dark btn-sm cursor-pointer">
                        <x-lucide-loader-circle x-show="busy" class="size-4 animate-spin" />
                        <x-lucide-upload x-show="! busy" class="size-4" /> {{ $qr ? __('wallet.bangla_qr_replace') : __('wallet.bangla_qr_upload') }}
                        <input type="file" accept="image/*" class="sr-only" @change="read($event)">
                    </label>
                    @if ($qr)
                        <button type="button" wire:click="removeBanglaQr" wire:confirm="{{ __('wallet.bangla_qr_remove') }}?" class="btn-ghost btn-sm"><x-lucide-trash-2 class="size-4" /> {{ __('wallet.bangla_qr_remove') }}</button>
                    @endif
                </div>
                <p x-show="error" x-text="error" class="field-error" x-cloak></p>
            </div>
        </div>

        <button class="btn-primary w-full sm:w-auto">
            <x-lucide-loader-circle wire:loading wire:target="save" class="size-5 animate-spin" />
            <x-lucide-save wire:loading.remove wire:target="save" class="size-5" /> {{ __('ui.save') }}
        </button>
    </form>
</div>
