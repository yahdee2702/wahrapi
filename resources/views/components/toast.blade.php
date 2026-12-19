@props([
    'tone' => 'success', // success | warning | danger
    'message' => '',
])

@php
    $tones = [
        'success' => 'text-status-success',
        'warning' => 'text-status-warning',
        'danger' => 'text-status-danger',
    ];
@endphp

<div {{ $attributes->merge(['class' => 'flex items-center gap-3 rounded-md border border-border-default bg-bg-raised px-4 py-3 shadow-lg']) }} role="status">
    <span class="size-2 shrink-0 rounded-full {{ $tones[$tone] }} bg-current"></span>
    <p class="text-body text-text-primary">{{ $message }}</p>
</div>
