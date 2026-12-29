@extends('layouts.app', [
    'heading' => 'API Credentials',
    'subheading' => 'Generate, manage, and revoke API credentials for secure and seamless integration with our platform',
])
@section('content')
    @php
        $user = auth()->user();
        $createUrl = url('/api/create-order');
        $statusUrl = url('/api/check-order-status');
        $token = $user->user_token;
    @endphp
    @php
        $theme = in_array($user->payment_theme, ['theme_default', 'theme_1', 'theme_2', 'theme_3'], true) ? $user->payment_theme : 'theme_default';
        $sample = [
            'amount' => '(pass in create order request)',
            'order_id' => '(pass in create order request)',
            'customer_mobile' => '(pass in create order request)',
            'customerName' => '(customer name)',
            'virtualPaymentAddr' => '(upi id of customer if payment is success)',
            'collectionMode' => '(payment app used by customer)',
            'remark1' => '(pass in create order request)',
            'remark2' => '(pass in create order request)',
            'status' => '(SUCCESS / FAILURE)',
            'utr' => '(UTR number if payment is success)',
            'additionalInfo' => '(extra payment details from the merchant app, if available)',
        ];
    @endphp
    <div class="api-keys-block">
        <section class="card cred-card">
            <div class="cred-icon"><img src="{{ asset('images/api/key.svg') }}" alt=""></div>
            <div class="cred-body">
                <h3>API Key</h3>
                <div class="cred-row">
                    <div>
                        <label for="api_key">Key<span class="req">*</span></label>
                        <input id="api_key" type="text" value="{{ $token }}" disabled>
                    </div>
                    <div class="cred-actions">
                        <button class="btn" type="button" data-cred-open>Change Credentials</button>
                        <button class="btn outline cred-copy" type="button" data-copy="{{ $token }}" data-copy-icon aria-label="Copy API key" title="Copy API key">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="9" y="9" width="13" height="13" rx="2" ry="2"/><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"/></svg>
                        </button>
                    </div>
                </div>
            </div>
        </section>

        <section class="card cred-card">
            <div class="cred-icon"><img src="{{ asset('images/api/webhook.svg') }}" alt=""></div>
            <div class="cred-body">
                <h3>Webhook URL</h3>
                <form class="cred-row is-webhook" method="POST" action="{{ route('profile.update') }}" onsubmit="return confirm('Are you sure you want to update the webhook URL?');">
                    @csrf @method('PUT')
                    @foreach (['name', 'email', 'company', 'location', 'redirect_url'] as $field)
                        <input type="hidden" name="{{ $field }}" value="{{ $user->{$field} }}">
                    @endforeach
                    <input type="hidden" name="payment_theme" value="{{ $theme }}">
                    <div>
                        <label for="callback_url">Webhook URL<span class="req">*</span></label>
                        <input id="callback_url" type="text" name="callback_url" value="{{ old('callback_url', $user->callback_url) }}" maxlength="2048">
                        <span class="cred-note">Note: <small>URL must include protocol (https)</small></span>
                    </div>
                    <div class="cred-actions">
                        <button class="btn">Update Webhook</button>
                    </div>
                </form>
                <div class="cred-sample">
                    <strong class="cred-sample-title">Webhook Sample</strong>
                    <div><strong>Content-Type:</strong> application/x-www-form-urlencoded</div>
                    <strong>POST Data :</strong>
                    <div>
                        @foreach ($sample as $field => $meaning)
                            {{ $field }}={{ $meaning }}@unless ($loop->last)<br>@endunless
                        @endforeach
                    </div>
                </div>
            </div>
        </section>

        <div class="terms-modal" id="cred-modal" @unless ($errors->has('current_password')) hidden @endunless>
            <form class="terms-dialog ticket-form" method="POST" action="{{ route('profile.token') }}" role="dialog" aria-modal="true" aria-labelledby="cred-title">
                @csrf
                <div class="terms-head">
                    <h5 id="cred-title">Change Credentials</h5>
                    <button type="button" class="terms-close" data-cred-close aria-label="Close">
                        <svg viewBox="0 0 16 16"><path d="M.293.293a1 1 0 0 1 1.414 0L8 6.586 14.293.293a1 1 0 1 1 1.414 1.414L9.414 8l6.293 6.293a1 1 0 0 1-1.414 1.414L8 9.414l-6.293 6.293a1 1 0 0 1-1.414-1.414L6.586 8 .293 1.707a1 1 0 0 1 0-1.414z"/></svg>
                    </button>
                </div>
                <div class="terms-body">
                    <p class="cred-warning">Your current API key will stop working. Enter your password to generate a new one.</p>
                    <div class="connect-field">
                        <label for="token_password">Current password<span class="req">*</span></label>
                        <input id="token_password" name="current_password" type="password" autocomplete="current-password" required>
                        @error('current_password')
                            <p class="cred-error">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
                <div class="terms-foot">
                    <button class="btn">Yes, change it!</button>
                </div>
            </form>
        </div>
        <script>
            const credModal = document.getElementById('cred-modal');
            const toggleCred = (open) => {
                credModal.hidden = ! open;
                document.body.classList.toggle('modal-open', open);
                if (open) document.getElementById('token_password').focus();
            };
            document.querySelector('[data-cred-open]').addEventListener('click', () => toggleCred(true));
            document.querySelector('[data-cred-close]').addEventListener('click', () => toggleCred(false));
            credModal.addEventListener('click', (event) => { if (event.target === credModal) toggleCred(false); });
            document.addEventListener('keydown', (event) => { if (event.key === 'Escape' && ! credModal.hidden) toggleCred(false); });
            window.addEventListener('hashchange', () => toggleCred(false));
            if (! credModal.hidden) document.body.classList.add('modal-open');
        </script>
    </div>

    @include('developers.docs')
@endsection
