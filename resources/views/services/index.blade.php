@extends('layouts.app', ['heading' => 'Connect Merchant', 'subheading' => 'Set per-payment amount, daily and monthly collect caps, and a max collect limit, then enable. Same ranges can be used on multiple services; orders rotate between them. When max collect is reached the service disables automatically. Reset clears usage and removes the max collect so you must set a new one before enabling again.'])
@section('content')
    <div class="grid provider-grid">
        @foreach (config('payments.providers') as $key => $label)
            @php $rows = $connections->get($key, collect()); @endphp
            <article class="card">
                <div class="top" style="margin-bottom: 8px;">
                    <h2 style="margin: 0;">{{ $label }}</h2>
                    <a href="{{ route('services.create', $key) }}">Add</a>
                </div>
                @forelse ($rows as $connection)
                    <div style="padding: 12px 0; border-top: 1px solid #e6e6e6;">
                        <div class="top" style="margin-bottom: 8px;">
                            <strong>#{{ $loop->iteration }} · {{ $connection->display_name ?: 'No name set' }}</strong>
                            <span class="badge {{ $connection->enabled ? 'Open' : 'Closed' }}">{{ $connection->enabled ? 'Enabled' : 'Disabled' }}</span>
                        </div>
                        <p class="muted" style="margin: 0 0 4px;">{{ $connection->upi_id ?: $connection->phone }}</p>
                        <p style="margin: 0 0 4px;"><strong>Per payment:</strong>
                            @if ($connection->hasAmountLimit())
                                ₹{{ $connection->min_amount }}–₹{{ $connection->max_amount }}
                            @else
                                Not set
                            @endif
                        </p>
                        <p style="margin: 0 0 4px;"><strong>Per day:</strong>
                            @if ($connection->hasDailyLimit())
                                ₹{{ $connection->daily_limit }}
                                <span class="muted">(left ₹{{ $connection->periodRemainingAmount('day') }}, used ₹{{ $connection->periodCollectedAmount('day') }})</span>
                            @else
                                Not set
                            @endif
                        </p>
                        <p style="margin: 0 0 4px;"><strong>Per month:</strong>
                            @if ($connection->hasMonthlyLimit())
                                ₹{{ $connection->monthly_limit }}
                                <span class="muted">(left ₹{{ $connection->periodRemainingAmount('month') }}, used ₹{{ $connection->periodCollectedAmount('month') }})</span>
                            @else
                                Not set
                            @endif
                        </p>
                        <p style="margin: 0 0 4px;"><strong>Total limit:</strong>
                            @if ($connection->hasUsageLimit())
                                ₹{{ $connection->usage_limit }}
                            @else
                                Not set
                            @endif
                        </p>
                        <p style="margin: 0 0 8px;"><strong>Limit left:</strong>
                            @if ($connection->hasUsageLimit())
                                ₹{{ $connection->usageRemainingAmount() }}
                                <span class="muted">(used ₹{{ $connection->usageUsedAmount() }})</span>
                                @if ($connection->isUsageExhausted())
                                    <span class="muted">— reached, reset required</span>
                                @endif
                            @else
                                —
                                @if ($connection->enabled)
                                    <span class="muted">(set max collect to use this service)</span>
                                @endif
                            @endif
                        </p>
                        <div class="links">
                            <button type="button" class="btn secondary small" data-edit-name="{{ $connection->id }}">Edit name</button>
                            <button type="button" class="btn secondary small" data-edit-limit="{{ $connection->id }}">Edit limits</button>
                            @if (in_array($connection->provider, ['paytm', 'bharatpe'], true))
                                <a class="btn secondary small" href="{{ route('services.create', ['provider' => $connection->provider, 'reconnect' => $connection->id]) }}">Login again</a>
                            @endif
                            <form method="POST" action="{{ route('services.toggle', $connection) }}">
                                @csrf @method('PATCH')
                                <input type="hidden" name="enabled" value="{{ $connection->enabled ? 0 : 1 }}">
                                <button class="btn secondary small">{{ $connection->enabled ? 'Disable' : 'Enable' }}</button>
                            </form>
                            <form method="POST" action="{{ route('services.reset-usage', $connection) }}" onsubmit='return confirm(@json('Reset collect usage? The service will disable and you must set a new max collect before enabling.'));'>
                                @csrf
                                <button class="btn secondary small">Reset</button>
                            </form>
                            <form method="POST" action="{{ route('services.destroy', $connection) }}" onsubmit='return confirm(@json('Delete this service?'));'>
                                @csrf @method('DELETE')
                                <button class="btn danger small">Delete</button>
                            </form>
                        </div>
                        <form method="POST" action="{{ route('services.rename', $connection) }}" id="edit-name-{{ $connection->id }}" style="display: none; margin-top: 12px;" class="row">
                            @csrf @method('PATCH')
                            <div>
                                <label for="display_name_{{ $connection->id }}">Name on payment page</label>
                                <input id="display_name_{{ $connection->id }}" name="display_name" value="{{ $connection->display_name }}" maxlength="80" required>
                            </div>
                            <button class="btn small">Save</button>
                        </form>
                        <form method="POST" action="{{ route('services.limits', $connection) }}" id="edit-limit-{{ $connection->id }}" style="display: none; margin-top: 12px;" class="row">
                            @csrf @method('PATCH')
                            <div>
                                <label for="min_amount_{{ $connection->id }}">Min ₹ / payment</label>
                                <input id="min_amount_{{ $connection->id }}" name="min_amount" inputmode="decimal" value="{{ old('min_amount', $connection->min_amount ?? '50') }}" required>
                            </div>
                            <div>
                                <label for="max_amount_{{ $connection->id }}">Max ₹ / payment</label>
                                <input id="max_amount_{{ $connection->id }}" name="max_amount" inputmode="decimal" value="{{ old('max_amount', $connection->max_amount ?? '50000') }}" required>
                            </div>
                            <div>
                                <label for="daily_limit_{{ $connection->id }}">Per day ₹</label>
                                <input id="daily_limit_{{ $connection->id }}" name="daily_limit" inputmode="decimal" value="{{ old('daily_limit', $connection->daily_limit ?? '100000') }}" required>
                            </div>
                            <div>
                                <label for="monthly_limit_{{ $connection->id }}">Per month ₹</label>
                                <input id="monthly_limit_{{ $connection->id }}" name="monthly_limit" inputmode="decimal" value="{{ old('monthly_limit', $connection->monthly_limit ?? '5000000') }}" required>
                            </div>
                            <div>
                                <label for="usage_limit_{{ $connection->id }}">Max collect ₹</label>
                                <input id="usage_limit_{{ $connection->id }}" name="usage_limit" inputmode="decimal" value="{{ old('usage_limit', $connection->usage_limit ?? '10000000') }}" required>
                            </div>
                            <button class="btn small">Save limits</button>
                        </form>
                    </div>
                @empty
                    <p class="muted">Not connected</p>
                @endforelse
            </article>
        @endforeach
    </div>
    <script>
        document.querySelectorAll('[data-edit-name]').forEach((button) => {
            button.addEventListener('click', () => {
                const form = document.getElementById('edit-name-' + button.dataset.editName);
                if (! form) return;
                const open = form.style.display !== 'none';
                form.style.display = open ? 'none' : 'flex';
                if (! open) form.querySelector('input[name="display_name"]')?.focus();
            });
        });
        document.querySelectorAll('[data-edit-limit]').forEach((button) => {
            button.addEventListener('click', () => {
                const form = document.getElementById('edit-limit-' + button.dataset.editLimit);
                if (! form) return;
                const open = form.style.display !== 'none';
                form.style.display = open ? 'none' : 'flex';
                if (! open) form.querySelector('input[name="min_amount"]')?.focus();
            });
        });
    </script>
@endsection
