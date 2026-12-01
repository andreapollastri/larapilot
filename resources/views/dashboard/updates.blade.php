@extends('larapilot::dashboard.layout')

@section('title', 'Updates')

@php
    $status = (string) ($state['status'] ?? 'idle');
    $running = $status === 'running';
    $when = static fn (?string $at): string => $at ? \Illuminate\Support\Carbon::parse($at)->format('Y-m-d H:i') : '—';
@endphp

@push('styles')
@include('larapilot::dashboard.partials.terminal-styles')
<style>
    .upd-grid { display: grid; gap: 16px; grid-template-columns: minmax(0, 1fr); }
    @media (min-width: 960px) { .upd-grid { grid-template-columns: minmax(0, 3fr) minmax(0, 2fr); } }
    .upd-card { display: flex; flex-direction: column; gap: 16px; padding: 24px; }
    .upd-card h3 { display: flex; align-items: center; gap: 8px; margin: 0; font-size: 1rem; font-weight: 600; }
    .upd-card .hint { margin: 0; }
    .upd-links { margin: -4px 0 0; font-size: 0.8125rem; color: var(--muted-foreground); }
    .upd-links a { color: inherit; }
    .upd-links a:hover { color: var(--foreground); }
    .upd-version { display: flex; align-items: baseline; flex-wrap: wrap; gap: 6px 14px; }
    .upd-version strong { font-size: 2rem; font-weight: 600; letter-spacing: -0.02em; font-variant-numeric: tabular-nums; }
    .upd-facts { display: grid; grid-template-columns: max-content minmax(0, 1fr); gap: 6px 16px; margin: 0; font-size: 0.8125rem; }
    .upd-facts dt { color: var(--muted-foreground); }
    .upd-facts dd { margin: 0; }
    .upd-actions { display: flex; flex-wrap: wrap; gap: 8px; }
    .upd-actions form { margin: 0; }
    .pill { display: inline-flex; align-items: center; gap: 6px; padding: 1px 8px; border: 1px solid var(--border); border-radius: var(--radius-md); color: var(--muted-foreground); font-size: 0.75rem; font-weight: 500; white-space: nowrap; }
    .pill::before { content: ''; width: 7px; height: 7px; border-radius: 999px; background: var(--status-todo); }
    .pill.ok::before { background: var(--status-done); }
    .pill.warn::before { background: var(--warn-fill); }
    .pill.off::before { background: var(--danger-fill); }
    .pill.run::before { background: var(--primary); animation: upd-pulse 1.2s ease-in-out infinite; }
    @keyframes upd-pulse { 50% { opacity: 0.3; } }
    .upd-major { display: grid; gap: 4px; padding: 12px 14px; border: 1px dashed var(--border); border-radius: var(--radius-lg); font-size: 0.8125rem; }
    .upd-toggle { display: flex; align-items: center; justify-content: space-between; gap: 16px; }
    .upd-steps { margin: 0; padding-left: 1.1rem; color: var(--muted-foreground); font-size: 0.8125rem; }
    .upd-steps li + li { margin-top: 4px; }
</style>
@endpush

