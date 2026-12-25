<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? 'Paynorr' }}</title>
    <link rel="stylesheet" href="{{ asset('css/panel.css') }}">
</head>
<body>
@php
    $nav = auth()->user()->isAdmin()
        ? [
            'dashboard' => 'Overview',
            'admin.agents' => 'Agents',
            'orders.index' => 'All orders',
            'payments.report' => 'Transection Report',
            'payments.overview' => 'Transection Overview',
            'admin.payouts' => 'Payouts',
            'support.index' => 'Support',
            'profile.edit' => 'Profile',
        ]
        : [
            'dashboard' => 'Dashboard',
            'orders.index' => 'History',
            'payments.report' => 'Transection Report',
            'payments.overview' => 'Transection Overview',
            'orders.links' => 'Payment links',
            'services.index' => 'Connect Merchant',
            'wallet.index' => 'Wallet',
            'support.index' => 'Support',
            'developers' => 'Developers',
            'profile.edit' => 'Profile',
        ];
@endphp
<div class="shell">
    <aside class="side">
        <div class="brand">Paynorr</div>
        @foreach ($nav as $route => $label)
            <a href="{{ route($route) }}" @class(['active' => request()->routeIs($route)])>{{ $label }}</a>
        @endforeach
    </aside>
    <main class="main">
        <div class="top">
            <div>
                <h1>{{ $heading ?? '' }}</h1>
                <div class="muted">{{ auth()->user()->name }} · {{ auth()->user()->mobile }} · {{ auth()->user()->isAdmin() ? 'Admin' : 'Merchant' }}</div>
            </div>
            <form method="POST" action="{{ route('logout') }}">@csrf<button class="btn secondary">Sign out</button></form>
        </div>
        @include('partials.alerts')
        @yield('content')
    </main>
</div>
@stack('scripts')
</body>
</html>
