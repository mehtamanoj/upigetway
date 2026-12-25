@extends('layouts.app', ['heading' => 'Payouts', 'subheading' => 'Review merchant payout requests.'])
@section('content')
    <section class="card table-wrap">
        <table>
            <thead><tr><th>Merchant</th><th>Amount</th><th>Status</th><th>Requested</th><th></th></tr></thead>
            <tbody>
            @forelse ($payouts as $payout)
                <tr>
                    <td>{{ $payout->name }}</td>
                    <td>{{ $payout->amount }}</td>
                    <td><span class="badge {{ $payout->status }}">{{ $payout->status }}</span></td>
                    <td>{{ $payout->requested_at }}</td>
                    <td>
                        @if ($payout->status === 'Pending')
                            <form method="POST" action="{{ route('admin.payouts.review', $payout->id) }}" class="links">
                                @csrf @method('PATCH')
                                <button class="btn small" name="status" value="Approved">Approve</button>
                                <button class="btn danger small" name="status" value="Rejected">Reject</button>
                            </form>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="muted">No payout requests.</td></tr>
            @endforelse
            </tbody>
        </table>
        {{ $payouts->links() }}
    </section>
@endsection
