@extends('layouts.app', ['heading' => 'Payment Links', 'subheading' => 'Create a dynamic QR payment link and share it with your customer'])
@section('content')
    @php
        $statusLabels = ['PENDING' => 'Pending', 'SUCCESS' => 'Success', 'FAILURE' => 'Failure'];
        $money = function ($value) {
            $amount = (float) $value;
            return '₹ '.((floor($amount) == $amount) ? number_format($amount, 0) : number_format($amount, 2));
        };
    @endphp
    <form class="card form-card" method="POST" action="{{ route('orders.store') }}">
        @csrf
        <div class="card-head"><h2>Create Payment Link</h2></div>
        <div class="card-body">
            <div class="form-grid is-three">
                <div>
                    <label for="order_id">Order ID</label>
                    <input id="order_id" name="order_id" value="{{ old('order_id') }}" placeholder="Generated if empty">
                </div>
                <div>
                    <label for="amount">Amount<span class="req">*</span></label>
                    <input id="amount" name="amount" inputmode="decimal" value="{{ old('amount') }}" placeholder="Enter amount" required>
                </div>
                <div>
                    <label for="customer_mobile">Customer Mobile<span class="req">*</span></label>
                    <input id="customer_mobile" name="customer_mobile" inputmode="numeric" maxlength="10" value="{{ old('customer_mobile') }}" placeholder="Enter mobile number" required>
                </div>
                <div>
                    <label for="customer_name">Customer Name</label>
                    <input id="customer_name" name="customer_name" value="{{ old('customer_name') }}" placeholder="Enter customer name">
                </div>
                <div>
                    <label for="gateway_id">Merchant</label>
                    <select id="gateway_id" name="gateway_id">
                        <option value="">Auto (amount limit + rotate)</option>
                        @foreach ($gateways as $gateway)
                            <option value="{{ $gateway->id }}" @selected((string) old('gateway_id') === (string) $gateway->id)>{{ $gateway->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="expiry_seconds">Expiry (seconds)</label>
                    <input id="expiry_seconds" name="expiry_seconds" inputmode="numeric" value="{{ old('expiry_seconds', 7200) }}">
                </div>
                <div>
                    <label for="redirect_url">Redirect URL</label>
                    <input id="redirect_url" name="redirect_url" type="url" value="{{ old('redirect_url') }}" placeholder="https://example.com/paid">
                </div>
                <div class="span-2">
                    <label for="remark1">Remark</label>
                    <input id="remark1" name="remark1" value="{{ old('remark1') }}" placeholder="Enter remark">
                </div>
                <div class="span-all">
                    <label for="remark2">Note</label>
                    <textarea id="remark2" name="remark2" rows="3" placeholder="Enter note">{{ old('remark2') }}</textarea>
                </div>
            </div>
            <button class="btn form-submit">Create Link</button>
        </div>
    </form>

    <section class="card pay-report-card">
        <div class="card-head"><h2>Payment Links</h2></div>
        @if ($orders->isEmpty())
            @include('partials.empty', ['emptyTitle' => 'No Payment Link Found', 'emptyNote' => 'Payment links will appear here'])
        @else
            <div class="card-body">
                <div class="table-responsive">
                    <table>
                        <thead>
                            <tr>
                                <th class="col-index">#</th>
                                <th>Order ID</th>
                                <th>Customer Name</th>
                                <th>Amount</th>
                                <th class="col-status">Status</th>
                                <th>Date</th>
                                <th>Link</th>
                            </tr>
                        </thead>
                        <tbody>
                        @foreach ($orders as $order)
                            <tr>
                                <td class="col-index">{{ $orders->firstItem() + $loop->index }}</td>
                                <td><a href="{{ route('orders.show', $order) }}">{{ $order->order_id }}</a></td>
                                <td>{{ $order->customer_name ?: '—' }}</td>
                                <td>{{ $money($order->amount) }}</td>
                                <td><span class="badge {{ $order->status }}">{{ $statusLabels[$order->status] ?? $order->status }}</span></td>
                                <td>{{ $order->create_date ? $order->create_date->format('d-m-Y h:i A') : '—' }}</td>
                                <td>
                                    @if ($order->link)
                                        <span class="links">
                                            <a class="btn btn-outline" href="{{ route('checkout', $order->link->link_token) }}" target="_blank" rel="noopener">Open</a>
                                            <button class="btn btn-outline" type="button" data-copy="{{ route('checkout', $order->link->link_token) }}">Copy</button>
                                        </span>
                                    @else
                                        —
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
                {{ $orders->links() }}
            </div>
        @endif
    </section>
@endsection
