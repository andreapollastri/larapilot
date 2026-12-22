<?php

declare(strict_types=1);

namespace Larapilot\Console\Commands;

use Larapilot\Services\ConfigService;
use Larapilot\Services\NotifyService;
use Larapilot\Services\PlanService;
use Larapilot\Services\SpecService;
use Larapilot\Services\StoryBranchService;
use Larapilot\Support\LarapilotCommand;
use Larapilot\Support\StatusMoved;

class SpecApproveCommand extends LarapilotCommand
{
    protected $signature = 'larapilot:spec-approve
                            {code : Spec code}
                            {--commit= : Optional merge commit SHA to link (auto-detected from recent history when omitted)}
                            {--force : Approve even with incomplete plan tasks}
                            {--no-land : Do not merge the story branch into its base (by default under GITFLOW it is)}
                            {--skill-hooks-done= : Skill hooks of the before phase already run, comma-separated (settings.hooks)}';

    protected $description = 'Mark a reviewed spec as DONE after human approval';

    protected bool $refreshesEconomics = true;

    public function handle(
        SpecService $specs,
        ConfigService $config,
        PlanService $plans,
        NotifyService $notify,
        StoryBranchService $branches,
    ): int {
        $code = (string) $this->argument('code');
        $spec = $specs->find($code);

        if ($spec === null) {
            return $this->failure('E_NOT_FOUND', "Spec {$code} not found.", $this->exitForCode('E_NOT_FOUND'));
        }

        if (($guard = $this->guardStatus($spec, [$config->status('review')], 'approve')) !== null) {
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
        }

        $commitOption = $this->option('commit');
        $commitSha = is_string($commitOption) && $commitOption !== '' ? $commitOption : null;
        $hookContext = $this->specHookContext($code, $spec, $config->status('done'));

        if (($blocked = $this->beforeHooks('spec.approved', $hookContext)) !== null) {
            return $blocked;
        }

        $commit = null;
        $from = [$config->status('review')];
        $approve = static function () use ($specs, $code, $commitSha, $from, &$commit): void {
            $commit = $specs->approve($code, $commitSha, $from);
        };

        // Under GITFLOW the approval is recorded on the story branch and the
        // branch is merged into its base: the next story and the release start
        // from the approved work.
        try {
            $land = (bool) $this->option('no-land')
                ? (static function () use ($approve): array {
                    $approve();

                    return ['landed' => false, 'skipped' => true, 'reason' => '--no-land'];
                })()
                : $branches->land($code, $approve);
        } catch (StatusMoved $moved) {
            return $this->movedMeanwhile($moved);
        } catch (\RuntimeException $exception) {
            return $this->failure('E_NOT_FOUND', $exception->getMessage(), $this->exitForCode('E_NOT_FOUND'));
        }

        $title = trim((string) ($spec['title'] ?? $code));
        $notification = $this->safeNotify($notify, [
            'event' => 'spec_done',
            'title' => "{$code} approved — {$title}",
            'body' => 'Status: '.$config->status('done'),
            'url' => is_array($commit) ? ($commit['url'] ?? null) : null,
        ]);

        $this->afterHooks('spec.approved', $hookContext + ['commit' => $commit]);

        return $this->success('approve_result', [
            'code' => $code,
            'status' => $config->status('done'),
            'merge_commit' => $commit,
            'git' => $land,
            'notification' => $notification,
        ]);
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
