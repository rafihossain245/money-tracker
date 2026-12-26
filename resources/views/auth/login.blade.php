@extends('auth.layout')

@section('title', $admin ? 'Admin sign in' : 'Customer login')

@section('form')
    @if ($linking)
        <div role="status" class="mb-5 rounded-xl border border-brand-200 bg-brand-50 px-4 py-3 text-sm text-brand-900">
            <p class="font-semibold">এই email-এ আগে থেকেই account আছে।</p>
            <p class="mt-1">Password একবার দিন, Google যুক্ত হয়ে যাবে। মনে না থাকলে “Forgot password?” চাপুন।</p>
        </div>
    @elseif (! $admin)
        @include('auth._google')
    @endif

    <form action="{{ route($admin ? 'admin.login.attempt' : 'login.attempt') }}" method="post" class="space-y-4">
        @csrf
        @include('auth._field', ['name' => 'email', 'label' => 'Email', 'type' => 'email', 'value' => $linking, 'autocomplete' => 'username'])
        @include('auth._field', ['name' => 'password', 'label' => 'Password', 'type' => 'password', 'autocomplete' => 'current-password', 'autofocus' => (bool) $linking])

        <div class="flex flex-wrap items-center justify-between gap-x-4 text-sm">
            <label class="flex min-h-11 items-center gap-2 text-slate-700">
                <input type="checkbox" name="remember" value="1" class="h-5 w-5 accent-brand-700">
                Keep me signed in
            </label>
            <a href="{{ route('password.request') }}" class="inline-flex min-h-11 items-center font-semibold text-brand-700 underline">Forgot password?</a>
        </div>

        @include('auth._turnstile')
        <button type="submit" class="btn btn-primary w-full">Sign in</button>
    </form>

    @if ($admin)
        <p class="mt-5 text-sm text-slate-600">
            Customer? <a href="{{ route('login') }}" class="font-semibold text-brand-700 underline">Sign in here</a>
        </p>
    @elseif ($linking)
        <p class="mt-5 text-sm text-slate-600">
            <a href="{{ route('google.redirect') }}" class="font-semibold text-brand-700 underline">অন্য Google account দিয়ে ঢুকুন</a>
        </p>
    @elseif (config('billing.registration_open'))
        <p class="mt-5 text-sm text-slate-600">
            New here? <a href="{{ route('register') }}" class="font-semibold text-brand-700 underline">Start a free trial</a>
        </p>
    @endif
@endsection
