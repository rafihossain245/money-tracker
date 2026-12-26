{{-- At most one of these: access has ended, it is about to, or, on Home only, how
     much of the free trial is left. --}}
@php
    $user = auth()->user();
    $ends = $user->accessEndsAt();
    $left = $user->accessDaysLeft();
@endphp

@if ($ends?->isPast())
    <div role="alert" class="mb-4 flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-amber-300 bg-amber-50 px-4 py-3 text-sm text-amber-900">
        <span class="min-w-0 flex-1 basis-60">আপনার মেয়াদ শেষ। হিসাব দেখা, print ও export চলবে, কিন্তু নতুন কিছু যোগ বা বদল করা যাবে না।</span>
        <a href="{{ route('billing.index') }}" class="btn btn-primary">Renew</a>
    </div>
@elseif ($ends && $left < 3)
    <div class="mb-4 flex flex-wrap items-center justify-between gap-x-3 rounded-2xl border border-amber-200 bg-amber-50 px-4 py-1.5 text-sm text-amber-900">
        <span>আপনার মেয়াদ {{ $ends->format('d M Y') }} তারিখে শেষ হবে।</span>
        <a href="{{ route('billing.index') }}" class="inline-flex min-h-11 items-center font-bold underline">Subscription</a>
    </div>
@elseif ($ends && ! $user->subscription_ends_at && request()->routeIs('money.dashboard'))
    <p class="-mt-2 mb-2 flex flex-wrap items-center gap-x-3 text-sm text-slate-600">
        <span>Free trial-এর আর <span class="figure font-semibold text-slate-900">{{ $left }}</span> দিন বাকি</span>
        <a href="{{ route('billing.index') }}" class="section-link min-h-11">Subscription</a>
    </p>
@endif
