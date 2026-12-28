@props([
    'name' => '',
    'type' => 'group', // Grup | Kontak
    'priority' => 1, // Rendah | Sedang | Tinggi
    'checked' => false,
    'initials' => null,
    'onPriorityChange' => null,
    'onCheckedChange' => null,
])

@php
    $typeTranslate = [
        'contact' => 'Kontak',
        'group' => 'Grup',
    ];
@endphp

<div {{ $attributes->merge(['class' => 'flex flex-wrap items-center gap-x-3 gap-y-2 rounded-lg border border-border-default bg-bg-surface p-3 lg:h-16 lg:flex-nowrap lg:px-4 lg:py-0']) }}>
    <x-default-avatar :name="$name" />

    <span class="min-w-0 flex-1 truncate text-body font-medium text-text-primary">
        {{ $name }}
    </span>

    {{-- Di ponsel, jenis dan prioritas turun ke baris kedua --}}
    <div class="order-last flex w-full items-center justify-between gap-3 lg:order-none lg:w-auto">
        <x-badge :tone="$type === 'group' ? 'accent' : 'neutral'">
            {{ $typeTranslate[$type] }}
        </x-badge>

        <div class="flex items-center gap-2">
            <span class="text-caption text-text-muted">Prioritas</span>

            <x-select
                :options="[0 => 'Tidak terpilih', 1 => 'Rendah', 2 => 'Sedang', 3 => 'Tinggi']"
                :disabled_options="[0]"
                :default="$priority"
                aria-label="Prioritas {{ $name }}"
                class="w-35.5 [&_button]:h-11 lg:[&_button]:h-10 [&_li]:min-h-11 lg:[&_li]:min-h-0"
                :x-on:change="$onPriorityChange"
            />
        </div>
    </div>

    <div class="flex shrink-0 [&>label]:size-11 [&>label]:justify-center lg:[&>label]:size-auto">
        <x-checkbox label="" :checked="$checked" aria-label="Lacak {{ $name }}" :x-on:change="$onCheckedChange" />
    </div>
</div>
