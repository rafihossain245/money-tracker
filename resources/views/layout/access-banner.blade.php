{{-- Warns shortly before access ends, and explains read-only mode after. --}}
@php $ends = auth()->user()->accessEndsAt(); @endphp

@if ($ends && $ends->isPast())
    <div role="alert" class="mb-4 flex flex-wrap items-center justify-between gap-2 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
        <span>আপনার মেয়াদ শেষ। হিসাব দেখা, print ও export চলবে, কিন্তু নতুন কিছু যোগ বা বদল করা যাবে না।</span>
        <a href="{{ route('billing.index') }}" class="font-bold underline">Renew</a>
    </div>
@elseif ($ends && now()->diffInDays($ends) < 3)
    <div class="mb-4 flex flex-wrap items-center justify-between gap-2 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
        <span>আপনার মেয়াদ {{ $ends->format('d M Y') }} তারিখে শেষ হবে।</span>
        <a href="{{ route('billing.index') }}" class="font-bold underline">Subscription</a>
    </div>
@endif
