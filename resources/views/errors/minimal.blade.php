<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('code') · BASO STOCK</title>
    @vite(['resources/css/app.css'])
</head>
<body class="flex min-h-screen items-center justify-center px-4">
    <main class="max-w-md text-center">
        <p class="text-5xl font-bold text-red-700">@yield('code')</p>
        <h1 class="mt-3 text-xl font-semibold">@yield('title')</h1>
        <p class="mt-2 text-gray-700">@yield('message')</p>
        <a href="{{ url('/') }}" class="btn-primary mt-6">Kembali ke beranda</a>
    </main>
</body>
</html>
