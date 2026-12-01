<?php

declare(strict_types=1);

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Http;
use Larapilot\LarapilotServiceProvider;
use Larapilot\Services\ConfigService;
use Larapilot\Services\SelfUpdateService;

/**
 * The version these tests run on — the one of the package, whatever it is — and
 * releases named after it stay true at every bump.
 */
function installedLarapilot(): string
{
    return LarapilotServiceProvider::VERSION;
}

/**
 * A stable release ahead of the installed one, so an update is there to apply
 * whatever the package VERSION is. `$step` is `patch` or `minor`.
 */
function newerLarapilot(string $step = 'patch'): string
{
    [$major, $minor, $patch] = array_pad(array_map('intval', explode('.', installedLarapilot())), 3, 0);

    if ($step === 'minor') {
        return sprintf('%d.%d.0', $major, $minor + 1);
    }

    return sprintf('%d.%d.%d', $major, $minor, $patch + 1);
}

function fakeLarapilotReleases(array $versions): void
{
    Http::fake([
        'repo.packagist.org/*' => Http::response(['packages' => ['andreapollastri/larapilot' => array_map(
            static fn (string $version): array => ['version' => $version],
            $versions
        )]]),
    ]);
}

function fakeComposer(int $exit = 0): string
{
    $script = base_path('.larapilot/tmp-fake-composer.php');
    file_put_contents($script, "<?php echo 'composer '.implode(' ', array_slice(\$argv, 1)).PHP_EOL; exit({$exit});");

    config()->set('larapilot.self_update.composer', escapeshellarg(PHP_BINARY).' '.escapeshellarg($script));
    config()->set('larapilot.self_update.refresh', escapeshellarg(PHP_BINARY).' -r '.escapeshellarg('echo "refreshed".PHP_EOL;'));

    return $script;
}

afterEach(function (): void {
    foreach (['self-update.json', 'self-update.log', 'tmp-fake-composer.php'] as $file) {
        @unlink(base_path(".larapilot/{$file}"));
    }
});

it('finds the release the constraint lets in, and only announces a new major', function (): void {
    $this->artisan('larapilot:install')->assertSuccessful();
    $target = newerLarapilot('minor');
    fakeLarapilotReleases(['v7.0.0', '6.3.0-beta1', $target, newerLarapilot(), installedLarapilot(), 'dev-main']);

    $current = app(SelfUpdateService::class)->current();
    expect(Artisan::call('larapilot:self-update', ['action' => 'check']))->toBe(0);

    $data = json_decode(Artisan::output(), true)['data'];

    expect($current)->toBe(installedLarapilot())
        ->and($data)->toMatchArray([
            'current' => installedLarapilot(),
            'latest' => '7.0.0',
            'target' => $target,
            'update_available' => true,
            'major' => '7.0.0',
            'auto' => false,
        ])
        ->and(file_get_contents(base_path('.gitignore')))->toContain('/.larapilot/self-update.*');
});

it('says when Packagist is out of reach', function (): void {
    $this->artisan('larapilot:install')->assertSuccessful();
    Http::fake(['repo.packagist.org/*' => Http::response('', 503)]);

    expect(Artisan::call('larapilot:self-update', ['action' => 'check']))->toBe(1)
        ->and(app(SelfUpdateService::class)->state()['check_error'])->toContain('Packagist could not be reached');
});

it('updates within the constraint, then refreshes in a new process', function (): void {
    $this->artisan('larapilot:install')->assertSuccessful();
    fakeLarapilotReleases([installedLarapilot(), newerLarapilot()]);
    fakeComposer();

    expect(Artisan::call('larapilot:self-update', ['action' => 'apply']))->toBe(0);

    $state = app(SelfUpdateService::class)->state();
    $log = (string) file_get_contents(base_path('.larapilot/self-update.log'));

    expect($state)->toMatchArray(['status' => 'done', 'previous' => installedLarapilot(), 'trigger' => 'manual', 'forced' => false, 'pid' => null])
        ->and($state['message'])->toContain(installedLarapilot())
        ->and($log)->toContain('composer update andreapollastri/larapilot --with-dependencies --no-interaction --no-progress')
        ->and($log)->toContain('refreshed')
        ->and($log)->toContain('--- done');
});

