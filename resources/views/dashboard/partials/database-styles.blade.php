{{-- Shared by the database list and the table page. --}}
<style>
    /* A row of its own: beside the title it would leave the text a narrow column. */
    .page-head > .db-dump { flex: 1 1 100%; gap: 10px 14px; }
    .db-dump .hint { margin: 0; }

    .db-check {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        color: var(--foreground);
        font-size: 0.84rem;
        cursor: pointer;
    }

    .db-check input { width: 16px; height: 16px; margin: 0; accent-color: var(--primary); }

    /* ---- the other downloads ---- */
    .db-more { position: relative; }
    .db-more > summary { list-style: none; user-select: none; }
    .db-more > summary::-webkit-details-marker { display: none; }
    .db-more > summary .icon { width: 14px; height: 14px; transform: rotate(90deg); transition: transform 0.15s ease; }
    .db-more[open] > summary .icon { transform: rotate(-90deg); }

    .db-more-list {
        position: absolute;
        z-index: 20;
        top: calc(100% + 6px);
        right: 0;
        display: grid;
        gap: 2px;
        width: min(320px, calc(100vw - 32px));
        padding: 6px;
        border: 1px solid var(--border);
        border-radius: var(--radius-md);
        background: var(--card);
        box-shadow: var(--shadow-lg);
    }

    .db-more-list button {
        display: grid;
        gap: 2px;
        width: 100%;
        padding: 9px 10px;
        border: 0;
        border-radius: var(--radius-sm);
        background: transparent;
        color: var(--foreground);
        font: inherit;
        text-align: left;
        cursor: pointer;
    }

    .db-more-list button:hover,
    .db-more-list button:focus-visible { background: var(--accent); }
    .db-more-list strong { font-size: 0.86rem; font-weight: 600; }
    .db-more-list small { color: var(--muted-foreground); font-size: 0.78rem; line-height: 1.45; }
    .db-more-list code { padding: 0; background: transparent; color: inherit; font-size: 0.74rem; }

    .db-conn { margin: -8px 0 20px; }
    .db-conn .chip { max-width: 100%; min-width: 0; }
    .db-conn .chip .icon { width: 15px; height: 15px; }
    .db-conn code { padding: 0; background: transparent; color: var(--foreground); font-size: 0.78rem; overflow-wrap: anywhere; }

    .db-error {
        padding: 20px;
        border-color: color-mix(in srgb, var(--danger-fill) 40%, var(--border));
    }

    .db-error h3 { margin: 0 0 6px; color: var(--danger); font-size: 1.05rem; }
    .db-error p { margin: 0 0 12px; color: var(--foreground); font-size: 0.9rem; }

    .db-error pre {
        margin: 0;
        padding: 12px 14px;
        border: 1px solid var(--border);
        border-radius: var(--radius-md);
        background: var(--muted);
        font-size: 0.8rem;
        line-height: 1.55;
        white-space: pre-wrap;
        overflow-wrap: anywhere;
    }

    .db-tag {
        flex: none;
        padding: 1px 8px;
        border-radius: 999px;
        background: var(--accent);
        color: var(--muted-foreground);
        font-size: 0.75rem;
        font-weight: 650;
    }

    .db-schema { color: var(--muted-foreground); font-weight: 450; }

    /* ---- tables / diagram, rows / structure ---- */
    .db-tabs { display: flex; gap: 6px; margin-bottom: 14px; flex-wrap: wrap; }

    .db-tabs a {
        display: inline-flex;
        align-items: center;
        gap: 7px;
        min-height: 36px;
        padding: 0 13px;
        border: 1px solid var(--border);
        border-radius: 999px;
        background: var(--card);
        color: var(--foreground);
        font-size: 0.84rem;
        font-weight: 550;
        text-decoration: none;
    }

    .db-tabs a .icon { width: 15px; height: 15px; color: var(--muted-foreground); }
    .db-tabs a:hover { border-color: var(--input); color: var(--foreground); }

    .db-tabs a[aria-current] {
        border-color: color-mix(in srgb, var(--primary) 45%, var(--border));
        background: var(--secondary);
        color: var(--accent-foreground);
        font-weight: 600;
    }

    .db-tabs a[aria-current] .icon { color: var(--primary); }

    /* ---- the list of tables ---- */
    .db-list { overflow: hidden; }
    .db-list-tools { padding: 12px 14px; border-bottom: 1px solid var(--border); }

    .db-list-head,
    .db-list-row {
        display: grid;
        grid-template-columns: minmax(0, 1fr) auto;
        gap: 12px;
        align-items: center;
        padding: 10px 14px;
    }

    .db-list-head {
        border-bottom: 1px solid var(--border);
        color: var(--muted-foreground);
        font-size: 0.75rem;
        font-weight: 650;
    }

    .db-list-row { border-top: 1px solid var(--border); color: inherit; text-decoration: none; }
    .db-list-head + .db-list-row { border-top: 0; }
    .db-list-row:hover { background: var(--muted); text-decoration: none; }

    .db-list-name {
        display: flex;
        align-items: center;
        gap: 11px;
        min-width: 0;
        color: var(--foreground);
        font-weight: 550;
    }

    .db-list-row:hover .db-list-name { color: var(--primary); }
    .db-list-name > .icon { color: var(--primary); }
    .db-list-label { min-width: 0; }

    .db-list-label > span {
        display: block;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }

    .db-list-label small {
        display: block;
        overflow: hidden;
        color: var(--muted-foreground);
        font-size: 0.76rem;
        font-weight: 400;
        text-overflow: ellipsis;
        white-space: nowrap;
    }

    .db-list-size { color: var(--muted-foreground); font-size: 0.82rem; font-variant-numeric: tabular-nums; white-space: nowrap; }
    .db-list-empty { margin: 0; padding: 28px 20px; color: var(--muted-foreground); text-align: center; }

    .db-list-foot {
        padding: 10px 16px;
        border-top: 1px solid var(--border);
        background: var(--muted);
        color: var(--muted-foreground);
        font-size: 0.78rem;
        font-variant-numeric: tabular-nums;
    }

    @media (min-width: 760px) {
        .db-list-head,
        .db-list-row { grid-template-columns: minmax(0, 1fr) 120px; padding: 9px 16px; }

        .db-list-size,
        .db-list-head-size { text-align: right; }
    }
</style>
