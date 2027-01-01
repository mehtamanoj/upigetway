@extends('layouts.app', ['heading' => 'Connect Merchant', 'subheading' => 'Connect your Merchant App to the Upistore and accept payments online.'])
@section('back')
    <a class="merchant-back" href="#" data-merchant-home hidden>
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="19" y1="12" x2="5" y2="12"/><polyline points="12 19 5 12 12 5"/></svg>
        Back to Connect Merchant
    </a>
@endsection
@section('content')
    @php
        $providers = config('payments.providers');
        $meta = [
            'paytm' => ['Paytm for Business', 'General Merchant', 'paytm.png'],
            'hdfc' => ['HDFC Bank SmartHub Vyapar', 'General Merchant', 'hdfc.png'],
            'phonepe' => ['PhonePe Business', 'General Merchant', 'phonepe.png'],
            'sbi' => ['YONO SBI Merchant', 'General Merchant', 'sbi.png'],
            'bharatpe' => ['BharatPe for Merchants', 'Special Merchant', 'bharatpe.png'],
            'googlepay' => ['Google Pay for Business', 'Star Merchant', 'googlepay.png'],
            'freecharge' => ['Freecharge', 'Special Merchant', 'freecharge.png'],
            'mobikwik' => ['MobiKwik', 'Special Merchant', 'mobikwik.svg'],
            'upi' => ['Direct UPI', 'Star Merchant', 'upi.png'],
        ];
        $merchants = collect($meta)->filter(fn ($m, $key) => isset($providers[$key]))
            ->union(collect($providers)->map(fn ($label) => [$label, 'General Merchant', 'upi.png']));
        $general = $merchants->filter(fn ($m) => $m[1] === 'General Merchant');
        $special = $merchants->reject(fn ($m) => $m[1] === 'General Merchant');
        $connectedCount = $connections->flatten()->count();
        $terms = [
            'en' => [
                'We generate QR codes on your behalf so that you can accept payments with ease.',
                'We do not provide payment gateway services, and we are not involved in the payment process in any way.',
                'The payment made by the user through the QR code will be received in your merchant account.',
                'We are not liable for any fraudulent activity that takes place with your merchant account.',
                'We are not responsible for the suspension of your merchant account due to any reasons.',
            ],
            'hi' => [
                'हम आपकी ओर से QR Code जनरेट करते हैं ताकि आप आसानी से भुगतान स्वीकार कर सकें।',
                'हम Payment Gateway सेवाएं प्रदान नहीं करते हैं, और हम किसी भी तरह से भुगतान प्रक्रिया में शामिल नहीं हैं।',
                'उपयोगकर्ता द्वारा QR Code के माध्यम से किया गया भुगतान आपके मर्चेंट खाते में प्राप्त होगा।',
                'आपके मर्चेंट खाते के साथ होने वाली किसी भी धोखाधड़ी गतिविधि के लिए हम उत्तरदायी नहीं हैं।',
                'किसी भी कारण से आपके मर्चेंट अकाउंट को बंद कर दिया जाता है तो उसके लिए हम ज़िम्मेदार नहीं हैं।',
            ],
        ];
        $arrow = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/></svg>';
    @endphp
    <div id="merchant-home">
        <section class="card intro-hero">
            <div class="intro-copy">
                <h2>You are one step</h2>
                <h2>away from accepting</h2>
                <h2>the payment via QR</h2>
                <p>Available Merchant: {{ $merchants->pluck(0)->implode(', ') }}</p>
                <div class="ping-wrap">
                    <span class="ping"></span>
                    <button class="btn merchant-cta" type="button" data-select-merchant>Select Merchant {!! $arrow !!}</button>
                </div>
            </div>
            <div class="intro-art">
                <img src="{{ asset('images/merchant/hero.png') }}" alt="">
            </div>
        </section>

        @if ($connectedCount)
            <section class="card multi-link">
                <span>{{ $connectedCount }} {{ $connectedCount === 1 ? 'merchant' : 'merchants' }} connected</span>
                <a class="btn outline" href="{{ route('services.multi') }}">Manage Multi Merchants</a>
            </section>
        @endif
    </div>

    <div id="merchant-list" hidden>
        @foreach ([$general, $special] as $groupIndex => $group)
            @continue($group->isEmpty())
            @if ($groupIndex === 1)
                <div class="merchant-divider"><span>Special &amp; Star Merchant</span></div>
            @endif
            <div @class(['merchant-grid', 'is-special' => $groupIndex === 1])>
                @foreach ($group as $key => [$name, $type, $icon])
                    @php $count = $connections->get($key, collect())->count(); @endphp
                    <label class="merchant-tile">
                        <input type="radio" name="merchant_type" value="{{ $key }}" data-href="{{ route('services.create', $key) }}" @checked($key === $merchants->keys()->first())>
                        <img class="merchant-icon{{ in_array($key, ['upi', 'freecharge']) ? ' is-padded' : '' }}" src="{{ asset('images/merchant/'.$icon) }}" alt="">
                        <span class="merchant-text">
                            <strong>{{ $name }}</strong>
                            <small>{{ $type }}{{ $count ? ' · '.$count.' connected' : '' }}</small>
                        </span>
                    </label>
                @endforeach
            </div>
        @endforeach
        <div class="merchant-next">
            <a class="btn merchant-cta" href="{{ route('services.create', $merchants->keys()->first()) }}" data-merchant-next>Next {!! $arrow !!}</a>
        </div>
    </div>

    @if (in_array(session('success'), ['Paytm Auto Business connected automatically.', 'BharatPe Auto connected.', 'Paytm Auto Business connected.', 'Payment service connected.', 'PhonePe store connected.', 'BharatPe session refreshed.', 'Paytm session refreshed.'], true))
        <div class="terms-modal" id="connected-modal">
            <div class="terms-dialog" role="dialog" aria-modal="true" aria-labelledby="connected-title">
                <div class="terms-body connected-body">
                    <span class="connected-icon">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
                    </span>
                    <h5 id="connected-title">Your merchant account connected successfully.</h5>
                    <hr>
                    <p>Open <a href="{{ route('services.multi') }}">Multi Merchant</a> to enable this merchant and manage its limits.</p>
                </div>
                <div class="terms-foot">
                    <button class="btn" type="button" data-connected-close>Ok I Understand</button>
                </div>
            </div>
        </div>
    @endif

    <div class="terms-modal" id="terms-modal" hidden>
        <div class="terms-dialog" role="dialog" aria-modal="true" aria-labelledby="terms-title">
            <div class="terms-head">
                <h5 id="terms-title">Terms and Conditions</h5>
                <div class="terms-tools">
                    <div class="terms-tabs">
                        <button type="button" class="active" data-terms-lang="en">English</button>
                        <button type="button" data-terms-lang="hi">Hindi</button>
                    </div>
                    <button type="button" class="terms-close" data-terms-close aria-label="Close">
                        <svg viewBox="0 0 16 16"><path d="M.293.293a1 1 0 0 1 1.414 0L8 6.586 14.293.293a1 1 0 1 1 1.414 1.414L9.414 8l6.293 6.293a1 1 0 0 1-1.414 1.414L8 9.414l-6.293 6.293a1 1 0 0 1-1.414-1.414L6.586 8 .293 1.707a1 1 0 0 1 0-1.414z"/></svg>
                    </button>
                </div>
            </div>
            <div class="terms-body">
                @foreach ($terms as $lang => $items)
                    <div class="terms-list" data-terms-pane="{{ $lang }}" @if ($lang !== 'en') hidden @endif>
                        @foreach ($items as $i => $text)
                            <div class="terms-item">
                                <img src="{{ asset('images/merchant/term-'.($i + 1).'.svg') }}" alt="">
                                <p>{{ $text }}</p>
                            </div>
                        @endforeach
                    </div>
                @endforeach
                <div class="terms-check">
                    <input type="checkbox" id="accept-terms" checked>
                    <label for="accept-terms">I have read and accept to the terms and conditions of Upistore service.</label>
                </div>
            </div>
            <div class="terms-foot">
                <button class="btn" type="button" data-terms-accept>Agree And Continue</button>
            </div>
        </div>
    </div>

    <script>
        const merchantHome = document.getElementById('merchant-home');
        const merchantList = document.getElementById('merchant-list');
        const merchantBack = document.querySelector('[data-merchant-home]');
        const merchantNext = document.querySelector('[data-merchant-next]');
        const pageTitle = document.querySelector('.page-head h1');
        const pageSub = document.querySelector('.page-head .page-sub');
        const homeCopy = [pageTitle.textContent, pageSub.textContent];
        const termsModal = document.getElementById('terms-modal');
        const acceptTerms = document.getElementById('accept-terms');

        const showMerchants = (show) => {
            merchantHome.hidden = show;
            merchantList.hidden = ! show;
            merchantBack.hidden = ! show;
            pageTitle.textContent = show ? 'Select Merchant' : homeCopy[0];
            pageSub.textContent = show ? 'Select the Merchant App that you want to connect with the Upistore' : homeCopy[1];
            history.replaceState(null, '', show ? '#merchant-list' : location.pathname + location.search);
            window.scrollTo(0, 0);
        };
        const toggleTerms = (open) => {
            termsModal.hidden = ! open;
            document.body.classList.toggle('modal-open', open);
        };
        const syncNext = () => {
            const picked = merchantList.querySelector('input[name="merchant_type"]:checked');
            if (picked) merchantNext.href = picked.dataset.href;
        };

        document.querySelector('[data-select-merchant]').addEventListener('click', () => toggleTerms(true));
        document.querySelector('[data-terms-close]').addEventListener('click', () => toggleTerms(false));
        termsModal.addEventListener('click', (event) => { if (event.target === termsModal) toggleTerms(false); });
        document.addEventListener('keydown', (event) => { if (event.key === 'Escape' && ! termsModal.hidden) toggleTerms(false); });
        document.querySelectorAll('[data-terms-lang]').forEach((tab) => {
            tab.addEventListener('click', () => {
                document.querySelectorAll('[data-terms-lang]').forEach((other) => other.classList.toggle('active', other === tab));
                document.querySelectorAll('[data-terms-pane]').forEach((pane) => { pane.hidden = pane.dataset.termsPane !== tab.dataset.termsLang; });
            });
        });
        acceptTerms.addEventListener('change', () => acceptTerms.classList.remove('is-invalid'));
        document.querySelector('[data-terms-accept]').addEventListener('click', () => {
            if (! acceptTerms.checked) {
                acceptTerms.classList.add('is-invalid');
                acceptTerms.focus();
                return;
            }
            toggleTerms(false);
            showMerchants(true);
        });
        merchantBack.addEventListener('click', (event) => { event.preventDefault(); showMerchants(false); });
        merchantList.addEventListener('change', syncNext);
        syncNext();
        if (location.hash === '#merchant-list') {
            showMerchants(true);
            window.addEventListener('load', () => setTimeout(() => window.scrollTo(0, 0)));
        }
    </script>
@endsection
