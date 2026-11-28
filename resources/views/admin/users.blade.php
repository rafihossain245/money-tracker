@extends('layout.app')

@section('meta-information')
    <title>Users</title>
@endsection

@section('main-content')
    <h1 class="mb-4 text-xl font-bold text-gray-900">Users <span class="text-sm font-normal text-gray-600">({{ $users->total() }})</span></h1>

    <x-money.card :padded="false">
        @foreach ($users as $user)
            @php $ends = $user->accessEndsAt(); @endphp
            <div class="flex flex-wrap items-center gap-3 border-b border-gray-100 px-5 py-3 last:border-0">
                <div class="min-w-0 flex-1">
                    <p class="text-sm font-semibold text-gray-900">{{ $user->name }}</p>
                    <p class="break-all text-xs text-gray-600">{{ collect([$user->email, $user->phone, 'joined ' . $user->created_at?->format('d M Y')])->filter()->implode(' · ') }}</p>
                </div>
                <p class="text-xs font-semibold {{ $ends && $ends->isPast() ? 'text-rose-700' : 'text-gray-700' }}">
                    @if ($user->is_super_admin) Admin
                    @elseif (! $ends) No expiry
                    @else {{ $user->subscription_ends_at ? 'Paid' : 'Trial' }} · {{ $ends->isPast() ? 'ended' : 'until' }} {{ $ends->format('d M Y') }}
                    @endif
                </p>
                @unless ($user->is_super_admin)
                    <form method="POST" action="{{ route('admin.users.toggle', $user) }}">
                        @csrf
                        <button type="submit" class="rounded-lg border border-gray-300 px-3 py-2 text-xs font-semibold text-gray-700 hover:bg-gray-50">
                            {{ $user->status === 'inactive' ? 'Turn on' : 'Turn off' }}
                        </button>
                    </form>
                @endunless
            </div>
        @endforeach
    </x-money.card>

    <div class="mt-4">{{ $users->links() }}</div>
@endsection
