@extends('auth.layout')

@section('title', 'Sign in')

@section('form')
    <form action="{{ route('admin.login') }}" method="post" class="space-y-4">
        @csrf
        @include('auth._field', ['name' => 'email', 'label' => 'Email', 'type' => 'email', 'autocomplete' => 'username'])
        @include('auth._field', ['name' => 'password', 'label' => 'Password', 'type' => 'password', 'autocomplete' => 'current-password'])

        <div class="flex items-center justify-between gap-2 text-sm">
            <label class="flex items-center gap-2 text-gray-700">
                <input type="checkbox" name="remember" value="1" class="h-4 w-4 accent-brand-700">
                Keep me signed in
            </label>
            <a href="{{ route('password.request') }}" class="font-semibold text-brand-700 underline">Forgot password?</a>
        </div>

        @include('auth._turnstile')
        <button type="submit" class="w-full rounded-lg bg-brand-700 py-2.5 text-sm font-semibold text-white hover:bg-brand-800">Sign in</button>
    </form>

    @if (config('billing.registration_open'))
        <p class="mt-5 text-center text-sm text-gray-600">
            New here? <a href="{{ route('register') }}" class="font-semibold text-brand-700 underline">Start a free trial</a>
        </p>
    @endif
@endsection
