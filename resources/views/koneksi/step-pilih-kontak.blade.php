<x-layout>
    <div class="mb-6">
        <h1 class="text-h1 text-text-primary">Hubungkan WhatsApp</h1>
        <p class="mt-1 text-body text-text-muted">
            Pilih kontak dan grup yang ingin Anda lacak.
        </p>
    </div>

    <x-steps current="1" class="mb-6" />

    <div class="flex flex-col gap-6">
        <livewire:livewire.session-chats-select :session="$session"/>

        {{-- Aksi --}}
        <div class="flex justify-end gap-3">
            <x-button variant="secondary">Kembali</x-button>
            <x-button>Lanjut</x-button>
        </div>
    </div>

    @push('scripts')
        @vite('resources/js/helper.js')
    @endpush
</x-layout>
