@extends('layouts.app', ['heading' => 'Customer Care', 'subheading' => 'Open a ticket and follow replies from the Paynorr team.'])
@section('content')
    <section class="card" style="max-width: 640px;">
        <div class="card-head"><h2>New ticket</h2></div>
        <form method="POST" action="{{ route('support.store') }}">
            @csrf
            <label for="subject">Subject</label>
            <input id="subject" name="subject" value="{{ old('subject') }}" required>
            <label for="message">Message</label>
            <textarea id="message" name="message" required>{{ old('message') }}</textarea>
            <button class="btn" style="margin-top: 16px;">Send</button>
        </form>
    </section>
    <section class="card table-wrap" style="margin-top: 16px;">
        <table>
            <thead><tr><th>Subject</th><th>Status</th><th>Opened</th></tr></thead>
            <tbody>
            @forelse ($tickets as $ticket)
                <tr>
                    <td><a href="{{ route('support.show', $ticket->id) }}">{{ $ticket->subject }}</a></td>
                    <td><span class="badge {{ $ticket->status }}">{{ $ticket->status }}</span></td>
                    <td>{{ $ticket->created_at }}</td>
                </tr>
            @empty
                <tr><td colspan="3" class="muted">No tickets yet.</td></tr>
            @endforelse
            </tbody>
        </table>
        {{ $tickets->links() }}
    </section>
@endsection
