<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    @include('layout.pwa')
    <title>@yield('title') — {{ config('app.name') }}</title>
    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css'])
    @endif
</head>
<body class="flex min-h-screen items-center justify-center bg-gray-100 p-4 font-sans">
    <main class="w-full max-w-sm rounded-xl bg-white p-8 shadow-md">
        <h1 class="text-center text-2xl font-bold text-emerald-950">{{ config('app.name') }}</h1>
        <p class="mb-6 mt-1 text-center text-sm text-gray-600">@yield('title')</p>

        @if (session('status'))
            <div role="status" class="mb-4 rounded-lg border border-emerald-200 bg-emerald-50 px-3 py-2 text-sm text-emerald-800">{{ session('status') }}</div>
        @endif
        @if ($errors->any())
            <div role="alert" class="mb-4 rounded-lg border border-rose-200 bg-rose-50 px-3 py-2 text-sm text-rose-700">{{ $errors->first() }}</div>
        @endif

        @yield('form')
    </main>
</body>
</html>
