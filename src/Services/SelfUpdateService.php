<?php

declare(strict_types=1);

namespace Larapilot\Services;

use Composer\Semver\Semver;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Http;
use Larapilot\LarapilotServiceProvider;
use Larapilot\Services\Stack\LocalEnvironment;
use Symfony\Component\Process\PhpExecutableFinder;
use Symfony\Component\Process\Process;

/**
 * Larapilot keeps itself current, the way Studio does: a check against
 * Packagist, an update within the version constraint of composer.json —
 * nightly when it is turned on, or now from the dashboard or the CLI — and
 * a forced update that reinstalls and refreshes even when nothing is newer.
 * A new major is announced, never installed by itself.
 *
 * The state lives on this machine (`.larapilot/self-update.json`, with its
 * log beside it), out of Git: each developer's checkout updates on its own,
 * and the lock file it changes is theirs to commit. Nothing runs in
 * production, where the package is a development tool.
 */
class SelfUpdateService
{
    public const PACKAGE = 'andreapollastri/larapilot';

    public function __construct(protected ConfigService $config) {}

    public function statePath(): string
    {
        return $this->config->absolutePath('.larapilot/self-update.json');
    }

    public function logPath(): string
    {
        return $this->config->absolutePath('.larapilot/self-update.log');
    }

    /**
     * @return array<string, mixed>
     */
    public function state(): array
    {
        $defaults = [
            'auto' => false,
            'status' => 'idle',
            'current' => $this->current(),
            'latest' => null,
            'target' => null,
            'major' => null,
            'update_available' => false,
            'checked_at' => null,
            'check_error' => null,
            'started_at' => null,
            'finished_at' => null,
            'previous' => null,
            'message' => null,
            'forced' => false,
            'trigger' => null,
            'lock_changed' => false,
        ];

        $path = $this->statePath();
        $saved = is_file($path) ? json_decode((string) file_get_contents($path), true) : null;
        $state = array_replace($defaults, is_array($saved) ? $saved : []);
        $state['current'] = $this->current();

        // A run whose process is gone — or that never started — is not running any more.
        $started = is_string($state['started_at']) ? (int) strtotime($state['started_at']) : 0;
        $stalled = ($state['pid'] ?? null) === null && $started < time() - 120;
        // Where the system cannot say whether a process lives (Windows, no
        // posix), a run is given the time its two commands may take.
        $gone = is_int($state['pid'] ?? null) && ! ($this->alive($state['pid']) ?? $started > time() - 1900);

        if ($state['status'] === 'running' && ($gone || $stalled)) {
            $state['status'] = 'failed';
            $state['message'] = 'The update stopped before it finished: see the log.';
        }

        return $state;
    }

    /**
     * @param  array<string, mixed>  $changes
     * @return array<string, mixed>
     */
    public function save(array $changes): array
    {
        $state = array_replace($this->state(), $changes);
        $path = $this->statePath();

        if (! is_dir(dirname($path))) {
            mkdir(dirname($path), 0755, true);
        }

        file_put_contents($path, json_encode($state, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)."\n");
        $this->config->ensureGitignored('/.larapilot/self-update.*', 'Larapilot self-update state and log — per machine, never commit');

        return $state;
    }

    public function automatic(): bool
    {
        return ($this->state()['auto'] ?? false) === true;
    }

    /**
     * @return array<string, mixed>
     */
    public function setAutomatic(bool $on): array
    {
        return $this->save(['auto' => $on]);
    }

    public function production(): bool
    {
        return app()->environment('production');
    }

    /**
     * The installed version, read fresh from Composer's record (the class
     * constant of a process that just updated still names the old one).
     */
    public function current(): string
    {
        $installed = $this->config->absolutePath('vendor/composer/installed.json');

        if (is_file($installed)) {
            $data = json_decode((string) file_get_contents($installed), true);
            $packages = is_array($data) ? ($data['packages'] ?? $data) : [];

            foreach (is_array($packages) ? $packages : [] as $package) {
                if (is_array($package) && ($package['name'] ?? null) === self::PACKAGE) {
                    $version = ltrim((string) ($package['version'] ?? ''), 'v');

                    if (preg_match('/^\d+\.\d+\.\d+$/', $version) === 1) {
                        return $version;
                    }
                }
            }
        }

        return LarapilotServiceProvider::VERSION;
    }

