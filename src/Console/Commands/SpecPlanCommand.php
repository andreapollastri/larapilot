<?php

declare(strict_types=1);

namespace Larapilot\Console\Commands;

use Larapilot\Services\ConfigService;
use Larapilot\Services\PlanService;
use Larapilot\Services\SpecService;
use Larapilot\Services\ValidationService;
use Larapilot\Support\LarapilotCommand;
use Larapilot\Support\PayloadFile;
use Larapilot\Support\StoryBody;

class SpecPlanCommand extends LarapilotCommand
{
    protected $signature = 'larapilot:spec-plan
                            {code : Spec code}
                            {--file= : Plan payload YAML or JSON file}
                            {--force : Plan even with open questions on the story}
                            {--skill-hooks-done= : Skill hooks of the before phase already run, comma-separated (settings.hooks)}';

    protected $description = 'Save implementation plan and move spec to PLANNED';

    protected bool $refreshesEconomics = true;

    public function handle(PlanService $plans, SpecService $specs, ValidationService $validation, ConfigService $config): int
    {
        $code = (string) $this->argument('code');
        $spec = $specs->find($code);

        if ($spec === null) {
            return $this->failure('E_NOT_FOUND', "Spec {$code} not found.", $this->exitForCode('E_NOT_FOUND'));
        }

        $replannable = [$config->status('todo'), $config->status('planned'), $config->status('in_progress')];

        if (($guard = $this->guardStatus($spec, $replannable, 'plan')) !== null) {
            return $guard;
        }

        $open = StoryBody::openQuestions((string) ($spec['body'] ?? ''));

        if ($open !== [] && ! (bool) $this->option('force')) {
            return $this->failure(
                'E_PRECONDITION',
                "Spec {$code} has open questions: ".implode(', ', array_column($open, 'id')).'.',
                $this->exitForCode('E_PRECONDITION'),
                "A plan built on a guess is rework. Ask them, then record each answer: php artisan larapilot:spec-answer {$code} {Q-id} --answer=\"…\". --force plans around them.",
                ['open_questions' => $open]
            );
        }

        $file = $this->option('file');

        if (! is_string($file) || ! is_file($file)) {
            return $this->failure('E_INVALID_INPUT', 'A valid --file path is required.', $this->exitForCode('E_INVALID_INPUT'));
        }

        $payload = PayloadFile::parse($file);

        if ($payload === null) {
            return $this->failure('E_INVALID_INPUT', 'Invalid plan payload.', $this->exitForCode('E_INVALID_INPUT'));
        }

        $result = $validation->validatePlanPayload($code, $payload);

        if (! $result['ok']) {
            return $this->failure(
                'E_INVALID_INPUT',
                'Plan payload failed validation.',
                $this->exitForCode('E_INVALID_INPUT'),
                'Fix the findings and retry.',
                ['findings' => $result['findings']]
            );
        }

        $hookContext = $this->specHookContext($code, $spec, $config->status('planned'))
            + ['tasks' => count($payload['tasks'] ?? [])];

        if (($blocked = $this->beforeHooks('spec.planned', $hookContext)) !== null) {
            return $blocked;
        }

        $plans->save($code, $payload);
        $this->afterHooks('spec.planned', $hookContext);

        return $this->success('plan_result', [
            'code' => $code,
            'path' => $plans->path($code),
            'task_count' => count($payload['tasks'] ?? []),
        ]);
    }
}
