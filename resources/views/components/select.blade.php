@props([
    'label' => null,
    'disabled' => false,
    'options' => [],
    'disabled_options' => [],
    'default' => null,
])

@php
    $id = $attributes->get('id', 'select-' . uniqid());
    $name = $attributes->get('name');

    // Pastikan perbandingan key aman antara int dan string
    $disabledKeys = array_map('strval', $disabled_options);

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
    {{ $attributes->only(['class', 'wire:model', 'wire:model.live', 'x-model', 'x-on:change', '@change'])->merge(['class' => 'flex flex-col gap-1']) }}
    x-data="{
        open: false,
        selected: @js((string) $selected),
        selectedLabel: @js($selectedLabel),
        options: @js(collect($options)->mapWithKeys(fn ($text, $value) => [(string) $value => $text])->all()),
        disabledKeys: @js($disabledKeys),
        init() {
            this.selectedLabel = this.options[String(this.selected)] ?? this.selectedLabel;
            this.$watch('selected', (val) => {
                this.selectedLabel = this.options[String(val)] ?? '';
            });
        },
        choose(value, label) {
            if (this.disabledKeys.includes(value)) {
                return;
            }
            if (this.selected === value) {
                this.open = false;
                return;
            }
            this.selected = value;
            this.selectedLabel = label;
            this.open = false;

            this.$dispatch('change', value);
        }
    }"
    x-modelable="selected"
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
            {{ $attributes->except(['id', 'class', 'options', 'disabled_options', 'name', 'wire:model', 'wire:model.live', 'x-model', 'x-on:change', '@change', 'wire:change'])->merge([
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
            <x-icons.chevron-down class="size-4 text-text-muted" />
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
                @php
                    $isDisabled = in_array((string) $value, $disabledKeys, true);
                @endphp

                <li
                    id="{{ $id }}-option-{{ $loop->index }}"
                    role="option"
                    aria-disabled="{{ $isDisabled ? 'true' : 'false' }}"
                    :aria-selected="selected === @js((string) $value)"
                    @if (! $isDisabled)
                        @click="choose(@js((string) $value), @js($text))"
                    @endif
                    class="px-3 py-2 text-body {{ $isDisabled
                        ? 'cursor-not-allowed text-text-muted opacity-50'
                        : 'cursor-pointer text-text-secondary hover:bg-bg-hover hover:text-text-primary' }}"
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
