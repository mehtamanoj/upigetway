@extends('layouts.app', ['heading' => 'Verify '.config('payments.providers.'.$provider), 'subheading' => 'Enter the OTP to finish connecting this merchant account.'])
@section('content')
    <section class="card" style="max-width: 420px;">
        <form method="POST" action="{{ route('services.verify', $provider) }}">
            @csrf
            <label for="otp">OTP</label>
            <input id="otp" name="otp" inputmode="numeric" value="{{ old('otp') }}" required>
            @if ($provider === 'paytm')
                <p class="muted">Enter the SMS OTP within about 1–2 minutes. If it fails, go back and login with password again for a new OTP.</p>
            @endif
            @if ($provider === 'bharatpe')
                <p class="muted">Enter the 4-digit SMS OTP. Merchant ID and UPI are loaded automatically after verification.</p>
            @endif
            @if ($provider === 'hdfc')
                <label for="pin">PIN</label>
                <input id="pin" name="pin" inputmode="numeric" value="{{ old('pin') }}" required>
            @endif
            <button class="btn" style="margin-top: 16px;">Verify</button>
        </form>
    </section>
@endsection
