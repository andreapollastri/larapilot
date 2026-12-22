<?php

declare(strict_types=1);

namespace Larapilot\Console\Commands;

use Larapilot\Services\ConfigService;
use Larapilot\Services\NextStepService;
use Larapilot\Services\SpecService;
use Larapilot\Services\StoryBranchService;
use Larapilot\Support\LarapilotCommand;
use Larapilot\Support\StatusMoved;

class SpecStartCommand extends LarapilotCommand
{
    protected $signature = 'larapilot:spec-start
                            {code : Spec code}
                            {--force : Start even though a story it is blocked by is not implemented yet}
                            {--no-branch : Leave git alone (by default, under Gitflow, the story is put on its feature branch)}
                            {--skill-hooks-done= : Skill hooks of the before phase already run, comma-separated (settings.hooks)}';

    protected $description = 'Move a planned spec to IN PROGRESS, on its feature branch';

    protected bool $refreshesEconomics = true;

    public function handle(SpecService $specs, ConfigService $config, StoryBranchService $branches, NextStepService $next): int
    {
        $code = (string) $this->argument('code');
        $spec = $specs->find($code);

        if ($spec === null) {
            return $this->failure('E_NOT_FOUND', "Spec {$code} not found.", $this->exitForCode('E_NOT_FOUND'));
        }

        if (($guard = $this->guardStatus($spec, [$config->status('planned')], 'start')) !== null) {
            return $guard;
        }

        $waiting = $branches->waitingOn($spec);

        if ($waiting !== [] && ! (bool) $this->option('force')) {
            $names = implode(', ', array_map(static fn (array $row): string => $row['spec'].' ('.$row['status'].')', $waiting));

            return $this->failure(
                'E_PRECONDITION',
                "{$code} is blocked by {$names}: implement that first.",
                $this->exitForCode('E_PRECONDITION'),
                'larapilot:spec-next --status=PLANNED picks a story whose blockers are implemented. --force starts it anyway.',
                ['waiting' => $waiting]
            );
        }

        $hookContext = $this->specHookContext($code, $spec, $config->status('in_progress'));

        if (($blocked = $this->beforeHooks('spec.started', $hookContext)) !== null) {
            return $blocked;
        }

        // The branch first: the status change is the story's, and lands on it.
        $git = (bool) $this->option('no-branch')
            ? ['ok' => true, 'skipped' => true, 'reason' => '--no-branch']
            : $branches->prepare($code);

        if (($git['ok'] ?? false) !== true) {
            return $this->failure(
                'E_PRECONDITION',
                (string) ($git['error'] ?? 'The story branch could not be prepared.'),
                $this->exitForCode('E_PRECONDITION'),
                'Fix it, then run spec-start again — or --no-branch to handle git by hand.',
                ['git' => $git]
            );
        }

        try {
            $specs->setStatus($code, $config->status('in_progress'), [$config->status('planned')]);
        } catch (StatusMoved $moved) {
            return $this->movedMeanwhile($moved);
        }

        $this->afterHooks('spec.started', $hookContext);

        return $this->success('status_result', [
            'code' => $code,
            'status' => $config->status('in_progress'),
            'git' => $git,
            // The first task, and the command that opens it: no second call to find it.
            'next' => $next->onStory($specs->find($code) ?? $spec),
        ]);
    }
}
