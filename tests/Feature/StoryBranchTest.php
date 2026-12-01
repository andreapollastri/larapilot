<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Artisan;
use Larapilot\Services\ConfigService;
use Larapilot\Services\GitService;
use Larapilot\Services\ReleaseService;
use Larapilot\Services\SpecService;
use Larapilot\Services\WorkflowFilesService;

/**
 * A scratch repository on develop, bound as the project of the container, with
 * story branches on: the commands of the test run against it.
 *
 * @param  callable(string $root, SpecService $specs, GitService $git): void  $callback
 * @param  array<string, mixed>  $settings
 */
function withStoryBranches(callable $callback, array $settings = []): void
{
    $sandbox = sys_get_temp_dir().'/larapilot-story-branch-'.bin2hex(random_bytes(8));
    mkdir($sandbox, 0755, true);
    $git = static fn (string $args): string => (string) shell_exec('git -C '.escapeshellarg($sandbox).' '.$args.' 2>&1');
    $git('init -q -b main --template=');
    $git('config user.email test@example.com');
    $git('config user.name "Test User"');
    file_put_contents($sandbox.'/README.md', "sandbox\n");
    $git('add README.md');
    $git('commit -q -m init');
    $git('branch develop');
    $git('checkout -q develop');

    $config = new class($sandbox) extends ConfigService
    {
        public function __construct(private readonly string $root) {}

        public function projectRoot(): string
        {
            return $this->root;
        }

        public function configPath(): string
        {
            return $this->root.'/.larapilot/config.yaml';
        }
    };

    try {
        app()->instance(ConfigService::class, $config);
        config()->set('larapilot.story_branches', true);
        $config->writeProjectConfig();
        $config->updateSettings(array_merge(['git_mode' => 'GITFLOW', 'release_mode' => false], $settings));

        $callback($sandbox, app(SpecService::class), app(GitService::class));
    } finally {
        foreach ([ConfigService::class, SpecService::class, GitService::class, ReleaseService::class] as $service) {
            app()->forgetInstance($service);
        }

        shell_exec('rm -rf '.escapeshellarg($sandbox));
    }
}

function storyBody(string $blockedBy = '-'): string
{
    return "**Blocked by:** {$blockedBy}\n\n".validSpecBody();
}

function commitIn(string $root, string $file, string $message): void
{
    file_put_contents($root.'/'.$file, $message."\n");
    shell_exec('git -C '.escapeshellarg($root).' add '.escapeshellarg($file).' && git -C '.escapeshellarg($root).' commit -q -m '.escapeshellarg($message));
}

it('starts a story on its own branch from develop', function (): void {
    withStoryBranches(function (string $root, SpecService $specs, GitService $git): void {
        $specs->add([['code' => 'US-001', 'title' => 'Install the kit', 'status' => 'PLANNED', 'body' => storyBody()]]);

        $this->artisan('larapilot:spec-start', ['code' => 'US-001'])
            ->assertSuccessful()
            ->expectsOutputToContain('"branch":"feature/US-001-install-the-kit"');

        expect($git->currentBranch())->toBe('feature/US-001-install-the-kit')
            ->and($specs->find('US-001')['status'])->toBe('IN PROGRESS');
    });
});

