@extends('layouts.app', ['heading' => 'Payment Settings', 'subheading' => 'Update account details, checkout theme, callback URL, password, and API token.'])
@section('content')
    <div class="grid two-col">
        <section class="card">
            <h2>Account</h2>
            <form method="POST" action="{{ route('profile.update') }}">
                @csrf @method('PUT')
                <label for="name">Name</label>
                <input id="name" name="name" value="{{ old('name', auth()->user()->name) }}" required>
                <label for="email">Email</label>
                <input id="email" name="email" type="email" value="{{ old('email', auth()->user()->email) }}" required>
                <label for="company">Company</label>
                <input id="company" name="company" value="{{ old('company', auth()->user()->company) }}">
                <label for="location">Location</label>
                <input id="location" name="location" value="{{ old('location', auth()->user()->location) }}">
                <label for="callback_url">HTTPS callback URL</label>
                <input id="callback_url" name="callback_url" type="url" value="{{ old('callback_url', auth()->user()->callback_url) }}">
                <label for="redirect_url">Redirect URL</label>
                <input id="redirect_url" name="redirect_url" type="url" value="{{ old('redirect_url', auth()->user()->redirect_url) }}" placeholder="https://example.com/paid">
                <p class="muted">Customers are sent here after payment, or when they cancel.</p>
                <label for="payment_theme">Checkout theme</label>
                <select id="payment_theme" name="payment_theme">
                    @foreach (['theme_default', 'theme_1', 'theme_2', 'theme_3'] as $theme)
                        <option value="{{ $theme }}" @selected(old('payment_theme', auth()->user()->payment_theme) === $theme)>{{ $theme }}</option>
                    @endforeach
                </select>
                <p class="muted">Subscription ends {{ auth()->user()->expiry?->toDateString() ?: 'not set' }}.</p>
                <button class="btn">Save profile</button>
            </form>
        </section>
        <div class="grid">
            <section class="card">
                <h2>Password</h2>
                <form method="POST" action="{{ route('profile.password') }}">
                    @csrf @method('PUT')
                    <label for="current_password">Current password</label>
                    <input id="current_password" name="current_password" type="password" required>
                    <label for="password">New password</label>
                    <input id="password" name="password" type="password" required>
                    <label for="password_confirmation">Confirm password</label>
                    <input id="password_confirmation" name="password_confirmation" type="password" required>
                    <button class="btn" style="margin-top: 16px;">Change password</button>
                </form>
            </section>
            <section class="card">
                <h2>API token</h2>
                <p class="muted" style="word-break: break-all;">{{ auth()->user()->user_token }}</p>
                <form method="POST" action="{{ route('profile.token') }}">
                    @csrf
                    <label for="token_password">Current password</label>
                    <input id="token_password" name="current_password" type="password" required>
                    <button class="btn secondary" style="margin-top: 16px;">Replace token</button>
                </form>
            </section>
        </div>
    </div>
@endsection
