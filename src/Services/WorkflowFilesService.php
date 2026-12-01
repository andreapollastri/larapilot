<?php

declare(strict_types=1);

namespace Larapilot\Services;

/**
 * The workflow files — the backlog, the stories, the plans, the journal:
 * everything under `.larapilot/` — across branch switches and merges.
 *
 * They describe the work, not the code of one branch, so they travel with the
 * work tree: a switch brings along what the branch left behind knows, a merge
 * never stops on them. The documents that describe the code (`paths.dev_docs`,
 * `paths.project_docs`) are the exception: they stay with their code.
 */
class WorkflowFilesService
{
    /**
     * Holds the uncommitted workflow files while a checkout or a merge runs.
     */
    public const PARKED = 'refs/larapilot/carry';

    /** @var array<string, array{top: string, state: string, stay: list<string>}|null> Per config file, read once. */
    protected array $scopes = [];

    public function __construct(
        protected ConfigService $config,
        protected GitService $git,
    ) {}

    /**
     * Check a branch out, workflow files included. Git refuses a switch that
     * would overwrite uncommitted ones: they are set aside, the switch runs,
     * and they come back on top of what the branch holds.
     *
     * @return array{ok: bool, reason: string|null}
     */
    public function checkout(string $branch): array
    {
        if ($this->git->currentBranch() === $branch) {
            return ['ok' => true, 'reason' => null];
        }

        $from = $this->head();
        $result = $this->git->run('checkout', $branch);

        if (! $result['ok']) {
            $parked = $this->park();

            if ($parked === null) {
                return ['ok' => false, 'reason' => $this->refusal($result['output'], $branch)];
            }

            $result = $this->git->run('checkout', $branch);

            if (! $result['ok']) {
                $this->restore($parked);

                return ['ok' => false, 'reason' => $this->refusal($result['output'], $branch)];
            }

            $this->restore($parked);

            return ['ok' => true, 'reason' => null];
        }

        $this->carry($from);

        return ['ok' => true, 'reason' => null];
    }

    /**
     * Merge a branch into the one checked out. Uncommitted workflow files in
     * the way are set aside while it runs, and a conflict that touches
     * nothing but workflow files is settled for `$favor` — `ours`, the branch
     * checked out, or `theirs`, the one merged in — hunk by hunk. A conflict
     * in the code aborts the merge.
     *
     * @return array{ok: bool, output: string}
     */
    public function merge(string $source, string $message, string $favor = 'theirs'): array
    {
        $run = fn (string ...$strategy): array => $this->git->run('merge', '--no-ff', '--no-edit', ...[...$strategy, '-m', $message, $source]);
        $result = $run();
        $parked = null;

        if (! $result['ok'] && ! $this->merging()) {
            // Refused before it started: uncommitted files it would overwrite.
            $parked = $this->park();

            if ($parked !== null) {
                $result = $run();
            }
        }

        if (! $result['ok'] && $this->merging()) {
            $conflicts = $this->conflicts();
            $this->git->run('merge', '--abort');

            if ($conflicts !== [] && $this->staying($conflicts) === []) {
                $result = $run('-X', $favor === 'ours' ? 'ours' : 'theirs');

                if (! $result['ok'] && $this->merging()) {
                    $this->git->run('merge', '--abort');
                }
            }
        }

        if ($parked !== null) {
            $this->restore($parked);
        }

        return ['ok' => $result['ok'], 'output' => $result['output']];
    }

    /**
     * Which side of a merge wrote the workflow files last: `theirs` when
     * `$other` committed them after the branch checked out did, else `ours`.
     */
    public function newerSide(string $other): string
    {
        $specs = $this->pathspec();
        $head = $this->head();

        if ($specs === [] || $head === null) {
            return 'ours';
        }

        $written = fn (string $commit): int => (int) $this->git->read('log', '-1', '--format=%ct', $commit, '--', ...$specs);

        return $written($other) > $written($head) ? 'theirs' : 'ours';
    }

