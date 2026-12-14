<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ isset($title) ? $title.' · ' : '' }}BASO STOCK</title>
    <link rel="icon" type="image/jpeg" href="{{ asset('images/logo.jpg') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex min-h-screen items-center justify-center px-4 py-8">
    <main class="w-full max-w-sm">
        <div class="mb-1 flex items-center justify-center gap-2.5">
            <img src="{{ asset('images/logo.jpg') }}" alt="Logo Baso Solo Swalayan" class="size-10 shrink-0 rounded-full object-contain">
            <p class="text-2xl font-bold text-red-700">BASO STOCK</p>
        </div>
        <p class="mb-6 text-center text-sm text-gray-600">Baso Solo Swalayan</p>
        <div class="card card-body">{{ $slot }}</div>
    </main>
</body>
</html>
