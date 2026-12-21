{{-- Tabel dengan sudut lg. Isi slot "head" dengan <th>, slot utama dengan <tr> memakai x-table-row. --}}
<div {{ $attributes->merge(['class' => 'overflow-x-auto rounded-lg border border-border-default bg-bg-surface']) }}>
    <table class="w-full text-left">
        <thead class="border-b border-border-default">
            <tr class="text-caption text-text-muted [&>th]:h-10 [&>th]:px-4 [&>th]:font-normal">
                {{ $head }}
            </tr>
        </thead>
        <tbody class="divide-y divide-border-default">
            {{ $slot }}
        </tbody>
    </table>
</div>
