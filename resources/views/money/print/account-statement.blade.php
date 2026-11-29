@extends('money.print.layout')

@php $period = ($from ? $from->format('d M Y') : 'Beginning') . ' to ' . $to->format('d M Y'); @endphp

@section('title', 'Statement — ' . $account->name . ' — ' . $period)
@section('heading', 'Account Statement')
@section('subheading', $period)

@section('toolbar')
    @include('money.print._period')
@endsection

@section('content')
    <div class="meta">
        <div>
            <h2>Account</h2>
            <div class="strong">{{ $account->name }}</div>
            <div class="muted">{{ $account->typeLabel() }}@if ($account->account_number) · {{ $account->account_number }}@endif</div>
        </div>
        <div class="num">
            <h2>Currency</h2>
            <div>BDT (৳)</div>
        </div>
    </div>

    <div class="summary">
        <div><span>{{ $from ? 'Brought forward' : 'Opening balance' }}</span><strong>{{ bd_number($brought, 2) }}</strong></div>
        <div><span>Total deposit</span><strong>{{ bd_number($in, 2) }}</strong></div>
        <div><span>Total withdrawal</span><strong>{{ bd_number($out, 2) }}</strong></div>
        <div><span>Closing balance</span><strong>{{ bd_number($closing, 2) }}</strong></div>
    </div>

    <div class="scroll">
        <table>
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Particulars</th>
                    <th>Ref</th>
                    <th class="num">Withdrawal</th>
                    <th class="num">Deposit</th>
                    <th class="num">Balance</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td class="nowrap">{{ $from?->format('d M Y') }}</td>
                    <td class="strong" colspan="4">{{ $from ? 'Balance brought forward' : 'Opening balance' }}</td>
                    <td class="num strong">{{ bd_number($brought, 2) }}</td>
                </tr>
                @forelse ($rows as $row)
                    @php
                        $txn = $row['txn'];
                        // Charges belong to the side the money left from.
                        $source = (int) $txn->account_id === $account->id;
                        $detail = collect([
                            $txn->shortTypeLabel(),
                            $txn->category?->fullName(),
                            $txn->person?->name,
                            $txn->isTransfer() ? ($source ? 'to ' . $txn->toAccount?->name : 'from ' . $txn->account?->name) : null,
                            $source && (float) $txn->fee > 0 ? 'charge ' . bd_number($txn->fee, 2) : null,
                            $source && (float) $txn->vat > 0 ? 'VAT ' . bd_number($txn->vat, 2) : null,
                        ])->filter()->implode(' · ');
                    @endphp
                    <tr>
                        <td class="nowrap">{{ $txn->txn_date->format('d M Y') }}</td>
                        <td>{{ $txn->title }}<div class="detail">{{ $detail }}</div></td>
                        <td>{{ $txn->reference }}</td>
                        <td class="num">{{ $row['delta'] < 0 ? bd_number(abs($row['delta']), 2) : '' }}</td>
                        <td class="num">{{ $row['delta'] > 0 ? bd_number($row['delta'], 2) : '' }}</td>
                        <td class="num">{{ bd_number($row['balance'], 2) }}</td>
                    </tr>
                @empty
                    <tr><td class="empty" colspan="6">No transactions in this period.</td></tr>
                @endforelse
            </tbody>
            <tfoot>
                <tr>
                    <td colspan="3">Total · {{ $rows->count() }} {{ \Illuminate\Support\Str::plural('entry', $rows->count()) }}</td>
                    <td class="num">{{ bd_number($out, 2) }}</td>
                    <td class="num">{{ bd_number($in, 2) }}</td>
                    <td class="num">{{ bd_number($closing, 2) }}</td>
                </tr>
            </tfoot>
        </table>
    </div>

    <div class="words"><strong>Closing balance in words:</strong> {{ taka_in_words($closing) }}</div>
@endsection
