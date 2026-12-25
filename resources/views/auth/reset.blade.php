@extends('layouts.guest', ['title' => 'Forgot Password'])
@section('content')
    <h1>Forgot Password</h1>
    <form method="POST" action="{{ route('password.update') }}">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <label for="email">Email</label>
        <input id="email" name="email" type="email" placeholder="Enter Email" value="{{ old('email', $email) }}" required>
        <label for="password">Password</label>
        <input id="password" name="password" type="password" placeholder="Enter your password" required>
        <label for="password_confirmation">Confirm Password</label>
        <input id="password_confirmation" name="password_confirmation" type="password" placeholder="Enter your password again" required>
        <button class="btn btn-primary btn-block" type="submit">Save password</button>
    </form>
    <p class="muted">Have an account? <a href="{{ route('login') }}"><u>Login</u></a></p>
@endsection
