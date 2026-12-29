@extends('layouts.app', ['heading' => 'Plans', 'subheading' => 'Manage subscription plans and review plan payments'])
@section('actions')
    <button class="btn" type="button" data-modal-open="plan-new">Add Plan</button>
@endsection
@section('content')
    @php
        $close = '<button type="button" class="terms-close" data-modal-close aria-label="Close"><svg viewBox="0 0 16 16"><path d="M.293.293a1 1 0 0 1 1.414 0L8 6.586 14.293.293a1 1 0 1 1 1.414 1.414L9.414 8l6.293 6.293a1 1 0 0 1-1.414 1.414L8 9.414l-6.293 6.293a1 1 0 0 1-1.414-1.414L6.586 8 .293 1.707a1 1 0 0 1 0-1.414z"/></svg></button>';
        $failedForm = $errors->any() ? old('plan_form') : null;
    @endphp

    <section class="card form-card">
        <div class="card-head"><h2>Plan Payment Account</h2></div>
        <div class="card-body">
            @if ($collectors->isEmpty())
                <p class="plan-admin-note">Connect and enable a merchant account on your admin login to receive plan payments.</p>
            @else
                <form method="POST" action="{{ route('admin.plans.collector') }}" class="plan-collector">
                    @csrf @method('PATCH')
                    <div class="form-grid is-single">
                        <div>
                            <label for="gateway_id">Merchant account that receives plan payments</label>
                            <select id="gateway_id" name="gateway_id">
                                <option value="">Automatic (first enabled account that covers the amount)</option>
                                @foreach ($collectors as $gateway)
                                    <option value="{{ $gateway->id }}" @selected($collector === $gateway->id)>{{ $gateway->label() }}{{ $gateway->enabled ? '' : ' (Disabled)' }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <button class="btn">Save</button>
                </form>
            @endif
            <div class="links">
                <a class="btn secondary small" href="{{ route('services.index') }}">Connect Merchant</a>
                <a class="btn secondary small" href="{{ route('services.multi') }}">Manage Merchants</a>
            </div>
        </div>
    </section>

    <section class="card pay-report-card">
        <div class="card-head"><h2>Subscription Plans</h2></div>
        @if ($plans->isEmpty())
            @include('partials.empty', ['emptyTitle' => 'No Plans Found', 'emptyNote' => 'Add a plan to show it on Buy Plan'])
        @else
            <div class="card-body">
                <div class="table-responsive">
                    <table>
                        <thead><tr><th>Plan</th><th>Amount</th><th>Validity</th><th>QR Requests</th><th class="col-status">Status</th><th>Action</th></tr></thead>
                        <tbody>
                        @foreach ($plans as $plan)
                            <tr>
                                <th class="fw-semibold">{{ $plan->plan_name }}</th>
                                <td>₹ {{ \App\Models\Plan::money($plan->amount) }}</td>
                                <td>{{ $plan->days() }} Days</td>
                                <td>{{ number_format($plan->qrLimit()) }}</td>
                                <td><span class="badge {{ $plan->status === 'Active' ? 'SUCCESS' : 'FAILURE' }}">{{ $plan->status ?: 'Inactive' }}</span></td>
                                <td>
                                    <div class="links">
                                        <button class="btn secondary small" type="button" data-modal-open="plan-{{ $plan->id }}">Edit</button>
                                        <form method="POST" action="{{ route('admin.plans.destroy', $plan) }}" onsubmit="return confirm('Delete this plan?')">
                                            @csrf @method('DELETE')
                                            <button class="btn danger small">Delete</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif
    </section>

    <section class="card pay-report-card">
        <div class="card-head"><h2>Plan Payments</h2></div>
        @if ($purchases->isEmpty())
            @include('partials.empty', ['emptyTitle' => 'No Plan Payments Found', 'emptyNote' => 'Plan payments will appear here'])
        @else
            <div class="card-body">
                <div class="table-responsive">
                    <table>
                        <thead><tr><th>Merchant</th><th>Plan</th><th>Amount</th><th>UTR</th><th class="col-status">Status</th><th>Date</th><th>Action</th></tr></thead>
                        <tbody>
                        @foreach ($purchases as $purchase)
                            @php $utr = $purchase->order?->utr ?: $purchase->order?->submitted_utr; @endphp
                            <tr>
                                <th class="fw-semibold">{{ $purchase->user?->name ?? '—' }}</th>
                                <td>{{ $purchase->plan_name }} × {{ $purchase->quantity }}</td>
                                <td>₹ {{ \App\Models\Plan::money($purchase->amount) }}</td>
                                <td>{{ $utr ?: '—' }}</td>
                                <td><span class="badge {{ $purchase->status }}">{{ $purchase->status }}</span></td>
                                <td>{{ $purchase->created_at->format('d-m-Y h:i A') }}</td>
                                <td>
                                    @if ($purchase->status !== 'SUCCESS' && $purchase->order)
                                        <form method="POST" action="{{ route('admin.plans.review', $purchase) }}" class="plan-review">
                                            @csrf @method('PATCH')
                                            <input name="utr" value="{{ $utr }}" placeholder="UTR" aria-label="UTR" maxlength="64">
                                            <button class="btn small" name="action" value="approve" onclick="return confirm('Approve this payment and activate the plan?')">Approve</button>
                                            @if ($purchase->status === 'PENDING')
                                                <button class="btn danger small" name="action" value="reject" onclick="return confirm('Reject this payment?')">Reject</button>
                                            @endif
                                        </form>
                                    @else
                                        —
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
                {{ $purchases->links() }}
            </div>
        @endif
    </section>

    @foreach ($plans->prepend(null) as $plan)
        @php
            $formId = $plan ? 'plan-'.$plan->id : 'plan-new';
            $open = $failedForm === $formId;
            $value = fn ($key, $default) => $open ? old($key) : ($plan?->{$key} ?? $default);
        @endphp
        <div class="terms-modal" id="{{ $formId }}" @unless ($open) hidden @endunless>
            <form class="terms-dialog ticket-form multi-limit-dialog" method="POST" action="{{ $plan ? route('admin.plans.update', $plan) : route('admin.plans.store') }}" role="dialog" aria-modal="true" aria-labelledby="{{ $formId }}-title">
                @csrf
                @if ($plan) @method('PATCH') @endif
                <input type="hidden" name="plan_form" value="{{ $formId }}">
                <div class="terms-head"><h5 id="{{ $formId }}-title">{{ $plan ? 'Edit Plan' : 'Add Plan' }}</h5>{!! $close !!}</div>
                <div class="terms-body">
                    @if ($open)<div class="errors">{{ $errors->first() }}</div>@endif
                    <div class="form-grid">
                        <div><label for="{{ $formId }}-name">Plan Name</label><input id="{{ $formId }}-name" name="plan_name" value="{{ $value('plan_name', '') }}" maxlength="100" required></div>
                        <div><label for="{{ $formId }}-amount">Amount (₹)</label><input id="{{ $formId }}-amount" name="amount" inputmode="decimal" value="{{ $value('amount', '') }}" required></div>
                        <div><label for="{{ $formId }}-days">Validity (Days)</label><input id="{{ $formId }}-days" name="expiry" type="number" min="1" max="3650" value="{{ $value('expiry', 28) }}" required></div>
                        <div><label for="{{ $formId }}-qr">QR Requests</label><input id="{{ $formId }}-qr" name="qr_requests" type="number" min="1" value="{{ $value('qr_requests', '') }}" required></div>
                        <div>
                            <label for="{{ $formId }}-status">Status</label>
                            <select id="{{ $formId }}-status" name="status">
                                @foreach (['Active', 'Inactive'] as $status)<option @selected($value('status', 'Active') === $status)>{{ $status }}</option>@endforeach
                            </select>
                        </div>
                        <div>
                            <label for="{{ $formId }}-icon">Icon</label>
                            <select id="{{ $formId }}-icon" name="icon">
                                @foreach (\App\Models\Plan::ICONS as $icon)<option value="{{ $icon }}" @selected($value('icon', 'award') === $icon)>{{ ucfirst($icon) }}</option>@endforeach
                            </select>
                        </div>
                    </div>
                    <div class="plan-checks">
                        <div class="terms-check">
                            <input type="checkbox" id="{{ $formId }}-rec" name="recommended" value="1" @checked($open ? old('recommended') : $plan?->recommended)>
                            <label for="{{ $formId }}-rec">Recommended</label>
                        </div>
                        @foreach (\App\Models\Plan::FEATURES as $key => $label)
                            <div class="terms-check">
                                <input type="checkbox" id="{{ $formId }}-{{ $key }}" name="features[{{ $key }}]" value="1" @checked($open ? old('features.'.$key) : ($plan ? $plan->{$key} : $key !== 'custom_checkout'))>
                                <label for="{{ $formId }}-{{ $key }}">{{ $label }}</label>
                            </div>
                        @endforeach
                    </div>
                </div>
                <div class="terms-foot">
                    <button class="btn secondary" type="button" data-modal-close>Close</button>
                    <button class="btn">Save Plan</button>
                </div>
            </form>
        </div>
    @endforeach
@endsection