it('stacks a story on the branch of the story it is blocked by, while that one waits for review', function (): void {
    withStoryBranches(function (string $root, SpecService $specs, GitService $git): void {
        $specs->add([
            ['code' => 'US-001', 'title' => 'Install the kit', 'status' => 'PLANNED', 'body' => storyBody()],
            ['code' => 'US-002', 'title' => 'Browse contacts', 'status' => 'PLANNED', 'body' => storyBody('US-001')],
        ]);

        $this->artisan('larapilot:spec-start', ['code' => 'US-001'])->assertSuccessful();
        commitIn($root, 'kit.txt', 'feat(US-001): TASK-01 install the kit');
        $specs->setStatus('US-001', 'REVIEW');

        $this->artisan('larapilot:spec-start', ['code' => 'US-002'])
            ->assertSuccessful()
            ->expectsOutputToContain('"spec":"US-001"');

        // The kit of US-001 is there from the first task of US-002, though develop does not have it yet.
        expect($git->currentBranch())->toBe('feature/US-002-browse-contacts')
            ->and(is_file($root.'/kit.txt'))->toBeTrue()
            ->and($git->run('merge-base', '--is-ancestor', 'feature/US-001-install-the-kit', 'develop')['ok'])->toBeFalse();

        // Running it again adds nothing.
        $this->artisan('larapilot:spec-branch', ['code' => 'US-002'])
            ->assertSuccessful()
            ->expectsOutputToContain('"merged":false');
    });
});

it('lands an approved story on develop under GITFLOW, approval included', function (): void {
    withStoryBranches(function (string $root, SpecService $specs, GitService $git): void {
        $specs->add([['code' => 'US-001', 'title' => 'Install the kit', 'status' => 'PLANNED', 'body' => storyBody()]]);
        $this->artisan('larapilot:spec-start', ['code' => 'US-001'])->assertSuccessful();
        commitIn($root, 'kit.txt', 'feat(US-001): TASK-01 install the kit');
        $specs->setStatus('US-001', 'REVIEW');

        $this->artisan('larapilot:spec-approve', ['code' => 'US-001'])
            ->assertSuccessful()
            ->expectsOutputToContain('"landed":true');

        expect($git->currentBranch())->toBe('develop')
            ->and(is_file($root.'/kit.txt'))->toBeTrue()
            ->and($git->run('merge-base', '--is-ancestor', 'feature/US-001-install-the-kit', 'develop')['ok'])->toBeTrue()
            // The approval was committed on the story branch and came with the merge.
            ->and($git->workingTreeClean())->toBeTrue()
            ->and($specs->find('US-001')['status'])->toBe('DONE');
    });
});

it('leaves the merge to the pull request under GITFLOW_PUSH', function (): void {
    withStoryBranches(function (string $root, SpecService $specs, GitService $git): void {
        $specs->add([['code' => 'US-001', 'title' => 'Install the kit', 'status' => 'PLANNED', 'body' => storyBody()]]);
        $this->artisan('larapilot:spec-start', ['code' => 'US-001'])->assertSuccessful();
        commitIn($root, 'kit.txt', 'feat(US-001): TASK-01 install the kit');
        $specs->setStatus('US-001', 'REVIEW');

        $this->artisan('larapilot:spec-approve', ['code' => 'US-001'])
            ->assertSuccessful()
            ->expectsOutputToContain('"pending":"pull_request"');

        expect($git->run('merge-base', '--is-ancestor', 'feature/US-001-install-the-kit', 'develop')['ok'])->toBeFalse()
            ->and($specs->find('US-001')['status'])->toBe('DONE');
    }, ['git_mode' => 'GITFLOW_PUSH']);
});

it('starts a story of a version from its release branch, and will not ship one left on its branch', function (): void {
    withStoryBranches(function (string $root, SpecService $specs, GitService $git): void {
        app(ReleaseService::class)->add('1.0.0', 'First', 'planned', ['US-001']);
        $specs->add([['code' => 'US-001', 'title' => 'Install the kit', 'status' => 'PLANNED', 'body' => storyBody()]]);

        $this->artisan('larapilot:spec-start', ['code' => 'US-001'])
            ->assertSuccessful()
            ->expectsOutputToContain('"base":"release/1.0.0"');

        commitIn($root, 'kit.txt', 'feat(US-001): TASK-01 install the kit');
        $specs->setStatus('US-001', 'DONE');
        shell_exec('git -C '.escapeshellarg($root).' add -A && git -C '.escapeshellarg($root).' commit -q -m state');

        $this->artisan('larapilot:release-ship', ['--semver' => '1.0.0'])
            ->assertExitCode(4)
            ->expectsOutputToContain('Done but not merged into the release branch: US-001');

        $this->artisan('larapilot:spec-branch', ['code' => 'US-001', '--land' => true])
            ->assertSuccessful()
            ->expectsOutputToContain('"landed":true');

        expect($git->run('merge-base', '--is-ancestor', 'feature/US-001-install-the-kit', 'release/1.0.0')['ok'])->toBeTrue();
    }, ['release_mode' => true]);
});

