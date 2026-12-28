@props([
    'title' => null,
])

@php
    $id = $attributes->get('id', 'modal-'.uniqid());
@endphp

<div
    {{ $attributes->merge(['class' => 'fixed inset-0 z-50 flex items-center justify-center p-4']) }}
    x-data="{ show: false }"
    x-cloak
    x-show="show"
    @open-modal.window="if ($event.detail === '{{ $id }}' || $event.detail?.id === '{{ $id }}' || (Array.isArray($event.detail) && $event.detail[0] === '{{ $id }}')) show = true"
    @close-modal.window="if ($event.detail === '{{ $id }}' || $event.detail?.id === '{{ $id }}' || (Array.isArray($event.detail) && $event.detail[0] === '{{ $id }}')) show = false"
    @keydown.escape.window="show = false">

    <div class="absolute inset-0 bg-bg-canvas/60" @click="show = false"></div>
    <div {{ $attributes->except('class')->merge(['class' => 'relative z-10 max-h-[calc(100dvh-2rem)] w-full max-w-md overflow-y-auto rounded-lg border border-border-default bg-bg-raised p-4 shadow-lg sm:p-6']) }} role="dialog" aria-modal="true">
        @if ($title)
            <h2 class="text-h2 font-semibold text-text-primary">{{ $title }}</h2>
        @endif
        <div class="mt-4 text-body text-text-secondary">
            {{ $slot }}
        </div>
        @isset($actions)
            <div class="mt-6 flex justify-end gap-3">
                {{ $actions }}
            </div>
        @endisset
    </div>
</div>