it('installs nothing when nothing is newer, unless forced', function (): void {
    $this->artisan('larapilot:install')->assertSuccessful();
    fakeLarapilotReleases([installedLarapilot(), '7.0.0']);
    fakeComposer();

    $updates = app(SelfUpdateService::class);

    expect($updates->apply())->toMatchArray(['status' => 'current'])
        ->and($updates->state()['message'])->toContain('Larapilot 7.0.0 is out: a new major is installed by hand')
        ->and(is_file($updates->logPath()))->toBeFalse();

    expect($updates->apply(force: true))->toMatchArray(['status' => 'done', 'forced' => true])
        ->and($updates->state()['message'])->toBe('Larapilot '.installedLarapilot().' reinstalled; runtime, skills, and Boost refreshed.');
});

it('reports a failed composer run and changes nothing else', function (): void {
    $this->artisan('larapilot:install')->assertSuccessful();
    fakeLarapilotReleases([installedLarapilot(), newerLarapilot()]);
    fakeComposer(exit: 2);

    expect(Artisan::call('larapilot:self-update', ['action' => 'apply']))->toBe(1);

    $state = app(SelfUpdateService::class)->state();

    expect($state['status'])->toBe('failed')
        ->and($state['message'])->toBe('composer update failed (exit 2): see the log. Nothing else changed.')
        ->and((string) file_get_contents(base_path('.larapilot/self-update.log')))->not->toContain('refreshed');
});

it('gives Composer a home and the PHP of the project when the web server hands down neither', function (): void {
    $this->artisan('larapilot:install')->assertSuccessful();
    fakeLarapilotReleases([installedLarapilot(), newerLarapilot()]);
    fakeComposer();

    $script = base_path('.larapilot/tmp-fake-composer.php');
    file_put_contents($script, "<?php echo 'home='.getenv('HOME').PHP_EOL.'path='.getenv('PATH').PHP_EOL.'quiet='.getenv('COMPOSER_NO_INTERACTION').PHP_EOL;");

    // What a command started from PHP-FPM is given: no HOME, the PATH of a service.
    $kept = [getenv('HOME'), getenv('PATH'), $_SERVER['HOME'] ?? null, $_SERVER['PATH'] ?? null, $_ENV['HOME'] ?? null, $_ENV['PATH'] ?? null];
    putenv('HOME');
    putenv('PATH=/usr/bin:/bin');
    unset($_SERVER['HOME'], $_ENV['HOME'], $_ENV['PATH']);
    $_SERVER['PATH'] = '/usr/bin:/bin';

    try {
        expect(app(SelfUpdateService::class)->apply())->toMatchArray(['status' => 'done']);
    } finally {
        putenv($kept[0] === false ? 'HOME' : 'HOME='.$kept[0]);
        putenv($kept[1] === false ? 'PATH' : 'PATH='.$kept[1]);

        foreach ([['_SERVER', 'HOME', $kept[2]], ['_SERVER', 'PATH', $kept[3]], ['_ENV', 'HOME', $kept[4]], ['_ENV', 'PATH', $kept[5]]] as [$global, $name, $value]) {
            if ($value === null) {
                unset($GLOBALS[$global][$name]);
            } else {
                $GLOBALS[$global][$name] = $value;
            }
        }
    }

    $log = (string) file_get_contents(base_path('.larapilot/self-update.log'));

    expect($log)->toContain('home='.posix_getpwuid(posix_geteuid())['dir'].PHP_EOL)
        ->and($log)->toContain('path='.dirname(PHP_BINARY).PATH_SEPARATOR)
        ->and($log)->toContain('/usr/bin'.PATH_SEPARATOR.'/bin')
        ->and($log)->toContain('quiet=1');
})->skip(! function_exists('posix_getpwuid') || ! is_dir((string) (posix_getpwuid(posix_geteuid())['dir'] ?? '')), 'Needs a POSIX user with a home.');

it('finds the Composer of the project, and says when there is none to find', function (): void {
    $this->artisan('larapilot:install')->assertSuccessful();
    fakeLarapilotReleases([installedLarapilot(), newerLarapilot()]);
    fakeComposer();

    // A composer.phar at the root of the project is the one to call.
    config()->set('larapilot.self_update.composer', 'composer');
    file_put_contents(base_path('composer.phar'), "<?php echo 'phar '.implode(' ', array_slice(\$argv, 1)).PHP_EOL;");

    try {
        expect(app(SelfUpdateService::class)->apply())->toMatchArray(['status' => 'done'])
            ->and((string) file_get_contents(base_path('.larapilot/self-update.log')))->toContain('phar update andreapollastri/larapilot');
    } finally {
        @unlink(base_path('composer.phar'));
    }

    // A command the shell does not find is not a failed update: it names the setting.
    config()->set('larapilot.self_update.composer', 'larapilot-no-such-composer');

    expect(app(SelfUpdateService::class)->apply())->toMatchArray(['status' => 'failed'])
        ->and(app(SelfUpdateService::class)->state()['message'])->toContain('Composer was not found from here: set LARAPILOT_COMPOSER');
})->skip(DIRECTORY_SEPARATOR === '\\', 'The shell of Windows answers another code.');

