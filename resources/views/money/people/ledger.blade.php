@extends('layout.app')

@section('meta-information')
    <title>{{ $person->name }} — Statement</title>
@endsection

@section('main-content')
    @php
        $filtered = $from || $to;
        $periodText = $filtered
            ? ($from?->format('d M Y') ?? 'Beginning') . ' — ' . ($to?->format('d M Y') ?? 'Today')
            : 'All periods';
        $url = fn (array $query = []) => route('money.people.ledger', ['person' => $person] + $query);
        $printQuery = $filtered ? array_filter(['from' => $from?->toDateString(), 'to' => $to?->toDateString()]) : ['all' => 1];
        // Positive: they owe me. Negative: I owe them.
        $side = fn (float $amount) => abs($amount) < 0.01 ? '' : ($amount > 0 ? 'পাবো' : 'দিবো');
        $money = fn (float $amount) => trim(bd_number(abs($amount), 2) . ' ' . $side($amount));
        // The way money is most likely to move next.
        $nextType = match (true) {
            $balance > 0.001 => 'collect',
            $balance < -0.001 => 'repay',
            default => 'lend',
        };
        $th = 'border-b border-gray-200 px-3 py-2.5 text-xs font-semibold uppercase tracking-wide text-gray-600';
    @endphp

    <a href="{{ route('money.people.index') }}" class="mb-3 inline-flex items-center gap-1.5 text-sm font-semibold text-emerald-800 hover:underline">
        <i class="fas fa-arrow-left"></i>Back to People
    </a>

    @include('money._period-filter')

    <div class="mb-4 flex flex-wrap items-center justify-between gap-3 rounded-xl bg-gradient-to-r from-emerald-900 to-emerald-700 px-5 py-5 text-white">
        <div class="min-w-0">
            <h1 class="text-xl font-bold"><i class="fas fa-file-invoice mr-2"></i>{{ $person->name }} — Statement</h1>
            <p class="mt-1 text-sm text-emerald-50">{{ $periodText }} · Generated {{ now()->format('d M Y, g:i A') }}</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('money.people.statement', ['person' => $person] + $printQuery) }}" target="_blank" rel="noopener"
                class="inline-flex items-center gap-2 rounded-lg border border-white/40 bg-white/15 px-4 py-2 text-sm font-semibold hover:bg-white/25">
                <i class="fas fa-print"></i>Print Statement
            </a>
            <a href="{{ route('money.transactions.create', ['type' => $nextType, 'person_id' => $person->id]) }}"
                class="inline-flex items-center gap-2 rounded-lg bg-white px-4 py-2 text-sm font-bold text-emerald-900 hover:bg-emerald-50">
                <i class="fas fa-plus"></i>Record payment
            </a>
        </div>
    </div>

    <div class="mb-4 rounded-xl border border-gray-200 bg-white px-5 py-4 shadow-sm">
        <dl class="flex flex-wrap items-center gap-x-8 gap-y-3">
            @foreach (array_filter([
                'Name' => $person->name,
                'Relation' => $person->relation,
                'Phone' => $person->phone,
                'Total Transactions' => (string) $rows->count(),
            ], 'strlen') as $term => $value)
                <div>
                    <dt class="text-[11px] font-bold uppercase tracking-wide text-gray-500">{{ $term }}</dt>
                    <dd class="text-sm font-bold text-gray-900">{{ $value }}</dd>
                </div>
            @endforeach
            <div class="sm:ml-auto sm:text-right">
                <dt class="text-[11px] font-bold uppercase tracking-wide text-gray-500">Current Position</dt>
                <dd class="text-lg font-extrabold {{ $balance > 0.001 ? 'text-amber-800' : ($balance < -0.001 ? 'text-indigo-700' : 'text-gray-600') }}">
                    {{ abs($balance) < 0.01 ? 'Settled' : 'আমি ' . $side($balance) . ' ' . taka(abs($balance), 2) }}
                </dd>
            </div>
        </dl>
    </div>

    <div class="mb-4 grid grid-cols-2 gap-3 xl:grid-cols-4">
        <x-money.stat :label="$from ? 'Brought forward' : 'Opening balance'" :value="$money($brought)" icon="fa-flag" tone="slate" />
        <x-money.stat label="আমি দিয়েছি" :value="bd_number($in, 2)" icon="fa-arrow-up" tone="amber" />
        <x-money.stat label="আমি নিয়েছি" :value="bd_number($out, 2)" icon="fa-arrow-down" tone="indigo" />
        <x-money.stat label="Closing balance" :value="$money($closing)" icon="fa-flag-checkered" tone="emerald" />
    </div>

    <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
        @if ($rows->isEmpty())
            <x-money.empty icon="fa-inbox" title="Nothing recorded in this period" :message="'Balance ' . $money($closing)" />
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="{{ $th }} text-left">#</th>
                            <th class="{{ $th }} text-left">Date</th>
                            <th class="{{ $th }} text-left">Reference</th>
                            <th class="{{ $th }} text-left">Type</th>
                            <th class="{{ $th }} text-left">Description / Note</th>
                            <th class="{{ $th }} text-left">Account</th>
                            <th class="{{ $th }} text-right">আমি দিয়েছি</th>
                            <th class="{{ $th }} text-right">আমি নিয়েছি</th>
                            <th class="{{ $th }} text-right">Balance</th>
                            <th class="{{ $th }} text-center">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        <tr class="bg-amber-50 font-bold text-gray-900">
                            <td class="px-3 py-3" colspan="6"><i class="fas fa-flag-checkered mr-1"></i>Closing Balance</td>
                            <td class="whitespace-nowrap px-3 py-3 text-right tabular-nums">{{ bd_number($in, 2) }}</td>
                            <td class="whitespace-nowrap px-3 py-3 text-right tabular-nums">{{ bd_number($out, 2) }}</td>
                            <td class="whitespace-nowrap px-3 py-3 text-right tabular-nums">{{ $money($closing) }}</td>
                            <td></td>
                        </tr>

                        @foreach ($rows->reverse()->values() as $i => $row)
                            @php $txn = $row['txn']; @endphp
                            <tr class="align-top hover:bg-emerald-50/40">
                                <td class="px-3 py-2.5 text-gray-500">{{ $i + 1 }}</td>
                                <td class="whitespace-nowrap px-3 py-2.5 text-gray-700">{{ $txn->txn_date->format('d M Y') }}</td>
                                <td class="px-3 py-2.5">
                                    @if ($txn->reference)
                                        <span class="rounded border border-gray-200 bg-gray-100 px-2 py-0.5 font-mono text-xs text-gray-700">{{ $txn->reference }}</span>
                                    @else
                                        <span class="text-gray-400">—</span>
                                    @endif
                                </td>
                                <td class="px-3 py-2.5"><x-money.type-badge :type="$txn->type" :label="$txn->shortTypeLabel()" /></td>
                                <td class="min-w-[180px] px-3 py-2.5">
                                    <div class="font-medium text-gray-900">{{ $txn->title }}</div>
                                    @if ($txn->due_date)<div class="mt-0.5 text-xs text-amber-800">ফেরতের তারিখ {{ $txn->due_date->format('d M Y') }}</div>@endif
                                    @if ($txn->note)<div class="mt-0.5 text-xs text-gray-500"><i class="fas fa-note-sticky mr-1"></i>{{ $txn->note }}</div>@endif
                                </td>
                                <td class="px-3 py-2.5 text-gray-800">{{ $txn->account?->name ?? '—' }}</td>
                                <td class="whitespace-nowrap px-3 py-2.5 text-right font-semibold tabular-nums {{ $row['delta'] > 0 ? 'text-amber-800' : 'text-gray-400' }}">{{ $row['delta'] > 0 ? bd_number($row['delta'], 2) : '—' }}</td>
                                <td class="whitespace-nowrap px-3 py-2.5 text-right font-semibold tabular-nums {{ $row['delta'] < 0 ? 'text-indigo-700' : 'text-gray-400' }}">{{ $row['delta'] < 0 ? bd_number(abs($row['delta']), 2) : '—' }}</td>
                                <td class="whitespace-nowrap px-3 py-2.5 text-right font-bold tabular-nums text-gray-900">{{ $money($row['balance']) }}</td>
                                <td class="px-3 py-1.5 text-center">
                                    <a href="{{ route('money.transactions.edit', ['transaction' => $txn, 'return_to' => url()->full()]) }}"
                                        class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-gray-200 text-gray-600 hover:border-indigo-300 hover:bg-indigo-50 hover:text-indigo-700"
                                        aria-label="Edit {{ $txn->title }}" title="Edit"><i class="fas fa-pen text-xs"></i></a>
                                </td>
                            </tr>
                        @endforeach

                        <tr class="bg-blue-50 italic text-blue-900">
                            <td class="px-3 py-2.5">—</td>
                            <td class="whitespace-nowrap px-3 py-2.5">{{ $from?->format('d M Y') ?? 'B/F' }}</td>
                            <td class="px-3 py-2.5" colspan="6">{{ $from ? 'Balance brought forward' : 'Opening balance' }}</td>
                            <td class="whitespace-nowrap px-3 py-2.5 text-right font-bold tabular-nums">{{ $money($brought) }}</td>
                            <td></td>
                        </tr>
                    </tbody>
                </table>
            </div>
        @endif
    </div>
@endsection
