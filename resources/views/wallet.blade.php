@extends('layouts.app', ['heading' => 'Wallet', 'subheading' => 'Request a payout and review your wallet activity'])
@section('content')
    @php
        $user = auth()->user();
        $money = function ($value) {
            $amount = (float) $value;
            return ($amount < 0 ? '-₹ ' : '₹ ').((floor(abs($amount)) == abs($amount)) ? number_format(abs($amount), 0) : number_format(abs($amount), 2));
        };
        $when = fn ($value) => $value ? \Illuminate\Support\Carbon::parse($value)->format('d-m-Y h:i A') : '—';
    @endphp
    <section class="txn-metrics">
        @include('partials.metric', ['icon' => 'amount', 'value' => $money($user->wallet), 'label' => 'Wallet Balance'])
        @include('partials.metric', ['icon' => 'date', 'value' => $user->expiry ? $user->expiry->format('d-m-Y') : 'Not set', 'label' => 'Plan Expiry'])
    </section>

    <form class="card form-card" method="POST" action="{{ route('wallet.request') }}">
        @csrf
        <div class="card-head"><h2>Request Payout</h2></div>
        <div class="card-body">
            <div class="form-grid">
                <div>
                    <label for="amount">Payout Amount<span class="req">*</span></label>
                    <input id="amount" name="amount" inputmode="decimal" value="{{ old('amount') }}" placeholder="Enter payout amount" required>
                    <span class="form-note">Minimum payout amount is ₹ {{ config('payments.minimum_payout') }}.</span>
                </div>
            </div>
            <button class="btn form-submit">Request Payout</button>
        </div>
    </form>

    <section class="card pay-report-card">
        <div class="card-head"><h2>Payout Requests</h2></div>
        @if ($payouts->isEmpty())
            @include('partials.empty', ['emptyTitle' => 'No Payout Request Found', 'emptyNote' => 'Payout requests will appear here'])
        @else
            <div class="card-body">
                <div class="table-responsive">
                    <table>
                        <thead><tr><th class="col-index">#</th><th>Amount</th><th class="col-status">Status</th><th class="col-date">Requested</th></tr></thead>
                        <tbody>
                        @foreach ($payouts as $payout)
                            <tr>
                                <td class="col-index">{{ $payouts->firstItem() + $loop->index }}</td>
                                <td>{{ $money($payout->amount) }}</td>
                                <td><span class="badge {{ $payout->status }}">{{ $payout->status }}</span></td>
                                <td>{{ $when($payout->requested_at) }}</td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
                {{ $payouts->links() }}
            </div>
        @endif
    </section>

    <section class="card pay-report-card">
        <div class="card-head"><h2>Recent Entries</h2></div>
        @if ($entries->isEmpty())
            @include('partials.empty', ['emptyTitle' => 'No Wallet Entry Found', 'emptyNote' => 'Wallet entries will appear here'])
        @else
            <div class="card-body">
                <div class="table-responsive">
                    <table>
                        <thead><tr><th class="col-index">#</th><th>Description</th><th>Amount</th><th class="col-date">Date</th></tr></thead>
                        <tbody>
                        @foreach ($entries as $entry)
                            <tr>
                                <td class="col-index">{{ $loop->iteration }}</td>
                                <td>{{ $entry->description }}</td>
                                <td>{{ $money($entry->amount) }}</td>
                                <td>{{ $when($entry->created_at) }}</td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif
    </section>
@endsection
