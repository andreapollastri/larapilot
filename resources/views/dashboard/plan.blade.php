@extends('larapilot::dashboard.layout')

@section('title', 'Plan')

@section('main-class', 'is-wide')

@push('styles')
<style>
    .plan-page {
        display: flex;
        flex-direction: column;
        gap: 18px;
        /* between the amber of work in progress and the red of a missed date */
        --risk: color-mix(in srgb, var(--danger-fill) 55%, var(--warn-fill));
    }
    .estimate-compare { margin: 6px 0 0; max-width: 68ch; }
    .plan-page .page-head,
    .plan-page .metrics { margin-bottom: 0; }

    .health {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        min-height: 36px;
        padding: 0 14px;
        border: 1px solid var(--border);
        border-radius: 999px;
        background: var(--card);
        font-size: 0.82rem;
        font-weight: 600;
        white-space: nowrap;
        --tone: var(--ok-fill);
        border-color: color-mix(in srgb, var(--tone) 45%, var(--border));
    }

    .health .dot {
        width: 8px;
        height: 8px;
        border-radius: 999px;
        background: var(--tone);
        box-shadow: 0 0 0 3px color-mix(in srgb, var(--tone) 22%, transparent);
    }

    .health.ok { color: var(--ok); }
    .health.at-risk { --tone: var(--warn-fill); color: var(--warn); }
    .health.late { --tone: var(--danger-fill); color: var(--danger); }

    .plan-page .metric-value { font-size: 1.4rem; }
    .metric-value.is-date { font-size: 1.08rem; letter-spacing: -0.01em; }
    .metric-unit { color: var(--muted-foreground); font-size: 0.85rem; font-weight: 600; letter-spacing: 0; }

    .alerts { display: grid; gap: 8px; }

    .alert {
        padding: 12px 16px;
        border: 1px solid var(--border);
        border-radius: var(--radius-md);
        font-size: 0.86rem;
        line-height: 1.45;
        --tone: var(--warn-fill);
        border-color: color-mix(in srgb, var(--tone) 45%, var(--border));
        background: color-mix(in srgb, var(--tone) 9%, var(--card));
    }

    .alert strong { font-weight: 600; }
    .alert.critical { --tone: var(--danger-fill); }
    .alert.warning { --tone: var(--warn-fill); }
    .alert .when { color: var(--muted-foreground); font-variant-numeric: tabular-nums; }

    .milestones {
        display: flex;
        gap: 10px;
        margin: 0 calc(var(--gutter) * -1);
        padding: 2px var(--gutter) 6px;
        overflow-x: auto;
        scrollbar-width: thin;
    }

    .milestone-card {
        flex: 0 0 auto;
        min-width: 190px;
        max-width: 260px;
        padding: 14px 16px;
        border: 1px solid var(--border);
        border-radius: var(--radius-md);
        background: var(--card);
    }

    .milestone-card .date {
        color: var(--muted-foreground);
        font-size: 0.74rem;
        font-weight: 600;
        font-variant-numeric: tabular-nums;
    }

    .milestone-card strong {
        display: block;
        margin-top: 4px;
        font-size: 0.92rem;
        font-weight: 600;
    }

    .milestone-card .state {
        display: inline-block;
        margin-top: 8px;
        font-size: 0.75rem;
        font-weight: 650;
    }

    .milestone-card.on_track .state { color: var(--ok); }
    .milestone-card.at_risk .state { color: var(--warn); }
    .milestone-card.delayed .state { color: var(--danger); }
    .milestone-card.done .state { color: var(--muted-foreground); }

    .milestone-card .note {
        margin: 6px 0 0;
        color: var(--muted-foreground);
        font-size: 0.78rem;
        line-height: 1.4;
    }

    .chart-card { padding: 16px 14px 14px; }

    @media (min-width: 640px) {
        .chart-card { padding: 20px 20px 16px; }
    }

    .plan-tools {
        display: flex;
        flex-wrap: wrap;
        gap: 12px;
        align-items: end;
        margin-bottom: 14px;
    }

    .plan-tools .field { flex: 1 1 calc(50% - 6px); }
    .plan-tools .field:first-child { flex-basis: 100%; }

    @media (min-width: 860px) {
        .plan-tools .field { flex: 0 1 164px; }
        .plan-tools .field:first-child { flex: 0 1 240px; }
    }

    .plan-tools .check {
        display: flex;
        align-items: center;
        gap: 8px;
        min-height: 36px;
        color: var(--foreground);
        font-size: 0.86rem;
        font-weight: 500;
        cursor: pointer;
    }

    .plan-tools .check input { accent-color: var(--primary); width: 16px; height: 16px; margin: 0; }

    .plan-count {
        margin-left: auto;
        min-height: 36px;
        display: inline-flex;
        align-items: center;
        color: var(--muted-foreground);
        font-size: 0.78rem;
        font-variant-numeric: tabular-nums;
    }

    .chart-scroll {
        --label: 320px;
        overflow-x: auto;
        border: 1px solid var(--border);
        border-radius: var(--radius-md);
        background:
            linear-gradient(var(--card), var(--card)) 0 0 / var(--label) 100% no-repeat,
            var(--muted);
        scrollbar-width: thin;
    }

    .chart {
        --label: 320px;
        --row: 38px;
        min-width: calc(var(--label) + var(--track));
    }

    /* a phone keeps most of its width for the timeline */
    @media (max-width: 640px) {
        .chart-scroll, .chart { --label: 184px; }
    }

    .gantt-head,
    .gantt-row {
        display: grid;
        grid-template-columns: var(--label) minmax(0, 1fr);
        align-items: stretch;
    }

    .gantt-row[hidden] { display: none !important; }

    .gantt-head {
        position: sticky;
        top: 0;
        z-index: 3;
        background: var(--card);
        border-bottom: 1px solid var(--border);
    }

    .label-col {
        position: sticky;
        left: 0;
        z-index: 2;
        display: flex;
        align-items: center;
        gap: 8px;
        min-height: var(--row);
        padding: 6px 12px;
        background: var(--card);
        border-right: 1px solid var(--border);
    }

    .gantt-head .label-col {
        color: var(--muted-foreground);
        font-size: 0.75rem;
        font-weight: 650;
    }

    .scale {
        position: relative;
        height: 40px;
    }

    .tick {
        position: absolute;
        top: 0;
        bottom: 0;
        display: flex;
        align-items: flex-end;
        padding: 0 6px 6px;
        color: var(--muted-foreground);
        font-size: 0.7rem;
        font-variant-numeric: tabular-nums;
        white-space: nowrap;
        pointer-events: none;
    }

    .tick::before {
        content: '';
        position: absolute;
        left: 0;
        top: 0;
        bottom: 0;
        width: 1px;
        background: var(--border);
    }

    /* a label the edge of the chart would cut keeps its line and drops its text */
    .tick.end { padding: 0; font-size: 0; }

    .chart.is-fit .tick.minor,
    .chart.is-fit .gridline.minor { display: none; }

    .today-flag {
        position: absolute;
        top: 0;
        bottom: 0;
        width: 0;
        z-index: 2;
        border-left: 2px solid var(--danger-fill);
    }

    .today-flag span {
        position: absolute;
        top: 3px;
        left: 4px;
        padding: 0 5px;
        line-height: 1.3;
        border-radius: 4px;
        background: var(--card);
        color: var(--danger);
        font-size: 0.75rem;
        font-weight: 650;
    }

    .gantt-row { border-bottom: 1px solid color-mix(in srgb, var(--border) 70%, transparent); }
    .gantt-row:last-child { border-bottom: 0; }
    .gantt-row.is-epic { background: color-mix(in srgb, var(--primary) 5%, transparent); }
    .gantt-row.is-epic .label-col { background: color-mix(in srgb, var(--primary) 5%, var(--card)); font-weight: 600; }
    .gantt-row.is-spec .label-col { padding-left: 28px; }
    .gantt-row.is-task .label-col { padding-left: 46px; }

    /* delivery order: the epics step aside and the specs read as one queue */
    .seq-only { display: none; }
    .chart.is-sequence .seq-only { display: inline; }
    .chart.is-sequence .gantt-row.is-spec .label-col { padding-left: 12px; }
    .chart.is-sequence .gantt-row.is-task .label-col { padding-left: 30px; }

    .gantt-row.is-lane .label-col {
        color: var(--muted-foreground);
        font-size: 0.75rem;
        font-weight: 650;
    }

    @media (max-width: 640px) {
        .gantt-row.is-spec .label-col { padding-left: 18px; }
        .gantt-row.is-task .label-col { padding-left: 28px; }
    }

    .fold {
        flex: 0 0 auto;
        width: 24px;
        height: 24px;
        padding: 0;
        border: 1px solid var(--input);
        border-radius: 7px;
        background: var(--card);
        color: var(--foreground);
        cursor: pointer;
        font-size: 0.7rem;
        line-height: 1;
    }

    .fold:hover { border-color: var(--primary); color: var(--primary); }

    .name {
        min-width: 0;
        display: flex;
        flex-direction: column;
        gap: 1px;
    }

    /* a title wraps whole rather than lose its end; the meta line keeps to two lines */
    .name .title {
        font-size: 0.82rem;
        line-height: 1.3;
        overflow-wrap: anywhere;
    }

    .name .meta {
        display: -webkit-box;
        -webkit-box-orient: vertical;
        -webkit-line-clamp: 2;
        overflow: hidden;
        overflow-wrap: anywhere;
        color: var(--muted-foreground);
        font-size: 0.7rem;
        font-weight: 450;
        line-height: 1.35;
    }

    .track {
        position: relative;
        min-height: var(--row);
        overflow: hidden;
    }

    .gridline,
    .today-line {
        position: absolute;
        top: 0;
        bottom: 0;
        width: 1px;
        background: color-mix(in srgb, var(--border) 80%, transparent);
        pointer-events: none;
    }

    .today-line { width: 2px; background: var(--danger-fill); z-index: 1; }

    /* bars sit on the middle of the row, which grows with a wrapped title */
    .bar {
        position: absolute;
        top: calc(50% - 10px);
        height: 20px;
        border-radius: 6px;
        min-width: 8px;
        background: color-mix(in srgb, var(--status-todo) 75%, transparent);
        z-index: 1;
    }

    .bar.todo { background: color-mix(in srgb, var(--status-todo) 75%, transparent); }
    .bar.planned { background: color-mix(in srgb, var(--status-planned) 80%, transparent); }
    .bar.progress { background: color-mix(in srgb, var(--status-progress) 85%, transparent); }
    .bar.review { background: color-mix(in srgb, var(--status-review) 80%, transparent); }
    .bar.done { background: color-mix(in srgb, var(--status-done) 80%, transparent); }
    .bar.risk { background: color-mix(in srgb, var(--risk) 85%, transparent); }

    .bar.epic {
        top: calc(50% - 8px);
        height: 16px;
        border-radius: 5px;
        background: color-mix(in srgb, var(--primary) 20%, transparent);
        box-shadow: inset 0 0 0 1px color-mix(in srgb, var(--primary) 55%, transparent);
        min-width: 10px;
    }

    .bar.epic.risk {
        background: color-mix(in srgb, var(--risk) 20%, transparent);
        box-shadow: inset 0 0 0 1px color-mix(in srgb, var(--risk) 60%, transparent);
    }

    .bar.epic.done {
        background: color-mix(in srgb, var(--status-done) 20%, transparent);
        box-shadow: inset 0 0 0 1px color-mix(in srgb, var(--status-done) 55%, transparent);
    }

    .bar.task { top: calc(50% - 7px); height: 14px; border-radius: 5px; }
    .bar.parallel { box-shadow: inset 0 0 0 1.5px var(--sky-fill); }

    .bar .fill {
        position: absolute;
        inset: 0 auto 0 0;
        background: rgba(255, 255, 255, 0.3);
        border-radius: inherit;
    }

    .bar.epic .fill { display: none; }

    .deadline {
        position: absolute;
        top: 50%;
        width: 10px;
        height: 10px;
        margin-left: -5px;
        transform: translateY(-50%) rotate(45deg);
        background: var(--warn-fill);
        border: 2px solid var(--card);
        z-index: 2;
    }

    .diamond {
        position: absolute;
        top: 50%;
        width: 11px;
        height: 11px;
        margin-left: -6px;
        transform: translateY(-50%) rotate(45deg);
        background: var(--status-planned);
        border: 2px solid var(--card);
        z-index: 2;
        padding: 0;
        cursor: default;
    }

    .diamond.on_track { background: var(--status-done); }
    .diamond.at_risk { background: var(--warn-fill); }
    .diamond.delayed { background: var(--danger-fill); }
    .diamond.done { background: var(--status-todo); }

    /* what a bar says stays in the row for a screen reader; the eye gets it from .plan-tip,
       which floats over the chart where a row would cut it */
    .tip {
        position: absolute;
        width: 1px;
        height: 1px;
        overflow: hidden;
        clip-path: inset(50%);
        white-space: nowrap;
    }

    .plan-tip {
        position: fixed;
        top: 0;
        left: 0;
        z-index: 60;
        width: max-content;
        max-width: min(280px, calc(100vw - 16px));
        padding: 9px 11px;
        border-radius: var(--radius-sm);
        background: var(--foreground);
        color: var(--background);
        font-size: 0.75rem;
        line-height: 1.4;
        font-weight: 450;
        box-shadow: var(--shadow-lg);
        pointer-events: none;
    }

    .plan-tip[hidden] { display: none; }

    .plan-tip strong { display: block; font-weight: 600; margin-bottom: 2px; }

    .forecast-note {
        margin: 12px 0 0;
        max-width: 96ch;
        color: var(--muted-foreground);
        font-size: 0.78rem;
        line-height: 1.5;
    }

    .legend {
        display: flex;
        flex-wrap: wrap;
        gap: 8px 16px;
        margin-top: 14px;
        color: var(--muted-foreground);
        font-size: 0.75rem;
    }

    .legend i {
        display: inline-block;
        width: 16px;
        height: 8px;
        margin-right: 6px;
        border-radius: 3px;
        vertical-align: middle;
    }

    .legend i.todo { background: color-mix(in srgb, var(--status-todo) 75%, transparent); }
    .legend i.planned { background: color-mix(in srgb, var(--status-planned) 80%, transparent); }
    .legend i.progress { background: color-mix(in srgb, var(--status-progress) 85%, transparent); }
    .legend i.review { background: color-mix(in srgb, var(--status-review) 80%, transparent); }
    .legend i.done { background: color-mix(in srgb, var(--status-done) 80%, transparent); }
    .legend i.risk { background: color-mix(in srgb, var(--risk) 85%, transparent); }

    .legend i.epic {
        background: color-mix(in srgb, var(--primary) 20%, transparent);
        box-shadow: inset 0 0 0 1px color-mix(in srgb, var(--primary) 55%, transparent);
    }

    .legend i.parallel { box-shadow: inset 0 0 0 1.5px var(--sky-fill); background: transparent; }

    .legend i.milestone {
        width: 8px;
        height: 8px;
        transform: rotate(45deg);
        background: var(--status-planned);
        border-radius: 1px;
    }

    .epic-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(min(100%, 270px), 1fr));
        gap: 14px;
    }

    .epic-card { padding: 18px 20px; }

    .epic-card .kicker {
        color: var(--primary);
        font-family: var(--font-mono);
        font-size: 0.72rem;
        font-weight: 600;
    }

    .epic-card h3 { margin: 4px 0 6px; font-size: 1rem; }
    .epic-card p { margin: 0; color: var(--muted-foreground); font-size: 0.84rem; line-height: 1.5; }

    .epic-card dl {
        display: grid;
        grid-template-columns: auto 1fr;
        gap: 5px 14px;
        margin: 14px 0 0;
        padding-top: 12px;
        border-top: 1px solid var(--border);
        font-size: 0.82rem;
    }

    .epic-card dt { color: var(--muted-foreground); }
    .epic-card dd { margin: 0; text-align: right; font-variant-numeric: tabular-nums; }
    .epic-card .slip { color: var(--warn); font-weight: 600; }
    .epic-card .chips { margin-top: 12px; }
    .epic-card .chip { padding: 2px 9px; font-family: var(--font-mono); font-size: 0.7rem; }

    .notes { padding: 18px 20px; }
    .notes h3 { margin: 0 0 12px; font-size: 1rem; }
    .notes ul { margin: 0; padding: 0; list-style: none; display: grid; gap: 8px; }

    .notes li {
        display: grid;
        grid-template-columns: minmax(0, 1fr);
        gap: 2px;
        padding-bottom: 8px;
        border-bottom: 1px solid var(--border);
        font-size: 0.84rem;
    }

    @media (min-width: 720px) {
        .notes li { grid-template-columns: 120px 92px minmax(0, 1fr); gap: 12px; }
    }

    .notes li:last-child { border-bottom: 0; padding-bottom: 0; }
    .notes time, .notes .tag { color: var(--muted-foreground); font-variant-numeric: tabular-nums; }

    .empty-plan { padding: 44px 24px; text-align: center; }
    .empty-plan h3 { margin: 0 0 8px; }
    .empty-plan p { margin: 0 auto; max-width: 62ch; color: var(--muted-foreground); }

    @media (max-width: 720px) {
        .plan-count { margin-left: 0; }
    }

    .group-switch { margin-top: 12px; }

    .bands { display: grid; gap: 14px; margin-bottom: 22px; }

    .band { padding: 14px 16px; }

    .band-head {
        display: flex;
        flex-wrap: wrap;
        align-items: baseline;
        gap: 6px 12px;
        margin-bottom: 10px;
    }

    .band-head h3 { margin: 0; font-size: 1rem; }

    .band-sub { color: var(--muted-foreground); font-size: 0.82rem; }

    .band-list { display: grid; gap: 6px; margin: 0; padding: 0; list-style: none; }

    .band-list a { font-weight: 600; }

    .band-list .meta { color: var(--muted-foreground); font-size: 0.78rem; }
