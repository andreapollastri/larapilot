<?php

declare(strict_types=1);

namespace Larapilot\Services;

use Larapilot\Support\DotenvVariables;

/**
 * Whether the tests have a database of their own.
 *
 * A test that uses `RefreshDatabase` empties the database it is given. Run
 * by hand that is a known risk; run by an agent, story after story, it is a
 * matter of time. So before Larapilot starts a test run it reads what the
 * run would use — `phpunit.xml`, `.env.testing`, the environment — and
 * compares it with the database of `.env`.
 */
class TestDatabaseService
{
    /** The variables that say which database it is. */
    protected const VARIABLES = ['DB_CONNECTION', 'DB_HOST', 'DB_PORT', 'DB_DATABASE', 'DB_URL', 'DATABASE_URL'];

    /** What empties a database: the traits of Laravel, and the commands. */
    protected const RESETS = '/\b(RefreshDatabase|LazilyRefreshDatabase|DatabaseMigrations|DatabaseTruncation)\b|\b(migrate:fresh|migrate:refresh|migrate:reset|db:wipe)\b/';

    /**
     * @return array{
     *     isolated: bool,
     *     by: string|null,
     *     problem: string|null,
     *     fix: string|null,
     *     database: string|null,
     *     resets: list<string>
     * }
     */
    public function inspect(): array
    {
        $env = DotenvVariables::values();
        $development = $this->of($env);
        $resets = $this->resetting();
        $name = $this->name($development);

        // A cached configuration is the one of `.env`: Laravel reads neither
        // `.env.testing` nor what `phpunit.xml` sets.
        if (is_file(app()->getCachedConfigPath())) {
            return [
                'isolated' => false,
                'by' => null,
                'problem' => 'The configuration is cached, so the tests ignore phpunit.xml and .env.testing',
                'fix' => 'Run php artisan config:clear.',
                'database' => $name,
                'resets' => $resets,
            ];
        }

        $file = $this->phpunitFile();
        $phpunit = $file === null ? [] : $this->phpunitVariables($file);
        $testing = base_path('.env.testing');
        $sources = [];

        // What the shell or the CI job sets wins over a dotenv file, and over
        // `phpunit.xml` unless it says force="true".
        foreach (self::VARIABLES as $variable) {
            $outside = DotenvVariables::outside($variable);

            if ($outside !== null) {
                $sources['the environment'][$variable] = $outside;
            }
        }

        $applied = is_file($testing) ? $this->of(DotenvVariables::values($testing)) : $development;
        $by = is_file($testing) ? '.env.testing' : null;

        foreach ($phpunit as $variable => [$value, $force]) {
            if ($force || ! isset($sources['the environment'][$variable])) {
                $applied[$variable] = $value;
                $by = basename((string) $file);
            }
        }

        foreach ($sources['the environment'] ?? [] as $variable => $value) {
            if (! ($phpunit[$variable][1] ?? false)) {
                $applied[$variable] = $value;
                $by = 'the environment';
            }
        }

        $isolated = $this->inMemory($applied) || $this->key($applied) !== $this->key($development);

        return [
            'isolated' => $isolated,
            'by' => $isolated ? $by : null,
            'problem' => $isolated ? null : ($by === null
                ? 'Nothing gives the tests a database of their own: '.($file === null ? 'there is no phpunit.xml' : basename($file).' names none').', and there is no .env.testing'
                : "The database {$by} names for the tests is the one of .env"),
            'fix' => $isolated ? null : ($this->url($development) !== '' ? 'Add <env name="DB_URL" value=""/>, <env name="DB_CONNECTION" value="sqlite"/>, and' : 'Add <env name="DB_CONNECTION" value="sqlite"/> and')
                .' <env name="DB_DATABASE" value=":memory:"/> to the <php> section of '
                .($file === null ? 'phpunit.xml' : basename($file)).', or name a database for tests only.',
            'database' => $name,
            'resets' => $resets,
        ];
    }

    /**
     * Why the tests must not be started, or null when they may: they empty
     * their database, and it is the one the developer works on.
     *
     * @return array{message: string, hint: string, database: string|null, resets: list<string>}|null
     */
    public function danger(): ?array
    {
        $found = $this->inspect();

        if ($found['isolated'] || $found['resets'] === []) {
            return null;
        }

        return [
            'message' => 'The tests would empty the development database'.($found['database'] !== null ? ' ('.$found['database'].')' : '')
                .': '.$found['resets'][0].(count($found['resets']) > 1 ? ' and '.(count($found['resets']) - 1).' more' : '').' reset the database they run on. '.$found['problem'].'.',
            'hint' => (string) $found['fix'],
            'database' => $found['database'],
            'resets' => array_slice($found['resets'], 0, 5),
        ];
    }

