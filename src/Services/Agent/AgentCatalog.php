<?php

declare(strict_types=1);

namespace Larapilot\Services\Agent;

/**
 * The coding agents the chat of the dashboard can drive, and what each one
 * is on this side: the command to look for, how it is installed and signed
 * in, the variable its API key travels in, and the modes it can work in.
 *
 * Larapilot installs none of them. A mode is the agent's own — Claude Code's
 * permission mode, Cursor's `--mode`, Codex's sandbox — under one name here.
 */
final class AgentCatalog
{
    public const CLAUDE = 'claude';

    public const CURSOR = 'cursor';

    public const CODEX = 'codex';

    /** The plan the CLI is signed in to on this machine. */
    public const AUTH_SUBSCRIPTION = 'subscription';

    /** An API key of the person, kept encrypted on this machine. */
    public const AUTH_API_KEY = 'api_key';

    /**
     * @return array<string, array{
     *     key: string,
     *     label: string,
     *     short: string,
     *     vendor: string,
     *     binaries: list<string>,
     *     install: string,
     *     docs: string,
     *     login: string,
     *     plan: string,
     *     key_env: string,
     *     key_hint: string,
     *     key_url: string,
     *     asks: bool,
     *     steers: bool,
     *     rewinds: bool,
     *     modes: list<array{id: string, label: string, hint: string, acts: bool, danger?: bool}>,
     *     default_mode: string,
     *     efforts: list<string>,
     *     models: list<array{id: string, label: string}>
     * }>
     */
    public static function all(): array
    {
        return [
            self::CLAUDE => [
                'key' => self::CLAUDE,
                'label' => 'Claude Code',
                'short' => 'Claude',
                'vendor' => 'Anthropic',
                'binaries' => ['claude'],
                'install' => 'curl -fsSL https://claude.ai/install.sh | bash',
                'docs' => 'https://code.claude.com/docs/en/setup',
                'login' => 'claude auth login',
                'plan' => 'Claude Pro, Max, Team, or Enterprise',
                'key_env' => 'ANTHROPIC_API_KEY',
                'key_hint' => 'sk-ant-…',
                'key_url' => 'https://console.anthropic.com/settings/keys',
                'asks' => true,
                // It reads a message at the next step of the turn that runs, and keeps the files as they were before each.
                'steers' => true,
                'rewinds' => true,
                'modes' => [
                    ['id' => 'default', 'label' => 'Ask first', 'hint' => 'Asks here before it edits a file or runs a command.', 'acts' => true],
                    ['id' => 'acceptEdits', 'label' => 'Accept edits', 'hint' => 'Edits files without asking; still asks before most commands.', 'acts' => true],
                    ['id' => 'plan', 'label' => 'Plan', 'hint' => 'Reads and plans; changes nothing.', 'acts' => false],
                    ['id' => 'auto', 'label' => 'Auto', 'hint' => 'Claude Code decides what is safe to run by itself, on the plans and models that offer it.', 'acts' => true],
                    ['id' => 'bypassPermissions', 'label' => 'Bypass permissions', 'hint' => 'Runs everything without asking. Only on a machine you can afford to break.', 'acts' => true, 'danger' => true],
                ],
                'default_mode' => 'default',
                'efforts' => ['low', 'medium', 'high', 'xhigh', 'max'],
                'models' => [
                    ['id' => '', 'label' => 'Default'],
                    ['id' => 'opus', 'label' => 'Opus'],
                    ['id' => 'sonnet', 'label' => 'Sonnet'],
                    ['id' => 'haiku', 'label' => 'Haiku'],
                ],
            ],
            self::CURSOR => [
                'key' => self::CURSOR,
                'label' => 'Cursor',
                'short' => 'Cursor',
                'vendor' => 'Anysphere',
                'binaries' => ['cursor-agent', 'agent'],
                'install' => 'curl https://cursor.com/install -fsS | bash',
                'docs' => 'https://cursor.com/docs/cli/overview',
                'login' => 'cursor-agent login',
                'plan' => 'your Cursor plan',
                'key_env' => 'CURSOR_API_KEY',
                'key_hint' => 'key_…',
                'key_url' => 'https://cursor.com/dashboard',
                'asks' => false,
                'steers' => false,
                'rewinds' => false,
                'modes' => [
                    ['id' => 'agent', 'label' => 'Agent', 'hint' => 'Edits files and runs commands on this machine without asking.', 'acts' => true, 'danger' => true],
                    ['id' => 'plan', 'label' => 'Plan', 'hint' => 'Reads and plans; changes nothing.', 'acts' => false],
                    ['id' => 'ask', 'label' => 'Ask', 'hint' => 'Answers about the code; changes nothing.', 'acts' => false],
                ],
                'default_mode' => 'agent',
                'efforts' => [],
                'models' => [
                    ['id' => '', 'label' => 'Auto'],
                ],
            ],
            self::CODEX => [
                'key' => self::CODEX,
                'label' => 'Codex',
                'short' => 'ChatGPT',
                'vendor' => 'OpenAI',
                'binaries' => ['codex'],
                'install' => 'npm install -g @openai/codex',
                'docs' => 'https://developers.openai.com/codex/cli',
                'login' => 'codex login',
                'plan' => 'ChatGPT Plus, Pro, Business, or Enterprise',
                'key_env' => 'CODEX_API_KEY',
                'key_hint' => 'sk-…',
                'key_url' => 'https://platform.openai.com/api-keys',
                'asks' => false,
                'steers' => false,
                'rewinds' => false,
                'modes' => [
                    ['id' => 'workspace-write', 'label' => 'Workspace', 'hint' => 'Edits the files of the project and runs commands in Codex’s sandbox, without asking.', 'acts' => true],
                    ['id' => 'read-only', 'label' => 'Read only', 'hint' => 'Reads and answers; changes nothing.', 'acts' => false],
                    ['id' => 'danger-full-access', 'label' => 'Full access', 'hint' => 'No sandbox: any command, with the network. Only on a machine you can afford to break.', 'acts' => true, 'danger' => true],
                ],
                'default_mode' => 'workspace-write',
                'efforts' => ['low', 'medium', 'high', 'xhigh'],
                'models' => [
                    ['id' => '', 'label' => 'Default'],
                ],
            ],
        ];
    }

    /**
     * @return list<string>
     */
    public static function keys(): array
    {
        return array_keys(self::all());
    }

    public static function has(string $agent): bool
    {
        return isset(self::all()[$agent]);
    }

    /**
     * @return array<string, mixed>
     */
    public static function get(string $agent): array
    {
        return self::all()[$agent] ?? self::all()[self::CLAUDE];
    }

    /**
     * The mode an agent is asked for, or its default when it has no such mode.
     */
    public static function mode(string $agent, ?string $mode): string
    {
        $definition = self::get($agent);

        foreach ($definition['modes'] as $candidate) {
            if ($candidate['id'] === $mode) {
                return $candidate['id'];
            }
        }

        return $definition['default_mode'];
    }

    /**
     * The effort an agent is asked for; empty when it takes none, or not this one.
     */
    public static function effort(string $agent, ?string $effort): string
    {
        return in_array($effort, self::get($agent)['efforts'], true) ? (string) $effort : '';
    }

    /**
     * A model as a command line takes it: an alias or an id, nothing that
     * reads as an option. Empty for the default of the agent.
     */
    public static function model(?string $model): string
    {
        $model = trim((string) $model);

        return preg_match('/^[A-Za-z0-9][A-Za-z0-9._:\/\[\]-]{0,119}$/', $model) === 1 ? $model : '';
    }
}
