@props([
    'label' => '',
    'active' => false,
])

<button
    {{ $attributes->merge(['type' => 'button', 'class' => 'inline-flex h-8 items-center gap-1.5 rounded-full border px-3 text-label font-medium transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-focus-ring ' . ($active ? 'border-accent-default bg-accent-subtle text-text-primary' : 'border-border-default bg-bg-surface text-text-secondary hover:bg-bg-hover cursor-pointer')]) }}>
    {{ empty(trim($slot)) ? $label : $slot }}
</button>
