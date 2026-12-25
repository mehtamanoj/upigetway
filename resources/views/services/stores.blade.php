@extends('layouts.app', ['heading' => 'Choose a PhonePe store', 'subheading' => 'Select the store that should receive dynamic QR payments.'])
@section('content')
    <section class="card" style="max-width: 640px;">
        <form method="POST" action="{{ route('services.stores.select') }}">
            @csrf
            @php $found = false; @endphp
            @foreach ($groups as $index => $store)
                @if (is_int($index) && is_array($store))
                    @php $found = true; $name = $store['userGroupNamespace']['groupValue'] ?? $store['groupName'] ?? $store['name'] ?? 'Store '.$index; @endphp
                    <label><input type="radio" name="store" value="{{ $index }}" required> {{ $name }}</label>
                @endif
            @endforeach
            @unless ($found)
                <p class="muted">PhonePe did not return a store list. Start the connection again.</p>
            @endunless
            @if ($found)
                <button class="btn" style="margin-top: 16px;">Save store</button>
            @endif
        </form>
    </section>
@endsection
