{{--
    THE system-wide footer (SDD ui-footer-global, frozen 2026-11-01).
    ONE quiet centered strip — identity ① · version ② · owner ③ · demo notice ④
    · contact ⑤. Absolutely no logic beyond the version constant and the
    optional `fixed` switch; colors are theme.css tokens only (§10.0).

    Wired from the LAYOUTS, never per page (decision 9):
      layouts/ui-template   → @include('partials.ui-footer')            (in flow)
      layouts/login-template → @include('partials.ui-footer', ['fixed' => true])

    Single-writer law: `$version` is named HERE and nowhere else in the repo.
--}}
@php
    $version = 'v1.0';
    $fixed = $fixed ?? false;
@endphp
<footer class="ui-footer{{ $fixed ? ' ui-footer--fixed' : '' }}" role="contentinfo">
    <span class="ui-footer-brand">TAR UMT Class Replacement System</span>
    <span class="ui-footer-chip">{{ $version }}</span>
    <span class="ui-footer-owner">© 2026 Poong Foo Jing · Bachelor in Information Technology (Honours) (Software Systems Development) · TAR UMT Sabah (RSD)</span>
    <span class="ui-footer-note">Demo dataset — all names &amp; schedules simulated</span>
    <a
        class="ui-footer-link"
        href="mailto:developer@example.test"
        aria-label="Email the developer at developer@example.test"
        title="developer@example.test"
    >
        <flux:icon.mail class="ui-footer-icon" />
        <span>developer@example.test</span>
    </a>
</footer>
