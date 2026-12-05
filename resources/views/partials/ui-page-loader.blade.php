<div class="ui-page-loader" role="status" hidden>
    <span class="ui-page-loader__ring" aria-hidden="true"></span>
    <span>{{ __('Loading…') }}</span>
</div>
<script>
    (() => {
        const loader = document.currentScript.previousElementSibling;

        // Livewire can execute this script again after swapping a page's body.
        // Only a fresh document parse may arm the loader.
        if (document.readyState !== 'loading') {
            loader.remove();
            return;
        }

        function dismiss() {
            clearTimeout(showTimer);
            clearTimeout(escapeTimer);
            document.removeEventListener('DOMContentLoaded', dismiss);
            document.removeEventListener('focusin', dismiss);
            window.removeEventListener('pagehide', dismiss);
            loader.remove();
        }

        const showTimer = setTimeout(() => { loader.hidden = false; }, 150);
        const escapeTimer = setTimeout(dismiss, 10000);
        document.addEventListener('DOMContentLoaded', dismiss);
        document.addEventListener('focusin', dismiss);
        window.addEventListener('pagehide', dismiss);
    })();
</script>
