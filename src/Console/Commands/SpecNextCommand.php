<?php

declare(strict_types=1);

namespace Larapilot\Console\Commands;

use Larapilot\Services\ConfigService;
use Larapilot\Services\SpecService;
use Larapilot\Services\StoryBranchService;
use Larapilot\Services\VersionService;
use Larapilot\Support\LarapilotCommand;

class SpecNextCommand extends LarapilotCommand
{
    protected $signature = 'larapilot:spec-next
                            {--status= : Status filter (defaults to TODO)}
                            {--release= : Only the stories of this version (x.y.z), or of none (none)}
                            {--task= : Return only this task id, e.g. TASK-01 — without the story body}
                            {--story : With --task, return the story body as well}
                            {--fields= : Comma-separated task keys to keep (id is always kept)}';

    protected $description = 'Auto-select the first eligible spec: the version the work is on first, then by priority and code';

    public function handle(SpecService $specs, ConfigService $config, VersionService $versions, StoryBranchService $branches): int
    {
        $status = $this->option('status') ?? $config->status('todo');
        $asked = trim((string) ($this->option('release') ?? ''));
        $ranks = [];
        $only = null;
        $current = null;

        if ($asked !== '') {
            $selected = $versions->enabled() ? $versions->selection($asked) : [];

            if ($selected === []) {
                return $this->failure(
                    'E_NOT_FOUND',
                    "No version {$asked} in the release ledger.",
                    $this->exitForCode('E_NOT_FOUND'),
                    'List the versions with: php artisan larapilot:release-list'
                );
            }

            $assigned = $versions->assignments();
            $only = array_values(array_filter(
                array_map(static fn (array $spec): string => (string) ($spec['code'] ?? ''), $specs->allSpecs()),
                static fn (string $code): bool => in_array($assigned[$code] ?? VersionService::NONE, $selected, true)
            ));
        } elseif ($config->releaseModeEnabled()) {
            // The version the work is on goes first, then the open ones in
            // order: a version is finished before the next is started.
            $current = $versions->current();
            $ranks = $versions->ranks(null, $current['version'] ?? null);
        }

        // A planned story waits for the stories it is blocked by: the work it
        // builds on is implemented first, so it never starts on a base without it.
        $waiting = [];

        if (strtoupper($status) === strtoupper($config->status('planned'))) {
            $only ??= array_map(static fn (array $spec): string => (string) ($spec['code'] ?? ''), $specs->allSpecs());

            foreach ($specs->list($status)['items'] as $spec) {
                $blockers = $branches->waitingOn($spec);

                if ($blockers !== []) {
                    $waiting[] = ['spec' => (string) ($spec['code'] ?? ''), 'blocked_by' => $blockers];
                    $only = array_values(array_diff($only, [(string) ($spec['code'] ?? '')]));
                }
            }
        }

        $data = $specs->next($status, $ranks, $only);

        if ($data === null) {
            return $this->failure(
                'E_PRECONDITION',
                $asked !== '' ? "No eligible specs found for status {$status} in version {$asked}." : "No eligible specs found for status {$status}.",
                $this->exitForCode('E_PRECONDITION'),
                $waiting !== []
                    ? 'Every planned story waits for a blocker to be implemented: plan and implement those first.'
                    : 'Create specs with larapilot-spec or add items via larapilot:spec-add.',
                $waiting !== [] ? ['waiting' => $waiting] : null
            );
        }

        $task = $this->option('task');
        $sliced = $specs->slice($data, is_string($task) ? $task : null, $this->option('fields') !== null ? (string) $this->option('fields') : null, (bool) $this->option('story'));

        if ($sliced === null) {
            return $this->failure(
                'E_NOT_FOUND',
                "Task {$task} not found on ".($data['spec']['code'] ?? 'spec').'.',
                $this->exitForCode('E_NOT_FOUND')
            );
        }

        if ($versions->enabled()) {
            $sliced['release'] = [
                'version' => $versions->assignments()[(string) ($data['spec']['code'] ?? '')] ?? null,
                'current' => $current['version'] ?? null,
            ];
        }

        if ($waiting !== []) {
            $sliced['waiting'] = $waiting;
        }

        return $this->success('spec_detail', $sliced);
    }
}
