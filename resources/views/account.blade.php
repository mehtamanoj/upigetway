@extends('layouts.app', ['title' => 'Profile', 'heading' => 'Edit Profile', 'subheading' => 'Edit personal profile and business profile.'])
@section('content')
    @php
        $user = auth()->user();
        $security = $errors->hasAny(['current_password', 'password']);
        $category = old('business_category', $user->business_category);
        $logo = $user->business_logo
            ? asset('uploads/business-logos/'.$user->business_logo)
            : asset('images/profile/default_logo.png');
    @endphp
    <div class="edit-profile-wrap">
        <div class="nav-profile" data-account-tabs>
            <div class="nav-header">Account</div>
            <div class="account-tabs">
                <button type="button" data-tab="profile" @class(['active' => ! $security])>Profile</button>
                <button type="button" data-tab="security" @class(['active' => $security])>Login &amp; Security</button>
            </div>
        </div>
        <div class="account-content">
            <div data-account-panel="profile" @if ($security) hidden @endif>
                <h2 class="title-lg">Personal Info</h2>
                <form method="POST" action="{{ route('account.update') }}" enctype="multipart/form-data">
                    @csrf @method('PUT')
                    <div class="title-divider"><span>Personal Info</span></div>
                    <div class="account-grid">
                        <div class="form-group">
                            <label for="name">Name</label>
                            <input id="name" name="name" type="text" placeholder="Enter your name" value="{{ old('name', $user->name) }}" minlength="3" required>
                        </div>
                        <div class="form-group">
                            <label for="mobile">Mobile no.</label>
                            <input id="mobile" type="text" value="{{ $user->mobile }}" disabled>
                        </div>
                        <div class="form-group">
                            <label for="email">Email Id</label>
                            <input id="email" type="text" placeholder="Enter your email id" value="{{ $user->email }}" disabled>
                        </div>
                    </div>

                    <div class="title-divider"><span>Business Profile</span></div>
                    <div class="logo-field">
                        <label for="business_logo">Business Logo</label>
                        <div class="logo-row">
                            <img class="profile-img" id="businessLogoPreview" src="{{ $logo }}" alt="Business Logo">
                            <label class="upload-logo" for="business_logo">Upload Logo</label>
                            <input class="sr-file" id="business_logo" name="business_logo" type="file" accept="image/png,image/jpeg,image/webp">
                        </div>
                    </div>

                    <div class="account-grid">
                        <div class="form-group">
                            <label for="company">Business Name<span class="req">*</span></label>
                            <input id="company" name="company" type="text" placeholder="Enter your name.." maxlength="95" value="{{ old('company', $user->company) }}" required>
                        </div>
                        <div class="form-group">
                            <label for="location">State<span class="req">*</span></label>
                            <select id="location" name="location" required>
                                <option value="">Select</option>
                                @foreach (config('business.states') as $state)
                                    <option value="{{ $state }}" @selected(old('location', $user->location) === $state)>{{ $state }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="website_url">Website URL<span class="req">*</span></label>
                            <input id="website_url" name="website_url" type="url" placeholder="http://example.com" maxlength="500" value="{{ old('website_url', $user->website_url) }}" required>
                            <span class="form-note">Note: <small>URL must include protocol (http / https)</small></span>
                        </div>
                        <div class="form-group">
                            <label for="app_url">App URL <small>(Playstore / Appstore URL)</small></label>
                            <input id="app_url" name="app_url" type="url" placeholder="http://example.com" maxlength="500" value="{{ old('app_url', $user->app_url) }}">
                            <span class="form-note">Note: <small>URL must include protocol (http / https)</small></span>
                        </div>
                        <div class="form-group">
                            <label for="whatsapp_no">Whatsapp no.<span class="req">*</span></label>
                            <input id="whatsapp_no" name="whatsapp_no" type="text" inputmode="numeric" maxlength="10" pattern="[0-9]{10}" placeholder="Enter your whatsapp no. .." value="{{ old('whatsapp_no', $user->whatsapp_no) }}" required>
                        </div>
                    </div>

                    <div class="category-head">
                        <span class="field-label">Business Category<span class="req">*</span></span>
                    </div>
                    <div class="category-grid">
                        @foreach (config('business.categories') as $value => $item)
                            <div class="category-item">
                                <input id="category{{ $loop->index }}" type="radio" name="business_category" value="{{ $value }}" @checked($category === $value) required>
                                <label for="category{{ $loop->index }}">
                                    <img src="{{ asset('images/profile/'.$item['icon'].'.png') }}" alt="">
                                    <span>{{ $item['label'] }}</span>
                                </label>
                            </div>
                        @endforeach
                    </div>
                    <button class="btn account-submit" type="submit">Update Profile</button>
                </form>
            </div>

            <div data-account-panel="security" @unless ($security) hidden @endunless>
                <h2 class="title-lg">Login &amp; Security</h2>
                <form method="POST" action="{{ route('profile.password') }}">
                    @csrf @method('PUT')
                    <div class="title-divider"><span>Password Settings</span></div>
                    <div class="account-grid single">
                        <div class="form-group">
                            <label for="current_password">Current Password</label>
                            <input id="current_password" name="current_password" type="password" placeholder="Enter current password" required>
                        </div>
                        <div class="form-group">
                            <label for="password">New Password</label>
                            <input id="password" name="password" type="password" placeholder="Enter new password" minlength="8" required>
                        </div>
                        <div class="form-group">
                            <label for="password_confirmation">Confirm Password</label>
                            <input id="password_confirmation" name="password_confirmation" type="password" placeholder="Enter new password again" minlength="8" required>
                        </div>
                    </div>
                    <button class="btn account-submit" type="submit">Change password</button>
                </form>
            </div>
        </div>
    </div>
    <script>
        const accountTabs = document.querySelectorAll('[data-account-tabs] [data-tab]');
        accountTabs.forEach((button) => {
            button.addEventListener('click', () => {
                accountTabs.forEach((item) => item.classList.toggle('active', item === button));
                document.querySelectorAll('[data-account-panel]').forEach((panel) => {
                    panel.hidden = panel.dataset.accountPanel !== button.dataset.tab;
                });
            });
        });
        document.getElementById('business_logo').addEventListener('change', (event) => {
            const file = event.target.files[0];
            if (!file) return;
            if (file.size > 2 * 1024 * 1024) {
                alert('Logo must be 2 MB or smaller.');
                event.target.value = '';
                return;
            }
            document.getElementById('businessLogoPreview').src = URL.createObjectURL(file);
        });
    </script>
@endsection
