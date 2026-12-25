@extends('layouts.app', ['heading' => $admin ? 'Admin overview' : 'Dashboard'])
@section('content')
    <p class="muted">{{ $admin ? 'Totals for every merchant on the platform.' : 'Totals for your account.' }}</p>
    @if ($admin)
        <section class="grid stats">
            <article class="card stat"><span class="muted">Today's revenue</span><strong>₹{{ number_format((float) $todayPaid, 2) }}</strong></article>
            <article class="card stat"><span class="muted">Successful today</span><strong>{{ $todayPaidCount }}</strong></article>
            <article class="card stat"><span class="muted">Pending today</span><strong>₹{{ number_format((float) $todayPending, 2) }}</strong></article>
            <article class="card stat"><span class="muted">Failed today</span><strong>₹{{ number_format((float) $todayFailed, 2) }}</strong></article>
        </section>
        <section class="grid stats" style="margin-top: 16px;">
            <article class="card stat"><span class="muted">Merchants</span><strong><a href="{{ route('admin.agents') }}">{{ $merchants }}</a></strong></article>
            <article class="card stat"><span class="muted">Open tickets</span><strong>{{ $openTickets }}</strong></article>
            <article class="card stat"><span class="muted">Pending payouts</span><strong>{{ $pendingPayouts }}</strong></article>
            <article class="card stat"><span class="muted">Success rate</span><strong>{{ $successRate }}%</strong></article>
        </section>
        <p class="links" style="margin-top: 16px;">
            <a class="btn small" href="{{ route('admin.agents') }}">Agents</a>
            <a class="btn secondary small" href="{{ route('orders.index') }}">All orders</a>
            <a class="btn secondary small" href="{{ route('admin.payouts') }}">Payouts</a>
            <a class="btn secondary small" href="{{ route('support.index') }}">Support</a>
        </p>
    @else
        <section class="grid stats">
            <article class="card stat"><span class="muted">Today receive amount</span><strong>₹{{ number_format((float) $todayPaid, 2) }}</strong></article>
            <article class="card stat"><span class="muted">Today success transactions</span><strong>{{ $todayPaidCount }}</strong></article>
            <article class="card stat"><span class="muted">Today pending transactions</span><strong>{{ $todayPendingCount }}</strong></article>
            <article class="card stat"><span class="muted">Pending amount today</span><strong>₹{{ number_format((float) $todayPending, 2) }}</strong></article>
        </section>
    @endif
    <section class="grid stats" style="margin-top: 16px;">
        <article class="card stat"><span class="muted">Orders</span><strong>{{ $total }}</strong></article>
        <article class="card stat"><span class="muted">Paid</span><strong>₹{{ number_format((float) $paid, 2) }}</strong></article>
        <article class="card stat"><span class="muted">Pending</span><strong>₹{{ number_format((float) $pending, 2) }}</strong></article>
        <article class="card stat"><span class="muted">Paid today</span><strong>₹{{ number_format((float) $today, 2) }}</strong></article>
    </section>
    <section class="card" style="margin-top: 16px;">
        <h2>Last 30 days — success amount</h2>
        <p class="muted" style="margin-top: 0;">Daily total of successful payments.</p>
        <div class="chart-wrap">
            <canvas id="successAmountChart" height="120" aria-label="Success amount last 30 days"></canvas>
        </div>
    </section>
    @if ($announcements->isNotEmpty())
        <section class="card" style="margin-top: 16px;">
            <h2>Announcements</h2>
            @foreach ($announcements as $item)
                <p><strong>{{ $item->title }}</strong><br>{{ $item->message }}</p>
            @endforeach
        </section>
    @endif
    <section class="card" style="margin-top: 16px; overflow: auto;">
        <h2>{{ $admin ? 'Latest platform orders' : 'Recent orders' }}</h2>
        <table>
            <thead>
                <tr>
                    <th>Order</th>
                    @if ($admin)<th>Merchant</th>@endif
                    <th>Amount</th>
                    <th>Status</th>
                    <th>Service</th>
                    <th>Created</th>
                </tr>
            </thead>
            <tbody>
            @forelse ($orders as $order)
                <tr>
                    <td><a href="{{ route('orders.show', $order) }}">{{ $order->order_id }}</a></td>
                    @if ($admin)<td>{{ $order->user->name ?? '—' }}</td>@endif
                    <td>₹{{ number_format((float) $order->amount, 2) }}</td>
                    <td><span class="badge {{ $order->status }}">{{ $order->status }}</span></td>
                    <td>{{ $order->method }}</td>
                    <td>{{ $order->create_date }}</td>
                </tr>
            @empty
                <tr><td colspan="{{ $admin ? 6 : 5 }}" class="muted">No orders yet.</td></tr>
            @endforelse
            </tbody>
        </table>
    </section>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.6/dist/chart.umd.min.js"></script>
<script>
(function () {
    const labels = @json($chartLabels);
    const values = @json($chartValues);
    const canvas = document.getElementById('successAmountChart');
    if (!canvas || typeof Chart === 'undefined') return;
    new Chart(canvas, {
        type: 'line',
        data: {
            labels,
            datasets: [{
                label: 'Success amount (₹)',
                data: values,
                borderColor: '#0f6b4c',
                backgroundColor: 'rgba(15, 107, 76, 0.12)',
                fill: true,
                tension: 0.35,
                pointRadius: 3,
                pointHoverRadius: 5,
            }],
        },
        options: {
            responsive: true,
            maintainAspectRatio: true,
            plugins: {
                legend: { display: false },
                tooltip: {
                    callbacks: {
                        label: (ctx) => '₹' + Number(ctx.parsed.y).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 }),
                    },
                },
            },
            scales: {
                x: {
                    grid: { display: false },
                    ticks: { maxRotation: 0, autoSkip: true, maxTicksLimit: 10 },
                },
                y: {
                    beginAtZero: true,
                    ticks: {
                        callback: (v) => '₹' + Number(v).toLocaleString('en-IN'),
                    },
                },
            },
        },
    });
})();
</script>
@endpush