it('does not start a story whose blocker is not implemented, and picks the next one that can start', function (): void {
    $this->artisan('larapilot:install')->assertSuccessful();
    addSpec(['code' => 'US-001', 'title' => 'Install the kit', 'status' => 'TODO', 'priority' => 'LOW']);
    addSpec(['code' => 'US-002', 'title' => 'Browse contacts', 'status' => 'PLANNED', 'priority' => 'HIGH', 'body' => storyBody('US-001')]);
    addSpec(['code' => 'US-003', 'title' => 'Export contacts', 'status' => 'PLANNED', 'priority' => 'LOW']);

    $this->artisan('larapilot:spec-start', ['code' => 'US-002'])
        ->assertExitCode(4)
        ->expectsOutputToContain('US-002 is blocked by US-001 (TODO)');

    // US-002 comes first by priority, but it waits for US-001.
    expect(Artisan::call('larapilot:spec-next', ['--status' => 'PLANNED']))->toBe(0)
        ->and(Artisan::output())
        ->toContain('"code":"US-003"')
        ->toContain('"waiting":[{"spec":"US-002","blocked_by":[{"spec":"US-001","status":"TODO"}]}]');

    $this->artisan('larapilot:spec-start', ['code' => 'US-002', '--force' => true])
        ->assertSuccessful()
        ->expectsOutputToContain('Story branches are off');
});

/**
 * Commit everything, workflow files included — what a task commit does. A
 * date makes one side of a history older than the other.
 */
function commitAll(string $root, string $message, ?string $date = null): void
{
    $when = $date === null ? '' : 'GIT_AUTHOR_DATE='.escapeshellarg($date).' GIT_COMMITTER_DATE='.escapeshellarg($date).' ';

    shell_exec('git -C '.escapeshellarg($root).' add -A && '.$when.'git -C '.escapeshellarg($root).' commit -q -m '.escapeshellarg($message).' 2>&1');
}

/**
 * Two planned stories, the backlog committed on develop: a project whose
 * workflow files are in the repository, as they should be.
 */
function trackedBacklog(string $root, SpecService $specs, string $secondBlockedBy = '-'): void
{
    $specs->add([
        ['code' => 'US-001', 'title' => 'Install the kit', 'status' => 'PLANNED', 'body' => storyBody()],
        ['code' => 'US-002', 'title' => 'Browse contacts', 'status' => 'PLANNED', 'body' => storyBody($secondBlockedBy)],
    ]);
    commitAll($root, 'chore: backlog');
}

/**
 * What the backlog on disk says, after git moved it.
 */
function statusOnDisk(SpecService $specs, string $code): string
{
    $specs->forget();

    return (string) $specs->find($code)['status'];
}

function gitIn(string $root, string $args): string
{
    return trim((string) shell_exec('git -C '.escapeshellarg($root).' '.$args.' 2>/dev/null'));
}

