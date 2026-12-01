<?php

declare(strict_types=1);

namespace Larapilot\Services\Agent\Drivers;

use Larapilot\Services\Agent\AgentCatalog;
use Larapilot\Services\Agent\AgentQuestions;
use Larapilot\Services\Agent\AgentTools;

/**
 * Cursor, headless: `cursor-agent -p` in print mode.
 *
 * One process per turn, the prompt as an argument, JSON lines on stdout,
 * and the session resumed with `--resume`. There is no stdin stream and no
 * permission question to answer: what the agent may do is its mode — Ask
 * and Plan change nothing, Agent acts without asking (`--force`).
 */
class CursorDriver extends AgentDriver
{
    /** The text typed since the last tool call, not yet told as a reply. */
    protected string $typed = '';

    /**
     * The replies already told this turn.
     *
     * @var list<string>
     */
    protected array $told = [];

    public function key(): string
    {
        return AgentCatalog::CURSOR;
    }

    public function persistent(): bool
    {
        return false;
    }

    public function begin(): void
    {
        $this->typed = '';
        $this->told = [];
    }

    public function arguments(array $conversation, ?string $prompt): array
    {
        $arguments = [
            '-p',
            '--output-format', 'stream-json',
            '--stream-partial-output',
            '--trust',
            '--approve-mcps',
            '--sandbox', 'disabled',
        ];

        $mode = AgentCatalog::mode($this->key(), $conversation['mode'] ?? null);

        if ($mode === 'plan' || $mode === 'ask') {
            array_push($arguments, '--mode', $mode);
        } else {
            $arguments[] = '--force';
        }

        if (($conversation['model'] ?? '') !== '') {
            array_push($arguments, '--model', (string) $conversation['model']);
        }

        if (is_string($conversation['session_id'] ?? null) && $conversation['session_id'] !== '') {
            array_push($arguments, '--resume', $conversation['session_id']);
        }

        $arguments[] = $this->argument((string) $prompt);

        return $arguments;
    }

    public function environment(array $account): array
    {
        return [
            // A sign-in asked from here would open a browser nobody is looking at.
            'NO_OPEN_BROWSER' => '1',
            'CURSOR_API_KEY' => $account['auth'] === AgentCatalog::AUTH_API_KEY && $account['api_key'] !== null ? $account['api_key'] : false,
        ];
    }

    public function prompt(string $prompt, bool $first): string
    {
        return $first ? AgentQuestions::instructions()."\n".$prompt : $prompt;
    }

    public function events(array $line): array
    {
        switch ($line['type'] ?? null) {
            case 'system':
                return ($line['subtype'] ?? null) === 'init' ? [[
                    'type' => 'init',
                    'session' => is_string($line['session_id'] ?? null) ? $line['session_id'] : null,
                    'model' => is_string($line['model'] ?? null) ? $line['model'] : null,
                    'mode' => is_string($line['permissionMode'] ?? null) ? $line['permissionMode'] : null,
                    'source' => is_string($line['apiKeySource'] ?? null) ? $line['apiKeySource'] : null,
                ]] : [];

            case 'assistant':
                // The lines written as the model types are live text. The one that
                // closes a message (it carries `model_call_id`) repeats them.
                if (($line['timestamp_ms'] ?? null) === null || ($line['model_call_id'] ?? null) !== null) {
                    return [];
                }

                $text = $this->text($line);

                if ($text === '') {
                    return [];
                }

                $this->typed .= $text;

                return [['type' => 'delta', 'text' => $text]];

            case 'thinking':
                return [];

            case 'tool_call':
                return [...$this->settle(), ...$this->tool($line)];

            case 'result':
                $failed = ($line['is_error'] ?? false) === true;
                $final = is_string($line['result'] ?? null) ? trim($line['result']) : '';
                $events = [];

                if (! $failed) {
                    $reply = $this->remainder($final !== '' ? $final : trim($this->typed));

                    if ($reply !== '') {
                        $events[] = ['type' => 'text', 'text' => $reply];
                    }
                }

                $this->typed = '';
                $events[] = $this->result($line);

                return $events;

            default:
                return [];
        }
    }

    /**
     * What was typed before a tool call is a reply of its own: it is told
     * now, so the tool does not appear in the middle of a sentence.
     *
     * @return list<array<string, mixed>>
     */
    protected function settle(): array
    {
        $reply = trim($this->typed);
        $this->typed = '';

        if ($reply === '') {
            return [];
        }

        $this->told[] = $reply;

        return [['type' => 'text', 'text' => $reply]];
    }

    /**
     * The answer the result carries, less what was already told: some
     * versions give the last message, others everything said in the turn.
     */
    protected function remainder(string $final): string
    {
        foreach ($this->told as $reply) {
            if (str_starts_with($final, $reply)) {
                $final = ltrim(substr($final, strlen($reply)));
            }
        }

        return in_array($final, $this->told, true) ? '' : $final;
    }

    /**
     * @param  array<string, mixed>  $line
     */
    protected function text(array $line): string
    {
        $message = is_array($line['message'] ?? null) ? $line['message'] : [];
        $text = '';

        foreach (is_array($message['content'] ?? null) ? $message['content'] : [] as $block) {
            if (is_array($block) && ($block['type'] ?? null) === 'text' && is_string($block['text'] ?? null)) {
                $text .= $block['text'];
            }
        }

        return $text;
    }

    /**
     * @param  array<string, mixed>  $line
     * @return list<array<string, mixed>>
     */
    protected function tool(array $line): array
    {
        $call = is_array($line['tool_call'] ?? null) ? $line['tool_call'] : [];
        $key = (string) (array_key_first($call) ?? 'tool');
        $body = is_array($call[$key] ?? null) ? $call[$key] : [];
        $name = $key === 'function' && is_string($body['name'] ?? null) ? $body['name'] : (preg_replace('/ToolCall$/', '', $key) ?: 'tool');
        $id = is_string($line['call_id'] ?? null) ? $line['call_id'] : null;

        if (($line['subtype'] ?? null) === 'completed') {
            $result = $body['result'] ?? null;
            $failed = is_array($result) && isset($result['error']);
            $payload = is_array($result) ? ($result['success'] ?? $result['error'] ?? $result) : $result;

            if (is_array($payload) && is_string($payload['content'] ?? null)) {
                $payload = $payload['content'];
            } elseif (is_array($payload) && (is_string($payload['stdout'] ?? null) || is_string($payload['stderr'] ?? null))) {
                $payload = trim(($payload['stdout'] ?? '')."\n".($payload['stderr'] ?? ''));
            }

            return [AgentTools::result($id, AgentTools::text($payload), $failed)];
        }

        $input = $body['args'] ?? $body['arguments'] ?? [];

        if (is_string($input)) {
            $decoded = json_decode($input, true);
            $input = is_array($decoded) ? $decoded : ['arguments' => $input];
        }

        return [AgentTools::call($id, $name, is_array($input) ? $input : [])];
    }
}
