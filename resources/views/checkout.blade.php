<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Pay ₹ {{ $amountLabel }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Questrial&display=swap" rel="stylesheet">
    <style>
        * { box-sizing: border-box; }
        html { background: #e7f2f4; }
        body {
            --accent: #424242; --from: #b5c9e2; --to: #e7f2f4; --card: #fff; --ink: #333; --muted: #555; --line: #d8d8d8; --cancel: #555;
            margin: 0; min-height: 100vh; min-height: 100dvh; display: flex; flex-direction: column; align-items: center; justify-content: center;
            padding: 32px 36px; background: linear-gradient(180deg, var(--from) 0%, var(--to) 100%); color: var(--ink);
            font-family: "Questrial", "Century Gothic", "Segoe UI", ui-sans-serif, system-ui, sans-serif; font-size: 14px; line-height: 20px;
        }
        body.theme_1 { --accent: #007d88; --from: #b3dcdc; --to: #eef8f7; }
        body.theme_2 { --accent: #2563eb; --from: #b4c8f5; --to: #eef3fd; }
        body.theme_3 { --accent: #0f172a; --from: #111827; --to: #1f2937; --card: #1f2937; --ink: #f3f4f6; --muted: #b6bdc8; --line: #4b5563; --cancel: #d1d5db; }
        .pay-card { width: min(340px, 100%); background: var(--card); border-radius: 0 0 2px 2px; overflow: hidden; box-shadow: 0 2px 4px rgba(0, 0, 0, .14), 0 4px 10px rgba(0, 0, 0, .12); }
        .pay-head { padding: 24px 28px; background: var(--accent); color: #fff; text-align: left; }
        .pay-head strong { display: block; font-size: 18px; line-height: 24px; font-weight: 400; overflow-wrap: anywhere; }
        .pay-head span { display: block; margin-top: 6px; color: rgba(255, 255, 255, .78); font-size: 13px; line-height: 18px; }
        .pay-body { padding: 6px 10px 0; text-align: center; }
        .pay-body.is-raster { padding: 30px 34px 24px; }
        body.theme_3 .pay-body { padding: 24px 28px 12px; }
        .qr { width: 100%; height: auto; aspect-ratio: 1; display: block; margin: 0 auto; background: #fff; object-fit: contain; }
        .pay-actions { padding: 8px 30px 24px; }
        .gpay-btn { display: block; margin: 0 0 14px; padding: 10px 12px; border-radius: 3px; background: #1a73e8; color: #fff; text-align: center; text-decoration: none; }
        .utr-form { text-align: left; }
        .utr-form label { display: block; margin-bottom: 8px; color: var(--muted); font-size: 13px; line-height: 18px; }
        .utr-form input { width: 100%; border: 1px solid var(--line); border-radius: 3px; padding: 8px 12px; font: inherit; font-size: 16px; color: #262a2e; background: #fff; }
        .utr-form input:focus { outline: none; border-color: var(--accent); }
        .utr-form button { width: 100%; margin-top: 12px; border: 0; border-radius: 3px; padding: 10px 12px; background: var(--accent); color: #fff; font: inherit; cursor: pointer; }
        body.theme_3 .utr-form button, body.theme_3 .continue { background: #34d399; color: #111827; }
        body.theme_3 .utr-form input:focus { border-color: #34d399; }
        .flash, .errors { margin: 0 0 12px; font-size: 13px; line-height: 18px; text-align: center; }
        .flash { color: #199b7b; }
        .errors { color: #e35151; }
        .until { margin: 0; padding: 18px 20px 18px; color: var(--muted); font-size: 13px; line-height: 18px; text-align: center; }
        .pay-actions + .until { padding-top: 0; }
        .until span { margin-left: 6px; color: var(--ink); font-weight: 700; font-variant-numeric: tabular-nums; }
        .cancel { display: inline-block; margin-top: 14px; padding: 8px 12px; color: var(--cancel); font-size: 13px; line-height: 18px; text-decoration: none; }
        .cancel:hover { text-decoration: underline; }
        .done { padding: 36px 24px; text-align: center; }
        .done-icon { display: grid; place-items: center; width: 60px; height: 60px; margin: 0 auto 16px; border-radius: 50%; background: #e35151; color: #fff; font-size: 28px; }
        .done-icon.ok { background: #199b7b; }
        .done h1 { margin: 0 0 6px; font-size: 20px; line-height: 26px; font-weight: 400; }
        .done p { margin: 0; color: var(--muted); font-size: 13px; overflow-wrap: anywhere; }
        .continue { display: inline-block; margin-top: 20px; padding: 8px 20px; border-radius: 3px; background: var(--accent); color: #fff; text-decoration: none; }
        @media (max-width: 360px) {
            body { padding: 24px 20px; }
            .pay-head { padding: 22px 24px; }
            .pay-actions { padding-inline: 22px; }
        }
    </style>
</head>
@php
    $checkoutTheme = $order->user?->payment_theme;
    $checkoutTheme = in_array($checkoutTheme, ['theme_1', 'theme_2', 'theme_3'], true) ? $checkoutTheme : 'theme_default';
@endphp
<body class="{{ $checkoutTheme }}">
    <main class="pay-card">
        <div class="pay-head">
            <strong>{{ $payeeName }}</strong>
            <span>{{ $order->status === 'PENDING' ? 'Scan to pay' : 'Amount' }} ₹ {{ $amountLabel }}</span>
        </div>
        @if ($order->status === 'PENDING')
            <div class="pay-body{{ $order->method === 'HDFC' ? ' is-raster' : '' }}">
                <img class="qr" src="{{ route('checkout.qr', $link->link_token) }}" alt="UPI QR code">
            </div>
            @if (($provider ?? '') === 'googlepay' || ! empty($needsUtr))
                <div class="pay-actions">
                    @if (($provider ?? '') === 'googlepay')
                        <a class="gpay-btn" href="{{ $gpayLink }}">Pay with Google Pay</a>
                    @endif
                    @if (! empty($needsUtr))
                        @if (session('success'))
                            <p class="flash">{{ session('success') }}</p>
                        @endif
                        @if ($errors->any())
                            <p class="errors">{{ $errors->first() }}</p>
                        @endif
                        <form class="utr-form" method="POST" action="{{ route('checkout.verify', $link->link_token) }}">
                            @csrf
                            <label for="utr">Enter 12-digit UTR after payment</label>
                            <input id="utr" name="utr" inputmode="numeric" maxlength="12" pattern="[0-9]{12}" value="{{ old('utr', $order->submitted_utr) }}" required>
                            <button type="submit">Confirm payment</button>
                        </form>
                    @endif
                </div>
            @endif
            <p class="until">Valid until <span id="remaining">--:--</span></p>
        @else
            @php $doneUrl = $redirectUrl ? $redirectUrl.(str_contains($redirectUrl, '?') ? '&' : '?').http_build_query(['status' => $order->status, 'order_id' => $order->order_id]) : null; @endphp
            <div class="done">
                <div class="done-icon{{ $order->status === 'SUCCESS' ? ' ok' : '' }}">{{ $order->status === 'SUCCESS' ? '✓' : '×' }}</div>
                <h1>{{ $order->status === 'SUCCESS' ? 'Payment Successful' : 'Payment '.ucfirst(strtolower($order->status)) }}</h1>
                <p>Order ID: {{ $order->order_id }}</p>
                @if ($doneUrl)
                    <a class="continue" href="{{ $doneUrl }}">Continue</a>
                @endif
            </div>
            @if ($doneUrl)
                <script>window.location = @json($doneUrl);</script>
            @endif
        @endif
    </main>
@if ($order->status === 'PENDING')
    <a class="cancel" href="{{ $redirectUrl ? $redirectUrl.(str_contains($redirectUrl, '?') ? '&' : '?').http_build_query(['status' => 'CANCELLED', 'order_id' => $order->order_id]) : 'javascript:history.back()' }}">Cancel</a>
<script>
    const statusUrl = @json(route('checkout.status', $link->link_token));
    const expiresAt = @json($expiresAt);
    const createdAt = @json($order->create_date?->getTimestamp());
    const provider = @json($order->gateway?->provider);
    // Paytm: first remote check 15s after QR create, then every 5s (avoid max-request load).
    const isPaytm = provider === 'paytm';
    const pollMs = isPaytm ? 5000 : 2000;
    const firstDelayMs = isPaytm
        ? Math.max(0, ((createdAt || Math.floor(Date.now() / 1000)) + 15) * 1000 - Date.now())
        : 0;
    const remaining = document.getElementById('remaining');
    const tick = () => {
        const left = Math.max(0, (expiresAt || 0) - Math.floor(Date.now() / 1000));
        const minutes = Math.floor(left / 60);
        const seconds = String(left % 60).padStart(2, '0');
        if (remaining) remaining.textContent = minutes + ':' + seconds;
    };
    tick();
    setInterval(tick, 1000);
    let checking = false;
    const checkStatus = async () => {
        if (checking) return;
        checking = true;
        try {
            const response = await fetch(statusUrl, { headers: { 'Accept': 'application/json' } });
            if (!response.ok) return;
            const body = await response.json();
            if (body.expired || (body.status && body.status !== 'PENDING')) {
                if (body.redirect_url) window.location = body.redirect_url;
                else window.location.reload();
            }
        } finally {
            checking = false;
        }
    };
    setTimeout(() => {
        checkStatus();
        setInterval(checkStatus, pollMs);
    }, firstDelayMs);
</script>
@endif
</body>
</html>
