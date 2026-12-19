
@props([
    'label' => null,
    'disabled' => false,
    'options' => [],
    'default' => null,
])

@php
    $id = $attributes->get('id', 'select-' . uniqid());
    $name = $attributes->get('name');

    $selected = $default ?? ($name ? old($name) : null);

    if (is_array($selected)) {
        $selected = null;
    }

    if ($selected === null && count($options)) {
        $selected = array_key_first($options);
    }

    $selectedLabel = $selected !== null
        ? ($options[$selected] ?? '')
        : '';
@endphp

<div
    {{ $attributes->only('class')->merge(['class' => 'flex flex-col gap-1']) }}
    x-data="{
        open: false,
        selected: @js((string) $selected),
        selectedLabel: @js($selectedLabel)
    }"
    x-cloak
>
    @if ($label)
        <label
            id="{{ $id }}-label"
            for="{{ $id }}"
            class="text-label font-medium text-text-secondary"
        >
            {{ $label }}
        </label>
    @endif

    @if ($name)
        <input
            type="hidden"
            name="{{ $name }}"
            :value="selected"
            @disabled($disabled)
        >
    @endif

    <div class="relative">
        <button
            type="button"
            id="{{ $id }}"
            aria-haspopup="listbox"
            :aria-expanded="open.toString()"
            {{ $attributes->except(['id', 'class', 'options', 'name'])->merge([
                'class' => 'flex h-10 w-full items-center justify-between gap-2
                            rounded-md border border-border-default bg-bg-raised
                            px-3 text-body text-text-primary focus:outline-none
                            focus:ring-2 focus:ring-focus-ring disabled:opacity-50'
            ]) }}
            @disabled($disabled)
            @click="open = !open"
            @keydown.escape="open = false"
        >
            <span x-text="selectedLabel"></span>

            <x-icons.chevron-down
                class="size-4 text-text-muted"
            />
        </button>

        <ul
            x-show="open"
            x-transition.origin.top
            @click.outside="open = false"
            @keydown.escape.window="open = false"
            class="absolute z-20 mt-1 max-h-60 w-full overflow-auto
                   rounded-md border border-border-default bg-bg-raised
                   py-1 shadow-lg"
            role="listbox"
            :aria-activedescendant="selected"
        >
            @foreach ($options as $value => $text)
                <li
                    id="{{ $id }}-option-{{ $loop->index }}"
                    role="option"
                    :aria-selected="selected === @js((string) $value)"
                    @click="
                        selected = @js((string) $value);
                        selectedLabel = @js($text);
                        open = false;
                    "
                    class="cursor-pointer px-3 py-2 text-body text-text-secondary
                           hover:bg-bg-hover hover:text-text-primary"
                    :class="selected === @js((string) $value)
                        ? 'bg-bg-hover text-text-primary'
                        : ''"
                >
                    {{ $text }}
                </li>
            @endforeach
        </ul>
    </div>
</div>
