<?php

declare(strict_types=1);

namespace Larapilot\Services\Agent;

use Larapilot\Support\Ansi;
use Larapilot\Support\AtomicFile;
use Symfony\Component\Process\ExecutableFinder;
use Symfony\Component\Process\Process;

/**
 * The command line of each agent on this machine: where it is, which
 * version, and whether it is signed in.
 *
 * Larapilot installs no agent and holds the account of none: it finds the command
 * the person installed — in the PATH this process was given, then where the
 * installers put it — and asks the command itself. What it learns is kept
 * a few minutes in `.larapilot/agent/cli.json`, so a page does not start
 * six processes to draw itself.
 */
class AgentCli
{
    /** Seconds what the commands said is believed. */
    public const TTL = 300;

    /** Seconds a command has to say its version or its account. */
    protected const PATIENCE = 8.0;

    public function __construct(
        protected AgentEnvironment $environment,
        protected AgentSettings $settings,
    ) {}

    /**
     * The command of an agent, as the arguments a process starts with; null
     * when it is not on this machine. `larapilot.agent.binaries.{agent}`
     * names it when the web server does not find it by itself.
     *
     * @return list<string>|null
     */
    public function command(string $agent): ?array
    {
        if (! AgentCatalog::has($agent)) {
            return null;
        }

        $named = config('larapilot.agent.binaries.'.$agent);

        if (is_array($named) && $named !== []) {
            return array_values(array_map('strval', $named));
        }

        $names = is_string($named) && trim($named) !== '' ? [trim($named)] : AgentCatalog::get($agent)['binaries'];
        $finder = new ExecutableFinder;

        foreach ($names as $name) {
            if (str_contains($name, '/') || str_contains($name, '\\')) {
                if (is_file($name) && is_executable($name)) {
                    return [$name];
                }

                continue;
            }

            $found = $finder->find($name, null, $this->environment->directories());

            if (is_string($found) && $found !== '') {
                return [$found];
            }
        }

        return null;
    }

    /**
     * Every agent as this machine has it. Asked again when what is kept is
     * older than a few minutes, or when `$fresh` says so.
     *
     * @return array{checked_at: int, agents: array<string, array{installed: bool, binary: string|null, version: string|null, signed_in: bool|null, account: string|null}>}
     */
    public function status(bool $fresh = false): array
    {
        $kept = $this->kept();

        if (! $fresh && $kept !== null) {
            return $kept;
        }

        $agents = [];
        $asked = [];

        foreach (AgentCatalog::keys() as $agent) {
            $command = $this->command($agent);
            $agents[$agent] = ['installed' => $command !== null, 'binary' => $command !== null ? $command[count($command) - 1] : null, 'version' => null, 'signed_in' => null, 'account' => null];

            if ($command === null) {
                continue;
            }

            // The account the CLI is signed in to, whatever key the chat runs on.
            $environment = $this->environment->forCli($command[0], [AgentCatalog::get($agent)['key_env'] => false]);

            $asked[$agent] = [
                'version' => $this->start([...$command, '--version'], $environment),
                'account' => $this->start([...$command, ...$this->accountArguments($agent)], $environment),
            ];
        }

        foreach ($asked as $agent => $processes) {
            $version = $this->finish($processes['version']);
            $account = $this->finish($processes['account']);

            if ($version !== null && $version['exit'] === 0) {
                $agents[$agent]['version'] = $this->firstLine($version['output']);
            }

            if ($account !== null) {
                [$agents[$agent]['signed_in'], $agents[$agent]['account']] = $this->account($agent, $account['exit'], $account['output']);
            }
        }

        $status = ['checked_at' => time(), 'agents' => $agents];
        $this->keep(['status' => $status] + $this->file());

        return $status;
    }

    /**
     * What is kept of the last look, while it is still believed; null otherwise.
     *
     * @return array{checked_at: int, agents: array<string, array{installed: bool, binary: string|null, version: string|null, signed_in: bool|null, account: string|null}>}|null
     */
    public function kept(): ?array
    {
        $status = $this->file()['status'] ?? null;

        if (! is_array($status) || ! is_int($status['checked_at'] ?? null) || time() - $status['checked_at'] > self::TTL || ! is_array($status['agents'] ?? null)) {
            return null;
        }

        foreach (AgentCatalog::keys() as $agent) {
            if (! is_array($status['agents'][$agent] ?? null)) {
                return null;
            }
        }

        return $status;
    }

