
@props([
    'placeholder' => 'Cari…',
])

<div
    x-data="{ query: '' }"
    {{ $attributes->only('class')->merge(['class' => 'relative']) }}
>
    <x-icons.search
        class="pointer-events-none absolute left-3 top-1/2 size-4
               -translate-y-1/2 text-text-muted"
    />

    <input
        x-ref="search"
        x-model="query"
        type="search"
        {{ $attributes->except(['class', 'placeholder'])->merge([
            'placeholder' => $placeholder,
            'class' => 'h-10 w-full rounded-md border border-border-default
                        bg-bg-surface pl-9 pr-10 text-body text-text-primary
                        placeholder:text-text-muted focus:outline-none
                        focus:ring-2 focus:ring-focus-ring
                        [&::-webkit-search-cancel-button]:hidden',
        ]) }}
    >

    <button
        type="button"
        x-show="query.length > 0"
        x-cloak
        @click="
            query = '';
            $refs.search.value = '';
            $refs.search.dispatchEvent(new Event('input', { bubbles: true }));
        "
        class="absolute right-3 top-1/2 -translate-y-1/2
               text-text-muted transition-colors
               hover:text-text-primary"
        aria-label="Hapus pencarian"
    >
        <x-icons.x class="size-4" />
    </button>
</div>
