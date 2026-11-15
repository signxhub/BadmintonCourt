<div>
    @if ($sent)
        <div class="text-center py-10 animate-pop">
            <span class="mx-auto grid place-items-center size-20 rounded-full bg-brand text-ink"><x-lucide-party-popper class="size-10" /></span>
            <h3 class="mt-5 text-3xl font-bold">{{ __('site.sent_title') }}</h3>
            <p class="mt-2 text-ink-60">{{ __('site.sent_body') }}</p>
        </div>
    @else
        <form wire:submit="submit" class="space-y-4">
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
                    <input id="o-phone" wire:model="phone" type="tel" inputmode="numeric" class="input num" placeholder="01XXXXXXXXX" autocomplete="tel">
                    @error('phone') <p class="field-error">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="label" for="o-slug">{{ __('site.f_slug') }}</label>
                    <div class="flex items-stretch rounded-2xl ring-1 ring-ink-10 bg-ink-3 overflow-hidden focus-within:ring-2 focus-within:ring-ink">
                        <span class="flex items-center pl-4 pr-1 text-sm text-ink-40 whitespace-nowrap">…/</span>
                        <input id="o-slug" wire:model="slug" class="min-w-0 flex-1 bg-transparent h-12 pr-4 lowercase outline-none" autocapitalize="off" spellcheck="false" placeholder="uttara-club">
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
            {{-- Honeypot --}}
            <input wire:model="website" type="text" tabindex="-1" autocomplete="off" class="hidden" aria-hidden="true">
            <button class="btn-primary w-full text-base">
                <x-lucide-loader-circle wire:loading wire:target="submit" class="size-5 animate-spin" />
                <x-lucide-send wire:loading.remove wire:target="submit" class="size-5" /> {{ __('site.f_submit') }}
            </button>
        </form>
    @endif
</div>
