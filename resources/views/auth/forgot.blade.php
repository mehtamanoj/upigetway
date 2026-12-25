@extends('layouts.guest')
@section('content')
    <h1>Reset password</h1>
    <form method="POST" action="{{ route('password.email') }}">
        @csrf
        <label for="email">Email</label>
        <input id="email" name="email" type="email" value="{{ old('email') }}" required>
        <button class="btn" style="margin-top: 16px;">Send reset link</button>
    </form>
    <p class="muted"><a href="{{ route('login') }}">Back to sign in</a></p>
@endsection
