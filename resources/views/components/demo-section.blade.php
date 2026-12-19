@props(['title', 'description' => null])

<section {{ $attributes->merge(['class' => 'flex flex-col gap-4 rounded-lg border border-border-default bg-bg-surface p-6']) }}>
    <div class="flex flex-col gap-1">
        <h2 class="text-h2 font-semibold text-text-primary">{{ $title }}</h2>
        @if ($description)
            <p class="text-body text-text-muted">{{ $description }}</p>
        @endif
    </div>
    <div {{ $attributes->only('class') ? '' : 'class="flex flex-col gap-4"' }}>
        {{ $slot }}
    </div>
</section>