</style>
@endpush

@section('content')
    @php
        $gantt = $gantt ?? ['bars' => [], 'milestones' => [], 'project_start' => null, 'project_end' => null, 'epics' => [], 'assignees' => []];
        $criticality = $criticality ?? ['alerts' => [], 'on_track' => true];
        $schedule = $schedule ?? ['notes' => []];
        $bars = is_array($gantt['bars'] ?? null) ? $gantt['bars'] : [];
        $epics = is_array($gantt['epics'] ?? null) ? $gantt['epics'] : [];
        $milestones = is_array($gantt['milestones'] ?? null) ? $gantt['milestones'] : [];
        $assignees = is_array($gantt['assignees'] ?? null) ? $gantt['assignees'] : [];
        $notes = is_array($schedule['notes'] ?? null) ? $schedule['notes'] : [];
        $alerts = is_array($criticality['alerts'] ?? null) ? $criticality['alerts'] : [];
        $start = $gantt['project_start'] ?? null;
        $end = $gantt['project_end'] ?? null;
        $span = 1;

        if ($start && $end) {
            $span = max(1, (new \DateTimeImmutable($end))->diff(new \DateTimeImmutable($start))->days + 1);
        }

        $pretty = function (?string $date): string {
            if ($date === null || $date === '') {
                return '—';
            }

            try {
                return (new \DateTimeImmutable(substr($date, 0, 10)))->format('j M Y');
            } catch (\Exception) {
                return $date;
            }
        };

        // "6 – 13 Oct", with the year only when it is not this one
        $range = function (?string $from, ?string $to) use ($pretty): string {
            if (! $from || ! $to) {
                return $pretty($from ?: $to);
            }

            try {
                $a = new \DateTimeImmutable(substr($from, 0, 10));
                $b = new \DateTimeImmutable(substr($to, 0, 10));
            } catch (\Exception) {
                return $from.' → '.$to;
            }

            $year = fn (\DateTimeImmutable $day): string => $day->format('Y') === date('Y') ? '' : ' '.$day->format('Y');

            return match (true) {
                $a == $b => $b->format('j M').$year($b),
                $a->format('Y-m') === $b->format('Y-m') => $a->format('j').' – '.$b->format('j M').$year($b),
                $a->format('Y') === $b->format('Y') => $a->format('j M').' – '.$b->format('j M').$year($b),
                default => $a->format('j M').$year($a).' – '.$b->format('j M').$year($b),
            };
        };

        $statusClass = function (string $status): string {
            $s = strtolower($status);

            return match (true) {
                str_contains($s, 'done') => 'done',
                str_contains($s, 'risk') => 'risk',
                str_contains($s, 'review') => 'review',
                str_contains($s, 'progress') => 'progress',
                str_contains($s, 'planned') => 'planned',
                default => 'todo',
            };
        };

        $statusLabel = function (string $status) use ($statusClass): string {
            return match ($statusClass($status)) {
                'done' => 'Done',
                'risk' => 'At risk',
                'review' => 'Review',
                'progress' => 'In progress',
                'planned' => 'Planned',
                default => 'To do',
            };
        };

        $offsetPct = function (?string $date) use ($start, $span): float {
            if (! $date || ! $start) {
                return 0;
            }

            $days = (new \DateTimeImmutable(substr($date, 0, 10)))->diff(new \DateTimeImmutable($start))->days;

            return min(100, max(0, ($days / $span) * 100));
        };

        $widthPct = function (?string $from, ?string $to) use ($span, $offsetPct): float {
            if (! $from || ! $to) {
                return 2.5;
            }

            $days = max(1, (new \DateTimeImmutable(substr($to, 0, 10)))->diff(new \DateTimeImmutable(substr($from, 0, 10)))->days + 1);
            $width = min(100, max(1.2, ($days / $span) * 100));
            $left = $offsetPct($from);

            return min($width, max(1.2, 100 - $left));
        };

        $ticks = [];

        if ($start && $end) {
            $startDt = new \DateTimeImmutable($start);
            $endDt = new \DateTimeImmutable($end);

            if ($span <= 21) {
                $step = $span <= 10 ? 1 : 2;

                for ($i = 0; $i <= $span; $i += $step) {
                    $ticks[] = [
                        'offset' => min(100, ($i / $span) * 100),
                        'label' => $startDt->modify('+'.$i.' days')->format('j M'),
                    ];
                }
            } elseif ($span <= 120) {
                $cursor = $startDt->modify('monday this week');

                if ($cursor < $startDt) {
                    $cursor = $cursor->modify('+7 days');
                }

                while ($cursor <= $endDt) {
                    $days = $startDt->diff($cursor)->days;
                    $ticks[] = [
                        'offset' => min(100, ($days / $span) * 100),
                        'label' => $cursor->format('j M'),
                    ];
                    $cursor = $cursor->modify('+7 days');
                }
            } else {
                $cursor = $startDt->modify('first day of this month');

                if ($cursor < $startDt) {
                    $cursor = $cursor->modify('first day of next month');
                }

                while ($cursor <= $endDt) {
                    $days = $startDt->diff($cursor)->days;
                    $ticks[] = [
                        'offset' => min(100, ($days / $span) * 100),
                        'label' => $cursor->format('M Y'),
                    ];
                    $cursor = $cursor->modify('first day of next month');
                }
            }
        }

        // fitted to the card there is room for about nine labels: the rest are minor
        $tickStep = (int) max(1, ceil(count($ticks) / 9));

        foreach ($ticks as $index => $tick) {
            $ticks[$index]['minor'] = $index % $tickStep !== 0;
            $ticks[$index]['end'] = $tick['offset'] > 90;
        }

        $today = new \DateTimeImmutable('today');
        $todayOffset = null;

        if ($start && $end) {
            $startDt = new \DateTimeImmutable($start);
            $endDt = new \DateTimeImmutable($end);

            if ($today >= $startDt && $today <= $endDt) {
                $todayOffset = min(100, ($startDt->diff($today)->days / $span) * 100);
            }
        }

        $dayPx = match (true) {
            $span <= 21 => 32,
            $span <= 60 => 20,
            $span <= 180 => 11,
            default => 6,
        };
        $trackMin = max(560, (int) round($span * $dayPx));
        // a plan wider than the card opens fitted to it, and zooms in on request
        $zoomable = $trackMin > 960;

        $tasksBySpec = [];
        $specBars = [];

        foreach ($bars as $bar) {
            if (! is_array($bar)) {
                continue;
            }

            $type = (string) ($bar['type'] ?? '');

            if ($type === 'task') {
                $id = (string) ($bar['id'] ?? '');
                $specCode = str_contains($id, '·') ? explode('·', $id, 2)[0] : $id;
                $tasksBySpec[$specCode][] = $bar;
            } elseif ($type === 'spec') {
                $specBars[(string) ($bar['id'] ?? '')] = $bar;
            }
        }

        $specNode = function (string $code, ?array $specBar, array $tasks) use ($statusClass): array {
            $rangeStart = null;
            $rangeEnd = null;
            $progress = [];
            $people = [];
            $hours = 0.0;

            if (is_array($specBar)) {
                $rangeStart = $specBar['start'] ?? null;
                $rangeEnd = $specBar['end'] ?? null;
                $progress[] = (float) ($specBar['progress'] ?? 0);
            }

            foreach ($tasks as $task) {
                $taskStart = $task['start'] ?? null;
                $taskEnd = $task['end'] ?? null;
                $rangeStart = $rangeStart === null ? $taskStart : ($taskStart !== null ? min($rangeStart, $taskStart) : $rangeStart);
                $rangeEnd = $rangeEnd === null ? $taskEnd : ($taskEnd !== null ? max($rangeEnd, $taskEnd) : $rangeEnd);
                $progress[] = (float) ($task['progress'] ?? 0);
                $hours += (float) ($task['estimate_hours'] ?? 0);

                if (! empty($task['assignee'])) {
                    $people[] = (string) $task['assignee'];
                }
            }

            $people = array_values(array_unique($people));
            $label = is_array($specBar) ? (string) ($specBar['label'] ?? $code) : $code;

            if (! is_array($specBar)) {
                $specTitle = trim((string) ($tasks[0]['spec_title'] ?? ''));

                if ($specTitle !== '') {
                    $label = $code.' — '.$specTitle;
                }
            }
            $status = is_array($specBar)
                ? (string) ($specBar['status'] ?? 'TODO')
                : (string) ($tasks[0]['spec_status'] ?? $tasks[0]['status'] ?? 'TODO');

            return [
                'code' => $code,
                'label' => $label,
                'status' => $status,
                'status_class' => $statusClass($status),
                'start' => $rangeStart,
                'end' => $rangeEnd,
                'progress' => $progress === [] ? 0 : array_sum($progress) / count($progress),
                'points' => is_array($specBar) ? ($specBar['points'] ?? null) : null,
                'assignees' => $people,
                'hours' => $hours > 0 ? round($hours, 1) : null,
                'tasks' => $tasks,
                'leaf' => $tasks === [],
                'blocked_by' => is_array($specBar)
                    ? ($specBar['depends_on'] ?? [])
                    : ($tasks[0]['spec_depends_on'] ?? []),
            ];
        };

        $claimed = [];
        $groups = [];

        foreach ($epics as $epic) {
            if (! is_array($epic) || empty($epic['code'])) {
                continue;
            }

            $children = [];

            foreach ($epic['spec_codes'] ?? [] as $code) {
                $code = (string) $code;
                $tasks = $tasksBySpec[$code] ?? [];
                $specBar = $specBars[$code] ?? null;

                if ($tasks === [] && $specBar === null) {
                    continue;
                }

                $children[] = $specNode($code, is_array($specBar) ? $specBar : null, $tasks);
                $claimed[$code] = true;
            }

            $epicStatus = match (true) {
                ! empty($epic['done']) => 'DONE',
                ! empty($epic['deadline']) && ! empty($epic['forecast_end']) && $epic['forecast_end'] > $epic['deadline'] => 'AT RISK',
                default => 'PLANNED',
            };

            $groups[] = [
                'id' => (string) $epic['code'],
                'loose' => false,
                'epic' => $epic,
                'status' => $epicStatus,
                'status_class' => $statusClass($epicStatus),
                'children' => $children,
            ];
        }

        $looseChildren = [];

        foreach (array_unique(array_merge(array_keys($specBars), array_keys($tasksBySpec))) as $code) {
            if (isset($claimed[$code])) {
                continue;
            }

            $looseChildren[] = $specNode(
                (string) $code,
                isset($specBars[$code]) && is_array($specBars[$code]) ? $specBars[$code] : null,
                $tasksBySpec[$code] ?? []
            );
        }

        usort($looseChildren, fn (array $a, array $b): int => [$a['start'], $a['end']] <=> [$b['start'], $b['end']]);

        if ($looseChildren !== []) {
            $looseStart = null;
            $looseEnd = null;

            foreach ($looseChildren as $child) {
                if ($child['start'] !== null) {
                    $looseStart = $looseStart === null ? $child['start'] : min($looseStart, $child['start']);
                }

                if ($child['end'] !== null) {
                    $looseEnd = $looseEnd === null ? $child['end'] : max($looseEnd, $child['end']);
                }
            }

            $groups[] = [
                'id' => '__loose',
                'loose' => true,
                'epic' => [
                    'code' => '',
                    'title' => 'No epic',
                    'objective' => null,
                    'deadline' => null,
                    'start' => $looseStart,
                    'forecast_end' => $looseEnd,
                    'points' => 0,
                    'spec_codes' => array_column($looseChildren, 'code'),
                ],
                'status' => 'PLANNED',
                'status_class' => 'planned',
                'children' => $looseChildren,
            ];
        }

        $taskCount = 0;
        // where each spec falls when the epics are set aside and the work reads as one queue
        $sequence = [];

        foreach ($groups as $group) {
            foreach ($group['children'] as $child) {
                $taskCount += count($child['tasks']);
                $sequence[$child['code']] = [$child['start'], $child['end']];
            }
        }

        asort($sequence);
        $sequence = array_flip(array_keys($sequence));
        $hoursPerDay = (float) ($gantt['assumptions']['hours_per_day'] ?? 6);

        $hasChart = $groups !== [] || $milestones !== [];
        $critical = collect($alerts)->contains(fn ($alert) => ($alert['level'] ?? '') === 'critical');
        $healthClass = ($criticality['on_track'] ?? true) && $alerts === []
            ? 'ok'
            : ($critical ? 'late' : 'at-risk');
        $healthLabel = $healthClass === 'ok' ? 'On track' : ($healthClass === 'late' ? 'Behind' : 'At risk');
        $milestoneLabel = function (string $status): string {
            return match ($status) {
                'at_risk' => 'At risk',
                'delayed' => 'Delayed',
                'done' => 'Done',
                default => 'On track',
            };
        };
    @endphp

    <div class="plan-page">
        <header class="page-head">
            <div>
                <h2>Plan</h2>
                <p class="sub">
                    Epics, deadlines, and the delivery forecast: a dependency-aware Gantt from specs and plans.
                    @if (($view['group'] ?? 'epic') === 'version')
                        Grouped by version.
                    @elseif (($view['group'] ?? 'epic') === 'sprint')
                        Grouped by two-week sprint.
                    @else
                        Grouped by epic.
                    @endif
                    Token spend stays on <a href="{{ route('larapilot.dashboard.usage') }}">Usage</a>.
                </p>
                @php
                    $estimateMode = $estimates['shown'] ?? 'traditional';
                    $estimateQuery = static fn (string $mode): array => array_filter(
                        array_merge(request()->query(), ['estimates' => $mode === 'traditional' ? null : $mode]),
                        static fn (mixed $value): bool => $value !== null && $value !== ''
                    );
                @endphp
                <div class="chips group-switch" role="group" aria-label="Estimates">
                    <span class="hint">Estimates</span>
                    <a href="{{ route('larapilot.dashboard.plan', $estimateQuery('traditional')) }}" @class(['chip', 'current' => $estimateMode === 'traditional'])>Traditional</a>
                    <a href="{{ route('larapilot.dashboard.plan', $estimateQuery('ai')) }}" @class(['chip', 'current' => $estimateMode === 'ai'])>With AI</a>
                </div>
                @if (! empty($estimates))
                    <p class="hint estimate-compare">
                        Traditionally ~{{ $estimates['traditional']['remaining_hours'] }} h left, done {{ $pretty($estimates['traditional']['forecast_end'] ?? null) }} ·
                        with AI ({{ $estimates['level'] }}) ~{{ $estimates['ai']['remaining_hours'] }} h, done {{ $pretty($estimates['ai']['forecast_end'] ?? null) }}.
                        The plans are written in traditional hours; with AI each task keeps the share <a href="{{ route('larapilot.dashboard.economics') }}#eco-ai">Economics</a> prices with, review and coordination included.
                    </p>
                @endif
                @if (count($view['options'] ?? []) > 1)
                    <div class="chips group-switch" role="group" aria-label="Group the plan by">
                        <span class="hint">Group by</span>
                        @foreach ($view['options'] as $option)
                            <a href="{{ route('larapilot.dashboard.plan', $option['key'] === $view['default'] ? [] : ['group' => $option['key']]) }}" @class(['chip', 'current' => $view['group'] === $option['key']])>{{ $option['label'] }}</a>
                        @endforeach
                    </div>
                @endif
            </div>
            <div class="page-actions">
                <div @class(['health', $healthClass])>
                    <span class="dot" aria-hidden="true"></span>
                    {{ $healthLabel }}
                </div>
                <a class="btn ghost" href="{{ route('larapilot.dashboard.plan.download') }}" title="Epics, user stories, tasks, milestones, and the forecast, as one Markdown file">@include('larapilot::dashboard.partials.icon', ['name' => 'download'])Download plan (.md)</a>
            </div>
    </header>

    @if (($view['versions'] ?? []) !== [])
        @include('larapilot::dashboard.partials.version-scope', [
            'scope' => $scope,
            'scopeRoute' => 'larapilot.dashboard.plan',
            'scopeParams' => ($view['group'] ?? 'epic') !== ($view['default'] ?? 'epic') ? ['group' => $view['group']] : [],
        ])
    @endif

    @if (($view['group'] ?? 'epic') !== 'epic' && ($bands ?? []) !== [])
        <div class="bands">
            @foreach ($bands as $band)
                <section class="card band">
                    <div class="band-head">
                        @if ($band['kind'] === 'version' && ! empty($band['version']))
                            <h3><a href="{{ route('larapilot.dashboard.versions.show', ['version' => $band['version']]) }}">{{ $band['label'] }}</a></h3>
                        @else
                            <h3>{{ $band['label'] }}</h3>
                        @endif
                        @if (isset($band['progress']))
                            <span class="band-sub">{{ $band['progress'] }}% delivered</span>
                        @endif
                        @if ($band['sub'] !== null)
                            <span class="band-sub">{{ $band['sub'] }}</span>
                        @endif
                        @if ($band['state'] === 'shipped')
                            <span class="chip">Shipped</span>
                        @elseif (in_array($band['state'], ['in_progress', 'current'], true))
                            <span class="chip current">Current</span>
                        @elseif (($band['proposed'] ?? 0) > 0)
                            <span class="chip stale">Proposed</span>
                        @endif
                    </div>
                    @if ($band['items'] === [])
                        <p class="hint">Nothing in this {{ $band['kind'] === 'sprint' ? 'sprint' : 'version' }}.</p>
                    @else
                        <ul class="band-list">
                            @foreach ($band['items'] as $item)
                                <li>
                                    <a href="{{ route('larapilot.dashboard.spec', ['code' => $item['code']]) }}">{{ $item['code'] }}</a>
                                    {{ $item['title'] }}
                                    <span class="meta">{{ (int) ($item['points'] ?? 0) }} SP</span>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </section>
            @endforeach
        </div>
    @endif

    <div class="metrics">
            <div class="card metric">
                <div class="metric-label">Window</div>
                <div class="metric-value is-date">{{ $pretty($start) }}</div>
                <div class="metric-note">through {{ $pretty($end) }} · {{ $span }} days</div>
            </div>
            <div class="card metric">
                <div class="metric-label">Remaining</div>
                <div class="metric-value">{{ $criticality['remaining_points'] ?? 0 }} <span class="metric-unit">SP</span></div>
                <div class="metric-note">~{{ $criticality['remaining_hours'] ?? 0 }} h · ~{{ $criticality['forecast_work_days'] ?? 0 }} work-days</div>
            </div>
            <div class="card metric">
                <div class="metric-label">Forecast end</div>
                <div class="metric-value is-date">{{ $pretty($criticality['forecast_end'] ?? null) }}</div>
                <div class="metric-note">the day the last open spec is done</div>
            </div>
            <div class="card metric">
                <div class="metric-label">Scope</div>
                <div class="metric-value">{{ count($epics) }} <span class="metric-unit">epics</span></div>
                <div class="metric-note">{{ $taskCount }} tasks · {{ count($milestones) }} milestones</div>
            </div>
        </div>

        @if ($alerts !== [])
            <div class="alerts">
                @foreach ($alerts as $alert)
                    <div @class(['alert', $alert['level'] ?? 'warning'])>
                        <strong>{{ $alert['label'] ?? 'Alert' }}</strong>
                        @if (! empty($alert['date']))
                            <span class="when"> · {{ $pretty($alert['date']) }}</span>
                        @endif
                        <div>{{ $alert['message'] ?? '' }}</div>
                    </div>
                @endforeach
            </div>
        @endif

        @if ($milestones !== [])
            <div class="milestones" aria-label="Milestones">
                @foreach ($milestones as $milestone)
                    <article @class(['milestone-card', $milestone['status'] ?? 'on_track'])>
                        <div class="date">{{ $pretty($milestone['date'] ?? null) }}@if (! empty($milestone['release'])) · release {{ $milestone['release'] }}@endif</div>
                        <strong>{{ $milestone['label'] ?? 'Deadline' }}</strong>
                        <span class="state">{{ $milestoneLabel((string) ($milestone['status'] ?? 'on_track')) }}</span>
                        @if (! empty($milestone['note']))
                            <p class="note">{{ $milestone['note'] }}</p>
                        @endif
                    </article>
                @endforeach
            </div>
        @endif

        @if (! $hasChart)
            <section class="card empty-plan">
                <h3>Nothing scheduled yet</h3>
                <p>Specs become rows here as soon as they exist. A plan with tasks, dependencies, and assignees turns each story into a Gantt. Deadlines are recorded with <code>larapilot:schedule-set</code>.</p>
            </section>
        @else
            <section class="card chart-card">
                <div class="plan-tools">
                    <label class="field">Search
                        <input type="search" id="plan-q" placeholder="Epic, spec, task…" autocomplete="off">
                    </label>
                    <label class="field">Assignee
                        <select id="plan-assignee">
                            <option value="">Everyone</option>
                            @foreach ($assignees as $person)
                                <option value="{{ strtolower($person) }}">{{ $person }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="field">Status
                        <select id="plan-status">
                            <option value="">Any</option>
                            <option value="todo">To do</option>
                            <option value="planned">Planned</option>
                            <option value="progress">In progress</option>
                            <option value="review">Review</option>
                            <option value="done">Done</option>
                            <option value="risk">At risk</option>
                        </select>
                    </label>
                    @if (count($sequence) > 1)
                        <label class="field">View
                            <select id="plan-order">
                                <option value="epic">By epic</option>
                                <option value="sequence">Delivery order</option>
                            </select>
                        </label>
                    @endif
                    @if ($zoomable)
                        <label class="field">Zoom
                            <select id="plan-zoom">
                                <option value="fit">Whole plan</option>
                                <option value="detail">Detail</option>
                            </select>
                        </label>
                    @endif
                    @if ($taskCount > 0)
                        <label class="check">
                            <input type="checkbox" id="plan-tasks" checked>
                            Show tasks
                        </label>
                    @endif
                    <span class="plan-count" id="plan-count"></span>
                </div>

                <div class="chart-scroll">
                    <div @class(['chart', 'is-fit' => $zoomable]) style="--track: {{ $zoomable ? 560 : $trackMin }}px;" data-track="{{ $trackMin }}">
                        <div class="gantt-head">
                            <div class="label-col">Schedule</div>
                            <div class="scale">
                                @foreach ($ticks as $tick)
                                    <span @class(['tick', 'minor' => $tick['minor'], 'end' => $tick['end']]) style="left: {{ $tick['offset'] }}%;">{{ $tick['label'] }}</span>
                                @endforeach
                                @if ($todayOffset !== null)
                                    <span class="today-flag" style="left: {{ $todayOffset }}%;"><span>Today</span></span>
                                @endif
                            </div>
                        </div>

                        @if ($milestones !== [])
                            <div class="gantt-row is-lane" data-kind="lane">
                                <div class="label-col">Milestones</div>
                                <div class="track">
                                    @foreach ($ticks as $tick)
                                        <span @class(['gridline', 'minor' => $tick['minor']]) style="left: {{ $tick['offset'] }}%;"></span>
                                    @endforeach
                                    @if ($todayOffset !== null)
                                        <span class="today-line" style="left: {{ $todayOffset }}%;"></span>
                                    @endif
                                    @foreach ($milestones as $milestone)
                                        <button type="button" @class(['diamond', $milestone['status'] ?? 'on_track']) style="left: {{ $offsetPct($milestone['date'] ?? null) }}%;" aria-label="{{ $milestone['label'] ?? 'Deadline' }}">
                                            <span class="tip">
                                                <strong>{{ $milestone['label'] ?? 'Deadline' }}</strong>
                                                {{ $pretty($milestone['date'] ?? null) }} · {{ $milestoneLabel((string) ($milestone['status'] ?? 'on_track')) }}
                                                @if (! empty($milestone['note']))
                                                    <br>{{ $milestone['note'] }}
                                                @endif
                                            </span>
                                        </button>
                                    @endforeach
                                </div>
                            </div>
                        @endif

                        @foreach ($groups as $group)
                            @php
                                $epic = $group['epic'];
                                $epicId = $group['id'];
                                $epicStart = $epic['start'] ?? null;
                                $epicEnd = $epic['forecast_end'] ?? null;
                                $childPeople = [];

                                foreach ($group['children'] as $child) {
                                    foreach ($child['assignees'] as $person) {
                                        $childPeople[] = strtolower($person);
                                    }
                                }

                                $childPeople = array_values(array_unique($childPeople));
                                $epicSearch = strtolower(implode(' ', array_filter([
                                    $epic['code'] ?? '',
                                    $epic['title'] ?? '',
                                    $epic['objective'] ?? '',
                                    $epic['deadline'] ?? '',
                                ])));
                            @endphp
                            <div
                                class="gantt-row is-epic"
                                data-kind="epic"
                                data-epic="{{ $epicId }}"
                                data-open="1"
                                data-search="{{ $epicSearch }}"
                                data-status="{{ $group['status_class'] }}"
                                data-assignee="{{ implode(',', $childPeople) }}"
                            >
                                <div class="label-col">
                                    @if ($group['children'] !== [])
                                        <button type="button" class="fold" aria-expanded="true" aria-label="Collapse {{ $epic['title'] ?? 'group' }}">▾</button>
                                    @endif
                                    <div class="name">
                                        <span class="title">
                                            @if ($group['loose'])
                                                No epic
                                            @else
                                                {{ $epic['code'] ?? '' }} — {{ $epic['title'] ?? '' }}
                                            @endif
                                        </span>
                                        <span class="meta">
                                            @if (! $group['loose'] && ! empty($epic['objective']))
                                                {{ $epic['objective'] }}
                                            @endif
                                            @if (! empty($epic['deadline']))
                                                · due {{ $pretty($epic['deadline']) }}
                                            @endif
                                            @if (! empty($epic['points']))
                                                · {{ $epic['points'] }} SP
                                            @endif
                                        </span>
                                    </div>
                                </div>
                                <div class="track">
                                    @foreach ($ticks as $tick)
                                        <span @class(['gridline', 'minor' => $tick['minor']]) style="left: {{ $tick['offset'] }}%;"></span>
                                    @endforeach
                                    @if ($todayOffset !== null)
                                        <span class="today-line" style="left: {{ $todayOffset }}%;"></span>
                                    @endif
                                    @if ($epicStart && $epicEnd)
                                        <div @class(['bar', 'epic', $group['status_class']]) style="left: {{ $offsetPct($epicStart) }}%; width: {{ $widthPct($epicStart, $epicEnd) }}%;" tabindex="0">
                                            <span class="tip">
                                                <strong>{{ $group['loose'] ? 'No epic' : (($epic['code'] ?? '').' — '.($epic['title'] ?? '')) }}</strong>
                                                {{ $pretty($epicStart) }} → {{ $pretty($epicEnd) }}
                                                @if (! empty($epic['deadline']))
                                                    <br>Deadline {{ $pretty($epic['deadline']) }}
                                                @endif
                                                @if (! empty($epic['objective']))
                                                    <br>{{ $epic['objective'] }}
                                                @endif
                                            </span>
                                        </div>
                                    @endif
                                    @if (! empty($epic['deadline']))
                                        <span class="deadline" style="left: {{ $offsetPct($epic['deadline']) }}%;">
                                            <span class="tip"><strong>Epic deadline</strong>{{ $pretty($epic['deadline']) }}</span>
                                        </span>
                                    @endif
                                </div>
                            </div>

                            @foreach ($group['children'] as $child)
                                @php
                                    $specSearch = strtolower($child['label'].' '.$child['code']);
                                    $specPeople = array_map('strtolower', $child['assignees']);
                                @endphp
                                <div
                                    class="gantt-row is-spec"
                                    data-kind="spec"
                                    data-epic="{{ $epicId }}"
                                    data-spec="{{ $child['code'] }}"
                                    data-seq="{{ $sequence[$child['code']] ?? 0 }}"
                                    data-leaf="{{ $child['leaf'] ? '1' : '0' }}"
                                    data-search="{{ $specSearch }}"
                                    data-status="{{ $child['status_class'] }}"
                                    data-assignee="{{ implode(',', $specPeople) }}"
                                >
                                    <div class="label-col">
                                        <div class="name">
                                            <span class="title">{{ $child['label'] }}</span>
                                            <span class="meta">
                                                <span class="seq-only">{{ $group['loose'] ? 'No epic' : ($epic['code'] ?? '') }} ·</span>
                                                {{ $statusLabel($child['status']) }}
                                                · {{ $range($child['start'], $child['end']) }}
                                                @if ($child['blocked_by'] !== [] && $child['status_class'] !== 'done')
                                                    · after {{ implode(', ', $child['blocked_by']) }}
                                                @endif
                                                @if ($child['hours'])
                                                    · {{ $child['hours'] }} h
                                                @endif
                                                @if ($specPeople !== [])
                                                    · {{ implode(', ', $child['assignees']) }}
                                                @endif
                                            </span>
                                        </div>
                                    </div>
                                    <div class="track">
                                        @foreach ($ticks as $tick)
                                            <span @class(['gridline', 'minor' => $tick['minor']]) style="left: {{ $tick['offset'] }}%;"></span>
                                        @endforeach
                                        @if ($todayOffset !== null)
                                            <span class="today-line" style="left: {{ $todayOffset }}%;"></span>
                                        @endif
                                        @if ($child['start'] && $child['end'])
                                            <div @class(['bar', 'spec', $child['status_class']]) style="left: {{ $offsetPct($child['start']) }}%; width: {{ $widthPct($child['start'], $child['end']) }}%;" tabindex="0">
                                                <span class="fill" style="width: {{ round(((float) $child['progress']) * 100) }}%;"></span>
                                                <span class="tip">
                                                    <strong>{{ $child['label'] }}</strong>
                                                    {{ $statusLabel($child['status']) }} · {{ $pretty($child['start']) }} → {{ $pretty($child['end']) }}
                                                    @if ($child['points'])
                                                        <br>{{ $child['points'] }} SP
                                                    @endif
                                                    @if ($child['hours'])
                                                        <br>{{ $child['hours'] }} h estimated
                                                    @endif
                                                    @if ($child['blocked_by'] !== [])
                                                        <br>After {{ implode(', ', $child['blocked_by']) }}
                                                    @endif
                                                </span>
                                            </div>
                                        @endif
                                    </div>
                                </div>

                                @foreach ($child['tasks'] as $task)
                                    @php
                                        $taskStatus = $statusClass((string) ($task['status'] ?? ''));
                                        $taskSearch = strtolower(implode(' ', array_filter([
                                            $task['label'] ?? '',
                                            $task['task_id'] ?? '',
                                            $task['assignee'] ?? '',
                                            implode(' ', $task['depends_on'] ?? []),
                                        ])));
                                        $deps = is_array($task['depends_on'] ?? null) ? $task['depends_on'] : [];
                                        $taskMeta = array_filter([
                                            $task['assignee'] ?? null,
                                            ! empty($task['parallel']) ? 'parallel' : null,
                                            $deps !== [] ? 'after '.implode(', ', $deps) : null,
                                            ! empty($task['estimate_hours']) ? $task['estimate_hours'].' h' : null,
                                        ]);
                                    @endphp
                                    <div
                                        class="gantt-row is-task"
                                        data-kind="task"
                                        data-epic="{{ $epicId }}"
                                        data-spec="{{ $child['code'] }}"
                                        data-seq="{{ $sequence[$child['code']] ?? 0 }}"
                                        data-leaf="1"
                                        data-search="{{ $taskSearch }}"
                                        data-status="{{ $taskStatus }}"
                                        data-assignee="{{ strtolower((string) ($task['assignee'] ?? '')) }}"
                                    >
                                        <div class="label-col">
                                            <div class="name">
                                                {{-- the row already sits under its spec: drop the repeated "US-001 / " --}}
                                                <span class="title">{{ \Illuminate\Support\Str::after((string) ($task['label'] ?? ''), $child['code'].' / ') }}</span>
                                                <span class="meta">{{ implode(' · ', $taskMeta) }}</span>
                                            </div>
                                        </div>
                                        <div class="track">
                                            @foreach ($ticks as $tick)
                                                <span @class(['gridline', 'minor' => $tick['minor']]) style="left: {{ $tick['offset'] }}%;"></span>
                                            @endforeach
                                            @if ($todayOffset !== null)
                                                <span class="today-line" style="left: {{ $todayOffset }}%;"></span>
                                            @endif
                                            <div @class(['bar', 'task', $taskStatus, 'parallel' => ! empty($task['parallel'])]) style="left: {{ $offsetPct($task['start'] ?? null) }}%; width: {{ $widthPct($task['start'] ?? null, $task['end'] ?? null) }}%;" tabindex="0">
                                                <span class="fill" style="width: {{ round(((float) ($task['progress'] ?? 0)) * 100) }}%;"></span>
                                                <span class="tip">
                                                    <strong>{{ $task['label'] ?? '' }}</strong>
                                                    {{ $statusLabel((string) ($task['status'] ?? '')) }} · {{ $pretty($task['start'] ?? null) }} → {{ $pretty($task['end'] ?? null) }}
                                                    @if (! empty($task['assignee']))
                                                        <br>{{ $task['assignee'] }}
                                                    @endif
                                                    @if (! empty($task['parallel']))
                                                        <br>Can run in parallel
                                                    @endif
                                                    @if ($deps !== [])
                                                        <br>After {{ implode(', ', $deps) }}
                                                    @endif
                                                </span>
                                            </div>
                                        </div>
                                    </div>
                                @endforeach
                            @endforeach
                        @endforeach
                    </div>
                </div>

                <p class="forecast-note">
                    Open work is queued from today, one spec at a time: what is in progress first, then by priority, and never before the specs it is blocked by — a spec that blocks a more urgent one is as urgent as it.
                    A working day is {{ $hoursPerDay }} h, Monday to Friday; a spec with no plan counts {{ (float) ($gantt['assumptions']['hours_per_point'] ?? 4) }} h for each story point.
                    Tasks overlap only when they have different assignees. Done work sits on the days the ledger recorded it. <code>/larapilot-schedule</code> re-plans the order and the dates.
                </p>

                <div class="plan-tip" id="plan-tip" aria-hidden="true" hidden></div>

                <div class="legend" aria-label="Legend">
                    <span><i class="epic"></i> Epic window</span>
                    <span><i class="todo"></i> To do</span>
                    <span><i class="planned"></i> Planned</span>
                    <span><i class="progress"></i> In progress</span>
                    <span><i class="review"></i> Review</span>
                    <span><i class="done"></i> Done</span>
                    <span><i class="risk"></i> At risk</span>
                    <span><i class="parallel"></i> Parallel</span>
                    <span><i class="milestone"></i> Milestone</span>
                </div>
            </section>
        @endif

        @if ($epics !== [])
            <div class="epic-grid">
                @foreach ($epics as $epic)
                    @php
                        $slips = ! empty($epic['deadline']) && ! empty($epic['forecast_end']) && $epic['forecast_end'] > $epic['deadline'];
                    @endphp
                    <article class="card epic-card">
                        <div class="kicker">{{ $epic['code'] ?? '' }}</div>
                        <h3>{{ $epic['title'] ?? '' }}</h3>
                        @if (! empty($epic['objective']))
                            <p>{{ $epic['objective'] }}</p>
                        @endif
                        <dl>
                            <dt>Deadline</dt>
                            <dd>{{ $pretty($epic['deadline'] ?? null) }}</dd>
                            <dt>Forecast</dt>
                            <dd @class(['slip' => $slips])>{{ $pretty($epic['forecast_end'] ?? null) }}</dd>
                            <dt>Points</dt>
                            <dd>{{ $epic['points'] ?? 0 }} SP</dd>
                            <dt>Specs</dt>
                            <dd>{{ count($epic['spec_codes'] ?? []) }}</dd>
                        </dl>
                        @if (! empty($epic['spec_codes']))
                            <div class="chips">
                                @foreach ($epic['spec_codes'] as $code)
                                    <span class="chip">{{ $code }}</span>
                                @endforeach
                            </div>
                        @endif
                    </article>
                @endforeach
            </div>
        @endif

        @if ($notes !== [])
            <section class="card notes">
                <h3>Schedule notes</h3>
                <ul>
                    @foreach (array_reverse($notes) as $note)
                        <li>
                            <time>{{ $pretty(isset($note['ts']) ? substr((string) $note['ts'], 0, 10) : null) }}</time>
                            <span class="tag">{{ $milestoneLabel((string) ($note['status'] ?? 'on_track')) }}</span>
                            <span>{{ $note['message'] ?? '' }}</span>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif
    </div>
@endsection

@if (($gantt['bars'] ?? []) !== [] || ($gantt['milestones'] ?? []) !== [])
@push('scripts')
<script>
(() => {
    const chart = document.querySelector('.chart');
    if (!chart) return;

    const rows = Array.from(chart.querySelectorAll('.gantt-row[data-kind]'));
    const order = document.getElementById('plan-order');
    const q = document.getElementById('plan-q');
    const assignee = document.getElementById('plan-assignee');
    const status = document.getElementById('plan-status');
    const tasksToggle = document.getElementById('plan-tasks');
    const count = document.getElementById('plan-count');

    const needle = () => (q && q.value ? q.value.trim().toLowerCase() : '');
    const sequenced = () => !!order && order.value === 'sequence';

    const passesAssignee = (row) => {
        if (!assignee || assignee.value === '') return true;
        return (row.dataset.assignee || '').split(',').filter(Boolean).includes(assignee.value);
    };

    const passesStatus = (row) => {
        if (!status || status.value === '') return true;
        return row.dataset.status === status.value;
    };

    const passesSearch = (row, term) => term === '' || (row.dataset.search || '').includes(term);

    const leavesOf = (row) => rows.filter((candidate) => {
        if (candidate.dataset.leaf !== '1') return false;
        if (row.dataset.kind === 'epic') return candidate.dataset.epic === row.dataset.epic;
        if (row.dataset.kind === 'spec') return candidate.dataset.epic === row.dataset.epic && candidate.dataset.spec === row.dataset.spec;
        return false;
    });

    const showAncestors = (visible, row) => {
        rows.forEach((candidate) => {
            if (candidate.dataset.kind === 'epic' && candidate.dataset.epic === row.dataset.epic) visible.add(candidate);
            if (candidate.dataset.kind === 'spec' && row.dataset.kind === 'task' && candidate.dataset.epic === row.dataset.epic && candidate.dataset.spec === row.dataset.spec) {
                visible.add(candidate);
            }
        });
    };

    const render = () => {
        const term = needle();
        const detail = !tasksToggle || tasksToggle.checked;
        const flat = sequenced();
        const collapsed = new Set(rows.filter((row) => row.dataset.kind === 'epic' && row.dataset.open === '0').map((row) => row.dataset.epic));
        const visible = new Set();
        const leaves = rows.filter((row) => row.dataset.leaf === '1');

        leaves.forEach((row) => {
            if (!passesAssignee(row) || !passesStatus(row) || !passesSearch(row, term)) return;
            visible.add(row);
            showAncestors(visible, row);
        });

        const narrowing = term !== '' || (assignee && assignee.value !== '') || (status && status.value !== '');

        if (!narrowing) {
            rows.forEach((row) => {
                if (row.dataset.kind === 'epic') visible.add(row);
            });
        }

        rows.filter((row) => row.dataset.leaf !== '1' && row.dataset.kind !== 'lane').forEach((row) => {
            if (term === '' || !passesSearch(row, term)) return;
            const descendants = leavesOf(row).filter((leaf) => passesAssignee(leaf) && passesStatus(leaf));
            if (descendants.length === 0 && row.dataset.kind !== 'epic') return;
            visible.add(row);
            descendants.forEach((leaf) => visible.add(leaf));
            showAncestors(visible, row);
        });

        let shown = 0;
        rows.forEach((row) => {
            if (row.dataset.kind === 'lane') {
                row.hidden = false;
                return;
            }

            let show = visible.has(row);
            if (row.dataset.kind === 'task' && !detail) show = false;
            if (row.dataset.kind === 'epic' && flat) show = false;
            if ((row.dataset.kind === 'spec' || row.dataset.kind === 'task') && !flat && collapsed.has(row.dataset.epic)) show = false;
            row.hidden = !show;
            if (show) shown += 1;
        });

        if (count) count.textContent = shown + ' rows';
    };

    rows.filter((row) => row.dataset.kind === 'epic').forEach((row) => {
        const button = row.querySelector('.fold');
        if (!button) return;
        button.addEventListener('click', () => {
            const open = row.dataset.open !== '0';
            row.dataset.open = open ? '0' : '1';
            button.setAttribute('aria-expanded', open ? 'false' : 'true');
            button.textContent = open ? '▸' : '▾';
            render();
        });
    });

    [q, assignee, status, tasksToggle].forEach((el) => {
        if (!el) return;
        el.addEventListener('input', render);
        el.addEventListener('change', render);
    });

    // Delivery order lifts the specs out of their epics, each with its tasks behind it.
    const arrange = () => {
        const flat = sequenced();
        const list = flat
            ? rows.filter((row) => row.dataset.seq !== undefined).sort((a, b) => a.dataset.seq - b.dataset.seq)
            : rows;

        chart.classList.toggle('is-sequence', flat);
        list.forEach((row) => chart.appendChild(row));
        render();
    };

    if (order) order.addEventListener('change', arrange);

    // Whatever the zoom, the chart opens on today, not on the day the project began.
    const scroller = chart.closest('.chart-scroll');
    const flag = chart.querySelector('.today-flag');
    const zoom = document.getElementById('plan-zoom');

    const focus = () => {
        if (scroller && flag) scroller.scrollLeft = Math.max(0, flag.offsetLeft - 64);
    };

    if (zoom) {
        zoom.addEventListener('change', () => {
            const fit = zoom.value === 'fit';
            chart.classList.toggle('is-fit', fit);
            chart.style.setProperty('--track', (fit ? 560 : chart.dataset.track) + 'px');
            focus();
        });
    }

    // One tooltip for every bar, placed against the window so no row clips it.
    const tip = document.getElementById('plan-tip');

    const showTip = (mark, x) => {
        const source = mark.querySelector('.tip');
        if (!tip || !source) return;

        tip.innerHTML = source.innerHTML;
        tip.hidden = false;

        const box = mark.getBoundingClientRect();
        const edge = scroller ? scroller.getBoundingClientRect().left + chart.querySelector('.label-col').offsetWidth : 0;
        const left = Math.min(Math.max(x ?? Math.max(box.left, edge), 8), window.innerWidth - tip.offsetWidth - 8);
        const above = box.top - tip.offsetHeight - 8;

        tip.style.left = Math.max(8, left) + 'px';
        tip.style.top = (above >= 8 ? above : box.bottom + 8) + 'px';
    };

    const hideTip = () => {
        if (tip) tip.hidden = true;
    };

    const marked = (event) => (event.target instanceof Element ? event.target.closest('.bar, .diamond, .deadline') : null);

    chart.addEventListener('mouseover', (event) => {
        const mark = marked(event);
        if (mark) showTip(mark, event.clientX + 12);
    });
    chart.addEventListener('mouseout', (event) => {
        const mark = marked(event);
        if (mark && !mark.contains(event.relatedTarget)) hideTip();
    });
    chart.addEventListener('focusin', (event) => {
        const mark = marked(event);
        if (mark) showTip(mark);
    });
    chart.addEventListener('focusout', hideTip);
    if (scroller) scroller.addEventListener('scroll', hideTip, { passive: true });
    window.addEventListener('scroll', hideTip, { passive: true });

    render();
    focus();
})();
</script>
@endpush
@endif
