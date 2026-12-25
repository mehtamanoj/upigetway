@extends('layouts.guest', ['title' => 'Paynorr'])
@section('content')
    <h1>Register new account</h1>
    <form method="POST" action="{{ route('register') }}">
        @csrf
        <label for="name">Name</label>
        <input id="name" name="name" type="text" placeholder="Enter Your Name" value="{{ old('name') }}" required autofocus>
        <label for="mobile">Mobile No.</label>
        <input id="mobile" name="mobile" type="tel" inputmode="numeric" maxlength="10" placeholder="Enter Mobile number" value="{{ old('mobile') }}" required>
        <label for="email">Email</label>
        <input id="email" name="email" type="email" placeholder="Enter Email" value="{{ old('email') }}" required>
        <label for="company">Company</label>
        <input id="company" name="company" type="text" placeholder="Company name" value="{{ old('company') }}">
        <label for="password">Password</label>
        <input id="password" name="password" type="password" placeholder="Enter your password" required>
        <label for="password_confirmation">Confirm password</label>
        <input id="password_confirmation" name="password_confirmation" type="password" placeholder="Enter your password again" required>
        <label class="terms">
            <input type="checkbox" checked>
            <span>I agree to the following: T&amp;C and Privacy Policy</span>
        </label>
        <button class="btn btn-primary btn-block" type="submit">Register</button>
    </form>
    <p class="muted">Have an account? <a href="{{ route('login') }}"><u>Login</u></a></p>
@endsection
