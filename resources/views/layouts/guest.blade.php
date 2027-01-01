<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? 'Upistore' }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/site.css') }}?v=12">
</head>
<body class="auth-page">
    <header class="site-header">
        <div class="wrap bar">
            <a class="logo" href="{{ url('/') }}">
                <img class="logo-icon" src="{{ asset('images/upi-store-mark.svg') }}" alt="">
                <span>Upistore</span>
            </a>
        </div>
    </header>
    <main class="auth-main">
        <div class="wrap auth-grid">
            <aside class="auth-side">
                <div class="auth-side-inner">
                    <div class="auth-illu">
                        <img src="{{ asset('images/ug/genrate_qr.svg') }}" alt="login">
                    </div>
                    <p>Generate Dynamic QR Codes Instantly. Avoid mistakes, just scan the QR code and get the job done.</p>
                </div>
            </aside>
            <div class="auth-col">
                <section class="auth-form-wrap">
                    @include('partials.alerts')
                    @yield('content')
                </section>
            </div>
        </div>
    </main>
    <div class="wrap auth-note">
        <p>*Upistore provides Dynamic QR Generating service. Upistore does not offer payment gateway service, nor does it provide UPI ID and UPI Merchant account. Please read our policy and T&amp;C before using our services</p>
    </div>
    <footer class="auth-footer">
        <div class="wrap">
            <div class="rowline">
                <span>© Upistore {{ date('Y') }}, All Rights Reserved.</span>
                <div class="auth-legal">
                    <a href="{{ url('/') }}">Privacy Policy</a>
                    <a href="{{ url('/') }}">T&amp;C</a>
                </div>
            </div>
        </div>
    </footer>
    <script src="{{ asset('js/site.js') }}?v=8"></script>
</body>
</html>
