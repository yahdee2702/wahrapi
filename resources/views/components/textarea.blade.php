@props([
    'label' => null,
    'helper' => null,
    'error' => null,
    'disabled' => false,
])

<div {{ $attributes->only('class')->merge(['class' => 'flex flex-col gap-1']) }}>
    @if ($label)
        <label for="{{ $attributes->get('id') }}" class="text-label font-medium text-text-secondary">
            {{ $label }}
        </label>
    @endif
    <textarea {{ $attributes->merge([
        'class' => 'w-full rounded-md border bg-bg-surface px-3 py-2 text-body text-text-primary placeholder:text-text-muted focus:outline-none focus:ring-2 focus:ring-focus-ring disabled:opacity-50 '.($error ? 'border-status-danger' : 'border-border-default'),
        'rows' => 4,
    ]) }}>{{ $slot }}</textarea>
    @if ($error)
        <p class="text-caption text-status-danger">{{ $error }}</p>
    @elseif ($helper)
        <p class="text-caption text-text-muted">{{ $helper }}</p>
    @endif
</div>