it('starts the next story on its own branch while the last one waits for review, its workflow files not committed', function (): void {
    withStoryBranches(function (string $root, SpecService $specs, GitService $git): void {
        trackedBacklog($root, $specs);

        $this->artisan('larapilot:spec-start', ['code' => 'US-001'])->assertSuccessful();
        file_put_contents($root.'/kit.txt', "kit\n");
        commitAll($root, 'feat(US-001): TASK-01 install the kit');
        $specs->setStatus('US-001', 'REVIEW');

        // The backlog differs between the two branches and is not committed:
        // git alone refuses this checkout.
        $this->artisan('larapilot:spec-start', ['code' => 'US-002'])
            ->assertSuccessful()
            ->expectsOutputToContain('"checked_out":true');

        expect($git->currentBranch())->toBe('feature/US-002-browse-contacts')
            // Not stacked: the code of US-001 stays on its branch…
            ->and(is_file($root.'/kit.txt'))->toBeFalse()
            // …but what the backlog knows came along, as an uncommitted change.
            ->and(statusOnDisk($specs, 'US-001'))->toBe('REVIEW')
            ->and(statusOnDisk($specs, 'US-002'))->toBe('IN PROGRESS')
            ->and(gitIn($root, 'rev-parse HEAD'))->toBe(gitIn($root, 'rev-parse develop'))
            ->and(gitIn($root, 'status --porcelain'))->toContain('.larapilot/backlog.yaml');
    });
});

it('brings the backlog to the next story when the last one committed it on its own branch', function (): void {
    withStoryBranches(function (string $root, SpecService $specs, GitService $git): void {
        trackedBacklog($root, $specs);

        $this->artisan('larapilot:spec-start', ['code' => 'US-001'])->assertSuccessful();
        $specs->setStatus('US-001', 'REVIEW');
        file_put_contents($root.'/kit.txt', "kit\n");
        commitAll($root, 'feat(US-001): TASK-01 install the kit');

        // A clean tree: git switches without a word, to a branch whose backlog
        // still says US-001 was never started.
        $this->artisan('larapilot:spec-start', ['code' => 'US-002'])->assertSuccessful();

        expect($git->currentBranch())->toBe('feature/US-002-browse-contacts')
            ->and(statusOnDisk($specs, 'US-001'))->toBe('REVIEW')
            ->and(statusOnDisk($specs, 'US-002'))->toBe('IN PROGRESS');
    });
});

it('keeps the documents that describe the code on the branch of their code', function (): void {
    withStoryBranches(function (string $root, SpecService $specs, GitService $git): void {
        trackedBacklog($root, $specs);

        $this->artisan('larapilot:spec-start', ['code' => 'US-001'])->assertSuccessful();
        @mkdir($root.'/.larapilot/docs/devs', 0755, true);
        @mkdir($root.'/.larapilot/plans', 0755, true);
        file_put_contents($root.'/.larapilot/docs/devs/kit.md', "# The kit\n");
        file_put_contents($root.'/.larapilot/plans/US-001-plan.yaml', "tasks: []\n");
        commitAll($root, 'feat(US-001): TASK-01 install the kit');
        $specs->setStatus('US-001', 'REVIEW');

        $this->artisan('larapilot:spec-start', ['code' => 'US-002'])->assertSuccessful();

        expect($git->currentBranch())->toBe('feature/US-002-browse-contacts')
            ->and(is_file($root.'/.larapilot/plans/US-001-plan.yaml'))->toBeTrue()
            ->and(is_file($root.'/.larapilot/docs/devs/kit.md'))->toBeFalse();
    });
});

it('does not start a story when uncommitted code is in the way, and leaves everything as it was', function (): void {
    withStoryBranches(function (string $root, SpecService $specs, GitService $git): void {
        trackedBacklog($root, $specs);

        $this->artisan('larapilot:spec-start', ['code' => 'US-001'])->assertSuccessful();
        file_put_contents($root.'/kit.txt', "kit\n");
        commitAll($root, 'feat(US-001): TASK-01 install the kit');
        $specs->setStatus('US-001', 'REVIEW');
        file_put_contents($root.'/kit.txt', "kit, half changed\n");

        $this->artisan('larapilot:spec-start', ['code' => 'US-002'])
            ->assertExitCode(4)
            ->expectsOutputToContain('kit.txt');

        // Still on the branch it was on, the story not started, nothing lost.
        expect($git->currentBranch())->toBe('feature/US-001-install-the-kit')
            ->and(statusOnDisk($specs, 'US-002'))->toBe('PLANNED')
            ->and(statusOnDisk($specs, 'US-001'))->toBe('REVIEW')
            ->and(file_get_contents($root.'/kit.txt'))->toBe("kit, half changed\n");
    });
});

