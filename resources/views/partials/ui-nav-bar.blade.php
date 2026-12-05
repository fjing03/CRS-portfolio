@php
    // Wave 3a (wire-existing-backend): real identity + role-aware nav.
    // Whitelists per frozen design §2 — keys match route `nav` values so
    // activeNav highlighting works; colliding keys (my-timetable,
    // replacement-history) are disambiguated by role-specific hrefs.
    $user = auth()->user();
    $roleItems = null;
    if ($user) {
        $isStudent = $user->isStudent();
        $isPl = ($user->lecturer?->is_pl ?? false);
        $roleItems = $isStudent ? [
            ['key'=>'my-timetable','label'=>'My Timetable','href'=>'/student-my-timetable-ui'],
            ['key'=>'replacement-history','label'=>'Class Replacements','href'=>'/student-class-replacements'],
        ] : array_values(array_filter([
            ['key'=>'my-timetable','label'=>'My Timetable','href'=>'/my-timetable-ui'],
            ['key'=>'cohort-timetables','label'=>'Student Timetable','href'=>'/student-timetable'],
            ['key'=>'venue-timetable','label'=>'Venue Timetable','href'=>'/venue-timetable-ui'],
            ['key'=>'replacement-arrangement','label'=>'My Replacements','href'=>'/my-replacements'],
            $isPl ? ['key'=>'request-approval','label'=>'Request Approval','href'=>'/request-approval-ui','badge'=>true] : null,
        ]));
        $pendingNavCount = !$isStudent && $isPl
            ? \App\Models\ReplacementRequest::query()->where('status', 'pending')->count() : null;
    }
    $items = $navItems ?? $roleItems ?? [];
    $environmentLabel = config('app.environment_label');
    // The local dev and manual testing servers share this checkout and .env.
    if ($environmentLabel === null && app()->environment('local') && config('database.default') === 'pgsql') {
        $environmentLabel = match (config('database.connections.pgsql.database')) {
            'crs_portfolio_testing' => 'Testing',
            'crs_portfolio_fresh' => 'Developing',
            default => null,
        };
    }
    $identity = $user ? [
        'name'     => $user->displayName(),
        'id'       => $user->loginId(),
        'initials' => $user->initials(),
        'role'     => $user->isStudent() ? 'Student' : (($user->lecturer?->is_pl ?? false) ? 'Lecturer (PL)' : 'Lecturer'),
    ] : null;
@endphp

<div class="top-bar">
    <div class="top-logo" onclick="navigateHome()">
        <img src="/images/portfolio-wordmark.svg" alt="Class Replacement System">
        @if (in_array($environmentLabel, ['Testing', 'Viva', 'Developing'], true))
            <span class="top-logo-context">For {{ $environmentLabel }}</span>
        @endif
    </div>

    <div class="nav-items">
        @foreach ($items as $it)
        <a class="nav-item {{ $activeNav === $it['key'] ? 'active' : '' }}" href="{{ $it['href'] }}">{{ $it['label'] }}@if($it['badge'] ?? false)<span class="nav-badge" id="navPendingBadge" style="{{ $pendingNavCount ? 'display:inline-block' : 'display:none' }}">{{ $pendingNavCount ?? '' }}</span>@endif</a>{!! $it['badge'] ?? false ? (isset($pendingNavCount) ? '<script>window.PENDING_NAV_COUNT = ' . ($pendingNavCount !== null ? $pendingNavCount : "null") . ';</script>' : '') : '' !!}
        @endforeach
    </div>

    <div class="top-right">
        <button class="theme-toggle" onclick="toggleTheme()" aria-label="Toggle theme" data-tip="Switch between light &amp; dark mode" data-tip-pos="left">
            <svg id="theme-icon" xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/>
            </svg>
        </button>

        {{-- SDD notifications-real-bridge: the bell + the unread-TOTAL badge
             are the bell VARIANT of the island (wire:poll.10s.visible — the
             badge updates itself, no page refresh; the poll pauses only when
             this island is off the viewport, which keeps the bell alive). --}}
        @livewire(NavNotifications::class, ['island' => 'bell'], key('notif-bell'))

        <div class="user-panel" id="userPanel">
            <div class="user-profile">
                <div class="user-avatar">{{ $identity['initials'] ?? '' }}</div>
                <div class="user-info">
                    <span class="user-name">{{ $identity['name'] ?? '' }}</span>
                    <span class="user-id">{{ $identity['id'] ?? '' }}</span>
                    <span class="user-role">{{ $identity['role'] ?? '' }}</span>
                </div>
            </div>

            <button class="logout-btn" onclick="document.getElementById('logout-form').submit()" aria-label="Logout">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/>
                    <polyline points="16 17 21 12 16 7"/>
                    <line x1="21" y1="12" x2="9" y2="12"/>
                </svg>
            </button>
        </div>

        <button class="nav-hamburger" id="navHamburger" aria-label="Open navigation menu">
            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <line x1="3" y1="6" x2="21" y2="6"/>
                <line x1="3" y1="12" x2="21" y2="12"/>
                <line x1="3" y1="18" x2="21" y2="18"/>
            </svg>
        </button>
    </div>
