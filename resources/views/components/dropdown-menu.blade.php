
@props([
    'icon' => 'more',
    'align' => 'right',
])

@php
    $position = $align === 'left' ? 'left-0' : 'right-0';
@endphp

<div
    {{ $attributes->merge(['class' => 'relative inline-block']) }}
    x-data="{ open: false }"
>
    <x-icon-button
        :icon="$icon"
        variant="secondary"
        aria-haspopup="menu"
        ::aria-expanded="open.toString()"
        @click="open = !open"
    />

    <ul
        x-cloak
        x-show="open"
        @click.outside="open = false"
        @keydown.escape.window="open = false"
        role="menu"
        class="absolute {{ $position }} top-full mt-1 z-20
               min-w-44 rounded-md border border-border-default
               bg-bg-raised py-1 shadow-lg"
    >
        {{ $slot }}
    </ul>
</div>
