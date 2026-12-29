@extends('layouts.guest', ['title' => 'Register'])
@section('content')
    @php
        $eye = '<svg class="eye-on" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg><svg class="eye-off" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/></svg>';
    @endphp
    <h1>Register new account</h1>
    <form class="register-form" method="POST" action="{{ route('register') }}" data-register data-check="{{ route('register.check') }}" novalidate>
        @csrf
        <div data-step="details">
            <div class="reg-field">
                <label for="name">Name</label>
                <input id="name" name="name" type="text" placeholder="Enter Your Name" value="{{ old('name') }}" maxlength="255" autocomplete="name" required autofocus>
            </div>
            <div class="reg-field">
                <label for="mobile">Mobile No.</label>
                <input id="mobile" name="mobile" type="tel" inputmode="numeric" maxlength="10" placeholder="Enter Mobile number" value="{{ old('mobile') }}" autocomplete="tel" required>
            </div>
            <div class="reg-field">
                <label for="email">Email</label>
                <input id="email" name="email" type="email" placeholder="Enter Email" value="{{ old('email') }}" maxlength="255" autocomplete="email" required>
            </div>
            <div class="reg-field reg-captcha">
                <img src="{{ route('register.captcha') }}" width="120" height="60" alt="Captcha" data-captcha-img title="Refresh Captcha">
                <button class="reg-refresh" type="button" data-captcha-refresh title="Refresh Captcha" aria-label="Refresh Captcha">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="23 4 23 10 17 10"/><polyline points="1 20 1 14 7 14"/><path d="M3.51 9a9 9 0 0 1 14.85-3.36L23 10M1 14l4.64 4.36A9 9 0 0 0 20.49 15"/></svg>
                </button>
            </div>
            <div class="reg-field">
                <label for="captcha">Enter Captcha</label>
                <input id="captcha" name="captcha" type="text" placeholder="Enter Captcha" maxlength="5" autocomplete="off" required>
            </div>
            <div class="reg-terms">
                <input id="terms" type="checkbox" checked>
                <label for="terms">I agree to the following: <a href="{{ url('/') }}" target="_blank">T&amp;C</a> and <a href="{{ url('/') }}" target="_blank">Privacy Policy</a></label>
            </div>
            <button class="btn btn-primary btn-block" type="submit" data-next>Register</button>
        </div>

        <div data-step="password">
            <div class="reg-field">
                <label for="password">Password</label>
                <div class="pass-wrap">
                    <input id="password" name="password" type="password" placeholder="Enter your password" autocomplete="new-password" required>
                    <button class="pass-toggle" type="button" data-pass-toggle="password" aria-label="Show password">{!! $eye !!}</button>
                </div>
            </div>
            <div class="reg-field">
                <label for="password_confirmation">Confirm Password</label>
                <div class="pass-wrap">
                    <input id="password_confirmation" name="password_confirmation" type="password" placeholder="Enter your password again" autocomplete="new-password" required>
                    <button class="pass-toggle" type="button" data-pass-toggle="password_confirmation" aria-label="Show password">{!! $eye !!}</button>
                </div>
            </div>
            <button class="btn btn-primary btn-block reg-submit" type="submit">Submit</button>
        </div>
    </form>
    <p class="muted reg-login">Have an account? <a href="{{ route('login') }}"><u>Login</u></a></p>
@endsection
