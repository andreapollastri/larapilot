<?php

declare(strict_types=1);

namespace Larapilot\Services\Agent\Drivers;

use Larapilot\Services\Agent\AgentCatalog;
use Larapilot\Services\Agent\AgentQuestions;
use Larapilot\Services\Agent\AgentTools;

/**
 * Codex (ChatGPT), headless: `codex exec --json`.
 *
 * One process per turn, the prompt as an argument, JSON lines on stdout,
 * and the thread resumed with `codex exec resume <id>`. A non-interactive
 * run never stops to ask: what the agent may do is its sandbox — read
 * only, the workspace, or everything.
 */
class CodexDriver extends AgentDriver
{
    /**
     * The items already shown as a tool call, by their id.
     *
     * @var array<string, true>
     */
    protected array $shown = [];

    public function key(): string
    {
        return AgentCatalog::CODEX;
    }

    public function persistent(): bool
    {
        return false;
    }

    public function begin(): void
    {
        $this->shown = [];
    }

    public function arguments(array $conversation, ?string $prompt): array
    {
        $arguments = [
            'exec',
            '--json',
            '--color', 'never',
            '--skip-git-repo-check',
            '--sandbox', AgentCatalog::mode($this->key(), $conversation['mode'] ?? null),
        ];

        if (($conversation['model'] ?? '') !== '') {
            array_push($arguments, '--model', (string) $conversation['model']);
        }

        if (($conversation['effort'] ?? '') !== '') {
            array_push($arguments, '-c', 'model_reasoning_effort="'.$conversation['effort'].'"');
        }

        // The options of `exec` come before `resume`, which takes the thread and the turn.
        if (is_string($conversation['session_id'] ?? null) && $conversation['session_id'] !== '') {
            array_push($arguments, 'resume', $conversation['session_id']);
        }

        $arguments[] = $this->argument((string) $prompt);

        return $arguments;
    }

    public function environment(array $account): array
    {
        return [
            // `codex exec` runs on this key when there is one, on the sign-in of `codex login` otherwise.
            'CODEX_API_KEY' => $account['auth'] === AgentCatalog::AUTH_API_KEY && $account['api_key'] !== null ? $account['api_key'] : false,
        ];
    }

    public function prompt(string $prompt, bool $first): string
    {
        return $first ? AgentQuestions::instructions()."\n".$prompt : $prompt;
    }

    public function events(array $line): array
    {
        $type = is_string($line['type'] ?? null) ? $line['type'] : '';

        switch ($type) {
            case 'thread.started':
                return [[
                    'type' => 'init',
                    'session' => is_string($line['thread_id'] ?? null) ? $line['thread_id'] : null,
                    'model' => null,
                    'mode' => null,
                    'source' => null,
                ]];

            case 'item.started':
            case 'item.updated':
            case 'item.completed':
                return is_array($line['item'] ?? null) ? $this->item($line['item'], substr($type, 5)) : [];

            case 'turn.completed':
                return [$this->result(['usage' => $line['usage'] ?? null], true)];

            case 'turn.failed':
                $error = is_array($line['error'] ?? null) ? $line['error'] : [];

                return [$this->result(['result' => is_string($error['message'] ?? null) ? $error['message'] : 'The turn failed.'], false)];

            case 'error':
                $message = is_string($line['message'] ?? null) ? trim($line['message']) : '';

                // A notice while it retries; what ends the turn follows as turn.failed.
                return $message === '' ? [] : [['type' => 'notice', 'level' => 'warn', 'text' => $this->known($message) ?? mb_substr($message, 0, 1000)]];

            default:
                return [];
        }
    }

