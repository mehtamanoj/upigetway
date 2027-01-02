<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? ($heading ?? 'Upistore') }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/panel.css') }}?v=93">
</head>
<body class="panel-body{{ request()->routeIs('dashboard') ? ' dash-page' : '' }}{{ request()->routeIs('developers') ? ' cred-page' : '' }}{{ request()->routeIs('support.*') ? ' support-page' : '' }}{{ request()->routeIs('services.*') ? ' merchant-page' : '' }}{{ request()->routeIs('payments.report') ? ' pay-report-page' : '' }}{{ request()->routeIs('account.edit') ? ' account-page' : '' }}{{ request()->routeIs('profile.edit') && ! auth()->user()->isAdmin() ? ' settings-page' : '' }}">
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
                    ['route' => 'payments.report', 'label' => 'Transaction Report', 'match' => ['payments.report'], 'icon' => 'report'],
                    ['route' => 'payments.overview', 'label' => 'Transaction Overview', 'match' => ['payments.overview'], 'icon' => 'chart'],
                ],
            ],
            [
                'label' => 'Account',
                'items' => [
                    ['route' => 'admin.plans', 'label' => 'Plans', 'match' => ['admin.plans'], 'icon' => 'cart'],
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
                    ['route' => 'services.index', 'label' => 'Connect Merchant', 'match' => ['services.index', 'services.create', 'services.otp', 'services.stores'], 'icon' => 'store'],
                    ['route' => 'services.multi', 'label' => 'Multi Merchant', 'match' => ['services.multi'], 'icon' => 'buildings'],
                ],
            ],
            [
                'label' => 'Reports',
                'items' => [
                    ['route' => 'orders.index', 'label' => 'Transaction', 'match' => ['orders.index', 'orders.show'], 'icon' => 'receipt'],
                    ['route' => 'payments.overview', 'label' => 'Transaction Overview', 'match' => ['payments.overview'], 'icon' => 'chart'],
                    ['route' => 'orders.links', 'label' => 'Payment Links', 'match' => ['orders.links'], 'icon' => 'qr'],
                ],
            ],
            [
                'label' => 'Plans',
                'items' => [
                    ['route' => 'plans.index', 'label' => 'Buy Plan', 'match' => ['plans.index'], 'icon' => 'cart'],
                    ['route' => 'plans.subscription', 'label' => 'Active Subscription', 'match' => ['plans.subscription'], 'icon' => 'toggle'],
                    ['route' => 'payments.report', 'label' => 'Payment Report', 'match' => ['payments.report'], 'icon' => 'report'],
                    ['route' => 'wallet.index', 'label' => 'Wallet', 'match' => ['wallet.index'], 'icon' => 'wallet'],
                ],
            ],
            [
                'label' => 'Settings',
                'items' => [
                    ['route' => 'profile.edit', 'label' => 'Payment Settings', 'match' => ['profile.edit'], 'icon' => 'settings'],
                ],
            ],
            [
                'label' => 'Alerts',
                'items' => [
                    ['route' => 'support.index', 'label' => 'Support', 'match' => ['support.index', 'support.show'], 'icon' => 'bell'],
                ],
            ],
            [
                'label' => 'API & Docs',
                'items' => [
                    ['route' => 'developers', 'label' => 'API Keys & Webhooks', 'match' => ['developers'], 'icon' => 'key'],
                    ['route' => 'developers', 'label' => 'API Documentation', 'match' => [], 'icon' => 'book', 'hash' => 'api-docs'],
                ],
            ],
        ];
    $tabler = 'viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"';
    $icons = [
        'grid' => '<svg '.$tabler.'><path stroke="none" d="M0 0h24v24H0z" fill="none"/><rect x="4" y="4" width="6" height="5" rx="2"/><rect x="4" y="13" width="6" height="7" rx="2"/><rect x="14" y="4" width="6" height="7" rx="2"/><rect x="14" y="15" width="6" height="5" rx="2"/></svg>',
        'store' => '<svg '.$tabler.'><path stroke="none" d="M0 0h24v24H0z" fill="none"/><line x1="3" y1="21" x2="21" y2="21"/><path d="M3 7v1a3 3 0 0 0 6 0v-1m0 1a3 3 0 0 0 6 0v-1m0 1a3 3 0 0 0 6 0v-1h-18l2 -4h14l2 4"/><line x1="5" y1="21" x2="5" y2="10.85"/><line x1="19" y1="21" x2="19" y2="10.85"/><path d="M9 21v-4a2 2 0 0 1 2 -2h2a2 2 0 0 1 2 2v4"/></svg>',
        'buildings' => '<svg '.$tabler.'><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M4 21v-15c0 -1 1 -2 2 -2h5c1 0 2 1 2 2v15"/><path d="M16 8h2c1 0 2 1 2 2v11"/><path d="M3 21h18"/><path d="M10 12v0"/><path d="M10 16v0"/><path d="M10 8v0"/><path d="M7 12v0"/><path d="M7 16v0"/><path d="M7 8v0"/><path d="M17 12v0"/><path d="M17 16v0"/></svg>',
        'receipt' => '<svg '.$tabler.'><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M12 20h-6a2 2 0 0 1 -2 -2v-12a2 2 0 0 1 2 -2h6"/><path d="M18 14v7"/><path d="M18 3v7"/><path d="M15 18l3 3l3 -3"/><path d="M15 6l3 -3l3 3"/></svg>',
        'report' => '<svg '.$tabler.'><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M14 3v4a1 1 0 0 0 1 1h4"/><path d="M17 21h-10a2 2 0 0 1 -2 -2v-14a2 2 0 0 1 2 -2h7l5 5v11a2 2 0 0 1 -2 2z"/><line x1="9" y1="7" x2="10" y2="7"/><line x1="9" y1="13" x2="15" y2="13"/><line x1="13" y1="17" x2="15" y2="17"/></svg>',
        'chart' => '<svg '.$tabler.'><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M4 19l16 0"/><path d="M4 15l4 -6l4 2l4 -5l4 4"/></svg>',
        'qr' => '<svg '.$tabler.'><path stroke="none" d="M0 0h24v24H0z" fill="none"/><rect x="4" y="4" width="6" height="6" rx="1"/><rect x="14" y="4" width="6" height="6" rx="1"/><rect x="4" y="14" width="6" height="6" rx="1"/><path d="M14 14h3v3h-3z"/><path d="M20 14v.01"/><path d="M14 20v.01"/><path d="M17 17v3"/><path d="M20 17v3"/></svg>',
        'wallet' => '<svg '.$tabler.'><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M17 8v-3a1 1 0 0 0 -1 -1h-10a2 2 0 0 0 0 4h12a1 1 0 0 1 1 1v3m0 4v3a1 1 0 0 1 -1 1h-12a2 2 0 0 1 -2 -2v-12"/><path d="M20 12v4h-4a2 2 0 0 1 0 -4h4"/></svg>',
        'cart' => '<svg '.$tabler.'><path stroke="none" d="M0 0h24v24H0z" fill="none"/><circle cx="6" cy="19" r="2"/><circle cx="17" cy="19" r="2"/><path d="M17 17h-11v-14h-2"/><path d="M6 5l14 1l-1 7h-13"/></svg>',
        'toggle' => '<svg '.$tabler.'><path stroke="none" d="M0 0h24v24H0z" fill="none"/><circle cx="16" cy="12" r="2"/><rect x="2" y="6" width="20" height="12" rx="6"/></svg>',
        'support' => '<svg '.$tabler.'><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M4 14v-3a8 8 0 1 1 16 0v3"/><path d="M18 19c0 1.657 -2.686 3 -6 3"/><path d="M4 14a2 2 0 0 1 2 -2h1a2 2 0 0 1 2 2v3a2 2 0 0 1 -2 2h-1a2 2 0 0 1 -2 -2v-3z"/><path d="M15 14a2 2 0 0 1 2 -2h1a2 2 0 0 1 2 2v3a2 2 0 0 1 -2 2h-1a2 2 0 0 1 -2 -2v-3z"/></svg>',
        'bell' => '<svg '.$tabler.'><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M10 5a2 2 0 1 1 4 0a7 7 0 0 1 4 6v3a4 4 0 0 0 2 3h-16a4 4 0 0 0 2 -3v-3a7 7 0 0 1 4 -6"/><path d="M9 17v1a3 3 0 0 0 6 0v-1"/></svg>',
        'settings' => '<svg '.$tabler.'><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M10.325 4.317c.426 -1.756 2.924 -1.756 3.35 0a1.724 1.724 0 0 0 2.573 1.066c1.543 -.94 3.31 .826 2.37 2.37a1.724 1.724 0 0 0 1.065 2.572c1.756 .426 1.756 2.924 0 3.35a1.724 1.724 0 0 0 -1.066 2.573c.94 1.543 -.826 3.31 -2.37 2.37a1.724 1.724 0 0 0 -2.572 1.065c-.426 1.756 -2.924 1.756 -3.35 0a1.724 1.724 0 0 0 -2.573 -1.066c-1.543 .94 -3.31 -.826 -2.37 -2.37a1.724 1.724 0 0 0 -1.065 -2.572c-1.756 -.426 -1.756 -2.924 0 -3.35a1.724 1.724 0 0 0 1.066 -2.573c-.94 -1.543 .826 -3.31 2.37 -2.37c1 .608 2.296 .07 2.572 -1.065z"/><circle cx="12" cy="12" r="3"/></svg>',
        'key' => '<svg '.$tabler.'><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M8 9l3 3l-3 3"/><line x1="13" y1="15" x2="16" y2="15"/><rect x="3" y="4" width="18" height="16" rx="2"/></svg>',
        'book' => '<svg '.$tabler.'><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M10 12h-1v5h1"/><path d="M14 12h1v5h-1"/><path d="M14 3v4a1 1 0 0 0 1 1h4"/><path d="M17 21h-10a2 2 0 0 1 -2 -2v-14a2 2 0 0 1 2 -2h7l5 5v11a2 2 0 0 1 -2 2z"/></svg>',
        'users' => '<svg '.$tabler.'><path stroke="none" d="M0 0h24v24H0z" fill="none"/><circle cx="9" cy="7" r="4"/><path d="M3 21v-2a4 4 0 0 1 4 -4h4a4 4 0 0 1 4 4v2"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/><path d="M21 21v-2a4 4 0 0 0 -3 -3.85"/></svg>',
    ];
    $initial = strtoupper(substr(auth()->user()->name ?: 'M', 0, 1));
    $planLabel = auth()->user()->headerPlanLabel();
