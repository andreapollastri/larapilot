<?php

declare(strict_types=1);

namespace Larapilot\Support;

use Dotenv\Dotenv;

/**
 * What `.env` put in the environment of this process, and how to keep it
 * out of a command started from here.
 *
 * Laravel loads `.env` into the environment, and a process started from an
 * Artisan command inherits it. A test run started that way finds
 * `DB_DATABASE` already set, so the one `phpunit.xml` names is not used —
 * PHPUnit gives way to a variable that is there — and `RefreshDatabase`
 * empties the database the developer works on. Started without those
 * variables, the command reads `.env` itself, as it does in a terminal.
 */
final class DotenvVariables
{
    /** What makes a command run where it is: never taken away. */
    private const KEPT = ['PATH', 'HOME', 'USERPROFILE', 'APPDATA', 'LANG', 'TERM'];

    /**
     * The names `.env` sets.
     *
     * @return list<string>
     */
    public static function names(): array
    {
        preg_match_all('/^[ \t]*(?:export[ \t]+)?([A-Za-z_][A-Za-z0-9_.]*)[ \t]*=/m', self::contents(), $matches);

        return array_values(array_diff(array_unique($matches[1]), self::KEPT));
    }

    /**
     * The environment that takes them away from a Symfony process (`false`
     * unsets a variable). One the shell or the CI job set to another value
     * than `.env` is theirs, and stays: it stays in a terminal too.
     *
     * @return array<string, false>
     */
    public static function withheld(): array
    {
        $written = self::values();
        $withheld = [];

        foreach (self::names() as $name) {
            $now = self::current($name);

            if ($now === null || ! array_key_exists($name, $written) || $now === (string) $written[$name]) {
                $withheld[$name] = false;
            }
        }

        return $withheld;
    }

    /**
     * A variable the shell or the CI job set, not `.env` — or null.
     */
    public static function outside(string $name): ?string
    {
        $now = self::current($name);

        return $now !== null && ! array_key_exists($name, self::withheld()) ? $now : null;
    }

    /**
     * What a dotenv file sets, or an empty list when it cannot be read.
     *
     * @return array<string, string|null>
     */
    public static function values(?string $file = null): array
    {
        try {
            return Dotenv::parse(self::contents($file));
        } catch (\Throwable) {
            return [];
        }
    }

    private static function contents(?string $file = null): string
    {
        $file ??= app()->environmentFilePath();

        return is_file($file) && is_readable($file) ? (string) file_get_contents($file) : '';
    }

    private static function current(string $name): ?string
    {
        foreach ([$_ENV[$name] ?? null, $_SERVER[$name] ?? null, getenv($name)] as $value) {
            if (is_string($value)) {
                return $value;
            }
        }

        return null;
    }
}
