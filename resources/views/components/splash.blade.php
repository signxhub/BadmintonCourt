{{-- Brand splash: plays the animated logo once per browser session (skipped on later page loads). --}}
<div x-data="{ show: false, init() {
         try { if (sessionStorage.getItem('chapde-splash')) return; sessionStorage.setItem('chapde-splash', '1'); } catch (e) { return; }
         this.show = true; setTimeout(() => this.show = false, 1900);
     } }" x-cloak x-show="show"
     x-transition:leave="transition duration-500 ease-in" x-transition:leave-end="opacity-0 scale-105"
     class="fixed inset-0 z-[200] grid place-items-center bg-ink">
    <div class="flex flex-col items-center gap-6">
        <x-logo-animated dark :replay="false" class="h-20 sm:h-24" />
        <span class="h-1 w-24 rounded-full bg-white/10 overflow-hidden"><span class="block h-full bg-brand animate-[splash-bar_1.6s_ease-in-out_both]"></span></span>
    </div>
</div>
