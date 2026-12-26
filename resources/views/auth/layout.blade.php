{{-- Two doors. Customers get the form beside a page of a khata; the people who
     run the site get a plain card on ink, so nobody mistakes one for the other. --}}
@php $admin ??= false; @endphp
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
<body class="min-h-dvh font-sans {{ $admin ? 'flex items-center justify-center bg-brand-900 p-4' : 'bg-paper lg:grid lg:grid-cols-2' }}">
    <main class="{{ $admin ? 'surface w-full max-w-sm p-6 sm:p-8' : 'flex min-h-dvh flex-col px-5 py-8 sm:justify-center sm:px-8' }}">
        <div class="{{ $admin ? '' : 'mx-auto w-full max-w-sm' }}">
            <a href="{{ route('home') }}" class="inline-flex rounded-xl focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-brand-700"><x-logo /></a>
            <h1 class="mt-8 text-2xl font-bold leading-tight text-slate-900">@yield('title')</h1>
            @hasSection('lead')
                <p class="mt-1 text-slate-600">@yield('lead')</p>
            @endif

            <div class="mt-6">
                @if (session('status'))
                    <div role="status" class="mb-5 rounded-xl border border-brand-200 bg-brand-50 px-4 py-3 text-sm text-brand-900">{{ session('status') }}</div>
                @endif
                @if ($errors->any())
                    <div role="alert" class="mb-5 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">{{ $errors->first() }}</div>
                @endif

                @yield('form')
            </div>
        </div>
    </main>

    @unless ($admin)
        @include('auth._khata')
    @endunless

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
