<!DOCTYPE html>
<html lang="@yield('lang', 'en')">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>@yield('title', 'Darta & Chalani System')</title>

<!-- Centralised fonts: Plus Jakarta Sans (English UI), Kalimati (Nepali), JetBrains Mono (codes/dates) -->
<link href="{{ asset('vendor/fonts/fonts.css') }}" rel="stylesheet">

<!-- Centralised theme (design tokens + shared components) -->
<link href="{{ asset('css/theme.css') }}" rel="stylesheet">

<style>
* { margin: 0; padding: 0; }
body { padding-top: 105px; }

.dc-pending-blink {
    position: absolute;
    top: -12px;
    left: 50%;
    transform: translateX(-50%);
    background: #dc2626;
    color: #fff;
    font-size: 10px;
    font-weight: 700;
    letter-spacing: .04em;
    padding: 3px 9px;
    border-radius: 5px;
    white-space: nowrap;
    box-shadow: 0 2px 8px rgba(0,0,0,.35);
    animation: dc-pending-blink 1s steps(1) infinite;
    pointer-events: none;
    z-index: 10;
}

@keyframes dc-pending-blink {
    50% { opacity: 0; }
}

.dc-welcome-link { text-decoration: none; padding: 4px 10px 4px 4px; border-radius: 999px; transition: background .15s; }
.dc-welcome-link:hover, .dc-welcome-link.active { background: var(--line-soft); }
.dc-welcome-link:hover .uname { text-decoration: underline; }
</style>
@stack('styles')
</head>
<body>

<div class="dc-header">

    <a href="{{ route('dashboard') }}" class="dc-brand">
        <img src="{{ asset('sebon_logo.png') }}" alt="SEBON Logo">
        <div class="dc-brand-text">
            <span class="main-title">DARTA &amp; CHALANI SYSTEM</span>
            <span class="sub-title">Securities Board of Nepal (SEBON)</span>
        </div>
    </a>

    <div class="dc-header-right">
        <a href="{{ route('profile.index') }}" title="My Profile"
           class="dc-welcome dc-welcome-link {{ request()->routeIs('profile.*') ? 'active' : '' }}">
            <div class="avatar">{{ strtoupper(substr(auth()->user()->username ?? 'U', 0, 1)) }}</div>
            <span>Welcome :<span class="uname">{{ auth()->user()->username ?? 'User' }}</span></span>
        </a>
        <form method="POST" action="{{ route('logout') }}" style="margin:0;">
            @csrf
            <button class="dc-logout-btn" type="submit">
                <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24"
                     fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/>
                    <polyline points="16 17 21 12 16 7"/>
                    <line x1="21" y1="12" x2="9" y2="12"/>
                </svg>
                Logout
            </button>
        </form>
    </div>

</div>

<div class="dc-navbar">

    <a href="{{ route('dashboard') }}" class="{{ request()->routeIs('dashboard') ? 'active' : '' }}">DASHBOARD</a>
    <a href="{{ route('darta.index') }}" class="{{ request()->routeIs('darta.index') ? 'active' : '' }}"><span class="nep">दर्ता</span>&nbsp;MODULE</a>
    <a href="{{ route('offices.index') }}" class="{{ request()->routeIs('offices.index') ? 'active' : '' }}">OFFICE LIST</a>
    <a href="{{ route('chalani.index') }}" class="{{ request()->routeIs('chalani.index') ? 'active' : '' }}" style="position: relative;">
        @if(($pendingChalaniCount ?? 0) > 0)
            <span class="dc-pending-blink">Pending</span>
        @endif
        <span class="nep">चलानी</span>&nbsp;MODULE
    </a>

    @if(auth()->check() && auth()->user()->isSuperAdmin())
        <a href="{{ route('chalani-edit.index') }}" class="{{ request()->routeIs('chalani-edit.*') ? 'active' : '' }}">EDIT <span class="nep">चलानी</span></a>
    @endif

    <a href="{{ route('fiscal-years.index') }}" class="{{ request()->routeIs('fiscal-years.index') ? 'active' : '' }}">FY MASTER</a>

    <div class="dc-dropdown">
        <span class="dc-dropdown-trigger">
            REPORT <span class="arrow">▼</span>
        </span>
        <div class="dc-dropdown-menu">
            <a href="{{ route('darta.report') }}">📋 Darta Report</a>
            <a href="{{ route('chalani.report') }}">📋 Chalani Report</a>
        </div>
    </div>

</div>

@yield('content')

@stack('scripts')
</body>
</html>