it('lands a story whose workflow files are in the repository', function (): void {
    withStoryBranches(function (string $root, SpecService $specs, GitService $git): void {
        trackedBacklog($root, $specs);

        $this->artisan('larapilot:spec-start', ['code' => 'US-001'])->assertSuccessful();
        file_put_contents($root.'/kit.txt', "kit\n");
        commitAll($root, 'feat(US-001): TASK-01 install the kit');
        $specs->setStatus('US-001', 'REVIEW');

        // ` M .larapilot/backlog.yaml` is the first line of the status: its
        // leading space is a column, not padding.
        $this->artisan('larapilot:spec-approve', ['code' => 'US-001'])
            ->assertSuccessful()
            ->expectsOutputToContain('"landed":true');

        expect($git->currentBranch())->toBe('develop')
            ->and(is_file($root.'/kit.txt'))->toBeTrue()
            ->and(gitIn($root, 'status --porcelain'))->toBe('')
            ->and(gitIn($root, 'log -1 --format=%s feature/US-001-install-the-kit'))->toBe('chore(US-001): approved')
            ->and(statusOnDisk($specs, 'US-001'))->toBe('DONE');
    });
});

it('lands two stories built side by side, and approving one leaves the other on its branch', function (): void {
    withStoryBranches(function (string $root, SpecService $specs, GitService $git): void {
        trackedBacklog($root, $specs);

        $this->artisan('larapilot:spec-start', ['code' => 'US-001'])->assertSuccessful();
        file_put_contents($root.'/kit.txt', "kit\n");
        commitAll($root, 'feat(US-001): TASK-01 install the kit');
        $specs->setStatus('US-001', 'REVIEW');

        $this->artisan('larapilot:spec-start', ['code' => 'US-002'])->assertSuccessful();
        file_put_contents($root.'/contacts.txt', "contacts\n");
        commitAll($root, 'feat(US-002): TASK-01 browse contacts');
        statusOnDisk($specs, 'US-002');
        $specs->setStatus('US-002', 'REVIEW');

        // Approved from the branch of US-002: US-001 lands, the work tree comes back.
        $this->artisan('larapilot:spec-approve', ['code' => 'US-001'])
            ->assertSuccessful()
            ->expectsOutputToContain('"checked_out":"feature/US-002-browse-contacts"');

        expect($git->currentBranch())->toBe('feature/US-002-browse-contacts')
            ->and(statusOnDisk($specs, 'US-001'))->toBe('DONE')
            ->and(statusOnDisk($specs, 'US-002'))->toBe('REVIEW')
            // Nothing is left of the commit that held the files during the move.
            ->and(gitIn($root, 'for-each-ref refs/larapilot'))->toBe('');

        // Both branches rewrote the same backlog: the second merge does not stop on it.
        $this->artisan('larapilot:spec-approve', ['code' => 'US-002'])
            ->assertSuccessful()
            ->expectsOutputToContain('"landed":true');

        expect($git->currentBranch())->toBe('develop')
            ->and(is_file($root.'/kit.txt'))->toBeTrue()
            ->and(is_file($root.'/contacts.txt'))->toBeTrue()
            ->and(gitIn($root, 'status --porcelain'))->toBe('')
            ->and(statusOnDisk($specs, 'US-001'))->toBe('DONE')
            ->and(statusOnDisk($specs, 'US-002'))->toBe('DONE');
    });
});

