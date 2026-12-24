<x-layout title="Koneksi — WAhRapi">
    <div class="w-full flex justify-between">
        <div>
            <h1 class="text-h1 text-text-primary">Koneksi WhatsApp</h1>
            <p class="text-body mt-1 text-text-muted">Kelola akun WhatsApp yang terhubung dengan WAhRapi.</p>
        </div>

        <x-button icon="plus" x-data @click="window.location.href = '{{ route('koneksi.create') }}'">Tambahkan Akun</x-button>
    </div>

    <livewire:livewire.sessions-list />
</x-layout>
