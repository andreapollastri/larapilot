<?php

declare(strict_types=1);

namespace Larapilot\Services;

use Larapilot\Support\StoryBody;

/**
 * Where the work stands, and the one thing to do next.
 *
 * Everything it says is in the workflow files already — the backlog, the
 * plans, the verification reports, git — but an agent that opens a session
 * needed five commands and a page of rules to put it together, and after a
 * compaction it did that again. Here it is one short answer: the story in
 * progress, its next task, the command that goes on, and what waits for a
 * person meanwhile.
 *
 * Nothing is changed here: the answer names the command, the caller runs it.
 */
class NextStepService
{
    public const STATES = [
        'install', 'prd', 'backlog', 'branch', 'implement', 'verify', 'submit',
        'start', 'plan', 'answer', 'review', 'approve', 'blocked', 'done',
    ];

    public function __construct(
        protected ConfigService $config,
        protected PrdService $prd,
        protected SpecService $specs,
        protected PlanService $plans,
        protected VerifyService $verify,
        protected VersionService $versions,
        protected StoryBranchService $branches,
        protected SpecQueueService $queue,
        protected GitService $git,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function where(): array
    {
        if (! $this->config->hasProjectConfig()) {
            return $this->step('install', 'Larapilot is not installed in this project yet.', 'larapilot:install');
        }

        if ($this->specs->allSpecs() === []) {
            return $this->prd->exists()
                ? $this->step('backlog', 'The PRD is written and the backlog is empty: slice it into stories.', null, 'larapilot-spec')
                : $this->step('prd', 'There is no PRD yet: discovery comes first (an app that already exists starts with larapilot-adopt).', null, 'larapilot-inception');
        }

        $step = $this->inProgress() ?? $this->ahead();
        $backlog = $this->counts();

        if (($git = $this->tree()) !== null) {
            $step['git'] = $git + ($step['git'] ?? []);
        }

        $step['backlog'] = $backlog;

        // What waits for somebody is said beside the step, never instead of
        // it: the work goes on while a story is being reviewed.
        $attention = $this->attention((string) ($step['state'] ?? ''));

        if ($attention !== []) {
            $step['attention'] = $attention;
        }

        return $step;
    }

    /**
     * What is left to do on a story in progress: the next task, the
     * verification, or the hand-over to review.
     *
     * @param  array<string, mixed>  $spec
     * @return array<string, mixed>
     */
    public function onStory(array $spec): array
    {
        $code = (string) ($spec['code'] ?? '');
        $tasks = $this->tasks($code);
        $done = array_values(array_filter($tasks, static fn (array $task): bool => $task['done']));
        $left = array_values(array_filter($tasks, static fn (array $task): bool => ! $task['done']));
        $count = count($done).' of '.count($tasks).' tasks done';

        if ($left !== []) {
            $finished = array_column($done, 'id');
            $ready = array_values(array_filter($left, static fn (array $task): bool => array_diff($task['dependencies'], $finished) === []));
            $task = $ready[0] ?? $left[0];
            $out = array_filter([
                'id' => $task['id'],
                'title' => $task['title'],
                'repo' => $task['repo'],
                // The other tasks nothing holds back: what a wave can take together.
                'also_ready' => array_column(array_slice($ready, 1), 'id'),
                'waits_for' => $ready === [] ? array_values(array_diff($task['dependencies'], $finished)) : [],
            ], static fn (mixed $value): bool => $value !== null && $value !== '' && $value !== []);

            return $this->step(
                'implement',
                "{$code} is in progress, {$count}. Next is {$task['id']}: {$task['title']}.",
                "larapilot:spec-show {$code} --task={$task['id']}",
                'larapilot-implement',
                ['task' => $out]
            );
        }

        if ($tasks === []) {
            return $this->step(
                'plan',
                "{$code} is in progress and has no tasks: plan it before writing code.",
                "larapilot:spec-show {$code}",
                'larapilot-plan'
            );
        }

        $gate = filter_var(config('larapilot.verify.gate', true), FILTER_VALIDATE_BOOL)
            && ($this->config->settings()['testing'] ?? 'NORMAL') !== 'MINIMAL';
        $blocker = $gate ? $this->verify->reviewBlocker($code) : null;

        return $blocker !== null
            ? $this->step('verify', "{$code} has every task done, and its criteria are not proven yet. {$blocker}", "larapilot:verify {$code}", 'larapilot-implement')
            : $this->step('submit', "{$code} has every task done".($gate ? ' and its criteria proven' : '').': hand it to review.', "larapilot:spec-review {$code}", 'larapilot-implement');
    }

    /**
     * The story being built. With more than one in progress, the one whose
     * branch is checked out: that is where the hands are.
     *
     * @return array<string, mixed>|null
     */
    protected function inProgress(): ?array
    {
        $status = $this->config->status('in_progress');
        $items = $this->specs->list($status)['items'];

        if ($items === []) {
            return null;
        }

        $branches = $this->branches->offReason() === null;
        $here = $branches ? $this->git->currentBranch() : null;
        $chosen = null;

        foreach ($items as $spec) {
            if ($here !== null && $this->branches->branchOf((string) ($spec['code'] ?? '')) === $here) {
                $chosen = $spec;
            }
        }

        $chosen ??= $this->queue->first($status)['data']['spec'] ?? $items[0];
        $code = (string) ($chosen['code'] ?? '');
        $branch = $branches ? $this->branches->branchOf($code) : null;
        $workdir = $this->specs->show($code)['workdir'] ?? null;
        $elsewhere = is_string($workdir) && rtrim($workdir, '/\\') !== rtrim($this->config->projectRoot(), '/\\');

        // Work on another branch would land in the wrong story. A story with
        // its own worktree has its branch there, not here.
        $step = $branch !== null && $branch !== $here && ! $elsewhere
            ? $this->step(
                'branch',
                "{$code} is in progress on {$branch}, and ".($here === null ? 'no branch' : $here).' is checked out: go back to its branch first.',
                "larapilot:spec-branch {$code}",
                'larapilot-implement'
            )
            : $this->onStory($chosen);

        $step['story'] = $this->story($chosen) + array_filter(['workdir' => $elsewhere ? $workdir : null]);

        if ($branch !== null) {
            $step['git'] = ['story_branch' => $branch];
        }

        $others = array_values(array_diff(array_map(static fn (array $spec): string => (string) ($spec['code'] ?? ''), $items), [$code]));

        if ($others !== []) {
            $step['also_in_progress'] = $others;
        }

        return $step;
    }

    /**
     * Nothing is in progress: start what is planned, else plan what is not,
     * else say what the work waits for.
     *
     * @return array<string, mixed>
     */
    protected function ahead(): array
    {
        $planned = $this->queue->first($this->config->status('planned'));

        if ($planned['data'] !== null) {
            $spec = (array) $planned['data']['spec'];
            $code = (string) $spec['code'];

            return $this->step(
                'start',
                "{$code} is planned and nothing holds it back: start it.",
                "larapilot:spec-start {$code}",
                'larapilot-implement',
                ['story' => $this->story($spec)]
            );
        }

        // A story with an open question cannot be planned: the first one
        // that can goes ahead of it.
        $asking = array_keys($this->questions());
        $todo = $this->queue->first($this->config->status('todo'), null, $asking);

        if ($todo['data'] !== null) {
            $spec = (array) $todo['data']['spec'];
            $code = (string) $spec['code'];
            $rework = ($spec['rework'] ?? false) === true;

            return $this->step(
                'plan',
                $rework ? "{$code} came back from review: plan the rework its feedback asks for." : "{$code} is next in the backlog: plan it.",
                "larapilot:spec-show {$code}",
                'larapilot-plan',
                ['story' => $this->story($spec)]
            );
        }

        $first = $this->queue->first($this->config->status('todo'))['data'];

        if ($first !== null) {
            $spec = (array) $first['spec'];
            $code = (string) $spec['code'];
            $ids = $this->questions()[$code] ?? [];

            return $this->step(
                'answer',
                "{$code} waits for an answer to ".implode(', ', $ids).': ask, then record it.',
                "larapilot:spec-answer {$code} ".($ids[0] ?? '{Q-id}').' --answer="…"',
                'larapilot-plan',
                ['story' => $this->story($spec)]
            );
        }

        if ($planned['waiting'] !== []) {
            $row = $planned['waiting'][0];
            $names = implode(', ', array_map(static fn (array $on): string => $on['spec'].' ('.$on['status'].')', $row['blocked_by']));

            return $this->step('blocked', "Every story left is planned and waits for another: {$row['spec']} is blocked by {$names}. Check the Blocked by lines.", "larapilot:spec-show {$row['spec']}", 'larapilot-spec');
        }

        $review = $this->specs->list($this->config->status('review'))['items'];

        if ($review !== []) {
            $code = (string) ($review[0]['code'] ?? '');
            $auto = strtoupper((string) ($this->config->settings()['auto_approve'] ?? 'NO')) === 'YES';

            return $auto
                ? $this->step('approve', "{$code} is in review and auto_approve is on: check it, then approve it.", "larapilot:spec-approve {$code}", 'larapilot-review', ['story' => $this->story($review[0])])
                : $this->step('review', "{$code} waits for a person to accept it.", null, 'larapilot-review', ['story' => $this->story($review[0]), 'person' => true]);
        }

        return $this->step('done', 'Every story is done: ship it, or bring the next idea.', null, $this->config->releaseModeEnabled() ? 'larapilot-release' : 'larapilot-ship', ['person' => true]);
    }

    /**
     * @return list<array{kind: string, specs: list<string>, say: string}>
     */
    protected function attention(string $state): array
    {
        $rows = [];
        $review = $this->codes($this->config->status('review'));

        if ($review !== [] && ! in_array($state, ['review', 'approve'], true)) {
            $rows[] = ['kind' => 'review', 'specs' => $review, 'say' => count($review) === 1 ? "{$review[0]} waits for a review." : count($review).' stories wait for a review.'];
        }

        $questions = array_keys($this->questions());

        if ($questions !== [] && $state !== 'answer') {
            $rows[] = ['kind' => 'questions', 'specs' => $questions, 'say' => count($questions) === 1 ? "{$questions[0]} has an open question." : count($questions).' stories have open questions.'];
        }

        if ($this->config->releaseModeEnabled()) {
            $loose = array_values(array_map('strval', (array) ($this->versions->unassigned()['specs'] ?? [])));

            if ($loose !== []) {
                $rows[] = ['kind' => 'no_version', 'specs' => $loose, 'say' => count($loose) === 1 ? "{$loose[0]} targets no version." : count($loose).' open stories target no version.'];
            }
        }

        return $rows;
    }

    /**
     * The open questions of the stories not planned yet: code → question ids.
     *
     * @return array<string, list<string>>
     */
    protected function questions(): array
    {
        $open = [];

        foreach ($this->specs->list($this->config->status('todo'))['items'] as $spec) {
            $ids = array_column(StoryBody::openQuestions((string) ($spec['body'] ?? '')), 'id');

            if ($ids !== []) {
                $open[(string) ($spec['code'] ?? '')] = $ids;
            }
        }

        return $open;
    }

    /**
     * @return list<array{id: string, title: string, done: bool, repo: string|null, dependencies: list<string>}>
     */
    protected function tasks(string $code): array
    {
        $tasks = [];

        foreach ((array) ($this->plans->read($code)['tasks'] ?? []) as $task) {
            if (! is_array($task) || ! isset($task['id'])) {
                continue;
            }

            $dependencies = $task['dependencies'] ?? [];
            $tasks[] = [
                'id' => (string) $task['id'],
                'title' => trim((string) ($task['title'] ?? '')),
                'done' => strtoupper((string) ($task['status'] ?? '')) === 'DONE',
                'repo' => is_string($task['repo'] ?? null) ? $task['repo'] : null,
                'dependencies' => array_values(array_map('strval', is_array($dependencies) ? $dependencies : [$dependencies])),
            ];
        }

        return $tasks;
    }

    /**
     * @param  array<string, mixed>  $spec
     * @return array<string, mixed>
     */
    protected function story(array $spec): array
    {
        $code = (string) ($spec['code'] ?? '');
        $progress = $this->plans->taskProgress($code);
        $release = $this->versions->enabled() ? ($this->versions->assignments()[$code] ?? null) : null;

        return array_filter([
            'code' => $code,
            'title' => (string) ($spec['title'] ?? ''),
            'status' => (string) ($spec['status'] ?? ''),
            'priority' => (string) ($spec['priority'] ?? ''),
            'release' => $release,
            'rework' => ($spec['rework'] ?? false) === true ? true : null,
            'tasks' => $progress['total'] > 0 ? $progress : null,
        ], static fn (mixed $value): bool => $value !== null && $value !== '');
    }

    /**
     * @return list<string>
     */
    protected function codes(string $status): array
    {
        return array_values(array_filter(array_map(
            static fn (array $spec): string => (string) ($spec['code'] ?? ''),
            $this->specs->list($status)['items']
        )));
    }

    /**
     * @return array<string, int>
     */
    protected function counts(): array
    {
        $counts = [];

        foreach ($this->specs->allSpecs() as $spec) {
            $status = (string) ($spec['status'] ?? '');
            $counts[$status] = ($counts[$status] ?? 0) + 1;
        }

        return $counts;
    }

    /**
     * The branch checked out and how many files wait for a commit: a session
     * that ended half way left them there.
     *
     * @return array{branch: string|null, uncommitted: int}|null
     */
    protected function tree(): ?array
    {
        if (! $this->git->isRepository()) {
            return null;
        }

        $status = $this->git->run('status', '--porcelain', '--', '.');

        return [
            'branch' => $this->git->currentBranch(),
            'uncommitted' => $status['ok'] ? count(array_filter(preg_split('/\R/', $status['output']) ?: [], static fn (string $line): bool => trim($line) !== '')) : 0,
        ];
    }

    /**
     * @param  array<string, mixed>  $more
     * @return array<string, mixed>
     */
    protected function step(string $state, string $say, ?string $command, ?string $skill = null, array $more = []): array
    {
        return array_filter([
            'state' => $state,
            'say' => $say,
            'command' => $command === null ? null : $this->config->artisanCommand().' '.$command,
            'skill' => $skill,
        ], static fn (mixed $value): bool => $value !== null) + $more;
    }
}
