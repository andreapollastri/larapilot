<?php

declare(strict_types=1);

namespace Larapilot\Services;

use Illuminate\Support\Str;
use Larapilot\Support\SpecBlockers;
use Larapilot\Support\SpecCode;

/**
 * The branch a story is built on, under a Gitflow `git_mode`.
 *
 * A story starts on `feature/US-XXX-slug`, cut from its base — the branch of
 * the version it targets, else `develop` — with the branches of the stories
 * it is blocked by merged in while those are not in the base yet: the work it
 * builds on is there from its first task, even when that work still waits
 * for its review. On approval the branch is merged back into its base, so
 * the next story, and the release, start from it.
 */
class StoryBranchService
{
    /** @var array<string, string>|null Spec code (upper case) → version, read once per run. */
    protected ?array $assigned = null;

    public function __construct(
        protected ConfigService $config,
        protected SpecService $specs,
        protected VersionService $versions,
        protected ReleaseFlowService $flow,
        protected ReleaseService $releases,
        protected GitService $git,
    ) {}

    /**
     * Why branches are left to the agent, or null when this service moves them.
     */
    public function offReason(): ?string
    {
        if (! (bool) config('larapilot.story_branches', true)) {
            return 'Story branches are off (larapilot.story_branches).';
        }

        if (! $this->flow->gitflowActive()) {
            return 'git_mode is NO_GITFLOW: the story works on the current branch.';
        }

        if (! $this->git->isRepository()) {
            return 'Not a git repository.';
        }

        // A project inside a repository that ignores it (a vendored or scratch
        // app) is not that repository's work: its branches are not ours to move.
        if ($this->git->run('check-ignore', '-q', '.')['ok']) {
            return 'The project is ignored by the repository around it.';
        }

        return null;
    }

    /**
     * The stories a story is blocked by that are not implemented yet —
     * neither in review nor done. Under any `git_mode`.
     *
     * @param  array<string, mixed>  $spec
     * @return list<array{spec: string, status: string}>
     */
    public function waitingOn(array $spec): array
    {
        $waiting = [];

        foreach ($this->blockers($spec) as $code => $status) {
            if (! $this->implemented($status)) {
                $waiting[] = ['spec' => $code, 'status' => $status];
            }
        }

        return $waiting;
    }

    /**
     * Put the story on its branch: create it from its base when missing, merge
     * in the branches of its blockers that the base does not hold yet, and
     * check it out. Safe to run again: it only adds what is missing.
     *
     * @return array<string, mixed>
     */
    public function prepare(string $code, bool $checkout = true): array
    {
        $code = SpecCode::ensure($code);

        if (($off = $this->offReason()) !== null) {
            return ['ok' => true, 'skipped' => true, 'reason' => $off];
        }

        $spec = $this->specs->find($code);

        if ($spec === null) {
            return $this->failure("Spec {$code} not found.");
        }

        $base = $this->base($code, true);

        if (isset($base['error'])) {
            return $this->failure($base['error']);
        }

        $baseBranch = (string) $base['branch'];
        $branch = $this->branchOf($code) ?? $this->flow->featureBranchName($code, Str::slug((string) ($spec['title'] ?? '')));
        $created = false;

        if (! $this->git->localBranchExists($branch)) {
            $made = $this->git->run('branch', $branch, $baseBranch);

            if (! $made['ok']) {
                return $this->failure($made['output'] !== '' ? $made['output'] : "Could not create {$branch} from {$baseBranch}.");
            }

            $created = true;
        }

        $switch = $checkout ? $this->switchTo($branch) : ['ok' => $this->git->currentBranch() === $branch, 'reason' => null];
        $stacked = [];
        $error = null;

        foreach ($this->blockers($spec) as $blocker => $status) {
            $from = $this->branchOf($blocker);

            if ($from === null || ! $this->implemented($status) || $this->contains($baseBranch, $from)) {
                continue;
            }

            if ($this->contains($branch, $from)) {
                $stacked[] = ['spec' => $blocker, 'branch' => $from, 'merged' => false];

                continue;
            }

            if (! $switch['ok']) {
                $error = "{$branch} must take {$from} ({$blocker} is not in {$baseBranch} yet), but it is not checked out: ".$switch['reason'];

                break;
            }

            $merge = $this->git->run('merge', '--no-ff', '--no-edit', '-m', "Merge {$from} into {$branch}: {$code} builds on {$blocker}", $from);

            if (! $merge['ok']) {
                $this->git->run('merge', '--abort');
                $error = "Merging {$from} into {$branch} stopped on a conflict: resolve it by hand (git merge {$from}), then run larapilot:spec-branch {$code} again. ".$merge['output'];

                break;
            }

            $stacked[] = ['spec' => $blocker, 'branch' => $from, 'merged' => true];
        }

        $result = [
            'ok' => $error === null,
            'skipped' => false,
            'branch' => $branch,
            'base' => $baseBranch,
            'version' => $base['version'],
            'created' => $created,
            'checked_out' => $switch['ok'],
            'reason' => $switch['reason'],
            'stacked' => $stacked,
            'waiting' => $this->waitingOn($spec),
            'pr_base' => $baseBranch,
        ];

        if ($error !== null) {
            $result['error'] = $error;
        }

        return $result;
    }

