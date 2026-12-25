@extends('layouts.guest')
@section('content')
    <h1>Sign in</h1>
    <p class="muted">Use the mobile number on your merchant account.</p>
    <form method="POST" action="{{ route('login') }}">
        @csrf
        <label for="mobile">Mobile</label>
        <input id="mobile" name="mobile" inputmode="numeric" maxlength="10" value="{{ old('mobile') }}" required>
        <label for="password">Password</label>
        <input id="password" name="password" type="password" required>
        <div class="row" style="margin-top: 16px;">
            <button class="btn">Sign in</button>
            <a href="{{ route('password.request') }}">Forgot password</a>
        </div>
    </form>
    <p class="muted">No account? <a href="{{ route('register') }}">Register</a></p>
@endsection
