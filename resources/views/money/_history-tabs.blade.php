{{-- History is two views of the same entries: all of them, or one day. --}}
<nav aria-label="History view" class="mb-4 grid grid-cols-2 gap-1 rounded-xl bg-gray-200/70 p-1 sm:inline-grid sm:w-80">
    @foreach (['money.transactions.index' => 'সব লেনদেন', 'money.day' => 'Day Book'] as $route => $label)
        @php $active = request()->routeIs($route); @endphp
        <a href="{{ route($route) }}" @if ($active) aria-current="page" @endif
            class="flex min-h-10 items-center justify-center rounded-lg text-sm font-semibold {{ $active ? 'bg-white text-slate-900 shadow-sm' : 'text-slate-600 hover:text-slate-900' }}">{{ $label }}</a>
    @endforeach
</nav>
