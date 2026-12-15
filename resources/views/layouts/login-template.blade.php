<!DOCTYPE html>
<html lang="en" class="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, interactive-widget=resizes-content">
    <title>{{ $title }} Login — Class Replacement System</title>
    @include('partials.ui-page-loader-styles')
    <script>
        (function() {
            var saved = localStorage.getItem('theme');
            if (saved && ['dark', 'light'].includes(saved)) {
                document.documentElement.className = saved;
            }
            // Default is 'dark' from HTML
        })();
    </script>
    <script src="/js/ui-common.js?v={{ filemtime(public_path('js/ui-common.js')) }}"></script>
    <link rel="stylesheet" href="/css/theme.css">
    <style>
        :root {
            --input-bg: var(--color-surface-variant);
            --input-border: var(--color-outline);
            --card-bg: color-mix(in srgb, var(--color-surface) 92%, transparent);
            --card-border: var(--color-outline);
            --shadow-card: var(--shadow-lg);
            --login-btn-bg: var({{ $btnColorToken }});
            --login-btn-color: var({{ $btnColorOnToken }});
            --login-btn-hover-dark: {{ $btnHoverDark }};
            --login-btn-hover-light: {{ $btnHoverLight }};
            --login-spinner-color: var({{ $spinnerColorToken }});
        }
        .light {
            --card-bg: color-mix(in srgb, var(--color-surface) 94%, transparent);
            --shadow-card: 0 24px 80px rgba(0,0,0,0.08);
        }

        /* 2026-11-16 (user): the login page must never trap its own content.
           The old pair — `overflow: hidden` here + a `position: fixed` footer —
           meant that on any window shorter than the card (320x568, an open phone
           keyboard, landscape) the footer sat ON the form, covering the password
           field and the links, and nothing could be scrolled: the covered part was
           simply unreachable. The page is now a normal scrollable column and the
           footer is the last item in that flow (see .ui-footer--fixed in theme.css),
           so it can never cover the card at ANY width or height.
           The card is centred with `margin-block: auto` rather than
           `justify-content: center`, because auto margins collapse on overflow while
           centring would clip the top of the card off-screen. */
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', sans-serif;
            background: var(--color-bg);
            color: var(--color-on-bg);
            min-height: 100vh;
            min-height: 100dvh;
            display: flex;
            flex-direction: column;
            align-items: center;
            position: relative;
            overflow-x: hidden;
            overflow-y: auto;
            padding: 12px 0 0;
        }

        .bg-layer {
            position: fixed;
            inset: 0;
            background: radial-gradient(ellipse at 50% 28%, var(--color-surface-variant), var(--color-bg) 75%);
            pointer-events: none;
        }

        .theme-toggle {
            position: fixed;
            top: 24px;
            right: 24px;
            z-index: 20;
            width: 40px;
            height: 40px;
            border-radius: var(--radius-lg);
            border: 1px solid var(--card-border);
            background: var(--card-bg);
            color: var(--color-on-surface-variant);
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 18px;
            transition: background 0.25s, transform 0.2s, border-color 0.25s;
            animation: fadeSlideDown 0.6s ease 0.2s both;
        }
        .theme-toggle:hover { transform: scale(1.08); background: var(--input-bg); border-color: var(--color-outline); }
        .theme-toggle:active { transform: scale(0.95); }

        .login-card {
            position: relative;
            z-index: 10;
            width: 100%;
            max-width: 460px;
            /* auto BLOCK margins = "safe centring": centred while there is room,
               collapses to 0 (and the page scrolls) when the content is taller
               than the window. Inline margins keep the old 24px gutter. */
            margin-block: auto;
            margin-inline: 24px;
            padding: 48px 44px 40px;
            background: var(--card-bg);
            border: 1px solid var(--card-border);
            border-radius: var(--radius-lg);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
            transition: background 0.4s ease, border-color 0.4s ease, box-shadow 0.4s ease;
            animation: fadeSlideUp 0.8s cubic-bezier(0.16, 1, 0.3, 1) both;
        }
        .light .login-card { box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08); }

        @keyframes fadeSlideUp {
            0% { opacity: 0; transform: translateY(30px) scale(0.98); }
            100% { opacity: 1; transform: translateY(0) scale(1); }
        }
        @keyframes fadeSlideDown {
            0% { opacity: 0; transform: translateY(-16px); }
            100% { opacity: 1; transform: translateY(0); }
        }
        @keyframes scaleIn {
            0% { opacity: 0; transform: scale(0.85); }
            100% { opacity: 1; transform: scale(1); }
        }

        .login-heading { display: contents; }

        .logo-area {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            margin-bottom: 28px;
            animation: fadeSlideUp 0.6s ease 0.15s both;
        }

        .logo-img {
            display: block;
            width: 100%;
            max-width: 280px;
            height: auto;
            animation: fadeSlideUp 0.5s ease 0.1s both;
        }

        .page-title {
            text-align: center;
            font-size: 22px;
            font-weight: 700;
            letter-spacing: 2px;
            text-transform: uppercase;
            color: var(--color-on-surface);
            margin-bottom: 24px;
            animation: fadeSlideUp 0.6s ease 0.2s both;
        }

        .input-group {
            margin-bottom: 20px;
            position: relative;
        }
        .input-group:nth-child(1) { animation: fadeSlideUp 0.6s ease 0.25s both; }
        .input-group:nth-child(2) { animation: fadeSlideUp 0.6s ease 0.32s both; }

        .input-group label {
            display: block;
            font-size: 14px;
            font-weight: 600;
            color: var(--color-on-surface-variant);
            margin-bottom: 8px;
            letter-spacing: 0.5px;
            text-transform: uppercase;
            transition: color 0.3s;
        }

        .input-wrapper {
            position: relative;
            display: flex;
            align-items: center;
            background: var(--input-bg);
            border: 1px solid var(--input-border);
            border-radius: var(--radius-lg);
            transition: border-color 0.3s ease, box-shadow 0.3s ease, background 0.3s ease;
        }
        .input-wrapper:focus-within {
            border-color: var(--color-primary);
            box-shadow: 0 0 0 3px rgba(0, 77, 152, 0.1);
        }
        .light .input-wrapper:focus-within { box-shadow: 0 0 0 3px rgba(0, 77, 152, 0.08); }

        .input-icon {
            padding: 0 0 0 14px;
            color: var(--color-on-surface-variant);
            font-size: 18px;
            display: flex;
            align-items: center;
            flex-shrink: 0;
            opacity: 0.5;
            transition: opacity 0.3s, color 0.3s;
        }
        .input-wrapper:focus-within .input-icon { opacity: 0.8; color: var(--color-primary); }

        .input-wrapper input {
            width: 100%;
            padding: 16px 14px;
            background: transparent;
            border: none;
            outline: none;
            color: var(--color-on-surface);
            font-size: 15px;
            font-family: inherit;
            font-weight: 400;
            transition: color 0.3s;
        }
        .input-wrapper input::placeholder {
            color: var(--color-on-surface-variant);
            opacity: 1;
            transition: color 0.3s;
        }
        .input-wrapper input:focus::placeholder { color: transparent; }

        .toggle-pw {
            padding: 0 14px 0 0;
            background: none;
            border: none;
            color: var(--color-on-surface-variant);
            cursor: pointer;
            display: flex;
            align-items: center;
            font-size: 18px;
            transition: color 0.25s;
            flex-shrink: 0;
        }
        .toggle-pw:hover,
        .toggle-pw:focus-visible { color: var(--color-on-surface); }

        .login-btn {
            width: 100%;
            padding: 10px 24px;
            border: none;
            border-radius: var(--radius-md);
            background: var(--login-btn-bg);
            color: var(--login-btn-color);
            font-size: 14px;
            font-weight: 500;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            transition: box-shadow 0.2s ease, background 0.2s ease, opacity 0.2s;
            font-family: -apple-system, BlinkMacSystemFont, 'Inter', 'Segoe UI', Roboto, sans-serif;
            position: relative;
            overflow: hidden;
            animation: fadeSlideUp 0.6s ease 0.48s both;
        }
        .login-btn:hover:not(:disabled) {
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
            background: var(--login-btn-hover-dark);
        }
        .light .login-btn:hover:not(:disabled) { box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1); background: var(--login-btn-hover-light); }
        .login-btn:active:not(:disabled) { transform: scale(0.98); }
        .login-btn:disabled { background: var(--color-outline); opacity: 0.4; cursor: var(--cursor-cancel); transform: none; box-shadow: none; }

        .login-btn .spinner {
            width: 18px;
            height: 18px;
            border: 2px solid transparent;
            border-top-color: var(--login-spinner-color);
            border-radius: 50%;
            animation: spin 0.6s linear infinite;
            display: none;
        }
        .login-btn.loading .spinner { display: block; }
        .login-btn.loading .btn-text { display: none; }
        .login-btn.loading .btn-arrow { display: none; }

        @keyframes spin { to { transform: rotate(360deg); } }

        .ripple {
            position: absolute;
            border-radius: 50%;
            background: rgba(255,255,255,0.25);
            transform: scale(0);
            animation: rippleAnim 0.5s ease-out;
            pointer-events: none;
        }
        .light .ripple { background: rgba(255,255,255,0.35); }
        @keyframes rippleAnim {
            to { transform: scale(6); opacity: 0; }
        }

        .role-switch {
            text-align: center;
            margin-top: 20px;
            font-size: 14px;
            color: var(--color-on-surface-variant);
            animation: fadeSlideUp 0.6s ease 0.55s both;
        }
        .role-switch a {
            color: var(--color-on-primary-container);
            text-decoration: none;
            font-weight: 500;
        }
        .role-switch a:hover,
        .role-switch a:focus-visible { text-decoration: underline; }

        /* Keep the footer's translucent scrim; only this login shell needs
           stronger light-mode text against the photographs. */
        .light .ui-footer--fixed,
        .light .ui-footer--fixed :is(.ui-footer-owner, .ui-footer-note, .ui-footer-link) {
            color: var(--color-on-surface);
        }
        .light .ui-footer--fixed .ui-footer-link:hover { text-decoration: underline; }

        .error-msg {
            background: color-mix(in srgb, var(--color-surface) 85%, var(--color-error));
            border: 1px solid var(--color-error);
            border-radius: var(--radius-md);
            padding: 12px 16px;
            margin-bottom: 20px;
            font-size: 14px;
            color: var(--color-on-error-container);
            animation: fadeSlideUp 0.4s ease both;
        }
        .error-msg p + p { margin-top: 4px; }

        .format-hint {
            font-size: 12px;
            color: var(--color-on-surface-variant);
            margin-top: 4px;
            padding-left: 2px;
        }
        #loginPasswordHint:empty { margin-top: 0; }
        .format-hint.is-invalid {
            padding: 4px 8px;
            border-radius: var(--radius-sm);
            background: var(--color-surface);
            color: var(--color-on-error-container);
            opacity: 1;
        }

        @media (max-width: 768px) {
            /* the theme toggle is fixed at the top-right; on a screen too short to
               centre the card, the card starts at the top edge — reserve the toggle's
               band so the two never sit on each other, and let the toggle scroll with
               the page instead of floating over a field once the card is scrolled. */
            body { padding-top: 72px; }
            .theme-toggle { position: absolute; }
        }

        @media (max-width: 480px) {
            .login-card { padding: 32px 24px 28px; margin-inline: 12px; border-radius: var(--radius-lg); max-width: 100%; }
            .logo-img { max-width: 200px; }
            .login-btn { padding: 14px; }
            .theme-toggle { top: 16px; right: 16px; width: 36px; height: 36px; }
        }
        @media (max-width: 380px) {
            .login-card { padding: 28px 20px 24px; border-radius: var(--radius-xl); }
        }

        /* Give the form the height first; keep normal scrolling if an alert
           or the keyboard leaves less room than the form needs. */
        @media (max-height: 600px) {
            .login-card { padding-block: 14px 16px; }
            .login-heading {
                display: flex;
                align-items: center;
                justify-content: center;
                gap: 10px;
                margin-bottom: 10px;
            }
            .logo-area { margin-bottom: 0; flex: 0 1 100px; }
            .page-title { margin-bottom: 0; font-size: 18px; letter-spacing: 1px; }
            .input-group { margin-bottom: 10px; }
            .input-group label { margin-bottom: 4px; }
            .role-switch { margin-top: 12px; }
        }
        @media (max-height: 600px) and (max-width: 768px) {
            body { padding-top: 64px; }
            .theme-toggle { top: 8px; }
        }

        /* 2026-11-16 (user): 48 x 48px targets on TOUCH-CAPABLE devices ONLY —
           capability (`any-pointer: coarse`), not width (my-coding-rules.md #9).
           A touch laptop or an iPad Pro at any width qualifies; a mouse-only
           desktop keeps today's compact controls. Real hit box, not padding. */
        @media (any-pointer: coarse) {
            .theme-toggle {
                width: 48px;
                height: 48px;
                min-width: 48px;
                min-height: 48px;
            }
            .toggle-pw {
                min-width: 48px;
                min-height: 48px;
                justify-content: center;
                padding: 0;
            }
            .login-btn { min-height: 48px; }
            .role-switch a {
                display: inline-flex;
                align-items: center;
                justify-content: center;
                min-width: 48px;
                min-height: 48px;
            }
        }
    </style>
    @yield('page-styles')
