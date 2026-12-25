@extends('layouts.guest', ['title' => 'Forgot password · Paynorr'])
@section('content')
    <h1>Forgot password</h1>
    <form method="POST" action="{{ route('password.email') }}">
        @csrf
        <label for="email">Email</label>
        <input id="email" name="email" type="email" placeholder="Enter Email" value="{{ old('email') }}" required>
        <button class="btn btn-primary btn-block" style="margin-top: 16px;">Send reset link</button>
    </form>
    <p class="muted">Have an account? <a href="{{ route('login') }}"><u>Login</u></a></p>
@endsection
