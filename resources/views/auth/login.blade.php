@extends('layouts.guest', ['title' => 'Paynorr'])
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
        <input id="password" name="password" type="password" placeholder="Enter your password" required>
        <label class="check">
            <input type="checkbox" name="remember" value="1" @checked(old('remember', true))>
            Keep me logged in
        </label>
        <button class="btn btn-primary btn-block" type="submit">Login</button>
    </form>
    <p class="muted">New to Paynorr?</p>
    <a class="btn btn-soft btn-block" href="{{ route('register') }}">Create new account</a>
@endsection
