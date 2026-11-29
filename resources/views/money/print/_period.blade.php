{{-- Date range picker above a statement. --}}
<form method="GET">
    <input type="date" name="from" value="{{ $from?->toDateString() }}" aria-label="From date">
    <input type="date" name="to" value="{{ $to->toDateString() }}" aria-label="To date">
    <button type="submit" class="secondary">Show</button>
    <a href="{{ url()->current() }}?from={{ now()->startOfMonth()->toDateString() }}">This month</a>
    <a href="{{ url()->current() }}?from={{ now()->subMonthNoOverflow()->startOfMonth()->toDateString() }}&amp;to={{ now()->subMonthNoOverflow()->endOfMonth()->toDateString() }}">Last month</a>
    <a href="{{ url()->current() }}?from={{ now()->startOfYear()->toDateString() }}">This year</a>
    <a href="{{ url()->current() }}?all=1">All</a>
</form>