@section('content')
    <header class="page-head">
        <div>
            <h2>Updates</h2>
            <p class="sub">Larapilot keeps itself current within the version constraint of your <code>composer.json</code>: every night when you turn it on, or now. A new major is announced here and never installed by itself. Each machine updates on its own; the lock file it changes is yours to commit.</p>
        </div>
    </header>

    @if ($flash)
        <div class="flash" role="status"><strong>{{ $flash }}</strong></div>
    @endif

    @if ($production)
        <div class="flash flash--warn" role="status"><strong>This is production: Larapilot does not update itself here. Update it in development and deploy the lock file.</strong></div>
    @endif

    <div class="upd-grid">
        <section class="card upd-card">
            <div>
                <h3>@include('larapilot::dashboard.partials.icon', ['name' => 'package'])Larapilot
                    @if ($running)
                        <span class="pill run">Updating…</span>
                    @elseif ($state['check_error'])
                        <span class="pill off">Packagist not reachable</span>
                    @elseif ($state['update_available'])
                        <span class="pill warn">{{ $state['target'] }} available</span>
                    @elseif ($state['checked_at'])
                        <span class="pill ok">Up to date</span>
                    @else
                        <span class="pill">Not checked yet</span>
                    @endif
                </h3>
            </div>

            <div class="upd-version">
                <strong>v{{ $state['current'] }}</strong>
                @if ($state['update_available'])
                    <span>→ v{{ $state['target'] }}</span>
                @endif
            </div>
            <p class="upd-links"><a href="https://larapilot.web.ap.it/docs/whats-new/" target="_blank" rel="noopener noreferrer">What’s new</a> · <a href="https://github.com/andreapollastri/larapilot/blob/main/CHANGELOG.md" target="_blank" rel="noopener noreferrer">Changelog</a> · <a href="https://larapilot.web.ap.it" target="_blank" rel="noopener noreferrer">Documentation</a></p>

            <dl class="upd-facts">
                <dt>Constraint</dt><dd><code>{{ $constraint ?? 'not in composer.json' }}</code></dd>
                <dt>Newest on Packagist</dt><dd>{{ $state['latest'] ? 'v'.$state['latest'] : '—' }}</dd>
                <dt>Last check</dt><dd>{{ $when($state['checked_at']) }}</dd>
            </dl>

            @if ($state['major'])
                <div class="upd-major">
                    <strong>Larapilot {{ $state['major'] }} is out — a new major.</strong>
                    <span class="hint">It is not installed by itself: read its upgrade notes, then <code>composer require --dev andreapollastri/larapilot:^{{ (int) $state['major'] }}.0</code> and <code>php artisan larapilot:update</code>.</span>
                </div>
            @endif

            @if ($state['check_error'])
                <p class="hint">{{ $state['check_error'] }}</p>
            @endif

            <div class="upd-actions">
                <form method="post" action="{{ route('larapilot.dashboard.updates.check') }}">
                    @csrf
                    <button type="submit" class="btn outline" @disabled($running)>@include('larapilot::dashboard.partials.icon', ['name' => 'search'])Check now</button>
                </form>
                @unless ($production)
                    @if ($state['update_available'])
                        <form method="post" action="{{ route('larapilot.dashboard.updates.start') }}">
                            @csrf
                            <button type="submit" class="btn" @disabled($running)>@include('larapilot::dashboard.partials.icon', ['name' => 'download'])Update to v{{ $state['target'] }}</button>
                        </form>
                    @endif
                    <form method="post" action="{{ route('larapilot.dashboard.updates.start') }}" data-confirm="Force an update? Composer updates Larapilot even when nothing is newer, then the runtime, the skills, and Boost are refreshed.">
                        @csrf
                        <input type="hidden" name="force" value="1">
                        <button type="submit" class="btn {{ $state['update_available'] ? 'outline' : 'secondary' }}" @disabled($running) title="Reinstall and refresh, even when nothing is newer">@include('larapilot::dashboard.partials.icon', ['name' => 'refresh'])Force update</button>
                    </form>
                @endunless
            </div>

            <ol class="upd-steps">
                <li><code>composer update andreapollastri/larapilot --with-dependencies</code>, within the constraint</li>
                <li><code>php artisan larapilot:update</code>: the runtime, the skills, and Boost refreshed</li>
                <li>Every step in <code>{{ $log_path }}</code></li>
            </ol>
        </section>

        <section class="card upd-card">
            <div class="upd-toggle">
                <div>
                    <h3>@include('larapilot::dashboard.partials.icon', ['name' => 'clock'])Nightly updates
                        <span class="pill {{ $state['auto'] ? 'ok' : '' }}">{{ $state['auto'] ? 'On' : 'Off' }}</span>
                    </h3>
                </div>
                @unless ($production)
                    <form method="post" action="{{ route('larapilot.dashboard.updates.auto') }}">
                        @csrf
                        <input type="hidden" name="auto" value="{{ $state['auto'] ? '0' : '1' }}">
                        <button type="submit" class="btn {{ $state['auto'] ? 'outline' : '' }}">{{ $state['auto'] ? 'Turn off' : 'Turn on' }}</button>
                    </form>
                @endunless
            </div>
            <p class="hint">Every night at <strong>{{ $nightly_at }}</strong>, when there is a release the constraint lets in. The Laravel scheduler starts it, so it runs only where <code>php artisan schedule:run</code> runs each minute (cron) or <code>php artisan schedule:work</code> is open.</p>
            <ul class="upd-steps">
                <li>A new major is never installed by itself.</li>
                <li>It waits while <code>composer.json</code> or <code>composer.lock</code> has changes not committed.</li>
                <li>Never in production.</li>
            </ul>
            <p class="hint">From a terminal: <code>php artisan larapilot:self-update auto --on</code></p>
        </section>
    </div>

    <section class="card upd-card" style="margin-top: 16px">
        <div>
            <h3>@include('larapilot::dashboard.partials.icon', ['name' => 'logs'])Last run
                @switch ($status)
                    @case('running') <span class="pill run">Running since {{ $when($state['started_at']) }}</span> @break
                    @case('done') <span class="pill ok">Done</span> @break
                    @case('failed') <span class="pill off">Failed</span> @break
                    @case('current') <span class="pill ok">Nothing to install</span> @break
                    @case('skipped') <span class="pill">Skipped</span> @break
                    @default <span class="pill">None yet</span>
                @endswitch
            </h3>
        </div>
        @if ($state['message'])
            <p>{{ $state['message'] }}</p>
        @endif
        @if ($status === 'done' && $state['lock_changed'])
            <div class="flash flash--warn" role="status"><strong><code>composer.lock</code> changed: commit it, so the team and CI install the same version.</strong></div>
        @endif
        <dl class="upd-facts">
            <dt>Started</dt><dd>{{ $when($state['started_at']) }}{{ $state['trigger'] ? ' · '.$state['trigger'] : '' }}{{ $state['forced'] ? ' · forced' : '' }}</dd>
            <dt>Finished</dt><dd>{{ $when($state['finished_at']) }}</dd>
            @if ($state['previous'])
                <dt>Version</dt><dd>v{{ $state['previous'] }} → v{{ $state['current'] }}</dd>
            @endif
        </dl>
        @if ($log !== '' || $running)
            <div class="term {{ $running ? 'is-running' : '' }}" data-term data-log-url="{{ route('larapilot.dashboard.updates.log') }}">
                <div class="term-bar">
                    <span class="term-dots" aria-hidden="true"><i></i><i></i><i></i></span>
                    <span class="term-title">larapilot:self-update — {{ $log_path }}</span>
                    <span class="term-state {{ ['running' => 'is-run', 'done' => 'is-ok', 'current' => 'is-ok', 'failed' => 'is-fail'][$status] ?? '' }}" data-term-state>{{ ['running' => 'running', 'done' => 'done', 'current' => 'up to date', 'failed' => 'failed', 'skipped' => 'skipped'][$status] ?? 'idle' }}</span>
                    <button type="button" class="term-btn" data-term-wrap title="Wrap long lines">Wrap</button>
                    <button type="button" class="term-btn" data-term-copy title="Copy the log">@include('larapilot::dashboard.partials.icon', ['name' => 'copy'])<span>Copy</span></button>
                </div>
                <div class="term-body" data-log tabindex="0" role="log" aria-label="Output of the last update">{!! $log !!}</div>
            </div>
        @else
            <p class="hint">No update has run on this machine yet.</p>
        @endif
    </section>