it('goes back to the branch it was on when an approved story does not merge', function (): void {
    withStoryBranches(function (string $root, SpecService $specs, GitService $git): void {
        trackedBacklog($root, $specs);

        $this->artisan('larapilot:spec-start', ['code' => 'US-001'])->assertSuccessful();
        file_put_contents($root.'/shared.txt', "one\n");
        commitAll($root, 'feat(US-001): TASK-01 install the kit');
        $specs->setStatus('US-001', 'REVIEW');

        $this->artisan('larapilot:spec-start', ['code' => 'US-002'])->assertSuccessful();
        file_put_contents($root.'/shared.txt', "two\n");
        commitAll($root, 'feat(US-002): TASK-01 browse contacts');
        statusOnDisk($specs, 'US-002');
        $specs->setStatus('US-002', 'REVIEW');
        $this->artisan('larapilot:spec-approve', ['code' => 'US-002'])->assertSuccessful();

        // The two stories wrote the same file: US-001 does not merge any more,
        // and the work in hand is not left on its branch.
        $this->artisan('larapilot:spec-branch', ['code' => 'US-002'])->assertSuccessful();
        $this->artisan('larapilot:spec-approve', ['code' => 'US-001'])
            ->assertSuccessful()
            ->expectsOutputToContain('"landed":false');

        expect($git->currentBranch())->toBe('feature/US-002-browse-contacts')
            ->and($git->run('rev-parse', '-q', '--verify', 'MERGE_HEAD')['ok'])->toBeFalse()
            ->and($git->run('merge-base', '--is-ancestor', 'feature/US-001-install-the-kit', 'develop')['ok'])->toBeFalse()
            ->and(file_get_contents($root.'/shared.txt'))->toBe("two\n")
            ->and(statusOnDisk($specs, 'US-001'))->toBe('DONE');
    });
});

it('holds a stacked story back until the story it builds on is approved, then lands both', function (): void {
    withStoryBranches(function (string $root, SpecService $specs, GitService $git): void {
        trackedBacklog($root, $specs, 'US-001');

        $this->artisan('larapilot:spec-start', ['code' => 'US-001'])->assertSuccessful();
        file_put_contents($root.'/kit.txt', "kit\n");
        commitAll($root, 'feat(US-001): TASK-01 install the kit');
        $specs->setStatus('US-001', 'REVIEW');

        $this->artisan('larapilot:spec-start', ['code' => 'US-002'])
            ->assertSuccessful()
            ->expectsOutputToContain('"merged":true');
        file_put_contents($root.'/contacts.txt', "contacts\n");
        commitAll($root, 'feat(US-002): TASK-01 browse contacts');
        statusOnDisk($specs, 'US-002');
        $specs->setStatus('US-002', 'REVIEW');

        // Its branch holds the commits of US-001, which nobody approved.
        $this->artisan('larapilot:spec-approve', ['code' => 'US-002'])
            ->assertSuccessful()
            ->expectsOutputToContain('"pending":"blockers"');

        expect($git->run('merge-base', '--is-ancestor', 'feature/US-001-install-the-kit', 'develop')['ok'])->toBeFalse()
            ->and(statusOnDisk($specs, 'US-002'))->toBe('DONE');

        $this->artisan('larapilot:spec-approve', ['code' => 'US-001'])
            ->assertSuccessful()
            ->expectsOutputToContain('"also_landed":[{"spec":"US-002"');

        expect($git->run('merge-base', '--is-ancestor', 'feature/US-001-install-the-kit', 'develop')['ok'])->toBeTrue()
            ->and($git->run('merge-base', '--is-ancestor', 'feature/US-002-browse-contacts', 'develop')['ok'])->toBeTrue()
            ->and($git->currentBranch())->toBe('develop')
            ->and(gitIn($root, 'status --porcelain'))->toBe('')
            ->and(statusOnDisk($specs, 'US-001'))->toBe('DONE')
            ->and(statusOnDisk($specs, 'US-002'))->toBe('DONE');
    });
});

