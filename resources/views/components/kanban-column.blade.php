@props([
    'title',
    'count' => 0,
    'status' => 'todo',
    'sortAction' => 'sortTask',
])

<section {{ $attributes->merge(['class' => 'flex flex-col rounded-lg border border-border-default bg-bg-surface p-4']) }}>
    <div class="mb-3 flex items-center justify-between gap-2">
        <h3 class="text-h3 font-semibold text-text-primary">{{ $title }}</h3>
        <span
            class="inline-flex min-w-6 items-center justify-center rounded-full bg-bg-raised px-2 py-0.5 text-caption font-medium text-text-muted"
            aria-label="{{ $count }} tugas"
        >
            {{ $count }}
        </span>
    </div>

    <div
        wire:sort="{{ $sortAction }}"
        wire:sort:group-id="{{ $status }}"
        wire:sort:group="tasks"
        class="flex min-h-24 flex-1 flex-col gap-3"
    >
        {{ $slot }}
    </div>

    @isset($footer)
        <div class="mt-3">
            {{ $footer }}
        </div>
    @endisset
</section>
