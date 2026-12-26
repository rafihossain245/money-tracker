{{-- The public front page. Every figure in the pictures below is made up. --}}
@php
    $start = $canRegister ? route('register') : route('login');
    $startLabel = $canRegister ? 'ফ্রিতে শুরু করুন' : 'Sign in করুন';
    $description = 'আয়, খরচ, bank, bKash আর ধার-দেনার হিসাব এক জায়গায়। Bank statement-এর মতো দেখুন আর print করুন।';

    $primary = 'inline-flex items-center justify-center gap-2 rounded-[10px] bg-brand-700 px-6 py-3 font-semibold text-white shadow-lg shadow-brand-900/20 transition hover:bg-brand-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-700';
    $secondary = 'inline-flex items-center justify-center gap-2 rounded-[10px] border border-gray-200 bg-white px-6 py-3 font-semibold text-slate-900 transition hover:border-brand-300 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-700';
    $badge = 'inline-flex items-center gap-2 rounded-full bg-brand-50 px-3.5 py-1 text-sm font-semibold text-brand-800';
    $heading = 'mt-3 text-3xl font-bold leading-snug text-slate-900 sm:text-4xl';
    $card = 'rounded-2xl border border-gray-200 bg-white shadow-xl shadow-slate-900/5';

    $links = ['features' => 'ফিচার', 'steps' => 'কিভাবে কাজ করে'] + ($plans ? ['pricing' => 'দাম'] : []) + ['faq' => 'প্রশ্ন-উত্তর'];

    $features = [
        ['fa-calendar-day', 'Day sheet', 'প্রতিদিনের আয়-খরচ এক পাতায়, দিন শেষে কত থাকল সহ।'],
        ['fa-building-columns', 'Account statement', 'Cash, bank আর bKash আলাদা আলাদা, প্রতিটার চলতি balance সহ।'],
        ['fa-user-group', 'পাবো আর দিবো', 'কাকে ধার দিলেন, কার কাছে বাকি, ফেরতের তারিখ এলে app খুললেই দেখায়।'],
        ['fa-bullseye', 'Budget আর goal', 'খাত অনুযায়ী সীমা ঠিক করুন, জমানোর লক্ষ্য কতদূর দেখুন।'],
        ['fa-repeat', 'প্রতি মাসের খরচ', 'বাসা ভাড়া, internet bill একবার সেট করুন, সময় হলে এক চাপে entry।'],
        ['fa-chart-column', 'মাস আর বছরের report', 'টাকা কোথায় গেল, কোন মাসে কত বাঁচল, এক নজরে।'],
    ];

    $faqs = [
        ['Bank বা bKash-এর সাথে যুক্ত করতে হয়?', 'না। কোনো bank বা wallet-এর password চাওয়া হয় না। Entry আপনি নিজে লেখেন, balance নিজে থেকে হিসাব হয়।'],
        ['আমার হিসাব কি অন্য কেউ দেখতে পায়?', 'অন্য কোনো user দেখতে পায় না। প্রত্যেকের হিসাব আলাদা, আর receipt-এর ছবিও শুধু আপনি খুলতে পারেন।'],
        ['Mobile-এ চলবে?', 'চলবে। Browser থেকে “Add to Home screen” দিলে app-এর মতো খোলে। Internet সংযোগ লাগবে।'],
        ['আমার data নিজের কাছে রাখতে পারব?', 'পারবেন। সব হিসাব backup file হিসেবে আর entry-র তালিকা CSV হিসেবে নামানো যায়। যেকোনো statement print বা PDF করা যায়।'],
        ['মেয়াদ শেষ হলে কী হবে?', 'পুরনো হিসাব মুছে যায় না। দেখা, print আর download চলবে, শুধু নতুন entry বন্ধ থাকবে।'],
    ];
@endphp
<!DOCTYPE html>
<html lang="bn" class="scroll-smooth motion-reduce:scroll-auto">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ config('app.name') }} — আমার টাকার হিসাব</title>
    <meta name="description" content="{{ $description }}">
    <meta property="og:title" content="{{ config('app.name') }} — আমার টাকার হিসাব">
    <meta property="og:description" content="{{ $description }}">
    <meta property="og:type" content="website">
    <meta property="og:image" content="{{ route('pwa.icon', 512) }}">
    @include('layout.pwa')
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css'])
    @endif
