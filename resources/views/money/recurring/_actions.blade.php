{{-- Post or skip one due entry. The amount can be changed before posting. --}}
<div class="flex flex-wrap items-center gap-2">
    <form method="POST" action="{{ route('money.recurring.post', $item) }}" class="flex min-w-0 flex-1 items-center gap-2"
        onsubmit="this.querySelector('button').disabled = true">
        @csrf
        <input type="hidden" name="due" value="{{ $item->next_date->toDateString() }}">
        <input type="number" inputmode="decimal" step="0.01" min="0.01" name="amount" required value="{{ (float) $item->amount }}"
            aria-label="Amount for {{ $item->title }}" class="field min-w-0 flex-1">
        <button type="submit" class="btn btn-primary">Post</button>
    </form>
    <form method="POST" action="{{ route('money.recurring.skip', $item) }}">
        @csrf
        <input type="hidden" name="due" value="{{ $item->next_date->toDateString() }}">
        <button type="submit" class="btn btn-secondary">Skip</button>
    </form>
</div>
