<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? ($heading ?? 'Paynorr') }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/panel.css') }}?v=7">
</head>
<body class="panel-body">
@php
    $isAdmin = auth()->user()->isAdmin();
    $groups = $isAdmin
        ? [
            [
                'label' => null,
                'items' => [
                    ['route' => 'dashboard', 'label' => 'Overview', 'match' => ['dashboard'], 'icon' => 'grid'],
                    ['route' => 'admin.agents', 'label' => 'Agents', 'match' => ['admin.agents'], 'icon' => 'users'],
                    ['route' => 'orders.index', 'label' => 'All orders', 'match' => ['orders.index', 'orders.show'], 'icon' => 'receipt'],
                ],
            ],
            [
                'label' => 'Reports',
                'items' => [
                    ['route' => 'payments.report', 'label' => 'Transection Report', 'match' => ['payments.report'], 'icon' => 'report'],
                    ['route' => 'payments.overview', 'label' => 'Transection Overview', 'match' => ['payments.overview'], 'icon' => 'chart'],
                ],
            ],
            [
                'label' => 'Account',
                'items' => [
                    ['route' => 'admin.payouts', 'label' => 'Payouts', 'match' => ['admin.payouts'], 'icon' => 'wallet'],
                    ['route' => 'support.index', 'label' => 'Support', 'match' => ['support.index', 'support.show'], 'icon' => 'support'],
                ],
            ],
            [
                'label' => 'Settings',
                'items' => [
                    ['route' => 'profile.edit', 'label' => 'Profile', 'match' => ['profile.edit'], 'icon' => 'settings'],
                ],
            ],
        ]
        : [
            [
                'label' => null,
                'items' => [
                    ['route' => 'dashboard', 'label' => 'Dashboard', 'match' => ['dashboard'], 'icon' => 'grid'],
                    ['route' => 'services.index', 'label' => 'Connect Merchant', 'match' => ['services.index', 'services.create', 'services.otp', 'services.stores'], 'icon' => 'link'],
                ],
            ],
            [
                'label' => 'Reports',
                'items' => [
                    ['route' => 'orders.index', 'label' => 'Transaction', 'match' => ['orders.index', 'orders.show'], 'icon' => 'receipt'],
                    ['route' => 'payments.report', 'label' => 'Payment Report', 'match' => ['payments.report'], 'icon' => 'report'],
                    ['route' => 'payments.overview', 'label' => 'Transection Overview', 'match' => ['payments.overview'], 'icon' => 'chart'],
                    ['route' => 'orders.links', 'label' => 'Payment links', 'match' => ['orders.links'], 'icon' => 'qr'],
                ],
            ],
            [
                'label' => 'Settings',
                'items' => [
                    ['route' => 'profile.edit', 'label' => 'Payment Settings', 'match' => ['profile.edit'], 'icon' => 'settings'],
                    ['route' => 'wallet.index', 'label' => 'Wallet', 'match' => ['wallet.index'], 'icon' => 'wallet'],
                    ['route' => 'support.index', 'label' => 'Support', 'match' => ['support.index', 'support.show'], 'icon' => 'support'],
                ],
            ],
            [
                'label' => 'API & Docs',
                'items' => [
                    ['route' => 'developers', 'label' => 'API Keys & Webhooks', 'match' => ['developers'], 'icon' => 'key'],
                ],
            ],
        ];
    $icons = [
        'grid' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="3" width="7" height="7" rx="1.4"/><rect x="14" y="3" width="7" height="7" rx="1.4"/><rect x="3" y="14" width="7" height="7" rx="1.4"/><rect x="14" y="14" width="7" height="7" rx="1.4"/></svg>',
        'link' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M10 13a5 5 0 0 0 7.07 0l1.41-1.41a5 5 0 0 0-7.07-7.07L10 5.93"/><path d="M14 11a5 5 0 0 0-7.07 0L5.52 12.4a5 5 0 0 0 7.07 7.07L14 18.07"/></svg>',
        'receipt' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M7 3h10v18l-2.2-1.4L12.6 21 10.4 19.6 8.2 21 7 19.6V3z"/><path d="M10 8h4M10 12h4M10 16h2"/></svg>',
        'report' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M4 19V5"/><path d="M4 19h16"/><path d="M8 15v-4"/><path d="M12 15V8"/><path d="M16 15v-6"/></svg>',
        'chart' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M4 19h16"/><path d="M7 16l3.5-5 3 3L18 8"/></svg>',
        'qr' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><path d="M14 14h3v3h-3zM20 14v3M14 20h3M20 20h.01"/></svg>',
        'wallet' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="6" width="18" height="13" rx="2"/><path d="M3 10h18"/><circle cx="16.5" cy="14.5" r="1"/></svg>',
        'support' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M5 12a7 7 0 0 1 14 0v5a2 2 0 0 1-2 2h-1v-7h3"/><path d="M5 12v5a2 2 0 0 0 2 2h1v-7H5"/><path d="M12 19v2"/></svg>',
        'settings' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.7 1.7 0 0 0 .3 1.8l.1.1a2 2 0 1 1-2.8 2.8l-.1-.1a1.7 1.7 0 0 0-1.8-.3 1.7 1.7 0 0 0-1 1.5V21a2 2 0 1 1-4 0v-.1a1.7 1.7 0 0 0-1-1.5 1.7 1.7 0 0 0-1.8.3l-.1.1a2 2 0 1 1-2.8-2.8l.1-.1a1.7 1.7 0 0 0 .3-1.8 1.7 1.7 0 0 0-1.5-1H3a2 2 0 1 1 0-4h.1a1.7 1.7 0 0 0 1.5-1 1.7 1.7 0 0 0-.3-1.8l-.1-.1a2 2 0 1 1 2.8-2.8l.1.1a1.7 1.7 0 0 0 1.8.3H9a1.7 1.7 0 0 0 1-1.5V3a2 2 0 1 1 4 0v.1a1.7 1.7 0 0 0 1 1.5 1.7 1.7 0 0 0 1.8-.3l.1-.1a2 2 0 1 1 2.8 2.8l-.1.1a1.7 1.7 0 0 0-.3 1.8V9c.3.6.9 1 1.5 1H21a2 2 0 1 1 0 4h-.1a1.7 1.7 0 0 0-1.5 1z"/></svg>',
        'key' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="8" cy="15" r="4"/><path d="M11.5 12.5 21 3"/><path d="M16 3h5v5"/></svg>',
        'users' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="9" cy="8" r="3"/><path d="M3.5 19a5.5 5.5 0 0 1 11 0"/><circle cx="17" cy="9" r="2.4"/><path d="M16 19a4.6 4.6 0 0 1 4.8-4.4"/></svg>',
    ];
    $initial = strtoupper(substr(auth()->user()->name ?: 'M', 0, 1));
