@extends('layouts.app', ['title' => 'Multi Merchant', 'heading' => 'Manage Multi Merchants', 'subheading' => 'View all linked merchants here and manage them in one place.'])
@if ($connections->isNotEmpty())
    @section('actions')
        <a class="btn multi-add" href="{{ route('services.index') }}">Connect Merchant</a>
    @endsection
@endif
@section('content')
    @php
        $meta = [
            'paytm' => ['Paytm for Business', 'paytm.png'],
            'hdfc' => ['HDFC Bank SmartHub Vyapar', 'hdfc.png'],
            'phonepe' => ['PhonePe Business', 'phonepe.png'],
            'sbi' => ['YONO SBI Merchant', 'sbi.png'],
            'bharatpe' => ['BharatPe for Merchants', 'bharatpe.png'],
            'googlepay' => ['Google Pay for Business', 'googlepay.png'],
            'freecharge' => ['Freecharge', 'freecharge.png'],
            'mobikwik' => ['MobiKwik', 'mobikwik.svg'],
            'upi' => ['Direct UPI', 'upi.png'],
        ];
        $money = function ($value) {
            $amount = (float) $value;
            return '₹ '.((floor($amount) == $amount) ? number_format($amount, 0) : number_format($amount, 2));
        };
        $limits = [
            'min_amount' => ['Min ₹ / Payment', '50'],
            'max_amount' => ['Max ₹ / Payment', '50000'],
            'daily_limit' => ['Per Day ₹', '100000'],
            'monthly_limit' => ['Per Month ₹', '5000000'],
            'usage_limit' => ['Max Collect ₹', '10000000'],
        ];
        $close = '<button type="button" class="terms-close" data-modal-close aria-label="Close"><svg viewBox="0 0 16 16"><path d="M.293.293a1 1 0 0 1 1.414 0L8 6.586 14.293.293a1 1 0 1 1 1.414 1.414L9.414 8l6.293 6.293a1 1 0 0 1-1.414 1.414L8 9.414l-6.293 6.293a1 1 0 0 1-1.414-1.414L6.586 8 .293 1.707a1 1 0 0 1 0-1.414z"/></svg></button>';
        $failedForm = $errors->any() ? old('multi_form') : null;
    @endphp

    @if ($connections->isEmpty())
        <section class="card multi-empty">
            <div class="multi-empty-inner">
                <img src="{{ asset('images/merchant/multi-merchant.svg') }}" alt="">
                <h3>No merchant connected</h3>
                <p>Now connect multiple merchants and start accepting payments faster.</p>
                <a class="btn" href="{{ route('services.index') }}">Connect Merchant</a>
            </div>
        </section>
    @else
        @php $enabledCount = $connections->where('enabled', true)->count(); @endphp
        <section class="txn-metrics is-three">
            @include('partials.metric', ['icon' => 'store', 'value' => $connections->count(), 'label' => 'Total Merchants'])
            @include('partials.metric', ['icon' => 'success', 'value' => $enabledCount, 'label' => 'Enabled Merchants'])
            @include('partials.metric', ['icon' => 'failure', 'value' => $connections->count() - $enabledCount, 'label' => 'Disabled Merchants'])
        </section>
        <p class="multi-note">New payments are shared one by one across your enabled merchants, within each merchant's limits.</p>

        @foreach ($connections as $connection)
            @php
                [$providerName, $icon] = $meta[$connection->provider] ?? [config('payments.providers.'.$connection->provider, ucfirst($connection->provider)), 'upi.png'];
                $nameForm = 'name-'.$connection->id;
                $limitForm = 'limit-'.$connection->id;
                $nameOpen = $failedForm === $nameForm;
                $limitOpen = $failedForm === $limitForm;
                $editUpi = $connection->provider === 'paytm';
                $badUpi = $editUpi && ! \App\Services\Payments\PaytmBusinessService::isUpi($connection->upi_id);
                $editLabel = $editUpi ? 'Edit Details' : 'Edit Name';
            @endphp
            <section class="card form-card multi-card">
                <div class="card-head multi-head">
                    <div class="multi-id">
                        <img class="merchant-icon{{ in_array($connection->provider, ['upi', 'freecharge']) ? ' is-padded' : '' }}" src="{{ asset('images/merchant/'.$icon) }}" alt="">
                        <div class="merchant-text">
                            <strong>{{ $connection->display_name ?: $providerName }}</strong>
                            @if ($badUpi)
                                <small class="multi-warn">{{ $providerName }} · UPI ID missing. Open Edit Details to add it.</small>
                            @else
                                <small>{{ $providerName }} · {{ $connection->upi_id ?: $connection->phone }}</small>
                            @endif
                        </div>
                    </div>
                    <form class="multi-toggle" method="POST" action="{{ route('services.toggle', $connection) }}">
                        @csrf @method('PATCH')
                        <input type="hidden" name="enabled" value="{{ $connection->enabled ? 0 : 1 }}">
                        <span @class(['is-on' => $connection->enabled])>{{ $connection->enabled ? 'Enabled' : 'Disabled' }}</span>
                        <button type="submit" role="switch" aria-checked="{{ $connection->enabled ? 'true' : 'false' }}" aria-label="{{ $connection->enabled ? 'Disable' : 'Enable' }} {{ $connection->display_name ?: $providerName }}" @class(['multi-switch', 'is-on' => $connection->enabled])></button>
                    </form>
                </div>
                <div class="card-body">
                    <dl class="detail-grid multi-limits">
                        <div>
                            <dt>Per Payment</dt>
                            <dd>{{ $connection->hasAmountLimit() ? $money($connection->min_amount).' – '.$money($connection->max_amount) : 'Not set' }}</dd>
                        </div>
                        @foreach (['day' => ['Per Day', $connection->hasDailyLimit(), $connection->daily_limit], 'month' => ['Per Month', $connection->hasMonthlyLimit(), $connection->monthly_limit]] as $period => [$label, $has, $limit])
                            <div>
                                <dt>{{ $label }}</dt>
                                <dd>{{ $has ? $money($limit) : 'Not set' }}</dd>
                                @if ($has)
                                    @php $used = (float) $connection->periodCollectedAmount($period); @endphp
                                    <span class="multi-bar"><i style="width: {{ min(100, $limit > 0 ? $used / $limit * 100 : 0) }}%"></i></span>
                                    <small>Used {{ $money($used) }} · Left {{ $money($connection->periodRemainingAmount($period)) }}</small>
                                @endif
                            </div>
                        @endforeach
                        <div>
                            <dt>Max Collect</dt>
                            <dd>{{ $connection->hasUsageLimit() ? $money($connection->usage_limit) : 'Not set' }}</dd>
                            @if ($connection->hasUsageLimit())
                                @php $used = (float) $connection->usageUsedAmount(); @endphp
                                <span class="multi-bar"><i style="width: {{ min(100, $connection->usage_limit > 0 ? $used / $connection->usage_limit * 100 : 0) }}%"></i></span>
                                <small>Used {{ $money($used) }} · Left {{ $money($connection->usageRemainingAmount()) }}</small>
                                @if ($connection->isUsageExhausted())
                                    <small class="multi-warn">Limit reached, reset required</small>
                                @endif
                            @elseif ($connection->enabled)
                                <small class="multi-warn">Set max collect to use this merchant</small>
                            @endif
                        </div>
                    </dl>
                    <div class="links multi-actions">
                        <button class="btn secondary small" type="button" data-modal-open="{{ $nameForm }}">{{ $editLabel }}</button>
                        <button class="btn secondary small" type="button" data-modal-open="{{ $limitForm }}">Edit Limits</button>
                        @if (in_array($connection->provider, ['paytm', 'bharatpe'], true))
                            <a class="btn secondary small" href="{{ route('services.create', ['provider' => $connection->provider, 'reconnect' => $connection->id]) }}">Login again</a>
                        @endif
                        <form method="POST" action="{{ route('services.reset-usage', $connection) }}" onsubmit='return confirm(@json('Reset collect usage? The merchant will be disabled and you must set a new max collect before enabling.'));'>
                            @csrf
                            <button class="btn secondary small">Reset Usage</button>
                        </form>
                        <form method="POST" action="{{ route('services.destroy', $connection) }}" onsubmit='return confirm(@json('Delete this merchant?'));'>
                            @csrf @method('DELETE')
                            <button class="btn danger small">Delete</button>
                        </form>
                    </div>
                </div>
            </section>

            <div class="terms-modal" id="{{ $nameForm }}" @unless ($nameOpen) hidden @endunless>
                <form class="terms-dialog ticket-form" method="POST" action="{{ route('services.rename', $connection) }}" role="dialog" aria-modal="true" aria-labelledby="{{ $nameForm }}-title">
                    @csrf @method('PATCH')
                    <input type="hidden" name="multi_form" value="{{ $nameForm }}">
                    <div class="terms-head"><h5 id="{{ $nameForm }}-title">{{ $editLabel }}</h5>{!! $close !!}</div>
                    <div class="terms-body">
                        @if ($nameOpen)<div class="errors">{{ $errors->first() }}</div>@endif
                        <div class="connect-field">
                            <label for="{{ $nameForm }}-input">Name on Payment Page<span class="req">*</span></label>
                            <input id="{{ $nameForm }}-input" name="display_name" value="{{ $nameOpen ? old('display_name') : $connection->display_name }}" maxlength="80" required>
                        </div>
                        @if ($editUpi)
                            <div class="connect-field">
                                <label for="{{ $nameForm }}-upi">Merchant UPI ID<span class="req">*</span></label>
                                <input id="{{ $nameForm }}-upi" name="upi_id" value="{{ $nameOpen ? old('upi_id') : ($badUpi ? '' : $connection->upi_id) }}" maxlength="100" autocomplete="off" placeholder="paytm.s1abcde@pty" required>
                            </div>
                        @endif
                    </div>
                    <div class="terms-foot">
                        <button class="btn secondary" type="button" data-modal-close>Close</button>
                        <button class="btn">Save</button>
                    </div>
                </form>
            </div>

            <div class="terms-modal" id="{{ $limitForm }}" @unless ($limitOpen) hidden @endunless>
                <form class="terms-dialog ticket-form multi-limit-dialog" method="POST" action="{{ route('services.limits', $connection) }}" role="dialog" aria-modal="true" aria-labelledby="{{ $limitForm }}-title">
                    @csrf @method('PATCH')
                    <input type="hidden" name="multi_form" value="{{ $limitForm }}">
                    <div class="terms-head"><h5 id="{{ $limitForm }}-title">Edit Limits</h5>{!! $close !!}</div>
                    <div class="terms-body">
                        @if ($limitOpen)<div class="errors">{{ $errors->first() }}</div>@endif
                        <div class="form-grid">
                            @foreach ($limits as $field => [$label, $default])
                                <div @class(['span-all' => $field === 'usage_limit'])>
                                    <label for="{{ $limitForm }}-{{ $field }}">{{ $label }}<span class="req">*</span></label>
                                    <input id="{{ $limitForm }}-{{ $field }}" name="{{ $field }}" inputmode="decimal" value="{{ $limitOpen ? old($field) : ($connection->{$field} ?? $default) }}" required>
                                </div>
                            @endforeach
                        </div>
                    </div>
                    <div class="terms-foot">
                        <button class="btn secondary" type="button" data-modal-close>Close</button>
                        <button class="btn">Save Limits</button>
                    </div>
                </form>
            </div>
        @endforeach
    @endif
@endsection
