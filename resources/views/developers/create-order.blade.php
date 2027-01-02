<section class="card api-doc-card">
    <h3>Create QR Order Request 📦</h3>
    <div class="api-field">
        <label for="{{ $prefix }}_url">URL</label>
        <input id="{{ $prefix }}_url" type="text" readonly value="{{ $createUrl }}" onclick="this.select()">
    </div>
    <div class="api-field">
        <label for="{{ $prefix }}_post">Post Data (JSON)</label>
        <textarea id="{{ $prefix }}_post" rows="10" readonly>{
    "key": "xxxxxxxx-xxxx-xxxx-xxxx-xxxxxxxxxxxx",
    "client_txn_id": "1234567890 (Allowed Alphanumeric, -, _)",
    "amount": "100",
    "p_info": "Product Name",
    "customer_name": "Jon Doe",
    "customer_email": "jondoe@gmail.com",
    "customer_mobile": "9876543210",
    "redirect_url": "http://google.com",
    "udf1": "user defined field 1 (max 25 char)",
    "udf2": "user defined field 2 (max 25 char)",
    "udf3": "user defined field 3 (max 25 char)"
}</textarea>
        <small>Please set callback for your order update. Redirect URL in post data is use for redirecting user after payment page.</small>
    </div>
    <div class="api-response-grid">
        <div>
            <label for="{{ $prefix }}_ok">Success Response</label>
            <textarea id="{{ $prefix }}_ok" rows="10" readonly>{
    "status": true,
    "msg": "Order Created",
    "data": {
        "order_id": 500041,
        "payment_url": "http://xyz.com/.../........",
        "upi_id_hash": "caccc40fd94... (SHA256 of Merchant UPI ID lowercase, please verify before redirecting)",
        "upi_intent": {
            "bhim_link": "upi://pay?pa=...",
            "phonepe_link": "phonepe://pay?pa=...",
            "paytm_link": "paytmmp://pay?pa=...",
            "gpay_link": "tez://upi/pay?pa=..."
        }
    }
}</textarea>
        </div>
        <div>
            <label for="{{ $prefix }}_fail">Fail Response</label>
            <textarea id="{{ $prefix }}_fail" rows="10" readonly>{
    "status": false,
    "msg": "Your Plan Already Expired"
}</textarea>
        </div>
    </div>
</section>
