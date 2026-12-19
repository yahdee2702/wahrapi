@props([
    'name' => '',
    'type' => 'Grup', // Grup | Kontak
    'priority' => 'Sedang', // Rendah | Sedang | Tinggi
    'checked' => false,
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

<div {{ $attributes->merge(['class' => 'flex h-16 items-center gap-3 rounded-lg border border-border-default bg-bg-surface px-4']) }}>
    <span class="flex size-10 shrink-0 items-center justify-center rounded-full bg-accent-subtle text-body font-semibold text-text-link">
        {{ $initials }}
    </span>

    <span class="flex-1 truncate text-body font-medium text-text-primary">
        {{ $name }}
    </span>

    <x-badge :tone="$type === 'Grup' ? 'accent' : 'neutral'">
        {{ $type }}
    </x-badge>

    <div class="flex items-center gap-2">
        <span class="text-caption text-text-muted">Prioritas</span>

        <x-select
            :options="['Rendah' => 'Rendah', 'Sedang' => 'Sedang', 'Tinggi' => 'Tinggi']"
            aria-label="Prioritas {{ $name }}"
            class="w-32"
        />
    </div>

    <x-checkbox label="" :checked="$checked" aria-label="Lacak {{ $name }}" />
</div>
