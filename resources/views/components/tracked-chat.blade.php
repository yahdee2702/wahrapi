@props([
    'name' => '',
    'type' => 'contact',
    'checked' => false,
])

<div {{ $attributes->merge(['class' => 'flex items-center gap-3 rounded-lg border border-border-default bg-bg-raised p-3']) }}>
    @if ($type == 'contact')
        <x-icons.message class="size-5"/>
    @else
        <x-icons.folder class="size-5"/>
    @endif
    <span class="w-full text-body font-medium">{{ $name }}</span>

    <x-checkbox :checked="$checked" />
</div>
