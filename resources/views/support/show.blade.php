@extends('layouts.app', ['heading' => $ticket->subject, 'subheading' => 'Ticket conversation and status.'])
@section('content')
    <section class="card">
        <p><span class="badge {{ $ticket->status }}">{{ $ticket->status }}</span></p>
        @foreach ($replies as $reply)
            <article style="margin-top: 16px;">
                <strong>{{ $reply->sender }}</strong>
                <div class="muted">{{ $reply->created_at }}</div>
                <p>{{ $reply->message }}</p>
            </article>
        @endforeach
    </section>
    @if ($ticket->status !== 'Closed')
        <section class="card" style="margin-top: 16px;">
            <form method="POST" action="{{ route('support.reply', $ticket->id) }}">
                @csrf
                <label for="message">Reply</label>
                <textarea id="message" name="message" required>{{ old('message') }}</textarea>
                <button class="btn" style="margin-top: 16px;">Send reply</button>
            </form>
        </section>
    @endif
    <form method="POST" action="{{ route('support.status', $ticket->id) }}" style="margin-top: 16px;">
        @csrf @method('PATCH')
        <input type="hidden" name="status" value="{{ $ticket->status === 'Closed' ? 'Open' : 'Closed' }}">
        <button class="btn secondary">{{ $ticket->status === 'Closed' ? 'Reopen' : 'Close ticket' }}</button>
    </form>
@endsection
