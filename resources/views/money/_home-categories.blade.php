{{-- This month's biggest categories, largest first, each in its own colour. --}}
@php $largest = max(1, (float) $byCategory->max('total')); @endphp

<ul class="space-y-3">
    @foreach ($byCategory->take(5) as $row)
        <li>
            <div class="mb-1 flex flex-wrap justify-between gap-2 text-sm">
                <span class="min-w-0 break-words font-medium text-slate-800">{{ $row->name }}</span>
                <span class="figure text-slate-700">{{ taka($row->total) }}</span>
            </div>
            <div class="h-2 overflow-hidden rounded-full bg-gray-100" aria-hidden="true">
                <div class="h-full rounded-full" style="width: {{ max(2, $row->total / $largest * 100) }}%; background: {{ $row->color ?: '#475569' }}"></div>
            </div>
        </li>
    @endforeach
</ul>
