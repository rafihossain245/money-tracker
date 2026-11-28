@extends('auth.layout')

@section('title', 'Reset password')

@section('form')
    <form action="{{ route('password.email') }}" method="post" class="space-y-4">
        @csrf
        @include('auth._field', ['name' => 'email', 'label' => 'Email', 'type' => 'email', 'autocomplete' => 'email'])
        <button type="submit" class="w-full rounded-lg bg-emerald-900 py-2.5 text-sm font-semibold text-white hover:bg-emerald-800">Send reset link</button>
    </form>

    <p class="mt-5 text-center text-sm"><a href="{{ route('login') }}" class="font-semibold text-emerald-800 underline">Back to sign in</a></p>
@endsection
