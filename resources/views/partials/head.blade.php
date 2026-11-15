<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no, viewport-fit=cover">
<meta name="theme-color" content="#000000">
<meta name="csrf-token" content="{{ csrf_token() }}">
{{-- Where this copy lives: "/" for the main site, "/clubone/" for a club in a folder --}}
<meta name="app-base" content="{{ rtrim(parse_url(url('/'), PHP_URL_PATH) ?? '', '/') }}/">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-status-bar-style" content="black">
<meta name="apple-mobile-web-app-title" content="{{ $brandName }}">
<title>{{ isset($title) && $title ? $title.' · ' : '' }}{{ $brandName }}</title>
@php
    $ogTitle = (isset($title) && $title ? $title.' · ' : '').$brandName;
    $ogDesc = $ogDescription ?? (setting('brand.tagline') ?: $brandName);
    $ogImage = \App\Support\Tenancy::hq() && ! \App\Support\Tenancy::current()
        ? asset('brand/og-site.jpg').'?v=1'
        : (setting('brand.og_image') ? asset('storage/'.setting('brand.og_image')).'?v='.setting('brand.og_version', 1) : asset('brand/og.jpg').'?v=5');
@endphp
<meta name="description" content="{{ $ogDesc }}">
<meta property="og:type" content="website">
<meta property="og:site_name" content="{{ $brandName }}">
<meta property="og:title" content="{{ $ogTitle }}">
<meta property="og:description" content="{{ $ogDesc }}">
<meta property="og:url" content="{{ url()->current() }}">
<meta property="og:image" content="{{ $ogImage }}">
<meta property="og:image:width" content="1200">
<meta property="og:image:height" content="630">
<meta property="og:image:alt" content="{{ $brandName }}">
<meta property="og:locale" content="bn_BD">
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="{{ $ogTitle }}">
<meta name="twitter:description" content="{{ $ogDesc }}">
<meta name="twitter:image" content="{{ $ogImage }}">
<link rel="manifest" href="{{ route('manifest') }}">
<link rel="icon" href="{{ $brandLogo ?? asset('favicon.svg') }}">
<link rel="apple-touch-icon" href="{{ $brandLogo ?? asset('icons/apple-touch-icon.png') }}">
@if (config("services.vapid.public_key"))<meta name="vapid-key" content="{{ config("services.vapid.public_key") }}">@endif
@vite(['resources/css/app.css', 'resources/js/app.js'])
@livewireStyles
