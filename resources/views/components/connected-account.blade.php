@props([
    'name' => '',
    'phone' => '',
    'status' => 'terputus',
    'group' => 0,
    'contact' => 0,
    'time' => ''
])

@php
    $priorityTones = [
        'terhubung' => 'success',
        'terputus' => 'default',
    ];
@endphp

<div {{ $attributes->merge(['class' => 'flex flex-col rounded-lg border border-border-default bg-bg-surface p-6']) }}>
    <div class="flex-1 flex items-center gap-3">
        <x-default-avatar name="{{ $name }}" />

        <div class="flex-1 flex flex-col">
            <span class="flex-1 truncate text-body font-medium text-text-primary">
                {{ $name }}
            </span>
            <span class="flex-1 mt-1 truncate text-caption text-text-muted">
                {{ $phone }}
            </span>
        </div>

        <x-badge :tone="$priorityTones[$status]">
            {{ ucfirst($status) }}
        </x-badge>

        <x-dropdown-menu aria-label="Menu akun">
            <x-dropdown-item icon="edit">Edit Koneksi</x-dropdown-item>
            <x-dropdown-item icon="trash" tone="danger">Hapus Koneksi</x-dropdown-item>
        </x-dropdown-menu>
    </div>

    <p class="mt-4 text-caption text-text-muted">
        {{ $group }} grup · {{ $contact }} kontak · Sinkron {{ $time }}
    </p>
</div>
