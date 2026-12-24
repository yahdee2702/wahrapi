@props([
    'sender' => '',
    'time' => '',
])

<div {{ $attributes->merge(['class' => 'flex max-w-[80%] flex-col gap-1 self-start rounded-lg border border-border-default bg-bg-raised px-3 py-2']) }}>
    @if ($sender)
        <span class="text-caption font-medium text-text-link">{{ $sender }}</span>
    @endif

    {{ $slot }}

    @if ($time)
        <span class="self-end text-caption text-text-muted">{{ $time }}</span>
    @endif
</div>
