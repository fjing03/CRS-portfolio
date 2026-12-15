{{--
    The site footer: one quiet centered strip with the project name, version, owner,
    demo notice, and contact. No logic beyond the version constant and the optional
    `fixed` switch, and colours from theme tokens only.

    Included from the layouts, never from a page:
      layouts/ui-template    in normal flow
      layouts/login-template with `fixed` set

    The version is named here and nowhere else.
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
