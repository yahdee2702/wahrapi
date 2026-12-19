@props([
    'label' => null,
    'disabled' => false,
    'options' => [],
])

@php
    $id = $attributes->get('id', 'select-'.uniqid());
@endphp

<div {{ $attributes->only('class')->merge(['class' => 'flex flex-col gap-1']) }} x-data="{ open: false, selectedLabel: '' }" x-cloak>
    @if ($label)
        <span id="{{ $id }}-label" class="text-label font-medium text-text-secondary">
            {{ $label }}
        </span>
    @endif
    <div class="relative">
        <button type="button" id="{{ $id }}" aria-haspopup="listbox" aria-expanded="false" {{ $attributes->except(['id', 'class', 'options'])->merge(['class' => 'flex h-10 w-full items-center justify-between gap-2 rounded-md border border-border-default bg-bg-surface px-3 text-body text-text-primary focus:outline-none focus:ring-2 focus:ring-focus-ring disabled:opacity-50']) }} @if ($disabled) disabled @endif @click="open = !open">
            <span x-text="selectedLabel ?? '{{ $options ? array_key_first($options) : '' }}'"></span>
            <x-icons.chevron-down class="size-4 text-text-muted" />
        </button>
        <ul x-show="open" @click.outside="open = false" @keydown.escape.window="open = false" class="absolute z-20 mt-1 max-h-60 w-full overflow-auto rounded-md border border-border-default bg-bg-raised py-1 shadow-lg" role="listbox">
            @foreach ($options as $value => $text)
                <li role="option" @click="selectedLabel = '{{ $text }}'; open = false" class="cursor-pointer px-3 py-2 text-body text-text-secondary hover:bg-bg-hover hover:text-text-primary">
                    {{ $text }}
                </li>
            @endforeach
        </ul>
    </div>
</div>