@endphp
<div class="shell" id="panelShell">
    <div class="side-backdrop" data-close-side></div>
    <aside class="side" id="panelSide">
        <div class="menu-header">
            <a class="nav-brand" href="{{ route('dashboard') }}">
                <img class="logo-icon" src="{{ asset('images/upi-store-mark.svg') }}" alt="">
                Upistore
            </a>
        </div>
        <nav class="side-nav">
            @foreach ($groups as $group)
                @if ($group['label'])
                    <div class="nav-label">{{ $group['label'] }}</div>
                @endif
                @foreach ($group['items'] as $item)
                    <a href="{{ route($item['route']) }}{{ isset($item['hash']) ? '#'.$item['hash'] : '' }}" @class(['active' => !empty($item['match']) && request()->routeIs($item['match'])])>
                        <span class="nav-ico">{!! $icons[$item['icon']] !!}</span>
                        <span>{{ $item['label'] }}</span>
                    </a>
                @endforeach
            @endforeach
        </nav>
    </aside>
    <header class="navbar">
        <div class="nav-start">
            <button class="menu-btn" type="button" data-toggle-side aria-label="Open menu">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="17" y1="10" x2="3" y2="10"/><line x1="21" y1="6" x2="3" y2="6"/><line x1="21" y1="14" x2="3" y2="14"/><line x1="17" y1="18" x2="3" y2="18"/></svg>
            </button>
        </div>
        <div class="nav-end">
            <a class="nav-badge" href="{{ route('support.index') }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"/></svg>
                <span>Customer Care</span>
            </a>
            <span class="nav-badge">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="8" r="7"/><polyline points="8.21 13.89 7 23 12 20 17 23 15.79 13.88"/></svg>
                <span>{{ $planLabel }}</span>
            </span>
            <div class="nav-user" data-user-menu>
                <button class="avatar-btn" type="button" data-user-toggle aria-label="Account menu">{{ $initial }}</button>
                <div class="user-drop">
                    <div class="user-drop-meta">
                        <span class="user-drop-avatar">{{ $initial }}</span>
                        <div class="user-drop-info">
                            <strong>{{ auth()->user()->name }}</strong>
                            <span>{{ auth()->user()->email }}</span>
                            <form method="POST" action="{{ route('logout') }}">@csrf<button type="submit">Sign Out</button></form>
                        </div>
                    </div>
                    <div class="user-drop-divider"></div>
                    <a class="user-drop-item" href="{{ route($isAdmin ? 'profile.edit' : 'account.edit') }}">Profile</a>
                    <a class="user-drop-item" href="{{ route('support.index') }}">Help &amp; Support</a>
                </div>
            </div>
        </div>
    </header>
    <div class="workspace">
        <main class="main">
            <div class="page-head">
                <div>
                    @yield('back')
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
        <footer class="panel-footer">
            <span>© Upistore {{ date('Y') }}, All Rights Reserved.</span>
            <span class="panel-legal"><a href="{{ url('/') }}">Privacy Policy</a><a href="{{ url('/') }}">T&amp;C</a></span>
        </footer>
    </div>
