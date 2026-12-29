@extends('layouts.app', ['heading' => 'Payment Report', 'subheading' => ($admin ? 'Here, you can see the platform payment history' : 'Here, you can see the payment history')])
@section('content')
    @php
        $statusLabels = ['PENDING' => 'Pending', 'SUCCESS' => 'Success', 'FAILURE' => 'Failure'];
        $money = function ($value) {
            $amount = (float) $value;
            return '₹ '.((floor($amount) == $amount) ? number_format($amount, 0) : number_format($amount, 2));
        };
    @endphp

    <section class="card pay-report-card">
        <div class="card-head"><h2>Payment Report</h2></div>
        <div class="card-body">
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>Customer Name</th>
                            <th>Gateway Transaction ID</th>
                            <th>Transaction ID</th>
                            <th>Amount</th>
                            <th class="col-status">Status</th>
                            <th class="col-date">Date</th>
                        </tr>
                    </thead>
                    <tbody>
                    @forelse ($orders as $order)
                        @php
                            $customerName = trim((string) ($order->report_customer_name ?: $order->customer_name)) ?: '—';
                        @endphp
                        <tr>
                            <th class="fw-semibold">{{ $customerName }}</th>
                            <td>{{ $order->utr ?: '—' }}</td>
                            <td><a href="{{ route('orders.show', $order) }}">{{ $order->order_id }}</a></td>
                            <td>{{ $money($order->amount) }}</td>
                            <td><span class="badge {{ $order->status }}">{{ $statusLabels[$order->status] ?? $order->status }}</span></td>
                            <td class="col-date">{{ $order->create_date ? $order->create_date->format('d-m-Y h:i A') : '—' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="pay-report-empty">No Transaction Found</td>
                        </tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            {{ $orders->links() }}
        </div>
    </section>

    <section class="card pay-report-status">
        <div class="card-head"><h2>Status Guide</h2></div>
        <div class="card-body">
            <ul>
                <li><span class="st-pending">Pending </span><span>: Payment is being verified. The transaction will be verified within 5-15 minutes. Please wait.</span></li>
                <li><span class="st-success">Success </span><span>: Your payment has been completed successfully.</span></li>
                <li><span class="st-failure">Failure </span><span>: Payment has not been received, or you have entered an incorrect UTR number. Please verify your UTR and submit the request again.</span></li>
            </ul>
        </div>
    </section>
@endsection
