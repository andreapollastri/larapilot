{{-- A terminal on a page: the window, and the colours `Larapilot\Support\Ansi` turns escape sequences into.
     Dark in both themes, as a terminal is. Push it with the styles of the page that shows one. --}}
<style>
    .term {
        --term-bg: #0d1117;
        --term-bar: #161b22;
        --term-line: #30363d;
        --term-fg: #e6edf3;
        --term-dim: #8b949e;
        --a0: #484f58; --a1: #ff7b72; --a2: #3fb950; --a3: #d29922; --a4: #58a6ff; --a5: #bc8cff; --a6: #39c5cf; --a7: #c9d1d9;
        --a8: #6e7681; --a9: #ffa198; --a10: #56d364; --a11: #e3b341; --a12: #79c0ff; --a13: #d2a8ff; --a14: #56d4dd; --a15: #f0f6fc;
        --b0: #21262d; --b1: #b62324; --b2: #238636; --b3: #9e6a03; --b4: #1f6feb; --b5: #8957e5; --b6: #1b7c83; --b7: #6e7681;
        display: flex;
        flex-direction: column;
        min-width: 0;
        border: 1px solid var(--term-line);
        border-radius: var(--radius-lg);
        background: var(--term-bg);
        color: var(--term-fg);
        box-shadow: var(--shadow-sm);
        overflow: hidden;
        color-scheme: dark;
    }

    .term-bar {
        display: flex;
        align-items: center;
        gap: 12px;
        min-height: 2.25rem;
        padding: 0 8px 0 12px;
        border-bottom: 1px solid var(--term-line);
        background: var(--term-bar);
        color: var(--term-dim);
        font-size: 0.75rem;
    }

    .term-dots { display: inline-flex; gap: 6px; flex: none; }
    .term-dots i { width: 10px; height: 10px; border-radius: 999px; background: #ff5f57; }
    .term-dots i:nth-child(2) { background: #febc2e; }
    .term-dots i:nth-child(3) { background: #28c840; }

    .term-title { flex: 1; min-width: 0; overflow: hidden; font-family: var(--font-mono); text-align: center; text-overflow: ellipsis; white-space: nowrap; }

    .term-state { display: inline-flex; align-items: center; gap: 6px; flex: none; white-space: nowrap; }
    .term-state::before { content: ''; width: 7px; height: 7px; border-radius: 999px; background: var(--a8); }
    .term-state.is-ok::before { background: var(--a2); }
    .term-state.is-fail::before { background: var(--a1); }
    .term-state.is-run::before { background: var(--a4); animation: term-pulse 1.2s ease-in-out infinite; }

    .term-btn {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        height: 1.625rem;
        padding: 0 8px;
        border: 1px solid transparent;
        border-radius: var(--radius-sm);
        background: transparent;
        color: var(--term-dim);
        font: inherit;
        font-size: 0.75rem;
        cursor: pointer;
    }

    .term-btn:hover, .term-btn:focus-visible { border-color: var(--term-line); background: #21262d; color: var(--term-fg); outline: none; }
    .term-btn .icon { width: 13px; height: 13px; }

    .term-body {
        margin: 0;
        max-height: 28rem;
        padding: 12px 14px 14px;
        overflow: auto;
        font-family: var(--font-mono);
        font-size: 0.75rem;
        line-height: 1.6;
        white-space: pre;
        tab-size: 4;
        scrollbar-color: #30363d transparent;
        outline: none;
    }

    .term-body.is-wrapped { white-space: pre-wrap; overflow-wrap: anywhere; }
    .term-body::selection, .term-body *::selection { background: rgba(88, 166, 255, 0.35); }

    .term.is-running .term-body::after {
        content: '';
        display: inline-block;
        width: 0.55em;
        height: 1.05em;
        margin-top: 2px;
        background: var(--term-fg);
        vertical-align: text-bottom;
        animation: term-blink 1.1s steps(1) infinite;
    }

    .tl { min-height: 1.6em; }
    .tl-cmd { margin-top: 0.6em; color: var(--a12); font-weight: 600; }
    .tl-head { margin-bottom: 0.4em; padding-bottom: 0.4em; border-bottom: 1px dashed var(--term-line); color: var(--term-dim); }
    .tl-script { color: var(--term-dim); }
    .tl-end { margin-top: 0.6em; color: var(--a10); font-weight: 600; }
    .tl-end.tl-fail { color: var(--a1); }

    .af-0 { color: var(--a0); } .af-1 { color: var(--a1); } .af-2 { color: var(--a2); } .af-3 { color: var(--a3); }
    .af-4 { color: var(--a4); } .af-5 { color: var(--a5); } .af-6 { color: var(--a6); } .af-7 { color: var(--a7); }
    .af-8 { color: var(--a8); } .af-9 { color: var(--a9); } .af-10 { color: var(--a10); } .af-11 { color: var(--a11); }
    .af-12 { color: var(--a12); } .af-13 { color: var(--a13); } .af-14 { color: var(--a14); } .af-15 { color: var(--a15); }
    .af-bg { color: var(--term-bg); }

    .ab-0 { background-color: var(--b0); } .ab-1 { background-color: var(--b1); } .ab-2 { background-color: var(--b2); } .ab-3 { background-color: var(--b3); }
    .ab-4 { background-color: var(--b4); } .ab-5 { background-color: var(--b5); } .ab-6 { background-color: var(--b6); } .ab-7 { background-color: var(--b7); }
    .ab-8 { background-color: var(--a8); } .ab-9 { background-color: var(--a9); } .ab-10 { background-color: var(--a10); } .ab-11 { background-color: var(--a11); }
    .ab-12 { background-color: var(--a12); } .ab-13 { background-color: var(--a13); } .ab-14 { background-color: var(--a14); } .ab-15 { background-color: var(--a15); }
    .ab-fg { background-color: var(--term-fg); }

    /* a label on a colour (` INFO `, ` FAIL `): its text reads on it, whatever the palette says */
    [class*="ab-"] { border-radius: 3px; }
    .ab-1.af-7, .ab-2.af-7, .ab-3.af-7, .ab-4.af-7, .ab-5.af-7, .ab-6.af-7, .ab-1.af-15, .ab-2.af-15, .ab-4.af-15 { color: #fff; }
    .ab-9.af-0, .ab-10.af-0, .ab-11.af-0, .ab-12.af-0, .ab-14.af-0, .ab-15.af-0, .ab-3.af-0, .ab-2.af-0, .ab-6.af-0 { color: #0d1117; }

    .a-b { font-weight: 700; }
    .a-d { opacity: 0.6; }
    .a-i { font-style: italic; }
    .a-u { text-decoration: underline; text-underline-offset: 2px; }
    .a-s { text-decoration: line-through; }

    @keyframes term-blink { 50% { opacity: 0; } }
    @keyframes term-pulse { 50% { opacity: 0.3; } }

    @media (prefers-reduced-motion: reduce) {
        .term.is-running .term-body::after, .term-state.is-run::before { animation: none; }
    }
</style>
