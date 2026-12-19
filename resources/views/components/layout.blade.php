<!DOCTYPE html>
<html lang="id" class="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Komponen Dasar — WAhRapi</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    @livewireStyles
</head>
<body class="bg-bg-canvas text-text-secondary">
    {{ $slot }}

    @livewireScripts
</body>
</html>
