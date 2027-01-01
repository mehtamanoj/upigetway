@php
    $merchantName = [
        'paytm' => 'Paytm for Business',
        'hdfc' => 'HDFC Bank SmartHub Vyapar',
        'phonepe' => 'PhonePe Business',
        'sbi' => 'YONO SBI Merchant',
        'bharatpe' => 'BharatPe for Merchants',
        'googlepay' => 'Google Pay for Business',
    ][$provider] ?? config('payments.providers.'.$provider);
    $backUrl = route('services.index').'#merchant-list';
    $usesOtp = in_array($provider, ['bharatpe', 'hdfc', 'phonepe', 'freecharge']);
    $advancedOpen = $errors->hasAny(['token', 'cookie', 'merchantId']);
@endphp
@extends('layouts.app', ['heading' => $merchantName.' Login', 'subheading' => 'Enter the '.$merchantName.' account details and verify to connect '.$merchantName.' with the Upistore.'])
@section('back')
    @include('services.partials.back')
@endsection
@section('content')
    <section class="card connect-card">
        <form class="connect-inner" id="connect-form" method="POST" action="{{ route('services.connect', $provider) }}" data-connect-form>
            @csrf
            <div class="connect-field">
                <label for="upi_merchant">UPI Merchant<span class="req">*</span></label>
                <select id="upi_merchant" disabled><option>{{ $merchantName }}</option></select>
            </div>
            @if (! empty($reconnect) && in_array($provider, ['bharatpe', 'paytm'], true))
                <p class="connect-help">Login again to refresh the expired {{ $provider === 'bharatpe' ? 'BharatPe' : 'Paytm' }} session for {{ $reconnect->display_name ?: $reconnect->upi_id }}.</p>
            @endif
            @if ($provider === 'bharatpe')
                <input type="hidden" name="mode" value="otp">
                <div class="connect-field">
                    <label for="phone">Merchant Mobile no.<span class="req">*</span></label>
                    <input id="phone" name="phone" inputmode="numeric" maxlength="10" autocomplete="off" value="{{ old('phone', $reconnect->phone ?? '') }}" placeholder="Enter BharatPe Merchant Mobile no." required>
                </div>
            @elseif ($provider === 'paytm')
                <input type="hidden" name="mode" value="password">
                <div class="connect-field">
                    <label for="phone">Merchant Mobile no.<span class="req">*</span></label>
                    <input id="phone" name="phone" inputmode="numeric" maxlength="10" autocomplete="off" value="{{ old('phone', $reconnect->phone ?? '') }}" placeholder="Enter Paytm for Business Mobile no." required>
                </div>
                <div class="connect-field">
                    <label for="password">User Password<span class="req">*</span></label>
                    <input id="password" name="password" type="password" autocomplete="current-password" placeholder="Enter Paytm for Business account password" required>
                </div>
            @else
                <div class="connect-field">
                    <label for="display_name">Business Name<span class="req">*</span></label>
                    <input id="display_name" name="display_name" value="{{ old('display_name') }}" maxlength="80" autocomplete="off" placeholder="Enter name shown on the payment page" required>
                </div>
                <div class="connect-field">
                    <label for="phone">Merchant Mobile no.<span class="req">*</span></label>
                    <input id="phone" name="phone" inputmode="numeric" maxlength="10" autocomplete="off" value="{{ old('phone') }}" placeholder="Enter {{ $merchantName }} Mobile no." required>
                </div>
                @if (! in_array($provider, ['freecharge', 'sbi']))
                    <div class="connect-field">
                        <label for="upi_id">Merchant UPI ID<span class="req">*</span></label>
                        <input id="upi_id" name="upi_id" value="{{ old('upi_id') }}" autocomplete="off" placeholder="{{ $provider === 'googlepay' ? '9876543210-1@okaxis' : 'Enter Merchant UPI ID' }}" required>
                    </div>
                @endif
                @if ($provider === 'sbi')
                    <div class="connect-field">
                        <label for="username">Username<span class="req">*</span></label>
                        <input id="username" name="username" value="{{ old('username') }}" autocomplete="off" placeholder="Enter YONO SBI Merchant username" required>
                    </div>
                    <div class="connect-field">
                        <label for="password">Password<span class="req">*</span></label>
                        <input id="password" name="password" type="password" autocomplete="current-password" placeholder="Enter YONO SBI Merchant password" required>
                    </div>
                @elseif ($provider === 'mobikwik')
                    <div class="connect-field">
                        <label for="Authorization">Authorization<span class="req">*</span></label>
                        <textarea id="Authorization" name="Authorization" placeholder="Enter MobiKwik authorization token" required>{{ old('Authorization') }}</textarea>
                    </div>
                @endif
            @endif
            <div class="connect-actions">
                <button class="btn" type="submit">{{ $usesOtp ? 'Send OTP' : 'Submit' }}</button>
                <a class="btn outline" href="{{ $backUrl }}">Back</a>
            </div>
        </form>
    </section>

    @include('services.partials.guide')

    @if (in_array($provider, ['bharatpe', 'paytm', 'googlepay']))
        <details class="card connect-card connect-advanced" @if ($advancedOpen) open @endif>
            <summary>{{ ['bharatpe' => 'Advanced: connect with access token', 'paytm' => 'Advanced: connect with cookie / helper', 'googlepay' => 'Advanced: optional details'][$provider] }}</summary>
            <div class="connect-inner">
                @if ($provider === 'bharatpe')
                    <form method="POST" action="{{ route('services.connect', $provider) }}" data-connect-form>
                        @csrf
                        <input type="hidden" name="mode" value="token">
                        <div class="connect-field">
                            <label for="token">Access token<span class="req">*</span></label>
                            <textarea id="token" name="token" required placeholder="Paste TOKEN from business.bharatpe.in after login">{{ old('token') }}</textarea>
                        </div>
                        <div class="connect-field">
                            <label for="cookie">Cookie (optional)</label>
                            <textarea id="cookie" name="cookie" placeholder="Only needed for older BharatPe sessions">{{ old('cookie') }}</textarea>
                        </div>
                        <div class="connect-field">
                            <label for="merchantId">Merchant ID (optional)</label>
                            <input id="merchantId" name="merchantId" value="{{ old('merchantId') }}" placeholder="Enter Merchant ID">
                        </div>
                        <div class="connect-actions"><button class="btn" type="submit">Connect with token</button></div>
                    </form>
                @elseif ($provider === 'paytm')
                    <form method="POST" action="{{ route('services.connect', $provider) }}" data-connect-form>
                        @csrf
                        <input type="hidden" name="mode" value="cookie">
                        <div class="connect-field">
                            <label for="cookie">Dashboard cookie<span class="req">*</span></label>
                            <textarea id="cookie" name="cookie" required placeholder="Paste Cookie header from dashboard.paytm.com">{{ old('cookie') }}</textarea>
                        </div>
                        <div class="connect-actions"><button class="btn" type="submit">Connect with cookie</button></div>
                    </form>
                    <p class="connect-help">Extension import URL: <code>{{ route('services.paytm.import') }}</code></p>
                    @if (! empty($importToken))
                        <div class="connect-field" style="margin: 16px 0 0;">
                            <label for="import_token">Token</label>
                            <input id="import_token" readonly value="{{ $importToken }}" onclick="this.select()">
                        </div>
                    @endif
                @else
                    <div class="connect-field">
                        <label for="merchantId">Merchant ID (optional)</label>
                        <input id="merchantId" name="merchantId" form="connect-form" value="{{ old('merchantId') }}" placeholder="Enter Merchant ID">
                    </div>
                    <div class="connect-field">
                        <label for="cookie">Cookie (optional)</label>
                        <textarea id="cookie" name="cookie" form="connect-form" placeholder="Not required. Google Pay confirmation uses the credit SMS and UTR.">{{ old('cookie') }}</textarea>
                    </div>
                    <div class="connect-actions"><button class="btn" type="submit" form="connect-form">Submit</button></div>
                @endif
            </div>
        </details>
    @endif

    <div class="terms-modal" id="connect-terms" hidden>
        <div class="terms-dialog" role="dialog" aria-modal="true" aria-labelledby="connect-terms-title">
            <div class="terms-head">
                <h5 id="connect-terms-title">Terms and Conditions</h5>
                <button type="button" class="terms-close" data-connect-close aria-label="Close">
                    <svg viewBox="0 0 16 16"><path d="M.293.293a1 1 0 0 1 1.414 0L8 6.586 14.293.293a1 1 0 1 1 1.414 1.414L9.414 8l6.293 6.293a1 1 0 0 1-1.414 1.414L8 9.414l-6.293 6.293a1 1 0 0 1-1.414-1.414L6.586 8 .293 1.707a1 1 0 0 1 0-1.414z"/></svg>
                </button>
            </div>
            <div class="terms-body">
                <h6 class="permit-title">Upistore is requesting permission to do the following:</h6>
                <div class="terms-item permit-item">
                    <img src="{{ asset('images/merchant/term-1.svg') }}" alt="">
                    <div>
                        @if ($provider === 'upi')
                            <h5>Generate QR for Direct UPI</h5>
                            <p>Payments made through the QR code go to your UPI ID.</p>
                        @else
                            <h5>Read {{ $merchantName }} Transaction</h5>
                            <p>Includes incoming payments received on your merchant account.</p>
                        @endif
                    </div>
                </div>
                <hr class="permit-line">
                <div class="terms-check">
                    <input type="checkbox" id="accept-provider" checked data-connect-check>
                    <label for="accept-provider">I have read and accept to the terms and conditions of {{ $merchantName }}.</label>
                </div>
                <div class="terms-check">
                    <input type="checkbox" id="accept-upi-store" checked data-connect-check>
                    <label for="accept-upi-store">I have read and accept to the <a href="{{ url('/') }}" target="_blank" rel="noopener">terms and conditions</a> of Upistore</label>
                </div>
            </div>
            <div class="terms-foot">
                <button class="btn" type="button" data-connect-accept>Agree and Continue</button>
            </div>
        </div>
    </div>
@endsection
