@extends('layout.app')

@section('meta-information')
    <title>Payments</title>
@endsection

@section('main-content')
    <h1 class="mb-4 text-xl font-bold text-gray-900">Subscription payments</h1>

    <x-money.card :padded="false">
        @forelse ($payments as $payment)
            <div class="flex flex-wrap items-center gap-3 border-b border-gray-100 px-5 py-3 last:border-0">
                <div class="min-w-0 flex-1">
                    <p class="text-sm font-semibold text-gray-900">{{ $payment->user?->name ?? 'Deleted user' }} · {{ ucfirst($payment->plan) }} · {{ taka($payment->amount) }}</p>
                    <p class="break-all text-xs text-gray-600">
                        {{ $payment->user?->email }} · {{ $payment->created_at->format('d M Y, g:i A') }} · {{ $payment->method }} from {{ $payment->sender }} · TrxID <strong>{{ $payment->trx_id }}</strong>
                        @if ($payment->screenshot)
                            · <a href="{{ route('billing.screenshot', $payment) }}" target="_blank" rel="noopener" class="font-semibold text-emerald-800 underline">Screenshot</a>
                        @endif
                    </p>
                </div>

                @if ($payment->status === 'pending')
                    <form method="POST" action="{{ route('admin.payments.approve', $payment) }}" onsubmit="this.querySelector('button').disabled = true">
                        @csrf
                        <button type="submit" class="rounded-lg bg-emerald-700 px-3 py-2 text-xs font-semibold text-white hover:bg-emerald-800">Approve</button>
                    </form>
                    <form method="POST" action="{{ route('admin.payments.reject', $payment) }}" class="flex gap-2">
                        @csrf
                        <input name="admin_note" maxlength="255" placeholder="Reason" aria-label="Reason for rejecting" class="w-32 rounded-lg border border-gray-300 px-2 py-1.5 text-xs">
                        <button type="submit" class="rounded-lg border border-rose-300 px-3 py-2 text-xs font-semibold text-rose-700 hover:bg-rose-50">Reject</button>
                    </form>
                @else
                    <span class="text-xs font-bold {{ $payment->status === 'approved' ? 'text-emerald-800' : 'text-rose-700' }}">{{ ucfirst($payment->status) }}</span>
                @endif
            </div>
        @empty
            <p class="px-5 py-4 text-sm text-gray-600">No payments yet.</p>
        @endforelse
    </x-money.card>

    <div class="mt-4">{{ $payments->links() }}</div>
@endsection