    /**
     * Commit the uncommitted workflow files, and nothing else — with the
     * documents that describe the code when `$documents` says the branch
     * checked out is the one they were written on. Nothing to commit is not
     * a failure.
     *
     * @return array{ok: bool, committed: bool, output: string}
     */
    public function commit(string $message, bool $documents = false): array
    {
        $specs = $this->pathspec($documents);
        $dirty = $this->dirtyPaths();

        if ($specs === [] || ($documents ? $this->inside($dirty) : $this->travelling($dirty)) === []) {
            return ['ok' => true, 'committed' => false, 'output' => ''];
        }

        $this->git->run('add', '-A', '--', ...$specs);
        $commit = $this->git->run('commit', '-m', $message, '--', ...$specs);

        return ['ok' => $commit['ok'], 'committed' => $commit['ok'], 'output' => $commit['output']];
    }

    /**
     * Paths with uncommitted changes, untracked files included, relative to
     * the repository root.
     *
     * @return list<string>
     */
    public function dirtyPaths(): array
    {
        // NUL-separated and untrimmed: the two status letters are columns, and
        // a path may hold a space, a quote, or an arrow.
        $entries = explode("\0", (string) $this->git->raw(['status', '--porcelain', '-z', '--untracked-files=all']));
        $paths = [];

        for ($i = 0, $count = count($entries); $i < $count; $i++) {
            $entry = $entries[$i];

            if (strlen($entry) < 4) {
                continue;
            }

            $paths[] = substr($entry, 3);

            // A rename or a copy names the path it came from next.
            if (strpbrk(substr($entry, 0, 2), 'RC') !== false && isset($entries[$i + 1])) {
                $paths[] = $entries[++$i];
            }
        }

        return array_values(array_unique($paths));
    }

    /**
     * The paths that are workflow files.
     *
     * @param  list<string>  $paths
     * @return list<string>
     */
    public function travelling(array $paths): array
    {
        return array_values(array_filter($paths, fn (string $path): bool => $this->travels($path)));
    }

    /**
     * The paths that are not: the code, and the documents that describe it.
     *
     * @param  list<string>  $paths
     * @return list<string>
     */
    public function staying(array $paths): array
    {
        return array_values(array_filter($paths, fn (string $path): bool => ! $this->travels($path)));
    }

    /**
     * The paths under Larapilot's folder, documents included.
     *
     * @param  list<string>  $paths
     * @return list<string>
     */
    public function inside(array $paths): array
    {
        $state = $this->scope()['state'] ?? null;

        return array_values(array_filter($paths, static fn (string $path): bool => $state !== null && str_starts_with($path, $state.'/')));
    }

    /**
     * The paths outside Larapilot's folder: the code.
     *
     * @param  list<string>  $paths
     * @return list<string>
     */
    public function outside(array $paths): array
    {
        return array_values(array_diff($paths, $this->inside($paths)));
    }

    /**
     * Bring the workflow files of `$from` — the commit the work tree was on —
     * over what is checked out now, as uncommitted changes.
     *
     * A file only `$from` changed since the two parted comes whole. A file
     * both changed is merged line by line, and where they disagree the side
     * that wrote it last wins.
     */
    public function carry(?string $from): void
    {
        $scope = $this->scope();
        $head = $this->head();

        if ($from === null || $scope === null || $head === null || $from === $head) {
            return;
        }

        $base = $this->git->read('merge-base', $from, $head);

        // No common history, or the branch checked out already holds `$from`.
        if ($base === null || $base === $from) {
            return;
        }

        $theirs = $this->changes($base, $from);

        if ($theirs === []) {
            return;
        }

        $ours = $base === $head ? [] : $this->changes($base, $head);
        $take = [];

        foreach ($theirs as $path => $their) {
            $our = $ours[$path] ?? null;
            $file = $scope['top'].'/'.$path;

            if ($our !== null && $our['new'] === $their['new']) {
                continue;
            }

            $latest = $our === null || $this->writtenAt($from, $path) >= $this->writtenAt($head, $path);

            // Changed on one side only, deleted on one, or added on both:
            // there are no lines to merge, the file is one side's.
            if ($our === null || $their['new'] === null || $our['new'] === null || $their['old'] === null) {
                if (! $latest) {
                    continue;
                }

                if ($their['new'] === null) {
                    @unlink($file);
                } else {
                    $take[] = $path;
                }

                continue;
            }

            $merged = $this->mergeBlobs($our['new'], $their['old'], $their['new'], $latest ? 'theirs' : 'ours');

            if ($merged !== null) {
                @file_put_contents($file, $merged);
            } elseif ($latest) {
                $take[] = $path;
            }
        }

        foreach (array_chunk($take, 100) as $chunk) {
            $specs = array_map(static fn (string $path): string => ':(top,literal)'.$path, $chunk);

            // Into the work tree, and out of the index again: carried, not staged.
            $this->git->run('checkout', $from, '--', ...$specs);
            $this->git->run('reset', '-q', '--', ...$specs);
        }
    }

