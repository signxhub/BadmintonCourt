{{-- Draws the club's link-preview image in a staff member's browser when its name/logo changed. --}}
@php
    $u = auth()->user();
    $need = $u?->isStaff() && ! (\App\Support\Tenancy::hq() && ! \App\Support\Tenancy::current())
        && ! setting('brand.og_image') && brand_name() !== 'ChapDe' && setting('brand.og_auto_sig') !== og_auto_sig();
@endphp
@if ($need)
    <div hidden x-data="ogAuto(@js([
        'name' => brand_name(),
        'tagline' => (string) (setting('brand.tagline') ?: __('ui.og_tagline')),
        'logo' => brand_logo_url() ?? asset('brand/icon.svg'),
        'site' => preg_replace('#^https?://#', '', url('/')),
        'chips' => [__('ui.og_chip_1'), __('ui.og_chip_2'), __('ui.og_chip_3')],
        'live' => ['title' => __('ui.og_live'), 'teams' => [[__('ui.og_team_1'), '১৪'], [__('ui.og_team_2'), '১২']], 'serving' => __('ui.og_serving')],
        'sig' => og_auto_sig(),
        'upload' => route('og.auto'),
        'csrf' => csrf_token(),
    ]))"></div>
@endif
