<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Transactions · {{ $from->format('d M Y') }} – {{ $to->format('d M Y') }}</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; padding: 28px; color: #17211c; font: 13px/1.45 Arial, sans-serif; }
        .toolbar { display: flex; justify-content: flex-end; margin-bottom: 20px; }
        .toolbar button { border: 0; border-radius: 6px; background: #08734f; color: #fff; padding: 10px 16px; font-size: 13px; font-weight: 700; cursor: pointer; }
        h1 { margin: 0; font-size: 24px; }
        .muted { color: #66736c; }
        .period { margin: 5px 0 18px; }
        .summary { display: flex; flex-wrap: wrap; gap: 10px; margin-bottom: 18px; }
        .summary-item { min-width: 130px; flex: 1; border: 1px solid #dfe7e2; border-radius: 7px; padding: 10px 12px; }
        .summary-item span { display: block; color: #66736c; font-size: 10px; font-weight: 700; text-transform: uppercase; }
        .summary-item strong { display: block; margin-top: 4px; font-size: 16px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 8px 7px; border-bottom: 1px solid #e6ebe8; text-align: left; vertical-align: top; }
        th { background: #f3f7f4; color: #45534b; font-size: 10px; text-transform: uppercase; letter-spacing: .04em; }
        td.amount, th.amount { text-align: right; white-space: nowrap; }
        .title { font-weight: 700; }
        .detail { margin-top: 2px; color: #66736c; font-size: 11px; }
        .empty { padding: 30px 10px; color: #66736c; text-align: center; }
        @page { size: auto; margin: 14mm; }
        @media print {
            body { padding: 0; }
            .toolbar { display: none; }
            tr { break-inside: avoid; }
            thead { display: table-header-group; }
        }
    </style>
</head>
<body>
    <div class="toolbar">
        <button type="button" onclick="window.print()">Print transactions</button>
    </div>

    <header>
        <h1>{{ config('app.name') }} · Transactions</h1>
        <p class="period muted">
            {{ $from->format('d M Y') }} – {{ $to->format('d M Y') }}
            · {{ number_format($summary['entries']) }} {{ \Illuminate\Support\Str::plural('entry', $summary['entries']) }}
            @if (!empty($filters['q'])) · Search: “{{ $filters['q'] }}” @endif
        </p>
    </header>

    <section class="summary">
        <div class="summary-item"><span>Income</span><strong>{{ taka($summary['income']) }}</strong></div>
        <div class="summary-item"><span>Expense</span><strong>{{ taka($summary['expense']) }}</strong></div>
        <div class="summary-item"><span>Lent out</span><strong>{{ taka($summary['lent']) }}</strong></div>
        <div class="summary-item"><span>Charges + VAT</span><strong>{{ taka($summary['fees'] + $summary['vat']) }}</strong></div>
        <div class="summary-item"><span>Net</span><strong>{{ taka($summary['net']) }}</strong></div>
    </section>

    <table>
        <thead>
            <tr>
                <th>Date</th>
                <th>Transaction</th>
                <th>Account</th>
                <th class="amount">Amount</th>
                <th class="amount">Charge</th>
                <th class="amount">VAT</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($transactions as $txn)
                <tr>
                    <td>{{ $txn->txn_date->format('d M Y') }}</td>
                    <td>
                        <div class="title">{{ $txn->title }}</div>
                        <div class="detail">
                            {{ $txn->typeLabel() }}
                            @if ($txn->category) · {{ $txn->category->fullName() }} @endif
                            @if ($txn->person) · {{ $txn->person->name }} @endif
                            @if ($txn->note) · {{ $txn->note }} @endif
                        </div>
                    </td>
                    <td>
                        {{ $txn->account?->name ?? '—' }}
                        @if ($txn->toAccount) → {{ $txn->toAccount->name }} @endif
                    </td>
                    <td class="amount">{{ taka($txn->amount) }}</td>
                    <td class="amount">{{ (float) $txn->fee > 0 ? taka($txn->fee) : '—' }}</td>
                    <td class="amount">{{ (float) $txn->vat > 0 ? taka($txn->vat) : '—' }}</td>
                </tr>
            @empty
                <tr><td class="empty" colspan="6">No transactions match these filters.</td></tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