</head>
<body class="bg-white text-slate-800">
    @if ($canRegister)
        <p class="bg-brand-700 px-4 py-2 text-center text-sm font-semibold text-white">{{ $trialDays }} দিন ফ্রি ব্যবহার করে দেখুন</p>
    @endif

    <header class="sticky top-0 z-30 border-b border-gray-100 bg-white/90 backdrop-blur">
        <div class="mx-auto flex max-w-6xl items-center justify-between gap-3 px-4 py-3">
            <a href="{{ route('home') }}"><x-logo size="h-9 w-9" /></a>
            <nav aria-label="Page" class="hidden gap-7 text-sm font-medium text-slate-600 md:flex">
                @foreach ($links as $anchor => $text)
                    <a href="#{{ $anchor }}" class="hover:text-brand-700">{{ $text }}</a>
                @endforeach
            </nav>
            <div class="flex items-center gap-3 text-sm">
                @if ($canRegister)
                    <a href="{{ route('login') }}" class="font-semibold text-slate-900 hover:text-brand-700">Sign in</a>
                    <a href="{{ $start }}" class="hidden rounded-[10px] bg-brand-700 px-4 py-2 font-semibold text-white shadow-md shadow-brand-900/20 hover:bg-brand-800 sm:block">ফ্রিতে শুরু করুন</a>
                @else
                    <a href="{{ route('login') }}" class="rounded-[10px] bg-brand-700 px-4 py-2 font-semibold text-white shadow-md shadow-brand-900/20 hover:bg-brand-800">Sign in</a>
                @endif
            </div>
        </div>
    </header>

    <main>
        {{-- Hero --}}
        <section class="overflow-hidden bg-paper">
            <div class="mx-auto grid max-w-6xl items-center gap-12 px-4 py-14 lg:grid-cols-2 lg:py-20">
                <div>
                    <p class="{{ $badge }}"><i class="fas fa-book-open text-xs"></i>খাতা-কলমের বদলে</p>
                    <h1 class="mt-5 text-4xl font-bold leading-tight text-slate-900 sm:text-5xl">
                        টাকার হিসাব রাখুন,
                        <span class="block text-brand-700">bank statement-এর মতো।</span>
                    </h1>
                    <p class="mt-5 max-w-xl text-lg leading-relaxed text-slate-600">{{ $description }}</p>
                    <div class="mt-7 flex flex-wrap gap-3">
                        <a href="{{ $start }}" class="{{ $primary }}">{{ $startLabel }}</a>
                        <a href="#features" class="{{ $secondary }}">কী কী আছে দেখুন</a>
                    </div>
                    <ul class="mt-6 flex flex-wrap gap-x-6 gap-y-2 text-sm font-medium text-slate-600">
                        @foreach (['Bank password লাগে না', 'Mobile আর computer দুটোতেই', 'যখন খুশি data নামান'] as $point)
                            <li><i class="fas fa-circle-check mr-1.5 text-brand-500"></i>{{ $point }}</li>
                        @endforeach
                    </ul>
                </div>

                {{-- A phone in an arch, with two notes floating off it. --}}
                <div class="relative mx-auto w-full max-w-lg" aria-hidden="true">
                    <div class="absolute inset-x-6 bottom-0 top-0 rounded-t-full bg-brand-100/70"></div>
                    <div class="relative mx-auto w-64 pt-10">
                        <div class="rounded-[2.5rem] border-8 border-slate-900 bg-paper p-3 shadow-2xl">
                            <div class="mx-auto mb-3 h-4 w-20 rounded-full bg-slate-900"></div>
                            <div class="rounded-2xl bg-brand-900 p-4 text-white">
                                <p class="text-xs text-slate-400">হাতে আছে</p>
                                <p class="text-2xl font-bold tabular-nums">৳48,250</p>
                                <div class="mt-3 grid grid-cols-2 gap-2 text-xs">
                                    <p class="rounded-lg bg-white px-2 py-1.5 text-slate-500">আয়<span class="block font-bold text-emerald-700">৳62,000</span></p>
                                    <p class="rounded-lg bg-white px-2 py-1.5 text-slate-500">খরচ<span class="block font-bold text-rose-700">৳21,400</span></p>
                                </div>
                            </div>
                            <ul class="mt-3 space-y-2 text-xs">
                                @foreach ([['fa-basket-shopping', 'বাজার', 'Cash', '−৳1,250', 'text-rose-700'], ['fa-briefcase', 'বেতন', 'Bank', '+৳45,000', 'text-emerald-700'], ['fa-bolt', 'Electric bill', 'bKash', '−৳980', 'text-rose-700'], ['fa-bus', 'যাতায়াত', 'Cash', '−৳120', 'text-rose-700']] as [$icon, $title, $from, $amount, $tone])
                                    <li class="flex items-center gap-2.5 rounded-xl bg-white p-2.5 shadow-sm">
                                        <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-brand-50 text-brand-700"><i class="fas {{ $icon }}"></i></span>
                                        <span class="flex-1 leading-tight"><span class="block font-semibold text-slate-900">{{ $title }}</span><span class="text-slate-500">{{ $from }}</span></span>
                                        <span class="font-bold tabular-nums {{ $tone }}">{{ $amount }}</span>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    </div>
                    <div class="{{ $card }} absolute left-0 top-2 px-4 py-3 text-sm">
                        <p class="text-xs text-slate-500">আরিফ ভাইয়ের কাছে</p>
                        <p class="font-bold text-slate-900">পাবো ৳3,500</p>
                    </div>
                    <div class="{{ $card }} absolute -bottom-6 right-0 hidden w-36 px-4 py-3 sm:block">
                        <p class="text-xs text-slate-500">এই মাসে বাঁচল</p>
                        <p class="text-lg font-bold tabular-nums text-emerald-700">৳40,600</p>
                        <svg viewBox="0 0 120 32" class="mt-1 w-full text-brand-500"><path d="M2 28 22 22 40 25 62 14 82 17 118 3" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" /></svg>
                    </div>
                </div>
            </div>
        </section>

        {{-- Three steps, in the order they happen. --}}
        <section id="steps" class="scroll-mt-20 px-4 py-20">
            <div class="mx-auto max-w-6xl text-center">
                <p class="{{ $badge }}"><i class="fas fa-bolt text-xs"></i>শুরু করা সহজ</p>
                <h2 class="{{ $heading }}">তিনটা কাজ, তারপর হিসাব নিজেই চলে</h2>
                <ol class="relative mt-12 grid gap-10 md:grid-cols-3">
                    <li aria-hidden="true" class="absolute left-[16%] right-[16%] top-8 hidden border-t-2 border-dashed border-brand-200 md:block"></li>
                    @foreach ([['১', 'Account যোগ করুন', 'Cash, bank, bKash, যেখানে টাকা থাকে আর এখন কত আছে।'], ['২', 'Entry লিখুন', 'কত টাকা, কোথা থেকে, কীসের জন্য। কয়েক সেকেন্ডের কাজ।'], ['৩', 'হিসাব দেখুন', 'Balance, statement আর report নিজে থেকেই তৈরি হয়।']] as [$number, $title, $text])
                        <li class="relative">
                            <span class="mx-auto flex h-16 w-16 items-center justify-center rounded-full bg-brand-700 text-2xl font-bold text-white ring-8 ring-brand-50">{{ $number }}</span>
                            <h3 class="mt-5 text-xl font-bold text-slate-900">{{ $title }}</h3>
                            <p class="mx-auto mt-2 max-w-xs text-slate-600">{{ $text }}</p>
                        </li>
                    @endforeach
                </ol>
            </div>
        </section>

        <section id="features" class="scroll-mt-20 bg-slate-50 px-4 py-20">
            <div class="mx-auto max-w-6xl">
                <h2 class="{{ $heading }} text-center">রোজকার খরচ থেকে বছরের হিসাব পর্যন্ত</h2>
                <div class="mt-12 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($features as [$icon, $title, $text])
                        <div class="{{ $card }} p-6">
                            <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-brand-50 text-lg text-brand-700"><i class="fas {{ $icon }}"></i></span>
                            <h3 class="mt-4 text-lg font-bold text-slate-900">{{ $title }}</h3>
                            <p class="mt-1 text-slate-600">{{ $text }}</p>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>

        {{-- Statement --}}
        <section class="px-4 py-20">
            <div class="mx-auto grid max-w-6xl items-center gap-12 lg:grid-cols-2">
                <div>
                    <p class="{{ $badge }}"><i class="fas fa-print text-xs"></i>Print আর PDF</p>
                    <h2 class="{{ $heading }}">প্রতিটা টাকার হিসাব মিলবে</h2>
                    <p class="mt-4 text-lg text-slate-600">যেকোনো account-এর statement তারিখ বেছে দেখুন, আগের balance থেকে শুরু করে প্রতিটা লাইনের পরে কত রইল।</p>
                    <ul class="mt-6 space-y-3 text-slate-700">
                        @foreach (['খুঁজে বের করুন নাম, reference বা টাকার অঙ্ক দিয়ে', 'ভুল হলে row থেকেই edit, copy বা delete', 'Receipt, statement আর day sheet print করা যায়'] as $point)
                            <li class="flex gap-3"><i class="fas fa-circle-check mt-1.5 text-brand-500"></i>{{ $point }}</li>
                        @endforeach
                    </ul>
                </div>
                <div class="{{ $card }} overflow-hidden" aria-hidden="true">
                    <div class="flex items-center justify-between bg-slate-900 px-4 py-3 text-white">
                        <p class="font-bold">Bank statement</p>
                        <p class="text-sm text-slate-300">Closing ৳52,770</p>
                    </div>
                    <table class="w-full text-xs sm:text-sm">
                        <thead class="bg-gray-100 text-slate-500">
                            <tr><th class="px-3 py-2 text-left font-semibold">Description</th><th class="px-2 py-2 text-right font-semibold">In</th><th class="px-2 py-2 text-right font-semibold">Out</th><th class="px-3 py-2 text-right font-semibold">Balance</th></tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 tabular-nums">
                            @foreach ([['আগের balance', '', '', '12,000'], ['বেতন', '45,000', '', '57,000'], ['বাসা ভাড়া', '', '12,000', '45,000'], ['Freelance কাজ', '9,000', '', '54,000'], ['Internet bill', '', '1,230', '52,770']] as [$title, $in, $out, $balance])
                                <tr>
                                    <td class="px-3 py-2.5 font-medium text-slate-900">{{ $title }}</td>
                                    <td class="px-2 py-2.5 text-right text-emerald-700">{{ $in }}</td>
                                    <td class="px-2 py-2.5 text-right text-rose-700">{{ $out }}</td>
                                    <td class="px-3 py-2.5 text-right font-bold text-slate-900">{{ $balance }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </section>

        {{-- Lending --}}
        <section class="bg-slate-50 px-4 py-20">
            <div class="mx-auto grid max-w-6xl items-center gap-12 lg:grid-cols-2">
                <div class="lg:order-last">
                    <p class="{{ $badge }}"><i class="fas fa-handshake text-xs"></i>ধার-দেনা</p>
                    <h2 class="{{ $heading }}">কে কত পাবে, আর ভুলবেন না</h2>
                    <p class="mt-4 text-lg text-slate-600">ধার দেওয়া খরচ নয়, ফেরত পাওয়া আয় নয়। তাই এগুলো আলাদা থাকে, প্রত্যেক মানুষের নিজের খাতায়।</p>
                    <ul class="mt-6 space-y-3 text-slate-700">
                        @foreach (['প্রত্যেকের জন্য আলাদা statement', 'ফেরতের তারিখ দিলে সময় হলে app-এ দেখায়', 'হিসাব মেলাতে print করে হাতে দিন'] as $point)
                            <li class="flex gap-3"><i class="fas fa-circle-check mt-1.5 text-brand-500"></i>{{ $point }}</li>
                        @endforeach
                    </ul>
                </div>
                <div class="{{ $card }} space-y-3 p-5" aria-hidden="true">
                    @foreach ([['আ', 'আরিফ', 'বন্ধু', 'পাবো', '৳3,500'], ['স', 'সুমি আপা', 'পরিবার', 'দিবো', '৳2,000'], ['র', 'রাকিব', 'সহকর্মী', 'পাবো', '৳800']] as [$letter, $name, $relation, $side, $amount])
                        <div class="flex items-center gap-3 rounded-xl border border-gray-200 p-3">
                            <span class="flex h-11 w-11 items-center justify-center rounded-full bg-slate-900 font-bold text-white">{{ $letter }}</span>
                            <span class="flex-1 leading-tight"><span class="block font-bold text-slate-900">{{ $name }}</span><span class="text-sm text-slate-500">{{ $relation }}</span></span>
                            <span class="text-right leading-tight"><span class="block text-xs font-semibold text-slate-500">{{ $side }}</span><span class="font-bold tabular-nums {{ $side === 'পাবো' ? 'text-emerald-700' : 'text-rose-700' }}">{{ $amount }}</span></span>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>

        @if ($plans)
            <section id="pricing" class="scroll-mt-20 px-4 py-20">
                <div class="mx-auto max-w-3xl text-center">
                    <h2 class="{{ $heading }}">সোজা দাম, লুকানো কিছু নেই</h2>
                    <p class="mt-3 text-slate-600">
                        @if ($canRegister) প্রথম {{ $trialDays }} দিন ফ্রি। @endif
                        @if ($methods) টাকা দেওয়া যায় {{ implode(', ', array_column($methods, 'label')) }} দিয়ে, মিলিয়ে দেখে চালু করা হয়। @endif
                    </p>
                    <div class="mt-10 grid gap-4 {{ count($plans) > 1 ? 'sm:grid-cols-2' : 'mx-auto max-w-sm' }}">
                        @foreach ($plans as $plan)
                            <div class="{{ $card }} p-7">
                                <h3 class="font-semibold text-slate-500">{{ $plan['label'] }}</h3>
                                <p class="mt-2 text-4xl font-bold tabular-nums text-slate-900">{{ taka($plan['price']) }}</p>
                                <p class="mt-1 text-sm text-slate-500">{{ $plan['months'] }} মাসের জন্য, সব ফিচার সহ</p>
                                <a href="{{ $start }}" class="{{ $primary }} mt-6 w-full">{{ $startLabel }}</a>
                            </div>
                        @endforeach
                    </div>
                </div>
            </section>
        @endif

        <section id="faq" class="scroll-mt-20 px-4 py-20 {{ $plans ? 'bg-slate-50' : '' }}">
            <div class="mx-auto max-w-3xl">
                <h2 class="{{ $heading }} text-center">প্রশ্ন-উত্তর</h2>
                <div class="mt-10 space-y-3">
                    @foreach ($faqs as [$question, $answer])
                        <details class="group rounded-xl border border-gray-200 bg-white px-5 py-4">
                            <summary class="flex cursor-pointer list-none items-center justify-between gap-4 font-semibold text-slate-900 [&::-webkit-details-marker]:hidden">
                                {{ $question }}<i class="fas fa-plus text-brand-600 transition group-open:rotate-45"></i>
                            </summary>
                            <p class="mt-3 leading-relaxed text-slate-600">{{ $answer }}</p>
                        </details>
                    @endforeach
                </div>
            </div>
        </section>

        <section class="px-4 py-16">
            <div class="mx-auto max-w-6xl rounded-3xl bg-brand-900 px-6 py-14 text-center text-white">
                <h2 class="text-3xl font-bold sm:text-4xl">মাস শেষে “টাকা গেল কই” আর নয়</h2>
                <p class="mx-auto mt-3 max-w-xl text-slate-300">আজকের খরচটা দিয়েই শুরু করুন।</p>
                <a href="{{ $start }}" class="btn mt-7 bg-white px-6 text-base text-brand-900 hover:bg-brand-100 focus-visible:outline-white">{{ $startLabel }}</a>
            </div>
        </section>
    </main>

    <footer class="border-t border-gray-100 px-4 py-8">
        <div class="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-4">
            <x-logo size="h-8 w-8" />
            <p class="text-sm text-slate-500">© {{ now()->year }} {{ config('app.name') }}</p>
            <a href="{{ route('login') }}" class="text-sm font-semibold text-slate-700 hover:text-brand-700">Sign in</a>
        </div>
    </footer>
</body>
</html>
