<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Pay ₹ {{ $amountLabel }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * { box-sizing: border-box; }
        body {
            --accent: #15715a; --page: #f4f6f8; --card: #fff; --ink: #262a2e; --muted: #6f6f6f; --line: #eaeaea;
            margin: 0; min-height: 100vh; display: flex; flex-direction: column; align-items: center; justify-content: center;
            padding: 24px 16px; background: var(--page); color: var(--ink);
            font-family: "DM Sans", "Segoe UI", ui-sans-serif, system-ui, sans-serif; font-size: 16px; line-height: 24px;
        }
        body.theme_1 { --accent: #007d88; }
        body.theme_2 { --accent: #2563eb; }
        body.theme_3 { --accent: #34d399; --page: #111827; --card: #1f2937; --ink: #f3f4f6; --muted: #9ca3af; --line: #374151; }
        .pay-card { width: min(400px, 100%); background: var(--card); border-top: 4px solid var(--accent); border-radius: 8px; overflow: hidden; box-shadow: 0 8px 30px rgba(17, 24, 39, .08); }
        .pay-head { padding: 24px 20px 16px; text-align: center; border-bottom: 1px solid var(--line); }
        .pay-head strong { display: block; font-size: 22px; line-height: 28px; font-weight: 600; overflow-wrap: anywhere; }
        .pay-head span { display: block; margin-top: 4px; color: var(--muted); font-size: 14px; line-height: 21px; }
        .pay-amount { display: grid; grid-template-columns: 1fr 1fr; text-align: center; border-bottom: 1px solid var(--line); }
        .pay-amount span { display: flex; align-items: center; justify-content: center; padding: 16px 8px; font-weight: 600; }
        .pay-amount strong { padding: 14px 8px; border-left: 1px solid var(--line); color: var(--accent); font-size: 24px; line-height: 32px; font-weight: 700; }
        .pay-body { padding: 20px; text-align: center; }
        .qr { width: min(300px, 100%); height: auto; aspect-ratio: 1; display: block; margin: 0 auto; background: #fff; border-radius: 4px; }
        .pay-actions { padding: 0 20px 20px; }
        .gpay-btn { display: block; margin: 0 0 14px; padding: 10px 12px; border-radius: 6px; background: #1a73e8; color: #fff; text-align: center; text-decoration: none; font-weight: 500; }
        .utr-form { text-align: left; }
        .utr-form label { display: block; margin-bottom: 8px; font-size: 14px; line-height: 21px; }
        .utr-form input { width: 100%; border: 1px solid #d8d8d8; border-radius: 6px; padding: 6px 12px; font: inherit; color: #262a2e; background: #fff; }
        .utr-form input:focus { outline: none; border-color: var(--accent); }
        .utr-form button { width: 100%; margin-top: 12px; border: 0; border-radius: 6px; padding: 8px 12px; background: var(--accent); color: #fff; font: inherit; font-weight: 500; cursor: pointer; }
        body.theme_3 .utr-form button { color: #111827; }
        .flash, .errors { margin: 0 0 12px; font-size: 14px; line-height: 21px; text-align: center; }
        .flash { color: #199b7b; }
        .errors { color: #e35151; }
        .pay-foot { display: flex; align-items: center; justify-content: space-between; gap: 12px; padding: 16px 20px; border-top: 1px solid var(--line); }
        .until { margin: 0; color: var(--muted); }
        .until span { margin-left: 6px; color: var(--ink); font-weight: 600; }
        .cancel { display: inline-block; padding: 6px 16px; border-radius: 6px; background: #fde8e8; color: #e35151; text-decoration: none; font-weight: 500; }
        .done { padding: 32px 20px; text-align: center; }
        .done-icon { display: grid; place-items: center; width: 64px; height: 64px; margin: 0 auto 16px; border-radius: 50%; background: #e35151; color: #fff; font-size: 30px; }
        .done-icon.ok { background: #199b7b; }
        .done h1 { margin: 0 0 4px; font-size: 22px; line-height: 28px; font-weight: 600; }
        .done p { margin: 0; color: var(--muted); }
        .continue { display: inline-block; margin-top: 20px; padding: 6px 16px; border-radius: 6px; background: var(--accent); color: #fff; text-decoration: none; }
        .powered { margin-top: 16px; color: var(--muted); font-size: 12px; line-height: 18px; }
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
            <span>Transfer to</span>
        </div>
        <div class="pay-amount">
            <span>Total Amount</span>
            <strong>₹ {{ $amountLabel }}</strong>
        </div>
        @if ($order->status === 'PENDING')
            <div class="pay-body">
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
            <div class="pay-foot">
                <p class="until">Expire in<span id="remaining">--:--</span></p>
                @if ($redirectUrl)
                    <a class="cancel" href="{{ $redirectUrl }}{{ str_contains($redirectUrl, '?') ? '&' : '?' }}{{ http_build_query(['status' => 'CANCELLED', 'order_id' => $order->order_id]) }}">Cancel</a>
                @endif
            </div>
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
    <div class="powered">Powered by Paynorr</div>
@if ($order->status === 'PENDING')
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
