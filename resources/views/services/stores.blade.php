@extends('layouts.app', ['heading' => 'Select PhonePe Business Store', 'subheading' => 'Select the store that should receive payments and click on submit to proceed.'])
@section('back')
    @include('services.partials.back')
@endsection
@section('content')
    <section class="card connect-card">
        <form class="connect-inner" method="POST" action="{{ route('services.stores.select') }}">
            @csrf
            @php $found = false; @endphp
            <div class="connect-field">
                <label>PhonePe Store<span class="req">*</span></label>
                @foreach ($groups as $index => $store)
                    @if (is_int($index) && is_array($store))
                        @php $name = $store['userGroupNamespace']['groupValue'] ?? $store['groupName'] ?? $store['name'] ?? 'Store '.$index; @endphp
                        <label class="store-option">
                            <input type="radio" name="store" value="{{ $index }}" @checked((string) old('store') === (string) $index) required>
                            <img src="{{ asset('images/merchant/phonepe.png') }}" alt="">
                            <span>{{ $name }}</span>
                        </label>
                        @php $found = true; @endphp
                    @endif
                @endforeach
                @unless ($found)
                    <p class="muted">PhonePe did not return a store list. Start the connection again.</p>
                @endunless
            </div>
            <div class="connect-actions">
                @if ($found)
                    <button class="btn" type="submit">Submit</button>
                @endif
                <a class="btn outline" href="{{ route('services.index') }}#merchant-list">Back</a>
            </div>
        </form>
    </section>

    @include('services.partials.guide', ['provider' => 'phonepe', 'merchantName' => 'PhonePe Business'])
@endsection
