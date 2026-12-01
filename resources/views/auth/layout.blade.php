{{--
    The door of the dashboard: the sign-in, the code of the authenticator,
    its enrolment, and the page that says the door is not set up yet.
    Stands on its own — no sidebar, no project data — because whoever reads
    it is not in yet. shadcn's login-04 split: the form on one side, the
    artwork on the other (from 1024px).
--}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="robots" content="noindex">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#ffffff" media="(prefers-color-scheme: light)">
    <meta name="theme-color" content="#0a0a0a" media="(prefers-color-scheme: dark)">
    <title>@yield('title', 'Sign in') — Larapilot</title>
    @include('larapilot::shared.favicon')
    @include('larapilot::shared.theme-boot')
    <style>
        @include('larapilot::shared.tokens')

        *, *::before, *::after { box-sizing: border-box; border-color: var(--border); }

        html { -webkit-text-size-adjust: 100%; }

        body {
            margin: 0;
            min-height: 100vh;
            min-height: 100dvh;
            font-family: var(--font-sans);
            font-size: 0.875rem;
            line-height: 1.5;
            background: var(--background);
            color: var(--foreground);
            -webkit-font-smoothing: antialiased;
            -moz-osx-font-smoothing: grayscale;
        }

        a { color: var(--foreground); text-decoration: underline; text-decoration-color: color-mix(in oklab, currentColor 35%, transparent); text-underline-offset: 4px; }
        a:hover { text-decoration-color: currentColor; }

        :focus-visible { outline: 2px solid var(--ring); outline-offset: 2px; border-radius: var(--radius-sm); }

        [hidden] { display: none !important; }

        code, pre { font-family: var(--font-mono); }

        code {
            font-size: 0.85em;
            padding: 0.15em 0.35em;
            border-radius: var(--radius-sm);
            background: var(--muted);
            overflow-wrap: anywhere;
        }

        pre {
            margin: 0 0 12px;
            padding: 12px 14px;
            overflow-x: auto;
            border: 1px solid var(--border);
            border-radius: var(--radius-lg);
            background: var(--muted);
            font-size: 0.8125rem;
            line-height: 1.6;
        }

        pre code { padding: 0; background: none; font-size: inherit; overflow-wrap: normal; }

        .icon { width: 16px; height: 16px; flex: none; display: block; }

        /* ---- the split ---- */

        .door { display: grid; min-height: 100vh; min-height: 100dvh; }

        @media (min-width: 1024px) {
            .door { grid-template-columns: minmax(0, 1fr) minmax(0, 1.05fr); }
        }

        .door-pane { display: flex; flex-direction: column; gap: 16px; min-width: 0; padding: 24px; }

        @media (min-width: 768px) {
            .door-pane { padding: 40px; }
        }

        .door-head { display: flex; align-items: center; justify-content: space-between; gap: 12px; }

        .brand { display: inline-flex; align-items: center; gap: 8px; color: var(--foreground); font-weight: 600; text-decoration: none; }

        .brand-mark {
            display: grid;
            place-items: center;
            width: 1.75rem;
            height: 1.75rem;
            border-radius: var(--radius-md);
            background: var(--primary);
            color: var(--primary-foreground);
        }

        .brand-mark svg { width: 20px; height: 20px; }

        .env {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 2px 8px;
            border: 1px solid var(--border);
            border-radius: var(--radius-md);
            color: var(--muted-foreground);
            font-family: var(--font-mono);
            font-size: 0.75rem;
        }

        .env::before { content: ''; width: 6px; height: 6px; border-radius: 999px; background: var(--warn-fill); }
        .env.is-production::before { background: var(--danger-fill); }

        .door-main { display: flex; flex: 1; align-items: center; justify-content: center; }

        .door-form { width: 100%; max-width: 22rem; }

        body.wide .door-form { max-width: 30rem; }

        .door-foot {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: center;
            gap: 4px 16px;
            color: var(--muted-foreground);
            font-size: 0.75rem;
            text-align: center;
        }

        .door-foot form { display: inline; margin: 0; }

        /* ---- the content ---- */

        .heading { display: grid; gap: 8px; margin-bottom: 24px; text-align: center; }

        h1 { margin: 0; font-size: 1.5rem; font-weight: 700; letter-spacing: -0.025em; line-height: 1.2; text-wrap: balance; }

        h2 { margin: 24px 0 8px; font-size: 0.9375rem; font-weight: 600; }

        .lead { margin: 0; color: var(--muted-foreground); font-size: 0.875rem; text-wrap: pretty; }

        p { margin: 0 0 12px; }

        .eyebrow {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            justify-self: center;
            padding: 2px 10px;
            border: 1px solid var(--border);
            border-radius: 999px;
            color: var(--muted-foreground);
            font-size: 0.75rem;
            font-weight: 500;
        }

        .eyebrow svg { width: 13px; height: 13px; }

        form { display: grid; gap: 16px; margin: 0; }

        .field { display: grid; gap: 8px; }
        .field-row { display: flex; align-items: center; justify-content: space-between; gap: 8px; }

        .label, .field > span { font-size: 0.875rem; font-weight: 500; line-height: 1; }

        .control {
            width: 100%;
            height: 2.25rem;
            padding: 4px 12px;
            border: 1px solid var(--input);
            border-radius: var(--radius-md);
            background: var(--input-bg);
            color: var(--foreground);
            font: inherit;
            font-size: 0.875rem;
            box-shadow: var(--shadow-xs);
            transition: border-color 0.12s ease, box-shadow 0.12s ease;
        }

        .control:focus { outline: none; border-color: var(--ring); box-shadow: 0 0 0 3px color-mix(in oklab, var(--ring) 50%, transparent); }
        .control[aria-invalid="true"] { border-color: var(--destructive); }

        .control.otp {
            height: 3rem;
            font-family: var(--font-mono);
            font-size: 1.5rem;
            letter-spacing: 0.4em;
            text-align: center;
            text-indent: 0.4em;
        }

        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            width: 100%;
            height: 2.25rem;
            padding: 0 16px;
            border: 1px solid transparent;
            border-radius: var(--radius-md);
            background: var(--primary);
            color: var(--primary-foreground);
            font: inherit;
            font-size: 0.875rem;
            font-weight: 500;
            text-decoration: none;
            box-shadow: var(--shadow-xs);
            cursor: pointer;
            transition: background-color 0.12s ease;
        }

        .btn:hover { background: color-mix(in oklab, var(--primary) 90%, transparent); }
        .btn:focus-visible { outline: none; border-color: var(--ring); box-shadow: 0 0 0 3px color-mix(in oklab, var(--ring) 50%, transparent); }
        .btn[disabled] { opacity: 0.5; pointer-events: none; }

        .btn.outline { border-color: var(--border); background: var(--outline-bg); color: var(--foreground); }
        .btn.outline:hover { background: var(--outline-hover); }

        .btn.passkey { height: 2.75rem; font-size: 0.9375rem; }

        .link-btn {
            padding: 0;
            border: 0;
            background: none;
            color: inherit;
            font: inherit;
            text-decoration: underline;
            text-decoration-color: color-mix(in oklab, currentColor 35%, transparent);
            text-underline-offset: 4px;
            cursor: pointer;
        }

        .link-btn:hover { text-decoration-color: currentColor; }

        .divider {
            position: relative;
            margin: 20px 0;
            text-align: center;
            color: var(--muted-foreground);
            font-size: 0.8125rem;
        }

        .divider::before { content: ''; position: absolute; inset: 50% 0 auto; border-top: 1px solid var(--border); }
        .divider span { position: relative; padding: 0 8px; background: var(--background); }

        .alert {
            display: grid;
            grid-template-columns: 16px minmax(0, 1fr);
            gap: 10px;
            align-items: start;
            margin: 0 0 16px;
            padding: 10px 12px;
            border: 1px solid var(--border);
            border-radius: var(--radius-lg);
            font-size: 0.875rem;
        }

        .alert svg { width: 16px; height: 16px; margin-top: 2px; }
        .alert.error { color: var(--destructive); border-color: color-mix(in oklab, var(--destructive) 35%, var(--border)); }
        .alert.ok { color: var(--ok); border-color: color-mix(in oklab, var(--ok-fill) 35%, var(--border)); }

        .aside {
            margin: 24px 0 0;
            color: var(--muted-foreground);
            font-size: 0.8125rem;
            line-height: 1.55;
            text-align: center;
            text-wrap: pretty;
        }

        .aside p { margin: 0 0 8px; }
        .aside p:last-child { margin-bottom: 0; }

        .card-like { padding: 20px; border: 1px solid var(--border); border-radius: var(--radius-xl); background: var(--card); box-shadow: var(--shadow-xs); }

        /* the enrolment of an authenticator */
        .totp-steps { margin: 0 0 16px; padding-left: 1.2em; color: var(--muted-foreground); }
        .totp-steps li { margin-bottom: 6px; }

        .totp-pair { display: grid; gap: 16px; align-items: center; margin: 0 0 20px; padding: 16px; border: 1px solid var(--border); border-radius: var(--radius-xl); }

        @media (min-width: 560px) { .totp-pair { grid-template-columns: auto minmax(0, 1fr); } }

        .totp-qr {
            display: grid;
            place-items: center;
            justify-self: center;
            padding: 10px;
            background: #fff;
            border: 1px solid var(--border);
            border-radius: var(--radius-lg);
            width: fit-content;
        }

        .totp-qr svg { display: block; width: 168px; height: 168px; }

        .totp-secret { min-width: 0; font-size: 0.8125rem; color: var(--muted-foreground); }
        .totp-secret p { margin: 0 0 6px; }
        .totp-secret strong { color: var(--foreground); }

        .totp-secret code {
            display: block;
            margin-top: 6px;
            padding: 8px 10px;
            color: var(--foreground);
            font-size: 0.875rem;
            letter-spacing: 0.06em;
            overflow-wrap: anywhere;
        }

        .spinner {
            width: 16px;
            height: 16px;
            border: 2px solid currentColor;
            border-right-color: transparent;
            border-radius: 999px;
            animation: spin 0.7s linear infinite;
        }

        @keyframes spin { to { transform: rotate(360deg); } }

        /* ---- the artwork ---- */

        .door-art { display: none; }

        @media (min-width: 1024px) {
            .door-art {
                position: relative;
                display: block;
                margin: 12px 12px 12px 0;
                overflow: hidden;
                border-radius: calc(var(--radius) + 10px);
                background: radial-gradient(120% 90% at 30% 20%, #18181b 0%, #09090b 55%, #050505 100%);
                color: #fafafa;
                isolation: isolate;
            }
        }

        .dx-art { position: absolute; inset: 0; width: 100%; height: 100%; }

        .door-art::after {
            content: '';
            position: absolute;
            inset: 0;
            border-radius: inherit;
            box-shadow: inset 0 0 0 1px rgb(255 255 255 / 0.08);
            pointer-events: none;
        }

        .door-caption {
            position: absolute;
            left: 40px;
            right: 40px;
            bottom: 36px;
            z-index: 1;
            display: grid;
            gap: 10px;
            max-width: 30rem;
        }

        .door-caption blockquote { margin: 0; font-size: 1.125rem; font-weight: 500; line-height: 1.45; letter-spacing: -0.01em; text-wrap: balance; }
        .door-caption p { margin: 0; color: rgb(250 250 250 / 0.6); font-size: 0.8125rem; }

        .door-steps { display: flex; flex-wrap: wrap; gap: 6px; }

        .door-steps span {
            padding: 2px 8px;
            border: 1px solid rgb(255 255 255 / 0.14);
            border-radius: 999px;
            background: rgb(255 255 255 / 0.04);
            color: rgb(250 250 250 / 0.75);
            font-family: var(--font-mono);
            font-size: 0.6875rem;
            -webkit-backdrop-filter: blur(6px);
            backdrop-filter: blur(6px);
        }

        .dx-orbit { transform-box: view-box; transform-origin: 0 0; animation: dx-turn 80s linear infinite; }
        .dx-orbit-mid { animation-duration: 54s; animation-direction: reverse; }
        .dx-orbit-fast { animation-duration: 32s; }
        .dx-flow path { animation: dx-flow 6s linear infinite; }
        .dx-flow .dx-flow-late { animation-delay: -2s; }
        .dx-flow .dx-flow-later { animation-delay: -4s; }
        .dx-pulse { transform-box: fill-box; transform-origin: center; animation: dx-pulse 6s ease-in-out infinite; }
        .dx-float { animation: dx-float 9s ease-in-out infinite; }
        .dx-float-b { animation-delay: -3s; animation-duration: 11s; }
        .dx-float-c { animation-delay: -6s; animation-duration: 10s; }
        .dx-drift { transform-box: fill-box; transform-origin: center; animation: dx-drift 24s ease-in-out infinite alternate; }
        .dx-drift-b { animation-duration: 30s; animation-delay: -8s; }
        .dx-drift-c { animation-duration: 27s; animation-delay: -14s; }
        .dx-caret { animation: dx-blink 1.1s steps(1) infinite; }
        .dx-eye { transform-box: fill-box; transform-origin: center; animation: dx-wink 7s ease-in-out infinite; }

        @keyframes dx-turn { to { transform: rotate(360deg); } }
        @keyframes dx-flow { from { stroke-dashoffset: 163; } to { stroke-dashoffset: 0; } }
        @keyframes dx-pulse { 50% { transform: scale(1.08); opacity: 0.8; } }
        @keyframes dx-float { 50% { transform: translateY(-8px); } }
        @keyframes dx-drift { to { transform: translate(30px, -24px) scale(1.12); } }
        @keyframes dx-blink { 50% { opacity: 0; } }
        @keyframes dx-wink { 0%, 92%, 100% { transform: scaleY(1); } 95% { transform: scaleY(0.1); } }

        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after { animation: none !important; transition: none !important; }
        }
    </style>
    @stack('styles')
