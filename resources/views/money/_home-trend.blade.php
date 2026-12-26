{{-- Income beside expense for each of the last six months. Every amount is printed,
     so the bars only show the shape. Months run down the page as rows until there
     is room to stand them side by side. --}}
@php
    $bars = [['income', 'bg-emerald-600', 'text-emerald-700'], ['expense', 'bg-rose-700', 'text-rose-700']];
    $tallest = max(1, $trend->max(fn ($month) => max($month['income'], $month['expense'])));
    // A small amount still leaves a mark.
    $size = fn (float $amount) => $amount > 0 ? max(1, round($amount / $tallest * 100, 1)) : 0;
@endphp

<p class="mb-2 flex gap-4 text-xs text-slate-600 xl:mb-5" aria-hidden="true">
    @foreach ($bars as [$key, $fill])
        <span class="inline-flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-xs {{ $fill }}"></span>{{ __('terms.'.$key) }}</span>
    @endforeach
</p>

{{-- One shared grid, so every bar is measured against the same width. --}}
<ol class="grid grid-cols-[auto_minmax(0,1fr)_auto] gap-x-3 divide-y divide-gray-100 xl:grid-cols-6 xl:gap-x-0 xl:divide-y-0">
    @foreach ($trend as $month)
        @php $current = $month['month'] === now()->format('Y-m'); @endphp
        <li class="col-span-3 grid grid-cols-subgrid items-center py-2 xl:col-span-1 xl:block xl:py-0 xl:text-center">
            <p class="text-sm xl:hidden {{ $current ? 'font-semibold text-slate-900' : 'text-slate-600' }}">
                {{ \Illuminate\Support\Str::before($month['label'], ' ') }}
                @if ($current)<span class="block text-xs font-normal text-slate-500">চলছে</span>@endif
            </p>
            <div aria-hidden="true" class="xl:flex xl:h-36 xl:items-end xl:justify-center xl:gap-0.5 xl:border-b xl:border-gray-300">
                @foreach ($bars as [$key, $fill])
                    <div class="flex h-5 items-center xl:h-full xl:w-5 xl:items-end">
                        <span class="block h-2 w-(--size) rounded-r-sm {{ $fill }} xl:h-(--size) xl:w-full xl:rounded-r-none xl:rounded-t-sm" style="--size: {{ $size($month[$key]) }}%"></span>
                    </div>
                @endforeach
            </div>
            <p class="mt-1.5 text-sm max-xl:hidden {{ $current ? 'font-semibold text-slate-900' : 'text-slate-600' }}">
                {{ \Illuminate\Support\Str::before($month['label'], ' ') }}@if ($current)<span class="text-xs font-normal text-slate-500"> চলছে</span>@endif
            </p>
            @if ($month['income'] > 0 || $month['expense'] > 0)
                <dl class="text-right text-xs font-semibold leading-5 xl:text-center">
                    @foreach ($bars as [$key, $fill, $tone])
                        <div><dt class="sr-only">{{ __('terms.'.$key) }}</dt><dd class="figure {{ $tone }}">{{ taka($month[$key]) }}</dd></div>
                    @endforeach
                </dl>
            @else
                <p class="text-xs text-slate-500">আয়-খরচ নেই</p>
            @endif
        </li>
    @endforeach
</ol>