it('lets the side that wrote a workflow file last win what two branches disagree on', function (): void {
    withStoryBranches(function (string $root, SpecService $specs, GitService $git): void {
        trackedBacklog($root, $specs);

        $this->artisan('larapilot:spec-start', ['code' => 'US-001'])->assertSuccessful();
        commitAll($root, 'feat(US-001): TASK-01 install the kit', '2026-01-01T10:00:00');
        $specs->setStatus('US-001', 'REVIEW');

        $this->artisan('larapilot:spec-start', ['code' => 'US-002'])->assertSuccessful();
        commitAll($root, 'feat(US-002): TASK-01 browse contacts', '2026-01-02T10:00:00');

        // A detour by hand: back on US-001, where the review sends it back to work.
        gitIn($root, 'checkout -q feature/US-001-install-the-kit');
        expect(statusOnDisk($specs, 'US-001'))->toBe('IN PROGRESS');
        $specs->setStatus('US-001', 'BLOCKED');
        commitAll($root, 'fix(US-001): review feedback', '2026-01-03T10:00:00');
        gitIn($root, 'checkout -q feature/US-002-browse-contacts');
        expect(statusOnDisk($specs, 'US-001'))->toBe('REVIEW');

        $this->artisan('larapilot:spec-branch', ['code' => 'US-001'])->assertSuccessful();

        // US-002 comes from the branch left behind; US-001 keeps what its own
        // branch said last, not the older copy the other branch carried.
        expect($git->currentBranch())->toBe('feature/US-001-install-the-kit')
            ->and(statusOnDisk($specs, 'US-001'))->toBe('BLOCKED')
            ->and(statusOnDisk($specs, 'US-002'))->toBe('IN PROGRESS');
    });
});

it('reads uncommitted paths whole: a leading status column, a space, an arrow', function (): void {
    withStoryBranches(function (string $root, SpecService $specs, GitService $git): void {
        trackedBacklog($root, $specs);
        $specs->setStatus('US-001', 'TODO');
        file_put_contents($root.'/a -> b.txt', "arrow\n");
        file_put_contents($root.'/.larapilot/client brief.md', "brief\n");

        $files = app(WorkflowFilesService::class);
        $dirty = $files->dirtyPaths();

        expect($dirty)->toContain('.larapilot/backlog.yaml', 'a -> b.txt', '.larapilot/client brief.md')
            ->and($files->staying($dirty))->toBe(['a -> b.txt'])
            ->and($files->travelling($dirty))->toContain('.larapilot/backlog.yaml', '.larapilot/client brief.md');
    });
});

it('settles a merge conflict in the workflow files, and still stops on one in the code', function (): void {
    withStoryBranches(function (string $root, SpecService $specs, GitService $git): void {
        trackedBacklog($root, $specs);
        file_put_contents($root.'/code.txt', "base\n");
        commitAll($root, 'chore: code');
        $files = app(WorkflowFilesService::class);

        gitIn($root, 'checkout -q -b side');
        $specs->setStatus('US-001', 'REVIEW');
        commitAll($root, 'side: review');
        gitIn($root, 'checkout -q develop');
        statusOnDisk($specs, 'US-001');
        $specs->setStatus('US-001', 'IN PROGRESS');
        commitAll($root, 'develop: in progress');

        // The same line of the backlog, written twice: the branch merged in wins it.
        expect($files->merge('side', 'Merge side into develop', 'theirs')['ok'])->toBeTrue()
            ->and(statusOnDisk($specs, 'US-001'))->toBe('REVIEW')
            ->and(gitIn($root, 'status --porcelain'))->toBe('');

        gitIn($root, 'checkout -q -b other');
        file_put_contents($root.'/code.txt', "other\n");
        commitAll($root, 'other: code');
        gitIn($root, 'checkout -q develop');
        file_put_contents($root.'/code.txt', "develop\n");
        commitAll($root, 'develop: code');

        expect($files->merge('other', 'Merge other into develop', 'theirs')['ok'])->toBeFalse()
            ->and($git->run('rev-parse', '-q', '--verify', 'MERGE_HEAD')['ok'])->toBeFalse()
            ->and(file_get_contents($root.'/code.txt'))->toBe("develop\n");
    });
});

