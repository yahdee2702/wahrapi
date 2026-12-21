{{-- Panel kiri halaman login. Seluruh isi pratinjau adalah contoh statis. --}}
<aside {{ $attributes->merge(['class' => 'flex-col justify-center bg-bg-surface px-20 py-12']) }}>
    <div class="flex w-full max-w-140 flex-col gap-8">
        <x-logo />

        <h2 class="text-display font-bold text-text-primary">
            Semua file kuliah dari WhatsApp, rapi di satu tempat.
        </h2>

        <p class="text-body text-text-secondary">
            Cari materi, pantau deadline, dan temukan percakapan penting tanpa menggulir puluhan grup.
        </p>

        <div class="flex flex-col gap-8" aria-hidden="true">
            <div class="flex w-80 items-center gap-3 rounded-lg bg-bg-raised p-3">
                <x-default-avatar initials="BD" class="size-10" />
                <div class="min-w-0 flex-1">
                    <p class="truncate text-body font-medium text-text-primary">Basis Data A</p>
                    <p class="truncate text-caption text-text-secondary">Budi: Tugas dikumpul Jumat</p>
                </div>
                <div class="flex flex-col items-end gap-1">
                    <span class="text-caption text-text-link">09.12</span>
                    <span class="flex size-6 items-center justify-center rounded-full bg-accent-default text-caption text-text-on-accent">3</span>
                </div>
            </div>

            <div class="flex items-start gap-4">
                <x-file-card name="Materi_P5.pdf" class="w-50 shrink-0 [&>div:first-child]:aspect-auto [&>div:first-child]:h-24" />

                <div class="flex w-64 flex-col items-start gap-2 rounded-md border border-border-default bg-bg-raised p-3">
                    <span class="rounded-full bg-accent-default px-2 py-1 text-caption text-text-on-accent">Basis Data</span>
                    <p class="text-body font-medium text-text-primary">Kumpulkan laporan praktikum</p>
                    <p class="text-caption text-text-muted">Jumat, 23.59</p>
                    <p class="text-caption text-text-muted">Dari Budi · Basis Data A</p>
                </div>
            </div>
        </div>
    </div>
</aside>
