@extends('layouts.app', [
    'title' => 'Dashboard',
    'heading' => $admin ? 'Overview' : 'Welcome, '.auth()->user()->name,
    'subheading' => $admin ? 'Totals for every merchant on the platform.' : 'Create dynamic QR codes instantly with our QR service.',
])
@section('content')
    @php
        $money = function ($value) {
            $amount = (float) $value;
            return '₹ '.((floor($amount) == $amount) ? number_format($amount, 0) : number_format($amount, 2));
        };
        $statusLabels = ['PENDING' => 'Pending', 'SUCCESS' => 'Success', 'FAILURE' => 'Failure'];
        $feather = 'viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"';
    @endphp
    @if ($admin)
        <section class="txn-metrics is-four">
            @include('partials.metric', ['icon' => 'amount', 'value' => $money($todayPaid), 'label' => "Today's Revenue"])
            @include('partials.metric', ['icon' => 'success', 'value' => $todayPaidCount, 'label' => 'Successful Today'])
            @include('partials.metric', ['icon' => 'pending', 'value' => $money($todayPending), 'label' => 'Pending Today'])
            @include('partials.metric', ['icon' => 'failure', 'value' => $money($todayFailed), 'label' => 'Failed Today'])
            @include('partials.metric', ['icon' => 'store', 'value' => $merchants, 'label' => 'Merchants'])
            @include('partials.metric', ['icon' => 'receipt', 'value' => $openTickets, 'label' => 'Open Tickets'])
            @include('partials.metric', ['icon' => 'date', 'value' => $pendingPayouts, 'label' => 'Pending Payouts'])
            @include('partials.metric', ['icon' => 'success', 'value' => $successRate.'%', 'label' => 'Success Rate'])
        </section>
    @else
        @php
            $expiry = auth()->user()->expiry;
            $daysLeft = $expiry ? ($expiry->lt(today()) ? 0 : (int) today()->diffInDays($expiry)) : null;
            $usedPct = $total > 0 ? round($successCount / $total * 100) : 0;
            $planName = $daysLeft ? 'Active Plan' : 'Merchant';
        @endphp
        <section class="promo-list">
            <article class="card api-banner promo-banner is-plan">
                <div class="api-banner-art"><img src="{{ asset('images/dash/plan.png') }}" alt=""></div>
                <div class="api-banner-copy">
                    <h5>
                        @if ($daysLeft === null)
                            Your plan is not set on your Upistore account.
                        @elseif ($daysLeft === 0)
                            Your plan has expired on your Upistore account.
                        @else
                            {{ $daysLeft }}-day plan is active on your Upistore account.
                        @endif
                    </h5>
                    <div>Start accepting UPI payments with 0% transaction fees today!</div>
                </div>
                <div class="api-banner-action">
                    <a class="promo-action" href="{{ route('wallet.index') }}">
                        <svg {!! $feather !!}><line x1="7" y1="17" x2="17" y2="7"/><polyline points="7 7 17 7 17 17"/></svg>
                        <u>View Plan</u>
                    </a>
                </div>
            </article>
            <article class="card api-banner promo-banner is-updates">
                <div class="api-banner-art"><img src="{{ asset('images/dash/updates.png') }}" alt=""></div>
                <div class="api-banner-copy">
                    <h5>Stay Connected, Stay Updated</h5>
                    <div>Contact our support team to get help with your Upistore account and never miss an important update.</div>
                </div>
                <div class="api-banner-action">
                    <a class="promo-action" href="{{ route('support.index') }}">
                        <svg {!! $feather !!}><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>
                        <u>Contact Support</u>
                    </a>
                </div>
            </article>
            <article class="card api-banner promo-banner is-merchant">
                <div class="api-banner-art"><img src="{{ asset('images/ug/pos.png') }}" alt=""></div>
                <div class="api-banner-copy">
                    <h5>Connect your merchant app</h5>
                    <div>Start accepting UPI payments with dynamic QR codes and 0% transaction fee.</div>
                </div>
                <div class="api-banner-action">
                    <a class="promo-action" href="{{ route('services.index') }}">
                        <svg {!! $feather !!}><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
                        <u>Connect Merchant</u>
                    </a>
                </div>
            </article>
        </section>

        <section class="txn-metrics is-three today-metrics">
            @include('partials.metric', ['icon' => 'amount', 'value' => $money($todayPaid), 'label' => 'Today Receive Amount'])
            @include('partials.metric', ['icon' => 'success', 'value' => $todayPaidCount, 'label' => 'Today Success Transaction'])
            @include('partials.metric', ['icon' => 'pending', 'value' => $todayPendingCount, 'label' => 'Today Pending Transaction'])
        </section>
    @endif

    <div class="dash-grid">
        <section class="card chart-card">
            <div class="card-head">
                <h2>Last 30 Days Statistics</h2>
            </div>
            <div class="chart-legend"><i class="dot"></i>Received Amount</div>
            <div class="chart-wrap" id="successAmountWrap">
                <div class="chart-y" id="successAmountY" hidden></div>
                <div class="chart-scroll">
                    <div class="chart-canvas">
                        <canvas id="successAmountChart" aria-label="Success amount last 30 days"></canvas>
                    </div>
                </div>
            </div>
        </section>
        <div class="dash-side">
            @if ($announcements->isNotEmpty())
                <section class="card announce">
                    <div class="card-head"><h2>Announcements</h2></div>
                    @foreach ($announcements as $item)
                        <p><strong>{{ $item->title }}</strong><br>{{ $item->message }}</p>
                    @endforeach
                </section>
            @endif
            @unless ($admin)
                <section class="card qr-stats">
                    <div class="card-head">
                        <h2>QR Transactions Statistics</h2>
                        <details class="qr-plan">
                            <summary aria-label="Select Active Subscription">
                                <svg {!! $feather !!}><circle cx="12" cy="12" r="1"/><circle cx="12" cy="5" r="1"/><circle cx="12" cy="19" r="1"/></svg>
                            </summary>
                            <div class="qr-plan-menu">
                                <span>Select Active Subscription</span>
                                <strong>{{ $planName }}</strong>
                            </div>
                        </details>
                    </div>
                    <div class="qr-chart-wrap">
                        <canvas id="qrStatsChart" aria-label="QR usage"></canvas>
                        <div class="qr-center"><span>{{ $planName }}</span><strong>{{ $usedPct }}%</strong></div>
                    </div>
                    <div class="qr-meta">
                        <div class="qr-meta-row">
                            <div>
                                <span><i class="dot"></i>Total QR</span>
                                <strong>{{ $total }}</strong>
                            </div>
                            <div>
                                <span><i class="dot light"></i>Used QR</span>
                                <strong>{{ $successCount }}</strong>
                            </div>
                        </div>
                        <div>
                            <span><i class="dot light"></i>Plan Expire</span>
                            <strong>{{ $daysLeft === null ? 'Not set' : $daysLeft.' days left' }}</strong>
                        </div>
                    </div>
                </section>
            @else
                <section class="card">
                    <div class="card-head"><h2>Quick Actions</h2></div>
                    <div class="quick-list">
                        <a href="{{ route('admin.agents') }}"><span>Agents</span><span>→</span></a>
                        <a href="{{ route('orders.index') }}"><span>All orders</span><span>→</span></a>
                        <a href="{{ route('admin.payouts') }}"><span>Payouts</span><span>→</span></a>
                        <a href="{{ route('support.index') }}"><span>Support</span><span>→</span></a>
                    </div>
                </section>
            @endunless
        </div>
    </div>

    <section class="card pay-report-card activity-card">
        <div class="card-head">
            <h2>{{ $admin ? 'Latest Platform Orders' : 'Today Connect Merchant' }}</h2>
            <a class="btn btn-outline" href="{{ route('orders.index') }}">View All Transactions</a>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th class="col-index">#</th>
                            @if ($admin)<th>Merchant</th>@endif
                            <th>Customer Name</th>
                            <th>Client Txn ID</th>
                            <th>Amount</th>
                            <th class="col-status">Status</th>
                            <th class="col-date">Date</th>
                        </tr>
                    </thead>
                    <tbody>
                    @php $activity = $admin ? $orders : $todayOrders; @endphp
                    @forelse ($activity as $order)
                        <tr>
                            <td class="col-index">{{ $loop->iteration }}</td>
                            @if ($admin)<td>{{ $order->user->name ?? '—' }}</td>@endif
                            <td>{{ $order->customer_name ?: '—' }}</td>
                            <td><a href="{{ route('orders.show', $order) }}">{{ $order->order_id }}</a></td>
                            <td>{{ $money($order->amount) }}</td>
                            <td><span class="badge {{ $order->status }}">{{ $statusLabels[$order->status] ?? $order->status }}</span></td>
                            <td>{{ $order->create_date ? $order->create_date->format('d-m-Y h:i A') : '—' }}</td>
                        </tr>
                    @empty
                        @if ($admin)
                            <tr><td colspan="7" class="pay-report-empty">No Transaction Found</td></tr>
                        @endif
                    @endforelse
                    </tbody>
                </table>
            </div>
            @unless ($admin)
                <div class="activity-total">
                    <span>Total Connect Merchant</span>
                    <strong>{{ $connectedMerchantCount }}</strong>
                </div>
            @endunless
        </div>
    </section>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.6/dist/chart.umd.min.js"></script>