it('brings a story branch level with a base that moved on, as a pull request that no longer merges needs', function (): void {
    withStoryBranches(function (string $root, SpecService $specs, GitService $git): void {
        trackedBacklog($root, $specs);

        $this->artisan('larapilot:spec-start', ['code' => 'US-001'])->assertSuccessful();
        file_put_contents($root.'/kit.txt', "kit\n");
        commitAll($root, 'feat(US-001): TASK-01 install the kit', '2026-11-01T10:00:00');

        $this->artisan('larapilot:spec-start', ['code' => 'US-002'])->assertSuccessful();
        file_put_contents($root.'/contacts.txt', "contacts\n");
        commitAll($root, 'feat(US-002): TASK-01 browse contacts', '2026-11-02T10:00:00');

        // Meanwhile US-001 went on, and its pull request was merged on the forge.
        gitIn($root, 'checkout -q feature/US-001-install-the-kit');
        statusOnDisk($specs, 'US-001');
        $specs->setStatus('US-001', 'REVIEW');
        commitAll($root, 'feat(US-001): TASK-02 seed the kit', '2026-11-03T10:00:00');
        gitIn($root, 'checkout -q develop');
        gitIn($root, 'merge -q --no-ff -m "Merge pull request #1" feature/US-001-install-the-kit');
        gitIn($root, 'checkout -q feature/US-002-browse-contacts');

        // Both sides rewrote the status of US-001: git alone stops on the backlog.
        expect($git->run('merge', '--no-edit', 'develop')['ok'])->toBeFalse();
        gitIn($root, 'merge --abort');

        $this->artisan('larapilot:spec-branch', ['code' => 'US-002', '--sync' => true])
            ->assertSuccessful()
            ->expectsOutputToContain('"synced":{"from":"develop","merged":true}');

        // The base wrote the backlog last: its word on US-001, the branch's on its own story.
        expect($git->currentBranch())->toBe('feature/US-002-browse-contacts')
            ->and(statusOnDisk($specs, 'US-001'))->toBe('REVIEW')
            ->and(statusOnDisk($specs, 'US-002'))->toBe('IN PROGRESS')
            ->and(is_file($root.'/kit.txt'))->toBeTrue()
            ->and(gitIn($root, 'status --porcelain'))->toBe('')
            ->and($git->run('merge-base', '--is-ancestor', 'develop', 'HEAD')['ok'])->toBeTrue();

        // Level already: nothing to merge.
        $this->artisan('larapilot:spec-branch', ['code' => 'US-002', '--sync' => true])
            ->assertSuccessful()
            ->expectsOutputToContain('"synced":{"from":"develop","merged":false}');

        // A conflict in the code is never chosen for: it stops, untouched.
        gitIn($root, 'checkout -q develop');
        file_put_contents($root.'/contacts.txt', "develop\n");
        commitAll($root, 'fix: contacts on develop');
        gitIn($root, 'checkout -q feature/US-002-browse-contacts');
        file_put_contents($root.'/contacts.txt', "story\n");
        commitAll($root, 'feat(US-002): TASK-02 contacts');

        $this->artisan('larapilot:spec-branch', ['code' => 'US-002', '--sync' => true])
            ->assertExitCode(4)
            ->expectsOutputToContain('conflict in the code');

        expect(file_get_contents($root.'/contacts.txt'))->toBe("story\n")
            ->and($git->run('rev-parse', '-q', '--verify', 'MERGE_HEAD')['ok'])->toBeFalse();
    });
});
