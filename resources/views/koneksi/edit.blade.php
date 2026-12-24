<x-layout title="Edit Koneksi — WAhRapi">
    <main class="flex flex-col h-full">
        <div class="w-full flex justify-between">
            <div>
                <h1 class="text-h1 text-text-primary">Edit koneksi akun</h1>
                <p class="text-body mt-1 text-text-muted">Ubah nama akun dan pilih kontak atau grup yang dilacak.</p>
            </div>

            <x-button form="save-form" type="submit">Simpan Perubahan</x-button>
        </div>

        <div class="flex w-full flex-1 mt-6 gap-6">
            <form
                id="save-form"
                action="{{route('koneksi.update', ['session' => $session->session_name])}}"
                method="POST"
                x-data="{
                    display_name: @js($session->display_name),
                    get initials() {
                        if (!this.display_name.trim()) return '?';
                        return this.display_name
                            .trim()
                            .split(/\s+/)
                            .slice(0, 2)
                            .map(word => word[0].toUpperCase())
                            .join('');
                    }
                }"
                class="flex flex-col flex-1 h-full gap-4 rounded-lg border border-border-default bg-bg-surface p-6">

                @csrf
                @method('PUT')

                <x-input class="w-3xs" label="Nama Akun" name="name" x-model="display_name" />

                <div class="flex flex-col rounded-lg border border-border-default bg-bg-raised p-3">
                    <div class="flex-1 flex items-center gap-3">
                        <x-default-avatar x-text="initials" />

                        <div class="flex-1 flex flex-col">
                            <span class="flex-1 truncate text-body font-medium text-text-primary" x-text="display_name"></span>
                            <span class="flex-1 mt-1 truncate text-caption text-text-muted">
                                {{ $session->connected_phone ? Str::before($session->connected_phone, '@') : 'Tidak terhubung' }}
                            </span>
                        </div>

                        @if($session->status == 'connected')
                        <x-badge tone="success">Terhubung</x-badge>
                        @else
                        <x-badge tone="danger">Terputus</x-badge>
                        @endif
                    </div>
                </div>

                <div class="flex w-fu gap-2 items-center">
                    <h4 class="w-full text-body font-medium">Kontak & grup dilacak</h4>
                    <x-button variant="secondary" size="small" icon="clock" x-on:click="$dispatch('synchronize-chats')">Sinkron</x-button>
                </div>

                <livewire:livewire.session-chats-select :max_page="5" :session="$session"/>
            </form>
            <div class="flex flex-col">
                <div class="grid grid-cols-4 gap-2 rounded-lg border border-border-default bg-bg-surface p-2">
                    <x-stat-card title="Dokumen" icon="file" variant="accent" />
                    <x-stat-card title="Gambar" icon="image" variant="danger" />
                    <x-stat-card title="Link" icon="link" variant="success" />
                    <x-stat-card title="Lainnya" icon="folder" variant="warning" />
                </div>
            </div>
        </div>
    </main>
</x-layout>
