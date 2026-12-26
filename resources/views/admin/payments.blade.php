@extends('layout.app')

@section('meta-information')
    <title>Payments</title>
@endsection

@section('main-content')
    @php
        $chips = [null => ['সব', $counts->sum()]];
        foreach (['pending' => 'Waiting', 'approved' => 'Approved', 'rejected' => 'Rejected'] as $status => $name) {
            $chips[$status] = [$name, $counts->get($status, 0)];
        }
    @endphp

    <div x-data="{ rejecting: false }">
        <x-money.hero title="Subscription payments" subtitle="টাকা এসেছে কিনা মিলিয়ে তারপর Approve করুন">
            <x-slot:actions>
                <p class="text-sm text-slate-600">এ পর্যন্ত মোট এসেছে <span class="figure ml-1 text-lg font-bold text-emerald-700">{{ taka($received) }}</span></p>
            </x-slot:actions>
        </x-money.hero>

        <nav aria-label="Payment status" class="scroll-x mb-3">
            @foreach ($chips as $status => [$name, $count])
                @php $on = (string) $show === (string) $status; @endphp
                <a href="{{ route('admin.payments', array_filter(['show' => $status])) }}" @if ($on) aria-current="true" @endif class="chip min-h-11 {{ $on ? 'chip-on' : '' }}">{{ $name }} <span class="tabular-nums opacity-70">{{ $count }}</span></a>
            @endforeach
        </nav>

        <div class="surface overflow-hidden">
            @if ($payments->isEmpty())
                <x-money.empty icon="fa-receipt" :title="$show ? 'এই তালিকায় কোনো payment নেই' : 'এখনো কোনো payment আসেনি'" />
            @else
                <ul class="divide-y divide-gray-100">
                    @foreach ($payments as $payment)
                        @include('admin._payment-row')
                    @endforeach
                </ul>
            @endif
        </div>

        <div class="mt-4">{{ $payments->links() }}</div>

        @include('admin._reject-dialog')
    </div>
@endsection
