{{-- One payment. The amount, sender and TrxID sit together because those are what
     has to match the bKash or Nagad message. Needs _reject-dialog on the page. --}}
@php
    $pending = $payment->status === 'pending';
    $name = $payment->user?->name ?? 'Deleted user';
    $method = config("billing.methods.{$payment->method}.label", ucfirst($payment->method));

    // Counted from the last time it was sent, which may be after a rejection.
    $hours = (int) $payment->updated_at->diffInHours(now());
    $waited = $hours < 1 ? 'এইমাত্র এসেছে' : ($hours < 24 ? "{$hours} ঘণ্টা ধরে অপেক্ষায়" : intdiv($hours, 24) . ' দিন ধরে অপেক্ষায়');
@endphp

<li class="grid grid-cols-[minmax(0,1fr)_auto] items-center gap-x-4 gap-y-2.5 px-4 py-4 text-sm sm:px-5 lg:grid-cols-[minmax(0,1fr)_minmax(0,1fr)_12rem] xl:grid-cols-[minmax(0,1fr)_5rem_minmax(0,15rem)_9.5rem_12rem] xl:py-3.5">
    <div class="min-w-0 lg:order-1 xl:order-none">
        <p class="break-words text-base font-semibold leading-snug text-slate-900">{{ $name }}</p>
        <p class="break-all text-slate-600">{{ $payment->user?->email }}</p>
    </div>

    <div class="text-right lg:order-3 xl:order-none xl:text-left">
        <p class="figure text-base font-bold leading-snug text-slate-900">{{ taka($payment->amount) }}</p>
        <p class="text-slate-600">{{ ucfirst($payment->plan) }}</p>
    </div>

    <div class="min-w-0 lg:order-2 xl:order-none">
        <p class="break-all text-slate-600">{{ $method }} <span class="select-all text-slate-900">{{ $payment->sender }}</span></p>
        <p class="break-all text-slate-600">TrxID <strong class="select-all font-semibold text-slate-900">{{ $payment->trx_id }}</strong></p>
        @if ($payment->screenshot)
            <a href="{{ route('billing.screenshot', $payment) }}" target="_blank" rel="noopener" class="inline-flex min-h-11 items-center gap-1.5 font-semibold text-brand-700 underline xl:min-h-0"><i class="fas fa-image text-xs"></i>Screenshot</a>
        @endif
    </div>

    <p class="self-start text-right lg:order-4 lg:col-span-2 lg:self-center lg:text-left xl:order-none xl:col-span-1 {{ $pending && $hours >= 24 ? 'font-semibold text-amber-800' : 'text-slate-600' }}">
        {{ $pending ? $waited : ($payment->reviewed_at ?? $payment->created_at)->format('d M Y') }}
    </p>

    <div class="col-span-2 lg:order-5 lg:col-span-1 xl:order-none">
        @if ($pending)
            <div class="flex gap-2 sm:justify-end">
                <form method="POST" action="{{ route('admin.payments.approve', $payment) }}" class="flex-1 sm:flex-none" onsubmit="this.querySelector('button').disabled = true">
                    @csrf
                    <button type="submit" class="btn btn-soft w-full" aria-label="Approve {{ $name }}, TrxID {{ $payment->trx_id }}">Approve</button>
                </form>
                <button type="button" class="btn btn-quiet flex-1 sm:flex-none" aria-label="Reject {{ $name }}, TrxID {{ $payment->trx_id }}"
                    x-on:click="$refs.reject.reset(); rejecting = @js(['action' => route('admin.payments.reject', $payment), 'name' => $name, 'what' => taka($payment->amount) . ', ' . $method . ' TrxID ' . $payment->trx_id])">Reject</button>
            </div>
        @else
            <p class="flex items-center gap-2 lg:justify-end {{ $payment->status === 'approved' ? 'text-slate-600' : 'font-semibold text-slate-900' }}">
                <i class="fas {{ $payment->status === 'approved' ? 'fa-check' : 'fa-xmark' }} text-xs"></i>{{ ucfirst($payment->status) }}
            </p>
            @if ($payment->admin_note)
                <p class="break-words text-slate-600 lg:text-right">{{ $payment->admin_note }}</p>
            @endif
        @endif
    </div>
</li>
