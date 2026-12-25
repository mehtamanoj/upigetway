@extends('layouts.guest')
@section('content')
    <h1>Create account</h1>
    <p class="muted">New merchants get 30 days to connect a service and create links.</p>
    <form method="POST" action="{{ route('register') }}">
        @csrf
        <label for="name">Name</label>
        <input id="name" name="name" value="{{ old('name') }}" required>
        <label for="mobile">Mobile</label>
        <input id="mobile" name="mobile" inputmode="numeric" maxlength="10" value="{{ old('mobile') }}" required>
        <label for="email">Email</label>
        <input id="email" name="email" type="email" value="{{ old('email') }}" required>
        <label for="company">Company</label>
        <input id="company" name="company" value="{{ old('company') }}">
        <label for="password">Password</label>
        <input id="password" name="password" type="password" required>
        <label for="password_confirmation">Confirm password</label>
        <input id="password_confirmation" name="password_confirmation" type="password" required>
        <button class="btn" style="margin-top: 16px;">Create account</button>
    </form>
    <p class="muted">Already registered? <a href="{{ route('login') }}">Sign in</a></p>
@endsection
