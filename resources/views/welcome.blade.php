<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Paynorr — Dynamic QR payments</title>
    <meta name="description" content="Accept UPI payments with dynamic QR codes and 0% transaction fee on Paynorr.">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/site.css') }}">
</head>
<body>
    <header class="site-header">
        <div class="wrap bar">
            <a class="logo" href="{{ url('/') }}">
                <span class="logo-mark">P</span>
                Paynorr
            </a>
            <button class="nav-toggle" type="button" aria-label="Open menu"><span></span></button>
            <div class="nav-actions">
                @auth
                    <a class="btn btn-muted" href="{{ route('dashboard') }}">Dashboard</a>
                @else
                    <a class="btn btn-muted" href="{{ route('login') }}">Login</a>
                    <a class="btn btn-primary" href="{{ route('register') }}">Create Account</a>
                @endauth
            </div>
        </div>
    </header>

    <section class="hero">
        <div class="wrap hero-grid">
            <div>
                <h1>Accept payments<br>Directly to your<br>Account at<br><span class="fee">0% Transaction Fee</span></h1>
                <p>Revolutionize your payment process with dynamic QR code service.</p>
                <p class="note">*Paynorr provides a dynamic QR generating service. Paynorr does not provide a payment gateway service.</p>
                <a class="link-cta" href="{{ auth()->check() ? route('dashboard') : route('register') }}">Start Accepting Payments &gt;</a>
            </div>
            <div class="hero-visual">
                <div class="phone">
                    <div class="phone-screen">
                        <strong>Scan to pay</strong>
                        <div class="amt">₹ 499.00</div>
                        <div class="qr-box" aria-hidden="true"></div>
                        <div class="upi-pills">
                            <span>GPay</span><span>PhonePe</span><span>Paytm</span><span>BHIM</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="section" id="how">
        <div class="wrap">
            <p class="kicker">How it works</p>
            <h2>How does Paynorr Dynamic QR work?</h2>
            <div class="steps">
                <div class="step-visual">
                    <div class="dots tl"></div>
                    <div class="dots br"></div>
                    <article class="step-card active">
                        <h3>Checkout on your site</h3>
                        <p>The customer selects a product and continues to payment.</p>
                        <div class="mock-line"></div>
                        <div class="mock-line short"></div>
                        <div class="mock-line"></div>
                    </article>
                    <article class="step-card">
                        <h3>Dynamic QR appears</h3>
                        <p>Paynorr generates a unique QR for that order amount.</p>
                        <div class="qr-box"></div>
                    </article>
                    <article class="step-card">
                        <h3>Customer pays with any UPI app</h3>
                        <p>They scan the code in GPay, PhonePe, Paytm, BHIM, or a bank app.</p>
                        <div class="upi-pills"><span>GPay</span><span>PhonePe</span><span>Paytm</span></div>
                    </article>
                    <article class="step-card">
                        <h3>Webhook confirms payment</h3>
                        <p>Paynorr verifies the transaction and sends the status to your callback URL.</p>
                        <div class="mock-line"></div>
                        <div class="mock-line short"></div>
                    </article>
                </div>
                <div class="step-list">
                    <div class="step-item active">
                        <div class="step-num"><span>1</span></div>
                        <h3>Customer will select the product on your website and proceed to checkout.</h3>
                    </div>
                    <div class="step-item">
                        <div class="step-num"><span>2</span></div>
                        <h3>During checkout, Paynorr generates a dynamic QR code that is displayed on your website.</h3>
                    </div>
                    <div class="step-item">
                        <div class="step-num"><span>3</span></div>
                        <h3>The customer will make the payment through any UPI app by scanning the QR code.</h3>
                    </div>
                    <div class="step-item">
                        <div class="step-num"><span>4</span></div>
                        <h3>After payment, Paynorr will verify the transaction and send a status response through webhook.</h3>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="section" id="use-cases" style="padding-top: 0;">
        <div class="wrap">
            <p class="kicker">Paynorr's Use Cases</p>
            <h2>Unlock dynamic QR in different scenarios</h2>
            <div class="use-grid">
                <article class="use-card">
                    <h3>Accept payments via websites</h3>
                    <p>Add dynamic QR codes to your website, e-commerce store, or mobile app checkout.</p>
                    <a class="link-cta" href="{{ route('register') }}">Integrate Now &gt;</a>
                    <div class="use-art">WEB</div>
                </article>
                <article class="use-card">
                    <h3>Accept payments via OTT &amp; Smart TV apps</h3>
                    <p>Collect subscriptions and in-app purchases with a scannable QR on the TV screen.</p>
                    <a class="link-cta" href="{{ route('register') }}">Integrate Now &gt;</a>
                    <div class="use-art">TV</div>
                </article>
                <article class="use-card">
                    <h3>Accept payments in store</h3>
                    <p>Show a unique QR on your POS terminal and skip amount-entry mistakes at the counter.</p>
                    <a class="link-cta" href="{{ route('register') }}">Integrate Now &gt;</a>
                    <div class="use-art">POS</div>
                </article>
                <article class="use-card">
                    <h3>Accept payments on self-serve kiosks</h3>
                    <p>Let customers pay at kiosks, vending machines, and parking terminals with one scan.</p>
                    <a class="link-cta" href="{{ route('register') }}">Integrate Now &gt;</a>
                    <div class="use-art">KIOSK</div>
                </article>
            </div>
        </div>
    </section>

    <section class="section" id="features">
        <div class="wrap">
            <p class="kicker">Paynorr's Features</p>
            <h2>Advantages of integrating Paynorr's<br>Dynamic QR code service</h2>
            <div class="feature-grid">
                <article class="feature">
                    <div class="icon">₹</div>
                    <h3>Error-free Transactions</h3>
                    <p>Set the payment amount on a unique QR so customers pay the exact order total.</p>
                </article>
                <article class="feature">
                    <div class="icon">▣</div>
                    <h3>Supports all UPI apps</h3>
                    <p>Accept payments from Paytm, Google Pay, PhonePe, BHIM, and other UPI apps.</p>
                </article>
                <article class="feature">
                    <div class="icon">⛨</div>
                    <h3>Secure &amp; seamless</h3>
                    <p>Each order gets its own QR, ready to show on a website, POS, or kiosk.</p>
                </article>
                <article class="feature">
                    <div class="icon">⚙</div>
                    <h3>Easy Integration</h3>
                    <p>Connect merchant accounts from the panel, then create orders with the API.</p>
                </article>
            </div>
        </div>
    </section>

    <section class="section" id="why">
        <div class="wrap">
            <p class="kicker">Why merchants use Paynorr</p>
            <h2>Built for collections that settle to you</h2>
            <div class="quotes">
                <article class="quote">
                    <h3>Your merchant account</h3>
                    <p>Connect Paytm, PhonePe, BharatPe, or other supported services and collect into those accounts.</p>
                    <div class="who">Direct collection</div>
                    <div class="role">Merchant panel</div>
                </article>
                <article class="quote">
                    <h3>Links and checkout</h3>
                    <p>Create payment links from the dashboard or API, then share a checkout page with a live QR.</p>
                    <div class="who">Payment links</div>
                    <div class="role">No-code + API</div>
                </article>
                <article class="quote">
                    <h3>Status you can trust</h3>
                    <p>Pending orders are checked automatically, and successful payments can notify your callback URL.</p>
                    <div class="who">Webhook status</div>
                    <div class="role">Order verification</div>
                </article>
            </div>
        </div>
    </section>

    <section class="cta-band">
        <div class="wrap inner">
            <h2>Start accepting error-free payments from your customers with Paynorr Dynamic QR.</h2>
            <a class="btn btn-white" href="{{ route('register') }}">Try it now!</a>
        </div>
    </section>

    <footer class="site-footer">
        <div class="wrap footer-grid">
            <div>
                <a class="logo" href="{{ url('/') }}"><span class="logo-mark">P</span> Paynorr</a>
                <p>Accept payments from your customers through an easy-to-use Dynamic QR code service, with 0% transaction fees.</p>
            </div>
            <div>
                <h3>Subscribe to our Newsletter:</h3>
                <form class="news-form">
                    <input type="email" placeholder="Enter your email address" required>
                    <button class="btn btn-primary" type="submit">Submit</button>
                </form>
            </div>
        </div>
        <div class="wrap legal">
            *Paynorr provides a Dynamic QR Generating service. Paynorr does not offer a payment gateway service, nor does it provide a UPI ID or UPI Merchant account.
        </div>
    </footer>
    <script src="{{ asset('js/site.js') }}"></script>
</body>
</html>
