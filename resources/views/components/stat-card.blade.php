@props([
    'title',
    'count' => '0 file',
    'usage' => '0 GB dari 5 GB',
    'percentage' => 0,
    'variant' => 'accent',
    'icon' => 'file',
])

@php
    $variants = [
        'danger' => [
            'bg' => 'bg-status-danger',
            'bar' => 'bg-status-danger',
            'icon' => 'text-text-on-accent',
        ],
        'warning' => [
            'bg' => 'bg-status-warning',
            'bar' => 'bg-status-warning',
            'icon' => 'text-text-on-warning',
        ],
        'success' => [
            'bg' => 'bg-status-success',
            'bar' => 'bg-status-success',
            'icon' => 'text-text-on-warning',
        ],
        'accent' => [
            'bg' => 'bg-accent-default',
            'bar' => 'bg-accent-default',
            'icon' => 'text-text-on-accent',
        ],
    ];

    $style =$variants[$variant] ?? $variants['accent'];
    $progress = max(0, min(100, (int)$percentage));
@endphp

<div {{ $attributes->merge(['class' => 'flex flex-col gap-3 rounded-lg bg-bg-surface p-4']) }}>
    <div class="flex items-center gap-3">
        <div class="flex size-10 shrink-0 items-center justify-center rounded-md {{ $style['bg'] }} {{$style['icon'] }}">
            @if ($icon)
                <x-dynamic-component :component="'icons.'.$icon" />
            @else
                {{ $slot }}
            @endif
        </div>

        <div class="min-w-0">
            <h3 class="truncate text-label font-medium text-text-primary">{{ $title }}</h3>
            <p class="truncate text-caption text-text-muted">{{ $count }}</p>
        </div>
    </div>

    <div class="h-1 w-full overflow-hidden rounded-full bg-bg-hover">
        <div
            class="h-full rounded-full transition-all duration-300 {{ $style['bar'] }}"
            style="width: {{ $progress }}%"
        ></div>
    </div>

    <p class="text-caption text-text-muted">{{ $usage }}</p>
</div>
