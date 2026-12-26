@extends('layout.app')

@section('meta-information')
    <title>Subscription</title>
@endsection

@section('main-content')
    @php
        $input = 'w-full rounded-lg border border-gray-300 px-3 py-2.5 text-sm focus:border-brand-500 focus:ring-2 focus:ring-brand-100 focus:outline-none';
        $label = 'block text-xs font-semibold text-slate-700 mb-1';
        $ends = $user->accessEndsAt();
        $tones = ['pending' => 'bg-amber-50 text-amber-800', 'approved' => 'bg-slate-900 text-white', 'rejected' => 'bg-gray-100 text-slate-600'];
        $heading = match (true) {
            ! $ends => 'No expiry',
            $ends->isPast() => 'Access ended',
            default => $user->subscription_ends_at?->isFuture() ? 'Subscribed' : 'Free trial',
        };
        $sentence = match (true) {
            ! $ends => 'Your access does not expire.',
            $ends->isPast() => 'Ended on ' . $ends->format('d M Y') . '. দেখা আর print চলবে, নতুন entry হবে না।',
            default => 'Until ' . $ends->format('d M Y'),
        };
    @endphp

    <x-money.hero :title="$heading" :subtitle="$sentence" icon="fa-credit-card" color="brand">
        @if ($ends && $ends->isFuture())
            <x-slot:meta>
                @if ($left = $user->accessDaysLeft())
                    <p class="text-sm text-slate-600"><span class="figure text-2xl font-bold text-slate-900">{{ $left }}</span> দিন বাকি</p>
                @else
                    <p class="text-2xl font-bold text-slate-900">আজই শেষ দিন</p>
                @endif
            </x-slot:meta>
        @endif
    </x-money.hero>

    @if (! $plans || ! $methods)
        <x-money.card>
            <p class="text-sm text-slate-600">Payment details are not set up yet. Please check back soon.</p>
        </x-money.card>
    @else
        <div class="grid grid-cols-1 items-start gap-4 lg:grid-cols-2">
            <x-money.card title="১. টাকা পাঠান">
                <div class="grid grid-cols-2 gap-3">
                    @foreach ($plans as $plan)
                        <div class="rounded-xl border border-gray-200 p-4">
                            <p class="text-xs font-semibold text-slate-500">{{ $plan['label'] }}</p>
                            <p class="text-2xl font-bold tabular-nums text-slate-900">{{ taka($plan['price']) }}</p>
                        </div>
                    @endforeach
                </div>
                <dl class="mt-4 divide-y divide-gray-100 text-sm">
                    @foreach ($methods as $method)
                        <div class="flex justify-between gap-3 py-2"><dt class="text-slate-600">{{ $method['label'] }}</dt><dd class="select-all break-all font-bold text-slate-900">{{ $method['account'] }}</dd></div>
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
                        <input id="screenshot" type="file" name="screenshot" accept=".jpg,.jpeg,.png,.webp" class="w-full text-sm text-slate-700">
                    </div>
                    <div class="sm:col-span-2">
                        <button type="submit" class="rounded-lg bg-brand-700 px-5 py-2.5 text-sm font-semibold text-white hover:bg-brand-800">Submit</button>
                    </div>
                </form>
            </x-money.card>
        </div>
    @endif

    <x-money.card title="Payment history" :padded="false" class="mt-4">
        @forelse ($payments as $payment)
            <div class="flex flex-wrap items-center gap-3 border-b border-gray-100 px-4 py-3 last:border-0 sm:px-5">
                <div class="min-w-0 flex-1">
                    <p class="text-sm font-semibold text-slate-900">{{ ucfirst($payment->plan) }} · {{ taka($payment->amount) }}</p>
                    <p class="break-all text-xs text-slate-600">{{ $payment->created_at->format('d M Y') }} · {{ $payment->method }} · {{ $payment->trx_id }}</p>
                    @if ($payment->admin_note)
                        <p class="text-xs font-semibold text-amber-800">{{ $payment->admin_note }}</p>
                    @endif
                </div>
                <span class="rounded-full px-2.5 py-0.5 text-xs font-bold {{ $tones[$payment->status] }}">{{ ucfirst($payment->status) }}</span>
            </div>
        @empty
            <x-money.empty icon="fa-receipt" title="No payments yet" />
        @endforelse
    </x-money.card>
@endsection
