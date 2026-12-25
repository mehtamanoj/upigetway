@extends('layouts.guest', ['title' => 'Reset password · Paynorr'])
@section('content')
    <h1>Choose a new password</h1>
    <form method="POST" action="{{ route('password.update') }}">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <label for="email">Email</label>
        <input id="email" name="email" type="email" placeholder="Enter Email" value="{{ old('email', $email) }}" required>
        <label for="password">Password</label>
        <input id="password" name="password" type="password" placeholder="Enter your password" required>
        <label for="password_confirmation">Confirm password</label>
        <input id="password_confirmation" name="password_confirmation" type="password" placeholder="Enter your password again" required>
        <button class="btn btn-primary btn-block" style="margin-top: 16px;">Save password</button>
    </form>
@endsection
