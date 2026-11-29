@extends('auth.layout')

@section('title', config('billing.trial_days') . ' দিনের free trial')

@section('form')
    <form action="{{ route('register') }}" method="post" class="space-y-4">
        @csrf
        @include('auth._field', ['name' => 'name', 'label' => 'Name', 'autocomplete' => 'name'])
        @include('auth._field', ['name' => 'email', 'label' => 'Email', 'type' => 'email', 'autocomplete' => 'email'])
        @include('auth._field', ['name' => 'phone', 'label' => 'Phone (optional)', 'required' => false, 'autocomplete' => 'tel'])
        @include('auth._field', ['name' => 'password', 'label' => 'Password (8+ characters)', 'type' => 'password', 'autocomplete' => 'new-password'])
        @include('auth._field', ['name' => 'password_confirmation', 'label' => 'Confirm password', 'type' => 'password', 'autocomplete' => 'new-password'])
        @include('auth._turnstile')
        <button type="submit" class="w-full rounded-lg bg-brand-700 py-2.5 text-sm font-semibold text-white hover:bg-brand-800">Create account</button>
    </form>

    <p class="mt-5 text-center text-sm text-gray-600">
        <a href="{{ route('login') }}" class="font-semibold text-brand-700 underline">I already have an account</a>
    </p>
@endsection
