@props([])

<div {{ $attributes->merge(['class' => 'flex h-14 items-center justify-center gap-2 rounded-lg border border-border-default bg-bg-surface px-4']) }}>
    <x-icons.lock class="size-4 shrink-0 text-text-muted" />
    <p class="text-caption text-text-muted">Dashboard hanya baca — WAhRapi tidak mengirim pesan ke WhatsApp.</p>
</div>
