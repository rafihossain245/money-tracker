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
            <h2>Account details</h2>
            <div class="strong">{{ $account->name }}</div>
            <div class="muted">{{ $account->typeLabel() }}</div>
        </div>
        <table class="meta-table">
            @if ($account->account_number)<tr><td>Account no.</td><td>{{ $account->account_number }}</td></tr>@endif
            <tr><td>Period</td><td>{{ $period }}</td></tr>
            <tr><td>Generated</td><td>{{ now()->format('d M Y') }}</td></tr>
            <tr><td>Printed by</td><td>{{ auth()->user()->name }}</td></tr>
        </table>
    </div>

    <div class="summary">
        <div><span>{{ $from ? 'Brought forward' : 'Opening balance' }}</span><strong>৳{{ bd_number($brought, 2) }}</strong></div>
        <div><span>Total debit (in)</span><strong>৳{{ bd_number($in, 2) }}</strong></div>
        <div><span>Total credit (out)</span><strong>৳{{ bd_number($out, 2) }}</strong></div>
        <div class="is-closing"><span>Closing balance</span><strong>৳{{ bd_number($closing, 2) }}</strong></div>
    </div>

    <div class="scroll">
        <table class="ledger">
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Particulars</th>
                    <th>Ref</th>
                    <th class="num">Debit (in)</th>
                    <th class="num">Credit (out)</th>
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
                        <td class="num">{{ $row['delta'] > 0 ? bd_number($row['delta'], 2) : '' }}</td>
                        <td class="num">{{ $row['delta'] < 0 ? bd_number(abs($row['delta']), 2) : '' }}</td>
                        <td class="num">{{ bd_number($row['balance'], 2) }}</td>
                    </tr>
                @empty
                    <tr><td class="empty" colspan="6">No transactions in this period.</td></tr>
                @endforelse
            </tbody>
            <tfoot>
                <tr>
                    <td colspan="3">Total · {{ $rows->count() }} {{ \Illuminate\Support\Str::plural('entry', $rows->count()) }}</td>
                    <td class="num">{{ bd_number($in, 2) }}</td>
                    <td class="num">{{ bd_number($out, 2) }}</td>
                    <td class="num">{{ bd_number($closing, 2) }}</td>
                </tr>
            </tfoot>
        </table>
    </div>

    <div class="bottom">
        <div>
            <div class="band">Closing balance in words</div>
            <div>{{ taka_in_words($closing) }}</div>
            <div class="note">Please check this statement against your own records. If an entry looks wrong, correct it in the app and print again.</div>
        </div>
        <div>
            <div class="band">Summary</div>
            <table class="totals">
                <tr><td>{{ $from ? 'Brought forward' : 'Opening balance' }}</td><td class="num">৳{{ bd_number($brought, 2) }}</td></tr>
                <tr><td>Total debit (in)</td><td class="num">৳{{ bd_number($in, 2) }}</td></tr>
                <tr><td>Total credit (out)</td><td class="num">৳{{ bd_number($out, 2) }}</td></tr>
                <tr><td>Closing balance</td><td class="num">৳{{ bd_number($closing, 2) }}</td></tr>
            </table>
        </div>
    </div>

    <div class="sign"><div>Authorised signature<span>For {{ auth()->user()->name }}</span></div></div>
@endsection
