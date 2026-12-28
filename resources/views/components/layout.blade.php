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

<body class="bg-bg-canvas text-text-secondary h-screen">
    <div id="realtime-notifications" data-connection-url="{{ route('koneksi.index') }}" class="fixed right-4 top-4 z-50 flex w-full max-w-sm flex-col gap-2" aria-live="polite"></div>

    <x-sidebar class="fixed inset-y-0 left-0 z-40 w-64 overflow-y-auto" />

    <div class="pl-64 h-full">
        <div class="{{ $usePadding ? 'p-8' : '' }} h-full">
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

    @livewireScripts
    @auth
        <script>window.wahrapiUserId = @js((string) auth()->id());</script>
    @endauth
</body>

</html>
