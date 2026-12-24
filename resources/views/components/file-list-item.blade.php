@props([
    'name' => '',
    'meta' => '',
    'icon' => 'file',
    'href' => null,
])

<a @if ($href) href="{{ $href }}" target="_blank" rel="noopener" @endif
    {{ $attributes->merge(['class' => 'flex h-15 items-center gap-3 rounded-lg border border-border-default bg-bg-raised px-3 transition-colors hover:bg-bg-hover focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-focus-ring']) }}>
    <span class="flex size-9 shrink-0 items-center justify-center rounded-md bg-bg-hover text-text-secondary">
        <x-dynamic-component :component="'icons.'.$icon" class="size-4" />
    </span>

    <span class="min-w-0 flex-1">
        <span class="block truncate text-body font-medium text-text-primary" title="{{ $name }}">{{ $name }}</span>
        @if ($meta)
            <span class="block truncate text-caption text-text-muted">{{ $meta }}</span>
        @endif
    </span>

    @if ($href)
        <x-icons.download class="size-4 shrink-0 text-text-muted" />
    @endif
</a>
