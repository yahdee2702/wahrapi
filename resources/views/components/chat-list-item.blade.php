@props([
    'name' => '',
    'type' => 'group', // Grup | Kontak
    'priority' => 1, // Rendah | Sedang | Tinggi
    'checked' => false,
    'initials' => null,
])

@php
    $priorityTones = [
        1 => 'neutral',
        2 => 'accent',
        3 => 'warning',
    ];

    $priorityTranslate = [
        0 => 'Tidak terpilih',
        1 => 'Rendah',
        2 => 'Sedang',
        3 => 'Tinggi',
    ];

    $typeTranslate = [
        'contact' => 'Kontak',
        'group' => 'Grup',
    ];
@endphp

<div {{ $attributes->merge(['class' => 'flex h-16 items-center gap-3 rounded-lg border border-border-default bg-bg-surface px-4']) }}>
    <x-default-avatar :name="$name" />

    <span class="flex-1 truncate text-body font-medium text-text-primary">
        {{ $name }}
    </span>

    <x-badge :tone="$type === 'group' ? 'accent' : 'neutral'">
        {{ $typeTranslate[$type] }}
    </x-badge>

    <div class="flex items-center gap-2">
        <span class="text-caption text-text-muted">Prioritas</span>

        <x-select
            :options="[1 => 'Rendah', 2 => 'Sedang', 3 => 'Tinggi']"
            aria-label="Prioritas {{ $name }}"
            class="w-32"
        />
    </div>

    <x-checkbox label="" :checked="$checked" aria-label="Lacak {{ $name }}" />
</div>