</head>
<body class="@yield('body-class')">
    <div class="door">
        <div class="door-pane">
            <header class="door-head">
                <a class="brand" href="https://larapilot.web.ap.it" target="_blank" rel="noopener noreferrer">
                    <span class="brand-mark" aria-hidden="true">@include('larapilot::shared.logo', ['class' => ''])</span>
                    Larapilot
                </a>
                <span class="env {{ app()->environment('production') ? 'is-production' : '' }}" title="The environment of this application">{{ app()->environment() }}</span>
            </header>

            <main class="door-main">
                <div class="door-form gate">
                    @yield('content')
                </div>
            </main>

            <footer class="door-foot">
                @yield('foot')
                <span>Larapilot v{{ \Larapilot\LarapilotServiceProvider::VERSION }}</span>
            </footer>
        </div>

        <aside class="door-art" aria-hidden="true">
            @include('larapilot::shared.dx-art')
            <div class="door-caption">
                <div class="door-steps"><span>discovery</span><span>backlog</span><span>plan</span><span>implement</span><span>review</span><span>ship</span></div>
                <blockquote>Specs in, software out — one loop for the team and every agent it works with.</blockquote>
                <p>Spec-driven AI workflow for Laravel.</p>
            </div>
        </aside>
    </div>
    @stack('scripts')
</body>
</html>
