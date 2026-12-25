@extends('layouts.guest')
@section('content')
    <h1>Choose a new password</h1>
    <form method="POST" action="{{ route('password.update') }}">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <label for="email">Email</label>
        <input id="email" name="email" type="email" value="{{ old('email', $email) }}" required>
        <label for="password">Password</label>
        <input id="password" name="password" type="password" required>
        <label for="password_confirmation">Confirm password</label>
        <input id="password_confirmation" name="password_confirmation" type="password" required>
        <button class="btn" style="margin-top: 16px;">Save password</button>
    </form>
@endsection
