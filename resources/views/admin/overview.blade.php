@extends('layout.app')

@section('meta-information')
    <title>Overview</title>
@endsection

@section('main-content')
    @php
        $todo = collect([
            $waitingCount ? "{$waitingCount}টা payment মেলানো বাকি" : null,
            $soonCount ? "{$soonCount} জনের মেয়াদ শেষের পথে" : null,
        ])->filter()->implode(', ');

        // Everyone is in one of these, so together they are all the customers.
        $split = collect($states)->except('admin')->map(fn (array $state, string $key) => [...$state, (int) $counts->get($key, 0)]);
        $customers = $split->sum(2);

        $thisMonth = $received->last();
        $lastMonth = $received->get($received->count() - 2);
        $best = max(1, $received->max('total'));
        $find = fn ($user) => route('admin.users', ['q' => $user->email]);
    @endphp

    <div x-data="{ rejecting: false }" class="flex flex-col gap-6 lg:grid lg:grid-cols-[minmax(0,1.35fr)_minmax(0,1fr)] lg:items-start">
        <section class="order-1 lg:order-none lg:col-span-2">
            <div class="mb-3 flex flex-wrap items-center justify-between gap-x-4">
                <h1 class="text-xl font-bold leading-tight text-slate-900 sm:text-2xl">{{ $todo ?: 'আজ কিছু বাকি নেই' }}</h1>
                <a href="{{ route('admin.payments') }}" class="section-link min-h-11">সব payment</a>
            </div>
            <div class="surface overflow-hidden">
                @if ($waiting->isEmpty())
                    <p class="flex items-center gap-3 px-4 py-5 text-sm text-slate-600 sm:px-5"><i class="fas fa-check text-slate-500"></i>সব payment মেলানো আছে। নতুন কেউ টাকা পাঠালে এখানে দেখাবে।</p>
                @else
                    <ul class="divide-y divide-gray-100">
                        @foreach ($waiting as $payment)
                            @include('admin._payment-row')
                        @endforeach
                    </ul>
                    @if ($waitingCount > $waiting->count())
                        <a href="{{ route('admin.payments', ['show' => 'pending']) }}" class="flex min-h-12 items-center justify-center border-t border-gray-100 text-sm font-semibold text-brand-700 hover:bg-gray-50">আরও {{ $waitingCount - $waiting->count() }}টা অপেক্ষায়</a>
                    @endif
                @endif
            </div>
        </section>

        {{-- On a phone both columns dissolve and `order` sets the reading order. --}}
        <div class="contents lg:flex lg:flex-col lg:gap-6">
            <section class="order-2">
                <div class="section-head">
                    <h2>7 দিনের মধ্যে মেয়াদ শেষ</h2>
                    @if ($soonCount)
                        <a href="{{ route('admin.users', ['show' => 'soon']) }}" class="section-link min-h-11">সবাই ({{ $soonCount }})</a>
                    @endif
                </div>
                <div class="surface overflow-hidden">
                    @forelse ($soon as $user)
                        @php $days = $user->accessDaysLeft(); @endphp
                        <div class="flex items-center gap-3 border-b border-gray-100 px-4 py-2 text-sm last:border-0 sm:px-5">
                            <div class="min-w-0 flex-1">
                                <a href="{{ $find($user) }}" class="inline-flex min-h-11 max-w-full flex-col justify-center hover:underline">
                                    <span class="break-words text-base font-semibold leading-snug text-slate-900">{{ $user->name }}</span>
                                    <span class="text-slate-600">{{ $states[$user->state][0] }}</span>
                                </a>
                            </div>
                            <p class="text-right">
                                <span class="block font-semibold text-amber-800">{{ $days ? "{$days} দিন বাকি" : 'আজই শেষ' }}</span>
                                <span class="text-slate-600">{{ $user->accessEndsAt()->format('d M') }}</span>
                            </p>
                            @if ($user->phone)
                                <a href="tel:{{ $user->phone }}" class="icon-btn" aria-label="Call {{ $user->name }}, {{ $user->phone }}" title="{{ $user->phone }}"><i class="fas fa-phone text-sm"></i></a>
                            @endif
                        </div>
                    @empty
                        <p class="px-4 py-5 text-sm text-slate-600 sm:px-5">এই সপ্তাহে কারো মেয়াদ শেষ হচ্ছে না।</p>
                    @endforelse
                </div>
            </section>

            <section class="order-5">
                <div class="section-head">
                    <h2>নতুন sign-up</h2>
                    <a href="{{ route('admin.users') }}" class="section-link min-h-11">সবাই</a>
                </div>
                <div class="surface overflow-hidden">
                    @forelse ($newest as $user)
                        <a href="{{ $find($user) }}" class="flex min-h-14 items-center justify-between gap-3 border-b border-gray-100 px-4 py-2 text-sm last:border-0 hover:bg-gray-50 sm:px-5">
                            <span class="min-w-0">
                                <span class="block break-words font-semibold text-slate-900">{{ $user->name }}</span>
                                <span class="block break-all text-slate-600">{{ $user->email }}</span>
                            </span>
                            <span class="shrink-0 text-slate-600">{{ $user->created_at?->format('d M') }}</span>
                        </a>
                    @empty
                        <p class="px-4 py-5 text-sm text-slate-600 sm:px-5">এখনো কেউ sign up করেনি।</p>
                    @endforelse
                </div>
            </section>
        </div>

        <div class="contents lg:flex lg:flex-col lg:gap-6">
            <section class="order-3">
                <div class="section-head min-h-11"><h2>{{ $thisMonth['month']->format('F') }} মাসে এসেছে</h2></div>
                <div class="surface p-4 sm:p-5">
                    <p class="text-3xl font-bold text-emerald-700">{{ taka($thisMonth['total']) }}</p>
                    <p class="text-sm text-slate-600">{{ $thisMonth['payments'] }}টা payment, আজ পর্যন্ত। পুরো {{ $lastMonth['month']->format('F') }} মাসে এসেছিল {{ taka($lastMonth['total']) }}।</p>

                    <div aria-hidden="true" class="mt-5 grid grid-cols-6 border-b border-gray-300">
                        @foreach ($received as $row)
                            <div class="group relative flex h-32 flex-col items-center justify-end">
                                <span class="mb-1 text-xs tabular-nums {{ $loop->last ? 'font-semibold text-slate-900' : 'text-slate-600' }}">{{ $row['total'] >= 100000 ? short_taka($row['total']) : taka($row['total']) }}</span>
                                <span class="w-6 rounded-t bg-emerald-600 transition-colors group-hover:bg-emerald-700" style="height: {{ round($row['total'] / $best * 96, 1) }}px"></span>
                                <span class="pointer-events-none absolute bottom-full z-10 hidden whitespace-nowrap rounded-lg bg-slate-900 px-2.5 py-1.5 text-xs text-white group-hover:block"><strong>{{ taka($row['total']) }}</strong> {{ $row['payments'] }}টা payment</span>
                            </div>
                        @endforeach
                    </div>
                    <div aria-hidden="true" class="mt-1.5 grid grid-cols-6 text-center text-xs">
                        @foreach ($received as $row)
                            <span class="{{ $loop->last ? 'font-semibold text-slate-900' : 'text-slate-600' }}">{{ $row['month']->format('M') }}</span>
                        @endforeach
                    </div>
                    <table class="sr-only">
                        <caption>গত 6 মাসে approve করা payment</caption>
                        <thead><tr><th>Month</th><th>Received</th><th>Payments</th></tr></thead>
                        <tbody>
                            @foreach ($received as $row)
                                <tr><th scope="row">{{ $row['month']->format('F Y') }}</th><td>{{ taka($row['total']) }}</td><td>{{ $row['payments'] }}</td></tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>

            <section class="order-4">
                <div class="section-head min-h-11"><h2>{{ $customers }} জন গ্রাহক</h2></div>
                <div class="surface overflow-hidden pt-4 sm:pt-5">
                    @if ($customers)
                        <div aria-hidden="true" class="mx-4 mb-2 flex h-2 gap-0.5 overflow-hidden rounded-full sm:mx-5">
                            @foreach ($split as [$name, $dot, $count])
                                @if ($count)<span class="{{ $dot }}" style="flex: {{ $count }} 1 0%"></span>@endif
                            @endforeach
                        </div>
                    @endif
                    <ul class="divide-y divide-gray-100 text-sm">
                        @foreach ($split as $key => [$name, $dot, $count])
                            <li>
                                <a href="{{ route('admin.users', ['show' => $key]) }}" class="flex min-h-12 items-center gap-3 px-4 hover:bg-gray-50 sm:px-5">
                                    <span class="h-2.5 w-2.5 shrink-0 rounded-full {{ $dot }}"></span>
                                    <span class="flex-1 text-slate-800">{{ $name }}</span>
                                    <span class="font-semibold tabular-nums text-slate-900">{{ $count }}</span>
                                    <i class="fas fa-chevron-right text-xs text-slate-400"></i>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </div>
            </section>
        </div>

        @include('admin._reject-dialog')
    </div>
@endsection
