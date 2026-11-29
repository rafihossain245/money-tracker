@php
    $user = Auth::user();
    $initials = collect(explode(' ', trim($user->name)))
        ->filter()
        ->take(2)
        ->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))
        ->implode('');
@endphp

<header class="sticky top-0 z-10 border-b border-gray-200 bg-paper/95 backdrop-blur">
    <div class="flex min-h-14 items-center justify-between gap-3 px-4 sm:px-6">
        <div class="flex min-w-0 items-center gap-2">
            <a href="{{ route('money.dashboard') }}" class="shrink-0 md:hidden" aria-label="Home">
                <x-logo :wordmark="false" size="h-8 w-8" />
            </a>
            <p class="truncate text-base font-semibold text-slate-900">{{ $title ?? 'Home' }}</p>
        </div>

        <div class="flex items-center gap-1">
            <a href="{{ route('money.day') }}" class="btn btn-quiet whitespace-nowrap font-medium max-[359px]:hidden">
                <i class="fas fa-calendar-day"></i>{{ now()->format('d M') }}
            </a>
            <button type="button" x-data x-on:click="$dispatch('open-more')" aria-label="Account and more"
                class="flex h-11 w-11 items-center justify-center md:hidden">
                <span class="flex h-8 w-8 items-center justify-center rounded-full bg-slate-900 text-xs font-bold text-white">{{ $initials ?: 'U' }}</span>
            </button>
            <a href="{{ route('money.profile.edit') }}" class="hidden items-center gap-2 rounded-xl px-2 py-1.5 hover:bg-gray-100 md:flex">
                <span class="flex h-8 w-8 items-center justify-center rounded-full bg-slate-900 text-xs font-bold text-white">{{ $initials ?: 'U' }}</span>
                <span class="text-sm font-medium text-slate-800">{{ $user->name }}</span>
            </a>
        </div>
    </div>
</header>
