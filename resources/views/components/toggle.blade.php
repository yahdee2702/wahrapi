@props([
    'label' => null,
    'checked' => false,
    'disabled' => false,
    'value' => '1',
])

@php
    $id = $attributes->get('id', 'toggle-' . uniqid());
    $name = $attributes->get('name');
@endphp

<div class="inline-flex items-center gap-2">

    @if ($name)
        <input type="hidden" name="{{ $name }}" value="0" @disabled($disabled)>
    @endif

    <div class="relative inline-flex h-6 w-11 shrink-0 items-center">

        <input type="checkbox" role="switch" id="{{ $id }}" value="{{ $value }}"
            {{ $attributes->except(['id'])->merge(['class' => 'peer absolute inset-0 z-10 h-full w-full cursor-pointer opacity-0']) }}
            @checked($checked) @disabled($disabled)>

        <label for="{{ $id }}"
            class="absolute inset-0 rounded-full bg-bg-hover
                   transition-colors duration-200
                   peer-checked:bg-accent-default
                   peer-disabled:opacity-60
                   peer-disabled:cursor-not-allowed"></label>

        <span
            class="pointer-events-none absolute left-0.5 top-0.5 z-20
                   size-5 rounded-full bg-text-on-accent shadow
                   translate-x-0
                   transition-transform duration-200 ease-in-out
                   peer-checked:translate-x-5
                   peer-disabled:opacity-60"></span>

    </div>

    @if ($label)
        <label for="{{ $id }}"
            class="text-body text-text-primary {{ $disabled ? 'cursor-not-allowed opacity-60' : 'cursor-pointer' }}">
            {{ $label }}
        </label>
    @endif

</div>
