@props([
    'name' => '',
    'phone' => '',
    'status' => 'terputus',
])

@php
    $priorityTones = [
        'terhubung' => 'success',
        'terputus' => 'default',
    ];
@endphp

<div {{ $attributes->merge(['class' => 'flex flex-col rounded-lg border border-border-default bg-bg-raised p-3']) }}>
    <div class="flex-1 flex items-center gap-3">
        <x-default-avatar name="{{ $name }}" />

        <div class="flex-1 flex flex-col">
            <span class="flex-1 truncate text-body font-medium text-text-primary">
                {{ $name }}
            </span>
            <span class="flex-1 mt-1 truncate text-caption text-text-muted">
                {{ $phone }}
            </span>
        </div>

        <x-badge :tone="$priorityTones[$status]">
            {{ ucfirst($status) }}
        </x-badge>
    </div>
</div>