    /**
     * The models an agent lists by itself — Cursor does, with `models` — to
     * pick from. Kept a day; empty when the agent has no such list. With
     * `$keptOnly` the command is never asked: a page is not made to wait.
     *
     * @return list<array{id: string, label: string}>
     */
    public function models(string $agent, bool $fresh = false, bool $keptOnly = false): array
    {
        if ($agent !== AgentCatalog::CURSOR) {
            return [];
        }

        $file = $this->file();
        $kept = $file['models'][$agent] ?? null;
        $list = is_array($kept) && is_array($kept['list'] ?? null) ? array_values(array_filter($kept['list'], static fn (mixed $model): bool => is_array($model) && is_string($model['id'] ?? null) && is_string($model['label'] ?? null))) : null;

        if ($keptOnly) {
            return $list ?? [];
        }

        if (! $fresh && $list !== null && is_array($kept) && time() - (int) ($kept['at'] ?? 0) < 86400) {
            return $list;
        }

        $command = $this->command($agent);

        if ($command === null) {
            return [];
        }

        $account = $this->settings->account($agent);
        $said = $this->finish($this->start(
            [...$command, 'models'],
            $this->environment->forCli($command[0], ['NO_OPEN_BROWSER' => '1', AgentCatalog::get($agent)['key_env'] => $account['api_key'] ?? false]),
            20.0
        ));
        $models = [];

        foreach (preg_split('/\R/', Ansi::strip($said['output'] ?? '')) ?: [] as $line) {
            if (preg_match('/^\s*([A-Za-z0-9][A-Za-z0-9._:\/\[\]-]{0,119})\s+-\s+(.+?)\s*$/', $line, $match) === 1) {
                $models[] = ['id' => $match[1], 'label' => trim(preg_replace('/\s*\((current|default)[^)]*\)\s*/i', ' ', $match[2]) ?? $match[2])];
            }
        }

        if ($models !== []) {
            $file['models'][$agent] = ['at' => time(), 'list' => $models];
            $this->keep($file);
        }

        return $models;
    }

    /**
     * What an agent is asked to learn its account.
     *
     * @return list<string>
     */
    protected function accountArguments(string $agent): array
    {
        return match ($agent) {
            AgentCatalog::CLAUDE => ['auth', 'status'],
            AgentCatalog::CODEX => ['login', 'status'],
            default => ['status'],
        };
    }

    /**
     * What the answer says: signed in or not — null when it says neither,
     * as an older CLI that does not know the question — and the account.
     *
     * @return array{0: bool|null, 1: string|null}
     */
    protected function account(string $agent, int $exit, string $output): array
    {
        $text = trim(Ansi::strip($output));

        if ($agent === AgentCatalog::CLAUDE) {
            $json = json_decode($text, true);

            if (! is_array($json)) {
                return [preg_match('/unknown (command|option)|usage:/i', $text) === 1 ? null : ($exit === 0 ? true : null), null];
            }

            $method = is_string($json['authMethod'] ?? null) ? $json['authMethod'] : null;
            $signedIn = is_bool($json['loggedIn'] ?? null) ? $json['loggedIn'] : ($method !== null ? $method !== 'none' : $exit === 0);
            $account = array_filter([
                is_string($json['email'] ?? null) ? $json['email'] : null,
                is_string($json['subscriptionType'] ?? null) ? ucfirst($json['subscriptionType']) : null,
                $method !== null && $method !== 'none' && ! is_string($json['subscriptionType'] ?? null) ? $method : null,
            ]);

            return [$signedIn, $signedIn && $account !== [] ? implode(' · ', $account) : null];
        }

        if (preg_match('/not (logged|signed) in|logged out|no credentials|login required/i', $text) === 1) {
            return [false, null];
        }

        if ($agent === AgentCatalog::CODEX) {
            return $exit === 0 ? [true, $this->firstLine($text)] : [false, null];
        }

        if (preg_match('/(logged|signed) in(?: as)?[:\s]+(\S+@\S+)?/i', $text, $match) === 1) {
            return [true, $match[2] ?? null];
        }

        return [null, null];
    }

    /**
     * @param  list<string>  $command
     * @param  array<string, string|false>  $environment
     */
    protected function start(array $command, array $environment, float $patience = self::PATIENCE): ?Process
    {
        try {
            $process = new Process($command, base_path(), $environment, null, $patience);
            $process->start();

            return $process;
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * @return array{exit: int, output: string}|null
     */
    protected function finish(?Process $process): ?array
    {
        if ($process === null) {
            return null;
        }

        try {
            $process->wait();
        } catch (\Throwable) {
            $process->stop(0);

            return null;
        }

        return ['exit' => (int) $process->getExitCode(), 'output' => $process->getOutput().$process->getErrorOutput()];
    }

    protected function firstLine(string $text): ?string
    {
        foreach (preg_split('/\R/', Ansi::strip($text)) ?: [] as $line) {
            if (trim($line) !== '') {
                return mb_substr(trim($line), 0, 80);
            }
        }

        return null;
    }

    /**
     * @return array<string, mixed>
     */
    protected function file(): array
    {
        $path = $this->settings->directory().'/cli.json';
        $kept = is_file($path) ? json_decode((string) file_get_contents($path), true) : null;

        return is_array($kept) ? $kept : [];
    }

    /**
     * @param  array<string, mixed>  $kept
     */
    protected function keep(array $kept): void
    {
        try {
            AtomicFile::write($this->settings->directory().'/cli.json', json_encode($kept, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)."\n");
            $this->settings->ignore();
        } catch (\Throwable) {
            // A folder that cannot be written: the commands are asked again next time.
        }
    }
}
