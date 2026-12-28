@extends('layouts.app', ['heading' => 'Connect '.config('payments.providers.'.$provider), 'subheading' => 'Connect this merchant account so Paynorr can generate dynamic QR payments.'])
@section('content')
    <section class="card" style="max-width: 560px;">
        @if ($provider === 'bharatpe')
            @if (! empty($reconnect))
                <p class="muted" style="margin-top:0;">Login again to refresh the expired BharatPe session for {{ $reconnect->display_name ?: $reconnect->upi_id }}.</p>
            @endif
            <form method="POST" action="{{ route('services.connect', $provider) }}">
                @csrf
                <input type="hidden" name="mode" value="otp">
                <label for="phone">BharatPe merchant mobile</label>
                <input id="phone" name="phone" inputmode="numeric" maxlength="10" value="{{ old('phone', $reconnect->phone ?? '') }}" required>
                <p class="muted">Enter the registered merchant mobile. After OTP, merchant ID, name and UPI load automatically.</p>
                <button class="btn" style="margin-top: 16px;">Send OTP</button>
            </form>

            <details style="margin-top: 24px;">
                <summary>Advanced: access token</summary>
                <form method="POST" action="{{ route('services.connect', $provider) }}" style="margin-top: 12px;">
                    @csrf
                    <input type="hidden" name="mode" value="token">
                    <label for="token">Access token</label>
                    <textarea id="token" name="token" required placeholder="Paste TOKEN from business.bharatpe.in after login">{{ old('token') }}</textarea>
                    <label for="cookie">Cookie (optional)</label>
                    <textarea id="cookie" name="cookie" placeholder="Only needed for older BharatPe sessions">{{ old('cookie') }}</textarea>
                    <label for="merchantId">Merchant ID (optional)</label>
                    <input id="merchantId" name="merchantId" value="{{ old('merchantId') }}">
                    <button class="btn secondary" style="margin-top: 12px;">Connect with token</button>
                </form>
            </details>
        @elseif ($provider === 'paytm')
            @if (! empty($reconnect))
                <p class="muted" style="margin-top:0;">Login again to refresh the expired Paytm session for {{ $reconnect->display_name ?: $reconnect->upi_id }}.</p>
            @endif
            <form method="POST" action="{{ route('services.connect', $provider) }}">
                @csrf
                <input type="hidden" name="mode" value="password">
                <label for="phone">Paytm Business mobile</label>
                <input id="phone" name="phone" inputmode="numeric" maxlength="10" value="{{ old('phone', $reconnect->phone ?? '') }}" required>
                <label for="password">Password</label>
                <input id="password" name="password" type="password" autocomplete="current-password" required>
                <p class="muted">If Paytm asks for OTP, you will enter it on the next screen. MID and UPI are loaded automatically after login.</p>
                <button class="btn" style="margin-top: 16px;">Connect with password</button>
            </form>

            <details style="margin-top: 24px;">
                <summary>Advanced: cookie / helper</summary>
                <form method="POST" action="{{ route('services.connect', $provider) }}" style="margin-top: 12px;">
                    @csrf
                    <input type="hidden" name="mode" value="cookie">
                    <label for="cookie">Dashboard cookie</label>
                    <textarea id="cookie" name="cookie" required placeholder="Paste Cookie header from dashboard.paytm.com">{{ old('cookie') }}</textarea>
                    <button class="btn secondary" style="margin-top: 12px;">Connect with cookie</button>
                </form>
                <p class="muted" style="margin-top: 12px;">Extension import URL: <code>{{ route('services.paytm.import') }}</code></p>
                @if (! empty($importToken))
                    <label for="import_token">Token</label>
                    <input id="import_token" readonly value="{{ $importToken }}" onclick="this.select()">
                @endif
            </details>
        @else
            <form method="POST" action="{{ route('services.connect', $provider) }}">
                @csrf
                <label for="display_name">Name shown on the payment page</label>
                <input id="display_name" name="display_name" value="{{ old('display_name') }}" maxlength="80" required>
                <label for="phone">Merchant mobile</label>
                <input id="phone" name="phone" inputmode="numeric" maxlength="10" value="{{ old('phone') }}" required>
                @if (! in_array($provider, ['freecharge', 'sbi']))
                    <label for="upi_id">UPI ID</label>
                    <input id="upi_id" name="upi_id" value="{{ old('upi_id') }}" @if ($provider === 'googlepay') placeholder="9876543210-1@okaxis" @endif required>
                @endif
                @if ($provider === 'sbi')
                    <label for="username">Username</label>
                    <input id="username" name="username" value="{{ old('username') }}" required>
                    <label for="password">Password</label>
                    <input id="password" name="password" type="password" required>
                @elseif ($provider === 'googlepay')
                    <p class="muted">Customers pay this Google Pay UPI ID. After payment, post the Axis Bank credit SMS to <code>/api/instance/events/google-pay</code> with your API token. Checkout then confirms by UTR, or automatically when only one unused credit matches the QR amount.</p>
                    <label for="merchantId">Merchant ID (optional)</label>
                    <input id="merchantId" name="merchantId" value="{{ old('merchantId') }}">
                    <label for="cookie">Cookie (optional)</label>
                    <textarea id="cookie" name="cookie" placeholder="Not required. Google Pay confirmation uses the credit SMS and UTR.">{{ old('cookie') }}</textarea>
                @elseif ($provider === 'mobikwik')
                    <label for="Authorization">Authorization</label>
                    <textarea id="Authorization" name="Authorization" required>{{ old('Authorization') }}</textarea>
                @endif
                <button class="btn" style="margin-top: 16px;">Continue</button>
            </form>
        @endif
    </section>
@endsection
