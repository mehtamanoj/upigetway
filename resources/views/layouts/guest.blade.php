<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? 'Paynorr' }}</title>
    <link rel="stylesheet" href="{{ asset('css/panel.css') }}">
</head>
<body>
    <main class="guest">
        <section class="card">
            <p class="brand" style="color: var(--ink); padding: 0 0 8px;">Paynorr</p>
            @include('partials.alerts')
            @yield('content')
        </section>
    </main>
</body>
</html>
