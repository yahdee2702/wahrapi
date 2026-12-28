@props([
    'label' => null,
    'helper' => null,
    'error' => null,
    'prefix' => '+62',
    'size' => 'medium', // large | medium
])

<div {{ $attributes->only('class')->merge(['class' => 'flex flex-col gap-1']) }}>
    @if ($label)
        <label for="{{ $attributes->get('id') }}" class="text-label font-medium text-text-secondary">
            {{ $label }}
        </label>
    @endif
    <div class="flex {{ $size === 'large' ? 'h-12' : 'h-10' }} w-full items-center rounded-md border bg-bg-raised focus-within:ring-2 focus-within:ring-focus-ring {{ $error ? 'border-status-danger' : 'border-border-default' }}">
        <span class="border-r border-border-default px-3 text-body text-text-muted">{{ $prefix }}</span>
        <input type="tel" {{ $attributes->except(['class', 'prefix'])->merge(['class' => 'h-full min-w-0 w-full rounded-md bg-transparent px-3 text-body text-text-primary placeholder:text-text-muted focus:outline-none']) }}>
    </div>
    @if ($error)
        <p class="text-caption text-status-danger">{{ $error }}</p>
    @elseif ($helper)
        <p class="text-caption text-text-muted">{{ $helper }}</p>
    @endif
</div>