@endphp
<div class="shell" id="panelShell">
    <div class="side-backdrop" data-close-side></div>
    <header class="navbar">
        <a class="nav-brand" href="{{ route('dashboard') }}">
            <span class="logo-mark">P</span>
            Paynorr
        </a>
        <button class="menu-btn" type="button" data-toggle-side aria-label="Open menu">
            <span></span><span></span><span></span>
        </button>
        <div class="nav-pills">
            <a class="pill" href="{{ url('/#how') }}">How to Work</a>
            <a class="pill" href="{{ route('support.index') }}">Customer Care</a>
        </div>
        <div class="nav-user" data-user-menu>
            <button class="avatar-btn" type="button" data-user-toggle aria-label="Account menu">{{ $initial }}</button>
            <div class="user-drop">
                <div class="user-drop-meta">
                    <strong>{{ auth()->user()->name }}</strong>
                    <span>{{ $isAdmin ? 'Admin' : 'Merchant' }} · {{ auth()->user()->mobile }}</span>
                </div>
                <a href="{{ route('profile.edit') }}">{{ $isAdmin ? 'Profile' : 'Payment Settings' }}</a>
                <form method="POST" action="{{ route('logout') }}">@csrf<button type="submit">Sign out</button></form>
            </div>
        </div>
    </header>
    <aside class="side" id="panelSide">
        <nav class="side-nav">
            @foreach ($groups as $group)
                @if ($group['label'])
                    <div class="nav-label">{{ $group['label'] }}</div>
                @endif
                @foreach ($group['items'] as $item)
                    <a href="{{ route($item['route']) }}" @class(['active' => request()->routeIs($item['match'])])>
                        <span class="nav-ico">{!! $icons[$item['icon']] !!}</span>
                        <span>{{ $item['label'] }}</span>
                    </a>
                @endforeach
            @endforeach
        </nav>
    </aside>
    <div class="workspace">
        <main class="main">
            <div class="page-head">
                <div>
                    <h1>{{ $heading ?? '' }}</h1>
                    @isset($subheading)
                        <p class="page-sub">{{ $subheading }}</p>
                    @endisset
                </div>
                @yield('actions')
            </div>
            @include('partials.alerts')
            @yield('content')
        </main>
        <footer class="panel-footer">© Paynorr {{ date('Y') }}, All Rights Reserved.</footer>
    </div>
</div>
<script src="{{ asset('js/panel.js') }}?v=3"></script>
@stack('scripts')
</body>
</html>
