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
        background: color-mix(in srgb, var(--violet-fill) 14%, transparent);
        color: var(--violet);
    }

    /* ---- accordions: tasks and feedback share one shape ---- */
    .tasks,
    .feedback-list {
        display: flex;
        flex-direction: column;
        gap: 8px;
    }

    .task-accordion,
    .feedback-accordion {
        border: 1px solid var(--border);
        border-radius: var(--radius-md);
        background: var(--muted);
        overflow: hidden;
        transition: border-color 0.14s ease;
    }

    .task-accordion[open],
    .feedback-accordion[open] {
        border-color: color-mix(in srgb, var(--primary) 45%, var(--border));
        background: var(--card);
    }

    .task-accordion-summary,
    .feedback-accordion-summary {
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

    .task-accordion-summary::-webkit-details-marker,
    .feedback-accordion-summary::-webkit-details-marker { display: none; }

    .task-accordion-summary::marker,
    .feedback-accordion-summary::marker { content: ''; }

    .task-accordion-title,
    .feedback-accordion-title {
        display: flex;
        align-items: flex-start;
        gap: 10px;
        min-width: 0;
        flex: 1 1 220px;
    }

    .task-accordion-chevron,
    .feedback-accordion-chevron {
        flex-shrink: 0;
        width: 17px;
        height: 17px;
        margin-top: 2px;
        color: var(--muted-foreground);
        transition: transform 0.15s ease, color 0.15s ease;
    }

    .task-accordion[open] .task-accordion-chevron,
    .feedback-accordion[open] .feedback-accordion-chevron {
        transform: rotate(90deg);
        color: var(--primary);
    }

    .task-accordion-summary strong,
    .feedback-accordion-headline strong {
        font-size: 0.9rem;
        font-weight: 600;
    }

    .task-accordion-panel,
    .feedback-accordion-panel {
        padding: 0 16px 16px;
        border-top: 1px solid var(--border);
    }

    .task-accordion:not([open]) .task-accordion-panel,
    .feedback-accordion:not([open]) .feedback-accordion-panel { display: none; }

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

    .mockup-preview {
        border: 1px solid var(--border);
        border-radius: var(--radius-md);
        overflow: hidden;
    }

    .mockup-preview iframe {
        display: block;
        width: 100%;
        min-height: 440px;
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

    a.mockup-screen-link:hover {
        border-color: var(--primary);
        color: var(--primary);
        text-decoration: none;
    }

    .mockup-screen-meta {
        color: var(--muted-foreground);
        font-size: 0.72rem;
        font-weight: 500;
    }

    a.mockup-screen-link:hover .mockup-screen-meta { color: var(--primary); }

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

    .feedback-accordion-headline { min-width: 0; }

    .feedback-rework-badge {
        padding: 2px 9px;
        border-radius: 999px;
        background: color-mix(in srgb, var(--warn-fill) 17%, transparent);
        color: var(--warn);
        font-size: 0.75rem;
        font-weight: 650;
        white-space: nowrap;
    }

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

        <div class="spec-grid">
            <section class="card panel">
                <h3>User story</h3>
                <div class="markdown">{!! $spec_html !!}</div>
            </section>

            @if (! empty($mockups))
                <section class="card panel">
                    <h3>Mockups</h3>
                    @if (! empty($mockups['entry_url']))
                        <div class="mockup-preview">
                            <iframe
                                src="{{ $mockups['entry_url'] }}"
                                title="Mockup preview for {{ $spec['code'] }}"
                                loading="lazy"
                            ></iframe>
                        </div>
                    @endif
                    @if (! empty($mockups['screens']))
                        <div class="mockup-screens">
                            @foreach ($mockups['screens'] as $screen)
                                @php
                                    $screenWhere = trim(implode(' · ', array_filter([
                                        (string) ($screen['flow'] ?? ''),
                                        (string) ($screen['style'] ?? ''),
                                    ], static fn (string $part): bool => $part !== '')));
                                @endphp
                                @if (! empty($screen['url']))
                                    <a class="mockup-screen-link" href="{{ $screen['url'] }}" target="_blank" rel="noopener noreferrer" title="{{ $screen['file'] ?? '' }}">
                                        {{ $screen['label'] ?? $screen['file'] }}
                                        @if ($screenWhere !== '')
                                            <span class="mockup-screen-meta">{{ $screenWhere }}</span>
                                        @endif
                                    </a>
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
                    <p class="mockup-path">
                        Artifacts in <code>{{ $mockups['path'] ?? '' }}</code>
                        @if (empty($mockups['browsable']))
                            — preview route disabled in this environment
                        @endif
                    </p>
                </section>
            @endif

            @if ($plan_html)
                <section class="card panel">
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
                            <details class="task-accordion">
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
    document.querySelectorAll('[data-exclusive-accordion]').forEach(function (accordion) {
        var selector = accordion.classList.contains('feedback-list')
            ? '.feedback-accordion'
            : accordion.classList.contains('decisions-timeline')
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
