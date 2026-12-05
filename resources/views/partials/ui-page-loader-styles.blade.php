{{-- Critical styles: the loader must not fetch another stylesheet or image. --}}
<style>
    .ui-page-loader {
        position: fixed;
        inset: 0;
        z-index: 10000;
        display: grid;
        place-content: center;
        justify-items: center;
        gap: 16px;
        color-scheme: light dark;
        background: var(--color-bg, Canvas);
        color: var(--color-on-bg, CanvasText);
        font-size: 14px;
        font-weight: 600;
        line-height: 1.4;
    }

    .dark .ui-page-loader { color-scheme: dark; }
    .light .ui-page-loader { color-scheme: light; }
    .ui-page-loader[hidden] { display: none; }

    .ui-page-loader__ring {
        box-sizing: border-box;
        width: clamp(64px, 12vw, 88px);
        aspect-ratio: 1;
        border: 5px solid var(--color-outline-strong, GrayText);
        border-top-color: currentColor;
        border-radius: 50%;
        color: var(--color-on-primary-container, CanvasText);
    }

    @media (prefers-reduced-motion: no-preference) {
        .ui-page-loader__ring { animation: ui-page-loader-spin 0.8s linear infinite; }
    }

    @keyframes ui-page-loader-spin {
        to { transform: rotate(1turn); }
    }

    @media print {
        .ui-page-loader { display: none; }
    }
</style>
