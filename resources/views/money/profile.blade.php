@extends('layout.app')

@section('meta-information')
    <title>Profile</title>
@endsection

@section('main-content')
    @php
        $input = 'w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-emerald-500 focus:ring-2 focus:ring-emerald-100 focus:outline-none';
        $label = 'block text-xs font-semibold text-gray-700 mb-1';
    @endphp

    <div class="max-w-xl">
        <h1 class="text-xl font-bold text-gray-900">Profile</h1>
        <p class="text-sm text-gray-500 mb-5">These appear at the top of every statement and receipt.</p>

        <x-money.card>
            <form method="POST" action="{{ route('money.profile.update') }}" class="space-y-4">
                @csrf
                @method('PUT')

                <div>
                    <label for="name" class="{{ $label }}">Name</label>
                    <input id="name" name="name" required maxlength="120" value="{{ old('name', $user->name) }}" class="{{ $input }}">
                    @error('name')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="phone" class="{{ $label }}">Phone</label>
                    <input id="phone" name="phone" maxlength="40" value="{{ old('phone', $user->phone) }}" class="{{ $input }}">
                    @error('phone')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="address" class="{{ $label }}">Address</label>
                    <input id="address" name="address" maxlength="255" value="{{ old('address', $user->address) }}" class="{{ $input }}">
                    @error('address')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                </div>

                <button type="submit" class="px-4 py-2 rounded-lg bg-emerald-700 text-white text-sm font-semibold hover:bg-emerald-800">Save</button>
            </form>
        </x-money.card>
    </div>
@endsection
