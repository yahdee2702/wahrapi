<x-layout>
    <div class="flex min-h-screen">
        <x-sidebar active="connection" />

        <main class="flex-1 overflow-y-auto p-8">
            <div class="mb-6">
                <h1 class="text-h1 text-text-primary">Hubungkan WhatsApp</h1>
                <p class="mt-1 text-body text-text-muted">
                    Simpan hanya percakapan yang Anda pilih, tanpa mengirim pesan dari dashboard.
                </p>
            </div>

            <x-steps current="0" class="mb-6" />

            <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_minmax(0,1fr)_minmax(0,0.9fr)]">
                {{-- Panel kode QR --}}
                <section class="flex flex-col gap-4 rounded-lg border border-border-default bg-bg-surface p-6">
                    <div>
                        <h2 class="text-h3 font-semibold text-text-primary">Pindai untuk menghubungkan</h2>
                        <p class="mt-1 text-body text-text-muted">
                            Buka WhatsApp di ponsel, lalu pindai kode saat tersedia.
                        </p>
                    </div>

                    <div class="flex aspect-square items-center justify-center rounded-lg border border-border-default bg-bg-raised" aria-label="Kode QR WhatsApp">
                        <div class="flex flex-col items-center gap-2 text-center">
                            <span class="text-h1 font-bold text-text-muted">QR</span>
                            <span class="text-body text-text-secondary">Kode QR akan muncul di sini</span>
                        </div>
                    </div>

                    <p class="text-body font-medium text-text-secondary">Status: menunggu kode QR</p>

                    <div>
                        <x-button variant="secondary" icon="clock">Muat ulang QR</x-button>
                    </div>
                </section>

                {{-- Panduan --}}
                <section class="flex flex-col gap-4 rounded-lg border border-border-default bg-bg-surface p-6">
                    <div>
                        <h2 class="text-h3 font-semibold text-text-primary">Cara menghubungkan</h2>
                        <p class="mt-1 text-body text-text-muted">Ikuti langkah berikut di ponsel Anda.</p>
                    </div>

                    <ol class="flex flex-col gap-4">
                        @foreach ([
                            'Buka WhatsApp di ponsel',
                            'Masuk ke menu Perangkat Tertaut',
                            'Ketuk Tautkan Perangkat',
                            'Arahkan kamera ke kode QR di layar',
                        ] as $index => $instruction)
                            <li class="flex items-center gap-3">
                                <span class="flex size-8 shrink-0 items-center justify-center rounded-full bg-accent-subtle text-caption font-semibold text-text-link">
                                    {{ $index + 1 }}
                                </span>
                                <span class="text-body text-text-primary">{{ $instruction }}</span>
                            </li>
                        @endforeach
                    </ol>
                </section>

                {{-- Peringatan --}}
                <section class="flex flex-col gap-4 rounded-lg border border-border-default bg-bg-surface p-6">
                    <div>
                        <h2 class="text-h3 font-semibold text-text-primary">Sebelum menghubungkan</h2>
                        <p class="mt-2 text-body text-text-secondary">
                            Aplikasi ini memakai API tidak resmi, sehingga nomor bisa diblokir WhatsApp.
                            Hanya grup yang Anda pilih yang disimpan.
                        </p>
                    </div>

                    <x-checkbox label="Saya mengerti" checked />
                </section>
            </div>
        </main>
    </div>
</x-layout>
