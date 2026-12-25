<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Pay ₹ {{ $amountLabel }}</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; min-height: 100vh; display: grid; place-items: center; padding: 24px; background: #d9e7f5; color: #4b5563; font-family: "Segoe UI", ui-sans-serif, system-ui, sans-serif; }
        .pay-card { width: min(340px, 100%); background: #fff; border-radius: 6px; overflow: hidden; box-shadow: 0 10px 30px rgba(30, 50, 80, .12); }
        .pay-head { background: #3f3f3f; color: #fff; padding: 22px 20px 18px; }
        .pay-head strong { display: block; font-size: 1.15rem; font-weight: 650; }
        .pay-head span { display: block; margin-top: 8px; color: #d0d0d0; font-size: .95rem; }
        .pay-body { padding: 18px 18px 8px; text-align: center; }
        .qr { width: min(280px, 100%); height: auto; display: block; margin: 0 auto; }
        .until { margin: 18px 0 8px; color: #8b95a1; font-size: .95rem; }
        .cancel { display: inline-block; margin: 28px 0 18px; color: #8b95a1; text-decoration: none; font-size: 1rem; }
        .done { padding: 28px 20px 32px; text-align: center; }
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
