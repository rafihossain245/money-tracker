{{-- Thumb-reach navigation on phones. The side menu still holds everything. --}}
@php
    $item = fn (string $active) => 'flex flex-col items-center justify-center gap-1 py-2 text-[11px] font-semibold '
        . (request()->routeIs($active) ? 'text-emerald-700' : 'text-gray-500');
@endphp

<nav class="md:hidden fixed bottom-0 inset-x-0 z-10 bg-white border-t border-gray-200 grid grid-cols-5"
    style="padding-bottom: env(safe-area-inset-bottom)" aria-label="Quick navigation">
    <a href="{{ route('money.dashboard') }}" class="{{ $item('money.dashboard') }}">
        <i class="fas fa-chart-pie text-base"></i>Home
    </a>
    <a href="{{ route('money.day') }}" class="{{ $item('money.day') }}">
        <i class="fas fa-calendar-day text-base"></i>Day
    </a>
    <a href="{{ route('money.transactions.create') }}" class="flex justify-center" aria-label="Add entry">
        <span class="-mt-5 w-14 h-14 rounded-full bg-emerald-700 text-white shadow-lg flex items-center justify-center text-xl">
            <i class="fas fa-plus"></i>
        </span>
    </a>
    <a href="{{ route('money.transactions.index') }}" class="{{ $item('money.transactions.index') }}">
        <i class="fas fa-right-left text-base"></i>History
    </a>
    <a href="{{ route('money.accounts.index') }}" class="{{ $item('money.accounts.*') }}">
        <i class="fas fa-wallet text-base"></i>Accounts
    </a>
</nav>
