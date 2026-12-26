{{-- Thumb-reach navigation on phones. "More" holds every other screen. --}}
@php
    $groups = require resource_path('views/layout/nav.php');
    $onBar = ['money.dashboard', 'money.transactions.index', 'money.day', 'money.accounts.index'];
    $item = 'flex min-h-14 flex-col items-center justify-center gap-0.5 text-xs font-medium';
    $tone = fn (bool $active) => $active ? 'text-brand-700' : 'text-slate-500';
    $history = request()->routeIs('money.transactions.index', 'money.day');
    $more = ! request()->routeIs('money.dashboard', 'money.transactions.*', 'money.day', 'money.accounts.*');
    $links = collect($groups)->flatten(1);
    $count = 'rounded-full bg-brand-700 px-1.5 text-xs font-bold leading-5 text-white';
@endphp

<div x-data="{ open: false }" x-on:open-more.window="open = true" x-on:keydown.escape.window="open = false" class="md:hidden">
    @if ($inAdmin)
    <nav aria-label="Admin" class="fixed inset-x-0 bottom-0 z-30 grid grid-cols-5 border-t border-gray-200 bg-white"
        style="padding-bottom: env(safe-area-inset-bottom)">
        @foreach ($links as [$route, $pattern, $icon, $label])
            <a href="{{ route($route) }}" class="relative {{ $item }} {{ $tone(request()->routeIs($pattern)) }}" @if (request()->routeIs($pattern)) aria-current="page" @endif>
                <i class="fas {{ $icon }} text-lg"></i>{{ $label }}
                @if ($pending && $route === 'admin.payments')
                    <span class="absolute left-1/2 top-1 ml-1.5 {{ $count }}">{{ $pending }}<span class="sr-only"> অপেক্ষায়</span></span>
                @endif
            </a>
        @endforeach
        <a href="{{ route('money.dashboard') }}" class="{{ $item }} {{ $tone(false) }}"><i class="fas fa-wallet text-lg"></i>আমার হিসাব</a>
        <button type="button" x-on:click="open = true" :aria-expanded="open" aria-haspopup="dialog" class="{{ $item }} {{ $tone(false) }}">
            <i class="fas fa-ellipsis text-lg"></i>More
        </button>
    </nav>
    @else
    <nav aria-label="Quick navigation" class="fixed inset-x-0 bottom-0 z-30 grid auto-cols-fr grid-flow-col border-t border-gray-200 bg-white"
        style="padding-bottom: env(safe-area-inset-bottom)">
        <a href="{{ route('money.dashboard') }}" class="{{ $item }} {{ $tone(request()->routeIs('money.dashboard')) }}" @if (request()->routeIs('money.dashboard')) aria-current="page" @endif>
            <i class="fas fa-house text-lg"></i>Home
        </a>
        <a href="{{ route('money.transactions.index') }}" class="{{ $item }} {{ $tone($history) }}" @if ($history) aria-current="page" @endif>
            <i class="fas fa-clock-rotate-left text-lg"></i>History
        </a>
        <a href="{{ route('money.transactions.create') }}" class="flex justify-center" aria-label="নতুন লেনদেন">
            <span class="-mt-5 flex h-14 w-14 items-center justify-center rounded-full bg-brand-700 text-xl text-white shadow-lg ring-4 ring-white">
                <i class="fas fa-plus"></i>
            </span>
        </a>
        <a href="{{ route('money.accounts.index') }}" class="{{ $item }} {{ $tone(request()->routeIs('money.accounts.*')) }}" @if (request()->routeIs('money.accounts.*')) aria-current="page" @endif>
            <i class="fas fa-wallet text-lg"></i>Accounts
        </a>
        <button type="button" x-on:click="open = true" :aria-expanded="open" aria-haspopup="dialog" class="{{ $item }} {{ $tone($more) }}">
            <i class="fas fa-ellipsis text-lg"></i>More
        </button>
    </nav>
    @endif

    <div x-show="open" x-cloak class="fixed inset-0 z-40" role="dialog" aria-modal="true" aria-label="More">
        <div class="absolute inset-0 bg-slate-900/50" x-on:click="open = false"></div>
        <div class="absolute inset-x-0 bottom-0 max-h-[85vh] overflow-y-auto rounded-t-3xl bg-white px-4 pt-2"
            style="padding-bottom: calc(1.5rem + env(safe-area-inset-bottom))">
            <div class="flex items-center justify-between">
                <div class="min-w-0">
                    <p class="truncate font-semibold text-slate-900">{{ auth()->user()->name }}</p>
                    <p class="truncate text-sm text-slate-500">{{ auth()->user()->email }}</p>
                </div>
                <button type="button" x-on:click="open = false" aria-label="Close" class="icon-btn" x-effect="if (open) setTimeout(() => $el.focus(), 60)"><i class="fas fa-xmark"></i></button>
            </div>

            {{-- Whatever the bottom bar does not already hold, in one grid. The admin
                 bar holds its whole menu. --}}
            @unless ($inAdmin)
            <div class="mt-3 grid grid-cols-3 gap-2 min-[380px]:grid-cols-4">
                @foreach ($links->reject(fn (array $entry) => in_array($entry[0], $onBar, true) && $entry[0] !== 'money.day') as [$route, $pattern, $icon, $label])
                    <a href="{{ route($route) }}" @if (request()->routeIs($pattern)) aria-current="page" @endif
                        class="flex min-h-18 flex-col items-center justify-center gap-1.5 rounded-2xl border px-1 text-center text-xs font-medium leading-tight {{ request()->routeIs($pattern) ? 'border-brand-300 bg-brand-50 text-brand-800' : 'border-gray-200 text-slate-700' }}">
                        <i class="fas {{ $icon }} text-lg text-brand-700"></i>{{ $label }}
                        @if ($pending && $route === 'admin.overview')<span class="{{ $count }}">{{ $pending }}<span class="sr-only"> payment অপেক্ষায়</span></span>@endif
                    </a>
                @endforeach
            </div>
            @endunless

            <div class="mt-4 grid grid-cols-2 gap-2">
                <button type="button" x-on:click="open = false" class="changePasswordBtn btn btn-secondary"><i class="fas fa-lock"></i>Change password</button>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="btn btn-secondary w-full"><i class="fas fa-arrow-right-from-bracket"></i>Sign out</button>
                </form>
            </div>
        </div>
    </div>
</div>
