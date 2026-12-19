@props([
    'name' => 'Avatar',
    'initials' => null,
])

@php
    $initials = $initials ?? collect(str($name)->split('/\s+/'))
        ->take(2)
        ->map(fn ($word) => str($word)->upper()->substr(0, 1))
        ->implode('');
@endphp

<span {{ $attributes->merge(['class' => 'flex size-8 shrink-0 items-center justify-center rounded-full bg-accent-subtle text-caption font-semibold text-text-link']) }}>
    {{ $initials }}
</span>
