@php
    // Nav is defined as data so the markup below stays a single loop.
    $sections = [
        'Daily' => [
            ['route' => 'money.dashboard', 'active' => 'money.dashboard', 'icon' => 'fa-chart-pie', 'label' => 'Dashboard'],
            ['route' => 'money.day', 'active' => 'money.day', 'icon' => 'fa-calendar-day', 'label' => 'Day Sheet'],
            ['route' => 'money.transactions.index', 'active' => 'money.transactions.*', 'icon' => 'fa-right-left', 'label' => 'Transactions'],
        ],
        'Money' => [
            ['route' => 'money.accounts.index', 'active' => 'money.accounts.*', 'icon' => 'fa-wallet', 'label' => 'Accounts'],
            ['route' => 'money.people.index', 'active' => 'money.people.*', 'icon' => 'fa-user-group', 'label' => 'People'],
            ['route' => 'money.categories.index', 'active' => 'money.categories.*', 'icon' => 'fa-tags', 'label' => 'Categories'],
        ],
        'Planning' => [
            ['route' => 'money.recurring.index', 'active' => 'money.recurring.*', 'icon' => 'fa-repeat', 'label' => 'Recurring'],
            ['route' => 'money.budgets.index', 'active' => 'money.budgets.*', 'icon' => 'fa-bullseye', 'label' => 'Budgets'],
            ['route' => 'money.goals.index', 'active' => 'money.goals.*', 'icon' => 'fa-piggy-bank', 'label' => 'Savings Goals'],
            ['route' => 'money.reports.monthly', 'active' => 'money.reports.*', 'icon' => 'fa-chart-column', 'label' => 'Reports'],
        ],
    ];

    if (auth()->user()->is_super_admin) {
        $pending = \App\Models\SubscriptionPayment::where('status', 'pending')->count();
        $sections['Admin'] = [
            ['route' => 'admin.payments', 'active' => 'admin.payments*', 'icon' => 'fa-receipt', 'label' => 'Payments', 'badge' => $pending],
            ['route' => 'admin.users', 'active' => 'admin.users*', 'icon' => 'fa-users-gear', 'label' => 'Users'],
        ];
    } else {
        $sections['Account'] = [
            ['route' => 'billing.index', 'active' => 'billing.*', 'icon' => 'fa-credit-card', 'label' => 'Subscription'],
        ];
    }
@endphp

<aside id="sidebar"
    class="sidebar fixed top-0 left-0 h-full w-64 z-20 transform -translate-x-full md:translate-x-0 transition-transform duration-300 ease-in-out overflow-y-auto">
    <!-- Brand -->
    <div class="sidebar-brand flex justify-between items-center px-5 py-4">
        <a href="{{ route('money.dashboard') }}" class="flex items-center text-left">
            <div class="w-10 h-10 rounded-lg flex items-center justify-center mr-3" style="background:#0b3d2e">
                <i class="fas fa-wallet text-white"></i>
            </div>
            <div class="text-lg font-bold text-gray-900">{{ config('app.name') }}</div>
        </a>
        <button id="closeSidebar" aria-label="Close menu" class="text-gray-500 hover:text-gray-700 text-xl md:hidden">
            <i class="fas fa-times"></i>
        </button>
    </div>

    <!-- Navigation -->
    <nav class="px-2">
        @foreach ($sections as $heading => $items)
            <p class="sidebar-section">{{ $heading }}</p>

            @foreach ($items as $item)
                <a href="{{ route($item['route']) }}"
                    class="sidebar-item flex items-center px-3 py-2 cursor-pointer {{ request()->routeIs($item['active']) ? 'active' : '' }}">
                    <i class="fas {{ $item['icon'] }} w-6 text-center mr-2"></i>
                    <span>{{ $item['label'] }}</span>
                    @if (! empty($item['badge']))
                        <span class="ml-auto rounded-full bg-orange-700 px-2 py-0.5 text-xs font-bold text-white">{{ $item['badge'] }}</span>
                    @endif
                </a>
            @endforeach
        @endforeach

        {{-- Straight to today's entry form, which is what most visits are for. --}}
        <a href="{{ route('money.transactions.create') }}"
            class="mt-5 mb-2 mx-1 flex items-center justify-center gap-2 px-3 py-2.5 rounded-lg bg-emerald-700 text-white text-sm font-semibold hover:bg-emerald-800 transition">
            <i class="fas fa-plus"></i>
            <span>Add Entry</span>
        </a>
    </nav>
</aside>
