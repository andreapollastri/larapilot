<?php

declare(strict_types=1);

namespace Larapilot\Console\Commands;

use Larapilot\Services\ConfigService;
use Larapilot\Services\SpecQueueService;
use Larapilot\Services\SpecService;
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

    public function handle(SpecService $specs, ConfigService $config, VersionService $versions, SpecQueueService $queue): int
    {
        $status = $this->option('status') ?? $config->status('todo');
        $asked = trim((string) ($this->option('release') ?? ''));
        $selected = null;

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
        }

        ['data' => $data, 'waiting' => $waiting, 'current' => $current] = $queue->first((string) $status, $selected);

        if ($data === null) {
            return $this->failure(
                'E_PRECONDITION',
                $asked !== '' ? "No eligible specs found for status {$status} in version {$asked}." : "No eligible specs found for status {$status}.",
                $this->exitForCode('E_PRECONDITION'),
                $waiting !== []
                    ? 'Every planned story waits for a blocker to be implemented: plan and implement those first.'
                    : 'larapilot:next says what the work waits for. Create specs with larapilot-spec or add items via larapilot:spec-add.',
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
                'current' => $current,
            ];
        }

        if ($waiting !== []) {
            $sliced['waiting'] = $waiting;
        }

        return $this->success('spec_detail', $sliced);
    }
}
