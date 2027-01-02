@php
    $sdkUrl = asset('js/upi-store-sdk.js');
    $phpSample = <<<'PHP'
<?php
// Upistore redirect method sample. Keep your API key on the server.
const UPI_STORE_TOKEN = 'YOUR_API_KEY';
const CREATE_URL = '__CREATE__';
const STATUS_URL = '__STATUS__';

function upiStore(string $url, array $data): array
{
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'Accept: application/json'],
        CURLOPT_POSTFIELDS => json_encode($data + ['user_token' => UPI_STORE_TOKEN]),
    ]);
    $response = json_decode((string) curl_exec($ch), true) ?: [];
    curl_close($ch);
    return $response;
}

if (isset($_GET['order_id'])) {
    // Always confirm the status from the API before marking an order as paid.
    $status = upiStore(STATUS_URL, ['order_id' => (string) $_GET['order_id']]);
    echo htmlspecialchars($status['result']['status'] ?? 'UNKNOWN');
    exit;
}

$orderId = 'ORD' . time();
$self = (empty($_SERVER['HTTPS']) ? 'http://' : 'https://') . $_SERVER['HTTP_HOST'] . strtok($_SERVER['REQUEST_URI'], '?');
$order = upiStore(CREATE_URL, [
    'order_id' => $orderId,
    'amount' => '100',
    'customer_mobile' => '9876543210',
    'customer_name' => 'Jon Doe',
    'redirect_url' => $self,
    'remark1' => 'Product Name',
]);

if (! empty($order['status'])) {
    header('Location: ' . $order['data']['payment_url']);
    exit;
}
echo htmlspecialchars($order['message'] ?? $order['msg'] ?? 'Unable to create order');
PHP;

    $popupSample = <<<'PHP'
<?php
// Upistore popup window sample. Keep your API key on the server.
const UPI_STORE_TOKEN = 'YOUR_API_KEY';
const CREATE_URL = '__CREATE__';
const STATUS_URL = '__STATUS__';

function upiStore(string $url, array $data): array
{
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'Accept: application/json'],
        CURLOPT_POSTFIELDS => json_encode($data + ['user_token' => UPI_STORE_TOKEN]),
    ]);
    $response = json_decode((string) curl_exec($ch), true) ?: [];
    curl_close($ch);
    return $response;
}

if (isset($_GET['status_for'])) {
    header('Content-Type: application/json');
    echo json_encode(upiStore(STATUS_URL, ['order_id' => (string) $_GET['status_for']]));
    exit;
}

$orderId = 'ORD' . time();
$order = upiStore(CREATE_URL, [
    'order_id' => $orderId,
    'amount' => '100',
    'customer_mobile' => '9876543210',
    'customer_name' => 'Jon Doe',
    'remark1' => 'Product Name',
]);
if (empty($order['status'])) {
    exit(htmlspecialchars($order['message'] ?? $order['msg'] ?? 'Unable to create order'));
}
?>
<button id="pay">Pay Now</button>
<script src="__SDK__"></script>
<script>
    const paymentSDK = new UpiStore({
        paymentUrl: <?= json_encode($order['data']['payment_url']) ?>,
        statusUrl: '?status_for=' + encodeURIComponent(<?= json_encode($orderId) ?>),
        callbacks: {
            onSuccess: function (response) { alert('Payment successful'); },
            onFailure: function (response) { alert('Payment failed'); },
            onClose: function (response) { console.log('Payment window closed', response); }
        }
    });
    document.getElementById('pay').onclick = function () { paymentSDK.pay(); };
</script>
PHP;

    $manifestSample = <<<'XML'
<uses-permission android:name="android.permission.INTERNET"/>

<queries>
    <intent>
        <action android:name="android.intent.action.VIEW"/>
        <data android:scheme="upi"/>
    </intent>
    <intent>
        <action android:name="android.intent.action.VIEW"/>
        <data android:scheme="phonepe"/>
    </intent>
    <intent>
        <action android:name="android.intent.action.VIEW"/>
        <data android:scheme="paytmmp"/>
    </intent>
    <intent>
        <action android:name="android.intent.action.VIEW"/>
        <data android:scheme="tez"/>
    </intent>
