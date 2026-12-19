<x-layout>
    <div class="flex min-h-screen">
        <x-sidebar active="chat" />

        <main class="flex-1 overflow-y-auto p-8">
            <div class="mb-8">
                <h1 class="text-h1 font-bold text-text-primary">Komponen Dasar</h1>
                <p class="mt-1 text-body text-text-muted">Slice UI dari Figma — token warna, tipografi DM Sans, spacing,
                    dan radius sesuai docs/desain.md.</p>
            </div>

            <div class="grid grid-cols-1 gap-6 lg:grid-cols-2 xl:grid-cols-3">
                <x-demo-section title="Sidebar navigasi" description="Nav item default, hover, dan aktif.">
                    <div class="flex flex-col gap-4">
                        <x-sidebar active="chat" class="w-56" />
                        <x-sidebar active="connection" class="w-56" />
                    </div>
                </x-demo-section>

                <x-demo-section title="Tombol" description="Primary, Secondary, Ghost, Danger; Medium dan Small.">
                    <div class="flex flex-wrap items-center gap-3">
                        <x-button variant="primary">Primary</x-button>
                        <x-button variant="secondary">Secondary</x-button>
                        <x-button variant="ghost">Ghost</x-button>
                        <x-button variant="danger">Danger</x-button>
                    </div>
                    <div class="flex flex-wrap items-center gap-3">
                        <x-button size="small" variant="primary" icon="plus">Small</x-button>
                        <x-button disabled variant="primary">Disabled</x-button>
                    </div>
                </x-demo-section>

                <x-demo-section title="Tombol Ikon" description="Primary, Secondary, Ghost, Danger.">
                    <div class="flex flex-wrap items-center gap-3">
                        <x-icon-button variant="primary" icon="more" />
                        <x-icon-button variant="secondary" icon="more" />
                        <x-icon-button variant="ghost" icon="more" />
                        <x-icon-button variant="danger" icon="more" />
                    </div>
                </x-demo-section>

                <x-demo-section title="Input teks"
                    description="Default, Filled, Error, Disabled; label dan teks bantuan.">
                    <x-input label="Nama akun" value="Akun Pribadi" />
                    <x-input label="Nama kontak" placeholder="Ketik nama…" />
                    <x-input label="Nama grup" error="Nama wajib diisi" />
                    <x-input label="Nama ternonaktifkan" value="Tidak diedit" disabled />
                </x-demo-section>

                <x-demo-section title="Select" description="Default dan Disabled.">
                    <x-select label="Urutkan" default="terbaru" :options="['terbaru' => 'Terbaru', 'terlama' => 'Terlama', 'ukuran' => 'Ukuran']" />
                    <x-select label="Pilihan nonaktif" disabled :options="['a' => 'Opsi A', 'b' => 'Opsi B']" />
                </x-demo-section>

                <x-demo-section title="Textarea" description="Dengan label dan teks bantuan.">
                    <x-textarea label="Catatan" helper="Maksimal 500 karakter" placeholder="Tulis catatan…" />
                </x-demo-section>

                <x-demo-section title="Checkbox" description="Tidak dicentang, dicentang, dan disabled.">
                    <div class="flex flex-col gap-3">
                        <x-checkbox label="Belum dicentang" />
                        <x-checkbox label="Sudah dicentang" checked />
                        <x-checkbox label="Nonaktif" disabled />
                    </div>
                </x-demo-section>

                <x-demo-section title="Radio" description="Aktif dan nonaktif.">
                    <div class="flex flex-col gap-3">
                        <x-radio label="Rendah" name="prioritas" />
                        <x-radio label="Sedang" name="prioritas" checked />
                        <x-radio label="Nonaktif" name="prioritas-2" disabled />
                    </div>
                </x-demo-section>

                <x-demo-section title="Toggle" x-data description="Aktif dan nonaktif.">
                    <div class="flex flex-col gap-3">
                        <x-toggle label="Notifikasi aktif" checked />
                        <x-toggle label="Notifikasi nonaktif" />
                        <x-toggle label="Notifikasi aktif" checked disabled />
                        <x-toggle label="Notifikasi nonaktif" disabled />
                    </div>
                </x-demo-section>

                <x-demo-section title="Phone input" description="Prefiks +62, state default dan error.">
                    <x-phone-input label="Nomor WhatsApp" helper="Contoh: 8123456789" />
                    <x-phone-input label="Nomor salah" value="123" error="Format nomor tidak valid" />
                </x-demo-section>

                <x-demo-section title="OTP input" description="Enam digit.">
                    <x-otp-input label="Kode OTP" helper="Kode dikirim lewat WhatsApp" />
                </x-demo-section>

                <x-demo-section title="Search" description="Kolom pencarian dengan ikon.">
                    <x-search placeholder="Cari chat…" />
                    <x-search placeholder="Cari file…" />
                </x-demo-section>

                <x-demo-section title="Filter chip" description="Terpilih dan tidak.">
                    <div class="flex flex-wrap gap-2">
                        <x-filter-chip label="Semua" active />
                        <x-filter-chip label="Grup" />
                        <x-filter-chip label="Kontak" />
                    </div>
                </x-demo-section>

                <x-demo-section title="Badge" description="Neutral, Accent, Success, Warning, Danger.">
                    <div class="flex flex-wrap gap-2">
                        <x-badge tone="neutral">Neutral</x-badge>
                        <x-badge tone="accent">Accent</x-badge>
                        <x-badge tone="success">Success</x-badge>
                        <x-badge tone="warning">Warning</x-badge>
                        <x-badge tone="danger">Danger</x-badge>
                    </div>
                </x-demo-section>

                <x-demo-section title="Modal" x-data description="Konfirmasi dengan aksi Batal dan Hapus.">
                    <x-button @click="$dispatch('open-modal', 'hapus-akun-modal');">Buka modal</x-button>
                    <x-modal id="hapus-akun-modal" title="Hapus akun WhatsApp?">
                        Akun ini tidak akan dilacak lagi. Pesan dan file yang sudah tersimpan tetap ada.
                        <x-slot:actions>
                            <x-button variant="secondary"
                                @click="$dispatch('close-modal', 'hapus-akun-modal')">Batal</x-button>
                            <x-button variant="danger">Hapus</x-button>
                        </x-slot:actions>
                    </x-modal>
                </x-demo-section>

                <x-demo-section title="Toast" description="Success, Warning, Danger.">
                    <div class="flex flex-col gap-3">
                        <x-toast tone="success" message="Akun berhasil dihubungkan" />
                        <x-toast tone="warning" message="Session WhatsApp terputus" />
                        <x-toast tone="danger" message="Gagal menyimpan file" />
                    </div>
                </x-demo-section>

                <x-demo-section title="Stat Card"
                    description="Variant danger, warning, success, dan accent dengan progress bar.">
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                        <x-stat-card title="Gambar" count="24 file" used="1,2 GB" total="5 GB" :percent="24"
                            variant="danger" icon="image" />

                        <x-stat-card title="Dokumen" count="24 file" used="1,2 GB" total="5 GB" :percent="24"
                            variant="warning" icon="file"/>

                        <x-stat-card title="Link" count="24 file" used="1,2 GB" total="5 GB" :percent="24"
                            variant="success" icon="message"/>

                        <x-stat-card title="Lainnya" count="24 file" used="1,2 GB" total="5 GB" :percent="24"
                            variant="accent" icon="folder" />
                    </div>
                </x-demo-section>

                <x-demo-section title="File Card" description="Card preview untuk item file.">
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                        <x-file-card name="Materi_P5.pdf" />
                        <x-file-card name="Dokumentasi_Desain_Final.pdf" />
                    </div>
                </x-demo-section>
            </div>
        </main>
    </div>
    </x-layouts.components>
