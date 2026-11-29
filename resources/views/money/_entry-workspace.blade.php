{{-- The pop-up behind a row's pencil. The enclosing x-data holds `entry`. --}}
<div x-show="entry" x-cloak class="fixed inset-0 z-50 overflow-y-auto" role="dialog" aria-modal="true" aria-label="Transaction details"
    x-on:keydown.escape.window="entry = null">
    <div class="fixed inset-0 bg-slate-900/60" x-on:click="entry = null"></div>

    <div class="relative flex min-h-full items-end justify-center pt-10 sm:items-start sm:p-6">
        <template x-if="entry">
            <div class="relative w-full max-w-2xl overflow-hidden rounded-t-2xl bg-white sm:rounded-2xl text-left shadow-2xl">
                <header class="flex items-start justify-between gap-3 bg-slate-900 px-5 py-4 text-white">
                    <div class="min-w-0">
                        <span class="rounded-full bg-brand-700 px-2.5 py-0.5 text-xs font-semibold" x-text="entry.type"></span>
                        <h2 class="mt-2 break-words text-lg font-bold" x-text="entry.title"></h2>
                    </div>
                    <button type="button" x-on:click="entry = null" aria-label="Close" x-init="setTimeout(() => $el.focus(), 60)"
                        class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-white/10 hover:bg-white/20">
                        <i class="fas fa-xmark"></i>
                    </button>
                </header>

                <div class="space-y-4 p-5">
                    <dl class="grid grid-cols-2 gap-2 sm:grid-cols-3">
                        <template x-for="fact in entry.facts" :key="fact[0]">
                            <div class="rounded-lg border border-gray-200 bg-gray-50 px-3 py-2">
                                <dt class="text-xs font-semibold text-slate-500" x-text="fact[0]"></dt>
                                <dd class="break-words text-sm font-bold text-slate-900" x-text="fact[1]"></dd>
                            </div>
                        </template>
                    </dl>

                    <table class="w-full overflow-hidden rounded-lg text-sm">
                        <thead class="bg-gray-100 text-slate-600">
                            <tr>
                                <th class="px-3 py-2 text-left font-semibold">Account</th>
                                <th class="px-3 py-2 text-right font-semibold">Debit (in)</th>
                                <th class="px-3 py-2 text-right font-semibold">Credit (out)</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            <template x-for="move in entry.moves" :key="move.name">
                                <tr>
                                    <td class="px-3 py-2 font-medium text-slate-900" x-text="move.name"></td>
                                    <td class="px-3 py-2 text-right tabular-nums text-emerald-700" x-text="move.in || '—'"></td>
                                    <td class="px-3 py-2 text-right tabular-nums text-rose-700" x-text="move.out || '—'"></td>
                                </tr>
                            </template>
                        </tbody>
                    </table>

                    <p x-show="entry.note" class="rounded-lg bg-amber-50 px-3 py-2 text-sm text-amber-900" x-text="entry.note"></p>

                    <div class="grid grid-cols-1 gap-2 border-t border-gray-100 pt-4 sm:grid-cols-2">
                        <a :href="entry.edit" class="rounded-xl border border-brand-200 bg-brand-50 px-4 py-3 hover:border-brand-500">
                            <span class="block text-sm font-bold text-brand-800"><i class="fas fa-pen mr-1.5"></i>Edit</span>
                            <span class="block text-xs text-slate-600">Amount, date, account, details</span>
                        </a>
                        <a :href="entry.copy" class="rounded-xl border border-gray-200 px-4 py-3 hover:border-slate-400">
                            <span class="block text-sm font-bold text-slate-900"><i class="fas fa-copy mr-1.5"></i>Copy</span>
                            <span class="block text-xs text-slate-600">Same entry again, dated today</span>
                        </a>
                        <a :href="entry.receipt" target="_blank" rel="noopener" class="rounded-xl border border-gray-200 px-4 py-3 hover:border-slate-400">
                            <span class="block text-sm font-bold text-slate-900"><i class="fas fa-print mr-1.5"></i>Receipt</span>
                            <span class="block text-xs text-slate-600">Print or save as PDF</span>
                        </a>
                        <form method="POST" :action="entry.destroy" data-confirm-delete>
                            @csrf
                            @method('DELETE')
                            <input type="hidden" name="return_to" value="{{ url()->full() }}">
                            <button type="submit" class="w-full rounded-xl border border-rose-200 px-4 py-3 text-left hover:border-rose-500 hover:bg-rose-50">
                                <span class="block text-sm font-bold text-rose-700"><i class="fas fa-trash mr-1.5"></i>Delete</span>
                                <span class="block text-xs text-slate-600">Balances recalculate</span>
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </template>
    </div>
</div>