</queries>

<application ...>
    <activity android:name=".UpiStoreActivity" android:exported="false"/>
</application>
XML;

    $gradleSample = <<<'KT'
android {
    defaultConfig {
        minSdk = 24
    }
}
KT;

    $androidSample = <<<'JAVA'
package com.example.app;

import android.content.ActivityNotFoundException;
import android.content.Intent;
import android.net.Uri;
import android.os.Bundle;
import android.webkit.WebResourceRequest;
import android.webkit.WebView;
import android.webkit.WebViewClient;
import androidx.appcompat.app.AppCompatActivity;

public class UpiStoreActivity extends AppCompatActivity {
    @Override
    protected void onCreate(Bundle savedInstanceState) {
        super.onCreate(savedInstanceState);
        // payment_url received from your own backend, which calls __CREATE__
        String paymentUrl = getIntent().getStringExtra("payment_url");

        WebView webView = new WebView(this);
        webView.getSettings().setJavaScriptEnabled(true);
        webView.getSettings().setDomStorageEnabled(true);
        webView.setWebViewClient(new WebViewClient() {
            @Override
            public boolean shouldOverrideUrlLoading(WebView view, WebResourceRequest request) {
                Uri uri = request.getUrl();
                String scheme = uri.getScheme();
                if ("http".equals(scheme) || "https".equals(scheme)) {
                    return false;
                }
                try {
                    startActivity(new Intent(Intent.ACTION_VIEW, uri));
                } catch (ActivityNotFoundException ignored) {
                }
                return true;
            }
        });
        setContentView(webView);
        webView.loadUrl(paymentUrl);
    }
}
JAVA;

    $fill = fn (string $code) => strtr($code, ['__CREATE__' => $createUrl, '__STATUS__' => $statusUrl, '__SDK__' => $sdkUrl]);
    $download = fn (string $code) => 'data:text/plain;charset=utf-8,'.rawurlencode($fill($code));
    $phpHref = $download($phpSample);
    $popupHref = $download($popupSample);
    $androidHref = $download($androidSample);
@endphp