</div>
@if ($isAdmin || ! auth()->user()->profile_pending)
    @php $supportWhatsapp = preg_replace('/\D+/', '', (string) config('services.support.whatsapp')); @endphp
    <a class="whatsapp-fab" href="https://wa.me/{{ $supportWhatsapp }}" target="_blank" rel="noopener noreferrer" aria-label="WhatsApp" title="WhatsApp">
        <svg viewBox="0 0 32 32" aria-hidden="true"><path fill="currentColor" d="M16.02 3C9.4 3 4 8.28 4 14.78c0 2.07.55 4.08 1.6 5.84L4 29l8.58-1.57a12.3 12.3 0 0 0 3.44.5h.01c6.62 0 12.01-5.28 12.01-11.78C28.04 8.28 22.64 3 16.02 3zm0 22.86h-.01c-1.1 0-2.18-.3-3.12-.85l-.22-.13-5.03.93.94-4.8-.14-.23a9.66 9.66 0 0 1-1.52-5.2c0-5.38 4.47-9.76 9.97-9.76 5.49 0 9.96 4.38 9.96 9.76 0 5.39-4.47 9.76-9.83 9.76zm5.46-7.32c-.3-.15-1.76-.87-2.03-.97-.27-.1-.47-.15-.67.15-.2.3-.77.97-.94 1.16-.17.2-.35.22-.64.07-.3-.15-1.26-.46-2.4-1.47-.88-.78-1.48-1.75-1.65-2.05-.17-.3-.02-.46.13-.61.13-.13.3-.35.45-.52.15-.17.2-.3.3-.5.1-.2.05-.37-.03-.52-.07-.15-.67-1.6-.91-2.19-.24-.58-.49-.5-.67-.51h-.57c-.2 0-.52.07-.79.37-.27.3-1.04 1.01-1.04 2.47s1.06 2.86 1.21 3.06c.15.2 2.09 3.19 5.07 4.47.71.3 1.26.48 1.69.62.71.22 1.36.19 1.87.12.57-.08 1.76-.72 2.01-1.41.25-.7.25-1.29.17-1.42-.07-.12-.27-.2-.57-.35z"/></svg>
    </a>
@endif
<script src="{{ asset('js/panel.js') }}?v=19"></script>
@stack('scripts')
</body>
</html>
