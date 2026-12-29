@extends('layouts.app', ['heading' => $ticket->subject, 'subheading' => 'Ticket conversation and status.'])
@section('back')
    <a class="merchant-back" href="{{ route('support.index') }}#tickets">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="19" y1="12" x2="5" y2="12"/><polyline points="12 19 5 12 12 5"/></svg>
        Back to Contact Us
    </a>
@endsection
@section('content')
    <section class="card pay-report-card ticket-thread">
        <div class="card-head">
            <h2>Conversation</h2>
            <span class="badge {{ $ticket->status }}">{{ $ticket->status }}</span>
        </div>
        <div class="card-body">
            @foreach ($replies as $reply)
                <article @class(['ticket-reply', 'is-admin' => $reply->sender === 'Admin'])>
                    <div class="ticket-reply-meta">
                        <strong>{{ $reply->sender }}</strong>
                        <span>{{ $reply->created_at ? \Illuminate\Support\Carbon::parse($reply->created_at)->format('d-m-Y h:i A') : '' }}</span>
                    </div>
                    <p>{{ $reply->message }}</p>
                </article>
            @endforeach
        </div>
    </section>
    @if ($ticket->status !== 'Closed')
        <section class="card ticket-form ticket-reply-card">
            <form method="POST" action="{{ route('support.reply', $ticket->id) }}">
                @csrf
                <div class="connect-field">
                    <label for="message">Reply<span class="req">*</span></label>
                    <textarea id="message" name="message" maxlength="5000" placeholder="Type your reply" required>{{ old('message') }}</textarea>
                </div>
                <button class="btn">Send reply</button>
            </form>
        </section>
    @endif
    <form method="POST" action="{{ route('support.status', $ticket->id) }}">
        @csrf @method('PATCH')
        <input type="hidden" name="status" value="{{ $ticket->status === 'Closed' ? 'Open' : 'Closed' }}">
        <button class="btn outline">{{ $ticket->status === 'Closed' ? 'Reopen' : 'Close ticket' }}</button>
    </form>
@endsection
