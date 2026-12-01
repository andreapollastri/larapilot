<?php

declare(strict_types=1);

namespace Larapilot\Support;

/**
 * How much of a task's hours AI takes off, the way a person reads it.
 *
 * The estimates of the backlog — the hours of a plan, the story points —
 * are the effort of the work done the traditional way: a developer writing
 * every line. Built with AI, a task takes a share of those hours, smaller
 * where the work is repetitive and well described (a model with its
 * migration, tests, docs) and larger where judgment and outside systems
 * lead (an integration, a fix, the review). Coordination, review, and the
 * human gate (the PM/QA buffer) are not shortened at all: they are where
 * AI work waits for people.
 *
 * The savings below are a "typical" team working with a coding agent on
 * specs and plans; the controlled studies span from about +20% time
 * (experts in large repositories they know, early-2025 tools) to −56%
 * (a well-scoped task), so `cautious` and `agentic` move them down and up.
 * Measured sessions of the project replace them as soon as enough stories
 * are delivered (see `EconomicsService::aiModel`).
 */
final class AiLeverage
{
    /** Share of the hours saved per kind of task, at the `typical` level. */
    public const SAVINGS = [
        'scaffold' => 0.60,
        'docs' => 0.60,
        'test' => 0.55,
        'ui' => 0.45,
        'build' => 0.40,
        'fix' => 0.30,
        'integration' => 0.25,
    ];

    /** For hours that come from story points, with no plan to split them by kind. */
    public const BLENDED_SAVING = 0.40;

    /** How far each level moves the savings. */
    public const LEVELS = [
        'cautious' => 0.5,
        'typical' => 1.0,
        'agentic' => 1.35,
    ];

    /** No task is free: someone still reads, runs, and owns every line. */
    public const MAX_SAVING = 0.80;

    /** @var array<string, string> */
    private const PATTERNS = [
        'fix' => '/\b(fix|bug|hotfix|rework|regression)\b/i',
        'test' => '/\b(tests?|pest|phpunit|e2e|dusk|playwright|coverage|qa)\b/i',
        'docs' => '/\b(docs?|documentation|readme|changelog|openapi|tutorial|runbook|copy|translations?|i18n|lang)\b/i',
        'integration' => '/\b(integration|webhooks?|oauth|sso|stripe|paypal|payments?|third[- ]party|external api|api client|deploy|infra|infrastructure|ci|pipeline|devops|security|performance|cache|queues?|import|export|migration of data|etl)\b/i',
        'scaffold' => '/\b(entity|model|migrations?|factory|factories|seeders?|scaffold|crud|resource|bootstrap|branch|task-00)\b/i',
        'ui' => '/\b(ui|ux|view|views|blade|livewire|inertia|vue|react|svelte|frontend|front-end|component|page|screen|layout|css|tailwind|filament|form)\b/i',
    ];

    public static function level(?string $level): string
    {
        $level = strtolower(trim((string) $level));

        return isset(self::LEVELS[$level]) ? $level : 'typical';
    }

    /**
     * The kind of a plan task, from its type and title.
     *
     * @param  array<string, mixed>  $task
     */
    public static function kind(array $task): string
    {
        $type = (string) ($task['type'] ?? '');
        $text = $type.' '.(string) ($task['title'] ?? '');

        foreach (self::PATTERNS as $kind => $pattern) {
            if (preg_match($pattern, $text) === 1) {
                return $kind;
            }
        }

        return 'build';
    }

    public static function saving(string $kind, string $level = 'typical'): float
    {
        $base = self::SAVINGS[$kind] ?? self::BLENDED_SAVING;

        return round(min(self::MAX_SAVING, $base * self::LEVELS[self::level($level)]), 3);
    }

    /**
     * The share of a task's traditional hours it takes with AI.
     *
     * @param  array<string, mixed>  $task
     */
    public static function share(array $task, string $level = 'typical'): float
    {
        return 1 - self::saving(self::kind($task), $level);
    }

    public static function blendedShare(string $level = 'typical'): float
    {
        return 1 - round(min(self::MAX_SAVING, self::BLENDED_SAVING * self::LEVELS[self::level($level)]), 3);
    }

    /**
     * The same ratio for one plan task, by its kind.
     *
     * @param  array<string, mixed>  $task
     */
    public static function taskRatio(array $task, string $level = 'typical', float $buffer = 1.15): float
    {
        return round((self::share($task, $level) + max(0.0, $buffer - 1)) / max(1.0, $buffer), 4);
    }

    /**
     * Hours with AI for each traditional hour, once review and coordination
     * are counted: they are `$buffer - 1` of the work and AI does not
     * shorten them. Economics and Forecast read the same ratio.
     */
    public static function effortRatio(string $level = 'typical', float $buffer = 1.15): float
    {
        return round((self::blendedShare($level) + max(0.0, $buffer - 1)) / max(1.0, $buffer), 4);
    }
}
