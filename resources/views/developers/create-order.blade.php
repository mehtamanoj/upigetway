<section class="card api-doc-card">
    <h3>Create QR Order Request 📦</h3>
    <div class="api-field">
        <label for="{{ $prefix }}_url">URL</label>
        <input id="{{ $prefix }}_url" type="text" readonly value="{{ $createUrl }}" onclick="this.select()">
    </div>
    <div class="api-field">
        <label for="{{ $prefix }}_post">Post Data (JSON)</label>
        <textarea id="{{ $prefix }}_post" rows="10" readonly>{
  "user_token": "xxxxxxxx-xxxx-xxxx-xxxx-xxxxxxxxxxxx",
  "order_id": "1234567890 (Allowed Alphanumeric, -, _, .)",
  "amount": "100",
  "customer_mobile": "9876543210",
  "customer_name": "Jon Doe",
  "redirect_url": "https://example.com/paid",
  "remark1": "Product Name",
  "remark2": "Order note",
  "expiry_seconds": 7200
}</textarea>
        <small>Please set a webhook for your order update. Redirect URL in post data is used for redirecting the user after the payment page.</small>
    </div>
    <div class="api-response-grid">
        <div>
            <label for="{{ $prefix }}_ok">Success Response</label>
            <textarea id="{{ $prefix }}_ok" rows="10" readonly>{
  "status": true,
  "msg": "Order Created",
  "data": {
    "order_id": 712,
    "amount": "100.00",
    "payable_amount": "100.00",
    "payment_url": "{{ url('/pay') }}/...",
    "upi_id_hash": "...",
    "upi_intent": {
      "bhim_link": "upi://pay?pa=...",
      "phonepe_link": "phonepe://pay?...",
      "paytm_link": "paytmmp://pay?...",
      "gpay_link": "tez://upi/pay?..."
    }
  }
}</textarea>
        </div>
        <div>
            <label for="{{ $prefix }}_fail">Fail Response</label>
            <textarea id="{{ $prefix }}_fail" rows="10" readonly>{
  "status": false,
  "message": "Invalid user token."
}</textarea>
        </div>
    </div>
</section>
