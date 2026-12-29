@extends('layouts.app', ['heading' => 'Agents', 'subheading' => 'Search merchants and renew subscriptions'])
@section('content')
    <form class="card txn-search" method="GET" action="{{ route('admin.agents') }}">
        <div class="card-head"><h2>Search</h2></div>
        <div class="card-body">
            <div class="search-grid">
                <div class="span-2">
                    <label for="search">Agent</label>
                    <input id="search" name="search" value="{{ request('search') }}" placeholder="Name, mobile, company, or email">
                </div>
                <div class="search-actions">
                    <button class="btn">Search</button>
                    <a class="btn outline" href="{{ route('admin.agents') }}">Reset</a>
                </div>
            </div>
        </div>
    </form>
    <section class="card pay-report-card">
        <div class="card-head"><h2>Agents</h2></div>
        @if ($agents->isEmpty())
            @include('partials.empty', ['emptyTitle' => 'No Agent Found', 'emptyNote' => 'Registered agents will appear here'])
        @else
            <div class="card-body">
                <div class="table-responsive">
                    <table class="agents-table">
                        <thead>
                            <tr>
                                <th>Agent</th>
                                <th>Business</th>
                                <th>Location</th>
                                <th>KYC</th>
                                <th>Expiry</th>
                                <th>Orders</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                        @foreach ($agents as $agent)
                            <tr>
                                <td>
                                    <strong>{{ $agent->name }}</strong>
                                    <div class="muted">#{{ $agent->id }} · {{ $agent->mobile }}</div>
                                </td>
                                <td>{{ $agent->company ?: '—' }}<div class="muted">{{ $agent->email }}</div></td>
                                <td>{{ $agent->location ?: '—' }}</td>
                                <td>
                                    <div>PAN {{ $agent->pan ?: '—' }}</div>
                                    <div class="muted">Aadhaar {{ $agent->aadhaar ?: '—' }}</div>
                                </td>
                                <td>{{ $agent->expiry?->format('d M Y') ?: '—' }}</td>
                                <td>{{ $agent->orders_count }}</td>
                                <td>
                                    @if ($agent->acc_ban === 'on')
                                        <span class="badge Closed">Banned</span>
                                    @elseif ($agent->expiry && $agent->expiry->lt(today()))
                                        <span class="badge FAILURE">Expired</span>
                                    @else
                                        <span class="badge Open">Active</span>
                                    @endif
                                    @php
                                        $renewFrom = ($agent->expiry && $agent->expiry->gte(today())) ? $agent->expiry->copy() : today();
                                    @endphp
                                    <form class="renew-form" method="POST" action="{{ route('admin.agents.renew', $agent) }}">
                                        @csrf @method('PATCH')
                                        <input id="expiry-{{ $agent->id }}" name="expiry" type="date" aria-label="New expiry" value="{{ old('expiry', $renewFrom->addDays(30)->toDateString()) }}" required>
                                        <button class="btn small">Renew</button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
                {{ $agents->links() }}
            </div>
        @endif
    </section>
@endsection
