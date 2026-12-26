{{-- A day in a paper khata: the lines run down to what is left. The date is
     today's; the entries are made up. Wide screens only, and only a picture. --}}
@php
    $opening = 8200;
    $lines = [['বাজার', -1250], ['Logo design-এর টাকা', 4500], ['আরিফ ভাইকে ধার', -2000], ['যাতায়াত', -120], ['Internet bill', -1000]];
    $row = 'grid shrink-0 grid-cols-[3rem_minmax(0,1fr)_auto]';
    $line = $row . ' h-12 items-center border-b border-brand-200';
    $margin = 'flex h-full items-center justify-center border-r-4 border-double border-brand-300 text-sm text-slate-500';
@endphp

<aside aria-hidden="true" class="hidden bg-brand-900 px-10 lg:block">
    <div class="sticky top-0 mx-auto flex h-dvh max-w-md flex-col">
        {{-- Hangs from the top edge, a page that carries on from yesterday. The
             empty lines above the date fill whatever height the screen has. --}}
        <div class="flex h-2/3 min-h-116 flex-col justify-end overflow-hidden bg-paper text-slate-900">
            @for ($i = 0; $i < 12; $i++)
                <div class="{{ $line }}"><span class="{{ $margin }}"></span></div>
            @endfor
            <div class="{{ $line }}">
                <span class="{{ $margin }}"></span>
                <span class="px-4 text-lg font-bold text-brand-800">{{ now()->locale('bn')->isoFormat('dddd, D MMMM') }}</span>
            </div>
            <div class="{{ $line }}">
                <span class="{{ $margin }}"></span>
                <span class="px-4 text-slate-600">সকালে হাতে ছিল</span>
                <span class="figure pr-5 font-semibold">{{ taka($opening) }}</span>
            </div>
            @foreach ($lines as [$text, $amount])
                <div class="{{ $line }}">
                    <span class="{{ $margin }}">{{ $loop->iteration }}</span>
                    <span class="px-4 font-medium">{{ $text }}</span>
                    <span class="figure pr-5 font-semibold {{ $amount > 0 ? 'text-emerald-700' : 'text-rose-700' }}">{{ $amount > 0 ? '+' : '−' }}{{ taka(abs($amount)) }}</span>
                </div>
            @endforeach
            {{-- On paper a total is closed with a double rule under the figure. --}}
            <div class="{{ $row }} h-32 items-stretch">
                <span class="{{ $margin }}"></span>
                <span class="self-center px-4 text-lg font-semibold">দিনশেষে রইল</span>
                <span class="mr-5 self-center border-b-6 border-double border-brand-900 pb-1"><span class="figure text-4xl font-bold">{{ taka($opening + array_sum(array_column($lines, 1))) }}</span></span>
            </div>
        </div>

        <p class="flex flex-1 items-center pl-16 text-xl font-medium leading-relaxed text-brand-100">লাইনগুলো আপনি লেখেন,<br>শেষের অঙ্কটা app বের করে দেয়।</p>
    </div>
</aside>
