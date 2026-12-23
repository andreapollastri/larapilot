@extends('larapilot::dashboard.layout')

@section('title', $spec['code'] ?? 'Spec')

@push('styles')
<style>
    .spec-topbar {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px 16px;
        flex-wrap: wrap;
        margin-bottom: 16px;
    }

    .back-link {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        color: var(--muted-foreground);
        font-size: 0.86rem;
        font-weight: 500;
    }

    .back-link:hover { color: var(--primary); text-decoration: none; }
    .back-link .icon { width: 16px; height: 16px; }

    .spec-header {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 14px 18px;
        flex-wrap: wrap;
        margin-bottom: 20px;
    }

    .spec-header > :first-child { min-width: 0; flex: 1 1 320px; }

    .spec-code {
        color: var(--muted-foreground);
        font-family: var(--font-mono);
        font-size: 0.8rem;
        font-weight: 600;
    }

    .spec-header h2 {
        margin: 4px 0 6px;
        font-size: 1.5rem;
        letter-spacing: -0.022em;
        overflow-wrap: anywhere;
    }

    .spec-header p {
        margin: 0;
        color: var(--muted-foreground);
        font-size: 0.9rem;
    }

    .spec-grid {
        display: grid;
        grid-template-columns: minmax(0, 1fr);
        gap: 16px;
    }

    .spec-grid .panel h3 {
        margin: 0 0 14px;
        color: var(--muted-foreground);
        font-size: 0.75rem;
        font-weight: 650;
    }

    .spec-badges {
        display: flex;
        align-items: center;
        gap: 6px;
        flex-wrap: wrap;
    }

    .spec-badges .points { padding: 3px 10px; font-size: 0.7rem; }
    .spec-badges .spec-version { text-decoration: none; }
    .spec-badges .spec-version:hover { text-decoration: underline; }

    .merge-commit-block {
        margin-top: 8px !important;
        font-size: 0.82rem !important;
        overflow-wrap: anywhere;
    }

    .merge-commit-block a,
    .merge-commit-block code {
        font-family: var(--font-mono);
        font-weight: 600;
    }

    .mockup-badge {
        padding: 3px 10px;
        border-radius: 999px;
        font-size: 0.7rem;
        font-weight: 650;
        background: color-mix(in srgb, var(--violet-fill) 14%, transparent);
        color: var(--violet);
    }

    /* ---- task accordions ---- */
    .tasks {
        display: flex;
        flex-direction: column;
        gap: 8px;
    }

    .task-accordion {
        border: 1px solid var(--border);
        border-radius: var(--radius-md);
        background: var(--muted);
        overflow: hidden;
        transition: border-color 0.14s ease;
    }

    .task-accordion[open] {
        border-color: color-mix(in srgb, var(--primary) 45%, var(--border));
        background: var(--card);
    }

    .task-accordion-summary {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px 12px;
        padding: 12px 14px;
        cursor: pointer;
        list-style: none;
        flex-wrap: wrap;
        user-select: none;
    }

    .task-accordion-summary::-webkit-details-marker { display: none; }

    .task-accordion-summary::marker { content: ''; }

    .task-accordion-title {
        display: flex;
        align-items: flex-start;
        gap: 10px;
        min-width: 0;
        flex: 1 1 220px;
    }

    .task-accordion-chevron {
        flex-shrink: 0;
        width: 17px;
        height: 17px;
        margin-top: 2px;
        color: var(--muted-foreground);
        transition: transform 0.15s ease, color 0.15s ease;
    }

    .task-accordion[open] .task-accordion-chevron {
        transform: rotate(90deg);
        color: var(--primary);
    }

    .task-accordion-summary strong {
        font-size: 0.9rem;
        font-weight: 600;
    }

    .task-accordion-panel {
        padding: 0 16px 16px;
        border-top: 1px solid var(--border);
    }

    .task-accordion:not([open]) .task-accordion-panel { display: none; }

    .task-type {
        margin-top: 2px;
        color: var(--muted-foreground);
        font-size: 0.75rem;
        font-weight: 650;
    }

    .task-body { padding: 14px 0 0; }

    .task-status-done,
    .task-status-todo {
        font-size: 0.75rem;
        font-weight: 650;
    }

    .task-status-done { color: var(--ok); }
    .task-status-todo { color: var(--muted-foreground); }

    .task-commit {
        display: flex;
        flex-direction: column;
        align-items: flex-end;
        gap: 3px;
        min-width: 0;
    }

    .task-commit a,
    .task-commit code {
        padding: 0;
        background: transparent;
        font-family: var(--font-mono);
        font-size: 0.75rem;
        font-weight: 600;
    }

    .task-commit-subject {
        max-width: 240px;
        color: var(--muted-foreground);
        font-size: 0.72rem;
        text-align: right;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .spec-tldr {
        margin: 0 0 16px;
        padding: 12px 16px;
        border: 1px solid var(--border);
        border-left: 4px solid #facc15;
        border-radius: var(--radius-md);
        background: color-mix(in oklab, #fde047 12%, var(--card));
        font-size: 0.98rem;
        line-height: 1.55;
        text-wrap: pretty;
    }

    .spec-tldr-label {
        display: inline-block;
        margin-right: 6px;
        padding: 1px 7px;
        border-radius: 4px;
        background: #fde047;
        color: #0a0a0a;
        font-size: 0.72rem;
        font-weight: 700;
        letter-spacing: 0.04em;
        vertical-align: 1px;
    }

    .mockup-head {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
    }

    .mockup-head h3 { margin: 0; }
    .mockup-tools { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; }

    .mockup-widths {
        display: inline-flex;
        padding: 2px;
        border: 1px solid var(--border);
        border-radius: var(--radius-md);
        background: var(--muted);
    }

    .mockup-width {
        min-height: 28px;
        padding: 0 10px;
        border: 0;
        border-radius: calc(var(--radius-md) - 2px);
        background: transparent;
        color: var(--muted-foreground);
        font: inherit;
        font-size: 0.78rem;
        font-weight: 550;
        cursor: pointer;
    }

    .mockup-width.is-active { background: var(--background); color: var(--foreground); box-shadow: 0 1px 2px rgb(0 0 0 / 0.08); }

    .mockup-preview {
        margin-top: 12px;
        padding: 12px;
        border: 1px solid var(--border);
        border-radius: var(--radius-md);
        background: var(--muted);
        overflow: auto;
    }

    .mockup-stage {
        width: 100%;
        max-width: 100%;
        margin: 0 auto;
        overflow: hidden;
        resize: vertical;
        height: min(78vh, 900px);
        min-height: 420px;
        border: 1px solid var(--border);
        border-radius: calc(var(--radius-md) - 2px);
        background: #fff;
        transition: max-width 0.2s ease;
    }

    .mockup-preview iframe {
        display: block;
        width: 100%;
        height: 100%;
        border: 0;
        background: #fff;
    }

    .mockup-screens {
        display: flex;
        flex-wrap: wrap;
        gap: 6px;
        margin-top: 14px;
    }

    .mockup-screen-link {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        min-height: 32px;
        padding: 0 13px;
        border: 1px solid var(--input);
        border-radius: 999px;
        color: var(--foreground);
        font-size: 0.82rem;
        font-weight: 550;
        text-decoration: none;
        transition: border-color 0.15s ease, color 0.15s ease;
    }

    button.mockup-screen-link { background: transparent; font: inherit; font-size: 0.82rem; font-weight: 550; cursor: pointer; }

    button.mockup-screen-link:hover,
    a.mockup-screen-link:hover {
        border-color: var(--primary);
        color: var(--primary);
        text-decoration: none;
    }

    .mockup-screen-link.is-active { border-color: var(--foreground); background: var(--foreground); color: var(--background); }
    .mockup-screen-link.is-active .mockup-screen-meta { color: color-mix(in oklab, var(--background) 70%, transparent); }

    .mockup-screen-meta {
        color: var(--muted-foreground);
        font-size: 0.72rem;
        font-weight: 500;
    }

    a.mockup-screen-link:hover .mockup-screen-meta,
    button.mockup-screen-link:not(.is-active):hover .mockup-screen-meta { color: var(--primary); }

    .mockup-path {
        margin: 12px 0 0;
        color: var(--muted-foreground);
        font-size: 0.82rem;
    }

    .spec-empty {
        margin: 0;
        padding: 0;
        color: var(--muted-foreground);
        text-align: left;
        font-size: 0.9rem;
    }



    .spec-questions {
        margin: 0 0 16px;
        padding: 12px 16px;
        border: 1px solid color-mix(in srgb, var(--warn-fill) 45%, var(--border));
        border-radius: var(--radius-lg);
        background: color-mix(in srgb, var(--warn-fill) 9%, var(--card));
        font-size: 0.875rem;
    }

    .spec-questions ul { margin: 6px 0; padding-left: 1.1rem; }
    .spec-questions p { margin: 0; color: var(--muted-foreground); }

    .verify-state, .verify-result {
        display: inline-flex;
        align-items: center;
        margin-left: 6px;
        padding: 1px 8px;
        border-radius: 999px;
        font-size: 0.72rem;
        font-weight: 600;
        border: 1px solid var(--border);
        color: var(--muted-foreground);
        vertical-align: middle;
    }

    .verify-result { margin-left: 0; }
    .verify-state--ok, .verify-result--pass, .verify-result--evidence { color: var(--success, #15803d); border-color: color-mix(in oklab, var(--success, #15803d) 40%, var(--border)); }
    .verify-state--no, .verify-state--stale, .verify-result--fail, .verify-result--untested, .verify-result--missing { color: var(--destructive); border-color: color-mix(in oklab, var(--destructive) 40%, var(--border)); }
    .verify-meta { margin: 0 0 10px; color: var(--muted-foreground); font-size: 0.8125rem; }
    .verify-table { width: 100%; border-collapse: collapse; font-size: 0.8125rem; }
    .verify-table th, .verify-table td { padding: 8px 10px; border-bottom: 1px solid var(--border); text-align: left; vertical-align: top; }
    .verify-table th { color: var(--muted-foreground); font-weight: 500; }
    .verify-test { font-family: ui-monospace, Menlo, Consolas, monospace; font-size: 0.75rem; }

    .field-error {
        color: var(--danger);
        font-size: 0.78rem;
        font-weight: 500;
    }
</style>
@endpush

@section('content')
    <div class="spec-topbar">
        <a class="back-link" href="{{ route('larapilot.dashboard.index') }}">@include('larapilot::dashboard.partials.icon', ['name' => 'back'])Back to board</a>
        <a class="btn ghost" href="{{ route('larapilot.dashboard.spec.download', $spec['code']) }}" title="The story, the plan, every task, the decisions and the comments in one Markdown file">@include('larapilot::dashboard.partials.icon', ['name' => 'download'])Download spec (.md)</a>
    </div>

    <article>
        <header class="spec-header">
            <div>
                <span class="spec-code">{{ $spec['code'] }}</span>
                <h2>{{ $spec['title'] ?? 'Untitled' }}</h2>
                @if (! empty($spec['epic']['title']))
                    <p>Epic: {{ $spec['epic']['title'] }}</p>
                @endif
                @if (! empty($spec['merge_commit']))
                    <p class="merge-commit-block">
                        Merged as
                        @if (! empty($spec['merge_commit']['url']))
                            <a href="{{ $spec['merge_commit']['url'] }}" target="_blank" rel="noopener noreferrer" title="{{ $spec['merge_commit']['subject'] ?? '' }}">
                                {{ $spec['merge_commit']['short_sha'] ?? substr((string) ($spec['merge_commit']['sha'] ?? ''), 0, 7) }}
                            </a>
                        @else
                            <code title="{{ $spec['merge_commit']['subject'] ?? '' }}">{{ $spec['merge_commit']['short_sha'] ?? substr((string) ($spec['merge_commit']['sha'] ?? ''), 0, 7) }}</code>
                        @endif
                        @if (! empty($spec['merge_commit']['subject']))
                            — {{ $spec['merge_commit']['subject'] }}
                        @endif
                    </p>
                @endif
            </div>
            <div class="spec-badges">
                @php
                    $status = strtoupper((string) ($spec['status'] ?? 'TODO'));
                    $badgeClass = match ($status) {
                        'TODO' => 'badge-todo',
                        'PLANNED' => 'badge-planned',
                        'IN PROGRESS' => 'badge-in-progress',
                        'REVIEW' => 'badge-review',
                        'DONE' => 'badge-done',
                        default => 'badge-todo',
                    };
                @endphp
                <span class="badge {{ $badgeClass }}">{{ $status }}</span>
                @if (! empty($spec['points']))
                    <span class="points">{{ $spec['points'] }} SP</span>
                @endif
                @if (! empty($version))
                    <a class="points spec-version" href="{{ route('larapilot.dashboard.versions.show', ['version' => $version['version']]) }}" title="Targets v{{ $version['version'] }}{{ $version['title'] !== '' ? ' — '.$version['title'] : '' }} · {{ str_replace('_', ' ', $version['status']) }}, {{ $version['progress'] }}% delivered">v{{ $version['version'] }}</a>
                @endif
                @if (! empty($mockups))
                    <span class="mockup-badge" title="{{ count($mockups['screens'] ?? []) }} screen(s)">Mockup</span>
                @endif
            </div>
        </header>

        @if (! empty($tldr))
            <p class="spec-tldr"><span class="spec-tldr-label">TL;DR</span> {{ $tldr }}</p>
        @endif

        @if (! empty($open_questions))
            <div class="spec-questions" role="note">
                <strong>{{ count($open_questions) }} open {{ count($open_questions) === 1 ? 'question' : 'questions' }} — the story is planned once {{ count($open_questions) === 1 ? 'it is' : 'they are' }} answered.</strong>
                <ul>
                    @foreach ($open_questions as $question)
                        <li><code>{{ $question['id'] }}</code> {{ $question['text'] }}</li>
                    @endforeach
                </ul>
                <p>Answer in <code>/larapilot-spec</code>, or record one with <code>php artisan larapilot:spec-answer {{ $spec['code'] }} {{ $open_questions[0]['id'] }} --answer="…"</code>.</p>
            </div>
        @endif

        <div class="spec-grid">
            <section class="card panel">
                <h3>User story</h3>
                <div class="markdown">{!! $spec_html !!}</div>
            </section>

            @if (! empty($verification))
                <section class="card panel" id="verification">
                    <h3>
                        Verification
                        <span class="verify-state verify-state--{{ $verification['stale'] ? 'stale' : (($verification['verified'] ?? false) ? 'ok' : 'no') }}">
                            {{ $verification['stale'] ? 'criteria changed since' : (($verification['verified'] ?? false) ? 'verified' : 'not verified') }}
                        </span>
                    </h3>
                    <p class="verify-meta">
                        {{ $verification['counts']['pass'] + $verification['counts']['evidence'] }} of {{ $verification['counts']['criteria'] }} criteria proven
                        · {{ $verification['counts']['tests'] }} {{ $verification['counts']['tests'] === 1 ? 'test' : 'tests' }}@if ($verification['counts']['tests_failing'] > 0), {{ $verification['counts']['tests_failing'] }} failing @endif
                        · <time datetime="{{ $verification['at'] }}">{{ \Illuminate\Support\Carbon::parse($verification['at'])->format('Y-m-d H:i') }}</time>
                        · <code>larapilot:verify {{ $spec['code'] }}</code>
                    </p>
                    <div class="table-wrap">
                        <table class="verify-table">
                            <thead>
                                <tr><th>Criterion</th><th>Proven by</th><th>Result</th></tr>
                            </thead>
                            <tbody>
                                @foreach ($verification['criteria'] as $row)
                                    <tr>
                                        <td><strong>{{ $row['key'] }}</strong> {{ $row['text'] }}</td>
                                        <td>
                                            @if ($row['verify'] === 'test')
                                                @forelse ($row['tests'] as $test)
                                                    <div class="verify-test">{{ $test['name'] }}</div>
                                                @empty
                                                    <span class="spec-empty">no test names it</span>
                                                @endforelse
                                            @else
                                                {{ $row['verify'] }}@if (! empty($row['evidence'])) · <code>{{ basename((string) $row['evidence']) }}</code>@endif
                                            @endif
                                        </td>
                                        <td><span class="verify-result verify-result--{{ $row['result'] }}">{{ $row['result'] }}</span></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </section>
            @endif

            @if (! empty($mockups))
                @php
                    $mockupScreens = array_values(array_filter($mockups['screens'] ?? [], 'is_array'));
                    $mockupStart = $mockups['entry_url'] ?? null;
                    $mockupStart = is_string($mockupStart) && $mockupStart !== '' ? $mockupStart : null;

                    foreach ($mockupScreens as $screen) {
                        if ($mockupStart === null && ! empty($screen['url'])) {
                            $mockupStart = (string) $screen['url'];
                        }
                    }
                @endphp
                <section class="card panel mockup-viewer" id="mockups" data-mockup-viewer>
                    <div class="mockup-head">
                        <h3>Mockups</h3>
                        @if ($mockupStart !== null)
                            <div class="mockup-tools">
                                <div class="mockup-widths" role="group" aria-label="Preview width">
                                    <button type="button" class="mockup-width is-active" data-width="" aria-pressed="true" title="Full width">Desktop</button>
                                    <button type="button" class="mockup-width" data-width="820" aria-pressed="false" title="820 px">Tablet</button>
                                    <button type="button" class="mockup-width" data-width="390" aria-pressed="false" title="390 px">Mobile</button>
                                </div>
                                <a class="btn ghost small" data-mockup-open href="{{ $mockupStart }}" target="_blank" rel="noopener noreferrer" title="Open this screen in a new tab">
                                    Open externally
                                    <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 3h6v6"/><path d="M10 14 21 3"/><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/></svg>
                                </a>
                            </div>
                        @endif
                    </div>
                    @if ($mockupScreens !== [])
                        <div class="mockup-screens" role="tablist" aria-label="Screens">
                            @foreach ($mockupScreens as $screen)
                                @php
                                    $screenWhere = trim(implode(' · ', array_filter([
                                        (string) ($screen['flow'] ?? ''),
                                        (string) ($screen['style'] ?? ''),
                                    ], static fn (string $part): bool => $part !== '')));
                                    $screenUrl = (string) ($screen['url'] ?? '');
                                @endphp
                                @if ($screenUrl !== '')
                                    <button type="button" role="tab" class="mockup-screen-link {{ $screenUrl === $mockupStart ? 'is-active' : '' }}" aria-selected="{{ $screenUrl === $mockupStart ? 'true' : 'false' }}" data-mockup-src="{{ $screenUrl }}" title="{{ $screen['file'] ?? '' }}">
                                        {{ $screen['label'] ?? $screen['file'] }}
                                        @if ($screenWhere !== '')
                                            <span class="mockup-screen-meta">{{ $screenWhere }}</span>
                                        @endif
                                    </button>
                                @else
                                    <span class="mockup-screen-link" title="{{ $screen['file'] ?? '' }}">
                                        {{ $screen['label'] ?? $screen['file'] }}
                                        @if ($screenWhere !== '')
                                            <span class="mockup-screen-meta">{{ $screenWhere }}</span>
                                        @endif
                                    </span>
                                @endif
                            @endforeach
                        </div>
                    @endif
                    @if ($mockupStart !== null)
                        <div class="mockup-preview">
                            <div class="mockup-stage">
                                <iframe
                                    src="{{ $mockupStart }}"
                                    name="mockup-{{ $spec['code'] }}"
                                    title="Mockup of {{ $spec['code'] }}"
                                    loading="lazy"
                                    data-mockup-frame
                                ></iframe>
                            </div>
                        </div>
                    @endif
                    <p class="mockup-path">
                        Artifacts in <code>{{ $mockups['path'] ?? '' }}</code>
                        @if (empty($mockups['browsable']))
                            — preview route disabled in this environment
                        @endif
                    </p>
                </section>
            @endif

            @if ($plan_html)
                <section class="card panel" id="plan">
                    <h3>Technical plan</h3>
                    <div class="markdown">{!! $plan_html !!}</div>
                </section>
            @endif

            <section class="card panel">
                @include('larapilot::dashboard.partials.decisions', [
                    'decisions' => $decisions ?? ['entry_count' => 0, 'groups' => null, 'entries' => []],
                    'embedded' => true,
                ])
            </section>

            <section class="card panel">
                <h3>Tasks ({{ count($tasks) }})</h3>
                @if ($tasks === [])
                    <p class="spec-empty">No plan tasks yet. Run <code>/larapilot-plan {{ $spec['code'] }}</code>.</p>
                @else
                    <div class="tasks" data-exclusive-accordion>
                        @foreach ($tasks as $task)
                            @php
                                $taskId = (string) ($task['id'] ?? 'TASK');
                                $isDone = strtoupper((string) ($task['status'] ?? 'TODO')) === 'DONE';
                            @endphp
                            <details class="task-accordion" id="{{ $taskId }}">
                                <summary class="task-accordion-summary" aria-label="Toggle {{ $taskId }} details">
                                    <div class="task-accordion-title">
                                        <svg class="task-accordion-chevron" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                            <path fill-rule="evenodd" d="M7.21 14.77a.75.75 0 01.02-1.06L11.168 10 7.23 6.29a.75.75 0 111.04-1.08l4.5 4.25a.75.75 0 010 1.08l-4.5 4.25a.75.75 0 01-1.06-.02z" clip-rule="evenodd" />
                                        </svg>
                                        <div>
                                            <strong>{{ $taskId }} — {{ $task['title'] ?? 'Untitled' }}</strong>
                                            @if (! empty($task['type']))
                                                <div class="task-type">{{ $task['type'] }}</div>
                                            @endif
                                        </div>
                                    </div>
                                    @if ($isDone)
                                        <div class="task-commit">
                                            @if (! empty($task['commit']['url']))
                                                <a href="{{ $task['commit']['url'] }}" target="_blank" rel="noopener noreferrer" title="{{ $task['commit']['subject'] ?? '' }}" onclick="event.stopPropagation();">
                                                    {{ $task['commit']['short_sha'] ?? substr((string) ($task['commit']['sha'] ?? ''), 0, 7) }}
                                                </a>
                                            @elseif (! empty($task['commit']['sha']))
                                                <code title="{{ $task['commit']['subject'] ?? '' }}">{{ $task['commit']['short_sha'] ?? substr((string) $task['commit']['sha'], 0, 7) }}</code>
                                            @endif
                                            @if (! empty($task['commit']['subject']))
                                                <span class="task-commit-subject">{{ $task['commit']['subject'] }}</span>
                                            @endif
                                            <span class="task-status-done">Done</span>
                                        </div>
                                    @else
                                        <span class="task-status-todo">{{ $task['status'] ?? 'TODO' }}</span>
                                    @endif
                                </summary>
                                @if (! empty($task['body_html']))
                                    <div class="task-accordion-panel">
                                        <div class="task-body markdown">{!! $task['body_html'] !!}</div>
                                    </div>
                                @endif
                            </details>
                        @endforeach
                    </div>
                @endif
            </section>
        </div>
    </article>
@endsection

@push('scripts')
<script>
    // The mockups open inside the story: the screens, and every link of the
    // story to one of them, load in the frame; "Open externally" follows it.
    (function () {
        var viewer = document.querySelector('[data-mockup-viewer]');
        var frame = viewer && viewer.querySelector('[data-mockup-frame]');

        if (! frame) {
            return;
        }

        var open = viewer.querySelector('[data-mockup-open]');
        var stage = frame.parentNode;
        var tabs = Array.prototype.slice.call(viewer.querySelectorAll('[data-mockup-src]'));
        var sources = tabs.map(function (tab) { return new URL(tab.getAttribute('data-mockup-src'), location.href).href; });

        function mark(url) {
            tabs.forEach(function (tab, index) {
                var on = sources[index] === url;
                tab.classList.toggle('is-active', on);
                tab.setAttribute('aria-selected', on ? 'true' : 'false');
            });

            if (open) {
                open.href = url;
            }
        }

        function show(url, scroll) {
            frame.src = url;
            mark(new URL(url, location.href).href);

            if (scroll) {
                viewer.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }
        }

        tabs.forEach(function (tab) {
            tab.addEventListener('click', function () { show(tab.getAttribute('data-mockup-src'), false); });
        });

        // A link inside a screen moves the frame: the toolbar follows it.
        frame.addEventListener('load', function () {
            try {
                mark(frame.contentWindow.location.href.split('#')[0]);
            } catch (error) {
                // another origin: keep the last known screen
            }
        });

        viewer.querySelectorAll('.mockup-width').forEach(function (button) {
            button.addEventListener('click', function () {
                var width = button.getAttribute('data-width');
                stage.style.maxWidth = width ? width + 'px' : '';
                viewer.querySelectorAll('.mockup-width').forEach(function (other) {
                    other.classList.toggle('is-active', other === button);
                    other.setAttribute('aria-pressed', other === button ? 'true' : 'false');
                });
            });
        });

        document.querySelectorAll('.spec-grid .markdown a[href]').forEach(function (link) {
            var url = new URL(link.getAttribute('href'), location.href);
            var isMockup = sources.indexOf(url.href.split('#')[0]) !== -1
                || (url.origin === location.origin && /\/mockups\/.+\.html?$/i.test(url.pathname));

            if (! isMockup) {
                return;
            }

            link.addEventListener('click', function (event) {
                if (event.metaKey || event.ctrlKey || event.shiftKey || event.button === 1) {
                    return;
                }

                event.preventDefault();
                show(url.href, true);
            });
        });
    })();

    document.querySelectorAll('[data-exclusive-accordion]').forEach(function (accordion) {
        var selector = accordion.classList.contains('decisions-timeline')
            ? '.decision-entry'
            : '.task-accordion';

        accordion.querySelectorAll(selector).forEach(function (item) {
            item.addEventListener('toggle', function () {
                if (! item.open) {
                    return;
                }

                accordion.querySelectorAll(selector).forEach(function (other) {
                    if (other !== item) {
                        other.open = false;
                    }
                });
            });
        });
    });

</script>
@endpush
