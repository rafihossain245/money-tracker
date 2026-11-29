@php
    $groups = require resource_path('views/layout/nav.php');
    $pending = auth()->user()->is_super_admin ? \App\Models\SubscriptionPayment::where('status', 'pending')->count() : 0;
    $link = 'flex min-h-10 w-full items-center gap-3 rounded-xl px-3 text-sm font-medium transition-colors';
    $on = 'bg-brand-50 font-semibold text-brand-800';
    $off = 'text-slate-700 hover:bg-gray-100 hover:text-slate-900';
@endphp

{{-- Desktop only. Phones use the bar at the bottom and its More sheet. --}}
<aside id="sidebar" class="fixed left-0 top-0 z-20 hidden h-full w-60 flex-col border-r border-gray-200 bg-white md:flex">
    <a href="{{ route('money.dashboard') }}" class="block px-5 py-4">
        <x-logo />
    </a>

    <div class="px-3">
        <a href="{{ route('money.transactions.create') }}" class="btn btn-primary w-full"><i class="fas fa-plus"></i>নতুন লেনদেন</a>
    </div>

    <nav aria-label="Main" class="mt-2 flex-1 overflow-y-auto px-3 pb-6 [scrollbar-width:thin]">
        @foreach ($groups as $heading => $items)
            <p class="mb-1 mt-4 px-3 text-xs font-semibold text-slate-500">{{ $heading }}</p>
            @foreach ($items as [$route, $pattern, $icon, $label])
                @php $active = request()->routeIs($pattern); @endphp
                <a href="{{ route($route) }}" @if ($active) aria-current="page" @endif class="{{ $link }} {{ $active ? $on : $off }}">
                    <i class="fas {{ $icon }} w-5 text-center {{ $active ? 'text-brand-700' : 'text-slate-400' }}"></i>
                    <span>{{ $label }}</span>
                    @if ($route === 'admin.payments' && $pending)
                        <span class="ml-auto rounded-full bg-brand-700 px-2 text-xs font-bold text-white">{{ $pending }}</span>
                    @endif
                </a>
            @endforeach
        @endforeach
        <button type="button" class="changePasswordBtn {{ $link }} {{ $off }} mt-1">
            <i class="fas fa-lock w-5 text-center text-slate-400"></i>Change password
        </button>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="{{ $link }} {{ $off }}"><i class="fas fa-arrow-right-from-bracket w-5 text-center text-slate-400"></i>Sign out</button>
        </form>
    </nav>
</aside>
