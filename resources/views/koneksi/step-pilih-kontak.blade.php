<x-layout>
    <div class="flex min-h-screen">
        <x-sidebar active="connection" />

        <main class="flex-1 overflow-y-auto p-8">
            <div class="mb-6">
                <h1 class="text-h1 text-text-primary">Hubungkan WhatsApp</h1>
                <p class="mt-1 text-body text-text-muted">
                    Pilih kontak dan grup yang ingin Anda lacak.
                </p>
            </div>

            <x-steps current="1" class="mb-6" />

            <div class="flex flex-col gap-6">
                {{-- Filter --}}
                <div class="flex flex-wrap items-center gap-3">
                    <x-search placeholder="Cari kontak atau grup…" class="w-80" />

                    <div class="flex flex-wrap gap-2">
                        <x-filter-chip label="Semua" active />
                        <x-filter-chip label="Grup" />
                        <x-filter-chip label="Kontak" />
                    </div>
                </div>

                {{-- Daftar kontak & grup --}}
                <div class="flex flex-col gap-2">
                    @foreach ([
                        ['nama' => 'Kelas Pemrograman Web', 'tipe' => 'Grup', 'prioritas' => 'Tinggi'],
                        ['nama' => 'Tugas Basis Data', 'tipe' => 'Grup', 'prioritas' => 'Sedang'],
                        ['nama' => 'Ruang Dosen', 'tipe' => 'Kontak', 'prioritas' => 'Rendah'],
                        ['nama' => 'Kelompok Belajar PWeb', 'tipe' => 'Grup', 'prioritas' => 'Tinggi'],
                        ['nama' => 'Ibu Kos', 'tipe' => 'Kontak', 'prioritas' => 'Rendah'],
                    ] as $chat)
                        <x-chat-list-item
                            :name="$chat['nama']"
                            :type="$chat['tipe']"
                            :priority="$chat['prioritas']"
                            :checked="true"
                        />
                    @endforeach
                </div>

                {{-- Aksi --}}
                <div class="flex justify-end gap-3">
                    <x-button variant="secondary">Kembali</x-button>
                    <x-button>Lanjut</x-button>
                </div>
            </div>
        </main>
    </div>
</x-layout>