    /**
     * The constraint composer.json puts on the package, or null.
     */
    public function constraint(): ?string
    {
        $path = $this->config->absolutePath('composer.json');
        $composer = is_file($path) ? json_decode((string) file_get_contents($path), true) : null;

        foreach (['require', 'require-dev'] as $section) {
            $constraint = $composer[$section][self::PACKAGE] ?? null;

            if (is_string($constraint) && $constraint !== '') {
                return $constraint;
            }
        }

        return null;
    }

    /**
     * Stable releases on Packagist, newest first.
     *
     * @return list<string>
     */
    public function releases(): array
    {
        $response = Http::timeout(10)->acceptJson()->get('https://repo.packagist.org/p2/'.self::PACKAGE.'.json');

        if (! $response->successful()) {
            throw new \RuntimeException('Packagist answered HTTP '.$response->status().'.');
        }

        $versions = [];

        foreach ((array) $response->json('packages.'.self::PACKAGE, []) as $release) {
            $version = ltrim((string) ($release['version'] ?? ''), 'v');

            if (preg_match('/^\d+\.\d+\.\d+$/', $version) === 1) {
                $versions[] = $version;
            }
        }

        $versions = array_values(array_unique($versions));
        usort($versions, static fn (string $a, string $b): int => version_compare($b, $a));

        return $versions;
    }

    /**
     * Ask Packagist what is newer: the release the constraint lets in, and
     * a newer major, which is only announced.
     *
     * @return array<string, mixed>
     */
    public function check(): array
    {
        $current = $this->current();
        $constraint = $this->constraint();

        try {
            $releases = $this->releases();
        } catch (\Throwable $exception) {
            return $this->save([
                'checked_at' => now()->toIso8601String(),
                'check_error' => 'Packagist could not be reached: '.$exception->getMessage(),
            ]);
        }

        $newer = array_values(array_filter($releases, static fn (string $version): bool => version_compare($version, $current, '>')));
        $allowed = array_values(array_filter($newer, fn (string $version): bool => $this->allows($version, $constraint, $current)));
        // A newer major the constraint keeps out: announced, never installed by itself.
        $major = array_values(array_filter($newer, fn (string $version): bool => (int) $version > (int) $current && ! $this->allows($version, $constraint, $current)));

        return $this->save([
            'checked_at' => now()->toIso8601String(),
            'check_error' => null,
            'constraint' => $constraint,
            'latest' => $releases[0] ?? null,
            'target' => $allowed[0] ?? null,
            'update_available' => $allowed !== [],
            'major' => $major[0] ?? null,
        ]);
    }

    /**
     * Whether composer.json lets this version in: Composer's own semver
     * when it is installed, else the major the project is on.
     */
    public function allows(string $version, ?string $constraint, string $current): bool
    {
        if ($constraint !== null && class_exists(Semver::class)) {
            try {
                return Semver::satisfies($version, $constraint);
            } catch (\Throwable) {
                // an unreadable constraint falls back to the major
            }
        }

        return (int) $version === (int) $current;
    }

