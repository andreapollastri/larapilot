@extends('larapilot::dashboard.layout')

@section('title', 'Agent')
@section('main-class', 'is-wide agent-main')

@php
    // What the empty chat offers to start: the skills of the workflow, in its order.
    $published = array_column($boot['skills'], 'name');
    $starters = array_values(array_filter([
        ['skill' => 'larapilot-inception', 'icon' => 'inception', 'title' => 'Start a product', 'hint' => 'From an idea to the PRD'],
        ['skill' => 'larapilot-adopt', 'icon' => 'folder-open', 'title' => 'Adopt this codebase', 'hint' => 'Bring an existing project under Larapilot'],
        ['skill' => 'larapilot-spec', 'icon' => 'prd', 'title' => 'Write the backlog', 'hint' => 'User stories from the PRD'],
        ['skill' => 'larapilot-plan', 'icon' => 'plan', 'title' => 'Plan a story', 'hint' => 'The technical plan and its tasks'],
        ['skill' => 'larapilot-implement', 'icon' => 'terminal', 'title' => 'Implement a story', 'hint' => 'Code, tests, review, handoff'],
        ['skill' => 'larapilot-review', 'icon' => 'circle-check', 'title' => 'Review', 'hint' => 'Check the story in review'],
        ['skill' => 'larapilot-autopilot', 'icon' => 'sparkles', 'title' => 'Autopilot', 'hint' => 'Plan and build what is ready'],
        ['skill' => 'larapilot-triage', 'icon' => 'bug', 'title' => 'Triage', 'hint' => 'Sort bugs, errors, and requests'],
        ['skill' => 'larapilot-design', 'icon' => 'design', 'title' => 'Design', 'hint' => 'Mockups and the design system'],
        ['skill' => 'larapilot-ship', 'icon' => 'versions', 'title' => 'Ship', 'hint' => 'Cut the release'],
    ], static fn (array $starter): bool => in_array($starter['skill'], $published, true)));
@endphp

