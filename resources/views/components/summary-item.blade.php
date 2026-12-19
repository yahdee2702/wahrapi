@props([
    'name' => '',
    'type' => 'Grup', // Grup | Kontak
    'priority' => 'Sedang', // Rendah | Sedang | Tinggi
    'initials' => null,
])

@php
    $initials = $initials ?? collect(str($name)->split('/\s+/'))
        ->take(2)
        ->map(fn ($word) => str($word)->upper()->substr(0, 1))
        ->implode('');

    $priorityTones = [
        'Rendah' => 'neutral',
        'Sedang' => 'accent',
        'Tinggi' => 'warning',
    ];
@endphp

<div {{ $attributes->merge(['class' => 'flex h-14 items-center gap-3 rounded-lg border border-border-default bg-bg-raised px-4']) }}>
    <span class="flex size-8 shrink-0 items-center justify-center rounded-full bg-accent-subtle text-caption font-semibold text-text-link">
        {{ $initials }}
    </span>

    <span class="flex-1 truncate text-body font-medium text-text-primary">
        {{ $name }}
    </span>

    <x-badge :tone="$type === 'Grup' ? 'accent' : 'neutral'">
        {{ $type }}
    </x-badge>

    <x-badge :tone="$priorityTones[$priority] ?? 'neutral'">
        {{ $priority }}
    </x-badge>
</div>
