@props([
    'label' => null,
    'checked' => false,
    'disabled' => false,
])

<label class="relative inline-flex items-center gap-2 {{ $disabled ? 'opacity-50 pointer-events-none' : 'cursor-pointer' }}">

    <input
        type="radio"
        {{ $attributes->merge(['class' => 'peer sr-only']) }}
        @checked($checked)
        @disabled($disabled)
    >

    {{-- Lingkaran luar --}}
    <span
        class="inline-flex size-5 shrink-0 items-center justify-center rounded-full
               border-[1.5px] border-border-strong bg-transparent
               transition-colors duration-150
               peer-checked:border-accent-default
               peer-focus-visible:outline-2
               peer-focus-visible:outline-offset-2
               peer-focus-visible:outline-focus-ring
               peer-checked:[&>span]:scale-100 peer-checked:[&>span]:opacity-100"
    >
        {{-- Titik tengah (hanya muncul saat checked) --}}
        <span
            class="size-2.5 rounded-full bg-accent-default
                   scale-0 opacity-0 transition-all duration-150"
        ></span>
    </span>

    @if ($label)
        <span class="text-body text-text-primary select-none">{{ $label }}</span>
    @endif

</label>
