@extends('layout.app')

@section('meta-information')
    <title>Payments</title>
@endsection

@section('main-content')
    @php $tones = ['approved' => 'bg-slate-900 text-white', 'rejected' => 'bg-gray-100 text-slate-600']; @endphp

    <x-money.hero title="Subscription payments" subtitle="টাকা এসেছে কিনা মিলিয়ে তারপর Approve করুন" icon="fa-receipt" color="brand"
        :stats="[
            ['Waiting', $waiting, 'accent'],
            ['Approved', $approved, 'plain'],
            ['Received', taka($received), 'plain'],
            ['All requests', $payments->total(), 'plain'],
        ]" />

    <x-money.card :padded="false">
        @forelse ($payments as $payment)
            <div class="flex flex-wrap items-center gap-3 border-b border-gray-100 px-4 py-3.5 last:border-0 sm:px-5 {{ $payment->status === 'pending' ? 'border-l-4 border-l-amber-500' : '' }}">
                <div class="min-w-0 flex-1 basis-64">
                    <p class="text-sm font-semibold text-slate-900">{{ $payment->user?->name ?? 'Deleted user' }} · {{ ucfirst($payment->plan) }} · {{ taka($payment->amount) }}</p>
                    <p class="break-all text-xs text-slate-600">
                        {{ $payment->user?->email }} · {{ $payment->created_at->format('d M Y, g:i A') }} · {{ $payment->method }} from {{ $payment->sender }} · TrxID <strong>{{ $payment->trx_id }}</strong>
                        @if ($payment->screenshot)
                            · <a href="{{ route('billing.screenshot', $payment) }}" target="_blank" rel="noopener" class="font-semibold text-brand-700 underline">Screenshot</a>
                        @endif
                    </p>
                </div>

                @if ($payment->status === 'pending')
                    <form method="POST" action="{{ route('admin.payments.approve', $payment) }}" onsubmit="this.querySelector('button').disabled = true">
                        @csrf
                        <button type="submit" class="rounded-lg bg-brand-700 px-4 py-2 text-xs font-semibold text-white hover:bg-brand-800">Approve</button>
                    </form>
                    <form method="POST" action="{{ route('admin.payments.reject', $payment) }}" class="flex gap-2">
                        @csrf
                        <input name="admin_note" maxlength="255" placeholder="Reason" aria-label="Reason for rejecting" class="w-32 rounded-lg border border-gray-300 px-2 py-1.5 text-xs">
                        <button type="submit" class="rounded-lg border border-gray-300 px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-gray-100">Reject</button>
                    </form>
                @else
                    <span class="rounded-full px-2.5 py-0.5 text-xs font-bold {{ $tones[$payment->status] ?? '' }}">{{ ucfirst($payment->status) }}</span>
                @endif
            </div>
        @empty
            <x-money.empty icon="fa-receipt" title="No payments yet" />
        @endforelse
    </x-money.card>

    <div class="mt-4">{{ $payments->links() }}</div>
@endsection
