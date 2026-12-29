@extends('layouts.app', ['title' => 'Buy Plan', 'heading' => 'Choose a plan', 'subheading' => 'Flexible pricing solutions for your business'])
@section('content')
    @php
        $svg = 'viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"';
        $planIcons = [
            'award' => '<circle cx="12" cy="8" r="7"/><polyline points="8.21 13.89 7 23 12 20 17 23 15.79 13.88"/>',
            'star' => '<polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/>',
            'briefcase' => '<rect x="2" y="7" width="20" height="14" rx="2" ry="2"/><path d="M16 21V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16"/>',
            'archive' => '<polyline points="21 8 21 21 3 21 3 8"/><rect x="1" y="3" width="22" height="5"/><line x1="10" y1="12" x2="14" y2="12"/>',
        ];
        $check = '<svg '.$svg.' class="is-yes"><polyline points="20 6 9 17 4 12"/></svg>';
        $cross = '<svg '.$svg.' class="is-no"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>';
        $notices = [
            'As per new gov. guidelines, MDR charges will be applied to your merchant account as per your merchant policy. We only provide a dynamic QR generation service and are not a party to the payment transaction. Please note this and purchase our plan only after acknowledging it.',
            'If you already have an active plan and purchase a new one, its validity and QR Code Requests will be added to your current plan.',
        ];
        $terms = [
            'QR Code Request' => 'In QR Code Request, the order count is based on the creation of an order, regardless of whether the transaction is completed successfully or not.',
            '0 Transaction Fee' => 'Transaction fee is dependent on your merchant account.',
            'Quantity' => 'Buying more than one quantity multiplies the price, validity and QR Code Requests of that plan.',
            'Plan Activation' => 'Your plan is activated automatically once the payment is confirmed.',
            'Limit' => 'When your QR Code Requests are used up or your plan expires, new orders cannot be created until you buy or renew a plan.',
        ];
    @endphp

    @foreach ($notices as $notice)
        <div class="plan-alert" role="alert">
            <span aria-hidden="true">?</span>
            <p>{{ $notice }}</p>
        </div>
    @endforeach

    @forelse ($groups as $group => $plans)
        <section class="card form-card plan-group">
            <div class="card-head"><h2>{{ $group }}</h2></div>
            <div class="card-body plan-grid">
                @foreach ($plans as $plan)
                    <article class="card plan-card">
                        @if ($plan->recommended)<span class="plan-ribbon">Recommended</span>@endif
                        <h3>{{ $plan->plan_name }}</h3>
                        <svg {!! $svg !!} class="plan-icon">{!! $planIcons[$plan->icon] ?? $planIcons['award'] !!}</svg>
                        <p class="plan-price">₹ {{ \App\Models\Plan::money($plan->amount, false) }}</p>
                        <p class="plan-per">per {{ $plan->days() }} Days</p>
                        <h4>{{ number_format($plan->qrLimit()) }} QR Code Request</h4>
                        <ul class="plan-features">
                            @foreach (\App\Models\Plan::FEATURES as $key => $label)
                                <li>{!! $plan->{$key} ? $check : $cross !!}<span>{{ $label }}</span></li>
                            @endforeach
                        </ul>
                        <form class="plan-buy" method="POST" action="{{ route('plans.buy', $plan) }}" data-plan-buy data-amount="{{ $plan->paise() }}" data-max="{{ \App\Services\PlanService::MAX_QUANTITY }}">
                            @csrf
                            <div class="plan-qty">
                                <button type="button" data-qty="-1" aria-label="Decrease quantity">-</button>
                                <input name="quantity" value="1" readonly tabindex="-1" aria-label="Quantity">
                                <button type="button" data-qty="1" aria-label="Increase quantity">+</button>
                            </div>
                            <button class="btn" type="submit">Buy Now <strong data-plan-total>₹{{ \App\Models\Plan::money($plan->amount) }}</strong></button>
                        </form>
                    </article>
                @endforeach
            </div>
        </section>
    @empty
        <section class="card pay-report-card">
            @include('partials.empty', ['emptyTitle' => 'No Plans Available', 'emptyNote' => 'Please check again later'])
        </section>
    @endforelse

    <section class="card form-card plan-terms">
        <div class="card-head"><h2>Terms &amp; Conditions</h2></div>
        <div class="card-body">
            <ul>
                @foreach ($terms as $label => $text)
                    <li><strong>{{ $label }}</strong> : {{ $text }}</li>
                @endforeach
            </ul>
        </div>
    </section>

    @include('plans.payment')
@endsection
