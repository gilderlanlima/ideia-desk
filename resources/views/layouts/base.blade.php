<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#0f2f1d">
    <title>@yield('title', 'Ideia Desk') · Ideia Desk</title>
    <link rel="icon" href="/favicon.svg" type="image/svg+xml">
    <script src="/theme.js?v={{ filemtime(public_path('theme.js')) }}"></script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link rel="manifest" href="/manifest.webmanifest">
    <link rel="apple-touch-icon" href="/icons/192.png">
    <meta name="apple-mobile-web-app-capable" content="yes">
</head>
<body>
    @yield('body')
</body>
</html>
