@props([
    'label' => null,
    'checked' => false,
    'disabled' => false,
])

<label class="relative inline-flex items-center gap-2 {{ $disabled ? 'opacity-50 pointer-events-none' : 'cursor-pointer' }}">

    <input
        type="checkbox"
        {{ $attributes->merge(['class' => 'peer sr-only']) }}
        @checked($checked)
        @disabled($disabled)
    >
    <span
        class="relative block size-5 shrink-0
               rounded-sm bg-bg-raised
               border border-border-strong
               peer-focus-visible:outline-2
               peer-focus-visible:outline-offset-2
               peer-focus-visible:outline-focus-ring
               peer-checked:[&>span]:opacity-100"
    >
        <span
            class="absolute -inset-px flex items-center justify-center
                   rounded-sm bg-accent-default
                   opacity-0 transition-opacity duration-150"
        >
            <svg
                viewBox="0 0 24 24"
                fill="none"
                xmlns="http://www.w3.org/2000/svg"
                class="size-3.5 shrink-0"
            >
                <path
                    d="M20 6.5L9 17.5L4 12.5"
                    stroke="white"
                    stroke-width="3"
                    stroke-linecap="round"
                    stroke-linejoin="round"
                />
            </svg>
        </span>
    </span>

    @if ($label)
        <span class="text-body text-text-primary select-none">{{ $label }}</span>
    @endif

</label>
