<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Upistore — Dynamic QR payments</title>
    <meta name="description" content="Accept UPI payments with dynamic QR codes and 0% transaction fee on Upistore.">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/site.css') }}?v=9">
</head>
<body class="site-body">
    <header class="site-header" id="siteHeader">
        <div class="wrap bar">
            <a class="logo" href="{{ url('/') }}">
                <img class="logo-icon" src="{{ asset('images/upi-store-mark.svg') }}" alt="">
                <span>Upistore</span>
            </a>
            <button class="nav-toggle" type="button" aria-label="Open menu"><span></span></button>
            <div class="nav-actions">
                @auth
                    <a class="btn btn-primary" href="{{ route('dashboard') }}">Dashboard</a>
                @else
                    <a class="btn btn-muted" href="{{ route('login') }}">Login</a>
                    <a class="btn btn-primary" href="{{ route('register') }}">Create Account</a>
                @endauth
            </div>
        </div>
    </header>

    <section class="hero" id="home">
        <div class="wrap hero-grid">
            <div class="hero-copy">
                <div class="hero-line">Accept payments</div>
                <div class="hero-line">Directly to your</div>
                <div class="hero-line">Account at</div>
                <div class="hero-line"><span class="fee">0% Transaction Fee</span></div>
                <p>Revolutionize Your Payment Process with Dynamic QR Codes Service.</p>
                <p class="note">*Upistore provides Dynamic QR Generating service. Upistore does not provide payment gateway service.</p>
                <a class="link-cta" href="{{ auth()->check() ? route('dashboard') : route('login') }}"><u>Start Accepting Payments &gt;</u></a>
            </div>
            <div class="hero-visual">
                <div class="hero-stage">
                    <img class="hero-frame active" src="{{ asset('images/ug/landing_step_1.png') }}" alt="Checkout on website">
                    <img class="hero-frame" src="{{ asset('images/ug/landing_step_2.png') }}?v=8" alt="Dynamic QR on checkout">
                    <img class="hero-frame" src="{{ asset('images/ug/landing_step_3.png') }}?v=8" alt="Pay with any UPI app">
                    <img class="hero-frame" src="{{ asset('images/ug/landing_step_4.png') }}?v=8" alt="Payment verified">
                </div>
            </div>
        </div>
    </section>

    <section class="section-head">
        <div class="wrap">
            <p class="kicker">How it works</p>
            <h2>How does Upistore Dynamic QR work?</h2>
        </div>
    </section>

    <section class="how-section" id="how">
        <div class="wrap steps">
            <div class="step-visual">
                <img class="dot-bg tl" src="{{ asset('images/ug/bg_box.png') }}" alt="">
                <img class="dot-bg br" src="{{ asset('images/ug/bg_box.png') }}" alt="">
                <img class="step-shot active" src="{{ asset('images/ug/landing_step_1.png') }}" alt="Checkout on website">
                <img class="step-shot" src="{{ asset('images/ug/landing_step_2.png') }}?v=8" alt="Dynamic QR on checkout">
                <img class="step-shot" src="{{ asset('images/ug/landing_step_3.png') }}?v=8" alt="Pay with any UPI app">
                <img class="step-shot" src="{{ asset('images/ug/landing_step_4.png') }}?v=8" alt="Payment verified">
            </div>
            <div class="step-list">
                <div class="step-item active">
                    <div class="step-num"><span>1</span></div>
                    <h3>Customer will select the product on your website and proceed to checkout.</h3>
                </div>
                <div class="step-item">
                    <div class="step-num"><span>2</span></div>
                    <h3>During checkout, Upistore generates a dynamic QR code that is displayed on your website.</h3>
                </div>
                <div class="step-item">
                    <div class="step-num"><span>3</span></div>
                    <h3>The customer will make the payment through any UPI app by scanning the QR code.</h3>
                </div>
                <div class="step-item">
                    <div class="step-num"><span>4</span></div>
                    <h3>After payment, Upistore will verify the transaction and send a status response through webhook.</h3>
                </div>
            </div>
        </div>
    </section>

    <section class="section-head" id="use-cases">
        <div class="wrap narrow">
            <p class="kicker">Upistore's Use Cases</p>
            <h2>Unlock the potential of Upistore's Dynamic QR in different scenarios</h2>
        </div>
    </section>

    <section class="use-section">
        <div class="wrap">
            <div class="use-grid">
                <article class="use-card">
                    <div class="use-copy">
                        <h3>Accepts payments via websites</h3>
                        <p>Make payment acceptance a breeze by integrating dynamic QR codes into your website, e-commerce platform, and mobile apps.</p>
                        <a class="link-cta" href="{{ route('register') }}">Integrate Now &gt;</a>
                    </div>
                    <img class="use-art laptop" src="{{ asset('images/ug/laptop.png') }}?v=8" alt="">
                </article>
                <article class="use-card">
                    <div class="use-copy">
                        <h3>Accepts payments via OTT &amp; Smart TV Apps</h3>
                        <p>Integrate Dynamic QR into your app and start accepting payments for premium features, subscriptions, or in-app purchases with ease.</p>
                        <a class="link-cta" href="{{ route('register') }}">Integrate Now &gt;</a>
                    </div>
                    <img class="use-art tv" src="{{ asset('images/ug/tv.png') }}" alt="">
                </article>
                <article class="use-card">
                    <div class="use-copy">
                        <h3>Accept payments in store</h3>
                        <p>Say goodbye to errors and delays at the point of sale. Display our dynamic QR code on your POS terminal and accept payments seamlessly.</p>
                        <a class="link-cta" href="{{ route('register') }}">Integrate Now &gt;</a>
                    </div>
                    <img class="use-art pos" src="{{ asset('images/ug/pos.png') }}" alt="">
                </article>
                <article class="use-card">
                    <div class="use-copy">
                        <h3>Accept payments on self serving Kiosks</h3>
                        <p>Allow customers to make contactless payments at self-ordering kiosks in fast-food restaurants, vending machines in offices, airports, and parking lots with the help of Upistore's dynamic QR feature.</p>
                        <a class="link-cta" href="{{ route('register') }}">Integrate Now &gt;</a>
                    </div>
                    <img class="use-art kiosk" src="{{ asset('images/ug/kiosk.png') }}" alt="">
                </article>
            </div>
        </div>
    </section>

    <section class="section-head" id="features">
        <div class="wrap">
            <p class="kicker">Upistore's Features</p>
            <h2>Advantages of integrating Upistore's</h2>
            <h2>Dynamic QR code service</h2>
        </div>
    </section>

    <section class="feature-section">
        <div class="wrap feature-grid">
            <article class="feature">
                <img src="{{ asset('images/ug/money.png') }}" alt="">
                <h3>Error-free Transactions</h3>
                <p>Simplify payment collection with our dynamic QR code feature that allows you to set the payment amount and gives you complete control over the transaction.</p>
            </article>
            <article class="feature">
                <img src="{{ asset('images/ug/bhim_upi.png') }}" alt="">
                <h3>Supports all UPI apps</h3>
                <p>Accept payments from all UPI and bank apps, including Paytm, Google Pay, PhonePe, BHIM, and more.</p>
            </article>
            <article class="feature">
                <img src="{{ asset('images/ug/security.png') }}" alt="">
                <h3>Secure &amp; seamless</h3>
                <p>Merchants can generate a unique QR code for each order, which can be easily displayed on a POS terminal or website for convenient payment collection.</p>
            </article>
            <article class="feature">
                <img src="{{ asset('images/ug/setting.png') }}" alt="">
                <h3>Easy Integration</h3>
                <p>Connect seamlessly using our no-code setup, developer-friendly APIs, and native SDK.</p>
            </article>
        </div>
    </section>

    <section class="section-head" id="why">
        <div class="wrap">
            <p class="kicker">Upistore's Testimonial</p>
            <h2>What people are saying about Upistore</h2>
        </div>
    </section>

    <section class="quote-section">
        <div class="wrap">
            <div class="quotes">
                <article class="quote">
                    <h3>Secure, reliable, and easy-to-use</h3>
                    <p>"We have been using Upistore for a while now, and we are extremely satisfied with its services. The platform is easy to use, and the payment process is seamless. Moreover, the security features provided by Upistore are top-notch, giving us complete peace of mind."</p>
                    <div class="who-row">
                        <img src="{{ asset('images/ug/user1.png') }}" alt="Akshay Arora">
                        <div>
                            <div class="who">Akshay Arora</div>
                            <div class="role">Telecom Industry</div>
                        </div>
                    </div>
                </article>
                <article class="quote">
                    <h3>Revolutionizing Payment Acceptance</h3>
                    <p>"Upistore has been a game-changer for our business. With its dynamic QR feature, we can now accept payments from customers through multiple payment apps, making the payment process hassle-free. The customer support team is also very responsive and helpful."</p>
                    <div class="who-row">
                        <img src="{{ asset('images/ug/user2.png') }}" alt="Rohan Kapoor">
                        <div>
                            <div class="who">Rohan Kapoor</div>
                            <div class="role">Retail &amp; E-comm (POS)</div>
                        </div>
                    </div>
                </article>
                <article class="quote">
                    <h3>Streamlining Payments with Upistore</h3>
                    <p>"We switched to Upistore for our payment processing needs and it has made a significant difference in our operations. The system is intuitive and easy to use, and we appreciate the flexibility to accept payments through various UPI apps."</p>
                    <div class="who-row">
                        <img src="{{ asset('images/ug/user3.png') }}" alt="Aishwarya Sharma">
                        <div>
                            <div class="who">Aishwarya Sharma</div>
                            <div class="role">OTT Platform</div>
                        </div>
                    </div>
                </article>
            </div>
        </div>
    </section>

    <section class="cta-band">
        <div class="wrap inner">
            <div>
                <div class="cta-line">Start accepting error-free payments from your customers with</div>
                <div class="cta-line">Upistore's Dynamic QR.</div>
            </div>
            <a class="btn btn-white" href="{{ route('register') }}">Try it now!</a>
        </div>
    </section>

    <footer class="site-footer">
        <div class="wrap footer-grid">
            <div>
                <a class="logo" href="{{ url('/') }}">
                    <img class="logo-icon footer-icon" src="{{ asset('images/upi-store-mark.svg') }}" alt="">
                    <span>Upistore</span>
                </a>
                <p>Accept payments from your customers through our easy-to-use Dynamic QR code service, with 0% transaction fees.</p>
            </div>
            <div class="footer-spacer"></div>
            <div>
                <h3>Subscribe to our Newsletter:</h3>
                <form class="news-form">
                    <input type="email" placeholder="Enter your email address" required>
                    <button class="btn btn-primary" type="submit">Submit</button>
                </form>
            </div>
        </div>
        <div class="wrap legal">
            *Upistore provides Dynamic QR Generating service. Upistore does not offer payment gateway service, nor does it provide UPI ID and UPI Merchant account. Please read our policy and T&amp;C before using our services.
        </div>
    </footer>
    <script src="{{ asset('js/site.js') }}?v=7"></script>
</body>
</html>
