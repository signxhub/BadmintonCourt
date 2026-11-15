<div class="space-y-5">
    <div class="animate-fade-up">
        <h1 class="text-3xl font-bold tracking-tight">{{ __('finance.reports_title') }}</h1>
        <p class="text-ink-60">{{ __('finance.reports_subtitle') }}</p>
    </div>
    <div class="card grid sm:grid-cols-3 gap-3 animate-fade-up">
        <div><label class="label">{{ __('finance.from') }}</label><input type="date" wire:model.live="from" class="input"></div>
        <div><label class="label">{{ __('finance.to') }}</label><input type="date" wire:model.live="to" class="input"></div>
        <div><label class="label">{{ __('finance.member_filter') }}</label>
            <select wire:model.live="user" class="input"><option value="">{{ __('ui.all') }}</option>@foreach ($members as $m)<option value="{{ $m->id }}">{{ $m->name }}</option>@endforeach</select></div>
    </div>
    @php $icons = ['income_expense' => 'chart-column', 'matches' => 'swords', 'payments' => 'wallet', 'refunds' => 'undo-2', 'liability' => 'scale', 'reconciliation' => 'landmark', 'inventory' => 'package']; @endphp
    <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-3 stagger">
        @foreach ($types as $t)
            @php $q = ['type' => $t, 'from' => $from, 'to' => $to, 'user' => $user]; @endphp
            <div class="card lift flex flex-col">
                <span class="grid place-items-center size-11 rounded-2xl bg-brand mb-3"><x-dynamic-component :component="'lucide-'.$icons[$t]" class="size-5" /></span>
                <p class="font-bold flex-1">{{ __('finance.report_'.$t) }}</p>
                <div class="flex gap-2 mt-4">
                    <a href="{{ route('admin.reports.download', $q + ['format' => 'pdf']) }}" class="btn-dark btn-sm flex-1"><x-lucide-file-text class="size-4" /> {{ __('finance.download_pdf') }}</a>
                    <a href="{{ route('admin.reports.download', $q + ['format' => 'xlsx']) }}" class="btn-outline btn-sm flex-1"><x-lucide-sheet class="size-4" /> {{ __('finance.download_excel') }}</a>
                </div>
            </div>
        @endforeach
    </div>
</div>
