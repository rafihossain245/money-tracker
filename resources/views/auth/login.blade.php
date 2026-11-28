<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    @include('layout.pwa')
    <title>Sign in — {{ config('app.name') }}</title>
    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css'])
    @endif
</head>
<body class="flex min-h-screen items-center justify-center bg-gray-100 p-4 font-sans">
    <main class="w-full max-w-sm rounded-xl bg-white p-8 shadow-md">
        <h1 class="mb-6 text-center text-2xl font-bold text-emerald-950">{{ config('app.name') }}</h1>

        @if ($errors->any())
            <div role="alert" class="mb-4 rounded-lg border border-rose-200 bg-rose-50 px-3 py-2 text-sm text-rose-700">
                {{ $errors->first() }}
            </div>
        @endif

        <form action="{{ route('admin.login') }}" method="post" class="space-y-4">
            @csrf
            <div>
                <label for="email" class="mb-1 block text-sm text-gray-700">Email</label>
                <input type="email" name="email" id="email" value="{{ old('email') }}" required autofocus autocomplete="username"
                    class="w-full rounded-lg border border-gray-300 px-3 py-2.5 text-sm focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-200">
            </div>
            <div>
                <label for="password" class="mb-1 block text-sm text-gray-700">Password</label>
                <input type="password" name="password" id="password" required autocomplete="current-password"
                    class="w-full rounded-lg border border-gray-300 px-3 py-2.5 text-sm focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-200">
            </div>
            <label class="flex items-center gap-2 text-sm text-gray-700">
                <input type="checkbox" name="remember" value="1" class="h-4 w-4 accent-emerald-800">
                Keep me signed in
            </label>
            <button type="submit" class="w-full rounded-lg bg-emerald-900 py-2.5 text-sm font-semibold text-white hover:bg-emerald-800">Sign in</button>
        </form>
    </main>
</body>
</html>
