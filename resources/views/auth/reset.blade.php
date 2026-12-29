@extends('layouts.guest', ['title' => 'Reset Password'])
@section('content')
    <h1>Reset Password</h1>
    <form method="POST" action="{{ route('password.update') }}">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <label for="email">Email</label>
        <input id="email" name="email" type="email" placeholder="Enter Email" value="{{ old('email', $email) }}" required>
        @foreach (['password' => ['New Password', 'Enter your new password'], 'password_confirmation' => ['Confirm Password', 'Enter your password again']] as $field => [$label, $placeholder])
            <label for="{{ $field }}">{{ $label }}</label>
            <div class="pass-wrap">
                <input id="{{ $field }}" name="{{ $field }}" type="password" placeholder="{{ $placeholder }}" required>
                <button class="pass-toggle" type="button" data-pass-toggle="{{ $field }}" aria-label="Show password">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg>
                </button>
            </div>
        @endforeach
        <button class="btn btn-primary btn-block" type="submit">Save password</button>
    </form>
    <p class="muted">Have an account? <a href="{{ route('login') }}"><u>Login</u></a></p>
@endsection
