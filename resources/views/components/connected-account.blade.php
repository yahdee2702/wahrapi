@props([
    'session_name' => '',
    'display_name' => '',
    'phone' => '',
    'status' => 'terputus',
    'group' => 0,
    'contact' => 0,
    'time' => ''
])

@php
    $connectionTones = [
        'connected' => 'success',
        'disconnected' => 'default',
    ];
@endphp

<div {{ $attributes->merge(['class' => 'flex flex-col rounded-lg border border-border-default bg-bg-surface p-4 sm:p-6']) }}>
    <form id="delete-form-{{$session_name}}" action="{{ route('koneksi.delete', ['session' => $session_name ?: 'sess']) }}" method="POST" class="flex-1 flex items-center gap-3">
        @method("DELETE")
        @csrf
        <x-default-avatar name="{{ $display_name }}" />

        <div class="flex min-w-0 flex-1 flex-col">
            <span class="flex-1 truncate text-body font-medium text-text-primary">
                {{ $display_name }}
            </span>
            <span class="flex-1 mt-1 truncate text-caption text-text-muted">
                {{ $phone }}
            </span>
        </div>

        <x-badge class="shrink-0" :tone="$connectionTones[$status]">
            {{ ucfirst($status) }}
        </x-badge>

        <x-dropdown-menu aria-label="Menu akun" class="shrink-0 [&>button]:size-11 lg:[&>button]:size-10 [&_li>button]:min-h-11 lg:[&_li>button]:min-h-0">
            <x-dropdown-item icon="edit" @click="window.location.href = '{{route('koneksi.edit', ['session' => $session_name])}}'">Edit Koneksi</x-dropdown-item>
            <x-dropdown-item icon="trash" @click="$dispatch('open-modal', 'delete-modal-{{ $session_name }}')" tone="danger">Hapus Koneksi</x-dropdown-item>
        </x-dropdown-menu>
    </form>

    <x-modal id="delete-modal-{{ $session_name }}" title="Hapus akun WhatsApp?">
        Akun ini tidak akan dilacak lagi. Pesan dan file yang sudah tersimpan tetap ada.
        <x-slot:actions>
            <x-button variant="secondary" class="min-h-11 lg:min-h-10"
                @click="$dispatch('close-modal', 'delete-modal-{{ $session_name }}')">Batal</x-button>
            <x-button type="submit" form="delete-form-{{$session_name}}" variant="danger" class="min-h-11 lg:min-h-10">Hapus</x-button>
        </x-slot:actions>
    </x-modal>

    <p class="mt-4 text-caption text-text-muted">
        {{ $group }} grup · {{ $contact }} kontak · Sinkron {{ $time }}
    </p>
</div>