@push('styles')
@include('larapilot::dashboard.partials.terminal-styles')
<style>
    /* The chat fills what the shell leaves: it scrolls inside, the page does not. */
    .main.agent-main { display: flex; flex: none; flex-direction: column; height: calc(100vh - var(--header-height)); height: calc(100dvh - var(--header-height)); padding: 0; overflow: hidden; }
    .main.agent-main > .footer-note { display: none; }
    .main.agent-main > .flash { margin: 12px var(--gutter) 0; }
    @media (min-width: 1024px) { .main.agent-main { height: calc(100vh - 16px - var(--header-height)); height: calc(100dvh - 16px - var(--header-height)); border-radius: 0 0 var(--radius-xl) var(--radius-xl); } }

    .ag { position: relative; display: grid; grid-template-columns: 17rem minmax(0, 1fr); grid-template-rows: minmax(0, 1fr); flex: 1; min-height: 0; }
    .ag svg.icon { width: 16px; height: 16px; }

    /* ---- the conversations ---- */
    .ag-rail { display: flex; flex-direction: column; min-height: 0; border-right: 1px solid var(--border); background: color-mix(in oklab, var(--muted) 45%, var(--background)); }
    .ag-rail-head { padding: 12px; }
    .ag-rail-list { display: flex; flex-direction: column; gap: 2px; flex: 1; min-height: 0; padding: 0 8px 8px; overflow-y: auto; }
    .ag-rail-empty { margin: 8px 6px; color: var(--muted-foreground); font-size: 0.8125rem; }
    .ag-rail-label { padding: 10px 8px 4px; color: var(--muted-foreground); font-size: 0.75rem; font-weight: 500; }
    .ag-conv { position: relative; display: grid; grid-template-columns: 10px minmax(0, 1fr) auto; align-items: center; gap: 8px; padding: 7px 8px; border-radius: var(--radius-md); color: var(--foreground); text-decoration: none; cursor: pointer; }
    .ag-conv:hover { background: var(--ghost-hover); text-decoration: none; }
    .ag-conv.is-active { background: var(--accent); color: var(--accent-foreground); }
    .ag-conv-dot { width: 7px; height: 7px; border-radius: 999px; background: transparent; justify-self: center; }
    .ag-conv.is-running .ag-conv-dot { background: var(--status-planned); animation: ag-pulse 1.2s ease-in-out infinite; }
    .ag-conv.is-waiting .ag-conv-dot { background: var(--warn-fill); }
    .ag-conv-text { display: grid; min-width: 0; line-height: 1.3; }
    .ag-conv-title { overflow: hidden; font-size: 0.8125rem; font-weight: 500; text-overflow: ellipsis; white-space: nowrap; }
    .ag-conv-meta { overflow: hidden; color: var(--muted-foreground); font-size: 0.6875rem; text-overflow: ellipsis; white-space: nowrap; }
    .ag-conv-del { display: grid; place-items: center; width: 1.5rem; height: 1.5rem; padding: 0; border: 0; border-radius: var(--radius-sm); background: transparent; color: var(--muted-foreground); opacity: 0; cursor: pointer; }
    .ag-conv:hover .ag-conv-del, .ag-conv-del:focus-visible { opacity: 1; }
    .ag-conv-del:hover { background: color-mix(in oklab, var(--destructive) 14%, transparent); color: var(--destructive); }
    .ag-conv-del svg.icon { width: 13px; height: 13px; }
    .ag-rail-foot { padding: 8px; border-top: 1px solid var(--border); }
    .ag-rail-link { display: flex; align-items: center; gap: 8px; width: 100%; padding: 8px; border: 0; border-radius: var(--radius-md); background: transparent; color: var(--foreground); font: inherit; font-size: 0.8125rem; text-align: left; cursor: pointer; }
    .ag-rail-link:hover { background: var(--ghost-hover); }
    .ag-rail-link .ag-warn-dot { width: 7px; height: 7px; margin-left: auto; border-radius: 999px; background: var(--warn-fill); }

    /* ---- the conversation ---- */
    .ag-pane { position: relative; display: flex; flex-direction: column; min-width: 0; min-height: 0; }
    .ag-head { display: flex; align-items: center; gap: 10px; min-height: 3rem; padding: 6px 16px; border-bottom: 1px solid var(--border); }
    .ag-rail-toggle { display: none; }
    .ag-head-title { display: flex; align-items: baseline; gap: 10px; flex: 1; min-width: 0; }
    .ag-head-title strong { overflow: hidden; font-size: 0.9375rem; font-weight: 600; text-overflow: ellipsis; white-space: nowrap; }
    .ag-head-title span { flex: none; color: var(--muted-foreground); font-size: 0.75rem; white-space: nowrap; }
    .ag-head-actions { display: flex; align-items: center; gap: 8px; flex: none; }
    .ag-status { display: inline-flex; align-items: center; gap: 6px; padding: 2px 9px; border: 1px solid var(--border); border-radius: 999px; color: var(--muted-foreground); font-size: 0.75rem; font-weight: 500; white-space: nowrap; }
    .ag-status::before { content: ''; width: 7px; height: 7px; border-radius: 999px; background: var(--status-planned); animation: ag-pulse 1.2s ease-in-out infinite; }
    .ag-status.is-waiting { border-color: color-mix(in oklab, var(--warn-fill) 45%, var(--border)); color: var(--warn); }
    .ag-status.is-waiting::before { background: var(--warn-fill); animation: none; }
    .ag-rules { position: relative; }
    .ag-rules > summary { display: inline-flex; align-items: center; gap: 6px; height: 1.75rem; padding: 0 9px; border: 1px solid var(--border); border-radius: 999px; color: var(--muted-foreground); font-size: 0.75rem; font-weight: 500; list-style: none; cursor: pointer; }
    .ag-rules > summary::-webkit-details-marker { display: none; }
    .ag-rules > summary:hover { background: var(--ghost-hover); color: var(--foreground); }
    .ag-rules-menu { position: absolute; right: 0; top: calc(100% + 6px); z-index: 25; width: min(24rem, 80vw); padding: 10px; border: 1px solid var(--border); border-radius: var(--radius-lg); background: var(--popover); color: var(--popover-foreground); box-shadow: var(--shadow-lg); }
    .ag-rules-menu p { margin: 0 0 8px; color: var(--muted-foreground); font-size: 0.75rem; }
    .ag-rule { display: flex; align-items: center; gap: 8px; padding: 4px 0; font-size: 0.8125rem; }
    .ag-rule code { flex: 1; min-width: 0; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }

    .ag-more > summary { width: 1.75rem; padding: 0; justify-content: center; }
    .ag-more .ag-rules-menu { display: grid; gap: 1px; width: 15.5rem; padding: 5px; }
    .ag-more .ag-rules-menu > * { display: flex; align-items: center; gap: 9px; width: 100%; padding: 7px 9px; border: 0; border-radius: var(--radius-md); background: transparent; color: var(--popover-foreground); font: inherit; font-size: 0.8125rem; text-align: left; text-decoration: none; cursor: pointer; }
    .ag-more .ag-rules-menu > [hidden] { display: none; }
    .ag-more .ag-rules-menu > *:hover, .ag-more .ag-rules-menu > *:focus-visible { background: var(--ghost-hover); }
    .ag-more .ag-rules-menu svg.icon { flex: none; color: var(--muted-foreground); }
    .ag-more .is-danger, .ag-more .is-danger svg.icon { color: var(--destructive) !important; }
    .ag-check { margin-left: auto; visibility: hidden; }
    [aria-checked="true"] > .ag-check { visibility: visible; }
    .ag-rename { flex: 1; height: 1.875rem; }
    .ag-context { display: inline-flex; align-items: center; gap: 6px; height: 1.75rem; padding: 0 8px; border: 0; border-radius: 999px; background: transparent; color: var(--muted-foreground); font: inherit; font-size: 0.75rem; font-variant-numeric: tabular-nums; cursor: pointer; }
    .ag-context[hidden] { display: none; }
    .ag-context:hover { background: var(--ghost-hover); color: var(--foreground); }
    .ag-context i { width: 14px; height: 14px; border-radius: 999px; background: conic-gradient(currentColor var(--full, 0%), color-mix(in oklab, currentColor 22%, transparent) 0); -webkit-mask: radial-gradient(closest-side, transparent 62%, #000 64%); mask: radial-gradient(closest-side, transparent 62%, #000 64%); }
    .ag-context.is-full { color: var(--warn); }

    .ag-thread { flex: 1; min-height: 0; overflow-y: auto; overscroll-behavior: contain; scroll-behavior: auto; outline: none; }
    .ag-col { width: 100%; max-width: 52rem; margin: 0 auto; padding: 0 20px; }
    .ag-items { display: flex; flex-direction: column; gap: 14px; padding-top: 24px; padding-bottom: 8px; }
    .ag-items:empty { display: none; }
    .ag-tail { min-height: 3.5rem; padding-top: 6px; padding-bottom: 24px; }

    /* a message of the person */
    .ag-user { display: flex; flex-direction: column; align-items: flex-end; gap: 4px; margin-top: 10px; }
    .ag-user-tools { display: flex; align-items: center; gap: 2px; min-height: 1.5rem; margin-bottom: -12px; color: var(--muted-foreground); font-size: 0.75rem; }
    .ag-user-tools > span { margin-right: 6px; }
    .ag-user-tools button, .ag-text-tools button { display: inline-flex; align-items: center; gap: 5px; height: 1.5rem; padding: 0 7px; border: 0; border-radius: var(--radius-sm); background: transparent; color: var(--muted-foreground); font: inherit; font-size: 0.75rem; cursor: pointer; opacity: 0; transition: opacity 0.12s ease; }
    .ag-user-tools button svg.icon, .ag-text-tools button svg.icon { width: 13px; height: 13px; }
    .ag-user:hover .ag-user-tools button, .ag-user-tools button:focus-visible, .ag-text:hover .ag-text-tools button, .ag-text-tools button:focus-visible { opacity: 1; }
    .ag-user-tools button:hover, .ag-text-tools button:hover { background: var(--ghost-hover); color: var(--foreground); }
    @media (hover: none) { .ag-user-tools button, .ag-text-tools button { opacity: 0.8; } }
    .ag-attached { display: flex; justify-content: flex-end; flex-wrap: wrap; gap: 6px; max-width: min(85%, 40rem); }
    .ag-attached-file { display: inline-flex; align-items: center; gap: 6px; max-width: 16rem; padding: 5px 9px; border: 1px solid var(--border); border-radius: var(--radius-md); background: var(--card); color: var(--foreground); font-size: 0.75rem; text-decoration: none; }
    .ag-attached-file.is-image { padding: 0; overflow: hidden; }
    .ag-attached-file img { display: block; max-width: 14rem; max-height: 10rem; object-fit: cover; }
    .ag-attached-file > span { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .ag-user:first-child { margin-top: 0; }
    .ag-bubble { max-width: min(85%, 40rem); padding: 9px 14px; border-radius: 18px 18px 4px 18px; background: var(--secondary); color: var(--secondary-foreground); font-size: 0.9375rem; line-height: 1.55; white-space: pre-wrap; overflow-wrap: anywhere; }
    .ag-user.is-pending .ag-bubble { opacity: 0.6; }
    .ag-skillchip { display: inline-block; margin-right: 2px; padding: 0 7px; border-radius: 999px; background: color-mix(in oklab, var(--violet-fill) 18%, transparent); color: var(--violet); font-family: var(--font-mono); font-size: 0.8125rem; font-weight: 500; }

    /* a reply */
    .ag-text { min-width: 0; }
    .ag-text.markdown { font-size: 0.9375rem; line-height: 1.65; }
    .ag-text.markdown h1 { font-size: 1.3rem; }
    .ag-text.markdown h2 { margin-top: 1.4rem; padding-bottom: 0; border-bottom: 0; font-size: 1.12rem; }
    .ag-text.markdown h3 { margin-top: 1.1rem; font-size: 1rem; }
    .ag-text.markdown pre { font-size: 0.8125rem; }
    .ag-text-tools { display: flex; margin: 0 0 -14px -7px; height: 1.5rem; }
    .ag-pre { position: relative; }
    .ag-pre > .ag-copy { position: absolute; top: 6px; right: 6px; display: grid; place-items: center; width: 1.625rem; height: 1.625rem; padding: 0; border: 1px solid var(--border); border-radius: var(--radius-sm); background: var(--background); color: var(--muted-foreground); opacity: 0; cursor: pointer; transition: opacity 0.12s ease; }
    .ag-pre:hover > .ag-copy, .ag-pre > .ag-copy:focus-visible { opacity: 1; }
    .ag-pre > .ag-copy svg.icon { width: 13px; height: 13px; }
    @media (hover: none) { .ag-pre > .ag-copy { opacity: 0.8; } }
    .ag-plain { font-size: 0.9375rem; line-height: 1.65; white-space: pre-wrap; overflow-wrap: anywhere; }
    .ag-live::after { content: ''; display: inline-block; width: 0.5em; height: 1.05em; margin-left: 2px; border-radius: 1px; background: var(--foreground); vertical-align: text-bottom; animation: term-blink 1.1s steps(1) infinite; }

    .ag-think { color: var(--muted-foreground); font-size: 0.8125rem; }
    .ag-think > summary { display: inline-flex; align-items: center; gap: 6px; list-style: none; cursor: pointer; }
    .ag-think > summary::-webkit-details-marker { display: none; }
    .ag-think > summary:hover { color: var(--foreground); }
    .ag-think-body { margin-top: 6px; padding-left: 12px; border-left: 2px solid var(--border); font-style: italic; line-height: 1.6; white-space: pre-wrap; overflow-wrap: anywhere; }

    /* a tool the agent ran */
    .ag-tool { border: 1px solid var(--border); border-radius: var(--radius-lg); background: var(--card); font-size: 0.8125rem; }
    .ag-tool > summary { display: grid; grid-template-columns: auto auto minmax(0, 1fr) auto auto; align-items: center; gap: 8px; min-height: 2.25rem; padding: 5px 10px; list-style: none; cursor: pointer; }
    .ag-tool > summary::-webkit-details-marker { display: none; }
    .ag-tool > summary:hover { background: color-mix(in oklab, var(--muted) 50%, transparent); border-radius: var(--radius-lg); }
    .ag-tool[open] > summary { border-bottom: 1px solid var(--border); border-radius: var(--radius-lg) var(--radius-lg) 0 0; }
    .ag-tool-ico { display: grid; place-items: center; width: 1.5rem; height: 1.5rem; border-radius: var(--radius-sm); background: var(--muted); color: var(--muted-foreground); }
    .ag-tool-ico svg.icon { width: 14px; height: 14px; }
    .ag-tool-name { font-weight: 600; white-space: nowrap; }
    .ag-tool-sum { min-width: 0; overflow: hidden; color: var(--muted-foreground); font-family: var(--font-mono); font-size: 0.75rem; text-overflow: ellipsis; white-space: nowrap; }
    .ag-tool-state { display: grid; place-items: center; width: 1rem; height: 1rem; color: var(--muted-foreground); }
    .ag-tool-state svg.icon { width: 14px; height: 14px; }
    .ag-tool.is-ok .ag-tool-state { color: var(--ok); }
    .ag-tool.is-err .ag-tool-state { color: var(--destructive); }
    .ag-tool.is-err { border-color: color-mix(in oklab, var(--destructive) 30%, var(--border)); }
    .ag-tool-caret { color: var(--muted-foreground); transition: transform 0.15s ease; }
    .ag-tool-caret svg.icon { width: 14px; height: 14px; }
    .ag-tool[open] > summary .ag-tool-caret { transform: rotate(90deg); }
    .ag-spin { width: 12px; height: 12px; border: 2px solid color-mix(in oklab, var(--foreground) 18%, transparent); border-top-color: var(--foreground); border-radius: 999px; animation: ag-spin 0.7s linear infinite; }
    .ag-tool-body { display: grid; gap: 10px; padding: 10px; min-width: 0; }
    .ag-tool-body:empty { display: none; }
    .ag-tool-note { margin: 0; color: var(--muted-foreground); }
    .ag-tool-kids { display: grid; gap: 8px; padding-left: 10px; border-left: 2px solid var(--border); }
    .ag-tool-kids:empty { display: none; }
    .ag-tool-kids .ag-text.markdown { font-size: 0.8125rem; }
    .ag-code { margin: 0; padding: 9px 11px; max-height: 20rem; overflow: auto; border-radius: var(--radius-md); background: var(--muted); font-family: var(--font-mono); font-size: 0.75rem; line-height: 1.55; white-space: pre-wrap; overflow-wrap: anywhere; }
    .ag-kv { display: grid; grid-template-columns: max-content minmax(0, 1fr); gap: 3px 12px; margin: 0; font-size: 0.75rem; }
    .ag-kv dt { color: var(--muted-foreground); }
    .ag-kv dd { margin: 0; font-family: var(--font-mono); overflow-wrap: anywhere; white-space: pre-wrap; }
    .ag-out.term { border-radius: var(--radius-md); box-shadow: none; }
    .ag-out .term-body { max-height: 20rem; padding: 9px 11px; white-space: pre-wrap; overflow-wrap: anywhere; }
    .ag-out.is-err { border-color: color-mix(in oklab, #ff7b72 50%, var(--term-line)); }
    .ag-diff { margin: 0; max-height: 22rem; overflow: auto; border: 1px solid var(--border); border-radius: var(--radius-md); font-family: var(--font-mono); font-size: 0.75rem; line-height: 1.55; }
    .ag-diff-path { padding: 5px 10px; border-bottom: 1px solid var(--border); background: var(--muted); color: var(--muted-foreground); font-family: var(--font-mono); font-size: 0.75rem; overflow-wrap: anywhere; }
    .ag-diff-line { position: relative; display: block; min-height: 1.55em; padding: 0 10px 0 4.25rem; white-space: pre-wrap; overflow-wrap: anywhere; }
    .ag-diff-line::before { content: attr(data-n); position: absolute; left: 0; width: 2.75rem; color: var(--muted-foreground); font-variant-numeric: tabular-nums; text-align: right; opacity: 0.75; user-select: none; }
    .ag-diff-line::after { content: attr(data-s); position: absolute; left: 3.25rem; user-select: none; }
    .ag-diff-line.is-del { background: color-mix(in oklab, var(--danger-fill) 14%, transparent); }
    .ag-diff-line.is-add { background: color-mix(in oklab, var(--ok-fill) 16%, transparent); }
    .ag-diff-line.is-more { color: var(--muted-foreground); font-style: italic; }
    .ag-diff-all { display: block; width: 100%; padding: 6px; border: 0; border-top: 1px solid var(--border); background: var(--muted); color: var(--muted-foreground); font: inherit; cursor: pointer; }
    .ag-diff-all:hover { color: var(--foreground); }
    .ag-tool-detail { display: grid; gap: 10px; min-width: 0; }
    .ag-tool-detail:empty { display: none; }
    .ag-tool-count { margin-left: 8px; font-variant-numeric: tabular-nums; }
    .ag-tool-count i { margin-right: 5px; font-style: normal; color: var(--ok); }
    .ag-tool-count b { margin-right: 5px; font-weight: 500; }
    .ag-tool-count b.is-add { color: var(--ok); }
    .ag-tool-count b.is-del { color: var(--destructive); }
    .ag-tool-report { white-space: pre-wrap; overflow-wrap: anywhere; line-height: 1.6; }
    .ag-shots { display: flex; flex-wrap: wrap; gap: 8px; }
    .ag-shots img { display: block; max-width: min(100%, 26rem); max-height: 18rem; border: 1px solid var(--border); border-radius: var(--radius-md); }

    /* the to-do list of the agent */
    .ag-todo { padding: 10px 12px; border: 1px solid var(--border); border-radius: var(--radius-lg); background: var(--card); font-size: 0.8125rem; }
    .ag-todo-head { display: flex; align-items: center; gap: 8px; margin-bottom: 6px; font-weight: 600; }
    .ag-todo-head span { margin-left: auto; color: var(--muted-foreground); font-weight: 400; font-variant-numeric: tabular-nums; }
    .ag-todo ul { display: grid; gap: 3px; margin: 0; padding: 0; list-style: none; }
    .ag-todo li { display: grid; grid-template-columns: 1rem minmax(0, 1fr); align-items: start; gap: 8px; }
    .ag-todo-box { display: grid; place-items: center; width: 14px; height: 14px; margin-top: 3px; border: 1.5px solid var(--status-todo); border-radius: 4px; }
    .ag-todo li.is-doing .ag-todo-box { border-color: var(--status-planned); border-radius: 999px; border-top-color: transparent; animation: ag-spin 0.9s linear infinite; }
    .ag-todo li.is-done .ag-todo-box { border-color: var(--status-done); background: var(--status-done); color: #fff; }
    .ag-todo li.is-done .ag-todo-box svg.icon { width: 10px; height: 10px; stroke-width: 3; }
    .ag-todo li.is-done span:last-child { color: var(--muted-foreground); text-decoration: line-through; }
    .ag-todo li.is-doing span:last-child { font-weight: 500; }

    /* what the agent asked, and what it was told */
    .ag-asked { display: grid; gap: 6px; padding: 9px 12px; border: 1px dashed var(--border); border-radius: var(--radius-lg); font-size: 0.8125rem; }
    .ag-asked-head { display: flex; align-items: center; gap: 8px; min-width: 0; }
    .ag-asked-head strong { flex: none; }
    .ag-asked-head code { min-width: 0; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .ag-asked-state { margin-left: auto; flex: none; padding: 1px 8px; border-radius: 999px; background: var(--muted); color: var(--muted-foreground); font-size: 0.6875rem; font-weight: 500; white-space: nowrap; }
    .ag-asked.is-allow .ag-asked-state { background: color-mix(in oklab, var(--ok-fill) 18%, transparent); color: var(--ok); }
    .ag-asked.is-deny .ag-asked-state { background: color-mix(in oklab, var(--danger-fill) 16%, transparent); color: var(--destructive); }
    .ag-asked.is-wait .ag-asked-state { background: color-mix(in oklab, var(--warn-fill) 20%, transparent); color: var(--warn); }
    .ag-asked dl { display: grid; gap: 4px; margin: 0; }
    .ag-asked dt { color: var(--muted-foreground); }
    .ag-asked dd { margin: 0 0 4px; font-weight: 500; overflow-wrap: anywhere; }
    .ag-asked-note { margin: 0; color: var(--muted-foreground); overflow-wrap: anywhere; }

    .ag-notice { display: grid; grid-template-columns: auto minmax(0, 1fr); gap: 8px; padding: 9px 12px; border: 1px solid var(--border); border-radius: var(--radius-lg); font-size: 0.8125rem; line-height: 1.55; overflow-wrap: anywhere; }
    .ag-notice svg.icon { margin-top: 2px; }
    .ag-notice.is-info { border-color: transparent; padding: 0; color: var(--muted-foreground); }
    .ag-notice.is-warn { border-color: color-mix(in oklab, var(--warn-fill) 40%, var(--border)); color: var(--warn); }
    .ag-notice.is-error { border-color: color-mix(in oklab, var(--destructive) 35%, var(--border)); background: color-mix(in oklab, var(--destructive) 5%, transparent); color: var(--destructive); }
    .ag-notice code { color: inherit; }

    .ag-result { display: flex; align-items: center; gap: 6px; padding-bottom: 6px; color: var(--muted-foreground); font-size: 0.75rem; font-variant-numeric: tabular-nums; }
    .ag-result svg.icon { width: 13px; height: 13px; }
    .ag-result.is-ok svg.icon { color: var(--ok); }
    .ag-result::after { content: ''; flex: 1; height: 1px; margin-left: 6px; background: var(--border); }

    .ag-divider { display: flex; align-items: center; gap: 10px; color: var(--muted-foreground); font-size: 0.75rem; }
    .ag-divider::before, .ag-divider::after { content: ''; flex: 1; height: 1px; background: var(--border); }

    .ag-working { display: inline-flex; align-items: center; gap: 10px; color: var(--muted-foreground); font-size: 0.8125rem; }
    .ag-dots { display: inline-flex; gap: 4px; }
    .ag-dots i { width: 6px; height: 6px; border-radius: 999px; background: currentColor; animation: ag-bounce 1.2s ease-in-out infinite; }
    .ag-dots i:nth-child(2) { animation-delay: 0.15s; }
    .ag-dots i:nth-child(3) { animation-delay: 0.3s; }
    .ag-working time { font-variant-numeric: tabular-nums; }

    /* the empty chat */
    /* Centred while there is room; from its top, and all of it within reach, when there is not. */
    .ag-hero { display: flex; flex-direction: column; gap: 22px; min-height: 100%; padding-top: 10px; padding-bottom: 10px; }
    .ag-hero::before, .ag-hero::after { content: ''; flex: 1; }
    .ag-hero-mark { display: grid; place-items: center; width: 3rem; height: 3rem; border-radius: var(--radius-xl); background: var(--primary); color: var(--primary-foreground); box-shadow: var(--shadow-md); }
    .ag-hero-mark svg.icon { width: 24px; height: 24px; }
    .ag-hero h2 { margin: 0 0 6px; font-size: 1.625rem; font-weight: 600; letter-spacing: -0.025em; }
    .ag-hero p { margin: 0; max-width: 60ch; color: var(--muted-foreground); line-height: 1.6; }
    .ag-starters { display: grid; grid-template-columns: repeat(auto-fill, minmax(13.5rem, 1fr)); gap: 8px; }
    .ag-starter { display: grid; grid-template-columns: auto minmax(0, 1fr); align-items: center; gap: 2px 10px; padding: 10px 12px; border: 1px solid var(--border); border-radius: var(--radius-lg); background: var(--card); color: var(--foreground); font: inherit; text-align: left; cursor: pointer; box-shadow: var(--shadow-xs); transition: border-color 0.12s ease, background-color 0.12s ease, transform 0.12s ease; }
    .ag-starter:hover { border-color: var(--ring); background: var(--outline-hover); transform: translateY(-1px); }
    .ag-starter svg.icon { grid-row: span 2; color: var(--muted-foreground); }
    .ag-starter strong { font-size: 0.8125rem; font-weight: 600; }
    .ag-starter span { color: var(--muted-foreground); font-size: 0.75rem; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }

    .ag-jump { position: absolute; left: 50%; bottom: 0; z-index: 5; display: inline-flex; align-items: center; gap: 6px; height: 1.875rem; padding: 0 12px; border: 1px solid var(--border); border-radius: 999px; background: var(--popover); color: var(--foreground); font: inherit; font-size: 0.75rem; font-weight: 500; box-shadow: var(--shadow-md); transform: translate(-50%, -12px); cursor: pointer; }
    .ag-jump svg.icon { width: 13px; height: 13px; transform: rotate(180deg); }
    .ag-jump-anchor { position: relative; height: 0; }

    /* ---- the dock: what is asked, and the composer ---- */
    .ag-dock { flex: none; padding: 0 0 14px; background: linear-gradient(to bottom, transparent, var(--background) 18px); }
    .ag-dock .ag-col { display: grid; grid-template-columns: minmax(0, 1fr); gap: 8px; }
    .ag-banner { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; padding: 8px 12px; border: 1px solid color-mix(in oklab, var(--warn-fill) 40%, var(--border)); border-radius: var(--radius-lg); background: color-mix(in oklab, var(--warn-fill) 8%, var(--background)); color: var(--warn); font-size: 0.8125rem; }
    .ag-banner span { flex: 1; min-width: 12rem; }
    .ag-banner code { color: inherit; }
    .ag-banner.is-error { border-color: color-mix(in oklab, var(--destructive) 35%, var(--border)); background: color-mix(in oklab, var(--destructive) 6%, var(--background)); color: var(--destructive); }

    .ag-card { display: grid; gap: 12px; padding: 14px; border: 1px solid var(--ring); border-radius: var(--radius-xl); background: var(--card); box-shadow: var(--shadow-lg); animation: ag-rise 0.18s ease-out; }
    .ag-card:focus { outline: none; }
    .ag-card.is-permission { border-color: color-mix(in oklab, var(--warn-fill) 55%, var(--border)); }
    .ag-card-head { display: flex; align-items: center; gap: 8px; min-width: 0; font-size: 0.875rem; }
    .ag-card-head svg.icon { flex: none; color: var(--muted-foreground); }
    .ag-card.is-permission .ag-card-head svg.icon { color: var(--warn); }
    .ag-card-head strong { min-width: 0; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .ag-card-chip { flex: none; padding: 1px 8px; border-radius: 999px; background: var(--muted); color: var(--muted-foreground); font-size: 0.6875rem; font-weight: 500; }
    .ag-card-step { margin-left: auto; flex: none; color: var(--muted-foreground); font-size: 0.75rem; font-variant-numeric: tabular-nums; }
    .ag-card-q { margin: 0; font-size: 0.9375rem; font-weight: 500; line-height: 1.5; overflow-wrap: anywhere; }
    .ag-card-hint { margin: 0; color: var(--muted-foreground); font-size: 0.8125rem; overflow-wrap: anywhere; }
    .ag-card-plan { max-height: 40vh; overflow: auto; padding: 12px 14px; border: 1px solid var(--border); border-radius: var(--radius-lg); background: var(--background); }
    .ag-opts { display: grid; gap: 6px; max-height: 40vh; overflow-y: auto; }
    .ag-opt { display: grid; grid-template-columns: auto minmax(0, 1fr) auto; align-items: center; gap: 10px; width: 100%; padding: 8px 10px; border: 1px solid var(--border); border-radius: var(--radius-lg); background: var(--outline-bg); color: var(--foreground); font: inherit; text-align: left; cursor: pointer; transition: border-color 0.1s ease, background-color 0.1s ease; }
    .ag-opt:hover { background: var(--outline-hover); }
    .ag-opt.is-on { border-color: var(--primary); background: color-mix(in oklab, var(--primary) 6%, transparent); box-shadow: 0 0 0 1px var(--primary); }
    .ag-opt-key { display: grid; place-items: center; width: 1.375rem; height: 1.375rem; border-radius: var(--radius-sm); background: var(--muted); color: var(--muted-foreground); font-size: 0.6875rem; font-weight: 600; }
    .ag-opt.is-on .ag-opt-key { background: var(--primary); color: var(--primary-foreground); }
    .ag-opt-text { display: grid; gap: 1px; min-width: 0; }
    .ag-opt-text strong { font-size: 0.8125rem; font-weight: 600; overflow-wrap: anywhere; }
    .ag-opt-text span { color: var(--muted-foreground); font-size: 0.75rem; line-height: 1.45; overflow-wrap: anywhere; }
    .ag-opt-mark { display: grid; place-items: center; width: 1rem; height: 1rem; color: var(--primary); opacity: 0; }
    .ag-opt.is-on .ag-opt-mark { opacity: 1; }
    .ag-card-actions { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; }
    .ag-card-actions .ag-space { flex: 1; }
    .ag-card-actions .btn { max-width: 100%; }
    .ag-card-actions .btn span { min-width: 0; overflow: hidden; text-overflow: ellipsis; }

    .ag-queue { display: grid; gap: 4px; }
    .ag-queued { display: flex; align-items: center; gap: 8px; padding: 5px 6px 5px 12px; border: 1px dashed var(--border); border-radius: var(--radius-lg); color: var(--muted-foreground); font-size: 0.8125rem; }
    .ag-queued span { flex: 1; min-width: 0; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .ag-queued .ag-spin { flex: none; }
    .ag-queued-now { flex: none; padding: 2px 8px; border: 1px solid var(--border); border-radius: 999px; background: var(--background); color: var(--foreground); font: inherit; font-size: 0.75rem; font-weight: 500; cursor: pointer; }
    .ag-queued-now:hover { background: var(--ghost-hover); }
    .ag-queued b { flex: none; color: var(--foreground); font-weight: 500; }

    .ag-composer { position: relative; display: grid; grid-template-columns: minmax(0, 1fr); gap: 4px; padding: 10px 10px 8px 14px; border: 1px solid var(--input); border-radius: 1.125rem; background: var(--card); box-shadow: var(--shadow-sm); transition: border-color 0.12s ease, box-shadow 0.12s ease; }
    .ag-composer:focus-within { border-color: var(--ring); box-shadow: 0 0 0 3px color-mix(in oklab, var(--ring) 35%, transparent), var(--shadow-sm); }
    .ag-input { display: block; width: 100%; min-height: 1.6rem; max-height: 14rem; padding: 2px 0; border: 0; outline: none; resize: none; background: transparent; color: var(--foreground); font: inherit; font-size: 0.9375rem; line-height: 1.55; }
    .ag-input::placeholder { color: var(--muted-foreground); }
    .ag-files { display: flex; flex-wrap: wrap; gap: 6px; margin: 0 0 4px -4px; }
    .ag-files[hidden] { display: none; }
    .ag-file { display: inline-flex; align-items: center; gap: 7px; max-width: 14rem; height: 2rem; padding: 0 5px 0 8px; border: 1px solid var(--border); border-radius: var(--radius-md); background: var(--background); font-size: 0.75rem; }
    .ag-file.is-loading { opacity: 0.65; }
    .ag-file img { width: 1.375rem; height: 1.375rem; margin-left: -3px; border-radius: var(--radius-sm); object-fit: cover; }
    .ag-file > span:not(.ag-spin) { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .ag-file button { display: grid; place-items: center; width: 1.25rem; height: 1.25rem; padding: 0; border: 0; border-radius: var(--radius-sm); background: transparent; color: var(--muted-foreground); cursor: pointer; }
    .ag-file button:hover { background: var(--ghost-hover); color: var(--foreground); }
    .ag-file button svg.icon { width: 12px; height: 12px; }
    .ag-attach { display: grid; place-items: center; flex: none; width: 1.875rem; height: 1.875rem; margin-left: -7px; padding: 0; border: 0; border-radius: 999px; background: transparent; color: var(--muted-foreground); cursor: pointer; }
    .ag-attach:hover { background: var(--ghost-hover); color: var(--foreground); }
    .ag-pane.is-drop::after { content: 'Drop the files to attach them'; position: absolute; inset: 10px; z-index: 30; display: grid; place-items: center; border: 2px dashed var(--ring); border-radius: var(--radius-xl); background: color-mix(in oklab, var(--background) 88%, transparent); font-weight: 500; pointer-events: none; }
    .ag-bar { display: flex; align-items: center; gap: 4px; min-width: 0; }
    .ag-picks { display: flex; align-items: center; gap: 2px; flex: 1; min-width: 0; overflow-x: auto; scrollbar-width: none; }
    .ag-picks::-webkit-scrollbar { display: none; }
    select.ag-pick { flex: none; width: auto; max-width: 11rem; field-sizing: content; height: 1.75rem; padding: 0 24px 0 9px; border: 1px solid transparent; border-radius: 999px; background-color: transparent; background-position: right 6px center; background-size: 14px 14px; color: var(--muted-foreground); font: inherit; font-size: 0.75rem; font-weight: 500; cursor: pointer; }
    select.ag-pick:hover { background-color: var(--ghost-hover); color: var(--foreground); }
    select.ag-pick:focus-visible { outline: none; border-color: var(--ring); }
    select.ag-pick.is-danger { color: var(--destructive); }
    select.ag-pick[hidden] { display: none; }
    .ag-send { display: grid; place-items: center; flex: none; width: 2rem; height: 2rem; padding: 0; border: 0; border-radius: 999px; background: var(--primary); color: var(--primary-foreground); cursor: pointer; transition: opacity 0.12s ease, transform 0.12s ease, background-color 0.12s ease; }
    .ag-send:hover { transform: scale(1.05); }
    .ag-send[disabled] { opacity: 0.35; cursor: default; transform: none; }
    .ag-send.is-stop { background: var(--destructive); color: #fff; }
    .ag-foot { display: flex; gap: 12px; justify-content: space-between; margin: 0; padding: 0 6px; font-size: 0.6875rem; }
    .ag-foot span:first-child { min-width: 0; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .ag-foot span:last-child { flex: none; }

    .ag-slash { position: absolute; left: 0; right: 0; bottom: calc(100% + 8px); z-index: 15; display: grid; gap: 2px; max-height: 18rem; padding: 6px; overflow-y: auto; border: 1px solid var(--border); border-radius: var(--radius-lg); background: var(--popover); color: var(--popover-foreground); box-shadow: var(--shadow-lg); }
    .ag-slash-item { display: grid; grid-template-columns: minmax(0, auto) minmax(0, 1fr) auto; align-items: baseline; gap: 10px; padding: 6px 8px; border: 0; border-radius: var(--radius-md); background: transparent; color: inherit; font: inherit; text-align: left; cursor: pointer; }
    .ag-slash-item.is-on { background: var(--accent); color: var(--accent-foreground); }
    .ag-slash-item code { padding: 0; background: transparent; font-size: 0.8125rem; font-weight: 500; white-space: nowrap; }
    .ag-slash-item span { min-width: 0; overflow: hidden; color: var(--muted-foreground); font-size: 0.75rem; text-overflow: ellipsis; white-space: nowrap; }
    .ag-slash-item em { color: var(--muted-foreground); font-size: 0.6875rem; font-style: normal; }

    /* ---- agents & accounts ---- */
    .ag-dialog { width: min(46rem, calc(100vw - 24px)); max-height: min(90vh, 52rem); padding: 0; border: 1px solid var(--border); border-radius: var(--radius-xl); background: var(--background); color: var(--foreground); box-shadow: var(--shadow-xl); }
    .ag-dialog::backdrop { background: var(--overlay); }
    .ag-dialog-head { position: sticky; top: 0; z-index: 2; display: flex; align-items: flex-start; gap: 12px; padding: 18px 20px 14px; border-bottom: 1px solid var(--border); background: var(--background); }
    .ag-dialog-head h3 { margin: 0 0 2px; font-size: 1.0625rem; }
    .ag-dialog-head p { margin: 0; color: var(--muted-foreground); font-size: 0.8125rem; }
    .ag-dialog-head > div { flex: 1; min-width: 0; }
    .ag-dialog-body { display: grid; gap: 12px; padding: 16px 20px 20px; }
    .ag-rewind { width: min(32rem, calc(100vw - 24px)); }
    .ag-rewind ul { display: grid; gap: 4px; max-height: 40vh; margin: 0; padding: 0; overflow-y: auto; list-style: none; font-size: 0.8125rem; overflow-wrap: anywhere; }
    .ag-rewind p { margin: 0; font-size: 0.8125rem; }
    .ag-rewind-foot { position: sticky; bottom: 0; display: flex; justify-content: flex-end; gap: 8px; padding: 12px 20px; border-top: 1px solid var(--border); background: var(--background); }
    .ag-acct { display: grid; gap: 12px; padding: 14px; border: 1px solid var(--border); border-radius: var(--radius-lg); background: var(--card); }
    .ag-acct-head { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; }
    .ag-acct-head strong { font-size: 0.9375rem; }
    .ag-acct-head small { color: var(--muted-foreground); font-size: 0.75rem; }
    .ag-acct-pills { display: flex; gap: 6px; flex-wrap: wrap; margin-left: auto; }
    .ag-pill { display: inline-flex; align-items: center; gap: 6px; padding: 1px 8px; border: 1px solid var(--border); border-radius: 999px; color: var(--muted-foreground); font-size: 0.6875rem; font-weight: 500; white-space: nowrap; }
    .ag-pill::before { content: ''; width: 6px; height: 6px; border-radius: 999px; background: var(--status-todo); }
    .ag-pill.is-ok::before { background: var(--status-done); }
    .ag-pill.is-off::before { background: var(--danger-fill); }
    .ag-pill.is-warn::before { background: var(--warn-fill); }
    .ag-acct-run { display: grid; gap: 8px; margin: 0; padding: 0; border: 0; }
    .ag-acct-run legend { padding: 0; margin-bottom: 4px; color: var(--muted-foreground); font-size: 0.75rem; font-weight: 500; }
    .ag-choice { display: grid; grid-template-columns: auto minmax(0, 1fr); gap: 2px 10px; align-items: start; padding: 9px 11px; border: 1px solid var(--border); border-radius: var(--radius-md); cursor: pointer; }
    .ag-choice:has(input:checked) { border-color: var(--primary); box-shadow: 0 0 0 1px var(--primary); }
    .ag-choice input { margin-top: 3px; }
    .ag-choice strong { font-size: 0.8125rem; font-weight: 600; }
    .ag-choice span { grid-column: 2; color: var(--muted-foreground); font-size: 0.75rem; line-height: 1.5; }
    .ag-choice .ag-keyrow { grid-column: 2; display: flex; gap: 8px; align-items: center; flex-wrap: wrap; margin-top: 6px; }
    .ag-choice .ag-keyrow .control { flex: 1; min-width: 12rem; height: 2rem; font-family: var(--font-mono); font-size: 0.8125rem; }
    .ag-cmd { display: flex; align-items: center; gap: 8px; min-width: 0; padding: 5px 6px 5px 10px; border-radius: var(--radius-md); background: var(--muted); font-size: 0.75rem; }
    .ag-cmd span { flex: none; color: var(--muted-foreground); }
    .ag-cmd code { flex: 1; min-width: 0; padding: 0; overflow-x: auto; background: transparent; white-space: nowrap; scrollbar-width: none; }
    .ag-cmd button { flex: none; display: grid; place-items: center; width: 1.5rem; height: 1.5rem; padding: 0; border: 0; border-radius: var(--radius-sm); background: transparent; color: var(--muted-foreground); cursor: pointer; }
    .ag-cmd button:hover { background: var(--background); color: var(--foreground); }
    .ag-cmd button svg.icon { width: 13px; height: 13px; }
    /* the sign-in of a command line: its own, on a terminal of the page */
    .ag-signin { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; }
    .ag-signin .ag-cmd { flex: 1; min-width: 14rem; }
    .ag-login { display: grid; gap: 8px; }
    .ag-login-term { position: relative; border-radius: var(--radius-md); box-shadow: none; cursor: text; }
    .ag-login-term:focus-within { border-color: var(--a4); box-shadow: 0 0 0 1px var(--a4); }
    .ag-login-term .term-body { min-height: 9rem; max-height: 19rem; padding: 10px 12px 12px; white-space: pre-wrap; overflow-wrap: anywhere; }
    /* what takes the keys: there, and never seen */
    .ag-login-keys { position: absolute; left: 0; bottom: 0; width: 1px; height: 1px; padding: 0; border: 0; opacity: 0; resize: none; font-size: 16px; pointer-events: none; }
    .ag-login-foot { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; }
    .ag-login-foot .hint { flex: 1; min-width: 12rem; margin: 0; }
    .ag-login-foot .hint.is-error { color: var(--destructive); }
    .ag-login-foot .hint.is-ok { color: var(--ok); }
    .term-cursor { position: relative; display: inline-block; width: 0; height: 1.3em; vertical-align: text-bottom; }
    .term-cursor::after { content: ''; position: absolute; left: 0; top: 0; box-sizing: border-box; width: 1ch; height: 100%; border: 1px solid var(--term-dim); border-radius: 1px; }
    .ag-login-term:focus-within .term-cursor::after { border-color: var(--term-fg); background: var(--term-fg); opacity: 0.8; animation: term-blink 1.1s steps(1) infinite; }
    .ag-acct-foot { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; }
    .ag-acct-foot .hint { flex: 1; min-width: 10rem; margin: 0; }
    .ag-acct-foot .hint.is-error { color: var(--destructive); }
    .ag-acct-foot .hint.is-ok { color: var(--ok); }

    @keyframes ag-pulse { 50% { opacity: 0.3; } }
    @keyframes ag-spin { to { transform: rotate(360deg); } }
    @keyframes ag-bounce { 0%, 60%, 100% { opacity: 0.25; transform: translateY(0); } 30% { opacity: 1; transform: translateY(-3px); } }
    @keyframes ag-rise { from { opacity: 0; transform: translateY(6px); } }

    @media (max-width: 899px) {
        .ag { grid-template-columns: minmax(0, 1fr); }
        .ag-rail { position: absolute; inset: 0 auto 0 0; z-index: 20; width: min(86vw, 19rem); background: var(--background); box-shadow: var(--shadow-xl); transform: translateX(-104%); transition: transform 0.2s ease; }
        .ag.is-rail-open .ag-rail { transform: none; }
        .ag-rail-toggle { display: inline-grid; }
        .ag-col { padding: 0 12px; }
        .ag-conv-del { opacity: 1; }
        .ag-foot span:last-child { display: none; }
        .ag-head { padding: 6px 12px; }
        /* What the agent may do comes before which model does it, and what is out of sight fades out. */
        .ag-pick[data-pick="mode"] { order: -1; }
        .ag-pick[data-pick="agent"] { order: -2; }
        .ag-picks { padding-right: 18px; -webkit-mask: linear-gradient(to left, transparent, #000 22px); mask: linear-gradient(to left, transparent, #000 22px); }
        .ag-head-title span { display: none; }
        .ag-starters { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .ag-hero h2 { font-size: 1.375rem; }
    }

    @media (max-width: 479px) {
        .ag-starter span { display: none; }
    }

    @media (prefers-reduced-motion: reduce) {
        .ag-live::after, .ag-dots i, .ag-spin, .ag-status::before, .ag-conv-dot, .ag-card, .ag-todo-box, .term-cursor::after { animation: none !important; }
    }
</style>
@endpush

@section('content')
    <div class="ag" data-agent data-base="{{ route('larapilot.dashboard.agent') }}">
        <aside class="ag-rail" aria-label="Chats">
            <div class="ag-rail-head">
                <button type="button" class="btn outline block" data-new>@include('larapilot::dashboard.partials.icon', ['name' => 'plus'])New chat</button>
            </div>
            <div class="ag-rail-list" data-list></div>
            <div class="ag-rail-foot">
                <button type="button" class="ag-rail-link" data-accounts>@include('larapilot::dashboard.partials.icon', ['name' => 'key'])Agents &amp; accounts<span class="ag-warn-dot" data-accounts-dot hidden></span></button>
            </div>
        </aside>

        <section class="ag-pane" aria-label="Chat">
            <header class="ag-head">
                <button type="button" class="icon-btn ghost ag-rail-toggle" data-rail-toggle aria-label="Show the chats">@include('larapilot::dashboard.partials.icon', ['name' => 'menu'])</button>
                <div class="ag-head-title"><strong data-title>New chat</strong><span data-meta></span></div>
                <div class="ag-head-actions">
                    <span class="ag-status" data-status hidden></span>
                    <button type="button" class="ag-context" data-context hidden><i aria-hidden="true"></i><span></span></button>
                    <details class="ag-rules" data-rules hidden>
                        <summary title="What this chat may always run without asking">@include('larapilot::dashboard.partials.icon', ['name' => 'lock'])<span data-rules-count></span></summary>
                        <div class="ag-rules-menu">
                            <p>Always allowed in this chat. Remove one and the agent asks again.</p>
                            <div data-rules-list></div>
                        </div>
                    </details>
                    <details class="ag-rules ag-more" data-more hidden>
                        <summary title="More" aria-label="More about this chat">@include('larapilot::dashboard.partials.icon', ['name' => 'more'])</summary>
                        <div class="ag-rules-menu" role="menu">
                            <button type="button" role="menuitem" data-rename>@include('larapilot::dashboard.partials.icon', ['name' => 'pencil'])Rename</button>
                            <a role="menuitem" data-export href="#">@include('larapilot::dashboard.partials.icon', ['name' => 'download'])Save as Markdown</a>
                            <button type="button" role="menuitemcheckbox" aria-checked="false" data-notify>@include('larapilot::dashboard.partials.icon', ['name' => 'info'])Notify me when it needs me<span class="ag-check">@include('larapilot::dashboard.partials.icon', ['name' => 'check'])</span></button>
                            <button type="button" role="menuitem" class="is-danger" data-remove>@include('larapilot::dashboard.partials.icon', ['name' => 'trash'])Delete</button>
                        </div>
                    </details>
                </div>
            </header>

            <div class="ag-thread" data-thread tabindex="0" role="log" aria-live="polite" aria-label="Conversation">
                <div class="ag-col ag-hero" data-hero>
                    <div class="ag-hero-mark">@include('larapilot::dashboard.partials.icon', ['name' => 'agent'])</div>
                    <div>
                        <h2>What are we building?</h2>
                        <p>Talk to the coding agent installed on this machine — Claude Code, Cursor, or Codex — on your own plan or API key. It works in this project, with every Larapilot skill a slash away, and asks you here before it acts.</p>
                    </div>
                    @if ($starters !== [])
                        <div class="ag-starters">
                            @foreach ($starters as $starter)
                                <button type="button" class="ag-starter" data-starter="/{{ $starter['skill'] }} ">
                                    @include('larapilot::dashboard.partials.icon', ['name' => $starter['icon']])
                                    <strong>{{ $starter['title'] }}</strong>
                                    <span>{{ $starter['hint'] }}</span>
                                </button>
                            @endforeach
                        </div>
                    @endif
                </div>
                <div class="ag-col ag-items" data-items></div>
                <div class="ag-col ag-tail" data-tail></div>
            </div>

            <div class="ag-jump-anchor"><button type="button" class="ag-jump" data-jump hidden>@include('larapilot::dashboard.partials.icon', ['name' => 'send'])Latest</button></div>

            <footer class="ag-dock">
                <div class="ag-col">
                    <div class="ag-banner" data-banner hidden></div>
                    <div class="ag-card" data-ask tabindex="-1" hidden></div>
                    <div class="ag-queue" data-tasks hidden></div>
                    <div class="ag-queue" data-queue hidden></div>
                    <form class="ag-composer" data-composer autocomplete="off">
                        <div class="ag-slash" data-slash role="listbox" aria-label="Skills" hidden></div>
                        <div class="ag-files" data-files hidden></div>
                        <textarea class="ag-input" data-input rows="1" placeholder="Ask the agent, type / for a skill, @ for a file…" aria-label="Message" maxlength="{{ $boot['limit'] }}"></textarea>
                        <div class="ag-bar">
                            <button type="button" class="ag-attach" data-attach aria-label="Attach files" title="Attach files — or paste, or drop them here">@include('larapilot::dashboard.partials.icon', ['name' => 'plus'])</button>
                            <input type="file" data-file-input multiple hidden>
                            <div class="ag-picks">
                                <select class="ag-pick" data-pick="agent" aria-label="Agent" title="The agent that answers"></select>
                                <select class="ag-pick" data-pick="model" aria-label="Model" title="Model"></select>
                                <select class="ag-pick" data-pick="mode" aria-label="Mode" title="What the agent may do"></select>
                                <select class="ag-pick" data-pick="effort" aria-label="Effort" title="How hard the model thinks"></select>
                            </div>
                            <button type="submit" class="ag-send" data-send aria-label="Send" title="Send (Enter)" disabled>
                                <span data-send-icon="send">@include('larapilot::dashboard.partials.icon', ['name' => 'send'])</span>
                                <span data-send-icon="stop" hidden>@include('larapilot::dashboard.partials.icon', ['name' => 'stop'])</span>
                            </button>
                        </div>
                    </form>
                    <p class="ag-foot hint"><span data-foot-mode></span><span><kbd>/</kbd> skills · <kbd>@</kbd> files · <kbd>Shift</kbd> <kbd>Tab</kbd> mode · <kbd>Esc</kbd> stop</span></p>
                </div>
            </footer>
        </section>

        <dialog class="ag-dialog ag-rewind" data-rewind aria-labelledby="ag-rewind-title">
            <div class="ag-dialog-head">
                <div>
                    <h3 id="ag-rewind-title">Restore the files?</h3>
                    <p>What the agent edited goes back to how it was before this message. The conversation stays, and the agent is told.</p>
                </div>
                <button type="button" class="icon-btn ghost" data-rewind-close aria-label="Close">@include('larapilot::dashboard.partials.icon', ['name' => 'close'])</button>
            </div>
            <div class="ag-dialog-body" data-rewind-body></div>
            <div class="ag-rewind-foot">
                <button type="button" class="btn outline small" data-rewind-close>Cancel</button>
                <button type="button" class="btn small" data-rewind-go disabled>Restore the files</button>
            </div>
        </dialog>

        <dialog class="ag-dialog" data-dialog aria-labelledby="ag-dialog-title">
            <div class="ag-dialog-head">
                <div>
                    <h3 id="ag-dialog-title">Agents &amp; accounts</h3>
                    <p>Larapilot drives the command line you installed on this machine. Its sign-in is its own, here or in a terminal: Larapilot keeps no password, no code, and no token of your plan. An API key is kept encrypted in <code>.larapilot/agent/</code>, out of Git.</p>
                </div>
                <button type="button" class="btn outline small" data-recheck>@include('larapilot::dashboard.partials.icon', ['name' => 'refresh'])Check again</button>
                <button type="button" class="icon-btn ghost" data-dialog-close aria-label="Close">@include('larapilot::dashboard.partials.icon', ['name' => 'close'])</button>
            </div>
            <div class="ag-dialog-body" data-accounts-list></div>
        </dialog>
    </div>

    <script type="application/json" id="agent-boot">@json($boot)</script>
@endsection

@push('scripts')
@include('larapilot::dashboard.partials.agent-script')
@endpush