    /**
     * Merge an approved story into its base. `$write` records the approval; it
     * runs on the story branch when it can, so the record travels with the
     * merge. Under `GITFLOW_PUSH` the merge is the pull request's.
     *
     * @param  (callable(): void)|null  $write
     * @return array<string, mixed>
     */
    public function land(string $code, ?callable $write = null): array
    {
        $code = SpecCode::ensure($code);
        $write ??= static function (): void {};

        if (($off = $this->offReason()) !== null) {
            $write();

            return ['landed' => false, 'skipped' => true, 'reason' => $off];
        }

        $branch = $this->branchOf($code);

        if ($branch === null) {
            $write();

            return ['landed' => false, 'skipped' => true, 'reason' => "No feature/{$code} branch: nothing to merge."];
        }

        $base = $this->base($code, false);

        if (isset($base['error'])) {
            $write();

            return ['landed' => false, 'skipped' => false, 'branch' => $branch, 'reason' => $base['error']];
        }

        $baseBranch = (string) $base['branch'];
        $shape = ['branch' => $branch, 'base' => $baseBranch];

        if ($this->contains($baseBranch, $branch)) {
            $write();

            return $shape + ['landed' => true, 'merged' => false, 'skipped' => false, 'reason' => "{$baseBranch} already holds {$branch}."];
        }

        if (strtoupper((string) ($this->config->settings()['git_mode'] ?? '')) === 'GITFLOW_PUSH') {
            $write();

            return $shape + ['landed' => false, 'skipped' => false, 'pending' => 'pull_request', 'reason' => "Merge the pull request of {$branch} into {$baseBranch}."];
        }

        $switch = $this->switchTo($branch);

        if (! $switch['ok']) {
            $write();

            return $shape + ['landed' => false, 'skipped' => false, 'reason' => 'Could not check out '.$branch.': '.$switch['reason'].' Then run larapilot:spec-branch '.$code.' --land.'];
        }

        $write();
        $dirty = $this->dirtyPaths();
        $state = $this->stateDirectory();
        $outside = array_values(array_filter($dirty, static fn (string $path): bool => $state === null || ! str_starts_with($path, $state.'/')));

        if ($outside !== []) {
            return $shape + [
                'landed' => false,
                'skipped' => false,
                'reason' => 'Uncommitted changes outside the workflow files ('.implode(', ', array_slice($outside, 0, 5)).'): commit them on '.$branch.', then run larapilot:spec-branch '.$code.' --land.',
            ];
        }

        $committed = false;

        if ($dirty !== [] && $state !== null) {
            $this->git->run('add', '-A', '--', $state);
            $commit = $this->git->run('commit', '-m', "chore({$code}): approved", '--', $state);

            if (! $commit['ok']) {
                return $shape + ['landed' => false, 'skipped' => false, 'reason' => 'Could not commit the approval: '.$commit['output']];
            }

            $committed = true;
        }

        $merged = $this->flow->mergeInto($baseBranch, $branch);

        if (! $merged['ok']) {
            $this->switchTo($branch);

            return $shape + ['landed' => false, 'skipped' => false, 'state_committed' => $committed, 'reason' => (string) ($merged['error'] ?? 'merge failed').' Resolve it by hand, then run larapilot:spec-branch '.$code.' --land.'];
        }

        return $shape + ['landed' => true, 'merged' => true, 'skipped' => false, 'state_committed' => $committed];
    }

    /**
     * The stories of a version that are done but whose branch its release
     * branch does not hold: what a ship would leave behind.
     *
     * @return list<array{spec: string, branch: string}>
     */
    public function unlanded(string $version, string $releaseBranch): array
    {
        if ($this->offReason() !== null || ! $this->git->localBranchExists($releaseBranch)) {
            return [];
        }

        $done = strtoupper($this->config->status('done'));
        $left = [];

        foreach ($this->specs->allSpecs() as $spec) {
            $code = strtoupper((string) ($spec['code'] ?? ''));

            if ($code === '' || $this->versionOf($code) !== $version || strtoupper((string) ($spec['status'] ?? '')) !== $done) {
                continue;
            }

            $branch = $this->branchOf($code);

            if ($branch !== null && ! $this->contains($releaseBranch, $branch)) {
                $left[] = ['spec' => $code, 'branch' => $branch];
            }
        }

        return $left;
    }

    /**
     * The local `feature/US-XXX…` branch of a story, or null.
     */
    public function branchOf(string $code): ?string
    {
        $code = strtoupper($code);
        $list = $this->git->read('for-each-ref', '--format=%(refname:short)', 'refs/heads/feature/');

        foreach (preg_split('/\R/', (string) $list) ?: [] as $branch) {
            $branch = trim($branch);

            if (preg_match('#^feature/'.preg_quote($code, '#').'(?:-|$)#i', $branch) === 1) {
                return $branch;
            }
        }

        return null;
    }