it('runs nightly only when turned on, and never in production', function (): void {
    $this->artisan('larapilot:install')->assertSuccessful();
    fakeLarapilotReleases([installedLarapilot(), newerLarapilot()]);
    fakeComposer();

    // A clean lock file, then one with changes not committed.
    $updates = new class(app(ConfigService::class)) extends SelfUpdateService
    {
        public bool $dirty = false;

        protected function lockDirty(): bool
        {
            return $this->dirty;
        }
    };
    $events = static function (): array {
        $schedule = new Schedule;
        app(SelfUpdateService::class)->schedule($schedule);

        return array_map(static fn ($event): array => [$event->command, $event->expression], $schedule->events());
    };

    expect($updates->apply(nightly: true))->toMatchArray(['status' => 'skipped', 'message' => 'Automatic updates are off.'])
        ->and($events())->toBe([]);

    $this->artisan('larapilot:self-update', ['action' => 'auto'])->assertExitCode(2);
    $this->artisan('larapilot:self-update', ['action' => 'auto', '--on' => true])->assertSuccessful();

    [$minute] = explode(' ', $events()[0][1]);

    expect($updates->automatic())->toBeTrue()
        ->and($events()[0][0])->toContain('larapilot:self-update apply --nightly')
        ->and($events()[0][1])->toBe("{$minute} 4 * * *")
        ->and($updates->nightlyTime())->toBe(sprintf('04:%02d', (int) $minute));

    $updates->dirty = true;
    expect($updates->apply(nightly: true))->toMatchArray(['status' => 'skipped', 'message' => 'composer.json or composer.lock has changes not committed yet: the nightly update waits for a clean lock file.']);

    $updates->dirty = false;
    expect($updates->apply(nightly: true))->toMatchArray(['status' => 'done', 'trigger' => 'nightly']);

    $this->app['env'] = 'production';

    expect($events())->toBe([])
        ->and($updates->apply(force: true))->toMatchArray(['status' => 'skipped']);
});

it('serves the Updates page to an admin, who checks, starts, and schedules from it', function (): void {
    $this->artisan('larapilot:install')->assertSuccessful();
    $target = newerLarapilot('minor');
    fakeLarapilotReleases([installedLarapilot(), $target, '7.1.0']);

    $fake = new class(app(ConfigService::class)) extends SelfUpdateService
    {
        public ?bool $started = null;

        public function startInBackground(bool $force = false): void
        {
            $this->started = $force;
        }
    };
    $this->app->instance(SelfUpdateService::class, $fake);

    $this->get('/larapilot/updates')->assertOk()->assertSee('v'.installedLarapilot())->assertSee('Not checked yet')->assertSee('<span>Updates</span></a>', false)
        ->assertSee('href="https://larapilot.web.ap.it/docs/whats-new/"', false);

    // Updates is the version at the foot of the sidebar, not an entry of the menu.
    $this->get('/larapilot')
        ->assertOk()
        ->assertDontSee('title="Updates">', false)
        ->assertSee('class="version" href="http://localhost/larapilot/updates"', false)
        ->assertDontSee('class="version-dot"', false);

    $this->post('/larapilot/updates/check')->assertRedirect('/larapilot/updates');

    $this->get('/larapilot/updates')
        ->assertOk()
        ->assertSee('class="version is-active"', false)
        ->assertSee($target.' available')
        ->assertSee('Update to v'.$target)
        ->assertSee('Larapilot 7.1.0 is out — a new major.')
        ->assertSee('Larapilot '.$target.' is ready to install.');

    $this->get('/larapilot')
        ->assertOk()
        ->assertSee('title="Larapilot '.$target.' is available — Updates"', false)
        ->assertSee('class="version-dot"', false);

    $this->post('/larapilot/updates/start', ['force' => '1'])->assertRedirect('/larapilot/updates');
    expect($fake->started)->toBeTrue();

    $this->post('/larapilot/updates/auto', ['auto' => '1'])->assertRedirect('/larapilot/updates');
    expect($fake->automatic())->toBeTrue();
    $this->get('/larapilot/updates')->assertSee('Nightly updates on: every night at '.$fake->nightlyTime(), false);

    // Not a page for a developer on a shared host.
    dashboardUser('andrea');
    dashboardUser('dev', role: 'dev');
    sharedHost();
    signInDashboard('dev')->assertRedirect();

    $this->get('/larapilot/updates')->assertForbidden();
    $this->get('/larapilot')->assertOk()->assertDontSee('/larapilot/updates', false)->assertSee('class="version" href="https://larapilot.web.ap.it"', false);
});

