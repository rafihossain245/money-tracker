@extends('money.print.layout')

@php
    $period = ($from ? $from->format('d M Y') : 'Beginning') . ' to ' . $to->format('d M Y');
    // Positive: they owe me. Negative: I owe them.
    $side = fn (float $amount) => abs($amount) < 0.01 ? '' : ($amount > 0 ? 'পাবো' : 'দিবো');
@endphp

@section('title', 'Statement — ' . $person->name . ' — ' . $period)
@section('heading', 'দেনা-পাওনা Statement')
@section('subheading', $period)

@section('toolbar')
    @include('money.print._period')
@endsection

@section('content')
    <div class="meta">
        <div>
            <h2>Statement for</h2>
            <div class="strong">{{ $person->name }}</div>
            <div class="muted">{{ collect([$person->relation, $person->phone])->filter()->implode(' · ') }}</div>
        </div>
    </div>

    <div class="summary">
        <div><span>Brought forward</span><strong>{{ bd_number(abs($brought), 2) }} {{ $side($brought) }}</strong></div>
        <div><span>আমি দিয়েছি</span><strong>{{ bd_number($in, 2) }}</strong></div>
        <div><span>আমি নিয়েছি</span><strong>{{ bd_number($out, 2) }}</strong></div>
        <div class="is-closing"><span>Closing</span><strong>{{ abs($closing) < 0.01 ? 'Settled' : bd_number(abs($closing), 2) . ' ' . $side($closing) }}</strong></div>
    </div>

    <div class="scroll">
        <table class="ledger">
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Particulars</th>
                    <th class="num">আমি দিয়েছি</th>
                    <th class="num">আমি নিয়েছি</th>
                    <th class="num">Balance</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td class="nowrap">{{ $from?->format('d M Y') }}</td>
                    <td class="strong" colspan="3">{{ $from ? 'Balance brought forward' : 'Opening balance' }}</td>
                    <td class="num strong">{{ bd_number(abs($brought), 2) }} {{ $side($brought) }}</td>
                </tr>
                @forelse ($rows as $row)
                    @php $txn = $row['txn']; @endphp
                    <tr>
                        <td class="nowrap">{{ $txn->txn_date->format('d M Y') }}</td>
                        <td>
                            {{ $txn->title }}
                            <div class="detail">{{ collect([$txn->shortTypeLabel(), $txn->account?->name, $txn->reference])->filter()->implode(' · ') }}</div>
                        </td>
                        <td class="num">{{ $row['delta'] > 0 ? bd_number($row['delta'], 2) : '' }}</td>
                        <td class="num">{{ $row['delta'] < 0 ? bd_number(abs($row['delta']), 2) : '' }}</td>
                        <td class="num">{{ bd_number(abs($row['balance']), 2) }} {{ $side($row['balance']) }}</td>
                    </tr>
                @empty
                    <tr><td class="empty" colspan="5">Nothing recorded in this period.</td></tr>
                @endforelse
            </tbody>
            <tfoot>
                <tr>
                    <td colspan="2">Total</td>
                    <td class="num">{{ bd_number($in, 2) }}</td>
                    <td class="num">{{ bd_number($out, 2) }}</td>
                    <td class="num">{{ bd_number(abs($closing), 2) }} {{ $side($closing) }}</td>
                </tr>
            </tfoot>
        </table>
    </div>

    <div class="words"><strong>Closing amount in words:</strong> {{ taka_in_words(abs($closing)) }}</div>

    <div class="signatures">
        <div>{{ $person->name }}</div>
        <div>{{ auth()->user()->name }}</div>
    </div>
@endsection
