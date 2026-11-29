<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    @include('layout.pwa')
    <title>@yield('title') — {{ config('app.name') }}</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css'])
    @endif
</head>
<body class="flex min-h-screen items-center justify-center bg-paper p-4 font-sans">
    <main class="w-full max-w-sm surface p-6 sm:p-8">
        <h1 class="flex justify-center"><x-logo size="h-14 w-14" /></h1>
        <p class="mb-6 mt-1 text-center text-sm text-gray-600">@yield('title')</p>

        @if (session('status'))
            <div role="status" class="mb-4 rounded-lg border border-brand-200 bg-brand-50 px-3 py-2 text-sm text-brand-900">{{ session('status') }}</div>
        @endif
        @if ($errors->any())
            <div role="alert" class="mb-4 rounded-lg border border-rose-200 bg-rose-50 px-3 py-2 text-sm text-rose-700">{{ $errors->first() }}</div>
        @endif

        @yield('form')
    </main>
    <script>
        // Shows or hides one password field.
        document.addEventListener('click', function (event) {
            const button = event.target.closest('[data-reveal]');
            if (!button) return;
            const field = document.getElementById(button.dataset.reveal);
            const show = field.type === 'password';
            field.type = show ? 'text' : 'password';
            button.setAttribute('aria-pressed', show);
            button.setAttribute('aria-label', show ? 'Password লুকান' : 'Password দেখান');
            button.firstElementChild.classList.toggle('fa-eye-slash', show);
            button.firstElementChild.classList.toggle('fa-eye', !show);
        });
    </script>
</body>
</html>
