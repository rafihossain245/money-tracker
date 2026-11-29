@extends('layout.app')

@section('meta-information')
    <title>Users</title>
@endsection

@section('main-content')
    <x-money.hero title="Users" :subtitle="$users->total() . ' accounts. কারো হিসাব এখান থেকে দেখা যায় না'" icon="fa-users-gear" color="brand" />

    <x-money.card :padded="false">
        @foreach ($users as $user)
            @php $ends = $user->accessEndsAt(); @endphp
            <div class="flex flex-wrap items-center gap-3 border-b border-gray-100 px-4 py-3.5 last:border-0 sm:px-5">
                <div class="min-w-0 flex-1 basis-56">
                    <p class="text-sm font-semibold text-slate-900">{{ $user->name }}
                        @if ($user->status === 'inactive')<span class="ml-1 rounded-full bg-gray-200 px-2 py-0.5 text-xs font-bold text-slate-700">Turned off</span>@endif
                    </p>
                    <p class="break-all text-xs text-slate-600">{{ collect([$user->email, $user->phone, 'joined ' . $user->created_at?->format('d M Y')])->filter()->implode(' · ') }}</p>
                </div>
                <p class="rounded-full px-2.5 py-0.5 text-xs font-bold {{ $ends && $ends->isPast() ? 'bg-amber-50 text-amber-800' : 'bg-gray-100 text-slate-700' }}">
                    @if ($user->is_super_admin) Admin
                    @elseif (! $ends) No expiry
                    @else {{ $user->subscription_ends_at ? 'Subscribed' : 'Trial' }} · {{ $ends->isPast() ? 'ended' : 'until' }} {{ $ends->format('d M Y') }}
                    @endif
                </p>
                @unless ($user->is_super_admin)
                    <form method="POST" action="{{ route('admin.users.extend', $user) }}" class="flex gap-2"
                        onsubmit="if (! confirm('Add this time to the account?')) return false; this.querySelector('button').disabled = true">
                        @csrf
                        <select name="months" aria-label="Time to add for {{ $user->name }}" class="rounded-lg border border-gray-300 bg-white px-2 py-1.5 text-xs">
                            @foreach ([1 => '1 month', 3 => '3 months', 6 => '6 months', 12 => '1 year'] as $months => $text)
                                <option value="{{ $months }}">{{ $text }}</option>
                            @endforeach
                        </select>
                        <button type="submit" class="rounded-lg bg-brand-700 px-3 py-2 text-xs font-semibold text-white hover:bg-brand-800">Extend</button>
                    </form>
                    <form method="POST" action="{{ route('admin.users.toggle', $user) }}">
                        @csrf
                        <button type="submit" class="rounded-lg border border-gray-300 px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-gray-100">
                            {{ $user->status === 'inactive' ? 'Turn on' : 'Turn off' }}
                        </button>
                    </form>
                @endunless
            </div>
        @endforeach
    </x-money.card>

    <div class="mt-4">{{ $users->links() }}</div>
@endsection
