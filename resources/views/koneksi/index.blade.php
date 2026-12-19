<x-layout>
    <div class="flex min-h-screen">
        <x-sidebar active="koneksi" />

        <main class="flex-1 overflow-y-auto p-8">
            <div class="w-full flex justify-between">
                <div>
                    <h1 class="text-h1 text-text-primary">Koneksi WhatsApp</h1>
                    <p class="text-body mt-1 text-text-muted">Kelola akun WhatsApp yang terhubung dengan WAhRapi.</p>
                </div>

                <x-button icon="plus">Tambahkan Akun</x-button>
            </div>

            <div class="flex gap-4 mt-6">
                <x-connected-account
                    class="flex-1"
                    name="Akun Pribadi"
                    phone="+6281234567890"
                    status="terhubung"
                    group="12"
                    contact="34"
                    time="5 menit lalu"
                    />
            </div>

            <div class="flex flex-col items-center gap-3 mt-6 rounded-lg border border-border-default bg-bg-surface p-6">
                <h4 class="flex-1 text-body font-medium">Belum ada akun terhubung</h4>
                <p class="flex-1 text-body text-text-muted">Tambahkan akun pertama untuk mulai melacak chat WhatsApp.</p>
                <x-button icon="plus">Tambahkan Akun</x-button>
            </div>
        </main>
    </div>
</x-layout>