</div>

<div class="nav-drawer-overlay" id="navDrawerOverlay"></div>

<div class="nav-drawer" id="navDrawer">
    <div class="nav-drawer-header">
        <span class="nav-drawer-title">Navigation</span>
        <button class="nav-drawer-close" id="navDrawerClose" aria-label="Close navigation menu">
            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <line x1="18" y1="6" x2="6" y2="18"/>
                <line x1="6" y1="6" x2="18" y2="18"/>
            </svg>
        </button>
    </div>
    <div class="nav-drawer-items">
        @foreach ($items as $it)
        <a class="nav-drawer-item {{ $activeNav === $it['key'] ? 'active' : '' }}" href="{{ $it['href'] }}">{{ $it['label'] }}</a>
        @endforeach
    </div>
    <div class="nav-drawer-user">
        <div class="nav-drawer-user-info">
            <div class="nav-drawer-user-avatar">{{ $identity['initials'] ?? '' }}</div>
            <div class="nav-drawer-user-details">
                <span class="nav-drawer-user-name">{{ $identity['name'] ?? '' }}</span>
                <span class="nav-drawer-user-id">{{ $identity['id'] ?? '' }}</span>
                <span class="nav-drawer-user-role">{{ $identity['role'] ?? '' }}</span>
            </div>
        </div>
        <button class="nav-drawer-logout" onclick="document.getElementById('logout-form').submit()" aria-label="Logout">
            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/>
                <polyline points="16 17 21 12 16 7"/>
                <line x1="21" y1="12" x2="9" y2="12"/>
            </svg>
            Logout
        </button>
    </div>
</div>

{{-- Notifications panel — self-contained (overlay + dialog only) --}}
{{-- notif-unified-feed (2026-10-29, superseding D2's AD-2 tab law): the panel
     shows the ONE recipient-wide feed on every page — the same rows, order
     and badge everywhere. The layout's camel $pageKey is still passed for
     mount compatibility but no longer selects a category. (The kebab
     $activeNav — the NAV-highlight key — is also no longer consulted.) --}}
@include('partials.ui-notifications-panel', ['pageKey' => $pageKey ?? $activeNav ?? ''])

{{-- ─── Session warning: color the user-panel pill based on session age ───
    MOCK: authStart simulates a login timestamp 25 seconds ago so you see
    red → tertiary → primary transition live without waiting.

    BACKEND WIRE LATER:
    Replace the authStart line with the real session-start value, e.g.:
        const authStart = {{ $authStartedAt }};   // Unix ms from backend
    and remove the mock offset.
--}}
<script>
document.addEventListener('DOMContentLoaded', function() {
    // MOCK: pretend the user logged in 25 seconds ago
    var authStart = Date.now() - (25 * 1000);

    var panel = document.getElementById('userPanel');
    if (!panel) return;

    function updateSessionColor() {
        var elapsed = (Date.now() - authStart) / 1000;
        panel.classList.remove('session-critical', 'session-warning');
        if (elapsed < 30) {
            panel.classList.add('session-critical');       // < 30s   → error-container (red)
        } else if (elapsed < 120) {
            panel.classList.add('session-warning');        // < 2 min → tertiary-container
        }
        // >= 2 min → no extra class, base .user-panel = primary-container
    }

    updateSessionColor();
    setInterval(updateSessionColor, 30000);
});
</script>

<form id="logout-form" method="POST" action="{{ route('logout') }}" style="display:none;">
    @csrf
</form>
