@php
    $groups = require resource_path('views/layout/nav.php');
    $link = 'flex min-h-10 w-full items-center gap-3 rounded-xl px-3 text-sm font-medium transition-colors';
    $on = 'bg-brand-50 font-semibold text-brand-800';
    $off = 'text-slate-700 hover:bg-gray-100 hover:text-slate-900';
    $iconOn = 'text-brand-700';
    $iconOff = 'text-slate-400';
    $badge = 'bg-brand-700 text-white';

    if ($inAdmin) {
        $link .= ' min-h-11 focus-visible:outline-2 focus-visible:outline-white';
        $on = 'bg-white/10 font-semibold text-white';
        $off = 'text-brand-100 hover:bg-white/10 hover:text-white';
        // The coin in the logo.
        $iconOn = 'text-[#ffd166]';
        $iconOff = 'text-brand-300';
        $badge = 'bg-white text-brand-900';
    }
@endphp

{{-- Desktop only. Phones use the bar at the bottom and its More sheet. --}}
<aside id="sidebar" class="fixed left-0 top-0 z-20 hidden h-full w-60 flex-col md:flex {{ $inAdmin ? 'bg-brand-900' : 'border-r border-gray-200 bg-white' }}">
    @if ($inAdmin)
        <a href="{{ route('admin.overview') }}" class="flex items-center gap-2.5 px-5 py-4 focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-white">
            <x-logo :wordmark="false" />
            <span class="leading-none">
                <span class="block text-lg font-bold tracking-tight text-white">MoneyTracker</span>
                <span class="mt-0.5 block text-[11px] font-medium text-brand-200">Admin panel</span>
            </span>
        </a>
    @else
        <a href="{{ route('money.dashboard') }}" class="block px-5 py-4">
            <x-logo />
        </a>

        <div class="px-3">
            <a href="{{ route('money.transactions.create') }}" class="btn btn-primary w-full"><i class="fas fa-plus"></i>নতুন লেনদেন</a>
        </div>
    @endif

    <nav aria-label="Main" class="mt-2 flex-1 overflow-y-auto px-3 pb-6 [scrollbar-width:thin]">
        @foreach ($groups as $heading => $items)
            @unless ($inAdmin)
                <p class="mb-1 mt-4 px-3 text-xs font-semibold text-slate-500">{{ $heading }}</p>
            @endunless
            @foreach ($items as [$route, $pattern, $icon, $label])
                @php $active = request()->routeIs($pattern); @endphp
                <a href="{{ route($route) }}" @if ($active) aria-current="page" @endif class="{{ $link }} {{ $active ? $on : $off }}">
                    <i class="fas {{ $icon }} w-5 text-center {{ $active ? $iconOn : $iconOff }}"></i>
                    <span>{{ $label }}</span>
                    @if ($pending && $route === ($inAdmin ? 'admin.payments' : 'admin.overview'))
                        <span class="ml-auto rounded-full px-2 text-xs font-bold {{ $badge }}">{{ $pending }}<span class="sr-only"> payment অপেক্ষায়</span></span>
                    @endif
                </a>
            @endforeach
        @endforeach
        @if ($inAdmin)
            <a href="{{ route('money.dashboard') }}" class="{{ $link }} {{ $off }} mt-6"><i class="fas fa-wallet w-5 text-center {{ $iconOff }}"></i>আমার হিসাব</a>
        @endif
        <button type="button" class="changePasswordBtn {{ $link }} {{ $off }} {{ $inAdmin ? '' : 'mt-1' }}">
            <i class="fas fa-lock w-5 text-center {{ $iconOff }}"></i>Change password
        </button>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="{{ $link }} {{ $off }}"><i class="fas fa-arrow-right-from-bracket w-5 text-center {{ $iconOff }}"></i>Sign out</button>
        </form>
    </nav>
</aside>
