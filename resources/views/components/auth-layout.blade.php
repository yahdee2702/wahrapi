@props([
    'title' => 'Masuk',
])

<!DOCTYPE html>
<html lang="id" class="dark">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }} — WAhRapi</title>
    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>

<body class="bg-bg-canvas text-text-secondary">
    <div class="grid min-h-dvh lg:grid-cols-2">
        <x-auth-showcase class="hidden lg:flex" />

        <main class="flex flex-col items-center justify-center px-4 py-8 sm:px-6 sm:py-12">
            <div class="flex w-full max-w-90 flex-col gap-6">
                <x-logo class="mb-4 lg:hidden" />

                {{ $slot }}
            </div>
        </main>
    </div>

    @livewireScripts
</body>

</html>
