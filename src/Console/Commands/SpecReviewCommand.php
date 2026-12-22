<?php

declare(strict_types=1);

namespace Larapilot\Console\Commands;

use Larapilot\Services\ConfigService;
use Larapilot\Services\PlanService;
use Larapilot\Services\SpecService;
use Larapilot\Services\VerifyService;
use Larapilot\Support\LarapilotCommand;
use Larapilot\Support\StatusMoved;

class SpecReviewCommand extends LarapilotCommand
{
    protected $signature = 'larapilot:spec-review
                            {code : Spec code}
                            {--note= : Optional review note markdown}
                            {--commit-type=chore : Conventional commit type}
                            {--commit-summary= : Optional commit summary}
                            {--force : Move to REVIEW even with incomplete plan tasks or criteria not yet verified}
                            {--skill-hooks-done= : Skill hooks of the before phase already run, comma-separated (settings.hooks)}';

    protected $description = 'Move a spec to REVIEW after implementation';

    protected bool $refreshesEconomics = true;

    public function handle(SpecService $specs, ConfigService $config, PlanService $plans, VerifyService $verify): int
    {
        $code = (string) $this->argument('code');
        $spec = $specs->find($code);

        if ($spec === null) {
            return $this->failure('E_NOT_FOUND', "Spec {$code} not found.", $this->exitForCode('E_NOT_FOUND'));
        }

        if (($guard = $this->guardStatus($spec, [$config->status('in_progress')], 'review')) !== null) {
            return $guard;
        }

        if (! (bool) $this->option('force')) {
            $progress = $plans->taskProgress($code);

            if ($progress['total'] > 0 && $progress['done'] < $progress['total']) {
                return $this->failure(
                    'E_PRECONDITION',
                    "Spec {$code} has incomplete plan tasks ({$progress['done']}/{$progress['total']} done).",
                    $this->exitForCode('E_PRECONDITION'),
                    'Finish the remaining tasks via larapilot:task-done, or pass --force to override.'
                );
            }

            $blocker = filter_var(config('larapilot.verify.gate', true), FILTER_VALIDATE_BOOL)
                && ($config->settings()['testing'] ?? 'NORMAL') !== 'MINIMAL'
                ? $verify->reviewBlocker($code)
                : null;

            if ($blocker !== null) {
                return $this->failure(
                    'E_PRECONDITION',
                    "Spec {$code} is not verified against its acceptance criteria. {$blocker}",
                    $this->exitForCode('E_PRECONDITION'),
                    "php artisan larapilot:verify {$code} runs the story's tests (->group('{$code}'), each named after its AC-n) and checks the evidence of benchmark and manual criteria. --force overrides.",
                    ['verify' => $verify->last($code)['counts'] ?? null]
                );
            }
        }

        $hookContext = $this->specHookContext($code, $spec, $config->status('review'));

        if (($blocked = $this->beforeHooks('spec.review', $hookContext)) !== null) {
            return $blocked;
        }

        try {
            $specs->setStatus($code, $config->status('review'), [$config->status('in_progress')]);
        } catch (StatusMoved $moved) {
            return $this->movedMeanwhile($moved);
        }

        $this->afterHooks('spec.review', $hookContext);

        return $this->success('review_result', [
            'code' => $code,
            'status' => $config->status('review'),
            'note' => $this->option('note'),
            'commit' => [
                'type' => $this->option('commit-type'),
                'summary' => $this->option('commit-summary') ?: ($spec['title'] ?? $code),
            ],
        ]);
    }
}
