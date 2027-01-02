@php
    $isAdminProfile = auth()->user()->isAdmin();
@endphp
@extends('layouts.app', [
    'heading' => $isAdminProfile ? 'Profile' : 'Payment Settings',
    'subheading' => $isAdminProfile ? 'Manage your account and security settings in one place' : 'Manage your payment settings and preferences in one place',
])
@section('content')
    @php
        $user = auth()->user();
        $hideCancel = (bool) old('hide_cancel_button', $user->hide_cancel_button);
        $upiApps = \App\Models\User::upiApps();
        $themes = ['theme_default' => 'Default', 'theme_1' => 'Teal', 'theme_2' => 'Blue', 'theme_3' => 'Dark'];
        $theme = old('payment_theme', $user->payment_theme);
        $theme = array_key_exists((string) $theme, $themes) ? $theme : 'theme_default';
        $security = $errors->hasAny(['current_password', 'password']);
    @endphp
    @if ($isAdminProfile)
    <div class="settings-tabs" data-settings-tabs>
        <button type="button" @class(['active' => ! $security]) data-tab="profile">Profile</button>
        <button type="button" @class(['active' => $security]) data-tab="security">Login &amp; Security</button>
    </div>

    <div data-tab-panel="profile" @if ($security) hidden @endif>
        <form class="card settings-panel" method="POST" action="{{ route('profile.update') }}">
            @csrf @method('PUT')
            <div class="settings-main">
                <h3>Checkout Settings</h3>
                <p>Choose how your QR payment page looks and where customers go after payment.</p>
                <hr>
                <div class="form-grid is-single">
                    <div>
                        <label for="redirect_url">Redirect URL</label>
                        <input id="redirect_url" name="redirect_url" type="url" value="{{ old('redirect_url', $user->redirect_url) }}" placeholder="https://example.com/paid">
                        <span class="form-note">Customers are sent here after payment, or when they cancel.</span>
                    </div>
                    <div>
                        <label for="callback_url">Webhook URL</label>
                        <input id="callback_url" name="callback_url" type="url" value="{{ old('callback_url', $user->callback_url) }}" placeholder="https://example.com/webhook">
                        <span class="form-note">Note: <small>URL must include protocol (https)</small></span>
                    </div>
                    <div>
                        <label for="payment_theme">Checkout Theme<span class="req">*</span></label>
                        <select id="payment_theme" name="payment_theme">
                            @foreach ($themes as $value => $label)
                                <option value="{{ $value }}" @selected($theme === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <h3 class="settings-next">Account Details</h3>
                <p>Subscription ends {{ $user->expiry ? $user->expiry->format('d-m-Y') : 'not set' }}.</p>
                <hr>
                <div class="form-grid">
                    <div>
                        <label for="name">Name<span class="req">*</span></label>
                        <input id="name" name="name" value="{{ old('name', $user->name) }}" required>
                    </div>
                    <div>
                        <label for="email">Email<span class="req">*</span></label>
                        <input id="email" name="email" type="email" value="{{ old('email', $user->email) }}" required>
                    </div>
                    <div>
                        <label for="company">Company</label>
                        <input id="company" name="company" value="{{ old('company', $user->company) }}">
                    </div>
                    <div>
                        <label for="location">Location</label>
                        <input id="location" name="location" value="{{ old('location', $user->location) }}">
                    </div>
                </div>
                <button class="btn form-submit">Save Settings</button>
            </div>
            <div class="settings-preview">
                <div class="checkout-preview {{ $theme }}" id="checkoutPreview" aria-hidden="true">
                    <div class="cp-card">
                        <div class="cp-head"><strong>{{ $user->company ?: $user->name }}</strong><span>Scan to pay ₹ 100</span></div>
                        <div class="cp-qr">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><path d="M14 14h3v3h-3zM21 14v.01M14 21h.01M17 18v3M21 18v3"/></svg>
                        </div>
                        <div class="cp-foot">Valid until <b>1:41</b></div>
                    </div>
                    <span class="cp-cancel">Cancel the Transaction</span>
                </div>
            </div>
        </form>
    </div>

    <div data-tab-panel="security" @unless ($security) hidden @endunless>
        <div class="settings-pair">
            <form class="card settings-panel is-plain" method="POST" action="{{ route('profile.password') }}">
                @csrf @method('PUT')
                <div class="settings-main">
                    <h3>Password</h3>
                    <p>Change the password you use to sign in.</p>
                    <hr>
                    <div class="form-grid is-single">
                        <div>
                            <label for="current_password">Current Password<span class="req">*</span></label>
                            <input id="current_password" name="current_password" type="password" placeholder="Enter current password" required>
                        </div>
                        <div>
                            <label for="password">New Password<span class="req">*</span></label>
                            <input id="password" name="password" type="password" placeholder="Enter new password" minlength="8" required>
                        </div>
                        <div>
                            <label for="password_confirmation">Confirm Password<span class="req">*</span></label>
                            <input id="password_confirmation" name="password_confirmation" type="password" placeholder="Enter new password again" minlength="8" required>
                        </div>
                    </div>
                    <button class="btn form-submit">Change Password</button>
                </div>
            </form>
            <form class="card settings-panel is-plain" method="POST" action="{{ route('profile.token') }}">
                @csrf
                <div class="settings-main">
                    <h3>API Key</h3>
                    <p>Your current API key will stop working after replacement.</p>
                    <hr>
                    <div class="form-grid is-single">
                        <div>
                            <label for="api_token">Key</label>
                            <input id="api_token" type="text" value="{{ $user->user_token }}" disabled>
                        </div>
                        <div>
                            <label for="token_password">Current Password<span class="req">*</span></label>
                            <input id="token_password" name="current_password" type="password" placeholder="Enter current password" required>
                        </div>
                    </div>
                    <button class="btn outline form-submit">Replace API Key</button>
                </div>
            </form>
        </div>
    </div>
    <script>
        const tabs = document.querySelector('[data-settings-tabs]');
        tabs?.querySelectorAll('[data-tab]').forEach((button) => {
            button.addEventListener('click', () => {
                tabs.querySelectorAll('[data-tab]').forEach((item) => item.classList.toggle('active', item === button));
                document.querySelectorAll('[data-tab-panel]').forEach((panel) => {
                    panel.hidden = panel.getAttribute('data-tab-panel') !== button.dataset.tab;
                });
            });
        });
        if (location.hash === '#security') tabs?.querySelector('[data-tab="security"]')?.click();
        document.getElementById('payment_theme').addEventListener('change', (event) => {
            document.getElementById('checkoutPreview').className = 'checkout-preview ' + event.target.value;
        });
    </script>
    @else
    <section class="card card-border pay-settings-card">
        <div class="card-body">
            <div class="row">
                <div class="col-md-8 flex-column">
                    <h3 class="mb-1 content-heading">Cancel Button Setting</h3>
                    <p class="text-muted mb-2">If you want to hide the cancel button on the QR page, you can toggle the switch below.</p>
                    <div class="row">
                        <div class="col-lg-12"><hr></div>
                        <div class="col-lg-12">
                            <p class="text-muted mt-2"></p>
                            <div class="pay-switch-list">
                                <form class="cancel-switch-form" method="POST" action="{{ route('profile.cancel') }}">
                                    @csrf @method('PUT')
                                    <input type="hidden" name="hide_cancel_button" value="0">
                                    <div class="form-check form-switch d-flex flex-row ps-0">
                                        <label class="form-check-label" for="setting_hide_cancel_btn" style="font-size: 1rem;">Button Show</label>
                                        <input class="mx-2 form-check-input" id="setting_hide_cancel_btn" type="checkbox" name="hide_cancel_button" value="1" @checked($hideCancel)>
                                        <label class="form-check-label" for="setting_hide_cancel_btn">Button Hide</label>
                                    </div>
                                </form>
                                <form method="POST" action="{{ route('profile.upi-apps') }}" id="upiAppForm">
                                    @csrf @method('PUT')
                                    @foreach ($upiApps as $appKey => $appName)
                                        @php
                                            $oldHide = old('hide_apps.'.$appKey);
                                            $appHidden = $oldHide === null ? ! $user->upiAppVisible($appKey) : (string) $oldHide === '1';
                                        @endphp
                                        <div class="upi-app-block">
                                            <p class="upi-app-name">{{ $appName }}</p>
                                            <div class="form-check form-switch d-flex flex-row ps-0">
                                                <label class="form-check-label" for="upi_{{ $appKey }}" style="font-size: 1rem;">Button Show</label>
                                                <input type="hidden" name="hide_apps[{{ $appKey }}]" value="0">
                                                <input class="mx-2 form-check-input" id="upi_{{ $appKey }}" type="checkbox" name="hide_apps[{{ $appKey }}]" value="1" @checked($appHidden)>
                                                <label class="form-check-label" for="upi_{{ $appKey }}">Button Hide</label>
                                            </div>
                                        </div>
                                    @endforeach
                                </form>
                            </div>
                            <p></p>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="d-flex justify-content-center align-items-center flex-column">
                        <div class="qr-preview border rounded-4 mt-5 mt-md-0 mx-md-0 mx-5 w-100">
                            <img class="w-100" src="{{ asset('images/qr_cancel_btn.png') }}" alt="Woocommerce Logo">
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
    <link rel="stylesheet" href="{{ asset('css/sweetalert2.min.css') }}">
    <script src="{{ asset('js/sweetalert2.min.js') }}"></script>
    <script>
        const cancelToggle = document.getElementById('setting_hide_cancel_btn');
        cancelToggle?.addEventListener('change', () => {
            cancelToggle.form.submit();
        });
        document.getElementById('upiAppForm')?.querySelectorAll('input[type="checkbox"]').forEach((input) => {
            input.addEventListener('change', () => input.form.submit());
        });
        @if (session('payment_setting_alert'))
            Swal.fire({
                icon: 'success',
                text: 'Payment Setting update successfully',
                confirmButtonText: 'Ok, Got It!',
                confirmButtonColor: '#105e4a'
            });
        @endif
    </script>
    @endif
@endsection
