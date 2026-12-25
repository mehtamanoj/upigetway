@extends('layouts.app', ['heading' => 'Transection Overview'])
@section('content')
    <p class="muted">{{ $admin ? 'Collected amount per merchant on the platform.' : 'Collected amount per connected merchant.' }} Default status is SUCCESS; date range defaults to today.</p>

    <form class="card row" method="GET" action="{{ route('payments.overview') }}">
        <div>
            <label for="from">From</label>
            <input id="from" name="from" type="date" value="{{ $from }}" required>
        </div>
        <div>
            <label for="to">To</label>
            <input id="to" name="to" type="date" value="{{ $to }}" required>
        </div>
        <div>
            <label for="status">Status</label>
            <select id="status" name="status">
                @foreach (['SUCCESS', 'PENDING', 'FAILURE'] as $option)
                    <option value="{{ $option }}" @selected($status === $option)>{{ $option }}</option>
                @endforeach
            </select>
        </div>
        <div class="links" style="align-items: end; padding-bottom: 2px;">
            <button class="btn">Filter</button>
            <a class="btn secondary" href="{{ route('payments.overview') }}">Reset</a>
        </div>
    </form>

    <section class="grid stats" style="margin-top: 16px;">
        <article class="card stat">
            <span class="muted">Amount collected</span>
            <strong>₹{{ number_format((float) $totalCollected, 2) }}</strong>
            <span class="muted">{{ $status }} · {{ $from === $to ? $from : $from.' → '.$to }}</span>
        </article>
        <article class="card stat">
            <span class="muted">Merchants</span>
            <strong>{{ $rows->count() }}</strong>
        </article>
    </section>

    <section class="card" style="margin-top: 16px; overflow: auto;">
        <table>
            <thead>
                <tr>
                    <th>#</th>
                    <th>Marchant VPA Name</th>
                    @if ($admin)<th>Agent</th>@endif
                    <th>Mobile</th>
                    <th>VPA</th>
                    <th>Merchant Status</th>
                    <th>Amount Collected</th>
                </tr>
            </thead>
            <tbody>
            @forelse ($rows as $index => $row)
                <tr>
                    <td>{{ $index + 1 }}</td>
                    <td>{{ $row->name }}</td>
                    @if ($admin)<td>{{ $row->agent ?: '—' }}</td>@endif
                    <td>{{ $row->mobile }}</td>
                    <td>{{ $row->vpa }}</td>
                    <td>
                        <span class="badge {{ $row->enabled ? 'Open' : 'Closed' }}">
                            {{ $row->enabled ? 'Enabled' : 'Disabled' }}
                        </span>
                    </td>
                    <td>₹{{ number_format($row->amount, 2) }}</td>
                </tr>
            @empty
                <tr><td colspan="{{ $admin ? 7 : 6 }}" class="muted">No merchants connected.</td></tr>
            @endforelse
            </tbody>
            @if ($rows->isNotEmpty())
                <tfoot>
                    <tr>
                        <th colspan="{{ $admin ? 6 : 5 }}">Total</th>
                        <th>₹{{ number_format((float) $totalCollected, 2) }}</th>
                    </tr>
                </tfoot>
            @endif
        </table>
    </section>
@endsection
