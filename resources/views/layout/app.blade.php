<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="shortcut icon" href="{{ asset('favicon.ico') }}" type="image/x-icon">
    @yield('meta-information')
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
    <script src="//unpkg.com/alpinejs" defer></script>    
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
            color: #9ca3af;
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
            background-color: #ecfdf5;
            color: #065f46;
            border-left-color: #0b3d2e;
            font-weight: 600;
        }

        .sidebar-item.active i {
            color: #0b3d2e;
        }

        .sidebar-item i {
            color: #9ca3af;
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

        /* Pagination.
           AppServiceProvider calls Paginator::useBootstrapFive(), so every ->links()
           emits Bootstrap 5 markup. The storefront loads bootstrap.min.css and renders
           it fine, but the admin never loads Bootstrap — so the responsive wrappers
           never collapsed and both the mobile ("Previous/Next") and desktop (numbered)
           blocks rendered at once, stacked as bare bullet lists. These rules cover only
           the utilities that template actually uses. */
        .pagination {
            display: flex;
            list-style: none;
            margin: 0;
            padding: 0;
            gap: 4px;
            flex-wrap: wrap;
        }

        .pagination .page-item .page-link {
            display: block;
            min-width: 34px;
            padding: 6px 11px;
            text-align: center;
            font-size: .85rem;
            line-height: 1.35;
            color: #374151;
            background: #fff;
            border: 1px solid #e5e7eb;
            border-radius: 7px;
            text-decoration: none;
            transition: background .12s, border-color .12s, color .12s;
        }

        .pagination .page-item .page-link:hover {
            background: #f3f4f6;
            border-color: #d1d5db;
            color: #111827;
        }

        .pagination .page-item.active .page-link {
            background: #2563eb;
            border-color: #2563eb;
            color: #fff;
            font-weight: 600;
        }

        .pagination .page-item.disabled .page-link {
            color: #b6bcc6;
            background: #fafafa;
            border-color: #f1f2f4;
            cursor: default;
        }

        /* Bootstrap display/flex utilities the paginator relies on. No other admin
           view uses these class names, so defining them here is self-contained. */
        .d-flex { display: flex; }
        .d-none { display: none; }
        .flex-fill { flex: 1 1 auto; }
        .justify-content-between { justify-content: space-between; }
        .justify-items-center { justify-items: center; }
        .pagination + .pagination { margin-top: 0; }

        @media (min-width: 576px) {
            .d-sm-none { display: none; }
            .d-sm-flex { display: flex; }
            .flex-sm-fill { flex: 1 1 auto; }
            .align-items-sm-center { align-items: center; }
            .justify-content-sm-between { justify-content: space-between; }
        }

        /* The "Showing 1 to 20 of 31 results" line. Scoped to the paginator's <nav>
           because invoices/show and orders/show also use .text-muted.small. */
        nav .small.text-muted {
            font-size: .82rem;
            color: #6b7280;
            margin: 0;
        }

        nav .fw-semibold { font-weight: 600; color: #374151; }
    </style>
    @include('change-password-css')
</head>
<body class="bg-gray-50">

    <!-- Mobile Menu Button -->
    <button id="mobileMenuButton" class="md:hidden fixed top-4 left-4 z-30 bg-blue-600 text-white p-2 rounded-lg shadow-lg">
        <i class="fas fa-bars"></i>
    </button>

    <!-- Sidebar -->
    @include('layout.sidebar')

    <!-- Main Content Area -->
    <div class="md:ml-64 min-h-screen flex flex-col">
        
        <!-- Header -->        
        @include('layout.header', ['title' => $title ?? 'Dashboard'])

        <!-- Main Content -->
        <main class="flex-1 p-4 sm:p-6">

            @yield('main-content')
            
        </main>

        <!-- Admin Footer -->
        <footer class="admin-footer py-3 mx-4 mt-4" style="background: #f8fafc; border-top: 1px solid #e2e8f0;">
            <div class="container mx-auto">
                <div class="flex flex-col md:flex-row justify-between items-center space-y-2 md:space-y-0">
                    <div class="flex items-center space-x-6">
                        <span class="text-gray-500 text-sm">
                            &copy; {{ date('Y') }} {{ config('app.name') }}. All rights reserved.
                        </span>
                        <span class="hidden md:block text-gray-400 text-xs">|</span>
                        <span class="text-gray-400 text-xs">
                            Last Active On: Today, {{ date('h:i A') }}
                        </span>
                    </div>
                    <div class="flex items-center space-x-4">
                        <span class="text-gray-400 text-xs">
                            v1.0.0
                        </span>
                        <span class="text-gray-400 text-xs">|</span>
                        <span class="text-gray-400 text-xs">
                            <i class="fas fa-circle text-green-500 mr-1"></i> System Online
                        </span>
                    </div>
                </div>
            </div>
        </footer>
        
    </div>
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
                icon: 'success',
                title: 'Success',
                text: "{{ session('success') }}",
                showConfirmButton: true,
                confirmButtonColor: '#3085d6',
                timer: 4000
            });
        </script>
    @endif

    @if (session('error'))
        <script>
            Swal.fire({
                icon: 'error',
                title: 'Error',
                text: "{{ session('error') }}",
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
                text: "{{ session('info') }}",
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
                text: "{{ session('warning') }}",
                showConfirmButton: true,
                confirmButtonColor: '#f6c23e',
                timer: 4000
            });
        </script>
    @endif

    {{-- Field validation is rendered inline under each input by the forms themselves.
         Only server/exception failures (session('error') above) surface as a popup. --}}

    @if(session('success') || session('error'))
        <div
            x-data="{ show: true }"
            x-init="setTimeout(() => show = false, 4000)"
            x-show="show"
            x-transition
            class="fixed bottom-4 right-4 px-4 py-3 rounded shadow-lg text-white text-sm z-50
                {{ session('success') ? 'bg-green-600' : 'bg-red-600' }}">
            {{ session('success') ?? session('error') }}
        </div>
    @endif

</body>
</html>