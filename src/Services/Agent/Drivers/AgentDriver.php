<?php

declare(strict_types=1);

namespace Larapilot\Services\Agent\Drivers;

use Larapilot\Services\Agent\AgentCatalog;
use Larapilot\Support\Ansi;

/**
 * How one agent is spoken to from the command line: the arguments of its
 * headless mode, the environment of its account, and its stream of JSON
 * lines turned into the few events the chat knows —
 *
 *   init · delta · text · thinking · tool · tool_result · task · ask ·
 *   answered · denied · status · compact · notice · result
 *
 * A driver holds what one turn needs to remember and nothing else: the
 * runner starts the process, feeds it, and writes the events down.
 */
abstract class AgentDriver
{
    abstract public function key(): string;

    /**
     * One process for the whole conversation, each turn one more line on
     * its stdin — or one process per turn, the turn as an argument.
     */
    abstract public function persistent(): bool;

    /**
     * The arguments after the command.
     *
     * @param  array<string, mixed>  $conversation  its model, mode, effort, rules, and the session to resume
     * @param  string|null  $prompt  the turn; null for an agent that reads its turns on stdin
     * @return list<string>
     */
    abstract public function arguments(array $conversation, ?string $prompt): array;

    /**
     * What the account asks of the environment: a value to set, `false`
     * for a variable the agent must not see.
     *
     * @param  array{auth: string, api_key: string|null}  $account
     * @return array<string, string|false>
     */
    abstract public function environment(array $account): array;

    /**
     * One line of the stream as events of the chat.
     *
     * @param  array<string, mixed>  $line
     * @return list<array<string, mixed>>
     */
    abstract public function events(array $line): array;

    /**
     * A turn begins: what the last one gathered is forgotten.
     */
    public function begin(): void {}

    /**
     * The turn as this agent is given it; `$first` when its session starts.
     */
    public function prompt(string $prompt, bool $first): string
    {
        return $prompt;
    }

    /**
     * The line a turn is, on the stdin of an agent that reads its turns there.
     *
     * @param  array{uuid?: string|null, images?: list<array{media_type: string, data: string}>, now?: bool}  $with
     *                                                                                                               its name for the message, the pictures attached to it, and whether a turn that runs reads it at its next step
     */
    public function input(string $prompt, array $with = []): ?string
    {
        return null;
    }

    /**
     * Whether the agent looks at pictures handed to it with a message.
     */
    public function seesPictures(): bool
    {
        return false;
    }

    /**
     * A line that asks something of the agent while it runs — `interrupt`,
     * `mode`, `rewind`, `stop_task` — or null for one that takes no such
     * thing: the runner then does it the plain way, or not at all.
     *
     * @param  array<string, mixed>  $with
     */
    public function request(string $what, string $id, array $with = []): ?string
    {
        return null;
    }

    /**
     * What the agent answered to a request, or null for a line that is no answer.
     *
     * @param  array<string, mixed>  $line
     * @return array{id: string, ok: bool, data: array<string, mixed>, error: string}|null
     */
    public function reply(array $line): ?array
    {
        return null;
    }

    /**
     * The question the agent takes back, by its id: the turn was stopped,
     * or something else decided.
     *
     * @param  array<string, mixed>  $line
     */
    public function withdrawn(array $line): ?string
    {
        return null;
    }

    /**
     * A line the agent wrote that is a question to whoever drives it: what
     * to ask the person (`ask`, with the `input` to hand back), or what to
     * answer at once (`write`). Null for a line that is no such thing.
     *
     * @param  array<string, mixed>  $line
     * @return array{ask?: array<string, mixed>, input?: object, write?: string}|null
     */
    public function control(array $line, string $raw): ?array
    {
        return null;
    }

    /**
     * The line that answers a question the agent is waiting on.
     *
     * @param  array{ask: array<string, mixed>, input: object}  $pending
     * @param  array{behavior: string, answers?: array<string, string>, rules?: list<string>, mode?: string|null, message?: string|null}  $answer
     */
    public function answer(array $pending, array $answer): ?string
    {
        return null;
    }

    /**
     * What a process was started with that a turn cannot change: when it
     * differs, a process that waits for its next turn is replaced.
     *
     * @param  array<string, mixed>  $conversation
     * @param  array{auth: string, api_key: string|null}  $account
     */
    public function signature(array $conversation, array $account): string
    {
        return sha1((string) json_encode([
            $this->key(),
            $conversation['model'] ?? '',
            $conversation['mode'] ?? '',
            $conversation['effort'] ?? '',
            $conversation['rules'] ?? [],
            $account['auth'],
            $account['api_key'] !== null ? sha1($account['api_key']) : null,
        ]));
    }

    public function label(): string
    {
        return AgentCatalog::get($this->key())['label'];
    }

