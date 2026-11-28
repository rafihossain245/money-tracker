{{-- Post or skip one due entry. The amount can be changed before posting. --}}
<div class="flex items-center gap-2">
    <form method="POST" action="{{ route('money.recurring.post', $item) }}" class="flex items-center gap-2"
        onsubmit="this.querySelector('button').disabled = true">
        @csrf
        <input type="hidden" name="due" value="{{ $item->next_date->toDateString() }}">
        <input type="number" step="0.01" min="0.01" name="amount" required value="{{ (float) $item->amount }}"
            aria-label="Amount for {{ $item->title }}" class="w-24 rounded-lg border border-gray-300 px-2 py-1.5 text-sm">
        <button type="submit" class="px-3 py-1.5 rounded-lg bg-emerald-700 text-white text-xs font-semibold hover:bg-emerald-800">Post</button>
    </form>
    <form method="POST" action="{{ route('money.recurring.skip', $item) }}">
        @csrf
        <input type="hidden" name="due" value="{{ $item->next_date->toDateString() }}">
        <button type="submit" class="px-3 py-1.5 rounded-lg border border-gray-300 text-xs font-semibold text-gray-700 hover:bg-gray-50">Skip</button>
    </form>
</div>
