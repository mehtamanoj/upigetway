@extends('layouts.app', ['heading' => 'Wallet'])
@section('content')
    <section class="card" style="max-width: 480px;">
        <p>Balance <strong>{{ auth()->user()->wallet }}</strong></p>
        <form method="POST" action="{{ route('wallet.request') }}">
            @csrf
            <label for="amount">Payout amount (minimum {{ config('payments.minimum_payout') }})</label>
            <input id="amount" name="amount" value="{{ old('amount') }}" required>
            <button class="btn" style="margin-top: 16px;">Request payout</button>
        </form>
    </section>
    <section class="card" style="margin-top: 16px; overflow: auto;">
        <h2>Requests</h2>
        <table>
            <thead><tr><th>Amount</th><th>Status</th><th>Requested</th></tr></thead>
            <tbody>
            @forelse ($payouts as $payout)
                <tr>
                    <td>{{ $payout->amount }}</td>
                    <td><span class="badge {{ $payout->status }}">{{ $payout->status }}</span></td>
                    <td>{{ $payout->requested_at }}</td>
                </tr>
            @empty
                <tr><td colspan="3" class="muted">No payout requests.</td></tr>
            @endforelse
            </tbody>
        </table>
        {{ $payouts->links() }}
    </section>
    <section class="card" style="margin-top: 16px; overflow: auto;">
        <h2>Recent entries</h2>
        <table>
            <thead><tr><th>Amount</th><th>Description</th><th>When</th></tr></thead>
            <tbody>
            @forelse ($entries as $entry)
                <tr>
                    <td>{{ $entry->amount }}</td>
                    <td>{{ $entry->description }}</td>
                    <td>{{ $entry->created_at }}</td>
                </tr>
            @empty
                <tr><td colspan="3" class="muted">No wallet entries.</td></tr>
            @endforelse
            </tbody>
        </table>
    </section>
@endsection
