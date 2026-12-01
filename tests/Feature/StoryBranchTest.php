<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Artisan;
use Larapilot\Services\ConfigService;
use Larapilot\Services\GitService;
use Larapilot\Services\ReleaseService;
use Larapilot\Services\SpecService;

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
