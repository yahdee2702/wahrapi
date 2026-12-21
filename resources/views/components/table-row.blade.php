@props([
    'selected' => false,
])

<tr {{ $attributes->merge(['class' => 'text-label text-text-secondary transition-colors [&>td]:h-11 [&>td]:px-4 '.($selected ? 'bg-accent-subtle' : 'hover:bg-bg-hover')]) }}>
    {{ $slot }}
</tr>
