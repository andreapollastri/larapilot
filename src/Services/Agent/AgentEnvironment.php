<?php

declare(strict_types=1);

namespace Larapilot\Services\Agent;

use Symfony\Component\Process\PhpExecutableFinder;

/**
 * The environment an agent is started in from a web server.
 *
 * A web server hands down little — PHP-FPM clears the environment, a
 * service has a short PATH — and too much: the variables of `.env`, which
 * Laravel puts in the environment of the request. An agent started as it
 * is would not find its own sign-in (no home), nor `node` or `composer`
 * (no PATH), and the tests it runs would read the database of `.env`
 * instead of the one `phpunit.xml` names. So the agent is given a home and
 * the PATH of a developer's shell, and none of the variables of `.env`.
 */
class AgentEnvironment
{
    /**
     * The home of the user this process runs as — from the environment, else
     * from the system — or null when there is none.
     */
    public function home(): ?string
    {
        if (DIRECTORY_SEPARATOR === '\\') {
            $home = $this->inherited('USERPROFILE');
        } else {
            $home = $this->inherited('HOME');

            if ($home === null && function_exists('posix_getpwuid') && function_exists('posix_geteuid')) {
                $user = posix_getpwuid(posix_geteuid());
                $home = is_array($user) ? (string) $user['dir'] : null;
            }
        }

        return $home !== null && $home !== '' && is_dir($home) ? rtrim($home, '/\\') : null;
    }

    /**
     * The command line PHP: under FPM, `PHP_BINARY` is the FPM binary, which
     * runs no script.
     */
    public function php(): string
    {
        $found = (new PhpExecutableFinder)->find(false);

        return is_string($found) && $found !== '' ? $found : 'php';
    }

    /**
     * Where the installers of the agents, and of the Node they run on, put
     * their commands — the folders of them that are on this machine.
     *
     * @return list<string>
     */
    public function directories(): array
    {
        if (DIRECTORY_SEPARATOR === '\\') {
            $home = $this->home();
            $roaming = $this->inherited('APPDATA') ?? ($home !== null ? $home.'\\AppData\\Roaming' : null);
            $local = $this->inherited('LOCALAPPDATA') ?? ($home !== null ? $home.'\\AppData\\Local' : null);

            return array_values(array_filter([
                $home !== null ? $home.'\\.local\\bin' : null,
                $roaming !== null ? $roaming.'\\npm' : null,
                $local !== null ? $local.'\\Programs\\cursor-agent' : null,
            ], static fn (?string $directory): bool => $directory !== null && is_dir($directory)));
        }

        $home = $this->home();
        $candidates = [];

        if ($home !== null) {
            $candidates = [
                $home.'/.local/bin',
                $home.'/.claude/local',
                $home.'/.claude/bin',
                $home.'/bin',
                $home.'/.npm-global/bin',
                $home.'/.bun/bin',
                $home.'/.volta/bin',
                $home.'/.yarn/bin',
                $home.'/Library/pnpm',
                $home.'/.local/share/pnpm',
                $home.'/.cargo/bin',
                ...$this->newestFirst(glob($home.'/.nvm/versions/node/*/bin', GLOB_ONLYDIR) ?: []),
                $home.'/.local/share/fnm/aliases/default/bin',
                $home.'/Library/Application Support/fnm/aliases/default/bin',
                $home.'/Library/Application Support/Herd/bin',
                ...$this->newestFirst(glob($home.'/Library/Application Support/Herd/config/nvm/versions/node/*/bin', GLOB_ONLYDIR) ?: []),
            ];
        }

        return array_values(array_filter(
            [...$candidates, '/usr/local/bin', '/opt/homebrew/bin', '/usr/bin', '/bin', '/usr/sbin', '/sbin'],
            'is_dir'
        ));
    }

    /**
     * The PATH of a command started for an agent: the PHP of the project
     * first — so `php artisan` is the PHP the application runs on — then the
     * folder of the agent, the PATH this process was given, and the usual
     * places.
     */
    public function path(?string $binary = null): string
    {
        $php = $this->php();
        $separator = DIRECTORY_SEPARATOR === '\\' ? '\\' : '/';

        return implode(PATH_SEPARATOR, array_values(array_unique(array_filter([
            str_contains($php, $separator) ? dirname($php) : null,
            $binary !== null && str_contains($binary, $separator) ? dirname($binary) : null,
            ...explode(PATH_SEPARATOR, (string) $this->inherited('PATH')),
            ...$this->directories(),
        ], static fn (?string $directory): bool => $directory !== null && $directory !== ''))));
    }

    /**
     * What the runner — `php artisan larapilot:agent-run`, in the background —
     * is started with: a home and a PATH. It reads `.env` itself.
     *
     * @return array<string, string>
     */
    public function forRunner(): array
    {
        return $this->base(null);
    }

    /**
     * What an agent is started with: a home, a PATH, what its account asks
     * for (`$extra`: a value to set, `false` to take a variable away), and
     * none of the variables of `.env`.
     *
     * @param  array<string, string|false>  $extra
     * @return array<string, string|false>
     */
    public function forCli(?string $binary, array $extra = []): array
    {
        $environment = [];

        foreach ($this->dotenvKeys() as $name) {
            $environment[$name] = false;
        }

        return array_merge($environment, $this->base($binary), $extra);
    }

    /**
     * The names `.env` sets. Laravel puts them in the environment of the
     * process; a command the agent runs must read them from the file, as it
     * does in a terminal — the tests most of all, which `phpunit.xml` points
     * at another database only while the variable is not already set.
     *
     * @return list<string>
     */
    public function dotenvKeys(): array
    {
        $file = app()->environmentFilePath();

        if (! is_file($file) || ! is_readable($file)) {
            return [];
        }

        preg_match_all('/^[ \t]*(?:export[ \t]+)?([A-Za-z_][A-Za-z0-9_.]*)[ \t]*=/m', (string) file_get_contents($file), $matches);

        // The agent keeps what makes it run where it is.
        return array_values(array_diff(array_unique($matches[1]), ['PATH', 'HOME', 'USERPROFILE', 'APPDATA', 'LANG', 'TERM']));
    }

    /**
     * @return array<string, string>
     */
    protected function base(?string $binary): array
    {
        $environment = [];
        $home = $this->home();

        if ($home !== null) {
            $environment[DIRECTORY_SEPARATOR === '\\' ? 'USERPROFILE' : 'HOME'] = $home;
        }

        $environment['PATH'] = $this->path($binary);

        return $environment;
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
     * @param  list<string>  $directories  …/node/v22.4.0/bin
     * @return list<string>
     */
    protected function newestFirst(array $directories): array
    {
        usort($directories, static fn (string $a, string $b): int => version_compare(ltrim(basename(dirname($b)), 'v'), ltrim(basename(dirname($a)), 'v')));

        return $directories;
    }
}
