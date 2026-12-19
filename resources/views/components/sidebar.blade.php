@props([
    'active' => 'chat',
    'navItems' => [
        'chat' => ['label' => 'Chat', 'icon' => 'message'],
        'file' => ['label' => 'File', 'icon' => 'file'],
        'task' => ['label' => 'Tugas', 'icon' => 'tasks'],
        'connection' => ['label' => 'Koneksi', 'icon' => 'bell'],
    ],
])

<aside {{ $attributes->merge(['class' => 'flex w-64 shrink-0 flex-col gap-8 border-r border-border-default bg-bg-surface p-6']) }}>
    <a href="/" class="flex items-center gap-3">
        <span class="flex size-10 items-center justify-center rounded-md bg-accent-default text-text-on-accent">
            <x-icons.message class="size-5" />
        </span>
        <span class="text-h1 font-bold text-text-primary">WAhRapi</span>
    </a>
    <nav class="flex flex-col gap-1" aria-label="Navigasi utama">
        @foreach ($navItems as $key => $item)
            <a href="#" @class([
                'flex h-9 items-center gap-3 rounded-md px-3 text-body font-medium transition-colors',
                'bg-bg-hover text-text-primary' => $active === $key,
                'text-text-secondary hover:bg-bg-hover hover:text-text-primary' => $active !== $key,
            ])>
                <x-dynamic-component :component="'icons.'.$item['icon']" class="size-4" />
                {{ $item['label'] }}
            </a>
        @endforeach
    </nav>
    @if (isset($footer))
        <div class="mt-auto">
            {{ $footer }}
        </div>
    @endif
</aside>
