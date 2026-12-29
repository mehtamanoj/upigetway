@if ($payment)
    @php $token = $payment->order->link->link_token; @endphp
    <div class="terms-modal" id="plan-pay" data-plan-pay="{{ route('plans.status', $payment) }}" data-done="{{ route('plans.subscription') }}">
        <div class="terms-dialog" role="dialog" aria-modal="true" aria-labelledby="plan-pay-title">
            <div class="terms-head"><h5 id="plan-pay-title">Scan &amp; Pay</h5></div>
            <div class="terms-body plan-pay-body">
                <h5>{{ $payment->plan_name }}{{ $payment->quantity > 1 ? ' × '.$payment->quantity : '' }}</h5>
                <img src="{{ route('checkout.qr', $token) }}" alt="QR Code">
                <p class="plan-pay-amount">₹ {{ \App\Models\Plan::money($payment->order->payableAmount()) }}</p>
                <form method="POST" action="{{ route('plans.utr', $payment) }}">
                    @csrf
                    <label for="plan-utr">Enter UTR Number</label>
                    <input id="plan-utr" name="utr" value="{{ old('utr', $payment->order->submitted_utr) }}" placeholder="Enter UTR after payment" maxlength="12" inputmode="numeric" pattern="[0-9]{12}" autocomplete="off" required>
                    <p class="plan-pay-help">After making the payment, enter the UTR reference number here and submit.</p>
                    <button class="btn" type="submit">Submit UTR</button>
                    <a class="btn outline" href="{{ url()->current() }}">Cancel</a>
                    <p class="plan-pay-note">Your plan will be activated automatically once the payment is confirmed.</p>
                </form>
            </div>
        </div>
    </div>
@endif
