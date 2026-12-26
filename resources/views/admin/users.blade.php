@extends('layout.app')

@section('meta-information')
    <title>Users</title>
@endsection

@section('main-content')
    @php
        $chips = ['' => ['সবাই', $counts->sum()]];
        foreach ($states as $state => [$name]) {
            $chips[$state] = [$name, $counts->get($state, 0)];

            // Not a state of its own: the subscribed and trial accounts that stop within a week.
            if ($state === 'trial') {
                $chips['soon'] = ['7 দিনে শেষ', $soonCount];
            }
        }
    @endphp

    <div x-data="{ extending: false }">
        <x-money.hero title="Users" subtitle="কারো হিসাব এখান থেকে দেখা যায় না" />

        <form method="GET" action="{{ route('admin.users') }}" role="search" class="mb-3 flex gap-2 sm:max-w-lg">
            @if ($show)
                <input type="hidden" name="show" value="{{ $show }}">
            @endif
            <div class="relative min-w-0 flex-1">
                <i class="fas fa-magnifying-glass pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-sm text-slate-500"></i>
                <input type="search" name="q" value="{{ $q }}" maxlength="120" aria-label="Search users" placeholder="নাম, email বা phone" class="field pl-9">
            </div>
            <button type="submit" class="btn btn-secondary">খুঁজুন</button>
        </form>

        <nav aria-label="Account state" class="scroll-x mb-3">
            @foreach ($chips as $state => [$name, $count])
                @php $on = (string) $show === (string) $state; @endphp
                <a href="{{ route('admin.users', array_filter(['show' => $state, 'q' => $q], fn ($value) => $value !== '')) }}" @if ($on) aria-current="true" @endif class="chip min-h-11 {{ $on ? 'chip-on' : '' }}">{{ $name }} <span class="tabular-nums opacity-70">{{ $count }}</span></a>
            @endforeach
        </nav>

        <div class="surface overflow-hidden">
            @if ($users->isEmpty())
                <x-money.empty icon="fa-user" title="কাউকে পাওয়া যায়নি" />
                <p class="-mt-8 pb-8 text-center"><a href="{{ route('admin.users') }}" class="section-link">সবাইকে দেখুন</a></p>
            @else
                <table class="fold-table w-full text-left text-sm">
                    <thead class="border-b border-gray-200 text-slate-600">
                        <tr>
                            <th scope="col" class="px-5 py-3 font-medium">User</th>
                            <th scope="col" class="px-3 py-3 font-medium">মেয়াদ</th>
                            <th scope="col" class="px-3 py-3 font-medium max-xl:hidden">Phone</th>
                            <th scope="col" class="px-3 py-3 font-medium max-xl:hidden">Joined</th>
                            <th scope="col" class="px-5 py-3"><span class="sr-only">Actions</span></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @foreach ($users as $user)
                            @php
                                $ends = $user->accessEndsAt();
                                [$stateName, $dot] = $states[$user->state];
                                $soon = in_array($user->state, ['subscribed', 'trial'], true) && $ends && $ends->lte(now()->addDays(7)->endOfDay());
                            @endphp
                            <tr>
                                <td class="px-5 py-3">
                                    <p class="break-words text-base font-semibold leading-snug text-slate-900">{{ $user->name }}</p>
                                    <p class="break-all text-slate-600">{{ $user->email }}</p>
                                </td>
                                <td class="px-3 py-3 max-sm:w-full">
                                    <div class="max-sm:mt-1 max-sm:flex max-sm:flex-wrap max-sm:gap-x-3">
                                    <p class="flex items-center gap-2 font-medium text-slate-900"><span class="h-2.5 w-2.5 shrink-0 rounded-full {{ $dot }}"></span>{{ $stateName }}</p>
                                    @if ($user->state !== 'admin')
                                        <p class="{{ $soon ? 'font-semibold text-amber-800' : 'text-slate-600' }}">{{ $ends ? $ends->format('d M Y') . ($ends->isPast() ? ' শেষ হয়েছে' : ' পর্যন্ত') : 'মেয়াদ শেষ হয় না' }}</p>
                                    @endif
                                    </div>
                                </td>
                                <td class="fold-skip whitespace-nowrap px-3 py-3 max-xl:hidden">
                                    @if ($user->phone)<a href="tel:{{ $user->phone }}" class="inline-flex min-h-11 items-center text-slate-700 hover:underline">{{ $user->phone }}</a>@endif
                                </td>
                                <td class="fold-skip whitespace-nowrap px-3 py-3 text-slate-600 max-xl:hidden">{{ $user->created_at?->format('d M Y') }}</td>
                                <td class="px-5 py-3 max-sm:-ml-4 max-sm:w-full">
                                    @if ($user->state !== 'admin')
                                        <div class="flex items-center sm:justify-end">
                                            <button type="button" class="btn btn-quiet text-brand-700" aria-label="Extend {{ $user->name }}"
                                                x-on:click="$refs.extend.reset(); extending = @js([
                                                    'action' => route('admin.users.extend', $user),
                                                    'name' => $user->name,
                                                    'now' => match (true) {
                                                        ! $ends => 'এখন মেয়াদ শেষ হয় না। সময় দিলে আজ থেকে গোনা শুরু হবে।',
                                                        $ends->isFuture() => $ends->format('d M Y') . ' পর্যন্ত আছে। নতুন সময় তার পরে যোগ হবে।',
                                                        default => 'মেয়াদ শেষ। নতুন সময় আজ থেকে শুরু হবে।',
                                                    },
                                                ])">Extend</button>
                                            <form method="POST" action="{{ route('admin.users.toggle', $user) }}"
                                                @if ($user->state !== 'off') data-confirm="{{ $user->name }} আর sign in করতে পারবেন না। হিসাব মুছে যাবে না। বন্ধ করবেন?" @endif>
                                                @csrf
                                                <button type="submit" class="btn btn-quiet whitespace-nowrap" aria-label="{{ $user->state === 'off' ? 'Turn on' : 'Turn off' }} {{ $user->name }}">{{ $user->state === 'off' ? 'Turn on' : 'Turn off' }}</button>
                                            </form>
                                            @if ($user->phone)
                                                <a href="tel:{{ $user->phone }}" class="btn btn-quiet sm:hidden" aria-label="Call {{ $user->name }}"><i class="fas fa-phone text-xs"></i>Call</a>
                                            @endif
                                        </div>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </div>

        <div class="mt-4">{{ $users->links() }}</div>

        <x-money.modal state="extending" title="সময় বাড়ান" width="max-w-md">
            <form method="POST" x-ref="extend" x-bind:action="extending.action" class="space-y-4" onsubmit="this.querySelector('[type=submit]').disabled = true">
                @csrf
                <p class="break-words text-sm text-slate-600">
                    <span class="block text-base font-semibold text-slate-900" x-text="extending.name"></span>
                    <span x-text="extending.now"></span>
                </p>
                <fieldset>
                    <legend class="field-label">কত দিনের জন্য</legend>
                    <div class="grid grid-cols-2 gap-2">
                        @foreach ([1 => '1 month', 3 => '3 months', 6 => '6 months', 12 => '1 year'] as $months => $text)
                            <label class="flex min-h-11 cursor-pointer items-center justify-center rounded-xl border border-gray-300 text-sm font-medium text-slate-700 has-checked:border-brand-700 has-checked:bg-brand-50 has-checked:font-semibold has-checked:text-brand-800 has-focus-visible:outline-2 has-focus-visible:outline-offset-2 has-focus-visible:outline-brand-700">
                                <input type="radio" name="months" value="{{ $months }}" class="sr-only" @checked($loop->first)>{{ $text }}
                            </label>
                        @endforeach
                    </div>
                </fieldset>
                <button type="submit" class="btn btn-primary w-full">Extend</button>
            </form>
        </x-money.modal>
    </div>
@endsection
