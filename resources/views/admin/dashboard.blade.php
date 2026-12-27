<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Dashboard Superadmin - {{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-[#F7F7F8] text-[#18181B] p-6">
    <h1 class="text-xl font-semibold">Dashboard Superadmin</h1>
    <p class="mt-1 text-sm text-[#52525B]">Halo, {{ auth()->user()->name }}.</p>
    <form method="POST" action="{{ route('logout') }}" class="mt-4">
        @csrf
        <button type="submit" class="h-9 rounded-md border border-[#D4D4D8] bg-white px-3.5 text-sm font-medium">Keluar</button>
    </form>
</body>
</html>
