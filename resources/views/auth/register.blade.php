@extends('layouts.guest', ['title' => 'Register · Paynorr'])
@section('content')
    <h1>Register new account</h1>
    <p class="muted" style="text-align:left;">New merchants get 30 days to connect a service and create links.</p>
    <form method="POST" action="{{ route('register') }}">
        @csrf
        <label for="name">Name</label>
        <input id="name" name="name" type="text" placeholder="Enter Your Name" value="{{ old('name') }}" required>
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
        <button class="btn btn-primary btn-block" style="margin-top: 16px;">Register</button>
    </form>
    <p class="muted">Have an account? <a href="{{ route('login') }}"><u>Login</u></a></p>
@endsection
