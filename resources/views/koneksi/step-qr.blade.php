<x-layout title="Scan QR — WAhRapi">
    <div class="mb-6">
        <h1 class="text-h1 text-text-primary">Hubungkan WhatsApp</h1>
        <p class="mt-1 text-body text-text-muted">
            Simpan hanya percakapan yang Anda pilih, tanpa mengirim pesan dari dashboard.
        </p>
    </div>

    <x-steps current="0" class="mb-6" />

    <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_minmax(0,1fr)_minmax(0,0.9fr)]">
        <section x-data="{
            qr: null,
            status: 'menunggu kode QR',
            loading: false,
            error: null,
            sessionName: @js($session->session_name ?: ''),
            qrUrl: @js(route('koneksi.qrcode', ['session' => $session->session_name ?: ''])),

            @if(isset($session))
                init() {
                    this.loadQr();
                    this.listenReverb();
                },
            @endif

            async loadQr() {
                if (this.loading) return;

                this.loading = true;
                this.error = null;
                this.status = 'memuat kode QR...';

                try {
                    const res = await fetch(this.qrUrl, {
                        headers: { 'Accept': 'application/json' },
                    });

                    if (!res.ok) {
                        const errData = await res.json().catch(() => ({}));
                        throw new Error(errData.message || 'Gagal mengambil kode QR');
                    }

                    const data = await res.json();
                    this.qr = data.data.qr;
                    this.status = 'silakan pindai kode QR';
                } catch (err) {
                    this.error = err.message;
                    this.status = 'gagal memuat kode QR';
                } finally {
                    this.loading = false;
                }
            },

            listenReverb() {
                if (!window.Echo || !this.sessionName) return;

                window.Echo.private(`whatsapp.${this.sessionName}`)
                    .listen('.session.status', (e) => {
                        if (e.status === 'SCAN_QR_CODE' || this.qr) {
                            this.status = 'silakan pindai kode QR';
                            if (!this.qr) {
                                this.loadQr(true);
                            }
                        } else if (e.status === 'WORKING') {
                            this.status = 'terhubung!';

                            postForRedirect(@js(route('koneksi.proceedStep', ['session' => $session->session_name ?: '', 'next_step' => 2])))
                        } else if (e.status === 'FAILED' || e.status === 'STOPPED') {
                            this.status = 'koneksi terputus';
                            this.error = 'Session berhenti. Silakan muat ulang QR.';
                        } else if (e.status === 'STARTING') {
                            this.status = 'starting';
                            this.error = 'Session sedang dijalankan. Mohon ditunggu.';
                        }
                    });
            },
        }" class="flex flex-col gap-4 rounded-lg border border-border-default bg-bg-surface p-4 sm:p-6">
            <div>
                <h2 class="text-h3 font-semibold text-text-primary">Pindai untuk menghubungkan</h2>
                <p class="mt-1 text-body text-text-muted">
                    Buka WhatsApp di ponsel, lalu pindai kode saat tersedia.
                </p>
            </div>

            <div class="flex aspect-square items-center justify-center overflow-hidden rounded-lg border border-border-default bg-bg-raised"
                aria-label="Kode QR WhatsApp">
                {{-- Loading --}}
                <template x-if="loading">
                    <div class="flex flex-col items-center gap-2 text-center">
                        <span class="text-body text-text-secondary">Memuat kode QR...</span>
                    </div>
                </template>

                {{-- Gambar QR --}}
                <template x-if="!loading && qr">
                    <img :src="qr" alt="Kode QR WhatsApp" class="size-full bg-white object-contain p-4">
                </template>

                {{-- Placeholder / Error --}}
                <template x-if="!loading && !qr">
                    <div class="flex flex-col items-center gap-2 px-4 text-center">
                        <span class="text-h1 font-bold text-text-muted">QR</span>
                        <span class="text-body text-text-secondary"
                            x-text="error || 'Kode QR akan muncul di sini'"></span>
                    </div>
                </template>
            </div>

            <p class="text-body font-medium text-text-secondary">
                Status: <span x-text="status" :class="error ? 'text-status-danger' : ''"></span>
            </p>

            <div>
                <x-button type="button" variant="secondary" icon="clock" class="min-h-11 w-full sm:w-auto lg:min-h-10" x-on:click="loadQr()"
                    x-bind:disabled="loading">
                    <span x-text="loading ? 'Memuat...' : 'Muat ulang QR'"></span>
                </x-button>
            </div>
        </section>

        {{-- Panduan --}}
        <section class="flex flex-col gap-4 rounded-lg">
            <div>
                <h2 class="text-h3 font-semibold text-text-primary">Cara menghubungkan</h2>
                <p class="mt-1 text-body text-text-muted">Ikuti langkah berikut di ponsel Anda.</p>
            </div>

            <ol class="flex flex-col gap-4">
                @foreach (['Buka WhatsApp di ponsel', 'Masuk ke menu Perangkat Tertaut', 'Ketuk Tautkan Perangkat', 'Arahkan kamera ke kode QR di layar'] as $index => $instruction)
                    <li class="flex items-center gap-3">
                        <span
                            class="flex size-8 shrink-0 items-center justify-center rounded-full bg-accent-subtle text-caption font-semibold text-text-link">
                            {{ $index + 1 }}
                        </span>
                        <span class="text-body text-text-primary">{{ $instruction }}</span>
                    </li>
                @endforeach
            </ol>
        </section>

        {{-- Peringatan --}}
        <div class="flex flex-col justify-between gap-6">
            <section class="flex flex-col h-fit gap-4 rounded-lg border border-border-default bg-bg-surface p-4 sm:p-6">
                <div>
                    <h2 class="text-h3 font-semibold text-text-primary">Sebelum menghubungkan</h2>
                    <p class="mt-2 text-body text-text-secondary">
                        Aplikasi ini memakai API tidak resmi, sehingga nomor bisa diblokir WhatsApp.
                        Hanya grup yang Anda pilih yang disimpan.
                    </p>
                </div>

                <div class="[&>label]:min-h-11 lg:[&>label]:min-h-0">
                    <x-checkbox label="Saya mengerti" checked />
                </div>
            </section>
            <div class="flex justify-end gap-3" x-data>
                <x-button
                    type="button"
                    class="min-h-11 flex-1 sm:flex-none lg:min-h-10"
                    variant="secondary"
                    x-on:click="window.location.href = '{{ route('koneksi.index') }}'">
                    Kembali
                </x-button>

                <x-button
                    type="button"
                    class="min-h-11 flex-1 sm:flex-none lg:min-h-10"
                    x-on:click="postForRedirect('{{ route('koneksi.proceedStep', ['session' => $session->session_name ?: '', 'next_step' => 2]) }}')">
                    Lanjut
                </x-button>
            </div>
        </div>
    </div>
</x-layout>
