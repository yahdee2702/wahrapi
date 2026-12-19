@props([
    'steps' => ['Pindai Kode QR', 'Pilih Kontak & Grup', 'Selesai'],
    'current' => 0,
])

<ol {{ $attributes->merge(['class' => 'flex items-center gap-3']) }} aria-label="Tahapan koneksi">
    @foreach ($steps as $index => $label)
        @php
            $isCurrent = $index === $current;
            $isDone = $index < $current;
        @endphp

        <li @class([
            'flex h-12 items-center gap-3 rounded-lg border px-4',
            'border-accent-default bg-accent-subtle' => $isCurrent || $isDone,
            'border-border-default bg-bg-surface' => ! $isCurrent && ! $isDone,
        ])>
            <span @class([
                'flex size-6 items-center justify-center rounded-full text-caption font-semibold',
                'bg-accent-default text-text-on-accent' => $isCurrent,
                'bg-bg-raised text-text-secondary' => ! $isCurrent,
            ])>
                {{ $index + 1 }}
            </span>

            <span @class([
                'text-body font-medium',
                'text-text-primary' => $isCurrent || $isDone,
                'text-text-secondary' => ! $isCurrent && ! $isDone,
            ])>
                {{ $label }}
            </span>
        </li>
    @endforeach
</ol>
