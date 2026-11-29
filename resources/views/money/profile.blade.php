@extends('layout.app')

@section('meta-information')
    <title>Profile</title>
@endsection

@section('main-content')
    @php
        $input = 'w-full rounded-lg border border-gray-300 px-3 py-2.5 text-sm focus:border-brand-500 focus:ring-2 focus:ring-brand-100 focus:outline-none';
        $label = 'block text-xs font-semibold text-slate-700 mb-1';
    @endphp

    <x-money.hero :title="$user->name" :subtitle="$user->email" icon="fa-user" color="brand">
        <x-slot:actions>
            @unless ($user->is_super_admin)
                <a href="{{ route('billing.index') }}" class="inline-flex items-center gap-2 rounded-lg bg-white/10 px-3.5 py-2.5 text-sm font-semibold text-white ring-1 ring-white/20 hover:bg-white/20"><i class="fas fa-credit-card"></i>Subscription</a>
            @endunless
            <button type="button" class="changePasswordBtn inline-flex items-center gap-2 rounded-lg bg-white/10 px-3.5 py-2.5 text-sm font-semibold text-white ring-1 ring-white/20 hover:bg-white/20"><i class="fas fa-lock"></i>Change password</button>
        </x-slot:actions>
    </x-money.hero>

    <div class="grid grid-cols-1 items-start gap-4 lg:grid-cols-[minmax(0,1fr)_minmax(0,22rem)]">
        <x-money.card title="Printout-এর মাথায় যা থাকবে" subtitle="প্রতিটা statement আর receipt-এ ছাপা হয়">
            <form method="POST" action="{{ route('money.profile.update') }}" class="grid grid-cols-1 gap-4 sm:grid-cols-2">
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
                <div class="sm:col-span-2">
                    <label for="address" class="{{ $label }}">Address</label>
                    <input id="address" name="address" maxlength="255" value="{{ old('address', $user->address) }}" class="{{ $input }}">
                    @error('address')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                </div>

                <div class="sm:col-span-2">
                    <button type="submit" class="rounded-lg bg-brand-700 px-5 py-2.5 text-sm font-semibold text-white hover:bg-brand-800">Save</button>
                </div>
            </form>
        </x-money.card>

        <x-money.card title="Backup" subtitle="আপনার সব হিসাব এক file-এ">
            <p class="text-sm text-slate-600">Accounts, entries, people, categories, budgets, goals আর recurring, সব একটা JSON file-এ নামবে। Receipt-এর ছবি এতে থাকে না।</p>
            <a href="{{ route('money.profile.backup') }}" class="mt-3 inline-flex items-center gap-2 rounded-lg bg-slate-900 px-4 py-2.5 text-sm font-semibold text-white hover:bg-slate-700"><i class="fas fa-download"></i>Download backup</a>
        </x-money.card>
    </div>
@endsection
