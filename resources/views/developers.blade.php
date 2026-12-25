@extends('layouts.app', ['heading' => 'Developers'])
@section('content')
    @php
        $user = auth()->user();
        $createUrl = url('/api/create-order');
        $statusUrl = url('/api/check-order-status');
        $token = $user->user_token;
    @endphp
    <p class="muted">Create a payment link and check its status with your API token.</p>
    <section class="card">
        <h2>API token</h2>
        <p class="token">{{ $token }}</p>
        <p class="muted">Replace this token from <a href="{{ route('profile.edit') }}">Profile</a>. That form asks for your current password.</p>
        <h2>Callback URL</h2>
        <p>{{ $user->callback_url ?: 'Not set' }}</p>
        <p class="muted">Successful payments are posted to this URL as form fields, including <span class="token">status</span>, <span class="token">order_id</span>, <span class="token">amount</span>, and <span class="token">utr</span>. Save the HTTPS address on <a href="{{ route('profile.edit') }}">Profile</a>.</p>
    </section>

    <section class="card" style="margin-top: 16px;">
        <h2>POST {{ $createUrl }}</h2>
        <p>Send <span class="token">user_token</span> in the body or as a Bearer token.</p>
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
        <h2>POST {{ $statusUrl }}</h2>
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
@endsection
