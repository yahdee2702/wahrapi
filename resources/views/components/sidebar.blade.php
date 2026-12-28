@props([
    'footer' => '',
])

@php
    $navItems =  [
        ['label' => 'Chat', 'icon' => 'message', 'route' => '/', 'active' => request()->routeIs("dashboard.*")],
        ['label' => 'File', 'icon' => 'file', 'route' => '/file', 'active' => request()->routeIs("file.*")],
        ['label' => 'Tugas', 'icon' => 'tasks', 'route' => route('tugas.index'), 'active' => request()->routeIs('tugas.*')],
        ['label' => 'Koneksi', 'icon' => 'smartphone', 'route' => route('koneksi.index'), 'active' => request()->routeIs('koneksi.*')],
        ['label' => 'Pengaturan', 'icon' => 'settings', 'route' => route('pengaturan.index'), 'active' => request()->routeIs('pengaturan.*')],
    ];
@endphp

<aside {{ $attributes->merge(['class' => 'flex w-64 shrink-0 flex-col gap-8 border-r border-border-default bg-bg-surface p-6']) }}>
    <a href="/" class="flex items-center gap-3">
        <span class="flex size-10 items-center justify-center rounded-md bg-accent-default text-text-on-accent">
            <x-icons.message class="size-5" />
        </span>
        <span class="text-h1 font-bold text-text-primary">WAhRapi</span>
    </a>
    <nav class="flex flex-col gap-1" aria-label="Navigasi utama">
        @foreach ($navItems as $item)
            <a href="{{ $item['route'] }}" @class([
                'flex min-h-11 items-center gap-3 rounded-md px-3 text-body font-medium transition-colors lg:min-h-9',
                'bg-bg-hover text-text-primary' => $item['active'],
                'text-text-secondary hover:bg-bg-hover hover:text-text-primary' => !$item['active'],
            ])>
                <x-dynamic-component :component="'icons.'.$item['icon']" class="size-4" />
                {{ $item['label'] }}
            </a>
        @endforeach
    </nav>
    @if (isset($footer) || Auth::check())
        <div class="mt-auto flex flex-col gap-2">
            {{ $footer }}

            @auth
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <x-button type="submit" variant="ghost" icon="logout" class="w-full">Keluar</x-button>
                </form>
            @endauth
        </div>
    @endif
</aside>
