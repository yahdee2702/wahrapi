<x-layout>
    <main class="flex-1 overflow-y-auto p-8">
        <div class="mb-6">
            <h1 class="text-h1 text-text-primary">Hubungkan WhatsApp</h1>
            <p class="mt-1 text-body text-text-muted">
                Beri nama akun dan konfirmasi kontak serta grup yang dilacak.
            </p>
        </div>

        <x-steps current="2" class="mb-6" />

        <form id="form-step-selesai" action="{{ route('koneksi.finishStep', ['session' => $session->session_name]) }}" method="POST" class="grid gap-6 lg:grid-cols-2">
            {{-- Nama akun --}}
            @csrf
            <section x-data="{
                name: '{{ $session->display_name }}',
                get initials() {
                    if (!this.name.trim()) return '?';
                    return this.name
                        .trim()
                        .split(/\s+/)
                        .slice(0, 2)
                        .map(word => word[0].toUpperCase())
                        .join('');
                }
            }" class="flex flex-col gap-4 rounded-lg border border-border-default bg-bg-surface p-6">
                <x-input
                    label="Nama akun"
                    x-model="name"
                    name="name"
                    helper="Nama ini ditampilkan di daftar akun dan menu pilih akun."
                />

                <div class="flex h-16 items-center gap-3 rounded-lg border border-border-default bg-bg-raised px-4">
                    <x-default-avatar x-text="initials"/>

                    <div class="flex-1">
                        <p class="text-body font-medium text-text-primary" x-text="name"></p>
                        <p class="text-caption text-text-muted">{{ Str::before($session->connected_phone, '@') }}</p>
                    </div>

                    @if($session->status == 'connected')
                    <x-badge tone="success">Terhubung</x-badge>
                    @else
                    <x-badge tone="danger">Terputus</x-badge>
                    @endif
                </div>
            </section>

            {{-- Rangkuman pilihan --}}
            <section class="flex flex-col gap-4 rounded-lg border border-border-default bg-bg-surface p-6">
                <div>
                    <h2 class="text-h3 font-semibold text-text-primary">Rangkuman pilihan</h2>
                    <p class="mt-1 text-body text-text-muted">
                        {{ $session->chats()->where('is_tracked', true)->where('priority', '>', 0)->count() }}
                        chat akan dilacak dengan prioritas berikut.
                    </p>
                </div>

                <livewire:livewire.session-chats-summary :session="$session" />
            </section>
        </form>

        {{-- Aksi --}}
        <div class="flex mt-6  justify-end gap-3" x-data>
            <x-button
                type="button"
                variant="secondary"
                x-on:click="postForRedirect('{{ route('koneksi.retreatStep', ['session' => $session->session_name ?: '', 'previous_step' => 2]) }}')">
                Kembali
            </x-button>

            <x-button
                type="submit"
                form="form-step-selesai">
                Selesaikan
            </x-button>
        </div>
    </main>

    @push('scripts')
        @vite('resources/js/helper.js')
    @endpush
</x-layout>