it('shows the last run as a terminal, with its colours, and follows a run while it goes', function (): void {
    $this->artisan('larapilot:install')->assertSuccessful();
    $updates = app(SelfUpdateService::class);

    // Nothing ran yet: no terminal to show, and nothing to follow.
    $this->get('/larapilot/updates')->assertOk()->assertDontSee('data-term ', false);
    $this->getJson('/larapilot/updates/log')->assertOk()->assertExactJson(['status' => 'idle', 'running' => false, 'html' => '']);

    file_put_contents($updates->logPath(), implode("\n", [
        '=== 2026-11-30T04:12:00+00:00 nightly',
        '$ composer update andreapollastri/larapilot',
        'the run of the night before',
        '--- current: nothing to install',
        '=== 2026-12-01T10:00:00+00:00 manual',
        '$ composer update andreapollastri/larapilot --with-dependencies',
        "\e[32m  - Upgrading\e[39m andreapollastri/larapilot <b>6.1.0</b>",
        "  \e[90m.\e[39m\e[90m.\e[39m \e[32;1mDONE\e[39;22m",
        '> @php artisan package:discover',
        '',
    ]));
    $updates->save(['status' => 'running', 'pid' => getmypid(), 'started_at' => now()->toIso8601String()]);

    $running = $this->getJson('/larapilot/updates/log')->assertOk()->assertJsonPath('status', 'running')->assertJsonPath('running', true)->json('html');

    // The colours of Composer are colours, what it wrote is text, and the run before is not told again.
    expect($running)->toStartWith('<div class="tl tl-head">=== 2026-12-01T10:00:00+00:00 manual</div>')
        ->and($running)->toContain('<div class="tl tl-cmd">$ composer update andreapollastri/larapilot --with-dependencies</div>')
        ->and($running)->toContain('<div class="tl"><span class="af-2">  - Upgrading</span> andreapollastri/larapilot &lt;b&gt;6.1.0&lt;/b&gt;</div>')
        ->and($running)->toContain('<span class="af-8">.</span><span class="af-8">.</span> <span class="af-2 a-b">DONE</span>')
        ->and($running)->toContain('<div class="tl tl-script">&gt; @php artisan package:discover</div>')
        ->and($running)->not->toContain('the run of the night before')
        ->and($running)->not->toContain("\e")
        ->and($running)->not->toContain('[90m');

    $this->get('/larapilot/updates')
        ->assertOk()
        ->assertSee('class="term is-running" data-term data-log-url="http://localhost/larapilot/updates/log"', false)
        ->assertSee('<span class="af-2">  - Upgrading</span>', false)
        ->assertDontSee('[32m', false)
        ->assertDontSee('<b>6.1.0</b>', false);

    // The run ends: the page is told, with how it ended.
    file_put_contents($updates->logPath(), "--- failed: composer update failed (exit 2): see the log. Nothing else changed.\n", FILE_APPEND);
    $updates->save(['status' => 'failed', 'pid' => null]);

    $ended = $this->getJson('/larapilot/updates/log')->assertOk()->assertJsonPath('status', 'failed')->assertJsonPath('running', false)->json('html');

    expect($ended)->toEndWith('<div class="tl tl-end tl-fail">--- failed: composer update failed (exit 2): see the log. Nothing else changed.</div>');
    $this->get('/larapilot/updates')->assertOk()->assertSee('class="term " data-term', false)->assertSee('term-state is-fail', false);

    // The log is an admin's, as the page is.
    dashboardUser('andrea');
    dashboardUser('dev', role: 'dev');
    sharedHost();
    signInDashboard('dev')->assertRedirect();

    $this->getJson('/larapilot/updates/log')->assertForbidden();
});
