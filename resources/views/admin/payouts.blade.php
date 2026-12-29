@extends('layouts.app', ['heading' => 'Payouts', 'subheading' => 'Review merchant payout requests'])
@section('content')
    <section class="card pay-report-card">
        <div class="card-head"><h2>Payout Requests</h2></div>
        @if ($payouts->isEmpty())
            @include('partials.empty', ['emptyTitle' => 'No Payout Request Found', 'emptyNote' => 'Payout requests will appear here'])
        @else
            <div class="card-body">
                <div class="table-responsive">
                    <table>
                        <thead><tr><th>Merchant</th><th>Amount</th><th class="col-status">Status</th><th>Requested</th><th>Action</th></tr></thead>
                        <tbody>
                        @foreach ($payouts as $payout)
                            <tr>
                                <th class="fw-semibold">{{ $payout->name }}</th>
                                <td>₹ {{ $payout->amount }}</td>
                                <td><span class="badge {{ $payout->status }}">{{ $payout->status }}</span></td>
                                <td>{{ $payout->requested_at ? \Illuminate\Support\Carbon::parse($payout->requested_at)->format('d-m-Y h:i A') : '—' }}</td>
                                <td>
                                    @if ($payout->status === 'Pending')
                                        <form method="POST" action="{{ route('admin.payouts.review', $payout->id) }}" class="links">
                                            @csrf @method('PATCH')
                                            <button class="btn small" name="status" value="Approved">Approve</button>
                                            <button class="btn danger small" name="status" value="Rejected">Reject</button>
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
                {{ $payouts->links() }}
            </div>
        @endif
    </section>
@endsection
