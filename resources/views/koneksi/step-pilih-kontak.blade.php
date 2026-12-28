<x-layout title="Pilih Kontak — WAhRapi">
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
        <div class="flex justify-end gap-3" x-data>
            <x-button
                type="button"
                class="min-h-11 flex-1 sm:flex-none lg:min-h-10"
                variant="secondary"
                x-on:click="postForRedirect('{{ route('koneksi.retreatStep', ['session' => $session->session_name ?: '', 'previous_step' => 1]) }}')">
                Kembali
            </x-button>

            <x-button
                type="button"
                class="min-h-11 flex-1 sm:flex-none lg:min-h-10"
                x-on:click="postForRedirect('{{ route('koneksi.proceedStep', ['session' => $session->session_name ?: '', 'next_step' => 3]) }}')">
                Lanjut
            </x-button>
        </div>
    </div>
</x-layout>
