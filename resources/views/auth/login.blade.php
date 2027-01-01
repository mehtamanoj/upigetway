@extends('layouts.guest', ['title' => 'Login'])
@section('content')
    <h1>Sign in to Account</h1>
    <form method="POST" action="{{ route('login') }}">
        @csrf
        <label for="mobile">Mobile No.</label>
        <input id="mobile" name="mobile" type="tel" inputmode="numeric" maxlength="10" placeholder="Enter Mobile number" value="{{ old('mobile') }}" required>
        <div class="label-row">
            <label for="password">Password</label>
            <a href="{{ route('password.request') }}">Forgot Password ?</a>
        </div>
        <div class="pass-wrap">
            <input id="password" name="password" type="password" placeholder="Enter your password" required>
            <button class="pass-toggle" type="button" data-pass-toggle="password" aria-label="Show password">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg>
            </button>
        </div>
        <label class="check">
            <input type="checkbox" name="remember" value="1" @checked(old('remember', true))>
            Keep me logged in
        </label>
        <button class="btn btn-primary btn-block" type="submit">Login</button>
    </form>
    <p class="muted">New to Upistore?</p>
    <a class="btn btn-soft btn-block" href="{{ route('register') }}">Create new account</a>
@endsection
