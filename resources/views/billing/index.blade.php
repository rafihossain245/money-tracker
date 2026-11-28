@extends('layout.app')

@section('meta-information')
    <title>Subscription</title>
@endsection

@section('main-content')
    @php
        $input = 'w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-emerald-500 focus:ring-2 focus:ring-emerald-100 focus:outline-none';
        $label = 'block text-xs font-semibold text-gray-700 mb-1';
        $ends = $user->accessEndsAt();
        $tones = ['pending' => 'bg-amber-50 text-amber-800', 'approved' => 'bg-emerald-50 text-emerald-800', 'rejected' => 'bg-rose-50 text-rose-800'];
    @endphp

    <div class="max-w-3xl space-y-4">
        <div>
            <h1 class="text-xl font-bold text-gray-900">Subscription</h1>
            <p class="text-sm text-gray-600">
                @if (! $ends)
                    Your access does not expire.
                @elseif ($ends->isFuture())
                    {{ $user->subscription_ends_at?->isFuture() ? 'Subscribed' : 'Free trial' }} until <strong>{{ $ends->format('d M Y') }}</strong>.
                @else
                    Ended on <strong>{{ $ends->format('d M Y') }}</strong>.
                @endif
            </p>
        </div>

        @if (! $plans || ! $methods)
            <x-money.card>
                <p class="text-sm text-gray-600">Payment details are not set up yet. Please check back soon.</p>
            </x-money.card>
        @else
            <x-money.card title="১. টাকা পাঠান">
                <dl class="space-y-1 text-sm">
                    @foreach ($plans as $plan)
                        <div class="flex justify-between gap-3"><dt>{{ $plan['label'] }}</dt><dd class="font-bold">{{ taka($plan['price']) }}</dd></div>
                    @endforeach
                </dl>
                <dl class="mt-3 space-y-1 border-t border-gray-100 pt-3 text-sm">
                    @foreach ($methods as $method)
                        <div class="flex justify-between gap-3"><dt>{{ $method['label'] }}</dt><dd class="break-all font-semibold">{{ $method['account'] }}</dd></div>
                    @endforeach
                </dl>
            </x-money.card>

            <x-money.card title="২. তথ্য জমা দিন">
                <form method="POST" action="{{ route('billing.store') }}" enctype="multipart/form-data" class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    @csrf
                    @if ($errors->any())
                        <p role="alert" class="text-sm text-rose-700 sm:col-span-2">{{ $errors->first() }}</p>
                    @endif
                    <div>
                        <label for="plan" class="{{ $label }}">Plan</label>
                        <select id="plan" name="plan" required class="{{ $input }}">
                            @foreach ($plans as $key => $plan)
                                <option value="{{ $key }}" @selected(old('plan') === $key)>{{ $plan['label'] }} — {{ taka($plan['price']) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="method" class="{{ $label }}">Paid with</label>
                        <select id="method" name="method" required class="{{ $input }}">
                            @foreach ($methods as $key => $method)
                                <option value="{{ $key }}" @selected(old('method') === $key)>{{ $method['label'] }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="sender" class="{{ $label }}">Sender number / account</label>
                        <input id="sender" name="sender" required maxlength="60" value="{{ old('sender') }}" class="{{ $input }}">
                    </div>
                    <div>
                        <label for="trx_id" class="{{ $label }}">Transaction ID</label>
                        <input id="trx_id" name="trx_id" required maxlength="60" value="{{ old('trx_id') }}" class="{{ $input }}">
                    </div>
                    <div class="sm:col-span-2">
                        <label for="screenshot" class="{{ $label }}">Screenshot (optional)</label>
                        <input id="screenshot" type="file" name="screenshot" accept=".jpg,.jpeg,.png,.webp" class="w-full text-sm text-gray-700">
                    </div>
                    <div class="sm:col-span-2">
                        <button type="submit" class="rounded-lg bg-emerald-700 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-800">Submit</button>
                    </div>
                </form>
            </x-money.card>
        @endif

        <x-money.card title="Payment history" :padded="false">
            @forelse ($payments as $payment)
                <div class="flex flex-wrap items-center gap-3 border-b border-gray-100 px-5 py-3 last:border-0">
                    <div class="min-w-0 flex-1">
                        <p class="text-sm font-semibold text-gray-900">{{ ucfirst($payment->plan) }} · {{ taka($payment->amount) }}</p>
                        <p class="break-all text-xs text-gray-600">{{ $payment->created_at->format('d M Y') }} · {{ $payment->method }} · {{ $payment->trx_id }}</p>
                        @if ($payment->admin_note)
                            <p class="text-xs text-rose-700">{{ $payment->admin_note }}</p>
                        @endif
                    </div>
                    <span class="rounded-full px-2 py-0.5 text-xs font-bold {{ $tones[$payment->status] }}">{{ ucfirst($payment->status) }}</span>
                </div>
            @empty
                <p class="px-5 py-4 text-sm text-gray-600">No payments yet.</p>
            @endforelse
        </x-money.card>
    </div>
@endsection
