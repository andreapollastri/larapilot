<?php

declare(strict_types=1);

namespace Larapilot\Console\Commands;

use Larapilot\Services\ConfigService;
use Larapilot\Services\NextStepService;
use Larapilot\Services\NotifyService;
use Larapilot\Services\PlanService;
use Larapilot\Services\SpecService;
use Larapilot\Support\LarapilotCommand;

class TaskDoneCommand extends LarapilotCommand
{
    protected $signature = 'larapilot:task-done
                            {code : Spec code}
                            {taskId : Task id, e.g. TASK-01}
                            {--commit= : Optional git commit SHA to link (auto-detected from recent history when omitted)}
                            {--skill-hooks-done= : Skill hooks of the before phase already run, comma-separated (settings.hooks)}';

    protected $description = 'Mark one plan task as completed';

    protected bool $refreshesEconomics = true;

    public function handle(PlanService $plans, NotifyService $notify, SpecService $specs, ConfigService $config, NextStepService $next): int
    {
        $code = (string) $this->argument('code');
        $taskId = (string) $this->argument('taskId');
        $commitOption = $this->option('commit');
        $commitSha = is_string($commitOption) && $commitOption !== '' ? $commitOption : null;
        $spec = $specs->find($code) ?? [];
        $hookContext = $this->specHookContext($code, $spec) + ['task' => $taskId];

        // A task the plan does not have fails below as it always did; the
        // hooks run only for a task that is there to be done.
        $plan = $plans->read($code);
        $known = is_array($plan) && in_array($taskId, array_column(is_array($plan['tasks'] ?? null) ? $plan['tasks'] : [], 'id'), true);

        if ($known && ($blocked = $this->beforeHooks('task.done', $hookContext)) !== null) {
            return $blocked;
        }

        try {
            $commit = $plans->markTaskDone($code, $taskId, $commitSha);
        } catch (\RuntimeException $exception) {
            return $this->failure('E_NOT_FOUND', $exception->getMessage(), $this->exitForCode('E_NOT_FOUND'));
        }

        $notification = $this->safeNotify($notify, [
            'event' => 'task_done',
            'title' => "{$code} {$taskId} done",
            'body' => is_array($commit) ? ('commit '.($commit['short_sha'] ?? $commit['sha'] ?? '')) : null,
            'url' => is_array($commit) ? ($commit['url'] ?? null) : null,
        ]);

        $this->afterHooks('task.done', $hookContext + ['commit' => $commit]);

        $data = [
            'code' => $code,
            'task_id' => $taskId,
            'status' => 'DONE',
            'commit' => $commit,
            'notification' => $notification,
            'progress' => $plans->taskProgress($code),
        ];

        // A task done on a story nobody started is worth a word: its time and
        // its branch are missing. The task is done all the same.
        if (strtoupper((string) ($spec['status'] ?? '')) === strtoupper($config->status('in_progress'))) {
            // What comes after, in the same answer: the next task, or the verification.
            $data['next'] = $next->onStory($spec);
        } elseif ($spec !== []) {
            $data['warnings'] = ["{$code} is ".($spec['status'] ?? '(none)').", not {$config->status('in_progress')}: run larapilot:next."];
        }

        return $this->success('task_done_result', $data);
    }

    /**
     * @param  array{event: string, title: string, body?: string|null, url?: string|null}  $payload
     * @return array<string, mixed>|null
     */
    protected function safeNotify(NotifyService $notify, array $payload): ?array
    {
        try {
            return $notify->send($payload);
        } catch (\Throwable) {
            return null;
        }
    }
}
