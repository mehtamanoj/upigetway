@extends('layouts.app', ['title' => 'Transaction Details', 'heading' => 'Transaction Details', 'subheading' => 'Order ID: '.$order->order_id])
@section('back')
    <a class="merchant-back" href="{{ route('orders.index') }}">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="19" y1="12" x2="5" y2="12"/><polyline points="12 19 5 12 12 5"/></svg>
        Back to Transactions
    </a>
@endsection
@section('content')
    @php
        $statusLabels = ['PENDING' => 'Pending', 'SUCCESS' => 'Success', 'FAILURE' => 'Failure'];
        $amount = (float) $order->amount;
        $amountLabel = '₹ '.((floor($amount) == $amount) ? number_format($amount, 0) : number_format($amount, 2));
        $statusIcon = ['SUCCESS' => 'success', 'FAILURE' => 'failure'][$order->status] ?? 'pending';
        $editOpen = $errors->has('status') || old('status');
    @endphp
    <section class="txn-metrics is-three">
        @include('partials.metric', ['icon' => 'amount', 'value' => $amountLabel, 'label' => 'Amount'])
        @include('partials.metric', ['icon' => $statusIcon, 'value' => $statusLabels[$order->status] ?? $order->status, 'label' => 'Status'])
        @include('partials.metric', ['icon' => 'receipt', 'value' => $order->utr ?: '—', 'label' => 'UTR'])
    </section>

    <section class="card form-card">
        <div class="card-head">
            <h2>Order Summary</h2>
            @if ($order->status === 'PENDING')
                <button class="btn btn-outline" type="button" data-modal-open="status-modal">Edit Status</button>
            @endif
        </div>
        <div class="card-body">
            <dl class="detail-grid">
                <div><dt>Customer Name</dt><dd>{{ $order->customer_name ?: '—' }}</dd></div>
                <div><dt>Customer Mobile</dt><dd>{{ $order->customer_mobile ?: '—' }}</dd></div>
                <div><dt>Service</dt><dd>{{ $order->method ?: '—' }}</dd></div>
                <div><dt>Created</dt><dd>{{ $order->create_date ? $order->create_date->format('d-m-Y h:i A') : '—' }}</dd></div>
            </dl>
            @if ($order->payableAmount() !== \App\Support\Money::normalize($order->amount))
                <p class="form-note">QR amount ₹ {{ $order->payableAmount() }}. The order stays ₹ {{ $order->amount }} after payment.</p>
            @endif
            @if ($order->link)
                <div class="links form-submit">
                    <a class="btn" href="{{ route('checkout', $order->link->link_token) }}" target="_blank" rel="noopener">Open Checkout</a>
                    <button class="btn outline" type="button" data-copy="{{ route('checkout', $order->link->link_token) }}">Copy Link</button>
                </div>
            @endif
        </div>
    </section>

    @if ($order->status === 'PENDING')
        <form class="card form-card" method="POST" action="{{ route('orders.verify', $order) }}">
            @csrf
            <div class="card-head"><h2>Check Payment</h2></div>
            <div class="card-body">
                <div class="form-grid">
                    <div>
                        <label for="check_utr">12-digit UTR</label>
                        <input id="check_utr" name="utr" inputmode="numeric" maxlength="12" value="{{ $editOpen ? $order->submitted_utr : old('utr', $order->submitted_utr) }}" placeholder="Enter UTR (optional)">
                    </div>
                    <div class="form-inline-action">
                        <button class="btn">Check Payment</button>
                    </div>
                </div>
            </div>
        </form>

        <div class="terms-modal" id="status-modal" @unless ($editOpen) hidden @endunless>
            <form class="terms-dialog ticket-form" method="POST" action="{{ route('orders.update', $order) }}" role="dialog" aria-modal="true" aria-labelledby="status-title">
                @csrf @method('PATCH')
                <div class="terms-head">
                    <h5 id="status-title">Edit Transaction Status</h5>
                    <button type="button" class="terms-close" data-modal-close aria-label="Close">
                        <svg viewBox="0 0 16 16"><path d="M.293.293a1 1 0 0 1 1.414 0L8 6.586 14.293.293a1 1 0 1 1 1.414 1.414L9.414 8l6.293 6.293a1 1 0 0 1-1.414 1.414L8 9.414l-6.293 6.293a1 1 0 0 1-1.414-1.414L6.586 8 .293 1.707a1 1 0 0 1 0-1.414z"/></svg>
                    </button>
                </div>
                <div class="terms-body">
                    <div class="connect-field">
                        <label for="status">Status<span class="req">*</span></label>
                        <select id="status" name="status">
                            <option value="SUCCESS" @selected(old('status') === 'SUCCESS')>Success</option>
                            <option value="FAILURE" @selected(old('status', 'FAILURE') === 'FAILURE')>Failure</option>
                        </select>
                    </div>
                    <div class="connect-field">
                        <label for="utr">UTR Transaction Id<span class="req" data-utr-req>*</span></label>
                        <input id="utr" name="utr" value="{{ $editOpen ? old('utr') : '' }}" placeholder="Enter UTR Transaction Id">
                        <span class="form-note">Required when status is Success.</span>
                    </div>
                </div>
                <div class="terms-foot">
                    <button class="btn secondary" type="button" data-modal-close>Close</button>
                    <button class="btn">Done</button>
                </div>
            </form>
        </div>
    @endif

    <section class="card pay-report-card">
        <div class="card-head"><h2>Payment Gateway</h2></div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="detail-table">
                    <tbody>
                    @foreach ($gatewayData as $label => $value)
                        <tr>
                            <th>{{ $label }}</th>
                            <td>{{ $value !== null && $value !== '' ? $value : '—' }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </section>
@endsection
