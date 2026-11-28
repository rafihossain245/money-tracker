@extends('auth.layout')

@section('title', 'Choose a new password')

@section('form')
    <form action="{{ route('password.update') }}" method="post" class="space-y-4">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        @include('auth._field', ['name' => 'email', 'label' => 'Email', 'type' => 'email', 'value' => $email, 'autocomplete' => 'username'])
        @include('auth._field', ['name' => 'password', 'label' => 'New password', 'type' => 'password', 'autocomplete' => 'new-password'])
        @include('auth._field', ['name' => 'password_confirmation', 'label' => 'Confirm password', 'type' => 'password', 'autocomplete' => 'new-password'])
        <button type="submit" class="w-full rounded-lg bg-emerald-900 py-2.5 text-sm font-semibold text-white hover:bg-emerald-800">Change password</button>
    </form>
@endsection
