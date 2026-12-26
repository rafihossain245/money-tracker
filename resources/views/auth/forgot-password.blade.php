@extends('auth.layout')

@section('title', 'Reset password')

@section('lead', 'Account-এর email দিন। নতুন password বসানোর link সেখানে যাবে।')

@section('form')
    <form action="{{ route('password.email') }}" method="post" class="space-y-4">
        @csrf
        @include('auth._field', ['name' => 'email', 'label' => 'Email', 'type' => 'email', 'autocomplete' => 'email'])
        @include('auth._turnstile')
        <button type="submit" class="btn btn-primary w-full">Send reset link</button>
    </form>

    <p class="mt-5 text-sm"><a href="{{ route('login') }}" class="font-semibold text-brand-700 underline">Back to sign in</a></p>
@endsection
