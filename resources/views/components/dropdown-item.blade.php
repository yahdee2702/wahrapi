@props([
    'icon' => null,
    'tone' => 'default', // default | danger
])

@php
    $tones = [
        'default' => 'text-text-secondary hover:bg-bg-hover hover:text-text-primary',
        'danger' => 'text-status-danger hover:bg-bg-hover',
    ];
@endphp

<li role="menuitem">
    <button {{ $attributes->merge(['type' => 'button', 'class' => 'flex w-full items-center gap-2 px-3 py-2 text-body cursor-pointer '.($tones[$tone] ?? $tones['default'])]) }}>
        @if ($icon)
            <x-dynamic-component :component="'icons.'.$icon" class="size-4 shrink-0" />
        @endif
        {{ $slot }}
    </button>
</li>