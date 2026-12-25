@extends('layouts.app', ['heading' => 'Agents', 'subheading' => 'Search merchants and renew subscriptions.'])
@section('content')
    <form class="card row" method="GET" action="{{ route('admin.agents') }}">
        <div>
            <label for="search">Name, mobile, company, or email</label>
            <input id="search" name="search" value="{{ request('search') }}">
        </div>
        <button class="btn">Search</button>
    </form>
    <section class="card table-wrap" style="margin-top: 16px;">
        <table>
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
            @forelse ($agents as $agent)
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
                        <form method="POST" action="{{ route('admin.agents.renew', $agent) }}" style="margin-top: 8px;">
                            @csrf @method('PATCH')
                            <label for="expiry-{{ $agent->id }}">New expiry</label>
                            <input id="expiry-{{ $agent->id }}" name="expiry" type="date" value="{{ old('expiry', $renewFrom->addDays(30)->toDateString()) }}" required>
                            <button class="btn small" style="margin-top: 8px;">Renew</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="muted">No agents found.</td></tr>
            @endforelse
            </tbody>
        </table>
        {{ $agents->links() }}
    </section>
@endsection
