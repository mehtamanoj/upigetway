@extends('layouts.app', ['heading' => 'Contact Us', 'subheading' => "Have any questions? We'd love to hear from you."])
@section('content')
    @php
        $ticketFormOpen = $errors->has('subject') || $errors->has('message');
        $ticketListOpen = $tickets->total() > 0 || $tickets->currentPage() > 1;
    @endphp
    <section class="card contact-card">
        <div class="contact-icon"><img src="{{ asset('images/support/chat.svg') }}" alt=""></div>
        <div class="contact-copy">
            <p>Feel free to get in touch with us via chat.</p>
            <button class="btn" type="button" data-ticket-open>Start Chat</button>
            <p>Raise a support ticket and our team will <span class="contact-accent">reply in the same conversation</span>. You can follow every reply from your tickets.</p>
        </div>
    </section>

    <section class="card contact-card">
        <div class="contact-icon"><img src="{{ asset('images/support/message.png') }}" alt=""></div>
        <div class="contact-copy">
            <p>Check the replies to your previous messages.</p>
            <a href="#tickets" data-ticket-list><h5>{{ auth()->user()->isAdmin() ? 'All Tickets' : 'My Tickets' }} ({{ $tickets->total() }})</h5></a>
        </div>
    </section>

    @php $supportWhatsapp = preg_replace('/\D+/', '', (string) config('services.support.whatsapp')); @endphp
    <section class="card contact-card">
        <div class="contact-icon"><img src="{{ asset('images/support/whatsapp.svg') }}" alt="WhatsApp"></div>
        <div class="contact-copy">
            <p>Feel free to get in touch with us via WhatsApp.</p>
            <a href="https://wa.me/{{ $supportWhatsapp }}" target="_blank" rel="noopener noreferrer"><h5>{{ $supportWhatsapp }}</h5></a>
        </div>
    </section>

    <section class="card pay-report-card ticket-list" id="tickets" @unless ($ticketListOpen) hidden @endunless>
        <div class="card-head"><h2>Tickets</h2></div>
        <div class="card-body">
            <div class="table-responsive">
                <table>
                    <thead><tr><th>Subject</th><th class="col-status">Status</th><th class="col-date">Opened</th></tr></thead>
                    <tbody>
                    @forelse ($tickets as $ticket)
                        <tr>
                            <td><a href="{{ route('support.show', $ticket->id) }}">{{ $ticket->subject }}</a></td>
                            <td><span class="badge {{ $ticket->status }}">{{ $ticket->status }}</span></td>
                            <td class="col-date">{{ $ticket->created_at ? \Illuminate\Support\Carbon::parse($ticket->created_at)->format('d-m-Y h:i A') : '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="pay-report-empty">No tickets yet</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            {{ $tickets->links() }}
        </div>
    </section>

    <div class="terms-modal" id="ticket-modal" @unless ($ticketFormOpen) hidden @endunless>
        <form class="terms-dialog ticket-form" method="POST" action="{{ route('support.store') }}" role="dialog" aria-modal="true" aria-labelledby="ticket-title">
            @csrf
            <div class="terms-head">
                <h5 id="ticket-title">Start Chat</h5>
                <button type="button" class="terms-close" data-ticket-close aria-label="Close">
                    <svg viewBox="0 0 16 16"><path d="M.293.293a1 1 0 0 1 1.414 0L8 6.586 14.293.293a1 1 0 1 1 1.414 1.414L9.414 8l6.293 6.293a1 1 0 0 1-1.414 1.414L8 9.414l-6.293 6.293a1 1 0 0 1-1.414-1.414L6.586 8 .293 1.707a1 1 0 0 1 0-1.414z"/></svg>
                </button>
            </div>
            <div class="terms-body">
                <div class="connect-field">
                    <label for="subject">Subject<span class="req">*</span></label>
                    <input id="subject" name="subject" value="{{ old('subject') }}" maxlength="255" placeholder="Enter subject" required>
                </div>
                <div class="connect-field">
                    <label for="message">Message<span class="req">*</span></label>
                    <textarea id="message" name="message" maxlength="5000" placeholder="Type your message" required>{{ old('message') }}</textarea>
                </div>
            </div>
            <div class="terms-foot">
                <button class="btn">Send</button>
            </div>
        </form>
    </div>

    <script>
        const ticketModal = document.getElementById('ticket-modal');
        const ticketList = document.getElementById('tickets');
        const toggleTicket = (open) => {
            ticketModal.hidden = ! open;
            document.body.classList.toggle('modal-open', open);
            if (open) document.getElementById('subject').focus();
        };
        document.querySelector('[data-ticket-open]').addEventListener('click', () => toggleTicket(true));
        document.querySelector('[data-ticket-close]').addEventListener('click', () => toggleTicket(false));
        ticketModal.addEventListener('click', (event) => { if (event.target === ticketModal) toggleTicket(false); });
        document.addEventListener('keydown', (event) => { if (event.key === 'Escape' && ! ticketModal.hidden) toggleTicket(false); });
        document.querySelector('[data-ticket-list]').addEventListener('click', (event) => {
            event.preventDefault();
            ticketList.hidden = false;
            ticketList.scrollIntoView({ behavior: 'smooth', block: 'start' });
        });
        if (location.hash === '#tickets') ticketList.hidden = false;
        if (! ticketModal.hidden) document.body.classList.add('modal-open');
    </script>
@endsection