    /**
     * The branch a story starts from and lands on: its version's release
     * branch, else `develop`.
     *
     * @return array{branch?: string, version: string|null, error?: string}
     */
    protected function base(string $code, bool $create): array
    {
        $version = $this->versionOf($code);

        if ($version !== null) {
            try {
                if ($create) {
                    $cut = $this->flow->cut($version, false, false);

                    if (($cut['ok'] ?? false) !== true) {
                        return ['version' => $version, 'error' => (string) ($cut['error'] ?? "Could not open the branch of {$version}.")];
                    }

                    if (isset($cut['branch'])) {
                        return ['branch' => (string) $cut['branch'], 'version' => $version];
                    }
                }

                $release = $this->releases->find($version);
            } catch (\InvalidArgumentException $e) {
                return ['version' => $version, 'error' => $e->getMessage()];
            }

            $branch = $release !== null ? $this->flow->releaseBranchName($release) : 'release/'.$version;

            return $this->git->localBranchExists($branch)
                ? ['branch' => $branch, 'version' => $version]
                : ['version' => $version, 'error' => "{$branch} does not exist: run larapilot:release-cut --semver={$version}."];
        }

        $develop = $this->flow->ensureDevelop();

        return $develop['ok']
            ? ['branch' => 'develop', 'version' => null]
            : ['version' => null, 'error' => (string) ($develop['error'] ?? 'No develop branch.')];
    }

    /**
     * The version a story targets, under release mode.
     */
    protected function versionOf(string $code): ?string
    {
        if (! $this->config->releaseModeEnabled()) {
            return null;
        }

        if ($this->assigned === null) {
            $this->assigned = [];

            foreach ($this->versions->assignments() as $spec => $version) {
                $this->assigned[strtoupper((string) $spec)] = $version;
            }
        }

        return $this->assigned[strtoupper($code)] ?? null;
    }

    /**
     * Codes the story is blocked by, with their status.
     *
     * @param  array<string, mixed>  $spec
     * @return array<string, string>
     */
    protected function blockers(array $spec): array
    {
        $codes = SpecBlockers::read((string) ($spec['body'] ?? '')) ?? [];
        $self = strtoupper((string) ($spec['code'] ?? ''));
        $blockers = [];

        foreach ($codes as $blocker) {
            if ($blocker === $self) {
                continue;
            }

            $other = $this->specs->find($blocker);

            if ($other !== null) {
                $blockers[$blocker] = strtoupper((string) ($other['status'] ?? ''));
            }
        }

        return $blockers;
    }

    protected function implemented(string $status): bool
    {
        return in_array($status, [strtoupper($this->config->status('review')), strtoupper($this->config->status('done'))], true);
    }

    /**
     * Whether `$branch` holds every commit of `$tip`.
     */
    protected function contains(string $branch, string $tip): bool
    {
        return $this->git->run('merge-base', '--is-ancestor', $tip, $branch)['ok'];
    }

    /**
     * @return array{ok: bool, reason: string|null}
     */
    protected function switchTo(string $branch): array
    {
        if ($this->git->currentBranch() === $branch) {
            return ['ok' => true, 'reason' => null];
        }

        // Uncommitted work rides along when git can carry it; git refuses
        // only what the switch would overwrite.
        $result = $this->git->run('checkout', $branch);

        return $result['ok']
            ? ['ok' => true, 'reason' => null]
            : ['ok' => false, 'reason' => ($result['output'] !== '' ? $result['output'] : "Could not check out {$branch}.").' Commit or stash, then run larapilot:spec-branch again.'];
    }

    /**
     * Paths with uncommitted changes, relative to the repository.
     *
     * @return list<string>
     */
    protected function dirtyPaths(): array
    {
        $status = $this->git->read('-c', 'core.quotePath=false', 'status', '--porcelain', '--untracked-files=all');
        $paths = [];

        foreach (preg_split('/\R/', (string) $status) ?: [] as $line) {
            if (strlen($line) < 4) {
                continue;
            }

            $path = substr($line, 3);
            $paths[] = str_contains($path, ' -> ') ? substr($path, (int) strrpos($path, ' -> ') + 4) : $path;
        }

        return $paths;
    }

    /**
     * Where Larapilot keeps its files, relative to the repository root, or
     * null when that is outside it.
     */
    protected function stateDirectory(): ?string
    {
        $top = $this->git->read('rev-parse', '--show-toplevel');
        $data = realpath(dirname($this->config->configPath()));

        if ($top === null || $data === false) {
            return null;
        }

        $top = rtrim((string) (realpath($top) ?: $top), '/');

        return str_starts_with($data, $top.'/') ? substr($data, strlen($top) + 1) : null;
    }

    /**
     * @return array<string, mixed>
     */
    protected function failure(string $error): array
    {
        return ['ok' => false, 'skipped' => false, 'error' => $error];
    }
}
