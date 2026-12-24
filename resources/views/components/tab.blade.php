@props([
    'label' => '',
    'active' => false,
])

<button
    type="button"
    role="tab"
    aria-selected="{{ $active ? 'true' : 'false' }}"
    {{ $attributes->merge([
        'class' => 'inline-flex items-center justify-center gap-1.5 border-b-2 pb-2.5 text-label font-medium transition-colors cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-focus-ring '
            . ($active
                ? 'border-accent-hover text-text-primary'
                : 'border-transparent text-text-muted hover:text-text-secondary'),
    ]) }}
>
    {{ empty(trim($slot)) ? $label : $slot }}
</button>
