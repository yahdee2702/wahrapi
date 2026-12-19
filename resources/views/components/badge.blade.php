@props([
    'tone' => 'neutral', // neutral | accent | success | warning | danger
])

@php
    $tones = [
        'neutral' => 'bg-bg-raised text-text-secondary border-border-default',
        'accent' => 'bg-accent-subtle text-text-link border-accent-default',
        'success' => 'bg-status-success/15 text-status-success border-status-success/30',
        'warning' => 'bg-status-warning/15 text-status-warning border-status-warning/30',
        'danger' => 'bg-status-danger/15 text-status-danger border-status-danger/30',
    ];
@endphp

<span {{ $attributes->merge(['class' => 'inline-flex items-center rounded-full border px-2.5 py-1 text-caption font-medium '.($tones[$tone] ?? $tones['neutral'])]) }}>
    {{ $slot }}
</span>
