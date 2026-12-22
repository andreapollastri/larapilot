<?php

declare(strict_types=1);

namespace Larapilot\Services\Stack;

use Symfony\Component\Process\ExecutableFinder;

/**
 * What serves the application on the machine of a developer: Sail, Herd,
 * Yerd, Lerd, DDEV, Lando, Valet.
 *
 * Two questions, kept apart. *Which one runs this very process* is read from
 * what the process was given — the PHP it runs on, the variables a container
 * sets — and is a fact. *Which ones the project is set up for* is read from
 * the files the team commits, and may name one this machine has not got.
 */
class LocalEnvironment
{
    public const NAMES = [
        'sail' => 'Laravel Sail',
        'herd' => 'Laravel Herd',
        'yerd' => 'Yerd',
        'lerd' => 'Lerd',
        'ddev' => 'DDEV',
        'lando' => 'Lando',
        'valet' => 'Laravel Valet',
    ];

    /**
     * The file each one keeps in a project.
     */
    public const FILES = [
        'herd' => 'herd.yml',
        'yerd' => '.yerd.toml',
        'lerd' => '.lerd.yaml',
        'ddev' => '.ddev/config.yaml',
        'lando' => '.lando.yml',
        'valet' => '.valetrc',
    ];

    /**
     * Those with the project mounted at another path than on the host: what
     * a command says of a file is of no use to an agent out there.
     */
    private const CONTAINERS = ['sail', 'ddev', 'lando'];

    /**
     * The environment this process runs in, or null when nothing says.
     */
    public function running(): ?string
    {
        return match (true) {
            $this->variable('LARAVEL_SAIL') === '1' => 'sail',
            $this->variable('IS_DDEV_PROJECT') === 'true' => 'ddev',
            strtoupper((string) $this->variable('LANDO')) === 'ON' => 'lando',
            $this->variable('LERD_SITE') !== null => 'lerd',
            default => $this->byPhp($this->php()),
        };
    }

    /**
     * Whose PHP a binary is: the native ones keep their own under a folder
     * of theirs.
     */
    public function byPhp(string $binary): ?string
    {
        $path = str_replace('\\', '/', $binary);

        return match (true) {
            str_contains($path, '/io.yerd.Yerd/'), str_contains($path, '/share/yerd/') => 'yerd',
            str_contains($path, '/share/lerd/') => 'lerd',
            str_contains($path, '/Application Support/Herd/'), str_contains($path, '/.config/herd/') => 'herd',
            default => null,
        };
    }

    /**
     * The environments the files of the project are for.
     *
     * @return list<string>
     */
    public function configured(string $root): array
    {
        $found = [];

        foreach (self::FILES as $key => $file) {
            if (is_file($root.'/'.$file)) {
                $found[] = $key;
            }
        }

        foreach (['docker-compose.yml', 'docker-compose.yaml', 'compose.yml', 'compose.yaml'] as $file) {
            if (is_file($root.'/'.$file)) {
                if (str_contains((string) file_get_contents($root.'/'.$file), 'laravel/sail')) {
                    array_unshift($found, 'sail');
                }

                break;
            }
        }

        return $found;
    }

    public function container(?string $key): bool
    {
        return in_array($key, self::CONTAINERS, true);
    }

    /**
     * What to put before a PHP script so that it runs where the application
     * does, or null when `php` alone is right.
     *
     * Inside a container the answer is for the agent on the host. With Yerd
     * a bare `php` is the default version of the machine and not the one of
     * the site, so a project that commits a `.yerd.toml` goes through
     * `yerd exec`. The `php` of Lerd, Herd, and Valet already follows the
     * project.
     */
    public function phpCommand(string $root): ?string
    {
        return match ($this->running()) {
            'ddev' => 'ddev exec php',
            'lando' => 'lando php',
            'yerd' => is_file($root.'/'.self::FILES['yerd']) && $this->has('yerd') ? 'yerd exec php' : null,
            default => null,
        };
    }

    /**
     * Where the native ones put their commands — for a web server or a
     * daemon, whose PATH is shorter than the one of a terminal.
     *
     * @return list<string>
     */
    public static function binaries(string $home): array
    {
        return [
            $home.'/Library/Application Support/Herd/bin',
            $home.'/Library/Application Support/io.yerd.Yerd/bin',
            $home.'/.local/share/yerd/bin',
            $home.'/.local/share/lerd/bin',
        ];
    }

    /**
     * @return array{running: string|null, name: string|null, configured: list<string>, container: bool}
     */
    public function describe(string $root): array
    {
        $running = $this->running();

        return [
            'running' => $running,
            'name' => $running === null ? null : self::NAMES[$running],
            'configured' => array_map(static fn (string $key): string => self::NAMES[$key], $this->configured($root)),
            'container' => $this->container($running),
        ];
    }

    protected function php(): string
    {
        return PHP_BINARY;
    }

    protected function has(string $command): bool
    {
        return (new ExecutableFinder)->find($command) !== null;
    }

    protected function variable(string $name): ?string
    {
        $value = getenv($name);

        return is_string($value) && trim($value) !== '' ? trim($value) : null;
    }
}
