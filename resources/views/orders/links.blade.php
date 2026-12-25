@extends('layouts.app', ['heading' => 'Payment links', 'subheading' => 'Create a dynamic QR payment link and share it with your customer.'])
@section('content')
    <section class="card" style="max-width: 720px;">
        <div class="card-head"><h2>New link</h2></div>
        <form method="POST" action="{{ route('orders.store') }}">
            @csrf
            <div class="row">
                <div>
                    <label for="order_id">Order ID</label>
                    <input id="order_id" name="order_id" value="{{ old('order_id') }}" placeholder="Generated if empty">
                </div>
                <div>
                    <label for="amount">Amount</label>
                    <input id="amount" name="amount" value="{{ old('amount') }}" required>
                </div>
                <div>
                    <label for="customer_mobile">Customer mobile</label>
                    <input id="customer_mobile" name="customer_mobile" inputmode="numeric" maxlength="10" value="{{ old('customer_mobile') }}" required>
                </div>
            </div>
            <div class="row">
                <div>
                    <label for="customer_name">Customer name</label>
                    <input id="customer_name" name="customer_name" value="{{ old('customer_name') }}">
                </div>
                <div>
                    <label for="gateway_id">Service</label>
                    <select id="gateway_id" name="gateway_id">
                        <option value="">Auto (amount limit + rotate)</option>
                        @foreach ($gateways as $gateway)
                            <option value="{{ $gateway->id }}" @selected((string) old('gateway_id') === (string) $gateway->id)>{{ $gateway->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="expiry_seconds">Expiry seconds</label>
                    <input id="expiry_seconds" name="expiry_seconds" value="{{ old('expiry_seconds', 7200) }}">
                </div>
            </div>
            <label for="redirect_url">Redirect URL</label>
            <input id="redirect_url" name="redirect_url" type="url" value="{{ old('redirect_url') }}">
            <label for="remark1">Remark</label>
            <input id="remark1" name="remark1" value="{{ old('remark1') }}">
            <label for="remark2">Note</label>
            <textarea id="remark2" name="remark2">{{ old('remark2') }}</textarea>
            <button class="btn" style="margin-top: 16px;">Create link</button>
        </form>
    </section>
    <section class="card table-wrap" style="margin-top: 16px;">
        <table>
            <thead><tr><th>Order</th><th>Amount</th><th>Status</th><th>Link</th></tr></thead>
            <tbody>
            @forelse ($orders as $order)
                <tr>
                    <td><a href="{{ route('orders.show', $order) }}">{{ $order->order_id }}</a></td>
                    <td>{{ $order->amount }}</td>
                    <td><span class="badge {{ $order->status }}">{{ $order->status }}</span></td>
                    <td>@if ($order->link)<a href="{{ route('checkout', $order->link->link_token) }}">Open</a>@endif</td>
                </tr>
            @empty
                <tr><td colspan="4" class="muted">No payment links yet.</td></tr>
            @endforelse
            </tbody>
        </table>
        {{ $orders->links() }}
    </section>
@endsection
