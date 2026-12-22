<?php

declare(strict_types=1);

namespace Larapilot\Services;

use Larapilot\Support\AtomicFile;

/**
 * What Claude Code needs to know about Larapilot before the first message:
 * a session-start hook that tells it where the work stands, and the
 * commands that only read, which it may run without asking each time.
 *
 * Both live in the project's `.claude/settings.json`, beside whatever is
 * there: only the lines Larapilot wrote are added, changed, or taken away.
 */
class ClaudeSetupService
{
    /**
     * Commands that change nothing with any option an agent may pass.
     * `quality` is left out: `--fix` rewrites files.
     */
    public const READS = [
        'next', 'context', 'spec-list', 'spec-show', 'spec-next', 'search', 'prd-show', 'prd-impact',
        'config-show', 'metrics', 'decision-check', 'validate-prd', 'validate-spec', 'validate-plan',
        'release-list', 'release-show', 'schedule-show', 'doctor',
    ];

    /** How a hook of ours is told from the project's own. */
    protected const MARK = 'larapilot:next --session-start';

    public function __construct(protected ConfigService $config) {}

    public function path(bool $local = false): string
    {
        return rtrim($this->config->projectRoot(), '/\\').'/.claude/settings'.($local ? '.local' : '').'.json';
    }

    /**
     * @return array{path: string, changed: bool, hook: bool, permissions: list<string>}
     */
    public function apply(bool $local = false, bool $hook = true, bool $permissions = true): array
    {
        $settings = $this->read($local);
        $before = $this->encode($settings);
        $this->strip($settings);
        $artisan = $this->config->artisanCommand();
        $rules = [];

        if ($hook) {
            $settings->hooks ??= new \stdClass;
            $settings->hooks->SessionStart = [
                ...array_values((array) ($settings->hooks->SessionStart ?? [])),
                (object) ['hooks' => [(object) [
                    'type' => 'command',
                    // A project that does not boot must not keep a session from opening.
                    'command' => 'cd "$CLAUDE_PROJECT_DIR" && '.$artisan.' '.self::MARK.' 2>/dev/null || true',
                    'timeout' => 20,
                ]]],
            ];
        }

        if ($permissions) {
            $rules = array_map(static fn (string $command): string => "Bash({$artisan} larapilot:{$command}:*)", self::READS);
            $settings->permissions ??= new \stdClass;
            $settings->permissions->allow = array_values(array_unique([...(array) ($settings->permissions->allow ?? []), ...$rules]));
        }

        return $this->write($settings, $before, $local) + ['hook' => $hook, 'permissions' => $rules];
    }

    /**
     * @return array{path: string, changed: bool}
     */
    public function remove(bool $local = false): array
    {
        $settings = $this->read($local);
        $before = $this->encode($settings);
        $this->strip($settings);

        return $this->write($settings, $before, $local);
    }

    /**
     * Take out what an earlier run added, under any Artisan command: a
     * project that moved to Sail does not keep both.
     */
    protected function strip(\stdClass $settings): void
    {
        if (isset($settings->hooks->SessionStart) && is_array($settings->hooks->SessionStart)) {
            $kept = [];

            foreach ($settings->hooks->SessionStart as $group) {
                if (! $group instanceof \stdClass || ! is_array($group->hooks ?? null)) {
                    $kept[] = $group;

                    continue;
                }

                $all = count($group->hooks);
                $group->hooks = array_values(array_filter(
                    $group->hooks,
                    static fn (mixed $entry): bool => ! str_contains((string) ($entry->command ?? ''), self::MARK)
                ));

                if ($group->hooks !== [] || $all === 0) {
                    $kept[] = $group;
                }
            }

            $settings->hooks->SessionStart = $kept;

            if ($kept === []) {
                unset($settings->hooks->SessionStart);
            }

            if (get_object_vars($settings->hooks) === []) {
                unset($settings->hooks);
            }
        }

        if (isset($settings->permissions->allow) && is_array($settings->permissions->allow)) {
            $ours = '/^Bash\(\S.* larapilot:(?:'.implode('|', array_map(static fn (string $command): string => preg_quote($command, '/'), self::READS)).'):\*\)$/';
            $settings->permissions->allow = array_values(array_filter(
                $settings->permissions->allow,
                static fn (mixed $rule): bool => ! is_string($rule) || preg_match($ours, $rule) !== 1
            ));

            if ($settings->permissions->allow === []) {
                unset($settings->permissions->allow);
            }

            if (get_object_vars($settings->permissions) === []) {
                unset($settings->permissions);
            }
        }
    }

    /**
     * Read as objects, so an empty `{}` of the project is written back as one.
     */
    protected function read(bool $local): \stdClass
    {
        $path = $this->path($local);

        if (! is_file($path) || trim((string) file_get_contents($path)) === '') {
            return new \stdClass;
        }

        $settings = json_decode((string) file_get_contents($path));

        if (! $settings instanceof \stdClass) {
            throw new \RuntimeException($this->config->relativePath($path).' is not valid JSON: fix it first, nothing was changed.');
        }

        return $settings;
    }

    protected function encode(\stdClass $settings): string
    {
        return json_encode($settings, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)."\n";
    }

    /**
     * @return array{path: string, changed: bool}
     */
    protected function write(\stdClass $settings, string $before, bool $local): array
    {
        $path = $this->path($local);
        $after = $this->encode($settings);

        if ($after !== $before) {
            AtomicFile::write($path, $after);
        }

        return ['path' => $this->config->relativePath($path), 'changed' => $after !== $before];
    }
}