    /**
     * One item of a turn — a message, a command, a change — at one of its
     * moments: started, updated, completed.
     *
     * @param  array<string, mixed>  $item
     * @return list<array<string, mixed>>
     */
    protected function item(array $item, string $moment): array
    {
        $id = is_string($item['id'] ?? null) ? $item['id'] : 'item_'.bin2hex(random_bytes(5));
        $done = $moment === 'completed';
        $failed = in_array($item['status'] ?? null, ['failed', 'declined'], true);

        switch ($item['type'] ?? $item['item_type'] ?? null) {
            case 'agent_message':
            case 'assistant_message':
                return $done && is_string($item['text'] ?? null) && trim($item['text']) !== '' ? [['type' => 'text', 'text' => $item['text']]] : [];

            case 'reasoning':
                return $done && is_string($item['text'] ?? null) && trim($item['text']) !== '' ? [['type' => 'thinking', 'text' => mb_substr($item['text'], 0, 20000)]] : [];

            case 'command_execution':
                $events = $this->once($id, 'shell', ['command' => $this->command($item['command'] ?? '')]);

                if ($done) {
                    $exit = is_numeric($item['exit_code'] ?? null) ? (int) $item['exit_code'] : null;
                    $events[] = AgentTools::result($id, AgentTools::text($item['aggregated_output'] ?? $item['output'] ?? ''), $failed || ($exit !== null && $exit !== 0));
                }

                return $events;

            case 'file_change':
                if (! $done) {
                    return [];
                }

                $changes = is_array($item['changes'] ?? null) ? $item['changes'] : [];

                return [
                    ...$this->once($id, 'file_change', ['changes' => $changes]),
                    AgentTools::result($id, AgentTools::changes(['changes' => $changes]), $failed),
                ];

            case 'mcp_tool_call':
                $events = $this->once(
                    $id,
                    'mcp__'.(is_string($item['server'] ?? null) ? $item['server'] : 'server').'__'.(is_string($item['tool'] ?? null) ? $item['tool'] : 'tool'),
                    is_array($item['arguments'] ?? null) ? $item['arguments'] : []
                );

                if ($done) {
                    $error = is_array($item['error'] ?? null) ? ($item['error']['message'] ?? $item['error']) : null;
                    $events[] = AgentTools::result($id, AgentTools::text($error ?? $item['result'] ?? ''), $failed || $error !== null);
                }

                return $events;

            case 'web_search':
                $events = $this->once($id, 'web_search', ['query' => is_string($item['query'] ?? null) ? $item['query'] : '']);

                if ($done) {
                    $events[] = AgentTools::result($id, '', false);
                }

                return $events;

            case 'todo_list':
                $todos = [];

                foreach (is_array($item['items'] ?? null) ? $item['items'] : [] as $todo) {
                    if (is_array($todo) && is_string($todo['text'] ?? null)) {
                        $todos[] = ['content' => $todo['text'], 'status' => ($todo['completed'] ?? false) === true ? 'completed' : 'pending'];
                    }
                }

                // The list as it stands now: the chat redraws the one it has.
                return [AgentTools::call($id, 'todo_list', ['todos' => $todos])];

            case 'error':
                return is_string($item['message'] ?? null) && trim($item['message']) !== ''
                    ? [['type' => 'notice', 'level' => 'warn', 'text' => mb_substr(trim($item['message']), 0, 1000)]]
                    : [];

            default:
                return [];
        }
    }

    /**
     * The call of a tool, the first time its item is seen.
     *
     * @param  array<string, mixed>  $input
     * @return list<array<string, mixed>>
     */
    protected function once(string $id, string $name, array $input): array
    {
        if (isset($this->shown[$id])) {
            return [];
        }

        $this->shown[$id] = true;

        return [AgentTools::call($id, $name, $input)];
    }

    /**
     * A command as it was typed: Codex wraps it in the shell it runs it with.
     */
    protected function command(mixed $command): string
    {
        if (is_array($command)) {
            $command = implode(' ', array_filter($command, 'is_string'));
        }

        $command = is_string($command) ? trim($command) : '';

        if (preg_match('/^(?:\/\S+\/)?(?:ba|z)?sh\s+-l?c\s+(["\'])(.*)\1$/s', $command, $match) === 1) {
            return $match[2];
        }

        return $command;
    }
}
