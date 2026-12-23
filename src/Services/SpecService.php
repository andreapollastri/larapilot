<?php

declare(strict_types=1);

namespace Larapilot\Services;

use Larapilot\Support\AtomicFile;
use Larapilot\Support\Checklist;
use Larapilot\Support\FileLock;
use Larapilot\Support\PlanDate;
use Larapilot\Support\PrdIds;
use Larapilot\Support\SpecBlockers;
use Larapilot\Support\SpecCode;
use Larapilot\Support\SpecStatusLine;
use Larapilot\Support\StatusMoved;
use Larapilot\Support\StoryBody;
use Symfony\Component\Yaml\Yaml;

class SpecService
{
    /**
     * @var array<int, array<string, mixed>>|null
     */
    protected ?array $specsCache = null;

    public function __construct(
        protected ConfigService $config,
        protected GitService $git,
    ) {}

    public function backlogPath(): string
    {
        $config = $this->config->resolve();

        return $this->config->absolutePath($config['file']['backlog'] ?? '.larapilot/backlog.yaml');
    }

    public function specsDirectory(): string
    {
        $config = $this->config->resolve();

        return $this->config->absolutePath($config['file']['specs'] ?? '.larapilot/specs/');
    }

    public function specPath(string $code): string
    {
        return rtrim($this->specsDirectory(), '/').'/'.SpecCode::ensure($code).'.yaml';
    }

    /**
     * @return array{items: array<int, array<string, mixed>>, summary: array<string, mixed>}
     */
    public function list(?string $status = null): array
    {
        $items = $this->allSpecs();

        if ($status !== null) {
            $items = array_values(array_filter(
                $items,
                fn (array $spec): bool => strtoupper((string) ($spec['status'] ?? '')) === strtoupper($status)
            ));
        }

        return [
            'items' => $items,
            'summary' => $this->summary($items),
        ];
    }

