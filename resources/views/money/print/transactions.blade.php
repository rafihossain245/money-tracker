@extends('money.print.layout')

@php $period = $from->format('d M Y') . ' to ' . $to->format('d M Y'); @endphp

@section('title', 'Transactions · ' . $period)
@section('heading', 'Transactions')
@section('subheading', $period)

@section('toolbar')
    <a href="{{ route('money.transactions.index', request()->query()) }}">&larr; Back to transactions</a>
@endsection

@section('content')
    <p class="muted">
        {{ number_format($summary['entries']) }} {{ \Illuminate\Support\Str::plural('entry', $summary['entries']) }}
        @if (!empty($filters['q'])) · Search: “{{ $filters['q'] }}” @endif
    </p>

    <div class="summary">
        <div><span>Income</span><strong>{{ bd_number($summary['income'], 2) }}</strong></div>
        <div><span>Expense</span><strong>{{ bd_number($summary['expense'], 2) }}</strong></div>
        <div><span>Lent out</span><strong>{{ bd_number($summary['lent'], 2) }}</strong></div>
        <div><span>Charges + VAT</span><strong>{{ bd_number($summary['fees'] + $summary['vat'], 2) }}</strong></div>
        <div><span>Net</span><strong>{{ bd_number($summary['net'], 2) }}</strong></div>
    </div>

    <div class="scroll">
        <table>
            <thead>
                <tr><th>Date</th><th>Transaction</th><th>Account</th><th class="num">Amount</th><th class="num">Charge</th><th class="num">VAT</th></tr>
            </thead>
            <tbody>
                @forelse ($transactions as $txn)
                    <tr>
                        <td class="nowrap">{{ $txn->txn_date->format('d M Y') }}</td>
                        <td>
                            <div class="strong">{{ $txn->title }}</div>
                            <div class="detail">{{ collect([$txn->typeLabel(), $txn->category?->fullName(), $txn->person?->name, $txn->note])->filter()->implode(' · ') }}</div>
                        </td>
                        <td>{{ $txn->account?->name ?? '—' }}@if ($txn->toAccount) → {{ $txn->toAccount->name }}@endif</td>
                        <td class="num">{{ bd_number($txn->amount, 2) }}</td>
                        <td class="num">{{ (float) $txn->fee > 0 ? bd_number($txn->fee, 2) : '—' }}</td>
                        <td class="num">{{ (float) $txn->vat > 0 ? bd_number($txn->vat, 2) : '—' }}</td>
                    </tr>
                @empty
                    <tr><td class="empty" colspan="6">No transactions match these filters.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection
