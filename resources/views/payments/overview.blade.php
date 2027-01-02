@extends('layouts.app', ['heading' => 'Transaction Overview', 'subheading' => $admin ? 'Track the collected amount per merchant on the platform' : 'Track the collected amount per connected merchant'])
@section('content')
    @php
        $statusLabels = ['SUCCESS' => 'Success', 'PENDING' => 'Pending', 'FAILURE' => 'Failure'];
        $money = function ($value) {
            $amount = (float) $value;
            return '₹ '.((floor($amount) == $amount) ? number_format($amount, 0) : number_format($amount, 2));
        };
        $fromLabel = \Illuminate\Support\Carbon::parse($from)->format('d-m-Y');
        $toLabel = \Illuminate\Support\Carbon::parse($to)->format('d-m-Y');
    @endphp
    <form class="card txn-search" method="GET" action="{{ route('payments.overview') }}">
        <div class="card-head"><h2>Search</h2></div>
        <div class="card-body">
            <div class="search-grid">
                <div>
                    <label for="from">From Date</label>
                    <input id="from" name="from" type="date" value="{{ $from }}" required>
                </div>
                <div>
                    <label for="to">To Date</label>
                    <input id="to" name="to" type="date" value="{{ $to }}" required>
                </div>
                <div>
                    <label for="status">Status</label>
                    <select id="status" name="status">
                        @foreach ($statusLabels as $value => $label)
                            <option value="{{ $value }}" @selected($status === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="search-actions">
                    <button class="btn">Search</button>
                    <a class="btn outline" href="{{ route('payments.overview') }}">Reset</a>
                </div>
            </div>
        </div>
    </form>

    <section class="txn-metrics is-four">
        @include('partials.metric', ['icon' => 'amount', 'value' => $money($totalCollected), 'label' => 'Amount Collected ('.$statusLabels[$status].')'])
        @include('partials.metric', ['icon' => 'success', 'value' => $totalTransactions, 'label' => $statusLabels[$status].' Transaction'])
        @include('partials.metric', ['icon' => 'store', 'value' => $rows->count(), 'label' => 'Merchants'])
        @include('partials.metric', ['icon' => 'date', 'value' => $fromLabel === $toLabel ? $fromLabel : $fromLabel.' to '.$toLabel, 'label' => 'Date Range'])
    </section>

    <section class="card pay-report-card">
        <div class="card-head"><h2>Transaction Overview</h2></div>
        @if ($rows->isEmpty())
            @include('partials.empty', ['emptyTitle' => 'No Merchant Found', 'emptyNote' => 'Connected merchants will appear here'])
        @else
            <div class="card-body">
                <div class="table-responsive">
                    <table>
                        <thead>
                            <tr>
                                <th class="col-index">#</th>
                                <th>Merchant VPA Name</th>
                                @if ($admin)<th>Agent</th>@endif
                                <th>Mobile</th>
                                <th>VPA</th>
                                <th class="col-status">Merchant Status</th>
                                <th>Amount Collected</th>
                                <th>{{ $statusLabels[$status] }} Transaction</th>
                            </tr>
                        </thead>
                        <tbody>
                        @foreach ($rows as $index => $row)
                            <tr>
                                <td class="col-index">{{ $index + 1 }}</td>
                                <th class="fw-semibold">{{ $row->name }}</th>
                                @if ($admin)<td>{{ $row->agent ?: '—' }}</td>@endif
                                <td>{{ $row->mobile }}</td>
                                <td>{{ $row->vpa }}</td>
                                <td><span class="badge {{ $row->enabled ? 'Open' : 'Closed' }}">{{ $row->enabled ? 'Enabled' : 'Disabled' }}</span></td>
                                <td>{{ $money($row->amount) }}</td>
                                <td>{{ $row->txn_count }}</td>
                            </tr>
                        @endforeach
                        </tbody>
                        <tfoot>
                            <tr>
                                <th colspan="{{ $admin ? 6 : 5 }}">Total</th>
                                <th>{{ $money($totalCollected) }}</th>
                                <th>{{ $totalTransactions }}</th>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        @endif
    </section>
@endsection
