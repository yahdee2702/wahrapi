<x-layout>
    <div class="flex min-h-screen">
        <x-sidebar active="connection" />

        <main class="flex-1 overflow-y-auto p-8">
            <div class="mb-6">
                <h1 class="text-h1 text-text-primary">Hubungkan WhatsApp</h1>
                <p class="mt-1 text-body text-text-muted">
                    Beri nama akun dan konfirmasi kontak serta grup yang dilacak.
                </p>
            </div>

            <x-steps current="2" class="mb-6" />

            <div class="grid gap-6 lg:grid-cols-2">
                {{-- Nama akun --}}
                <section class="flex flex-col gap-4 rounded-lg border border-border-default bg-bg-surface p-6">
                    <x-input
                        label="Nama akun"
                        value="Akun Pribadi"
                        helper="Nama ini ditampilkan di daftar akun dan menu pilih akun."
                    />

                    <div class="flex h-16 items-center gap-3 rounded-lg border border-border-default bg-bg-raised px-4">
                        <span class="flex size-10 shrink-0 items-center justify-center rounded-full bg-accent-subtle text-body font-semibold text-text-link">
                            AP
                        </span>

                        <div class="flex-1">
                            <p class="text-body font-medium text-text-primary">Akun Pribadi</p>
                            <p class="text-caption text-text-muted">+62 812 •••• 7890</p>
                        </div>

                        <x-badge tone="success">Terhubung</x-badge>
                    </div>
                </section>

                {{-- Rangkuman pilihan --}}
                <section class="flex flex-col gap-4 rounded-lg border border-border-default bg-bg-surface p-6">
                    <div>
                        <h2 class="text-h3 font-semibold text-text-primary">Rangkuman pilihan</h2>
                        <p class="mt-1 text-body text-text-muted">
                            5 chat akan dilacak dengan prioritas berikut.
                        </p>
                    </div>

                    <div class="flex flex-col gap-2">
                        @foreach ([
                            ['nama' => 'Kelas Pemrograman Web', 'tipe' => 'Grup', 'prioritas' => 'Tinggi'],
                            ['nama' => 'Tugas Basis Data', 'tipe' => 'Grup', 'prioritas' => 'Sedang'],
                            ['nama' => 'Ruang Dosen', 'tipe' => 'Kontak', 'prioritas' => 'Rendah'],
                            ['nama' => 'Kelompok Belajar PWeb', 'tipe' => 'Grup', 'prioritas' => 'Tinggi'],
                            ['nama' => 'Ibu Kos', 'tipe' => 'Kontak', 'prioritas' => 'Rendah'],
                        ] as $chat)
                            <x-summary-item
                                :name="$chat['nama']"
                                :type="$chat['tipe']"
                                :priority="$chat['prioritas']"
                            />
                        @endforeach
                    </div>
                </section>
            </div>

            {{-- Aksi --}}
            <div class="mt-6 flex justify-end gap-3">
                <x-button variant="secondary">Kembali</x-button>
                <x-button>Selesaikan</x-button>
            </div>
        </main>
    </div>

    @push('scripts')
        @vite('resources/js/helper.js')
    @endpush
</x-layout>
