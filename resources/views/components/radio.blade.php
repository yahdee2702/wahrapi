
@props([
    'label' => null,
    'checked' => false,
    'disabled' => false,
])

<label class="inline-flex items-center gap-2 {{ $disabled ? 'opacity-50 pointer-events-none' : '' }}">
    <input
        type="radio"
        {{ $attributes->merge([
            'class' => 'size-[18px] accent-accent-default
                        border-border-strong bg-bg-raised
                        focus:ring-2 focus:ring-focus-ring'
        ]) }}
        @checked($checked)
        @disabled($disabled)
    >

    @if ($label)
        <span class="text-body text-text-primary">{{ $label }}</span>
    @endif
</label>