    /**
     * Update now: `composer update` of the package within its constraint,
     * then `larapilot:update` in a new process (this one still holds the
     * old code). Forced, it runs even when nothing is newer — a reinstall
     * and a refresh of the runtime, the skills, and Boost.
     *
     * @return array<string, mixed>
     */
    public function apply(bool $force = false, bool $nightly = false): array
    {
        if ($this->production()) {
            return $this->save(['status' => 'skipped', 'message' => 'Larapilot does not update itself in production: update it in development and deploy the lock file.']);
        }

        $running = $this->state();

        if ($running['status'] === 'running' && is_int($running['pid'] ?? null) && $running['pid'] !== getmypid()) {
            return $running;
        }

        if ($nightly && ! $this->automatic()) {
            return $this->save(['status' => 'skipped', 'message' => 'Automatic updates are off.']);
        }

        $checked = $this->check();

        if (! $force && $checked['check_error'] !== null) {
            return $this->save(['status' => 'failed', 'message' => $checked['check_error'], 'finished_at' => now()->toIso8601String()]);
        }

        if (! $force && ! $checked['update_available']) {
            return $this->save([
                'status' => 'current',
                'message' => 'Larapilot '.$checked['current'].' is the newest release '.($checked['constraint'] ? 'that '.$checked['constraint'].' allows' : 'of this major').'.'
                    .($checked['major'] ? ' Larapilot '.$checked['major'].' is out: a new major is installed by hand, after reading its upgrade notes.' : ''),
                'finished_at' => now()->toIso8601String(),
            ]);
        }

        if ($nightly && $this->lockDirty()) {
            return $this->save(['status' => 'skipped', 'message' => 'composer.json or composer.lock has changes not committed yet: the nightly update waits for a clean lock file.']);
        }

        $previous = $this->current();
        $lockBefore = $this->lockHash();

        $this->save([
            'status' => 'running',
            'pid' => getmypid(),
            'started_at' => now()->toIso8601String(),
            'finished_at' => null,
            'previous' => $previous,
            'forced' => $force,
            'trigger' => $nightly ? 'nightly' : 'manual',
            'message' => null,
        ]);

        $this->log("\n=== ".now()->toIso8601String().' · '.($nightly ? 'nightly' : 'manual').($force ? ' · forced' : '')." · from {$previous}\n");

        $composer = $this->run($this->composer().' update '.escapeshellarg(self::PACKAGE).' --with-dependencies --no-interaction --no-progress');

        if ($composer !== 0) {
            // 127 is the shell's "command not found": a web server has a
            // shorter PATH than the shell Composer was installed from.
            return $this->finish('failed', $composer === 127
                ? 'Composer was not found from here: set LARAPILOT_COMPOSER to its full path in .env (the path `which composer` prints). Nothing changed.'
                : 'composer update failed (exit '.$composer.'): see the log. Nothing else changed.', $lockBefore);
        }

        $refresh = $this->run(trim((string) config('larapilot.self_update.refresh', '')) ?: escapeshellarg($this->php()).' artisan larapilot:update --no-interaction');

        if ($refresh !== 0) {
            return $this->finish('failed', 'The package is updated, and larapilot:update failed (exit '.$refresh.'): run it by hand.', $lockBefore);
        }

        $now = $this->current();

        return $this->finish(
            'done',
            $now === $previous ? "Larapilot {$now} reinstalled; runtime, skills, and Boost refreshed." : "Larapilot {$previous} → {$now}; runtime, skills, and Boost refreshed.",
            $lockBefore
        );
    }

    /**
     * Start an update in its own process, so the page that asked for it
     * answers at once and follows it.
     */
    public function startInBackground(bool $force = false): void
    {
        // The command line PHP: under FPM, `PHP_BINARY` is the FPM binary,
        // which runs no script.
        $command = escapeshellarg($this->php()).' artisan larapilot:self-update apply'.($force ? ' --force' : '');
        $log = escapeshellarg($this->logPath());

        $this->save(['status' => 'running', 'pid' => null, 'started_at' => now()->toIso8601String(), 'finished_at' => null, 'message' => 'Starting…', 'forced' => $force, 'trigger' => 'manual']);

        $detached = DIRECTORY_SEPARATOR === '\\'
            ? 'start /B "" '.$command.' >> '.$log.' 2>&1'
            : 'nohup '.$command.' >> '.$log.' 2>&1 &';

        Process::fromShellCommandline($detached, base_path(), $this->environment())->run();
    }

    protected function php(): string
    {
        $found = (new PhpExecutableFinder)->find(false);

        return is_string($found) && $found !== '' ? $found : 'php';
    }

    /**
     * The Composer to call: the one the project names, a `composer.phar` at
     * its root, else the `composer` of the PATH.
     */
    protected function composer(): string
    {
        $named = trim((string) config('larapilot.self_update.composer', ''));

        if ($named !== '' && $named !== 'composer') {
            return $named;
        }

        return is_file(base_path('composer.phar')) ? escapeshellarg($this->php()).' composer.phar' : 'composer';
    }

    /**
     * What the commands of an update need from the environment, and a web
     * server does not hand down. PHP-FPM clears it: Composer does not run
     * without a home, and finds neither itself nor the PHP of the project
     * on the PATH a service is given.
     *
     * @return array<string, string>
     */
    protected function environment(): array
    {
        $windows = DIRECTORY_SEPARATOR === '\\';
        $environment = ['COMPOSER_NO_INTERACTION' => '1'];
        $home = $this->home();

        if ($home !== null) {
            $environment[$windows ? 'APPDATA' : 'HOME'] = $home;
        } elseif ($this->inherited('COMPOSER_HOME') === null) {
            // A user with no home (a service account): Composer still needs
            // a place for its cache and its configuration.
            $environment['COMPOSER_HOME'] = sys_get_temp_dir().DIRECTORY_SEPARATOR.'larapilot-composer';
        }

        if ($windows) {
            return $environment;
        }

        // The PHP of the project first — `composer` starts with `env php`,
        // and another version would resolve other packages — then where
        // Composer and git usually are.
        $php = $this->php();
        $usual = ['/usr/local/bin', '/opt/homebrew/bin', '/usr/bin', '/bin'];

        if ($home !== null) {
            $usual = [...$usual, ...LocalEnvironment::binaries($home)];
        }

        $environment['PATH'] = implode(PATH_SEPARATOR, array_values(array_unique([
            ...(str_contains($php, '/') ? [dirname($php)] : []),
            ...array_filter(explode(PATH_SEPARATOR, (string) $this->inherited('PATH'))),
            ...array_filter($usual, 'is_dir'),
        ])));

        return $environment;
    }