    /**
     * Take the uncommitted workflow files off the work tree, and answer the
     * commit that keeps them — on top of HEAD, on no branch. Null when there
     * are none, or they could not be saved: nothing was touched then.
     */
    protected function park(): ?string
    {
        $head = $this->head();
        $specs = $this->pathspec();

        if ($head === null || $specs === [] || $this->travelling($this->dirtyPaths()) === []) {
            return null;
        }

        $snapshot = $this->snapshot($head, $specs);

        if ($snapshot === null) {
            return null;
        }

        $this->git->run('reset', '-q', '--', ...$specs);
        $this->git->run('checkout', 'HEAD', '--', ...$specs);
        $this->git->run('clean', '-fdq', '--', ...$specs);

        return $snapshot;
    }

    /**
     * Put the files `park` set aside back on the work tree, over whatever is
     * checked out now, and let go of the commit that kept them.
     */
    protected function restore(string $parked): void
    {
        $this->carry($parked);
        $this->git->run('update-ref', '-d', self::PARKED);
    }

    /**
     * The workflow files as they stand in the work tree, as a commit on top
     * of HEAD. It is built in an index of its own — the real one, and the
     * stash, are left alone — and held by a ref while the files are off the
     * work tree, so a run cut short in between loses nothing:
     * `git checkout refs/larapilot/carry -- .larapilot` reads them back.
     *
     * @param  list<string>  $specs
     */
    protected function snapshot(string $head, array $specs): ?string
    {
        $index = $this->git->read('rev-parse', '--git-path', 'larapilot-carry.index');

        if ($index === null) {
            return null;
        }

        $index = $this->config->absolutePath($index);
        $env = ['GIT_INDEX_FILE' => $index];
        @unlink($index);

        try {
            if (! $this->git->runWith($env, 'read-tree', $head)['ok']
                || ! $this->git->runWith($env, 'add', '-A', '--', ...$specs)['ok']) {
                return null;
            }

            $tree = trim((string) $this->git->raw(['write-tree'], $env));
        } finally {
            @unlink($index);
        }

        if ($tree === '') {
            return null;
        }

        // An identity of its own: this commit must not fail on a machine
        // where `user.name` is not set, and is never published.
        $commit = trim((string) $this->git->raw([
            '-c', 'user.name=Larapilot', '-c', 'user.email=larapilot@localhost',
            'commit-tree', $tree, '-p', $head, '-m', 'larapilot: workflow files in transit',
        ]));

        if ($commit === '') {
            return null;
        }

        $this->git->run('update-ref', self::PARKED, $commit);

        return $commit;
    }

    /**
     * The workflow files that differ between two commits, with the blob on
     * each side — null where the file does not exist.
     *
     * @return array<string, array{old: string|null, new: string|null}>
     */
    protected function changes(string $base, string $tip): array
    {
        $specs = $this->pathspec();

        if ($specs === []) {
            return [];
        }

        $parts = explode("\0", (string) $this->git->raw(['diff', '--raw', '-z', '--no-renames', '--no-abbrev', $base, $tip, '--', ...$specs]));
        $changes = [];

        for ($i = 0, $count = count($parts); $i + 1 < $count; $i += 2) {
            $meta = explode(' ', $parts[$i]);

            if (count($meta) < 5) {
                continue;
            }

            $changes[$parts[$i + 1]] = [
                'old' => trim($meta[2], '0') === '' ? null : $meta[2],
                'new' => trim($meta[3], '0') === '' ? null : $meta[3],
            ];
        }

        return $changes;
    }

