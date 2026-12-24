@props([
    'sessionName' => '',
    'displayName' => '',
    'status' => 'connected', // connected | disconnected
    'options' => [],
])

@php
    $id = $attributes->get('id', 'account-' . uniqid());
@endphp

<div @click="open = !open" tabindex="0" {{ $attributes->merge(['class' => 'relative flex h-14 w-full items-center gap-3 rounded-lg border border-border-default bg-bg-raised hover:bg-bg-hover focus:outline-none focus:ring-2 focus:ring-focus-ring px-3 select-none cursor-pointer']) }}
    x-data="{ open: false }" x-cloak>
    <span
        class="flex size-8 shrink-0 items-center justify-center rounded-full bg-accent-subtle text-caption font-semibold text-text-link">
        {{ collect(explode(' ', trim((string) $displayName)))->filter()->take(2)->map(fn($word) => str($word)->substr(0, 1)->upper())->implode('') ?: '?' }}
    </span>

    <div class="min-w-0 flex-1">
        <p class="truncate text-body font-medium text-text-primary">{{ $displayName }}</p>
        <p class="flex items-center gap-1.5 text-caption text-text-muted">
            <span @class([
                'size-2 rounded-full',
                'bg-status-success' => $status === 'connected',
                'bg-text-disabled' => $status !== 'connected',
            ])></span>
            {{ $status === 'connected' ? 'Terhubung' : 'Terputus' }}
        </p>
    </div>

    <div>
        <x-icons.chevron-down class="size-4" />
    </div>

    <ul x-show="open" @click.outside="open = false" @keydown.escape.window="open = false" role="listbox"
        class="absolute left-0 right-0 top-full z-20 mt-1 max-h-60 overflow-auto rounded-md border border-border-default bg-bg-raised py-1 shadow-lg">
        @foreach ($options as $option)
            <li role="option" @click="$wire.set('session', '{{ $option['id'] }}'); open = false"
                class="cursor-pointer px-3 py-2 text-body text-text-secondary hover:bg-bg-hover hover:text-text-primary">
                {{ $option['label'] }}
            </li>
        @endforeach
    </ul>
</div>
