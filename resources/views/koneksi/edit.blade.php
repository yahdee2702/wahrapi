<x-layout title="Edit Koneksi — WAhRapi">
    <main class="flex flex-col h-full">
        <div class="flex w-full flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
            <div>
                <h1 class="text-h1 text-text-primary">Edit koneksi akun</h1>
                <p class="text-body mt-1 text-text-muted">Ubah nama akun dan pilih kontak atau grup yang dilacak.</p>
            </div>

            <x-button form="save-form" type="submit" class="min-h-11 shrink-0 lg:min-h-10">Simpan Perubahan</x-button>
        </div>

        <div class="mt-6 flex w-full flex-1 flex-col gap-6 xl:flex-row">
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
                class="flex min-w-0 flex-col gap-4 rounded-lg border border-border-default bg-bg-surface p-4 sm:p-6 xl:h-full xl:flex-1">

                @csrf
                @method('PUT')

                <x-input class="w-full sm:w-3xs [&>input]:min-h-11 lg:[&>input]:min-h-10" label="Nama Akun" name="name" x-model="display_name" />

                <div class="flex flex-col rounded-lg border border-border-default bg-bg-raised p-3">
                    <div class="flex-1 flex items-center gap-3">
                        <x-default-avatar x-text="initials" />

                        <div class="flex min-w-0 flex-1 flex-col">
                            <span class="flex-1 truncate text-body font-medium text-text-primary" x-text="display_name"></span>
                            <span class="flex-1 mt-1 truncate text-caption text-text-muted">
                                {{ $session->connected_phone ? Str::before($session->connected_phone, '@') : 'Tidak terhubung' }}
                            </span>
                        </div>

                        @if($session->status == 'connected')
                        <x-badge tone="success" class="shrink-0">Terhubung</x-badge>
                        @else
                        <x-badge tone="danger" class="shrink-0">Terputus</x-badge>
                        @endif
                    </div>
                </div>

                <div class="flex items-center gap-2">
                    <h4 class="min-w-0 flex-1 text-body font-medium">Kontak & grup dilacak</h4>
                    <x-button variant="secondary" size="small" icon="clock" class="min-h-11 shrink-0 lg:min-h-8" x-on:click="$dispatch('synchronize-chats')">Sinkron</x-button>
                </div>

                <livewire:livewire.session-chats-select :max_page="5" :session="$session"/>
            </form>
            <div class="flex flex-col">
                <div class="grid grid-cols-1 gap-2 sm:grid-cols-4 rounded-lg border border-border-default bg-bg-surface p-2">
                    <x-stat-card title="Dokumen" icon="file" variant="accent" />
                    <x-stat-card title="Gambar" icon="image" variant="danger" />
                    <x-stat-card title="Link" icon="link" variant="success" />
                    <x-stat-card title="Lainnya" icon="folder" variant="warning" />
                </div>
            </div>
        </div>
    </main>
</x-layout>