    /**
     * Three versions of a file merged, the lines both sides changed taken
     * from `$favor`. Null when git cannot merge them (a binary file).
     */
    protected function mergeBlobs(string $ours, string $base, string $theirs, string $favor): ?string
    {
        $files = [];

        try {
            foreach ([$ours, $base, $theirs] as $blob) {
                $content = $this->git->raw(['cat-file', 'blob', $blob]);
                $file = tempnam(sys_get_temp_dir(), 'larapilot-merge-');

                if ($file === false) {
                    return null;
                }

                $files[] = $file;

                if ($content === null || file_put_contents($file, $content) === false) {
                    return null;
                }
            }

            return $this->git->raw(['merge-file', '-p', '--'.$favor, ...$files]);
        } finally {
            foreach ($files as $file) {
                @unlink($file);
            }
        }
    }

    /**
     * When a file was last committed on a history, as a timestamp.
     */
    protected function writtenAt(string $commit, string $path): int
    {
        return (int) $this->git->read('log', '-1', '--format=%ct', $commit, '--', ':(top,literal)'.$path);
    }

    protected function head(): ?string
    {
        return $this->git->read('rev-parse', '--verify', '-q', 'HEAD');
    }

    protected function merging(): bool
    {
        return $this->git->run('rev-parse', '-q', '--verify', 'MERGE_HEAD')['ok'];
    }

    /**
     * The paths a merge in progress stopped on.
     *
     * @return list<string>
     */
    protected function conflicts(): array
    {
        $names = (string) $this->git->raw(['diff', '--name-only', '--diff-filter=U', '-z']);

        return array_values(array_filter(explode("\0", $names), static fn (string $path): bool => $path !== ''));
    }

    protected function refusal(string $output, string $branch): string
    {
        return ($output !== '' ? $output : "Could not check out {$branch}.").' Commit or stash, then run larapilot:spec-branch again.';
    }

    protected function travels(string $path): bool
    {
        $scope = $this->scope();

        if ($scope === null || ! str_starts_with($path, $scope['state'].'/')) {
            return false;
        }

        foreach ($scope['stay'] as $stay) {
            if ($path === $stay || str_starts_with($path, $stay.'/')) {
                return false;
            }
        }

        return true;
    }

    /**
     * What names the workflow files to git, wherever it runs from.
     *
     * @return list<string>
     */
    protected function pathspec(bool $documents = false): array
    {
        $scope = $this->scope();

        if ($scope === null) {
            return [];
        }

        return [
            ':(top,literal)'.$scope['state'],
            ...($documents ? [] : array_map(static fn (string $stay): string => ':(top,exclude,literal)'.$stay, $scope['stay'])),
        ];
    }

    /**
     * The repository root, and relative to it Larapilot's folder and the
     * folders in it that stay with the code. Null when Larapilot's folder is
     * outside the repository.
     *
     * @return array{top: string, state: string, stay: list<string>}|null
     */
    protected function scope(): ?array
    {
        $key = $this->config->configPath();

        if (array_key_exists($key, $this->scopes)) {
            return $this->scopes[$key];
        }

        $top = $this->git->read('rev-parse', '--show-toplevel');
        $data = realpath(dirname($key));
        $project = realpath($this->config->projectRoot());

        if ($top === null || $data === false || $project === false) {
            return $this->scopes[$key] = null;
        }

        $normalize = static fn (string $path): string => rtrim(str_replace('\\', '/', $path), '/');
        $top = $normalize((string) (realpath($top) ?: $top));
        $data = $normalize($data);

        if (! str_starts_with($data, $top.'/')) {
            return $this->scopes[$key] = null;
        }

        $state = substr($data, strlen($top) + 1);
        $paths = $this->config->resolve()['paths'] ?? [];
        $stay = [];

        foreach (['dev_docs' => '.larapilot/docs/devs/', 'project_docs' => ConfigService::PROJECT_DOCS_PATH] as $name => $default) {
            $configured = is_array($paths) && is_string($paths[$name] ?? null) && trim($paths[$name]) !== '' ? trim($paths[$name]) : $default;
            $absolute = str_starts_with($configured, '/') || preg_match('/^[A-Za-z]:[\\\\\/]/', $configured) === 1;
            $path = $normalize($absolute ? $configured : $normalize($project).'/'.ltrim((string) preg_replace('#^\./#', '', $configured), '/'));

            if (str_starts_with($path, $top.'/'.$state.'/')) {
                $stay[] = substr($path, strlen($top) + 1);
            }
        }

        return $this->scopes[$key] = ['top' => $top, 'state' => $state, 'stay' => $stay];
    }
}
