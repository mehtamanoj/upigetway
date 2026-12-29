@php
    $merchantName = [
        'paytm' => 'Paytm for Business',
        'hdfc' => 'HDFC Bank SmartHub Vyapar',
        'phonepe' => 'PhonePe Business',
        'sbi' => 'YONO SBI Merchant',
        'bharatpe' => 'BharatPe for Merchants',
        'googlepay' => 'Google Pay for Business',
    ][$provider] ?? config('payments.providers.'.$provider);
    $otpHeading = in_array($provider, ['paytm', 'hdfc', 'sbi']) ? $merchantName.' Verify OTP' : 'Verify '.$merchantName.' OTP';
    $otpSub = match ($provider) {
        'paytm' => 'Enter the OTP received on your phone within 1–2 minutes and click on submit to proceed.',
        'bharatpe' => 'Enter the 4-digit OTP received on your phone and click on submit to proceed.',
        'hdfc' => 'Enter the OTP received on your phone and your mPIN, then click on submit to proceed.',
        default => 'Enter the OTP received on your phone and click on submit to proceed.',
    };
@endphp
@extends('layouts.app', ['heading' => $otpHeading, 'subheading' => $otpSub])
@section('back')
    @include('services.partials.back')
@endsection
@section('content')
    <section class="card connect-card">
        <form class="connect-inner" method="POST" action="{{ route('services.verify', $provider) }}">
            @csrf
            @if ($retry ?? false)
                <p>Paytm accepted your OTP, but the merchant details could not be loaded. Retry without a new OTP, or go back to start a fresh login.</p>
            @else
                <div class="connect-field">
                    <label for="otp">OTP<span class="req">*</span></label>
                    <input id="otp" name="otp" inputmode="numeric" maxlength="8" autocomplete="one-time-code" value="{{ old('otp') }}" placeholder="Enter One Time Password" required>
                </div>
            @endif
            @if ($provider === 'hdfc')
                <div class="connect-field">
                    <label for="pin">mPIN<span class="req">*</span></label>
                    <input id="pin" name="pin" type="password" inputmode="numeric" maxlength="6" autocomplete="off" placeholder="Enter SmartHub Vyapar mPIN" required>
                </div>
            @endif
            <div class="connect-actions">
                <button class="btn" type="submit">{{ ($retry ?? false) ? 'Retry' : 'Submit' }}</button>
            </div>
        </form>
    </section>

    @include('services.partials.guide')
@endsection