    /**
     * The files under `tests/` that empty the database, comments and unused
     * examples left out: Laravel ships the trait commented out.
     *
     * @return list<string>
     */
    public function resetting(): array
    {
        $root = base_path('tests');

        if (! is_dir($root)) {
            return [];
        }

        $found = [];
        $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($root, \FilesystemIterator::SKIP_DOTS));

        foreach ($files as $file) {
            if (! $file instanceof \SplFileInfo || $file->getExtension() !== 'php') {
                continue;
            }

            $source = (string) file_get_contents($file->getPathname());

            // Most files name none of them: only the others are tokenized.
            if (preg_match(self::RESETS, $source) !== 1) {
                continue;
            }

            if (preg_match(self::RESETS, $this->used($source)) === 1) {
                $found[] = ltrim(str_replace('\\', '/', substr($file->getPathname(), strlen(base_path()))), '/');
            }
        }

        sort($found);

        return $found;
    }

    /**
     * The code without its comments and without its imports.
     */
    protected function used(string $source): string
    {
        $code = '';

        foreach (\PhpToken::tokenize($source) as $token) {
            $code .= $token->is([T_COMMENT, T_DOC_COMMENT]) ? ' ' : $token->text;
        }

        return (string) preg_replace('/^\s*use\s+\\\\?\w+(?:\\\\\w+)+(?:\s+as\s+\w+)?\s*;/m', '', $code);
    }

    protected function phpunitFile(): ?string
    {
        foreach (['phpunit.xml', 'phpunit.dist.xml', 'phpunit.xml.dist'] as $file) {
            if (is_file(base_path($file))) {
                return base_path($file);
            }
        }

        return null;
    }

    /**
     * What the `<php>` section sets: variable → value, and whether it wins
     * over one that is already there.
     *
     * @return array<string, array{0: string, 1: bool}>
     */
    protected function phpunitVariables(string $file): array
    {
        $previous = libxml_use_internal_errors(true);
        $document = simplexml_load_string((string) file_get_contents($file));
        libxml_use_internal_errors($previous);

        if ($document === false) {
            return [];
        }

        $variables = [];

        foreach ([...($document->xpath('//php/env') ?: []), ...($document->xpath('//php/server') ?: [])] as $node) {
            $name = (string) $node['name'];

            if (in_array($name, self::VARIABLES, true)) {
                $variables[$name] = [(string) $node['value'], (string) $node['force'] === 'true'];
            }
        }

        return $variables;
    }

    /**
     * @param  array<string, string|null>  $values
     * @return array<string, string>
     */
    protected function of(array $values): array
    {
        return array_filter(
            array_intersect_key($values, array_flip(self::VARIABLES)),
            static fn (?string $value): bool => $value !== null && $value !== ''
        );
    }

    /**
     * @param  array<string, string>  $variables
     */
    protected function inMemory(array $variables): bool
    {
        return ($variables['DB_DATABASE'] ?? '') === ':memory:' && $this->url($variables) === '';
    }

    /**
     * The address of the database in one variable. `DATABASE_URL` is what
     * Laravel 10 called it: it counts when the configuration still reads it.
     *
     * @param  array<string, string>  $variables
     */
    protected function url(array $variables): string
    {
        $legacy = is_file(config_path('database.php'))
            && str_contains((string) file_get_contents(config_path('database.php')), "'DATABASE_URL'");

        return $variables['DB_URL'] ?? ($legacy ? $variables['DATABASE_URL'] ?? '' : '');
    }

    /**
     * What tells one database from another. An address in `DB_URL` wins over
     * every other variable, `:memory:` too. On SQLite there is no server, and
     * no name means the file Laravel ships with.
     *
     * @param  array<string, string>  $variables
     * @return array<string, string>
     */
    protected function key(array $variables): array
    {
        if ($this->url($variables) !== '') {
            return ['DB_URL' => $this->url($variables)];
        }

        unset($variables['DB_URL'], $variables['DATABASE_URL']);
        $variables += ['DB_CONNECTION' => (string) config('database.default')];

        if ($variables['DB_CONNECTION'] === 'sqlite') {
            $variables += ['DB_DATABASE' => database_path('database.sqlite')];
            unset($variables['DB_HOST'], $variables['DB_PORT']);
        }

        $variables = array_filter($variables, static fn (string $value): bool => $value !== '');
        ksort($variables);

        return $variables;
    }

    /**
     * How the database of `.env` is called in a message: never its address
     * when it carries a password.
     *
     * @param  array<string, string>  $variables
     */
    protected function name(array $variables): ?string
    {
        $key = $this->key($variables);
        $name = $key['DB_DATABASE'] ?? null;

        if ($name === null) {
            return isset($key['DB_URL']) ? 'the one of DB_URL' : null;
        }

        return ltrim(str_replace(base_path(), '', $name), '/\\');
    }
}
