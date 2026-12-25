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
    <section class="card">
        <div class="step">
            <div class="step-num">01</div>
            <div>
                <div class="cred-head">
                    <h2>API Key</h2>
                    <button class="copy-link" type="button" data-copy="{{ $token }}">Copy API KEY</button>
                </div>
                <p class="muted">Use this key in create-order and check-status requests. Replace it from Payment Settings if it is exposed.</p>
                <label for="api_key">Key*</label>
                <div class="key-row">
                    <input id="api_key" class="token-box token" readonly value="{{ $token }}" onclick="this.select()">
                    <a class="btn" href="{{ route('profile.edit') }}">Change Credentials</a>
                    <button class="btn secondary" type="button" data-copy="{{ $token }}">Copy</button>
                </div>
            </div>
        </div>
    </section>
    <section class="card" style="margin-top: 16px;">
        <div class="step">
            <div class="step-num">02</div>
            <div>
                <h2>Webhook URL</h2>
                <p class="muted">Successful payments are posted to this URL as form fields, including status, order_id, amount, and utr.</p>
                <label>Webhook URL*</label>
                <div class="key-row">
                    <div class="token-box">{{ $user->callback_url ?: 'Not set' }}</div>
                    <a class="btn" href="{{ route('profile.edit') }}">Update Webhook</a>
                </div>
                <p class="muted">Note: URL must include protocol (http / https)</p>
            </div>
        </div>
    </section>

    <section class="card" style="margin-top: 16px;">
        <div class="card-head">
            <div>
                <h2>POST {{ $createUrl }}</h2>
                <p class="muted">Send user_token in the body or as a Bearer token.</p>
            </div>
        </div>
        <table>
            <thead><tr><th>Field</th><th>Required</th><th>Notes</th></tr></thead>
            <tbody>
                <tr><td>user_token</td><td>Yes</td><td>Your API token</td></tr>
                <tr><td>amount</td><td>Yes</td><td>INR, up to two decimal places</td></tr>
                <tr><td>order_id</td><td>Yes</td><td>Unique for your account. Letters, numbers, dot, underscore, hyphen</td></tr>
                <tr><td>customer_mobile</td><td>Yes</td><td>10 digits</td></tr>
                <tr><td>customer_name</td><td>No</td><td></td></tr>
                <tr><td>redirect_url</td><td>No</td><td>http or https URL</td></tr>
                <tr><td>remark1</td><td>No</td><td></td></tr>
                <tr><td>remark2</td><td>No</td><td></td></tr>
                <tr><td>route</td><td>No</td><td>Enabled app name, such as paytm or phonepe. The first enabled account for that app is used</td></tr>
                <tr><td>expiry_seconds</td><td>No</td><td>60 to 604800. Default 7200</td></tr>
            </tbody>
        </table>
        <h2 style="margin-top: 16px;">Success response</h2>
        <pre class="code">{
  "status": true,
  "msg": "Order Created",
  "data": {
    "order_id": 712,
    "payment_url": "{{ url('/pay') }}/...",
    "upi_id_hash": "...",
    "upi_intent": {
      "bhim_link": "upi://pay?pa=...&pn=...&am=100&tn=...&tr=...",
      "phonepe_link": "phonepe://pay?...",
      "paytm_link": "paytmmp://pay?...",
      "gpay_link": "tez://upi/pay?..."
    }
  }
}</pre>
        <h2 style="margin-top: 16px;">Example</h2>
        <pre class="code">curl --request POST '{{ $createUrl }}' \
  --header 'Content-Type: application/x-www-form-urlencoded' \
  --data-urlencode 'user_token={{ $token }}' \
  --data-urlencode 'amount=1.00' \
  --data-urlencode 'order_id=8787772321800' \
  --data-urlencode 'customer_mobile=9999999999' \
  --data-urlencode 'redirect_url=https://example.com/paid' \
  --data-urlencode 'remark1=Payment' \
  --data-urlencode 'remark2=Order note' \
  --data-urlencode 'expiry_seconds=7200'</pre>
    </section>

    <section class="card" style="margin-top: 16px;">
        <div class="card-head">
            <div>
                <h2>POST {{ $statusUrl }}</h2>
            </div>
        </div>
        <table>
            <thead><tr><th>Field</th><th>Required</th><th>Notes</th></tr></thead>
            <tbody>
                <tr><td>user_token</td><td>Yes</td><td>Your API token</td></tr>
                <tr><td>order_id</td><td>Yes</td><td>The order id you sent when creating the order</td></tr>
            </tbody>
        </table>
        <h2 style="margin-top: 16px;">Found order</h2>
        <pre class="code">{
  "status": "COMPLETED",
  "message": "Transaction SUCCESS",
  "result": {
    "txnStatus": "COMPLETED",
    "resultInfo": "Transaction SUCCESS",
    "orderId": "8787772321800",
    "status": "SUCCESS",
    "amount": "1.00",
    "date": "2026-06-07 18:15:30",
    "utr": "416802195610"
  }
}</pre>
        <p class="muted"><span class="token">txnStatus</span> is <span class="token">COMPLETED</span> only when the order status is <span class="token">SUCCESS</span>. Otherwise <span class="token">txnStatus</span> and <span class="token">status</span> are <span class="token">PENDING</span> or <span class="token">FAILURE</span>. A missing order returns HTTP 404 with <span class="token">result: null</span>.</p>
        <pre class="code">curl --request POST '{{ $statusUrl }}' \
  --header 'Content-Type: application/x-www-form-urlencoded' \
  --data-urlencode 'user_token={{ $token }}' \
  --data-urlencode 'order_id=8787772321800'</pre>
    </section>

    <section class="card" style="margin-top: 16px;">
        <div class="card-head">
            <div>
                <h2>POST {{ url('/api/instance/events/google-pay') }}</h2>
                <p class="muted">Forward the Axis Bank Google Pay credit SMS here. Send user_token as a Bearer token or in the body.</p>
            </div>
        </div>
        <table>
            <thead><tr><th>Field</th><th>Required</th><th>Notes</th></tr></thead>
            <tbody>
                <tr><td>user_token</td><td>Yes</td><td>Your API token</td></tr>
                <tr><td>message</td><td>Yes</td><td>Full SMS text, including amount, payer, 12-digit UTR, and Axis Bank</td></tr>
            </tbody>
        </table>
        <pre class="code">curl --request POST '{{ url('/api/instance/events/google-pay') }}' \
  --header 'Authorization: Bearer {{ $token }}' \
  --header 'Content-Type: application/json' \
  --data '{"message":"INR 100.00 has been received from CUSTOMER by MERCHANT on 25-12-2026 at 08:20 IST with ID 123456789012 in Axis Bank"}'</pre>
        <p class="muted">List stored credits with GET or POST <span class="token">{{ url('/api/instance/verify/google-pay') }}</span>.</p>
    </section>
@endsection