<div class="api-docs-block">
    <div class="api-docs-chooser">
        <div class="api-method-grid">
            <a class="api-method-card" href="#redirect-docs">
                <div class="api-method-art">
                    <img src="{{ asset('images/api/redirect-method.svg') }}?v=2" alt="Redirect Method">
                </div>
                <div class="api-method-copy">
                    <div class="api-method-title">
                        <h4>Redirect Method</h4>
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 6l6 6-6 6"/></svg>
                    </div>
                    <p>In this method, users are redirected to a separate payment page to complete the transaction. It’s a secure and commonly used method that ensures reliable processing and helps maintain user trust.</p>
                </div>
            </a>
            <a class="api-method-card" href="#popup-docs">
                <div class="api-method-art">
                    <img src="{{ asset('images/api/popup-method.svg') }}?v=2" alt="Realtime Popup Window">
                </div>
                <div class="api-method-copy">
                    <div class="api-method-title">
                        <h4>Realtime Popup Window</h4>
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 6l6 6-6 6"/></svg>
                    </div>
                    <p>This advanced feature displays the payment QR code and details in a popup window from the same page (like the checkout or buy page), without any redirection. It offers a faster, smoother, and more user-friendly experience, reducing drop-offs and increasing successful payments.</p>
                    <small><strong>Warning:</strong> Create orders from your backend only.</small>
                </div>
            </a>
        </div>
        <section class="card api-banner api-help-card">
            <div class="api-banner-art" aria-hidden="true">
                <img src="{{ asset('images/api/call.jpg') }}" alt="">
            </div>
            <div class="api-banner-copy">
                <h5>Need Help Choosing the Right API Version?</h5>
                <div>Chat with our experts now and get instant assistance selecting the best API version for your integration needs.</div>
            </div>
            <div class="api-banner-action">
                <a class="btn api-help-btn" href="https://wa.me/{{ preg_replace('/\D+/', '', (string) config('services.support.whatsapp')) }}" target="_blank" rel="noopener noreferrer">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"/></svg>
                    Let's Chat
                </a>
            </div>
        </section>
    </div>

    <div class="api-docs-detail" data-docs="redirect-docs">
        <div class="api-download-grid">
            <a class="card api-download" href="{{ $androidHref }}" download="UpiStoreActivity.java">
                <img src="{{ asset('images/api/android.png') }}" alt="Android App Code">
                <span class="api-download-body">
                    <span class="api-download-title">Android App Code</span>
                    <span class="api-download-link">@include('developers.download-icon')<span>Download Code</span></span>
                </span>
            </a>
            <a class="card api-download" href="{{ $phpHref }}" download="upi-store-sample.php">
                <img src="{{ asset('images/api/php.png') }}" alt="PHP Sample Code">
                <span class="api-download-body">
                    <span class="api-download-title">PHP Sample Code</span>
                    <span class="api-download-link">@include('developers.download-icon')<span>Download Code</span></span>
                </span>
            </a>
        </div>

        <h4 class="api-section-title">API Integration Process</h4>
        <div class="api-step">
            <h5>Generate a QR code order</h5>
            <p>To generate a QR code order, you need to call the "Create Order" API from your backend server.</p>
        </div>
        @include('developers.create-order', ['prefix' => 'create'])

        <div class="api-step">
            <h5>Check Created Order Status</h5>
            <p>After successfully creating the payment order, it is necessary to check the status of the order. For this, please use the "Check Order Status" code provided below :</p>
        </div>
        <section class="card api-doc-card">
            <h3>Check Order Status ✅</h3>
            <div class="api-field">
                <label for="status_url">URL</label>
                <input id="status_url" type="text" readonly value="{{ $statusUrl }}" onclick="this.select()">
                <small>API is Rate limited to 500 req/min.</small>
            </div>
            <div class="api-field">
                <label for="status_post">Post Data (JSON)</label>
                <textarea id="status_post" rows="7" readonly>{
  "key":"xxxxxxxx-xxxx-xxxx-xxxx-xxxxxxxxxxxx",
  "client_txn_id":"3df12988091",
  "txn_date":"27-02-2022"
}</textarea>
            </div>
            <div class="api-response-grid">
                <div>
                    <label for="status_ok">Success Response</label>
                    <textarea id="status_ok" rows="7" readonly>{
    "status": true,
    "msg": "Transaction found",
    "data": {
        "id": 66,
        "customer_vpa": "",
        "amount": 100,
        "client_txn_id": "abcd1234",
        "customer_name": "Jon Doe",
        "customer_email": "jondoe@gmail.com",
        "customer_mobile": "9876543210",
        "p_info": "Product Name",
        "upi_txn_id": "",
        "status": "success",
        "remark": "Transaction success",
        "udf1": "user defined field 1",
        "udf2": "user defined field 2",
        "udf3": "user defined field 3",
        "redirect_url": "http://google.com",
        "txnAt": "2022-07-24",
        "createdAt": "2022-07-24T09:32:23.000Z",
        "Merchant": {
            "name": "Merchant Name",
            "upi_id": "Q1234XXXX@ybl"
        }
    }
}</textarea>
                </div>
                <div>
                    <label for="status_fail">Fail Response</label>
                    <textarea id="status_fail" rows="7" readonly>{
    "status": false,
    "msg": "Record not found",
    "data": []
}</textarea>
                </div>
            </div>
        </section>

        <div class="api-step">
            <h5>Set Webhook</h5>
            <p>To automatically receive the response for the order status, set up a webhook.</p>
            <a class="btn api-webhook-btn" href="{{ route('developers') }}">Set Webhook</a>
        </div>

        @include('developers.plugin-banner')

        <div class="api-step">
            <h5>Google Pay credit SMS</h5>
            <p>Forward the Axis Bank Google Pay credit SMS to confirm matching orders.</p>
        </div>
        <section class="card api-doc-card">
            <h3>Google Pay Event</h3>
            <div class="api-field">
                <label for="gpay_url">URL</label>
                <input id="gpay_url" type="text" readonly value="{{ url('/api/instance/events/google-pay') }}" onclick="this.select()">
            </div>
            <div>
                <label for="gpay_post">Post Data (JSON)</label>
                <textarea id="gpay_post" rows="6" readonly>{
  "user_token": "xxxxxxxx-xxxx-xxxx-xxxx-xxxxxxxxxxxx",
  "message": "INR 100.00 has been received from CUSTOMER by MERCHANT on 25-12-2026 at 08:20 IST with ID 123456789012 in Axis Bank"
}</textarea>
                <small>List stored credits with GET or POST {{ url('/api/instance/verify/google-pay') }}.</small>
            </div>
        </section>
    </div>

    <div class="api-docs-detail" data-docs="popup-docs">
        <div class="api-download-grid">
            <div class="card api-download api-download-wide">
                <div class="api-download-part">
                    <img src="{{ asset('images/api/android.png') }}" alt="Android App Sample Code">
                    <span class="api-download-body">
                        <span class="api-download-title">Android App Sample Code</span>
                        <span class="api-download-links">
                            <a class="api-download-link" href="{{ $androidHref }}" download="UpiStoreActivity.java">@include('developers.download-icon')<span>Download Code</span></a>
                            <span class="api-download-sep">|</span>
                            <button class="api-download-link" type="button" data-docs-jump="android-integration">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 5v14M18 13l-6 6M6 13l6 6"/></svg>
                                <span>How To Implement?</span>
                            </button>
                        </span>
                    </span>
                </div>
                <span class="api-download-rule"></span>
                <div class="api-download-part">
                    <img src="{{ asset('images/api/android.png') }}" alt="Android Manifest Code">
                    <span class="api-download-body">
                        <span class="api-download-title">Manifest Code</span>
                        <a class="api-download-link" href="{{ $download($manifestSample) }}" download="AndroidManifest-sample.xml">@include('developers.download-icon')<span>Download Code</span></a>
                    </span>
                </div>
            </div>
            <a class="card api-download" href="{{ $popupHref }}" download="upi-store-popup-sample.php">
                <img src="{{ asset('images/api/php.png') }}" alt="PHP Sample Code">
                <span class="api-download-body">
                    <span class="api-download-title">PHP Sample Code</span>
                    <span class="api-download-link">@include('developers.download-icon')<span>Download Code</span></span>
                </span>
            </a>
        </div>

        <h4 class="api-section-title">API Integration Process (Popup Window API)</h4>
        <div class="api-step">
            <h5>Implement the Backend API Call (Create Order API)</h5>
            <p>Before initiating a payment on the client side, your backend must create a payment order by calling the Create Order API. This API returns an order object containing a payment_url, which the SDK uses to load the payment page.</p>
            <p>Store the order_id in your system for future reference.</p>
        </div>
        @include('developers.create-order', ['prefix' => 'popup'])

        <div class="api-step">
            <h5>Include the SDK Files</h5>
            <p>Implement the following code on the page where you want to open the QR Payment Page in a popup window, for example the Checkout Page or Buy Plan Page.</p>
        </div>
        <section class="card api-doc-card">
            <textarea rows="1" readonly aria-label="SDK script">&lt;script src="{{ $sdkUrl }}"&gt;&lt;/script&gt;</textarea>
        </section>

        <div class="api-step">
            <h5>Initialize Frontend SDK</h5>
            <p>After successfully creating the payment order, you can initialize the Upistore SDK in your JavaScript code. This SDK will handle the payment process and callbacks.</p>
        </div>
        <section class="card api-doc-card">
            <textarea rows="15" readonly aria-label="SDK initialization">// Assume you have received the payment_url from the create order api response.
