<x-layout>
    <div class="flex min-h-screen">
        <x-sidebar active="koneksi" />

        <main class="flex-1 overflow-y-auto p-8">
            <div class="w-full flex justify-between">
                <div>
                    <h1 class="text-h1 text-text-primary">Edit koneksi akun</h1>
                    <p class="text-body mt-1 text-text-muted">Ubah nama akun dan pilih kontak atau grup yang dilacak.</p>
                </div>

                <x-button icon="plus">Tambahkan Akun</x-button>
            </div>

            <div class="flex flex-col gap-4 mt-6 rounded-lg border border-border-default bg-bg-surface p-6">
                <x-input class="w-3xs" label="Nama Akun" value="Test" />

                <x-connected-account-mini
                    class="flex-1"
                    name="Akun Pribadi"
                    phone="+6281234567890"
                    status="terhubung"
                    />

                <div class="flex-1 flex gap-2 items-center">
                    <h4 class="w-full text-body font-medium">Kontak & grup dilacak</h4>
                    <x-button variant="secondary" size="small" icon="clock">Sinkron</x-button>
                </div>

                <div class="flex flex-col gap-3">
                    <x-tracked-chat class="flex-1" name="Dosen Keren" type="contact" checked />
                    <x-tracked-chat class="flex-1" name="Kelas Pemrograman Web" type="group" />
                </div>
            </div>
        </main>
    </div>
</x-layout>
