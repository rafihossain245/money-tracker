@php
    $user = Auth::user();
    $initials = collect(explode(' ', trim($user->name)))
        ->filter()
        ->take(2)
        ->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))
        ->implode('');
@endphp

<header class="header sticky top-0 z-10">
    <div class="flex items-center justify-between gap-2 px-4 py-2.5 md:py-4">
        <div class="flex min-w-0 items-center gap-2">
            <button id="mobileMenuButton" type="button" aria-label="Open menu" aria-controls="sidebar" aria-expanded="false"
                class="-ml-2 flex h-10 w-10 shrink-0 items-center justify-center rounded-lg text-lg text-slate-700 hover:bg-gray-100 md:hidden">
                <i class="fas fa-bars-staggered"></i>
            </button>
            <div class="truncate text-sm font-semibold text-slate-800 md:font-medium md:text-gray-600">{{ $title ?? 'Dashboard' }}</div>
        </div>

        <div class="flex items-center gap-2">
            {{-- Straight to the day sheet: the most common thing to want next. --}}
            <a href="{{ route('money.day') }}"
                class="hidden sm:inline-flex items-center gap-2 px-3 py-1.5 rounded-lg text-sm font-semibold text-gray-600 hover:bg-gray-100">
                <i class="fas fa-calendar-day"></i>
                <span>{{ now()->format('d M Y') }}</span>
            </a>

            <div class="relative">
                <button id="userMenuButton" aria-label="Account menu"
                    class="flex items-center gap-2 p-2 rounded-lg hover:bg-gray-100 transition-colors duration-200">
                    <div class="w-8 h-8 rounded-full flex items-center justify-center text-white text-xs font-bold bg-slate-900">
                        {{ $initials ?: 'U' }}
                    </div>
                    <div class="hidden md:block text-left">
                        <p class="text-sm font-medium text-gray-800">{{ $user->name }}</p>
                        <p class="text-xs text-gray-500">{{ $user->email }}</p>
                    </div>
                    <i class="fas fa-chevron-down text-gray-500 text-xs"></i>
                </button>

                <div id="userDropdown" class="user-dropdown absolute right-0 mt-2 w-56 bg-white rounded-lg shadow-lg hidden">
                    <div class="p-4 border-b border-gray-200">
                        <p class="text-sm font-medium text-gray-800">{{ $user->name }}</p>
                        <p class="text-xs text-gray-500">{{ $user->email }}</p>
                    </div>
                    <div class="p-2">
                        <a href="{{ route('money.dashboard') }}"
                            class="flex items-center px-3 py-2 text-sm text-gray-700 hover:bg-gray-100 rounded-lg">
                            <i class="fas fa-chart-pie mr-3 text-gray-500"></i>Dashboard
                        </a>
                        <a href="{{ route('money.profile.edit') }}"
                            class="flex items-center px-3 py-2 text-sm text-gray-700 hover:bg-gray-100 rounded-lg">
                            <i class="fas fa-user mr-3 text-gray-500"></i>Profile
                        </a>
                        <a class="changePasswordBtn flex items-center px-3 py-2 text-sm text-gray-700 hover:bg-gray-100 rounded-lg"
                            style="cursor: pointer">
                            <i class="fas fa-lock mr-3 text-gray-500"></i>Change Password
                        </a>
                    </div>
                    <div class="p-2 border-t border-gray-200">
                        <button type="button" onclick="document.getElementById('logout-form').submit();"
                            class="w-full flex items-center px-3 py-2 text-sm text-red-600 hover:bg-gray-100 rounded-lg">
                            <i class="fas fa-sign-out-alt mr-3"></i>Sign Out
                        </button>
                        <form id="logout-form" action="{{ route('logout') }}" method="POST" class="hidden">
                            @csrf
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</header>
