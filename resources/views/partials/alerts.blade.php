@if (session('success'))
    <div class="flash">{{ session('success') }}</div>
@endif
@if (session('payment_url'))
    <div class="flash">Payment link: <a href="{{ session('payment_url') }}">{{ session('payment_url') }}</a></div>
@endif
@if ($errors->any())
    <div class="errors">
        @foreach ($errors->all() as $error)
            <div>{{ $error }}</div>
        @endforeach
    </div>
@endif
