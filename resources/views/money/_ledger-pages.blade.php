{{-- Page size and page links under a ledger. Needs $visible, a paginator. --}}
@if ($visible->total() > 0)
    <div class="flex flex-wrap items-center justify-between gap-3 border-t border-gray-200 px-4 py-3">
        <div class="flex items-center gap-2 text-xs text-slate-600">
            <span>Rows per page</span>
            <div class="flex overflow-hidden rounded-lg border border-gray-300" role="group" aria-label="Rows per page">
                @foreach ([25, 50, 100] as $size)
                    <a href="{{ request()->fullUrlWithQuery(['per_page' => $size, 'page' => null]) }}#ledger"
                        @if ($visible->perPage() === $size) aria-current="true" @endif
                        class="border-r border-gray-200 px-3 py-1.5 font-semibold last:border-r-0 {{ $visible->perPage() === $size ? 'bg-brand-50 text-brand-800' : 'text-slate-600 hover:bg-gray-50' }}">{{ $size }}</a>
                @endforeach
            </div>
        </div>

        @if ($visible->hasPages())
            <div class="min-w-0 flex-1">{{ $visible->links() }}</div>
        @else
            <p class="text-xs text-slate-600">{{ $visible->total() }} {{ \Illuminate\Support\Str::plural('entry', $visible->total()) }}</p>
        @endif
    </div>
@endif