<script>
(function () {
    const labels = @json($chartLabels);
    const values = @json($chartValues);
    const canvas = document.getElementById('successAmountChart');
    if (typeof Chart === 'undefined') return;
    Chart.defaults.font.family = '"DM Sans", sans-serif';
    if (canvas) {
        const peak = Math.max(0, ...values.map(Number));
        const isMobile = window.matchMedia('(max-width: 767px)').matches;
        const chart = new Chart(canvas, {
            type: 'bar',
            data: {
                labels,
                datasets: [{
                    label: 'Received Amount',
                    data: values,
                    backgroundColor: '#15715a',
                    borderRadius: 4,
                    maxBarThickness: 14,
                }],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: {
                    x: { grid: { display: false }, border: { color: '#e0e0e0' }, ticks: { maxRotation: isMobile ? 50 : 0, minRotation: isMobile ? 50 : 0, autoSkip: !isMobile, maxTicksLimit: isMobile ? 30 : 10, color: '#373d3f', font: { size: isMobile ? 11 : 12 } } },
                    y: { beginAtZero: true, max: peak <= 2 ? 2 : undefined, suggestedMax: Math.max(2, peak), border: { display: false }, ticks: { display: !isMobile, color: '#373d3f', stepSize: peak <= 2 ? 0.4 : undefined, callback: (value) => Number(value).toFixed(1) }, grid: { color: '#e0e0e0' } },
                },
            },
        });
        if (isMobile) {
            const yBox = document.getElementById('successAmountY');
            const scroller = document.querySelector('#successAmountWrap .chart-scroll');
            if (yBox) {
                const ticks = chart.scales.y.ticks.map((tick) => Number(tick.value).toFixed(1)).reverse();
                yBox.hidden = false;
                yBox.innerHTML = ticks.map((tick) => '<span>' + tick + '</span>').join('');
            }
            if (scroller) scroller.scrollLeft = scroller.scrollWidth;
        }
    }
    const qr = document.getElementById('qrStatsChart');
    if (qr) {
        const used = {{ (int) $successCount }};
        const total = {{ (int) $total }};
        new Chart(qr, {
            type: 'doughnut',
            data: {
                datasets: [{
                    data: total > 0 ? [used, Math.max(total - used, 0)] : [0, 1],
                    backgroundColor: ['#15715a', '#f2f2f2'],
                    borderWidth: 0,
                    borderRadius: 8,
                }],
            },
            options: {
                cutout: '88%',
                layout: { padding: 16 },
                plugins: { legend: { display: false }, tooltip: { enabled: false } },
            },
        });
    }
    const plan = document.querySelector('.qr-plan');
    document.addEventListener('click', (event) => {
        if (plan && plan.open && !plan.contains(event.target)) plan.open = false;
    });
})();
</script>
@endpush
