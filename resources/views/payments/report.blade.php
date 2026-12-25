@extends('layouts.app', ['heading' => 'Transection Report'])
@section('content')
    <p class="muted">{{ $admin ? 'Platform transactions by date.' : 'Your transactions by date.' }} Default range is today.</p>

    <form class="card" method="GET" action="{{ route('payments.report') }}">
        <div class="row">
            <div>
                <label for="from">From</label>
                <input id="from" name="from" type="date" value="{{ $from }}" required>
            </div>
            <div>
                <label for="to">To</label>
                <input id="to" name="to" type="date" value="{{ $to }}" required>
            </div>
            <div>
                <label for="status">Status</label>
                <select id="status" name="status">
                    <option value="">Any</option>
                    @foreach (['PENDING', 'SUCCESS', 'FAILURE'] as $option)
                        <option value="{{ $option }}" @selected((string) $status === $option)>{{ $option }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="amount">Amount</label>
                <input id="amount" name="amount" inputmode="decimal" value="{{ $amount }}" placeholder="e.g. 100.00">
            </div>
            <div>
                <label for="merchant">Merchant</label>
                <select id="merchant" name="merchant">
                    <option value="">Any</option>
                    @foreach ($merchants as $index => $connection)
                        @php
                            $label = trim((string) ($connection->display_name ?: $connection->upi_id ?: $connection->phone)) ?: 'Merchant #'.$connection->id;
                            $type = config('payments.providers.'.$connection->provider, strtoupper($connection->provider));
                            if ($admin) {
                                $label = ($connection->user->name ?? 'Agent').' · '.$label;
                            }
                        @endphp
                        <option value="{{ $connection->id }}" @selected((string) $merchant === (string) $connection->id)>
                            #{{ $index + 1 }} {{ $label }} ({{ $type }})
                        </option>
                    @endforeach
                </select>
            </div>
        </div>
        <div class="row" style="margin-top: 12px;">
            <div class="links" style="align-items: end; padding-bottom: 2px;">
                <button class="btn">Filter</button>
                <a class="btn secondary" href="{{ route('payments.report') }}">Today</a>
            </div>
        </div>
    </form>

    <section class="grid stats" style="margin-top: 16px;">
        <article class="card stat">
            <span class="muted">Success amount</span>
            <strong>₹{{ number_format((float) $totals['success_amount'], 2) }}</strong>
            <span class="muted">{{ $totals['success_count'] }} txn</span>
        </article>
        <article class="card stat">
            <span class="muted">Pending amount</span>
            <strong>₹{{ number_format((float) $totals['pending_amount'], 2) }}</strong>
            <span class="muted">{{ $totals['pending_count'] }} txn</span>
        </article>
        <article class="card stat">
            <span class="muted">Failed amount</span>
            <strong>₹{{ number_format((float) $totals['failure_amount'], 2) }}</strong>
            <span class="muted">{{ $totals['failure_count'] }} txn</span>
        </article>
        <article class="card stat">
            <span class="muted">Date range</span>
            <strong style="font-size: 1rem;">{{ $from === $to ? $from : $from.' → '.$to }}</strong>
        </article>
    </section>

    <section class="card" style="margin-top: 16px; overflow: auto;">
        <table>
            <thead>
                <tr>
                    <th>Order ID</th>
                    <th>Customer Name</th>
                    <th>Mobile No</th>
                    <th>Amount</th>
                    <th>UTR</th>
                    <th>Status</th>
                    <th>Customer VPA</th>
                    <th>Created Time</th>
                    <th>Update Time</th>
                    <th>Merchent Type</th>
                    <th>Merchant VPA</th>
                    <th>VPA Name</th>
                </tr>
            </thead>
            <tbody>
            @forelse ($orders as $order)
                @php
                    $customerName = trim((string) ($order->report_customer_name ?: $order->customer_name)) ?: '—';
                    $customerVpa = trim((string) ($order->customer_vpa ?? ''));
                    if ($customerVpa !== '' && ! str_contains($customerVpa, '@')) {
                        $customerVpa = '';
                    }
                    $merchantType = config('payments.providers.'.strtolower((string) $order->method), $order->method ?: '—');
                @endphp
                <tr>
                    <td><a href="{{ route('orders.show', $order) }}">{{ $order->order_id }}</a></td>
                    <td>{{ $customerName }}</td>
                    <td>{{ $order->customer_mobile ?: '—' }}</td>
                    <td>₹{{ number_format((float) $order->amount, 2) }}</td>
                    <td>{{ $order->utr ?: '—' }}</td>
                    <td><span class="badge {{ $order->status }}">{{ $order->status }}</span></td>
                    <td>{{ $customerVpa !== '' ? $customerVpa : '—' }}</td>
                    <td>{{ $order->create_date ? $order->create_date->format('d M Y H:i') : '—' }}</td>
                    <td>{{ $order->update_date ? \Illuminate\Support\Carbon::parse($order->update_date)->format('d M Y H:i') : '—' }}</td>
                    <td>{{ $merchantType }}</td>
                    <td>{{ $order->payee_vpa ?: '—' }}</td>
                    <td>{{ $order->gateway?->display_name ?: '—' }}</td>
                </tr>
            @empty
                <tr><td colspan="12" class="muted">No transactions in this range.</td></tr>
            @endforelse
            </tbody>
        </table>
        {{ $orders->links() }}
    </section>
@endsection
