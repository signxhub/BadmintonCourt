@props(['user', 'size' => 'size-10'])
@if ($user->avatarUrl())
    <img src="{{ $user->avatarUrl() }}" alt="" {{ $attributes->class("$size rounded-full object-cover ring-2 ring-paper") }}>
@else
    <span {{ $attributes->class("$size rounded-full grid place-items-center bg-brand text-ink font-bold text-sm ring-2 ring-paper") }}>{{ $user->initials() }}</span>
@endif
