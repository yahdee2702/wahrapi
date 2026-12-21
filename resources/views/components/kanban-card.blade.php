@props([
    'taskId',
    'title',
    'course' => null,
    'schedule' => null,
    'source' => null,
    'overdue' => false,
    'detected' => false,
    'fromLecturer' => false,
])

<article
    wire:sort:item="{{ $taskId }}"
    {{ $attributes->merge([
        'class' => 'group flex flex-col gap-2 rounded-lg border border-border-default bg-bg-raised p-4 transition-colors hover:border-border-strong cursor-grab active:cursor-grabbing',
    ]) }}
>
    <div class="flex items-start justify-between gap-2">
        <div class="flex flex-wrap items-center gap-1.5">
            @if ($course)
                <x-badge tone="accent">{{ $course }}</x-badge>
            @endif
            @if ($detected)
                <x-badge tone="warning">Terdeteksi</x-badge>
            @endif
            @if ($fromLecturer && ! $course)
                <x-badge tone="neutral">Dosen</x-badge>
            @endif
        </div>

        @isset($actions)
            <div wire:sort:ignore class="flex shrink-0 items-center gap-1">
                {{ $actions }}
            </div>
        @endisset
    </div>

    <h4 class="text-body font-semibold text-text-primary">{{ $title }}</h4>

    @if ($schedule)
        <p @class([
            'text-caption',
            'text-status-danger' => $overdue,
            'text-text-secondary' => ! $overdue,
        ])>
            {{ $schedule }}
        </p>
    @endif

    @if ($source)
        <p class="text-caption text-text-muted">{{ $source }}</p>
    @endif
</article>
