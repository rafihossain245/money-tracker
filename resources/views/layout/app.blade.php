<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="shortcut icon" href="{{ asset('favicon.ico') }}" type="image/x-icon">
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

        /* Light sidebar: one flat level with quiet section labels, so every
           destination is visible without expanding anything. */
        .sidebar {
            background: #ffffff;
            border-right: 1px solid #e5e7eb;
            scrollbar-width: thin;
            padding-bottom: 2rem;
        }

        .sidebar-brand {
            border-bottom: 1px solid #e5e7eb;
        }

        .sidebar-section {
            font-size: 11px;
            letter-spacing: .08em;
            text-transform: uppercase;
            color: #6b7280;
            font-weight: 700;
            padding: 0 12px;
            margin: 18px 0 6px;
        }

        .sidebar-item {
            transition: background-color .15s ease, color .15s ease;
            border-radius: 8px;
            color: #374151;
            border-left: 3px solid transparent;
        }

        .sidebar-item:hover {
            background-color: #f3f4f6;
            color: #111827;
        }

        .sidebar-item.active {
            background-color: #047857;
            color: #ffffff;
            border-left-color: #047857;
            font-weight: 600;
        }

        .sidebar-item.active i {
            color: #ffffff;
        }

        .sidebar-item i {
            color: #6b7280;
        }

        .sidebar-badge {
            background: #f97316;
            color: #fff;
            font-size: 11px;
            font-weight: 700;
            line-height: 1;
            padding: 3px 7px;
            border-radius: 999px;
        }
        
        .chevron-rotate {
            transform: rotate(180deg);
        }
        
        .header {
            background: linear-gradient(90deg, #ffffff 0%, #f8fafc 100%);
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.08);
        }
        
        .notification-badge {
            position: absolute;
            top: -5px;
            right: -5px;
            background-color: #ef4444;
            color: white;
            border-radius: 50%;
            width: 18px;
            height: 18px;
            font-size: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .user-dropdown {
            box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -2px rgba(0, 0, 0, 0.05);
        }

    </style>
    @include('change-password-css')
</head>
<body class="bg-gray-50">

    <!-- Mobile Menu Button -->
    <button id="mobileMenuButton" aria-label="Open menu" class="md:hidden fixed top-4 left-4 z-30 bg-emerald-700 text-white p-2 rounded-lg shadow-lg">
        <i class="fas fa-bars"></i>
    </button>

    <!-- Sidebar -->
    @include('layout.sidebar')

    <!-- Main Content Area -->
    <div class="md:ml-64 min-h-screen flex flex-col">
        
        <!-- Header -->        
        @include('layout.header', ['title' => $title ?? 'Dashboard'])

        <!-- Main Content -->
        <main class="flex-1 p-4 pb-8 sm:p-6">

            @include('layout.access-banner')
            @include('layout.nav-pills')
            @yield('main-content')
            
        </main>

        <footer class="mx-4 mt-4 mb-24 border-t border-gray-200 py-4 text-center text-sm text-gray-500 md:mb-0">
            &copy; {{ date('Y') }} {{ config('app.name') }}
        </footer>
        
    </div>
    @include('layout.bottom-nav')
    @include('change-password')

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    @include('change-password-script')
    <script>
        
        // Any form marked data-confirm-delete asks first. Capturing so it runs
        // before the form's own handlers, and re-submitting bypasses this
        // listener because .submit() does not fire a submit event.
        document.addEventListener('submit', function (event) {
            const form = event.target.closest('form[data-confirm-delete]');
            if (!form || form.dataset.confirmed === 'yes') return;

            event.preventDefault();

            Swal.fire({
                icon: 'warning',
                title: 'Delete this?',
                text: form.dataset.confirmDelete || 'This cannot be undone.',
                showCancelButton: true,
                confirmButtonColor: '#e11d48',
                cancelButtonColor: '#6b7280',
                confirmButtonText: 'Yes, delete'
            }).then(function (result) {
                if (result.isConfirmed) {
                    form.dataset.confirmed = 'yes';
                    form.submit();
                }
            });
        }, true);

        // Toggle sidebar on mobile
        function toggleSidebar() {
            const sidebar = document.getElementById('sidebar');
            sidebar.classList.toggle('-translate-x-full');
        }

        // Toggle user dropdown
        document.getElementById('userMenuButton').addEventListener('click', function() {
            document.getElementById('userDropdown').classList.toggle('hidden');
        });

        // Event listeners
        document.getElementById('mobileMenuButton').addEventListener('click', toggleSidebar);
        document.getElementById('closeSidebar').addEventListener('click', toggleSidebar);

        // Close dropdowns when clicking outside
        document.addEventListener('click', function(event) {
            const sidebar = document.getElementById('sidebar');
            const mobileMenuButton = document.getElementById('mobileMenuButton');
            const userDropdown = document.getElementById('userDropdown');
            const userMenuButton = document.getElementById('userMenuButton');

            // Close sidebar when clicking outside on mobile
            if (window.innerWidth < 768 && 
                !sidebar.contains(event.target) && 
                !mobileMenuButton.contains(event.target) &&
                !sidebar.classList.contains('-translate-x-full')) {
                toggleSidebar();
            }
            
            // Close user dropdown when clicking outside
            if (!userMenuButton.contains(event.target) && !userDropdown.contains(event.target)) {
                userDropdown.classList.add('hidden');
            }
        });
    </script>

    @yield('raw-script')
    @yield('script')
    @yield('js')
    
    @if (session('success'))
        <script>
            Swal.fire({
                toast: true,
                position: 'top-end',
                icon: 'success',
                title: @js(session('success')),
                showConfirmButton: false,
                timer: 3000,
                timerProgressBar: true
            });
        </script>
    @endif

    @if (session('error'))
        <script>
            Swal.fire({
                icon: 'error',
                title: 'Error',
                text: @js(session('error')),
                showConfirmButton: true,
                confirmButtonColor: '#d33',
                timer: 4000
            });
        </script>
    @endif

    @if (session('info'))
        <script>
            Swal.fire({
                icon: 'info',
                title: 'Information',
                text: @js(session('info')),
                showConfirmButton: true,
                confirmButtonColor: '#3085d6',
                timer: 4000
            });
        </script>
    @endif

    @if (session('warning'))
        <script>
            Swal.fire({
                icon: 'warning',
                title: 'Warning',
                text: @js(session('warning')),
                showConfirmButton: true,
                confirmButtonColor: '#f6c23e',
                timer: 4000
            });
        </script>
    @endif

    {{-- Field validation is rendered inline under each input by the forms themselves.
         Only server/exception failures (session('error') above) surface as a popup. --}}


</body>
</html>