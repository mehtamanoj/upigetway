@extends('layouts.app', ['heading' => 'Transaction', 'subheading' => 'Search and export orders by amount, order ID, UTR, mobile, status, or date.'])
@section('content')
    <form class="card" method="GET" action="{{ route('orders.index') }}">
        <div class="row">
            <div>
                <label for="filter_by">Filter by</label>
                <select id="filter_by" name="filter_by">
                    <option value="">Select</option>
                    <option value="amount" @selected(request('filter_by') === 'amount')>Amount</option>
                    <option value="order_id" @selected(request('filter_by') === 'order_id')>Order ID</option>
                    <option value="utr" @selected(request('filter_by') === 'utr')>UTR</option>
                    <option value="mobile" @selected(request('filter_by') === 'mobile')>Mobile No.</option>
                </select>
            </div>
            <div>
                <label for="q">Value</label>
                <input id="q" name="q" value="{{ request('q') }}" placeholder="Enter value">
            </div>
            <div>
                <label for="status">Status</label>
                <select id="status" name="status">
                    <option value="">Any</option>
                    @foreach (['PENDING', 'SUCCESS', 'FAILURE'] as $status)
                        <option value="{{ $status }}" @selected(request('status') === $status)>{{ $status }}</option>
                    @endforeach
                </select>
            </div>
        </div>
        <div class="row" style="margin-top: 12px;">
            <div>
                <label for="from">From</label>
                <input id="from" name="from" type="date" value="{{ request('from') }}">
            </div>
            <div>
                <label for="to">To</label>
                <input id="to" name="to" type="date" value="{{ request('to') }}">
            </div>
            <div class="links" style="align-items: end; padding-bottom: 2px;">
                <button class="btn">Filter</button>
                <a class="btn secondary" href="{{ route('orders.index') }}">Clear</a>
                <a class="btn secondary" href="{{ route('orders.index', request()->query() + ['export' => 1]) }}">Export</a>
            </div>
        </div>
    </form>
    <section class="card table-wrap" style="margin-top: 16px;">
        <table>
            <thead>
                <tr>
                    <th>Order ID</th>
                    <th>Mobile No.</th>
                    <th>Customer Name</th>
                    <th>Amount</th>
                    <th>UTR</th>
                    <th>Status</th>
                    <th>Time</th>
                </tr>
            </thead>
            <tbody>
            @forelse ($orders as $order)
                <tr>
                    <td><a href="{{ route('orders.show', $order) }}">{{ $order->order_id }}</a></td>
                    <td>{{ $order->customer_mobile ?: '—' }}</td>
                    <td>{{ $order->customer_name ?: '—' }}</td>
                    <td>₹{{ number_format((float) $order->amount, 2) }}</td>
                    <td>{{ $order->utr ?: '—' }}</td>
                    <td><span class="badge {{ $order->status }}">{{ $order->status }}</span></td>
                    <td>
                        <div>Created: {{ $order->create_date ? $order->create_date->format('d M Y H:i') : '—' }}</div>
                        <div class="muted">Updated: {{ $order->update_date ? \Illuminate\Support\Carbon::parse($order->update_date)->format('d M Y H:i') : '—' }}</div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="muted">No matching orders.</td></tr>
            @endforelse
            </tbody>
        </table>
        {{ $orders->links() }}
    </section>
@endsection
