@extends('layouts.app', ['heading' => $order->order_id, 'subheading' => 'Order details, checkout link, and payment status.'])
@section('content')
    <section class="card">
        <p>Amount <strong>{{ $order->amount }}</strong> · <span class="badge {{ $order->status }}">{{ $order->status }}</span></p>
        @if ($order->payableAmount() !== \App\Support\Money::normalize($order->amount))
            <p class="muted">QR amount ₹{{ $order->payableAmount() }}. The order stays ₹{{ $order->amount }} after payment.</p>
        @endif
        <p class="muted">Service {{ $order->method }} · Customer {{ $order->customer_name }} {{ $order->customer_mobile }}</p>
        @if ($order->link)
            <p><a href="{{ route('checkout', $order->link->link_token) }}">Open checkout</a></p>
        @endif
        @if ($order->status === 'PENDING')
            <form method="POST" action="{{ route('orders.verify', $order) }}" class="row">
                @csrf
                <div>
                    <label for="check_utr">12-digit UTR</label>
                    <input id="check_utr" name="utr" value="{{ old('utr', $order->submitted_utr) }}">
                </div>
                <button class="btn">Check payment</button>
            </form>
            <form method="POST" action="{{ route('orders.update', $order) }}" style="margin-top: 16px;">
                @csrf @method('PATCH')
                <label for="status">Update status</label>
                <select id="status" name="status">
                    <option value="SUCCESS" @selected(old('status') === 'SUCCESS')>SUCCESS</option>
                    <option value="FAILURE" @selected(old('status') === 'FAILURE')>FAILURE</option>
                </select>
                <label for="utr">UTR</label>
                <input id="utr" name="utr" value="{{ old('utr') }}" placeholder="Required when status is SUCCESS">
                <button class="btn" style="margin-top: 16px;">Update</button>
            </form>
        @endif
    </section>
    <section class="card" style="margin-top: 16px;">
        <h2>Payment gateway</h2>
        <table>
            <tbody>
            @foreach ($gatewayData as $label => $value)
                <tr>
                    <th style="text-align: left; width: 220px;">{{ $label }}</th>
                    <td>{{ $value !== null && $value !== '' ? $value : '—' }}</td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </section>
@endsection
