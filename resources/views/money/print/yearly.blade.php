@extends('money.print.layout')

@section('title', 'Yearly Report — ' . $year)
@section('heading', 'Yearly Report')
@section('subheading', 'January to December ' . $year)

@section('toolbar')
    <a href="{{ route('money.reports.yearly', ['year' => $year]) }}">&larr; Back to report</a>
@endsection

@section('content')
    <div class="summary">
        <div><span>আয়</span><strong>{{ bd_number($summary['income'], 2) }}</strong></div>
        <div><span>খরচ</span><strong>{{ bd_number($summary['expense'], 2) }}</strong></div>
        <div><span>চার্জ ও ভ্যাট</span><strong>{{ bd_number($summary['fees'] + $summary['vat'], 2) }}</strong></div>
        <div><span>আয় থেকে অবশিষ্ট</span><strong>{{ bd_number($summary['net'], 2) }}</strong></div>
    </div>

    <h3>মাস ধরে</h3>
    <table>
        <thead><tr><th>Month</th><th class="num">আয়</th><th class="num">খরচ</th><th class="num">চার্জ</th><th class="num">অবশিষ্ট</th></tr></thead>
        <tbody>
            @foreach ($months as $row)
                <tr>
                    <td>{{ $row['label'] }}</td>
                    <td class="num">{{ bd_number($row['income'], 2) }}</td>
                    <td class="num">{{ bd_number($row['expense'], 2) }}</td>
                    <td class="num">{{ bd_number($row['charges'], 2) }}</td>
                    <td class="num">{{ bd_number($row['net'], 2) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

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
@endsection
