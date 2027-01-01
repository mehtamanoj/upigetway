@php
    $guideIcons = [
        'paytm' => 'paytm.png', 'hdfc' => 'hdfc.png', 'phonepe' => 'phonepe.png', 'sbi' => 'sbi.png',
        'bharatpe' => 'bharatpe.png', 'googlepay' => 'googlepay.png', 'freecharge' => 'freecharge.png',
        'mobikwik' => 'mobikwik.svg', 'upi' => 'upi.png',
    ];
    $guideIcon = $guideIcons[$provider] ?? 'upi.png';
    $play = fn (string $q) => 'https://play.google.com/store/search?q='.urlencode($q).'&c=apps';
    $open = ['app', 'Open Merchant App', 'Download', $merchantName.' App', $play($merchantName), 'on Play Store. Login or create an account in the app.'];
    $enable = ['toggle', 'Enable Merchant', 'Open', 'Multi Merchant', route('services.multi'), 'and enable the connected merchant to start receiving payments.'];
    $details = ['form', 'Enter Details', 'Enter your business name and registered mobile number in the form above.'];
    $upiStep = ['qr', 'Add UPI ID', 'Copy your UPI ID from the '.$merchantName.' app and enter it in the form above.'];
    $otpStep = ['otp', 'Verify OTP', 'Click "Send OTP" and enter the OTP received on your registered mobile number.'];

    $guides = [
        'paytm' => [
            'If you face a problem in creating a Paytm for Business account, contact your local Paytm agent.',
            [
                $open,
                ['form', 'Enter Login Details', 'Enter your Paytm for Business mobile number and account password in the form above.'],
                ['otp', 'Verify OTP', 'If Paytm asks for an OTP, enter the SMS OTP on the next screen within 1–2 minutes.'],
                ['check', 'Account Loaded', 'Your merchant ID, business name and UPI ID are loaded automatically after login.'],
                $enable,
            ],
        ],
        'hdfc' => [
            'If you face a problem in creating an HDFC Bank SmartHub Vyapar account, contact your home branch.',
            [
                $open,
                $details,
                $upiStep,
                ['otp', 'Verify OTP & mPIN', 'Click "Send OTP" and enter the OTP along with your SmartHub Vyapar mPIN.'],
                $enable,
            ],
        ],
        'phonepe' => [
            'If you face a problem in creating a PhonePe Business account, contact your local PhonePe agent.',
            [
                $open,
                $details,
                $upiStep,
                $otpStep,
                ['store', 'Choose Store', 'Select the PhonePe store that should receive payments and click "Submit".'],
                $enable,
            ],
        ],
        'sbi' => [
            'If you face a problem in creating a YONO SBI Merchant account, contact your home branch.',
            [
                $open,
                $details,
                ['lock', 'Enter Credentials', 'Enter your YONO SBI Merchant username and password, then click "Submit".'],
                ['qr', 'UPI ID Loaded', 'Your merchant UPI ID is loaded automatically after a successful login.'],
                $enable,
            ],
        ],
        'bharatpe' => [
            'If you face a problem in creating a BharatPe for Merchants account, contact BharatPe support.',
            [
                $open,
                ['form', 'Enter Mobile No.', 'Enter the mobile number registered with your BharatPe merchant account.'],
                ['otp', 'Verify OTP', 'Click "Send OTP" and enter the 4-digit OTP received on your mobile number.'],
                ['check', 'Account Loaded', 'Your merchant ID, business name and UPI ID are loaded automatically after verification.'],
                $enable,
            ],
        ],
        'googlepay' => [
            'Google Pay payments are confirmed using the Axis Bank credit SMS and UTR.',
            [
                $open,
                $details,
                $upiStep,
                ['sms', 'Forward Credit SMS', 'After a payment, post the Axis Bank credit SMS to /api/instance/events/google-pay with your API token.'],
                ['check', 'Payment Confirmed', 'Checkout confirms the payment by UTR, or automatically when only one unused credit matches the QR amount.'],
                $enable,
            ],
        ],
        'freecharge' => [
            'If you face a problem in creating a Freecharge account, contact Freecharge support.',
            [
                $open,
                $details,
                $otpStep,
                ['qr', 'UPI ID Loaded', 'Your primary UPI ID is loaded automatically after verification.'],
                $enable,
            ],
        ],
        'mobikwik' => [
            'If you face a problem in creating a MobiKwik account, contact MobiKwik support.',
            [
                $open,
                $details,
                $upiStep,
                ['lock', 'Add Authorization', 'Enter the authorization token of your logged-in MobiKwik session and click "Submit".'],
                $enable,
            ],
        ],
        'upi' => [
            'Direct UPI shows a QR code for your UPI ID. You can use a UPI ID from any UPI app.',
            [
                ['app', 'Open UPI App', 'Open your UPI app and find the UPI ID linked to your account.'],
                $details,
                ['qr', 'Add UPI ID', 'Enter that UPI ID in the form above and click "Submit".'],
                $enable,
            ],
        ],
    ];
    [$guideNote, $guideSteps] = $guides[$provider] ?? [
        'If you face a problem in creating a '.$merchantName.' account, contact '.$merchantName.' support.',
        [$open, $details, $upiStep, $enable],
    ];
    $glyphs = [
        'app' => '<rect x="6" y="2" width="12" height="20" rx="2"/><path d="M11 18h2"/>',
        'form' => '<rect x="4" y="3" width="16" height="18" rx="2"/><path d="M8 8h8M8 12h8M8 16h5"/>',
        'otp' => '<rect x="3" y="7" width="18" height="10" rx="2"/><path d="M7 12h.01M10.5 12h.01M14 12h.01M17 12h.01"/>',
        'qr' => '<rect x="4" y="4" width="6" height="6"/><rect x="14" y="4" width="6" height="6"/><rect x="4" y="14" width="6" height="6"/><path d="M14 14h2v2h-2zM18 18h2v2h-2zM18 14h2M14 18v2"/>',
        'lock' => '<rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/>',
        'store' => '<path d="M3 9l2-5h14l2 5M4 9v11h16V9M3 9h18M9 20v-6h6v6"/>',
        'sms' => '<path d="M4 5h16v11H8l-4 4z"/><path d="M8 9h8M8 12h5"/>',
        'check' => '<circle cx="12" cy="12" r="9"/><path d="M8 12l3 3 5-6"/>',
        'toggle' => '<rect x="2" y="7" width="20" height="10" rx="5"/><circle cx="17" cy="12" r="3"/>',
    ];