    /**
     * What the CLI says when it gives up is meant for a terminal: the known
     * cases become a sentence the person can act on, the rest keep its last
     * words.
     */
    public function explain(?int $exit, ?string $signal, string $said): string
    {
        $name = $this->label();
        $said = trim(Ansi::strip($said));
        $known = $this->known($said);

        if ($known !== null) {
            return $known;
        }

        if ($exit === 127) {
            return "{$name} could not be started: its command was not found. ".$this->installHint();
        }

        if ($signal === 'SIGKILL') {
            return "{$name} was killed before finishing the turn, most likely because the machine ran out of memory.";
        }

        if ($signal !== null) {
            return "{$name} was stopped ({$signal}) before finishing the turn.";
        }

        $lines = array_values(array_filter(array_map('trim', preg_split('/\R/', $said) ?: [])));
        $last = mb_substr(implode(' ', array_slice($lines, -3)), -500);
        $base = "{$name} stopped unexpectedly".($exit !== null ? " (exit code {$exit})" : '').' before finishing the turn.';

        return $last !== '' ? "{$base} It said: {$last}" : $base;
    }

    /**
     * A sentence for what the agent said, when it is a case that has one.
     */
    public function known(string $said): ?string
    {
        $name = $this->label();
        $definition = AgentCatalog::get($this->key());

        $reasons = [
            '/not (logged|signed) in|please run \/login|login required|invalid api key|incorrect api key|authentication_error|unauthorized|\b401\b|oauth token (has )?(expired|revoked)|invalid bearer token|no credentials/i' => "{$name} is not signed in, or its credentials are no longer valid. Run `{$definition['login']}` in a terminal on this machine — or set an API key under Agents & accounts — then send the message again.",
            '/credit balance is too low|insufficient_quota|exceeded your current quota/i' => 'The account behind this API key has run out of credit. Top it up, or switch to the plan the CLI is signed in to under Agents & accounts.',
            '/usage limit|rate[ _-]?limit|\b429\b|too many requests|hit your [\w -]{0,24}limit|(session|hour|weekly|daily) limit reached/i' => "The usage limit of {$name} has been reached. Try again once it resets, or pick another agent.",
            '/overloaded|\b529\b|service unavailable|\b503\b/i' => 'The service is overloaded right now. Try again in a moment.',
            '/no conversation found with session id|session .{0,40}not found|could not find (session|thread)|no rollout found/i' => "The earlier session of this conversation is no longer on this machine, so {$name} could not resume it. Send the message again: it starts from here.",
            '/cannot be used with root\/sudo/i' => '“Bypass permissions” cannot be used while the agent runs as root. Pick another mode.',
            '/model.{0,60}(not found|not available|not supported|invalid|does not exist)|(invalid|unknown|unsupported) model/i' => 'The model chosen is not available on this account. Pick another one and send the message again.',
            '/ENOSPC|no space left on device/i' => 'The disk is full, so the agent could not go on.',
        ];

        foreach ($reasons as $pattern => $sentence) {
            if (preg_match($pattern, $said) === 1) {
                return $sentence;
            }
        }

        return null;
    }

    public function installHint(): string
    {
        $definition = AgentCatalog::get($this->key());

        return "Install it on this machine with `{$definition['install']}` ({$definition['docs']}), then sign in with `{$definition['login']}`. "
            .'If it is installed and the web server does not find it, name its full path in .env: LARAPILOT_AGENT_'.strtoupper($this->key()).'_BIN.';
    }

    /**
     * A prompt as an argument of a command line: one that begins with a
     * dash would read as an option.
     */
    protected function argument(string $prompt): string
    {
        return str_starts_with($prompt, '-') ? ' '.$prompt : $prompt;
    }

    /**
     * @param  array<string, mixed>  $line
     * @return array<string, mixed>
     */
    protected function result(array $line, ?bool $ok = null): array
    {
        $usage = is_array($line['usage'] ?? null) ? $line['usage'] : [];
        $ok ??= ($line['is_error'] ?? false) !== true;
        $said = is_string($line['result'] ?? null) ? trim($line['result']) : '';

        return [
            'type' => 'result',
            'ok' => $ok,
            'subtype' => is_string($line['subtype'] ?? null) ? $line['subtype'] : ($ok ? 'success' : 'error'),
            // What it ended on is said only when it failed: a turn that went well said it already.
            'text' => $ok ? '' : ($this->known($said) ?? mb_substr($said, 0, 2000)),
            'session' => is_string($line['session_id'] ?? null) ? $line['session_id'] : null,
            'ms' => is_numeric($line['duration_ms'] ?? null) ? (int) $line['duration_ms'] : null,
            'turns' => is_numeric($line['num_turns'] ?? null) ? (int) $line['num_turns'] : null,
            'cost' => is_numeric($line['total_cost_usd'] ?? null) ? round((float) $line['total_cost_usd'], 4) : null,
            'tokens_in' => $usage === [] ? null : (int) ($usage['input_tokens'] ?? 0) + (int) ($usage['cache_read_input_tokens'] ?? 0) + (int) ($usage['cache_creation_input_tokens'] ?? 0),
            'tokens_out' => $usage === [] ? null : (int) ($usage['output_tokens'] ?? 0),
        ];
    }
}