    /**
     * The backlog at a glance: what it takes to find a spec, without the
     * bodies. Each item says which PRD ids its spec cites, so a request can
     * be matched to a spec before any of them is opened.
     *
     * @return array{items: list<array<string, mixed>>, summary: array<string, mixed>}
     */
    public function overview(?string $status = null, bool $tldr = false, bool $openOnly = false, ?int $limit = null): array
    {
        $list = $this->list($status);

        // What is done is counted, not listed: a backlog two years old is
        // mostly done, and an agent reads it at every session.
        $done = strtoupper($this->config->status('done'));
        $byStatus = [];
        $items = [];
        $left = 0;

        foreach ($list['items'] as $spec) {
            $epic = $spec['epic'] ?? null;
            $state = (string) ($spec['status'] ?? '');
            $byStatus[$state] = ($byStatus[$state] ?? 0) + 1;

            if (($openOnly && strtoupper($state) === $done) || ($limit !== null && count($items) >= $limit)) {
                $left++;

                continue;
            }

            $item = [
                'code' => (string) ($spec['code'] ?? ''),
                'title' => (string) ($spec['title'] ?? ''),
                'status' => $state,
                'priority' => (string) ($spec['priority'] ?? ''),
                'points' => (int) ($spec['points'] ?? 0),
            ];

            if (is_array($epic) && isset($epic['code'])) {
                $item['epic'] = (string) $epic['code'];
            }

            if (($spec['rework'] ?? false) === true) {
                $item['rework'] = true;
            }

            // The story in a line, on request: an agent picks what to open without reading the bodies.
            if ($tldr && ($line = StoryBody::tldr((string) ($spec['body'] ?? ''), 200)) !== null) {
                $item['tldr'] = $line;
            }

            // What it waits for: the order of the work, without the bodies.
            if (($blockers = SpecBlockers::read((string) ($spec['body'] ?? ''))) !== null && $blockers !== []) {
                $item['blocked_by'] = $blockers;
            }

            $cites = PrdIds::cited(((string) ($spec['title'] ?? ''))."\n".((string) ($spec['body'] ?? '')));
            $questions = count(StoryBody::openQuestions((string) ($spec['body'] ?? '')));

            if ($questions > 0) {
                $item['open_questions'] = $questions;
            }

            if ($cites !== []) {
                $item['cites'] = $cites;
            }

            $items[] = $item;
        }

        $summary = $list['summary'];
        // Every item carries its title: the map would say it twice.
        unset($summary['titles']);
        $summary['by_status'] = $byStatus;

        // A list that was cut says so. Its codes and epics are the items'
        // then: only `count` and `last_code` speak for the whole backlog.
        if ($left > 0) {
            $summary['not_listed'] = $left;
            $summary['codes'] = array_column($items, 'code');
            $summary['epics'] = array_intersect_key($summary['epics'], array_flip(array_column($items, 'epic')));
        }

        return ['items' => $items, 'summary' => $summary];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function allSpecs(): array
    {
        return $this->specsCache ??= $this->readSpecsFromDisk();
    }

    /**
     * Read the backlog again on the next question: something else than this
     * service — a branch switch, a merge — changed the file.
     */
    public function forget(): void
    {
        $this->specsCache = null;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    protected function readSpecsFromDisk(): array
    {
        if (! is_file($this->backlogPath())) {
            return [];
        }

        $parsed = Yaml::parseFile($this->backlogPath());

        if (! is_array($parsed)) {
            return [];
        }

        $specs = $parsed['specs'] ?? [];

        return is_array($specs) ? array_values($specs) : [];
    }

    /**
     * Run a backlog mutation under an exclusive lock, re-reading the
     * backlog from disk once the lock is held so parallel writers cannot
     * drop each other's updates.
     *
     * @template T
     *
     * @param  callable(): T  $callback
     * @return T
     */
    protected function mutateBacklog(callable $callback): mixed
    {
        return FileLock::withLock($this->backlogPath(), function () use ($callback): mixed {
            $this->specsCache = null;

            return $callback();
        });
    }

    /**
     * @param  array<int, array<string, mixed>>  $items
     * @return array<string, mixed>
     */
    protected function summary(array $items): array
    {
        $codes = array_map(fn (array $spec): string => (string) ($spec['code'] ?? ''), $items);
        $codes = array_values(array_filter($codes));

        $epics = [];
        foreach ($items as $spec) {
            $epic = $spec['epic'] ?? null;
            if (is_array($epic) && isset($epic['code'])) {
                $epics[(string) $epic['code']] = (string) ($epic['title'] ?? $epic['code']);
            }
        }

        $titles = [];
        foreach ($items as $spec) {
            $code = (string) ($spec['code'] ?? '');
            if ($code !== '') {
                $titles[$code] = (string) ($spec['title'] ?? '');
            }
        }

        return [
            'count' => count($items),
            'codes' => $codes,
            'last_code' => $codes === [] ? null : end($codes),
            'epics' => $epics,
            'titles' => $titles,
        ];
    }

    /**
     * The spec, its plan tasks, and its `story`: the acceptance criteria by
     * id with how each is verified, and the questions still open.
     *
     * @return array{spec: array<string, mixed>, tasks: array<int, array<string, mixed>>, workdir: string, story: array<string, mixed>}|null
     */
    public function show(string $code): ?array
    {
        $spec = $this->find($code);

        if ($spec === null) {
            return null;
        }

        $tasks = [];
        $planPath = $this->planPath($code);

        if (is_file($planPath)) {
            $plan = Yaml::parseFile($planPath);
            if (is_array($plan)) {
                $tasks = is_array($plan['tasks'] ?? null) ? $plan['tasks'] : [];
            }
        }

        return [
            'spec' => $spec,
            'tasks' => $tasks,
            'workdir' => $this->workdir($spec),
            'story' => self::story((string) ($spec['body'] ?? '')),
        ];
    }

    /**
     * @return array{criteria: list<array<string, mixed>>, open_questions: list<array{id: string, text: string, open: bool}>}
     */
    public static function story(string $body): array
    {
        return [
            'criteria' => array_map(static fn (array $criterion): array => array_filter([
                'key' => $criterion['key'],
                'verify' => $criterion['verify'],
                'traces' => $criterion['traces'],
                'numbered' => $criterion['id'] === null ? false : null,
            ], static fn (mixed $value): bool => $value !== null && $value !== []), StoryBody::criteria($body)),
            'open_questions' => StoryBody::openQuestions($body),
        ];
    }

    /**
     * Narrow a spec-show payload. `--task` keeps one task (null when that
     * id is absent) and leaves the story body out: the call that listed the
     * tasks returned it, and a story is read once, not once per task.
     * `--fields` keeps those task keys; `id` is always kept.
     *
     * @param  array{spec: array<string, mixed>, tasks: array<int, array<string, mixed>>, workdir: string, story?: array<string, mixed>}  $data
     * @return array<string, mixed>|null
     */
    public function slice(array $data, ?string $taskId, ?string $fields, bool $story = false): ?array
    {
        $tasks = $data['tasks'];

        if ($taskId !== null && $taskId !== '') {
            $tasks = array_values(array_filter(
                $tasks,
                static fn (array $task): bool => (string) ($task['id'] ?? '') === $taskId
            ));

            if ($tasks === []) {
                return null;
            }

            if (! $story && array_key_exists('body', $data['spec'])) {
                unset($data['spec']['body'], $data['story']);
                $data['story_omitted'] = true;
            }
        }

        if ($fields !== null && trim($fields) !== '') {
            $keys = array_values(array_unique(array_merge(
                ['id'],
                array_values(array_filter(array_map('trim', explode(',', $fields)), static fn (string $key): bool => $key !== ''))
            )));

            $tasks = array_map(static function (array $task) use ($keys): array {
                return array_intersect_key($task, array_flip($keys));
            }, $tasks);
        }

        $data['tasks'] = $tasks;

        return $data;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function find(string $code): ?array
    {
        foreach ($this->allSpecs() as $spec) {
            if (($spec['code'] ?? null) === $code) {
                return $spec;
            }
        }

        return null;
    }

    /**
     * The first eligible spec: by `$ranks` first when given (the version a
     * spec targets — the version the work is on before the next one), then
     * by priority, then by code. `$only` narrows the choice to those codes.
     *
     * @param  array<string, int>  $ranks  Spec code → rank; a spec with none comes last.
     * @param  list<string>|null  $only
     * @return array{spec: array<string, mixed>, tasks: array<int, array<string, mixed>>, workdir: string, story?: array<string, mixed>}|null
     */
    public function next(?string $status = null, array $ranks = [], ?array $only = null): ?array
    {
        $status = $status ?? $this->config->status('todo');
        $items = $this->list($status)['items'];

        if ($only !== null) {
            $items = array_values(array_filter(
                $items,
                static fn (array $spec): bool => in_array((string) ($spec['code'] ?? ''), $only, true)
            ));
        }

        if ($items === []) {
            return null;
        }

        usort($items, function (array $a, array $b) use ($ranks): int {
            $ra = $ranks[(string) ($a['code'] ?? '')] ?? PHP_INT_MAX;
            $rb = $ranks[(string) ($b['code'] ?? '')] ?? PHP_INT_MAX;

            if ($ra !== $rb) {
                return $ra <=> $rb;
            }

            $priorityOrder = ['CRITICAL' => 0, 'HIGH' => 1, 'MEDIUM' => 2, 'LOW' => 3];
            $pa = $priorityOrder[strtoupper((string) ($a['priority'] ?? 'MEDIUM'))] ?? 2;
            $pb = $priorityOrder[strtoupper((string) ($b['priority'] ?? 'MEDIUM'))] ?? 2;

            if ($pa !== $pb) {
                return $pa <=> $pb;
            }

            return strcmp((string) ($a['code'] ?? ''), (string) ($b['code'] ?? ''));
        });

        $code = (string) ($items[0]['code'] ?? '');

        return $this->show($code);
    }

    /**
     * @param  array<int, array<string, mixed>>  $specs
     */
    public function add(array $specs): void
    {
        $this->mutateBacklog(function () use ($specs): void {
            $existing = $this->allSpecs();
            $indexed = [];

            foreach ($existing as $spec) {
                if (isset($spec['code'])) {
                    $indexed[(string) $spec['code']] = $spec;
                }
            }

            foreach ($specs as $spec) {
                $code = (string) ($spec['code'] ?? '');
                if (! SpecCode::isValid($code)) {
                    continue;
                }

                // `deadline: 2027-01-29` without quotes reaches here as a timestamp.
                if (is_array($spec['epic'] ?? null) && is_int($spec['epic']['deadline'] ?? null)) {
                    $spec['epic']['deadline'] = PlanDate::day($spec['epic']['deadline']);
                }

                $indexed[$code] = array_merge($indexed[$code] ?? [], $spec);

                if (trim((string) ($indexed[$code]['status'] ?? '')) === '') {
                    $indexed[$code]['status'] = $this->config->status('todo');
                }

                $this->writeSpecFile($code, $indexed[$code]);
            }

            $this->writeBacklog(array_values($indexed));
        });
    }

    /**
     * @param  array<string, mixed>  $spec
     */
    public function update(string $code, array $spec): void
    {
        $this->mutateBacklog(function () use ($code, $spec): void {
            $existing = $this->find($code);

            if ($existing === null) {
                throw new \RuntimeException("Spec {$code} not found.");
            }

            $merged = array_replace_recursive($existing, $spec, ['code' => $code]);
            $this->persistSpec($merged);
        });
    }

    /**
     * @param  array<string, mixed>  $spec
     */
    public function persistSpec(array $spec): void
    {
        $code = (string) ($spec['code'] ?? '');

        if ($code === '') {
            throw new \RuntimeException('Spec code is required.');
        }

        $this->mutateBacklog(function () use ($code, $spec): void {
            $specs = $this->allSpecs();
            $found = false;

            foreach ($specs as $index => $item) {
                if (($item['code'] ?? null) === $code) {
                    $specs[$index] = $spec;
                    $found = true;
                    break;
                }
            }

            if (! $found) {
                $specs[] = $spec;
            }

            $this->writeBacklog($specs);
            $this->writeSpecFile($code, $spec);
        });
    }

    public function tickBodyChecklist(string $code): void
    {
        $this->mutateBacklog(function () use ($code): void {
            $spec = $this->find($code);

            if ($spec === null) {
                throw new \RuntimeException("Spec {$code} not found.");
            }

            $body = (string) ($spec['body'] ?? '');
            $ticked = Checklist::tick($body);

            if ($ticked !== $body) {
                $spec['body'] = $ticked;
                $this->persistSpec($spec);
            }
        });
    }

    /**
     * `$from` names the statuses the story may leave. It is checked under the
     * lock that writes: two sessions that both read PLANNED do not both start
     * the story.
     *
     * @param  list<string>  $from
     */
    public function setStatus(string $code, string $status, array $from = []): void
    {
        $this->mutateBacklog(function () use ($code, $status, $from): void {
            $spec = $this->find($code);

            if ($spec === null) {
                throw new \RuntimeException("Spec {$code} not found.");
            }

            $this->expect($code, $spec, $from);

            $spec['status'] = $status;
            $spec['body'] = SpecStatusLine::write((string) ($spec['body'] ?? ''), $status);
            $spec['status_history'] = array_merge(
                is_array($spec['status_history'] ?? null) ? $spec['status_history'] : [],
                [['status' => $status, 'at' => now()->toIso8601String()]]
            );

            if ($status !== $this->config->status('review')) {
                $spec['rework'] = false;
            }

            $this->persistSpec($spec);
        });
    }

    /**
     * The sprint a spec is planned for. Null clears it, so the Board proposes
     * one again when sprints are on.
     */
    public function setSprint(string $code, ?int $sprint): void
    {
        $this->mutateBacklog(function () use ($code, $sprint): void {
            $spec = $this->find($code);

            if ($spec === null) {
                throw new \RuntimeException("Spec {$code} not found.");
            }

            if ($sprint === null) {
                unset($spec['sprint']);
            } else {
                $spec['sprint'] = $sprint;
            }

            $this->persistSpec($spec);
        });
    }

    /**
     * @param  list<string>  $from
     */
    public function requestChanges(string $code, string $feedbackMarkdown, array $from = []): void
    {
        $this->mutateBacklog(function () use ($code, $feedbackMarkdown, $from): void {
            $spec = $this->find($code);

            if ($spec === null) {
                throw new \RuntimeException("Spec {$code} not found.");
            }

            $this->expect($code, $spec, $from);

            $body = (string) ($spec['body'] ?? '');

            if (trim($feedbackMarkdown) !== '') {
                $body .= "\n\n## Rework Feedback\n\n".trim($feedbackMarkdown);
            }

            $todoStatus = $this->config->status('todo');

            $spec['body'] = SpecStatusLine::write($body, $todoStatus);
            $spec['status'] = $todoStatus;
            $spec['rework'] = true;
            $spec['status_history'] = array_merge(
                is_array($spec['status_history'] ?? null) ? $spec['status_history'] : [],
                [['status' => $todoStatus, 'at' => now()->toIso8601String()]]
            );

            $this->persistSpec($spec);
        });
    }

    /**
     * @param  list<string>  $from
     * @return array{sha: string, short_sha: string, subject: string, committed_at: string, url: string|null}|null
     */
    public function approve(string $code, ?string $commitSha = null, array $from = []): ?array
    {
        return $this->mutateBacklog(function () use ($code, $commitSha, $from): ?array {
            $spec = $this->find($code);

            if ($spec === null) {
                throw new \RuntimeException("Spec {$code} not found.");
            }

            $this->expect($code, $spec, $from);

            $this->tickBodyChecklist($code);

            $spec = $this->find($code);

            if ($spec === null) {
                throw new \RuntimeException("Spec {$code} not found.");
            }

            $commit = $this->git->resolveMergeCommit($code, $commitSha);
            $doneStatus = $this->config->status('done');

            $spec['status'] = $doneStatus;
            $spec['body'] = SpecStatusLine::write((string) ($spec['body'] ?? ''), $doneStatus);
            $spec['status_history'] = array_merge(
                is_array($spec['status_history'] ?? null) ? $spec['status_history'] : [],
                [['status' => $doneStatus, 'at' => now()->toIso8601String()]]
            );
            $spec['rework'] = false;

            if ($commit !== null) {
                $spec['merge_commit'] = $commit;
            } else {
                unset($spec['merge_commit']);
            }

            $this->persistSpec($spec);

            return $commit;
        });
    }

    /**
     * @param  array<string, mixed>  $spec
     * @param  list<string>  $from
     */
    protected function expect(string $code, array $spec, array $from): void
    {
        $status = strtoupper(trim((string) ($spec['status'] ?? '')));

        if ($from !== [] && ! in_array($status, array_map('strtoupper', $from), true)) {
            throw new StatusMoved($code, $status, $from);
        }
    }

    public function delete(string $code): void
    {
        $this->mutateBacklog(function () use ($code): void {
            if ($this->find($code) === null) {
                throw new \RuntimeException("Spec {$code} not found.");
            }

            $remaining = array_values(array_filter(
                $this->allSpecs(),
                fn (array $spec): bool => ($spec['code'] ?? null) !== $code
            ));

            $this->writeBacklog($remaining);

            foreach ([$this->specPath($code), $this->planPath($code)] as $path) {
                if (is_file($path)) {
                    unlink($path);
                }
            }
        });
    }

    /**
     * @param  array<int, array<string, mixed>>  $specs
     */
    protected function writeBacklog(array $specs): void
    {
        AtomicFile::write(
            $this->backlogPath(),
            Yaml::dump(['specs' => array_values($specs)], 4, 2, Yaml::DUMP_MULTI_LINE_LITERAL_BLOCK)
        );

        $this->specsCache = array_values($specs);
    }

    /**
     * @param  array<string, mixed>  $spec
     */
    protected function writeSpecFile(string $code, array $spec): void
    {
        AtomicFile::write(
            $this->specPath($code),
            Yaml::dump($spec, 4, 2, Yaml::DUMP_MULTI_LINE_LITERAL_BLOCK)
        );
    }

    protected function planPath(string $code): string
    {
        $config = $this->config->resolve();
        $planning = $this->config->absolutePath($config['file']['planning'] ?? '.larapilot/plans/');

        return rtrim($planning, '/').'/'.SpecCode::ensure($code).'-plan.yaml';
    }

    /**
     * @param  array<string, mixed>  $spec
     */
    protected function workdir(array $spec): string
    {
        $worktree = $spec['worktree'] ?? null;

        if (is_string($worktree) && $worktree !== '') {
            $absolute = $this->config->absolutePath($worktree);

            if (is_dir($absolute)) {
                return $absolute;
            }
        }

        return $this->config->projectRoot();
    }

    /**
     * @return array<string, mixed>
     */
    public function metrics(): array
    {
        $items = $this->allSpecs();
        $statuses = $this->config->resolve()['workflow']['statuses'] ?? [];

        $byStatus = [];
        foreach ($items as $spec) {
            $status = (string) ($spec['status'] ?? 'TODO');
            $byStatus[$status] = ($byStatus[$status] ?? 0) + 1;
        }

        $doneStatus = strtoupper((string) ($statuses['done'] ?? 'DONE'));
        $done = $byStatus[$statuses['done'] ?? 'DONE'] ?? 0;
        $total = count($items);
        $totalPoints = 0;
        $donePoints = 0;

        foreach ($items as $spec) {
            $points = max(0, (int) ($spec['points'] ?? 0));
            $totalPoints += $points;

            if (strtoupper((string) ($spec['status'] ?? '')) === $doneStatus) {
                $donePoints += $points;
            }
        }

        return [
            'total' => $total,
            'done' => $done,
            'completion_rate' => $total > 0 ? round($done / $total * 100, 1) : 0.0,
            'by_status' => $byStatus,
            'wip' => ($byStatus[$statuses['in_progress'] ?? 'IN PROGRESS'] ?? 0)
                + ($byStatus[$statuses['review'] ?? 'REVIEW'] ?? 0),
            'total_points' => $totalPoints,
            'done_points' => $donePoints,
            'points_completion_rate' => $totalPoints > 0 ? round($donePoints / $totalPoints * 100, 1) : 0.0,
        ];
    }
}
