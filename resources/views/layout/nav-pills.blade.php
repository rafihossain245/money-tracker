{{-- Tabs for the screens that belong together, shown above the page. The first
     group is left out on phones: the bottom bar already holds all of it. --}}
@php
    $groups = [
        [
            ['money.dashboard', 'money.dashboard', 'fa-chart-pie', 'Dashboard'],
            ['money.day', 'money.day', 'fa-calendar-day', 'Day Sheet'],
            ['money.transactions.index', 'money.transactions.*', 'fa-right-left', 'Transactions'],
        ],
        [
            ['money.accounts.index', 'money.accounts.*', 'fa-wallet', 'Accounts'],
            ['money.people.index', 'money.people.*', 'fa-user-group', 'People'],
            ['money.categories.index', 'money.categories.*', 'fa-tags', 'Categories'],
        ],
        [
            ['money.recurring.index', 'money.recurring.*', 'fa-repeat', 'Recurring'],
            ['money.budgets.index', 'money.budgets.*', 'fa-bullseye', 'Budgets'],
            ['money.goals.index', 'money.goals.*', 'fa-piggy-bank', 'Savings Goals'],
            ['money.reports.monthly', 'money.reports.*', 'fa-chart-column', 'Reports'],
        ],
    ];

    if (auth()->user()->is_super_admin) {
        $groups[] = [
            ['admin.payments', 'admin.payments*', 'fa-receipt', 'Payments'],
            ['admin.users', 'admin.users*', 'fa-users-gear', 'Users'],
        ];
    }

    $current = collect($groups)->first(fn (array $group) => collect($group)->contains(fn (array $tab) => request()->routeIs($tab[1])));
@endphp

@if ($current)
    <nav aria-label="Section" class="{{ $current === $groups[0] ? 'max-md:hidden' : '' }} mb-4 flex gap-1 overflow-x-auto [scrollbar-width:none] rounded-xl border border-gray-200 bg-white p-1 shadow-sm">
        @foreach ($current as [$route, $pattern, $icon, $label])
            @php $active = request()->routeIs($pattern); @endphp
            <a href="{{ route($route) }}" @if ($active) aria-current="page" @endif
                class="flex min-w-0 flex-1 flex-col items-center gap-1 rounded-lg px-1 py-2 text-center text-[11px] font-semibold leading-tight transition sm:flex-none sm:flex-row sm:gap-2 sm:px-3.5 sm:text-sm {{ $active ? 'bg-brand-700 text-white shadow-sm' : 'text-gray-700 hover:bg-brand-50 hover:text-brand-900' }}">
                <i class="fas {{ $icon }} text-xs"></i>{{ $label }}
            </a>
        @endforeach
    </nav>
@endif
