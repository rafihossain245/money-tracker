<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @yield('meta-information')
    @include('layout.pwa')
    <!-- Tailwind CSS CDN -->
    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @else
        {{-- <script src="https://cdn.tailwindcss.com"></script> --}}
    @endif
    <!-- Write CSS -->
    @yield('css')
    <!-- Chart.js CDN -->
    @yield('import-script')
    <!-- Font Awesome for Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" />
    <script src="https://unpkg.com/alpinejs@3.17.5/dist/cdn.min.js" defer></script>    
    <!-- Custom Style -->
    <style>
        /* Alpine hides these until it boots, so type-dependent form fields do
           not flash on first paint. */
        [x-cloak] { display: none !important; }

    </style>
</head>
<body class="bg-paper text-slate-800 {{ auth()->user()->canWrite() ? '' : 'read-only' }}">

    @php
        // The admin pages wear a dark sidebar and a menu of their own.
        $inAdmin = request()->routeIs('admin.*');
        $pending = auth()->user()->is_super_admin ? \App\Models\SubscriptionPayment::where('status', 'pending')->count() : 0;
    @endphp

    <!-- Sidebar -->
    @include('layout.sidebar')

    <!-- Main Content Area -->
    <div class="flex min-h-screen flex-col md:ml-60">
        
        <!-- Header -->        
        @include('layout.header', ['title' => $title ?? 'Dashboard'])

        <!-- Main Content -->
        <main class="mx-auto w-full max-w-7xl flex-1 p-4 pb-8 sm:p-6">

            @include('layout.access-banner')
            @yield('main-content')
            
        </main>

        <footer class="mb-28 md:mb-6"></footer>
        
    </div>
    @include('layout.bottom-nav')
    @include('change-password')

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        
        const dialog = Swal.mixin({
            buttonsStyling: false,
            customClass: { popup: 'mt-dialog', confirmButton: 'btn btn-primary', cancelButton: 'btn btn-secondary' }
        });

        // A form marked data-confirm asks once, in the app's own dialog.
        document.addEventListener('submit', function (event) {
            const form = event.target.closest('form[data-confirm]');
            if (!form || form.dataset.confirmed === 'yes') return;

            event.preventDefault();
            dialog.fire({ text: form.dataset.confirm, showCancelButton: true, confirmButtonText: 'হ্যাঁ', cancelButtonText: 'থাক', reverseButtons: true, focusCancel: true })
                .then(function (result) {
                    if (result.isConfirmed) {
                        form.dataset.confirmed = 'yes';
                        form.submit();
                    }
                });
        }, true);

        // Tab stays inside whichever dialog or sheet is open.
        document.addEventListener('keydown', function (event) {
            if (event.key !== 'Tab') return;

            const open = [...document.querySelectorAll('[role=dialog][aria-modal=true]')]
                .filter((box) => box.getClientRects().length && getComputedStyle(box).display !== 'none').pop();
            if (!open) return;

            const stops = [...open.querySelectorAll('a[href], button:not([disabled]), input:not([type=hidden]):not([disabled]), select:not([disabled]), textarea:not([disabled]), summary')]
                .filter((el) => el.getClientRects().length);
            if (!stops.length) return;

            const first = stops[0], last = stops[stops.length - 1];
            if (event.shiftKey && (document.activeElement === first || !open.contains(document.activeElement))) {
                event.preventDefault(); last.focus();
            } else if (!event.shiftKey && (document.activeElement === last || !open.contains(document.activeElement))) {
                event.preventDefault(); first.focus();
            }
        });

        // Any form marked data-confirm-delete asks first. Capturing so it runs
        // before the form's own handlers, and re-submitting bypasses this
        // listener because .submit() does not fire a submit event.
        document.addEventListener('submit', function (event) {
            const form = event.target.closest('form[data-confirm-delete]');
            if (!form || form.dataset.confirmed === 'yes') return;

            event.preventDefault();

            dialog.fire({
                title: 'মুছে ফেলবেন?',
                text: form.dataset.confirmDelete || 'মুছে ফেললে app থেকে ফেরত আনা যায় না।',
                showCancelButton: true,
                confirmButtonText: 'হ্যাঁ, মুছুন',
                cancelButtonText: 'থাক',
                reverseButtons: true,
                focusCancel: true,
                customClass: { popup: 'mt-dialog', confirmButton: 'btn bg-rose-700 text-white', cancelButton: 'btn btn-secondary' }
            }).then(function (result) {
                if (result.isConfirmed) {
                    form.dataset.confirmed = 'yes';
                    form.submit();
                }
            });
        }, true);

    </script>

    @yield('raw-script')
    @yield('script')
    @yield('js')
    
    @foreach (['success' => 'success', 'info' => 'info', 'warning' => 'warning', 'error' => 'error'] as $key => $icon)
        @if (session($key))
            <script>
                @if ($key === 'success')
                    dialog.fire({ toast: true, position: 'top', icon: 'success', title: @js(session($key)), showConfirmButton: false, timer: 3000 });
                @else
                    dialog.fire({ icon: @js($icon), text: @js(session($key)), confirmButtonText: 'ঠিক আছে' });
                @endif
            </script>
        @endif
    @endforeach

    {{-- Field validation is rendered inline under each input by the forms themselves.
         Only server/exception failures (session('error') above) surface as a popup. --}}


</body>
</html>