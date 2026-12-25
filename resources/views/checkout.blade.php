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
            margin: 0;
            min-height: 100vh;
            display: grid;
            place-items: center;
            padding: 24px;
            background: #f3f4f6;
            color: #4b5563;
            font-family: "DM Sans", "Segoe UI", ui-sans-serif, system-ui, sans-serif;
        }
        .pay-card {
            width: min(360px, 100%);
            background: #fff;
            border-radius: 16px;
            overflow: hidden;
            border: 1px solid #e5e7eb;
            box-shadow: 0 16px 40px rgba(17, 24, 39, .08);
        }
        .pay-head { background: #15715a; color: #fff; padding: 22px 20px 18px; }
        .pay-head strong { display: block; font-size: 1.15rem; font-weight: 700; }
        .pay-head span { display: block; margin-top: 8px; color: #d1fae5; font-size: .95rem; }
        .pay-body { padding: 18px 18px 8px; text-align: center; }
        .qr { width: min(280px, 100%); height: auto; display: block; margin: 0 auto; }
        .until { margin: 18px 0 8px; color: #6b7280; font-size: .95rem; }
        .cancel { display: inline-block; margin: 28px 0 18px; color: #6b7280; text-decoration: none; font-size: 1rem; }
        .done { padding: 28px 20px 32px; text-align: center; }
        .done a { color: #15715a; }
        .pay-actions { padding: 0 18px 8px; }
        .gpay-btn { display: block; margin: 0 0 14px; padding: 11px 12px; border-radius: 8px; background: #1a73e8; color: #fff; text-align: center; text-decoration: none; font-weight: 650; }
        .utr-form { text-align: left; margin: 8px 0 12px; }
        .utr-form label { display: block; margin-bottom: 6px; color: #5b6570; font-size: .9rem; }
        .utr-form input { width: 100%; border: 1px solid #d5dde6; border-radius: 8px; padding: 10px 12px; font: inherit; }
        .utr-form button { width: 100%; margin-top: 10px; border: 0; border-radius: 8px; padding: 11px 12px; background: #1a73e8; color: #fff; font: inherit; font-weight: 650; cursor: pointer; }
        .flash { margin: 0 18px 12px; color: #0b6b3a; font-size: .9rem; text-align: center; }
        .errors { margin: 0 18px 12px; color: #b42318; font-size: .9rem; text-align: center; }
    </style>
</head>
<body>
    <main class="pay-card">
        <div class="pay-head">
            <strong>{{ $payeeName }}</strong>
            <span>Scan to pay ₹ {{ $amountLabel }}</span>
        </div>
        @if ($order->status === 'PENDING')
            <div class="pay-body">
                <img class="qr" src="{{ route('checkout.qr', $link->link_token) }}" alt="UPI QR code">
                <p class="until">Valid until <span id="remaining">--:--</span></p>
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
            @if ($redirectUrl)
                <div style="text-align: center;"><a class="cancel" href="{{ $redirectUrl }}{{ str_contains($redirectUrl, '?') ? '&' : '?' }}{{ http_build_query(['status' => 'CANCELLED', 'order_id' => $order->order_id]) }}">Cancel the Transaction</a></div>
            @endif
        @else
            @php $doneUrl = $redirectUrl ? $redirectUrl.(str_contains($redirectUrl, '?') ? '&' : '?').http_build_query(['status' => $order->status, 'order_id' => $order->order_id]) : null; @endphp
            <div class="done">
                <p>Payment {{ strtolower($order->status) }}.</p>
                @if ($doneUrl)
                    <p><a class="cancel" href="{{ $doneUrl }}">Continue</a></p>
                @endif
            </div>
            @if ($doneUrl)
                <script>window.location = @json($doneUrl);</script>
            @endif
        @endif
    </main>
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
