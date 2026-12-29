@extends('layouts.app', ['heading' => 'Active Subscription', 'subheading' => "Here, you can view your account's active subscription and upgrade it as well"])
@section('content')
    @php
        $active = $user->expiry && $user->expiry->gte(today());
        $refresh = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="23 4 23 10 17 10"/><polyline points="1 20 1 14 7 14"/><path d="M3.51 9a9 9 0 0 1 14.85-3.36L23 10M1 14l4.64 4.36A9 9 0 0 0 20.49 15"/></svg>';
        $stats = [
            'Plan Name' => $user->plan_name ?: 'TRIAL',
            'Plan Amount' => '₹ '.\App\Models\Plan::money($user->plan_amount ?? 0),
            'Expired Plan At' => $user->expiry?->format('d-m-Y') ?? '—',
            'QR Transaction' => $user->qr_limit !== null ? number_format($user->qr_limit) : 'Unlimited',
            'Used QR Transaction' => number_format($used),
        ];
    @endphp
    <section class="card sub-card">
        <div class="sub-stats">
            @foreach ($stats as $label => $value)
                <div><h3>{{ $value }}</h3><p>{{ $label }}</p></div>
            @endforeach
        </div>
        <div class="sub-renew">
            <svg class="sub-art" viewBox="0 0 70 70" aria-hidden="true"><rect x="8" y="10" width="54" height="14" rx="3" fill="#199b7b"/><path d="M12 24h46v28a8 8 0 0 1-8 8H20a8 8 0 0 1-8-8z" fill="#15715a"/><rect x="27" y="32" width="16" height="5" rx="2.5" fill="#199b7b"/></svg>
            <p>{{ $active ? 'This plan is about to expire ?' : 'This plan has expired' }}</p>
            @if ($renewal)
                <form method="POST" action="{{ route('plans.buy', $renewal) }}">
                    @csrf
                    <input type="hidden" name="quantity" value="1">
                    <input type="hidden" name="from" value="subscription">
                    <button class="btn">{!! $refresh !!}Renew Now</button>
                </form>
            @else
                <a class="btn" href="{{ route('plans.index') }}">{!! $refresh !!}Renew Now</a>
            @endif
        </div>
    </section>

    @if ($purchases->isNotEmpty())
        <section class="card pay-report-card">
            <div class="card-head"><h2>Plan Payments</h2></div>
            <div class="card-body">
                <div class="table-responsive">
                    <table>
                        <thead><tr><th>Plan</th><th>Quantity</th><th>Amount</th><th>UTR</th><th class="col-status">Status</th><th>Date</th></tr></thead>
                        <tbody>
                        @foreach ($purchases as $purchase)
                            <tr>
                                <th class="fw-semibold">{{ $purchase->plan_name }}</th>
                                <td>{{ $purchase->quantity }}</td>
                                <td>₹ {{ \App\Models\Plan::money($purchase->amount) }}</td>
                                <td>{{ $purchase->order?->utr ?: ($purchase->order?->submitted_utr ?: '—') }}</td>
                                <td><span class="badge {{ $purchase->status }}">{{ $purchase->status }}</span></td>
                                <td>{{ $purchase->created_at->format('d-m-Y h:i A') }}</td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
                {{ $purchases->links() }}
            </div>
        </section>
    @endif

    @include('plans.payment')
@endsection