@endphp
<div class="guide-head">
    <h4>How to connect {{ $merchantName }} with Upistore ?</h4>
    <p>Follow the below steps to connect your {{ $merchantName }} account.</p>
</div>
<section class="card guide-card">
    <div class="card guide-note">
        <span class="guide-badge">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
        </span>
        <div>{{ $guideNote }}</div>
    </div>
    <div class="guide-steps">
        @foreach ($guideSteps as $i => $step)
            <div class="guide-step">
                <div class="guide-art" aria-hidden="true">
                    <div class="guide-phone">
                        <div class="guide-phone-top">
                            <img src="{{ asset('images/merchant/'.$guideIcon) }}" alt="">
                            <span>{{ $merchantName }}</span>
                        </div>
                        <div class="guide-phone-body">
                            <span class="guide-glyph">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">{!! $glyphs[$step[0]] !!}</svg>
                            </span>
                            <strong>{{ $step[1] }}</strong>
                            <i></i><i class="short"></i>
                            <b>Step {{ $i + 1 }}</b>
                        </div>
                    </div>
                </div>
                <p>
                    {{ $i + 1 }}. {{ $step[2] }}
                    @isset($step[3])
                        <a href="{{ $step[4] }}" @if (str_starts_with($step[4], 'https://play.google.com')) target="_blank" rel="noopener" @endif>{{ $step[3] }}</a> {{ $step[5] }}
                    @endisset
                </p>
            </div>
        @endforeach
    </div>
</section>
