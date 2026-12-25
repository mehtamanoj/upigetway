<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? 'Paynorr' }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/site.css') }}">
</head>
<body class="auth-page">
    <header class="site-header">
        <div class="wrap bar">
            <a class="logo" href="{{ url('/') }}">
                <span class="logo-mark">P</span>
                Paynorr
            </a>
            <button class="nav-toggle" type="button" aria-label="Open menu"><span></span></button>
            <div class="nav-actions">
                <a class="btn btn-muted" href="{{ route('login') }}">Login</a>
                <a class="btn btn-primary" href="{{ route('register') }}">Create Account</a>
            </div>
        </div>
    </header>
    <main class="auth-main">
        <div class="wrap auth-grid">
            <aside class="auth-side">
                <div class="auth-illu">
                    <div class="qr-box" aria-hidden="true"></div>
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
            <p>*Paynorr provides a Dynamic QR Generating service. Paynorr does not offer a payment gateway service, nor does it provide a UPI ID or UPI Merchant account.</p>
            <div class="rowline">
                <span>© Paynorr {{ date('Y') }}, All Rights Reserved.</span>
                <span><a href="{{ url('/') }}">Home</a></span>
            </div>
        </div>
    </footer>
    <script src="{{ asset('js/site.js') }}"></script>
</body>
</html>
