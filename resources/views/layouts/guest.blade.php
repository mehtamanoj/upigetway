<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? 'Paynorr' }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/site.css') }}?v=7">
</head>
<body class="auth-page">
    <header class="site-header">
        <div class="wrap bar">
            <a class="logo" href="{{ url('/') }}">
                <span class="logo-mark">P</span>
                Paynorr
            </a>
        </div>
    </header>
    <main class="auth-main">
        <div class="wrap auth-grid">
            <aside class="auth-side">
                <div class="auth-illu">
                    <img src="{{ asset('images/ug/genrate_qr.svg') }}" alt="login">
                </div>
                <p>Generate Dynamic QR Codes Instantly. Avoid mistakes, just scan the QR code and get the job done.</p>
            </aside>
            <section class="auth-form-wrap">
                @include('partials.alerts')
                @yield('content')
            </section>
        </div>
    </main>
    <footer class="auth-footer">
        <div class="wrap">
            <p>*Paynorr provides Dynamic QR Generating service. Paynorr does not offer payment gateway service, nor does it provide UPI ID and UPI Merchant account. Please read our policy and T&amp;C before using our services</p>
            <div class="rowline">
                <span>© Paynorr {{ date('Y') }}, All Rights Reserved.</span>
            </div>
        </div>
    </footer>
    <script src="{{ asset('js/site.js') }}?v=4"></script>
</body>
</html>
