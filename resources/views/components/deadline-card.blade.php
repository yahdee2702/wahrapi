@props([
    'title' => '',
    'schedule' => '',
    'overdue' => false,
])

<button
    type="button"
    {{ $attributes->merge([
        'class' => 'flex w-full flex-col gap-2 rounded-lg border px-4 py-3.5 text-left transition-colors cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-focus-ring '.($overdue
            ? 'border-status-danger/60 bg-accent-subtle hover:border-status-danger'
            : 'border-accent-default bg-accent-subtle hover:border-accent-hover'),
    ]) }}
>
    <div class="flex items-center gap-2 text-label font-medium {{ $overdue ? 'text-status-danger' : 'text-text-primary' }}">
        <x-icons.clock class="size-4 shrink-0" />
        <span class="truncate">{{ $schedule }}</span>
    </div>

    <p class="truncate text-body text-text-secondary">{{ $title }}</p>
</button>
