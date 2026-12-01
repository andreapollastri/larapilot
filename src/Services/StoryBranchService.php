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
 *
 * The workflow files follow the work tree through every move it makes here
 * (`WorkflowFilesService`): the backlog a story starts with is the one the
 * last story left, whatever branch that was on.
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
        protected WorkflowFilesService $files,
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
     * With `$sync`, what the base gained since the branch left it is merged
     * in as well — the stories landed meanwhile, by a pull request on the
     * forge too: what a pull request that no longer merges needs.
     *
     * @return array<string, mixed>
     */
    public function prepare(string $code, bool $checkout = true, bool $sync = false): array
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

        $switch = ['ok' => $this->git->currentBranch() === $branch, 'reason' => null];

        if ($checkout && ! $switch['ok']) {
            $switch = $this->switchTo($branch);

            // Started means on its branch: a story is never left to be built
            // on the branch of the one before it.
            if (! $switch['ok']) {
                return $this->failure("Could not check out {$branch}: ".$switch['reason']) + [
                    'branch' => $branch,
                    'base' => $baseBranch,
                    'created' => $created,
                    'checked_out' => false,
                ];
            }
        }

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
                $error = "{$branch} must take {$from} ({$blocker} is not in {$baseBranch} yet), but it is not checked out: run larapilot:spec-branch {$code}.";

                break;
            }

            // What the two branches say differently about the workflow is
            // settled for the story's: the work tree brought the latest.
            $merge = $this->files->merge($from, "Merge {$from} into {$branch}: {$code} builds on {$blocker}", 'ours');
            $this->specs->forget();

            if (! $merge['ok']) {
                $error = "Merging {$from} into {$branch} stopped on a conflict: resolve it by hand (git merge {$from}), then run larapilot:spec-branch {$code} again. ".$merge['output'];

                break;
            }

            $stacked[] = ['spec' => $blocker, 'branch' => $from, 'merged' => true];
        }

        $synced = null;

        if ($sync && $error === null) {
            $from = $this->newest($baseBranch);

            if ($this->contains($branch, $from)) {
                $synced = ['from' => $from, 'merged' => false];
            } elseif (! $switch['ok']) {
                $error = "{$branch} must take {$from}, but it is not checked out: run larapilot:spec-branch {$code} --sync.";
            } else {
                // The side that wrote the workflow files last has the word
                // where both changed a line; the code is never chosen for.
                $merge = $this->files->merge($from, "Merge {$from} into {$branch}", $this->files->newerSide($from));
                $this->specs->forget();

                if ($merge['ok']) {
                    $synced = ['from' => $from, 'merged' => true];
                } else {
                    $error = "Merging {$from} into {$branch} stopped on a conflict in the code: resolve it by hand (git merge {$from}), then run larapilot:spec-branch {$code} --sync again. ".$merge['output'];
                }
            }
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

        if ($synced !== null) {
            $result['synced'] = $synced;
        }

        if ($error !== null) {
            $result['error'] = $error;
        }

        return $result;
    }

    /**
     * The base as far as this repository knows it: its remote-tracking
     * branch when a fetch brought commits the local one does not hold (a
     * pull request merged on the forge), else the local branch. Nothing is
     * fetched here.
     */
    protected function newest(string $baseBranch): string
    {
        $remote = 'origin/'.$baseBranch;

        return $this->git->run('rev-parse', '-q', '--verify', 'refs/remotes/'.$remote)['ok'] && ! $this->contains($baseBranch, $remote)
            ? $remote
            : $baseBranch;
    }

    /**
     * Merge an approved story into its base. `$write` records the approval; it
     * runs on the story branch when it can, so the record travels with the
     * merge. Under `GITFLOW_PUSH` the merge is the pull request's.
     *
     * The approved stories that waited for this one are merged after it, and
     * the work tree goes back to the branch it was on: approving one story
     * does not take another one off its branch.
     *
     * @param  (callable(): void)|null  $write
     * @return array<string, mixed>
     */
    public function land(string $code, ?callable $write = null, bool $force = false): array
    {
        $code = SpecCode::ensure($code);
        $start = $this->offReason() === null ? $this->git->currentBranch() : null;
        $result = $this->landOne($code, $write ?? static function (): void {}, $force);
        $merged = ($result['merged'] ?? false) === true;
        $also = $merged ? $this->landWaiting($code) : [];

        if ($also !== []) {
            $result['also_landed'] = $also;
        }

        // A branch that landed is left for its base; any other — and the one
        // a merge that failed was started from — is gone back to.
        $landed = $merged ? [$result['branch'], ...array_column($also, 'branch')] : [];
        $moved = $start !== null && $start !== $this->git->currentBranch();

        if ($moved && ! in_array($start, $landed, true) && $this->git->localBranchExists($start)) {
            $this->switchTo($start);
        }

        if ($merged || $moved) {
            $result['checked_out'] = $this->git->currentBranch();
        }

        return $result;
    }

    /**
     * @param  callable(): void  $write
     * @return array<string, mixed>
     */
    protected function landOne(string $code, callable $write, bool $force): array
    {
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

        // A branch stacked on a story still in review holds that story's
        // commits: merged now, they would reach the base unapproved.
        $spec = $this->specs->find($code);
        $unapproved = $force || $spec === null ? [] : $this->unapproved($spec, $branch, $baseBranch);

        if ($unapproved !== []) {
            $write();
            $names = implode(', ', array_map(static fn (array $row): string => $row['spec'].' ('.$row['status'].')', $unapproved));

            return $shape + [
                'landed' => false,
                'skipped' => false,
                'pending' => 'blockers',
                'waiting' => $unapproved,
                'reason' => "{$branch} holds the work of {$names}, not approved yet: it is merged into {$baseBranch} when that is.",
            ];
        }

        // On the story branch, the documents of its code go with the
        // approval; from another branch, they are that branch's.
        $retry = "then run larapilot:spec-branch {$code} --land.";
        $onBranch = $this->git->currentBranch() === $branch;
        $dirty = $this->files->dirtyPaths();
        $outside = $onBranch ? $this->files->outside($dirty) : $this->files->staying($dirty);

        if ($outside !== []) {
            $write();

            return $shape + [
                'landed' => false,
                'skipped' => false,
                'reason' => 'Uncommitted changes outside the workflow files ('.implode(', ', array_slice($outside, 0, 5)).'): commit or stash them, '.$retry,
            ];
        }

        $switch = $this->switchTo($branch);

        if (! $switch['ok']) {
            $write();

            return $shape + ['landed' => false, 'skipped' => false, 'reason' => 'Could not check out '.$branch.': '.$switch['reason'].' Fix it, '.$retry];
        }

        $write();
        $commit = $this->files->commit("chore({$code}): approved", $onBranch);

        if (! $commit['ok']) {
            return $shape + ['landed' => false, 'skipped' => false, 'reason' => 'Could not commit the approval: '.$commit['output']];
        }

        $shape['state_committed'] = $commit['committed'];
        $checkout = $this->git->run('checkout', $baseBranch);

        if (! $checkout['ok']) {
            return $shape + ['landed' => false, 'skipped' => false, 'reason' => "Could not check out {$baseBranch}: ".$checkout['output'].' Fix it, '.$retry];
        }

        // The story branch was just written with everything the work tree
        // knew: where the base says otherwise about the workflow, it wins.
        $merged = $this->files->merge($branch, "Merge {$branch} into {$baseBranch}", 'theirs');

        if (! $merged['ok']) {
            $this->git->run('checkout', $branch);
            $this->specs->forget();

            return $shape + [
                'landed' => false,
                'skipped' => false,
                'reason' => "Merge of {$branch} into {$baseBranch} failed. ".($merged['output'] !== '' ? $merged['output'] : 'merge failed').' Resolve it by hand, '.$retry,
            ];
        }

        $this->specs->forget();

        return $shape + ['landed' => true, 'merged' => true, 'skipped' => false];
    }

    /**
     * The approved stories whose branch waited for `$code` to land, merged in
     * turn, and those that waited for them.
     *
     * @return list<array{spec: string, branch: string, base: string}>
     */
    protected function landWaiting(string $code): array
    {
        $done = strtoupper($this->config->status('done'));
        $landed = [];

        foreach ($this->specs->allSpecs() as $spec) {
            $other = strtoupper((string) ($spec['code'] ?? ''));

            if ($other === '' || $other === $code
                || strtoupper((string) ($spec['status'] ?? '')) !== $done
                || ! in_array($code, SpecBlockers::read((string) ($spec['body'] ?? '')) ?? [], true)) {
                continue;
            }

            $result = $this->landOne($other, static function (): void {}, false);

            if (($result['merged'] ?? false) === true) {
                $landed[] = ['spec' => $other, 'branch' => (string) $result['branch'], 'base' => (string) $result['base']];
                $landed = array_merge($landed, $this->landWaiting($other));
            }
        }

        return $landed;
    }

    /**
     * The stories a branch holds the commits of — blockers merged in while
     * they waited for review, and theirs — that are not approved, and that
     * the base does not hold.
     *
     * @param  array<string, mixed>  $spec
     * @param  array<string, true>  $seen
     * @return list<array{spec: string, status: string, branch: string}>
     */
    protected function unapproved(array $spec, string $branch, string $baseBranch, array &$seen = []): array
    {
        $done = strtoupper($this->config->status('done'));
        $waiting = [];

        foreach ($this->blockers($spec) as $blocker => $status) {
            if (isset($seen[$blocker])) {
                continue;
            }

            $seen[$blocker] = true;
            $from = $this->branchOf($blocker);

            if ($from !== null && $status !== $done && $this->contains($branch, $from) && ! $this->contains($baseBranch, $from)) {
                $waiting[] = ['spec' => $blocker, 'status' => $status, 'branch' => $from];
            }

            $other = $this->specs->find($blocker);

            if ($other !== null) {
                $waiting = array_merge($waiting, $this->unapproved($other, $branch, $baseBranch, $seen));
            }
        }

        return $waiting;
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
     * Check a branch out, with the workflow files of the work tree.
     *
     * @return array{ok: bool, reason: string|null}
     */
    protected function switchTo(string $branch): array
    {
        $switch = $this->files->checkout($branch);

        // The backlog on disk is another branch's now.
        $this->specs->forget();

        return $switch;
    }

    /**
     * @return array<string, mixed>
     */
    protected function failure(string $error): array
    {
        return ['ok' => false, 'skipped' => false, 'error' => $error];
    }
}
