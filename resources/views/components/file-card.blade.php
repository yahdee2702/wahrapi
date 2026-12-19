@props([
    'name',
    'preview' => null, // URL gambar jika ada thumbnail
])

<div {{ $attributes->merge(['class' => 'group flex flex-col overflow-hidden rounded-lg bg-bg-surface border border-border-default transition-colors hover:border-border-strong']) }}>
    {{-- Area preview atas --}}
    <div class="relative flex aspect-16/10 w-full items-center justify-center bg-bg-canvas/60 overflow-hidden">
        @if ($preview)
            <img src="{{ $preview }}" alt="{{ $name }}" class="size-full object-cover">
        @elseif (isset($thumbnail))
            {{ $thumbnail }}
        @else
            <svg class="size-8 text-text-muted" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                <path d="M14.5 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7.5L14.5 2z"/>
                <polyline points="14 2 14 8 20 8"/>
                <line x1="16" x2="8" y1="13" y2="13"/>
                <line x1="16" x2="8" y1="17" y2="17"/>
                <line x1="10" x2="8" y1="9" y2="9"/>
            </svg>
        @endif
    </div>

    {{-- Footer nama file --}}
    <div class="flex items-center gap-2 bg-bg-surface px-3 py-2.5">
        @if (isset($icon))
            <span class="shrink-0 text-text-secondary">{{ $icon }}</span>
        @else
            <svg class="size-4 shrink-0 text-text-secondary" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M14.5 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7.5L14.5 2z"/>
                <polyline points="14 2 14 8 20 8"/>
            </svg>
        @endif
        <span class="truncate text-label text-text-primary" title="{{ $name }}">{{ $name }}</span>
    </div>
</div>
