@extends('money.print.layout')

@php
    // The same rule as the screen: a transfer moves nothing in or out, but its
    // charge and VAT do leave.
    $lines = $entries->map(fn ($txn) => [
        'txn' => $txn,
        'in' => $txn->isMoneyIn() ? (float) $txn->amount : 0.0,
        'out' => ($txn->isMoneyOut() ? (float) $txn->amount : 0.0) + (float) $txn->fee + (float) $txn->vat,
    ]);
    $in = $lines->sum('in');
    $out = $lines->sum('out');
@endphp

@section('title', 'Day Sheet — ' . $day->format('d M Y'))
@section('heading', 'Day Sheet')
@section('subheading', $day->format('l, d F Y'))

@section('toolbar')
    <a href="{{ route('money.day', ['date' => $day->toDateString()]) }}">&larr; Back to day sheet</a>
@endsection

@section('content')
    <div class="summary">
        <div><span>Money in</span><strong>{{ bd_number($in, 2) }}</strong></div>
        <div><span>Money out</span><strong>{{ bd_number($out, 2) }}</strong></div>
        <div><span>Day net</span><strong>{{ bd_number($in - $out, 2) }}</strong></div>
        <div><span>Balance after this day</span><strong>{{ bd_number($closingBalance, 2) }}</strong></div>
    </div>

    <div class="scroll">
        <table>
            <thead>
                <tr><th>#</th><th>Particulars</th><th>Account</th><th class="num">In</th><th class="num">Out</th></tr>
            </thead>
            <tbody>
                @forelse ($lines as $line)
                    @php $txn = $line['txn']; @endphp
                    <tr>
                        <td>{{ $loop->iteration }}</td>
                        <td>
                            {{ $txn->title }}
                            <div class="detail">{{ collect([
                                $txn->shortTypeLabel(),
                                $txn->isTransfer() ? '৳' . bd_number($txn->amount, 2) . ' moved' : null,
                                $txn->category?->fullName(),
                                $txn->person?->name,
                                $txn->note,
                            ])->filter()->implode(' · ') }}</div>
                        </td>
                        <td>{{ $txn->account?->name }}@if ($txn->isTransfer()) → {{ $txn->toAccount?->name }}@endif</td>
                        <td class="num">{{ $line['in'] > 0 ? bd_number($line['in'], 2) : '' }}</td>
                        <td class="num">{{ $line['out'] > 0 ? bd_number($line['out'], 2) : '' }}</td>
                    </tr>
                @empty
                    <tr><td class="empty" colspan="5">Nothing written for this day.</td></tr>
                @endforelse
            </tbody>
            <tfoot>
                <tr><td colspan="3">Total</td><td class="num">{{ bd_number($in, 2) }}</td><td class="num">{{ bd_number($out, 2) }}</td></tr>
            </tfoot>
        </table>
    </div>
@endsection
