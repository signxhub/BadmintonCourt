<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no, viewport-fit=cover">
<meta name="theme-color" content="#000000">
<meta name="csrf-token" content="{{ csrf_token() }}">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-status-bar-style" content="black">
<meta name="apple-mobile-web-app-title" content="{{ $brandName }}">
<title>{{ isset($title) && $title ? $title.' · ' : '' }}{{ $brandName }}</title>
<link rel="manifest" href="{{ route('manifest') }}">
<link rel="icon" href="{{ $brandLogo ?? asset('favicon.svg') }}">
<link rel="apple-touch-icon" href="{{ $brandLogo ?? asset('icons/apple-touch-icon.png') }}">
@if (config("services.vapid.public_key"))<meta name="vapid-key" content="{{ config("services.vapid.public_key") }}">@endif
@vite(['resources/css/app.css', 'resources/js/app.js'])
@livewireStyles
