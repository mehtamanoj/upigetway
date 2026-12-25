@extends('layouts.app', [
    'heading' => $admin ? 'Overview' : 'Dashboard',
    'subheading' => $admin ? 'Totals for every merchant on the platform.' : 'Track today’s collections, pending payments, and recent orders.',
])
@section('actions')
    @unless ($admin)
        <div class="links">
            <a class="btn" href="{{ route('orders.links') }}">Create payment link</a>
            <a class="btn secondary" href="{{ route('services.index') }}">Connect Merchant</a>
        </div>
    @endunless
@endsection
@section('content')
    @if ($admin)
        <section class="grid stats">
            <article class="card stat">
                <div class="stat-icon ok">₹</div>
                <div>
                    <span class="stat-label">Today's revenue</span>
                    <strong>₹{{ number_format((float) $todayPaid, 2) }}</strong>
                    <span class="stat-note">Successful collections today</span>
                </div>
            </article>
            <article class="card stat">
                <div class="stat-icon">✓</div>
                <div>
                    <span class="stat-label">Successful today</span>
                    <strong>{{ $todayPaidCount }}</strong>
                    <span class="stat-note">Paid orders today</span>
                </div>
            </article>
            <article class="card stat">
                <div class="stat-icon warn">…</div>
                <div>
                    <span class="stat-label">Pending today</span>
                    <strong>₹{{ number_format((float) $todayPending, 2) }}</strong>
                    <span class="stat-note">Awaiting confirmation</span>
                </div>
            </article>
            <article class="card stat">
                <div class="stat-icon">×</div>
                <div>
                    <span class="stat-label">Failed today</span>
                    <strong>₹{{ number_format((float) $todayFailed, 2) }}</strong>
                    <span class="stat-note">Unsuccessful payments</span>
                </div>
            </article>
        </section>
        <section class="grid stats" style="margin-top: 16px;">
            <article class="card stat">
                <div class="stat-icon info">M</div>
                <div>
                    <span class="stat-label">Merchants</span>
                    <strong><a href="{{ route('admin.agents') }}">{{ $merchants }}</a></strong>
                </div>
            </article>
            <article class="card stat">
                <div class="stat-icon warn">T</div>
                <div>
                    <span class="stat-label">Open tickets</span>
                    <strong>{{ $openTickets }}</strong>
                </div>
            </article>
            <article class="card stat">
                <div class="stat-icon">P</div>
                <div>
                    <span class="stat-label">Pending payouts</span>
                    <strong>{{ $pendingPayouts }}</strong>
                </div>
            </article>
            <article class="card stat">
                <div class="stat-icon ok">%</div>
                <div>
                    <span class="stat-label">Success rate</span>
                    <strong>{{ $successRate }}%</strong>
                </div>
            </article>
        </section>
    @else
        <section class="grid stats">
            <article class="card stat">
                <div class="stat-icon ok">₹</div>
                <div>
                    <span class="stat-label">Today receive amount</span>
                    <strong>₹{{ number_format((float) $todayPaid, 2) }}</strong>
                    <span class="stat-note">Successful collections today</span>
                </div>
            </article>
            <article class="card stat">
                <div class="stat-icon">✓</div>
                <div>
                    <span class="stat-label">Today success transactions</span>
                    <strong>{{ $todayPaidCount }}</strong>
                    <span class="stat-note">Paid orders today</span>
                </div>
            </article>
            <article class="card stat">
                <div class="stat-icon warn">…</div>
                <div>
                    <span class="stat-label">Today pending transactions</span>
                    <strong>{{ $todayPendingCount }}</strong>
                    <span class="stat-note">Awaiting confirmation</span>
                </div>
            </article>
            <article class="card stat">
                <div class="stat-icon warn">₹</div>
                <div>
                    <span class="stat-label">Pending amount today</span>
                    <strong>₹{{ number_format((float) $todayPending, 2) }}</strong>
                    <span class="stat-note">Open payment amount</span>
                </div>
            </article>
        </section>
    @endif

    <section class="grid stats" style="margin-top: 16px;">
        <article class="card stat">
            <div class="stat-icon info">#</div>
            <div>
                <span class="stat-label">Orders</span>
                <strong>{{ $total }}</strong>
                <span class="stat-note">All-time orders</span>
            </div>
        </article>
        <article class="card stat">
            <div class="stat-icon ok">₹</div>
            <div>
                <span class="stat-label">Paid</span>
                <strong>₹{{ number_format((float) $paid, 2) }}</strong>
                <span class="stat-note">All-time successful amount</span>
            </div>
        </article>
        <article class="card stat">
            <div class="stat-icon warn">₹</div>
            <div>
                <span class="stat-label">Pending</span>
                <strong>₹{{ number_format((float) $pending, 2) }}</strong>
                <span class="stat-note">All-time pending amount</span>
            </div>
        </article>
        <article class="card stat">
            <div class="stat-icon">₹</div>
            <div>
                <span class="stat-label">Paid today</span>
                <strong>₹{{ number_format((float) $today, 2) }}</strong>
                <span class="stat-note">Successful amount today</span>
            </div>
        </article>
    </section>

    <div class="dash-grid">
        <section class="card">
            <div class="card-head">
                <div>
                    <h2>Last 30 days — success amount</h2>
                    <p class="muted">Daily total of successful payments.</p>
                </div>
            </div>
            <div class="chart-wrap">
                <canvas id="successAmountChart" height="120" aria-label="Success amount last 30 days"></canvas>
            </div>
        </section>
        <div class="grid">
            @if ($announcements->isNotEmpty())
                <section class="card announce">
                    <div class="card-head"><h2>Announcements</h2></div>
                    @foreach ($announcements as $item)
                        <p><strong>{{ $item->title }}</strong><br>{{ $item->message }}</p>
                    @endforeach
                </section>
            @endif
            <section class="card">
                <div class="card-head"><h2>Quick actions</h2></div>
                <div class="quick-list">
                    @if ($admin)
                        <a href="{{ route('admin.agents') }}"><span>Agents</span><span>→</span></a>
                        <a href="{{ route('orders.index') }}"><span>All orders</span><span>→</span></a>
                        <a href="{{ route('admin.payouts') }}"><span>Payouts</span><span>→</span></a>
                        <a href="{{ route('support.index') }}"><span>Support</span><span>→</span></a>
                    @else
                        <a href="{{ route('services.index') }}"><span>Connect Merchant</span><span>→</span></a>
                        <a href="{{ route('orders.links') }}"><span>Payment links</span><span>→</span></a>
                        <a href="{{ route('payments.report') }}"><span>Payment Report</span><span>→</span></a>
                        <a href="{{ route('developers') }}"><span>API Keys & Webhooks</span><span>→</span></a>
                        <a href="{{ route('profile.edit') }}"><span>Payment Settings</span><span>→</span></a>
                    @endif
                </div>
            </section>
        </div>
    </div>

    <section class="card table-wrap" style="margin-top: 16px;">
        <div class="card-head">
            <div>
                <h2>{{ $admin ? 'Latest platform orders' : 'Recent orders' }}</h2>
                <p class="muted">Latest 10 orders on this account.</p>
            </div>
            <a class="btn secondary small" href="{{ route('orders.index') }}">View all</a>
        </div>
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
                borderColor: '#15715a',
                backgroundColor: 'rgba(21, 113, 90, 0.12)',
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
