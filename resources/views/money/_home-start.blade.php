{{-- What a new ledger still needs. The controller decides when to send $steps, and
     stops once the advice has served its purpose. --}}
@php
    $list = [
        'opening' => ['শুরুর ব্যালেন্স লিখুন', 'Cash, bank, bKash-এ এখন কত আছে। Account-এর পাশে ⋮ চেপে Edit করুন।', route('money.accounts.index')],
        'entry' => ['প্রথম লেনদেন লিখুন', 'আজকের একটা খরচ দিয়েই শুরু করা যায়।', route('money.transactions.create')],
        'plan' => ['Budget বা নিয়মিত বিল দিন', 'কোন খাতে মাসে কত খরচ করবেন, বা বাসা ভাড়ার মতো যা বারবার আসে।', [
            'Budget দিন' => route('money.budgets.index'),
            'নিয়মিত বিল' => route('money.recurring.index'),
        ]],
    ];
    $next = array_search(false, $steps, true);
    $finished = count(array_filter($steps));
    $focus = 'focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-brand-700';
@endphp

<section class="{{ $place }}" aria-labelledby="start-title">
    <div class="section-head">
        <h2 id="start-title">শুরু করুন</h2>
        <p class="text-sm text-slate-600">{{ $finished ? "3টার মধ্যে {$finished}টা হয়েছে" : 'তিনটা কাজ করলেই হিসাব চালু' }}</p>
    </div>
    <ol class="surface divide-y divide-gray-100 overflow-hidden">
        @foreach ($list as $key => [$title, $help, $to])
            @if ($steps[$key])
                <li class="flex min-h-12 items-center gap-3 px-4 text-sm text-slate-500">
                    <i class="fas fa-circle-check text-lg text-brand-700" aria-hidden="true"></i>
                    <span>{{ $title }}<span class="sr-only">, হয়েছে</span></span>
                </li>
            @elseif (is_string($to))
                <li class="{{ $key === $next ? 'bg-brand-50' : '' }}">
                    <a href="{{ $to }}" class="flex min-h-16 items-center gap-3 px-4 py-3 hover:bg-brand-50 {{ $focus }}">
                        <i class="far fa-circle text-lg text-brand-700" aria-hidden="true"></i>
                        <span class="min-w-0 flex-1">
                            <span class="block text-sm font-semibold text-slate-900">{{ $title }}</span>
                            <span class="block text-xs text-slate-600">{{ $help }}</span>
                        </span>
                        <i class="fas fa-chevron-right text-xs text-brand-700" aria-hidden="true"></i>
                    </a>
                </li>
            @else
                <li class="flex gap-3 px-4 py-3 {{ $key === $next ? 'bg-brand-50' : '' }}">
                    <i class="far fa-circle mt-1 text-lg text-brand-700" aria-hidden="true"></i>
                    <div class="min-w-0 flex-1">
                        <p class="text-sm font-semibold text-slate-900">{{ $title }}</p>
                        <p class="text-xs text-slate-600">{{ $help }}</p>
                        <div class="mt-2 flex flex-wrap gap-2">
                            @foreach ($to as $text => $href)
                                <a href="{{ $href }}" class="btn btn-secondary">{{ $text }}</a>
                            @endforeach
                        </div>
                    </div>
                </li>
            @endif
        @endforeach
    </ol>
</section>
