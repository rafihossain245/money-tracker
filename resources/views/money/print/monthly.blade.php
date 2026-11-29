@extends('money.print.layout')

@section('title', 'Monthly Report — ' . $month->format('F Y'))
@section('heading', 'Monthly Report')
@section('subheading', $month->format('F Y'))

@section('toolbar')
    <a href="{{ route('money.reports.monthly', ['month' => $month->format('Y-m')]) }}">&larr; Back to report</a>
@endsection

@section('content')
    <div class="summary">
        <div><span>আয়</span><strong>{{ bd_number($summary['income'], 2) }}</strong></div>
        <div><span>খরচ</span><strong>{{ bd_number($summary['expense'], 2) }}</strong></div>
        <div><span>চার্জ ও ভ্যাট</span><strong>{{ bd_number($summary['fees'] + $summary['vat'], 2) }}</strong></div>
        <div><span>আয় থেকে অবশিষ্ট</span><strong>{{ bd_number($summary['net'], 2) }}</strong></div>
    </div>
    <div class="summary">
        <div><span>ধার দিলাম</span><strong>{{ bd_number($summary['lent'], 2) }}</strong></div>
        <div><span>ধার ফেরত পেলাম</span><strong>{{ bd_number($summary['collected'], 2) }}</strong></div>
        <div><span>ধার নিলাম</span><strong>{{ bd_number($summary['borrowed'], 2) }}</strong></div>
        <div><span>ধার শোধ করলাম</span><strong>{{ bd_number($summary['repaid'], 2) }}</strong></div>
    </div>

    @foreach (['Expenses by category' => [$expenseByCategory, $summary['expense']], 'Income by source' => [$incomeByCategory, $summary['income']]] as $heading => [$items, $total])
        <h3>{{ $heading }}</h3>
        <table>
            <thead><tr><th>Category</th><th class="num">Entries</th><th class="num">Amount</th><th class="num">Share</th></tr></thead>
            <tbody>
                @forelse ($items as $item)
                    <tr>
                        <td>{{ $item->name }}</td>
                        <td class="num">{{ $item->entries }}</td>
                        <td class="num">{{ bd_number($item->total, 2) }}</td>
                        <td class="num">{{ $total > 0 ? round($item->total / $total * 100) : 0 }}%</td>
                    </tr>
                @empty
                    <tr><td class="empty" colspan="4">Nothing recorded.</td></tr>
                @endforelse
            </tbody>
        </table>
    @endforeach

    <h3>Movement by account</h3>
    <table>
        <thead><tr><th>Account</th><th class="num">In</th><th class="num">Out</th><th class="num">Balance now</th></tr></thead>
        <tbody>
            @forelse ($accountMovement as $account)
                <tr>
                    <td>{{ $account->name }}</td>
                    <td class="num">{{ bd_number($account->moved_in, 2) }}</td>
                    <td class="num">{{ bd_number($account->moved_out, 2) }}</td>
                    <td class="num">{{ bd_number($account->current_balance, 2) }}</td>
                </tr>
            @empty
                <tr><td class="empty" colspan="4">No accounts to report on.</td></tr>
            @endforelse
        </tbody>
    </table>
@endsection
