<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ config('app.name', 'Laravel') }}</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="font-sans antialiased" style="background:var(--bg-base);color:var(--text-1);min-height:100vh;display:flex;align-items:center;justify-content:center;">
    <div style="width:100%;max-width:420px;padding:2rem;">
        <div style="text-align:center;margin-bottom:2rem;">
            <a href="/">
                <x-application-logo style="width:3rem;height:3rem;fill:var(--accent)" />
            </a>
        </div>
        <div style="background:var(--bg-card);border:1px solid var(--border);border-radius:1rem;padding:2rem;">
            {{ $slot }}
        </div>
    </div>
</body>
</html>
