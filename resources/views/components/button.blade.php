@props([
    'variant' => 'primary', // primary | secondary | ghost | danger
    'size' => 'medium', // large | medium | small
    'icon' => null,
    'disabled' => false,
])

@php
    $base = 'inline-flex items-center justify-center gap-2 rounded-md font-medium transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-focus-ring disabled:opacity-50 disabled:pointer-events-none cursor-pointer';

    $sizes = [
        'large' => 'h-12 px-4 text-label',
        'medium' => 'h-10 px-4 text-body',
        'small' => 'h-8 px-3 text-label',
    ];

    $variants = [
        'primary' => 'bg-accent-default text-text-on-accent hover:bg-accent-hover active:bg-accent-pressed',
        'secondary' => 'bg-bg-raised text-text-primary border border-border-default hover:bg-bg-hover',
        'ghost' => 'bg-transparent text-text-secondary hover:bg-bg-hover hover:text-text-primary',
        'danger' => 'bg-status-danger text-text-on-accent hover:bg-status-danger/80',
    ];
@endphp

<button {{ $attributes->merge(['type' => 'button', 'class' => $base.' '.$sizes[$size].' '.$variants[$variant].($disabled ? ' opacity-50 pointer-events-none' : '')]) }}>
    @if ($icon)
        <x-dynamic-component :component="'icons.'.$icon" class="size-4" />
    @endif
    {{ $slot }}
</button>