    /**
     * The home of the user this process runs as — from the environment, else
     * from the system — or null when there is none to write in. On Windows,
     * the folder Composer keeps its own under (`APPDATA`).
     */
    protected function home(): ?string
    {
        if (DIRECTORY_SEPARATOR === '\\') {
            $profile = $this->inherited('USERPROFILE');
            $home = $this->inherited('APPDATA') ?? ($profile !== null ? $profile.'\\AppData\\Roaming' : null);
        } else {
            $home = $this->inherited('HOME');

            if ($home === null && function_exists('posix_getpwuid') && function_exists('posix_geteuid')) {
                $user = posix_getpwuid(posix_geteuid());
                $home = is_array($user) ? (string) $user['dir'] : null;
            }
        }

        return $home !== null && $home !== '' && is_dir($home) ? $home : null;
    }

    /**
     * A variable of the environment this process was given, or null.
     */
    protected function inherited(string $name): ?string
    {
        foreach ([getenv($name), $_SERVER[$name] ?? null, $_ENV[$name] ?? null] as $value) {
            if (is_string($value) && $value !== '') {
                return $value;
            }
        }

        return null;
    }

    /**
     * The nightly run, between 04:00 and 04:59 — the minute fixed per
     * project, so a team's checkouts do not all ask Packagist at once.
     */
    public function schedule(Schedule $schedule): void
    {
        if ($this->production() || ! $this->automatic()) {
            return;
        }

        $schedule->command('larapilot:self-update apply --nightly')
            ->dailyAt($this->nightlyTime())
            ->withoutOverlapping(120);
    }

    public function nightlyTime(): string
    {
        return sprintf('04:%02d', crc32($this->config->projectRoot()) % 60);
    }

    /**
     * What the last run wrote, from the line that opens it (`=== …`) to the
     * end of the log — its last lines when it wrote more than a page shows.
     */
    public function lastRunLog(int $lines = 600): string
    {
        $path = $this->logPath();

        if (! is_file($path)) {
            return '';
        }

        $all = preg_split('/\R/', rtrim((string) file_get_contents($path))) ?: [];

        for ($index = count($all) - 1; $index >= 0; $index--) {
            if (str_starts_with($all[$index], '=== ')) {
                $all = array_slice($all, $index);

                break;
            }
        }

        return implode("\n", array_slice($all, -$lines));
    }

    /**
     * @return array<string, mixed>
     */
    protected function finish(string $status, string $message, ?string $lockBefore): array
    {
        $this->log("--- {$status}: {$message}\n");

        return $this->save([
            'status' => $status,
            'pid' => null,
            'message' => $message,
            'finished_at' => now()->toIso8601String(),
            'lock_changed' => $lockBefore !== $this->lockHash(),
        ]);
    }

    protected function run(string $command): int
    {
        $this->log('$ '.$command."\n");

        $process = Process::fromShellCommandline($command, base_path(), $this->environment(), null, 900);
        $process->run(function (string $type, string $buffer): void {
            $this->log($buffer);
        });

        return (int) $process->getExitCode();
    }

    protected function log(string $text): void
    {
        $path = $this->logPath();

        if (! is_dir(dirname($path))) {
            mkdir(dirname($path), 0755, true);
        }

        file_put_contents($path, $text, FILE_APPEND);
    }

    protected function lockHash(): ?string
    {
        $lock = $this->config->absolutePath('composer.lock');

        return is_file($lock) ? sha1_file($lock) ?: null : null;
    }

    protected function lockDirty(): bool
    {
        $process = new Process(['git', 'status', '--porcelain', '--', 'composer.json', 'composer.lock'], base_path());
        $process->run();

        return $process->isSuccessful() && trim($process->getOutput()) !== '';
    }

    /**
     * Whether a process still runs; null where this system cannot say.
     */
    protected function alive(int $pid): ?bool
    {
        if ($pid === getmypid()) {
            return true;
        }

        if (function_exists('posix_kill')) {
            return @posix_kill($pid, 0);
        }

        return is_dir('/proc') ? is_dir("/proc/{$pid}") : null;
    }
}
