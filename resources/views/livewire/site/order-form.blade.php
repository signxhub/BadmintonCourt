{{-- After a step change the form's height changes a lot: bring its card's top back
     into view (below the floating header) when it is off screen. --}}
<div x-data @order-form-top.window="$nextTick(() => requestAnimationFrame(() => {
        const box = $el.parentElement;
        const top = box.getBoundingClientRect().top;
        if (top < 72 || top > innerHeight * .5) window.scrollTo({ top: top + scrollY - 88, behavior: 'smooth' });
     }))">
    @if ($sent)
        <div class="text-center py-10 animate-pop">
            <span class="mx-auto grid place-items-center size-20 rounded-full bg-brand text-ink"><x-lucide-party-popper class="size-10" /></span>
            <h3 class="mt-5 text-3xl font-bold">{{ __('site.sent_title') }}</h3>
            <p class="mt-2 text-ink-60">{{ __('site.sent_body') }}</p>
        </div>
    @elseif ($step === 2 && $chosen)
        {{-- Step 2: pay the plan price, then send the transaction ID --}}
        <form wire:submit="submit" class="space-y-4 animate-fade-up">
            <div class="flex items-center justify-between rounded-2xl bg-ink text-paper px-5 py-4">
                <div><p class="text-xs text-white/60">{{ __('site.pay_for', ['plan' => $chosen['name']]) }}</p><p class="text-3xl font-extrabold num text-brand">{{ taka($chosen['price']) }}</p></div>
                <button type="button" wire:click="back" class="text-sm text-white/60 hover:text-brand flex items-center gap-1"><x-lucide-pencil class="size-4" /> {{ __('site.edit_details') }}</button>
            </div>
            @if ($methods)
                <div class="grid grid-cols-3 gap-2">
                    @foreach ($methods as $m)
                        <button type="button" wire:click="$set('method', '{{ $m }}')" class="h-12 rounded-2xl text-sm font-semibold ring-1 transition active:scale-95 {{ $method === $m ? 'bg-ink text-paper ring-ink' : 'ring-ink-10' }}">{{ __('wallet.method_'.$m) }}</button>
                    @endforeach
                </div>
                @if ($method === 'bangla_qr' && $qr)
                    <div class="rounded-3xl bg-ink-3 p-4 text-center" x-data="qrImage({ fileName: 'order-{{ (int) $chosen['price'] }}.png', caption: @js(taka($chosen['price'])), sub: @js(brand_name()) })" x-init="draw(@js($qr))" wire:key="qr-{{ md5($qr) }}">
                        <img :src="png" x-show="png" alt="Bangla QR" class="mx-auto w-52 rounded-2xl bg-paper ring-1 ring-ink-10">
                        <p class="text-xs text-ink-60 mt-2">{{ __('wallet.bangla_qr_scan') }}</p>
                        <button type="button" @click="save()" class="btn-dark btn-sm mt-2"><x-lucide-image-down class="size-4" /> {{ __('wallet.bangla_qr_save_image') }}</button>
                    </div>
                @elseif ($method)
                    <div class="rounded-2xl bg-brand-soft p-4 flex items-center justify-between gap-3" x-data>
                        <div><p class="text-xs text-ink-60">{{ __('site.send_money_to', ['method' => __('wallet.method_'.$method), 'amount' => taka($chosen['price'])]) }}</p>
                            <p class="font-bold num text-xl">{{ setting('site.pay_'.$method) }}</p></div>
                        <button type="button" class="btn-icon" @click="navigator.clipboard.writeText(@js((string) setting('site.pay_'.$method))); toast(@js(__('ops.copied')))"><x-lucide-copy class="size-4" /></button>
                    </div>
                @endif
                <div class="grid sm:grid-cols-2 gap-4">
                    <div>
                        <label class="label" for="o-trx">{{ __('wallet.trx_id') }}</label>
                        <input id="o-trx" wire:model="trx_id" class="input font-mono uppercase" autocomplete="off">
                        @error('trx_id') <p class="field-error">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="label" for="o-sender">{{ __('wallet.sender_number') }}</label>
                        <input type="tel" inputmode="numeric" maxlength="11" data-phone id="o-sender" wire:model="sender" class="input num">
                    </div>
                </div>
                <p class="text-xs text-ink-60 flex gap-1.5"><x-lucide-shield-check class="size-4 shrink-0" /> {{ __('site.pay_note') }}</p>
            @else
                <p class="rounded-2xl bg-brand-soft p-4 text-sm">{{ __('site.pay_later') }}</p>
            @endif
            <input wire:model="website" type="text" tabindex="-1" autocomplete="off" class="hidden" aria-hidden="true">
            <button class="btn-primary w-full text-base">
                <x-lucide-loader-circle wire:loading wire:target="submit" class="size-5 animate-spin" />
                <x-lucide-badge-check wire:loading.remove wire:target="submit" class="size-5" /> {{ __('site.f_submit') }}
            </button>
        </form>
    @else
        <form wire:submit="next" class="space-y-4">
            {{-- Plan picker --}}
            @if ($plans)
                <div>
                    <p class="label">{{ __('site.f_plan') }}</p>
                    <div class="grid grid-cols-3 gap-2">
                        @foreach ($plans as $p)
                            <button type="button" wire:click="choosePlan('{{ $p['key'] }}')"
                                    class="rounded-2xl px-2 py-3 text-center ring-1 transition active:scale-95 {{ $plan === $p['key'] ? 'bg-ink text-paper ring-ink' : 'ring-ink-10 hover:ring-ink' }}">
                                <span class="block text-sm font-semibold">{{ $p['name'] }}</span>
                                <span class="block text-lg font-bold num {{ $plan === $p['key'] ? 'text-brand' : '' }}">{{ taka($p['price']) }}</span>
                            </button>
                        @endforeach
                    </div>
                    @error('plan') <p class="field-error">{{ $message }}</p> @enderror
                </div>
            @endif

            <div class="grid sm:grid-cols-2 gap-4">
                <div>
                    <label class="label" for="o-club">{{ __('site.f_club') }}</label>
                    <input id="o-club" wire:model="club_name" class="input" autocomplete="organization">
                    @error('club_name') <p class="field-error">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="label" for="o-area">{{ __('site.f_area') }}</label>
                    <input id="o-area" wire:model="area" class="input" autocomplete="address-level2">
                </div>
                <div>
                    <label class="label" for="o-name">{{ __('site.f_name') }}</label>
                    <input id="o-name" wire:model="contact_name" class="input" autocomplete="name">
                    @error('contact_name') <p class="field-error">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="label" for="o-phone">{{ __('ui.phone') }}</label>
                    <input type="tel" inputmode="numeric" maxlength="11" data-phone id="o-phone" wire:model="phone" class="input num" placeholder="01XXXXXXXXX" autocomplete="tel">
                    @error('phone') <p class="field-error">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="label" for="o-slug">{{ __('site.f_slug') }}</label>
                    <div class="flex items-stretch rounded-2xl ring-1 ring-ink-10 bg-ink-3 overflow-hidden focus-within:ring-2 focus-within:ring-ink">
                        <span class="flex items-center pl-4 pr-1 text-sm text-ink-40 whitespace-nowrap">…/</span>
                        <input id="o-slug" data-slug wire:model="slug" class="min-w-0 flex-1 bg-transparent h-12 pr-4 lowercase outline-none" autocapitalize="off" spellcheck="false" placeholder="uttara-club">
                    </div>
                    <p class="text-xs text-ink-40 mt-1">{{ __('site.f_slug_help') }}</p>
                    @error('slug') <p class="field-error">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="label" for="o-email">{{ __('site.f_email') }}</label>
                    <input id="o-email" wire:model="email" type="email" class="input" autocomplete="email">
                    @error('email') <p class="field-error">{{ $message }}</p> @enderror
                </div>
            </div>
            <div>
                <label class="label" for="o-msg">{{ __('site.f_message') }}</label>
                <textarea id="o-msg" wire:model="message" rows="3" class="input h-auto! py-3"></textarea>
                @error('message') <p class="field-error">{{ $message }}</p> @enderror
            </div>
            <button class="btn-primary w-full text-base">
                <x-lucide-loader-circle wire:loading wire:target="next" class="size-5 animate-spin" />
                {{ __('site.f_next_pay') }} <x-lucide-arrow-right wire:loading.remove wire:target="next" class="size-5" />
            </button>
        </form>
    @endif
</div>
