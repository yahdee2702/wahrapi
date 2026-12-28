@props([
    'steps' => ['Pindai Kode QR', 'Pilih Kontak & Grup', 'Selesai'],
    'current' => 0,
])

<ol {{ $attributes->merge(['class' => 'grid grid-cols-3 gap-2 sm:flex sm:items-center sm:gap-3']) }} aria-label="Tahapan koneksi">
    @foreach ($steps as $index => $label)
        @php
            $current = intval($current);
            $isCurrent = $index === $current;
            $isDone = $index < $current;
        @endphp

        <li @class([
            'flex min-w-0 flex-col items-center gap-1 rounded-lg border p-2 text-center sm:h-12 sm:flex-row sm:gap-3 sm:px-4 sm:py-0 sm:text-left',
            'border-accent-default bg-accent-subtle' => $isCurrent && !$isDone,
            'border-status-success/30 bg-status-success/15' => !$isCurrent && $isDone,
            'border-border-default bg-bg-surface' => !$isCurrent && !$isDone,
        ])>
            <span @class([
                'flex size-6 shrink-0 items-center justify-center rounded-full text-caption font-semibold',
                'bg-accent-default text-text-on-accent' => $isCurrent,
                'bg-status-success text-text-on-accent' => !$isCurrent && $isDone,
                'bg-bg-raised text-text-secondary' => ! $isCurrent && !$isDone,
            ])>
                {{ $index + 1 }}
            </span>

            <span @class([
                'text-caption font-medium sm:text-body',
                'text-text-primary' => $isCurrent || $isDone,
                'text-text-secondary' => ! $isCurrent && ! $isDone,
            ])>
                {{ $label }}
            </span>
        </li>
    @endforeach
</ol>