</head>
<body>
    @include('partials.ui-page-loader')
    <div class="bg-layer"></div>

    <button class="theme-toggle" onclick="toggleTheme()" aria-label="Toggle theme" data-tip="Toggle theme">
        <svg id="theme-icon" xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/>
        </svg>
    </button>

    <div class="login-card">
        <div class="login-heading">
            <div class="logo-area">
                <img src="/images/portfolio-wordmark.svg" alt="Class Replacement System" class="logo-img">
            </div>
            <div class="page-title">{{ $title }} Login</div>
        </div>


        <form method="POST" action="/login">
            @csrf
            <input type="hidden" name="login_type" value="{{ $loginType }}">

            @if ($errors->any())
                <div class="error-msg" role="alert">
                    @foreach ($errors->all() as $error)
                        <p>{{ $error }}</p>
                        @if ($error === __('auth.failed'))
                            <p>Check your {{ $idLabel }} format and re-enter your password.</p>
                            @if ($loginType === 'staff')
                                <p>Forgot your password? Reset it through the TARUMT intranet.</p>
                            @endif
                        @endif
                    @endforeach
                </div>
            @endif

            @if (session('status'))
                <div class="error-msg">
                    {{ session('status') }}
                </div>
            @endif

            <div class="input-group">
                <label for="login_id">{{ $idLabel }}</label>
                <div class="input-wrapper">
                    <span class="input-icon">
                        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/>
                            <circle cx="12" cy="7" r="4"/>
                        </svg>
                    </span>
                    <input type="text" id="login_id" name="login_id" placeholder="{{ $idPlaceholder }}" value="{{ old('login_id') }}" autocomplete="username" spellcheck="false" aria-describedby="loginIdHint" required oninput="validateLogin()">
                </div>
                <div class="format-hint" id="loginIdHint" aria-live="polite" data-format-error="{{ $formatError }}">{{ $formatHint }}</div>
            </div>

            <div class="input-group">
                <label for="password">Password</label>
                <div class="input-wrapper">
                    <span class="input-icon">
                        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                            <rect x="3" y="11" width="18" height="11" rx="2" ry="2"/>
                            <path d="M7 11V7a5 5 0 0 1 10 0v4"/>
                        </svg>
                    </span>
                    <input type="password" id="password" name="password" placeholder="&bull;&bull;&bull;&bull;&bull;&bull;&bull;&bull;"
                           autocomplete="current-password" required minlength="8"
                           pattern="(?=[\s\S]*\p{Lu})(?=[\s\S]*\p{Ll})(?=[\s\S]*\p{Nd})(?=[\s\S]*[\p{P}\p{S}])[\s\S]{8,}"
                           aria-describedby="loginPasswordHint" oninput="validateLogin()" onchange="validateLogin()">
                    <button class="toggle-pw" type="button" onclick="togglePassword()" aria-label="Toggle password visibility">
                        <svg id="eye-icon" xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
                            <circle cx="12" cy="12" r="3"/>
                        </svg>
                    </button>
                </div>
                <div class="format-hint" id="loginPasswordHint" aria-live="polite" data-format-error="Use 8 or more characters: uppercase, lowercase, digit and symbol."></div>
            </div>

            <button class="login-btn" type="submit" id="loginBtn" disabled>
                <span class="spinner"></span>
                <span class="btn-text">Log in</span>
                <svg class="btn-arrow" xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                    <line x1="5" y1="12" x2="19" y2="12"/>
                    <polyline points="12 5 19 12 12 19"/>
                </svg>
            </button>
        </form>

        <div class="role-switch">{!! $roleSwitchHtml !!}</div>
    </div>

    @include('partials.ui-footer', ['fixed' => true])

    <script>
        const idRegex = new RegExp(@json($idRegex));
        const idInput = document.getElementById('login_id');
        const passwordInput = document.getElementById('password');
        const passwordHint = document.getElementById('loginPasswordHint');
        const idHint = document.getElementById('loginIdHint');
        const defaultIdHint = idHint.textContent;

        function validateLogin(revealIdError = false) {
            const loginId = idInput.value.trim();
            const btn = document.getElementById('loginBtn');

            const idValid = idRegex.test(loginId);
            const pwValid = passwordInput.validity.valid;

            btn.disabled = !(idValid && pwValid);

            const showPasswordError = passwordInput.value !== '' && !pwValid;
            const passwordMessage = showPasswordError ? passwordHint.dataset.formatError : '';
            if (passwordHint.textContent !== passwordMessage) {
                passwordHint.textContent = passwordMessage;
                if (showPasswordError) {
                    passwordInput.setAttribute('aria-invalid', 'true');
                } else {
                    passwordInput.removeAttribute('aria-invalid');
                }
            }

            const showIdError = loginId !== '' && !idValid
                && (revealIdError || idInput.hasAttribute('aria-invalid'));
            const message = showIdError ? idHint.dataset.formatError : defaultIdHint;
            if (idHint.textContent !== message) {
                idHint.textContent = message;
            }
            idHint.classList.toggle('is-invalid', showIdError);
            if (showIdError) {
                idInput.setAttribute('aria-invalid', 'true');
            } else {
                idInput.removeAttribute('aria-invalid');
            }
        }

        idInput.addEventListener('blur', () => validateLogin(true));
        window.addEventListener('pageshow', () => validateLogin());

        document.addEventListener('DOMContentLoaded', function() {
            updateIcon(document.documentElement.classList.contains('dark'));
            idInput.focus();
            validateLogin();
        });

        document.querySelectorAll('.login-btn').forEach(btn => {
            btn.addEventListener('mousedown', e => ripple(e, btn));
        });

    </script>
    @yield('page-scripts')
</body>
</html>
