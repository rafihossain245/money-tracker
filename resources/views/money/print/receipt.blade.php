@extends('money.print.layout')

@php
    $number = 'MT-' . str_pad((string) $txn->id, 6, '0', STR_PAD_LEFT);
    // Which way the money ran decides who signs as what.
    $partyLabel = in_array($txn->type, ['borrow', 'collect'], true) ? 'Received from' : 'Paid to';
@endphp

@section('title', 'Receipt ' . $number)
@section('heading', $txn->person ? 'Money Receipt' : 'Voucher')
@section('subheading', $number)

@section('toolbar')
    <a href="{{ route('money.transactions.edit', $txn) }}">&larr; Back to entry</a>
@endsection

@section('content')
    <div class="meta">
        <div><h2>Date</h2><div class="strong">{{ $txn->txn_date->format('d M Y') }}</div></div>
        <div class="num"><h2>Type</h2><div class="strong">{{ $txn->typeLabel() }}</div></div>
    </div>

    <table>
        <tbody>
            @if ($txn->person)
                <tr><th>{{ $partyLabel }}</th><td class="strong">{{ $txn->person->name }}@if ($txn->person->phone) · {{ $txn->person->phone }}@endif</td></tr>
            @endif
            <tr><th>Description</th><td>{{ $txn->title }}</td></tr>
            @if ($txn->category)
                <tr><th>Category</th><td>{{ $txn->category->fullName() }}</td></tr>
            @endif
            <tr>
                <th>{{ $txn->isTransfer() ? 'From → To' : 'Account' }}</th>
                <td>{{ $txn->account?->name }}@if ($txn->isTransfer()) → {{ $txn->toAccount?->name }}@endif</td>
            </tr>
            @if ($txn->due_date)
                <tr><th>Return by</th><td>{{ $txn->due_date->format('d M Y') }}</td></tr>
            @endif
            @if ($txn->reference)
                <tr><th>Reference</th><td>{{ $txn->reference }}</td></tr>
            @endif
            @if ($txn->note)
                <tr><th>Note</th><td>{{ $txn->note }}</td></tr>
            @endif
            <tr><th>Amount</th><td class="strong">৳{{ bd_number($txn->amount, 2) }}</td></tr>
            @if ((float) $txn->fee > 0)
                <tr><th>Charge</th><td>৳{{ bd_number($txn->fee, 2) }}</td></tr>
            @endif
            @if ((float) $txn->vat > 0)
                <tr><th>VAT</th><td>৳{{ bd_number($txn->vat, 2) }}</td></tr>
            @endif
        </tbody>
    </table>

    <div class="words"><strong>Amount in words:</strong> {{ taka_in_words($txn->amount) }}</div>

    <div class="signatures">
        <div>{{ $partyLabel === 'Received from' ? 'Paid by' : 'Received by' }}</div>
        <div>Authorised signature</div>
    </div>
@endsection
