{{-- The details sheet behind a row. The enclosing x-data holds `entry`. --}}
@php
    // An ended subscription may read and print, so it is not offered changes.
    $canWrite = auth()->user()->canWrite();
    $action = 'flex min-h-12 items-center gap-3 rounded-xl border border-gray-200 px-4 text-sm font-semibold text-slate-800 hover:bg-gray-50';
@endphp

<div x-show="entry" x-cloak class="fixed inset-0 z-50 overflow-y-auto" role="dialog" aria-modal="true" aria-label="লেনদেনের বিস্তারিত"
    x-on:keydown.escape.window="entry = null" x-effect="document.body.classList.toggle('overflow-hidden', !! entry)">
    <div class="fixed inset-0 bg-slate-900/50" x-on:click="entry = null"></div>

    <div class="relative flex min-h-full items-end justify-center pt-10 sm:items-center sm:p-6">
        <template x-if="entry">
            <div class="relative w-full max-w-lg rounded-t-3xl bg-white p-5 text-left shadow-2xl sm:rounded-3xl"
                style="padding-bottom: calc(1.25rem + env(safe-area-inset-bottom))">
                <header class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <p class="text-sm font-medium text-slate-500" x-text="entry.type"></p>
                        <h2 class="break-words text-lg font-bold text-slate-900" x-text="entry.title"></h2>
                        <p class="figure mt-1 text-2xl font-bold text-slate-900" x-text="entry.amount"></p>
                    </div>
                    <button type="button" x-on:click="entry = null" aria-label="Close" x-init="setTimeout(() => $el.focus(), 60)" class="icon-btn bg-gray-100">
                        <i class="fas fa-xmark"></i>
                    </button>
                </header>

                <ul class="mt-4 divide-y divide-gray-100 rounded-xl bg-paper px-4">
                    <template x-for="move in entry.moves" :key="move.name">
                        <li class="flex flex-wrap items-center justify-between gap-2 py-2.5 text-sm">
                            <span class="font-medium text-slate-900" x-text="move.name"></span>
                            <span class="flex flex-wrap gap-x-4">
                                <span x-show="move.in" class="figure font-semibold text-emerald-700">{{ __('terms.cash_in') }} <span x-text="move.in"></span></span>
                                <span x-show="move.out" class="figure font-semibold text-rose-700">{{ __('terms.cash_out') }} <span x-text="move.out"></span></span>
                            </span>
                        </li>
                    </template>
                </ul>

                <dl class="mt-3 grid grid-cols-2 gap-x-4 gap-y-3">
                    <template x-for="fact in entry.facts" :key="fact[0]">
                        <div class="min-w-0">
                            <dt class="text-xs text-slate-500" x-text="fact[0]"></dt>
                            <dd class="break-words text-sm font-semibold text-slate-900" x-text="fact[1]"></dd>
                        </div>
                    </template>
                </dl>

                <p x-show="entry.note" class="mt-3 whitespace-pre-line break-words rounded-xl bg-amber-50 px-3 py-2 text-sm text-amber-900" x-text="entry.note"></p>

                <div class="mt-4 grid grid-cols-2 gap-2">
                    @if ($canWrite)
                        <a :href="entry.edit" class="{{ $action }}"><i class="fas fa-pen w-4 text-brand-700"></i>Edit</a>
                        <a :href="entry.copy" class="{{ $action }}"><i class="fas fa-copy w-4 text-brand-700"></i>Copy</a>
                    @endif
                    <a :href="entry.receipt" target="_blank" rel="noopener" class="{{ $action }}"><i class="fas fa-print w-4 text-brand-700"></i>Receipt / Print</a>
                    <a x-show="entry.attachment" :href="entry.attachment" target="_blank" rel="noopener" class="{{ $action }}"><i class="fas fa-paperclip w-4 text-brand-700"></i>রসিদের ছবি</a>
                    @if ($canWrite)
                        <form method="POST" :action="entry.destroy" class="col-span-2"
                            data-confirm-delete="এই লেনদেন মুছলে balance আবার হিসাব হবে। App থেকে ফেরত আনা যাবে না।">
                            @csrf
                            @method('DELETE')
                            <input type="hidden" name="return_to" value="{{ url()->full() }}">
                            <button type="submit" class="btn btn-danger w-full"><i class="fas fa-trash"></i>Delete</button>
                        </form>
                    @endif
                </div>
            </div>
        </template>
    </div>
</div>