const paymentUrl = "PAYMENT_URL_FROM_CREATE_ORDER_API_RESPONSE";

// Create an instance of the Upistore SDK.
const paymentSDK = new UpiStore({
    paymentUrl: paymentUrl,
    // Your own backend endpoint that calls the Check Order Status API and returns its JSON.
    statusUrl: "/your-backend/order-status?order_id=1234567890",
    callbacks: {
        onSuccess: function (response) {
            console.log("Payment successful", response);
        },
        onFailure: function (response) {
            console.log("Payment failed", response);
        },
        onClose: function (response) {
            console.log("Payment window closed", response);
        }
    }
});</textarea>
        </section>

        <div class="api-step">
            <h5>Trigger the Payment Process</h5>
            <p>After initializing the Upistore SDK, you can trigger the payment process by calling the `pay()` method from a click handler. This will open the payment page in a popup window, allowing the user to complete the payment.</p>
        </div>
        <section class="card api-doc-card">
            <textarea rows="1" readonly aria-label="Trigger payment">paymentSDK.pay();</textarea>
        </section>

        <div class="api-step">
            <h5>Set Webhook</h5>
            <p>To automatically receive the response for the order status, set up a webhook.</p>
            <a class="btn api-webhook-btn" href="{{ route('developers') }}">Set Webhook</a>
        </div>

        <h4 class="api-section-title api-section-next" id="android-integration">Process To Integrate Payment in Android.</h4>
        <div class="api-step">
            <h5>Step 1: Update Your AndroidManifest.xml</h5>
            <p>Copy and paste the following code into your AndroidManifest.xml file to set up permissions and UPI app access.</p>
        </div>
        <section class="card api-doc-card">
            <textarea rows="15" readonly aria-label="Android manifest">{{ $manifestSample }}</textarea>
        </section>

        <div class="api-step">
            <h5>Step 2: Download and Add Payment Activity</h5>
            <p><a href="{{ $androidHref }}" download="UpiStoreActivity.java">Click here</a> to download the file, then place it inside your app's source directory and update the package name.</p>
        </div>

        <div class="api-step">
            <h5>Step 3: Check Your build.gradle.kts File</h5>
            <p>Make sure your build.gradle.kts file uses the following minimum SDK version.</p>
        </div>
        <section class="card api-doc-card">
            <textarea rows="5" readonly aria-label="Gradle config">{{ $gradleSample }}</textarea>
        </section>

        <div class="api-step">
            <h5>Step 4: Payment Integration Code</h5>
            <p>Use the implementation code below wherever you need to open the payment page in your project. Create the order on your backend and pass only the payment_url to the app.</p>
        </div>
        <section class="card api-doc-card">
            <textarea rows="15" readonly aria-label="Android integration code">{{ $fill($androidSample) }}</textarea>
        </section>

        @include('developers.plugin-banner')
    </div>

    <div class="api-docs-detail" data-docs="plugins-docs">
        <div class="api-download-grid">
            <a class="card api-download" href="{{ $phpHref }}" download="upi-store-sample.php">
                <img src="{{ asset('images/api/php.png') }}" alt="PHP Redirect Sample">
                <span class="api-download-body">
                    <span class="api-download-title">PHP Redirect Sample</span>
                    <span class="api-download-link">@include('developers.download-icon')<span>Download Code</span></span>
                </span>
            </a>
            <a class="card api-download" href="{{ $popupHref }}" download="upi-store-popup-sample.php">
                <img src="{{ asset('images/api/php.png') }}" alt="PHP Popup Sample">
                <span class="api-download-body">
                    <span class="api-download-title">PHP Popup Sample</span>
                    <span class="api-download-link">@include('developers.download-icon')<span>Download Code</span></span>
                </span>
            </a>
            <a class="card api-download" href="{{ $androidHref }}" download="UpiStoreActivity.java">
                <img src="{{ asset('images/api/android.png') }}" alt="Android App Code">
                <span class="api-download-body">
                    <span class="api-download-title">Android App Code</span>
                    <span class="api-download-link">@include('developers.download-icon')<span>Download Code</span></span>
                </span>
            </a>
        </div>
        <h4 class="api-section-title">E-commerce Plugin Setup</h4>
        <div class="api-step">
            <h5>Connect Your Store</h5>
            <p>Download a sample, replace YOUR_API_KEY with your Upistore API key and run it on your server. Then set up a webhook to receive order updates automatically.</p>
            <a class="btn api-webhook-btn" href="{{ route('developers') }}">Get API Key</a>
        </div>
    </div>
</div>