@endsection

@push('scripts')
<script>
    (function () {
        document.querySelectorAll('form[data-confirm]').forEach(function (form) {
            form.addEventListener('submit', function (event) {
                if (!window.confirm(form.getAttribute('data-confirm'))) {
                    event.preventDefault();
                }
            });
        });

        var term = document.querySelector('[data-term]');

        if (!term) {
            @if ($running)
                setTimeout(function () { window.location.reload(); }, 4000);
            @endif

            return;
        }

        var log = term.querySelector('[data-log]');
        var follow = true;

        log.scrollTop = log.scrollHeight;

        // The log is followed to its last line, until the reader scrolls up to read.
        log.addEventListener('scroll', function () {
            follow = log.scrollHeight - log.scrollTop - log.clientHeight < 32;
        });

        term.querySelector('[data-term-wrap]').addEventListener('click', function (event) {
            event.currentTarget.textContent = log.classList.toggle('is-wrapped') ? 'No wrap' : 'Wrap';
        });

        term.querySelector('[data-term-copy]').addEventListener('click', function (event) {
            var label = event.currentTarget.querySelector('span');
            var text = Array.prototype.map.call(log.querySelectorAll('.tl'), function (line) { return line.textContent; }).join('\n');

            (navigator.clipboard ? navigator.clipboard.writeText(text) : Promise.reject()).then(function () {
                label.textContent = 'Copied';
                setTimeout(function () { label.textContent = 'Copy'; }, 1600);
            }).catch(function () {
                var range = document.createRange();
                range.selectNodeContents(log);
                window.getSelection().removeAllRanges();
                window.getSelection().addRange(range);
            });
        });

        @if ($running)
            // While an update runs its output arrives as it is written; the page
            // is drawn again once, when the run is over, for what it changed.
            var shown = null;

            (function poll() {
                fetch(term.getAttribute('data-log-url'), { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' })
                    .then(function (response) { return response.ok ? response.json() : Promise.reject(response.status); })
                    .then(function (data) {
                        if (data.html !== shown) {
                            shown = data.html;
                            log.innerHTML = data.html;

                            if (follow) {
                                log.scrollTop = log.scrollHeight;
                            }
                        }

                        if (!data.running) {
                            window.location.reload();

                            return;
                        }

                        setTimeout(poll, 1200);
                    })
                    .catch(function () { setTimeout(poll, 4000); });
            })();
        @endif
    })();
</script>
@endpush
