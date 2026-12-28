@props([
    'title' => 'WAhRapi',
    'usePadding' => true,
])

<!DOCTYPE html>
<html lang="id" class="dark">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('scripts')

    @livewireStyles
</head>

<body class="min-h-dvh bg-bg-canvas text-text-secondary">
    <div id="realtime-notifications" data-connection-url="{{ route('koneksi.index') }}" class="fixed left-4 right-4 top-16 z-50 flex max-w-sm flex-col gap-2 sm:left-auto sm:top-4 sm:w-full" aria-live="polite"></div>

    <div x-data="{ mobileMenuOpen: false }" @keydown.escape.window="mobileMenuOpen = false" class="min-h-dvh">
        <x-sidebar class="fixed inset-y-0 left-0 z-40 hidden w-64 overflow-y-auto lg:flex" />

        <div class="sticky top-0 z-30 flex h-16 items-center justify-between border-b border-border-default bg-bg-surface px-4 lg:hidden">
            <a href="{{ route('dashboard.index') }}" class="flex min-h-11 items-center gap-3" aria-label="WAhRapi, beranda">
                <span class="flex size-9 items-center justify-center rounded-md bg-accent-default text-text-on-accent">
                    <x-icons.message class="size-5" />
                </span>
                <span class="text-h3 font-bold text-text-primary">WAhRapi</span>
            </a>
            <button type="button" @click="mobileMenuOpen = true" :aria-expanded="mobileMenuOpen.toString()" aria-controls="mobile-navigation" aria-label="Buka navigasi" class="flex size-11 items-center justify-center rounded-md text-text-primary hover:bg-bg-hover focus-visible:outline-2 focus-visible:outline-focus-ring">
                <x-icons.menu class="size-5" />
            </button>
        </div>

        <div x-cloak x-show="mobileMenuOpen" x-transition.opacity @click="mobileMenuOpen = false" class="fixed inset-0 z-40 bg-bg-canvas/70 lg:hidden" aria-hidden="true"></div>
        <div id="mobile-navigation" x-cloak x-show="mobileMenuOpen" x-transition:enter="transition ease-out duration-200" x-transition:enter-start="-translate-x-full" x-transition:enter-end="translate-x-0" x-transition:leave="transition ease-in duration-150" x-transition:leave-start="translate-x-0" x-transition:leave-end="-translate-x-full" class="fixed inset-y-0 left-0 z-50 w-72 max-w-[85vw] overflow-y-auto shadow-xl lg:hidden" role="dialog" aria-modal="true" aria-label="Navigasi">
            <x-sidebar class="h-full w-full" />
            <button type="button" @click="mobileMenuOpen = false" aria-label="Tutup navigasi" class="absolute right-3 top-4 flex size-11 items-center justify-center rounded-md bg-bg-surface text-text-primary hover:bg-bg-hover">
                <x-icons.close class="size-5" />
            </button>
        </div>

        <nav class="fixed inset-x-0 bottom-0 z-30 grid grid-cols-5 border-t border-border-default bg-bg-surface pb-[env(safe-area-inset-bottom)] lg:hidden" aria-label="Navigasi bawah">
            @foreach ([
                ['label' => 'Chat', 'icon' => 'message', 'url' => route('dashboard.index'), 'active' => request()->routeIs('dashboard.*')],
                ['label' => 'File', 'icon' => 'file', 'url' => route('file.index'), 'active' => request()->routeIs('file.*')],
                ['label' => 'Tugas', 'icon' => 'tasks', 'url' => route('tugas.index'), 'active' => request()->routeIs('tugas.*')],
                ['label' => 'Koneksi', 'icon' => 'smartphone', 'url' => route('koneksi.index'), 'active' => request()->routeIs('koneksi.*')],
                ['label' => 'Pengaturan', 'icon' => 'settings', 'url' => route('pengaturan.index'), 'active' => request()->routeIs('pengaturan.*')],
            ] as $item)
                <a href="{{ $item['url'] }}" @class([
                    'flex min-h-16 min-w-0 flex-col items-center justify-center gap-1 px-1 text-center text-caption focus-visible:outline-2 focus-visible:outline-focus-ring',
                    'text-text-link' => $item['active'],
                    'text-text-secondary' => ! $item['active'],
                ]) @if ($item['active']) aria-current="page" @endif>
                    <x-dynamic-component :component="'icons.'.$item['icon']" class="size-5 shrink-0" />
                    <span class="truncate text-[10px]">{{ $item['label'] }}</span>
                </a>
            @endforeach
        </nav>

        <div class="min-h-[calc(100dvh-4rem)] lg:min-h-dvh lg:pl-64">
            <div class="{{ $usePadding ? 'p-4 pb-24 sm:p-6 sm:pb-24 lg:p-8' : '' }} min-h-[calc(100dvh-8rem)] lg:min-h-dvh">
            @if ($errors->any())
                <div id="error-toast-container"
                    class="fixed top-4 left-1/2 z-50 flex w-full max-w-md -translate-x-1/2 flex-col gap-2 px-4"
                    role="alert">
                    @foreach ($errors->getMessages() as $key => $messages)
                        @php
                            $title = \Illuminate\Support\Str::headline($key);
                        @endphp
                        @foreach ($messages as $message)
                            <div
                                class="flex items-start justify-between gap-3 rounded-lg border border-status-danger/30 bg-bg-surface p-3.5 shadow-lg">
                                <div class="flex flex-col gap-0.5 min-w-0">
                                    <span class="text-label font-medium text-status-danger">{{ $title }}</span>
                                    <span class="text-body text-text-primary">{{ $message }}</span>
                                </div>
                                <button type="button" onclick="this.parentElement.remove()"
                                    class="shrink-0 rounded-sm p-1 text-text-muted transition-colors hover:bg-bg-hover hover:text-text-primary"
                                    aria-label="Tutup pesan error">
                                    <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                        stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M18 6 6 18" />
                                        <path d="m6 6 12 12" />
                                    </svg>
                                </button>
                            </div>
                        @endforeach
                    @endforeach
                </div>
            @endif

            {{ $slot }}
            </div>
        </div>
    </div>

    @livewireScripts
    @auth
        <script>window.wahrapiUserId = @js((string) auth()->id());</script>
    @endauth
</body>

</html>
