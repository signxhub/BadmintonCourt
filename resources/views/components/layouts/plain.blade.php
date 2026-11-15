@props(['title' => null])
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>@include('partials.head', ['title' => $title])</head>
<body class="min-h-dvh grid place-items-center bg-paper p-6">{{ $slot }}
@livewireScriptConfig
</body>
</html>
