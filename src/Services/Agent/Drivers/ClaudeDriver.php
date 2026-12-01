<?php

declare(strict_types=1);

namespace Larapilot\Services\Agent\Drivers;

use Larapilot\Services\Agent\AgentCatalog;
use Larapilot\Services\Agent\AgentQuestions;
use Larapilot\Services\Agent\AgentRules;
use Larapilot\Services\Agent\AgentTools;
use Larapilot\Support\Ansi;
use Larapilot\Support\Markdown;

/**
 * Claude Code, headless: `claude -p` with stream-json on both ends.
 *
 * Its stdin stays open, so the next turn is one more line and the process
 * is kept between turns. `--permission-prompt-tool stdio` makes it ask
 * before a tool it may not run outright: the question arrives as a
 * `control_request` and the turn waits for the `control_response` — the
 * person's Allow, Always allow, or Deny. `AskUserQuestion` travels the
 * same way, its answers handed back in the input of the tool.
 */
class ClaudeDriver extends AgentDriver
{
    public function key(): string
    {
        return AgentCatalog::CLAUDE;
    }

    public function persistent(): bool
    {
        return true;
    }

    public function arguments(array $conversation, ?string $prompt): array
    {
        $mode = AgentCatalog::mode($this->key(), $conversation['mode'] ?? null);
        $arguments = [
            '-p',
            '--output-format', 'stream-json',
            '--input-format', 'stream-json',
            '--include-partial-messages',
            '--verbose',
            '--permission-mode', $mode,
            '--permission-prompt-tool', 'stdio',
            '--append-system-prompt', $this->note(),
        ];

        if (($conversation['model'] ?? '') !== '') {
            array_push($arguments, '--model', (string) $conversation['model']);
        }

        if (($conversation['effort'] ?? '') !== '') {
            array_push($arguments, '--effort', (string) $conversation['effort']);
        }

        if (is_string($conversation['session_id'] ?? null) && $conversation['session_id'] !== '') {
            array_push($arguments, '--resume', $conversation['session_id']);
        }

        // What the person said may always run: one argument per rule, since
        // a rule may hold a comma — and last, since the option takes them
        // all. A plan still changes nothing.
        $rules = array_values(array_filter(is_array($conversation['rules'] ?? null) ? $conversation['rules'] : [], static fn (mixed $rule): bool => is_string($rule) && AgentRules::valid($rule)));

        if ($rules !== [] && $mode !== 'plan') {
            array_push($arguments, '--allowedTools', ...$rules);
        }

        return $arguments;
    }

    public function environment(array $account): array
    {
        if ($account['auth'] === AgentCatalog::AUTH_API_KEY && $account['api_key'] !== null) {
            // The key of the person, and no sign-in to win over it.
            return ['ANTHROPIC_API_KEY' => $account['api_key'], 'CLAUDE_CODE_OAUTH_TOKEN' => false];
        }

        // The plan `claude` is signed in to: a key left in the environment
        // would be billed instead, without a word.
        return ['ANTHROPIC_API_KEY' => false];
    }

    public function input(string $prompt): ?string
    {
        return (string) json_encode(
            ['type' => 'user', 'message' => ['role' => 'user', 'content' => [['type' => 'text', 'text' => $prompt]]]],
            JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE
        );
    }

    public function control(array $line, string $raw): ?array
    {
        if (($line['type'] ?? null) !== 'control_request') {
            return null;
        }

        $request = is_array($line['request'] ?? null) ? $line['request'] : [];
        $id = is_string($line['request_id'] ?? null) ? $line['request_id'] : null;

        if (($request['subtype'] ?? null) !== 'can_use_tool' || $id === null) {
            // The CLI talking to a client this is not: it is told so, and
            // goes on instead of waiting for ever.
            return $id === null ? [] : ['write' => (string) json_encode(['type' => 'control_response', 'response' => [
                'subtype' => 'error',
                'request_id' => $id,
                'error' => 'Larapilot does not handle '.(is_string($request['subtype'] ?? null) ? $request['subtype'] : 'this request'),
            ]])];
        }

        $tool = is_string($request['tool_name'] ?? null) ? $request['tool_name'] : 'tool';
        $input = is_array($request['input'] ?? null) ? $request['input'] : [];
        $kind = AgentTools::kind($tool);

        // The input goes back as it came — an empty object still an object.
        $decoded = json_decode($raw);
        $original = is_object($decoded) && is_object($decoded->request ?? null) && is_object($decoded->request->input ?? null) ? $decoded->request->input : new \stdClass;

        if ($kind === 'question') {
            $questions = AgentQuestions::normalize($input['questions'] ?? null);

            if ($questions !== []) {
                return ['input' => $original, 'ask' => [
                    'type' => 'ask',
                    'id' => $id,
                    'kind' => 'question',
                    'tool_id' => is_string($request['tool_use_id'] ?? null) ? $request['tool_use_id'] : null,
                    'questions' => $questions,
                ]];
            }
        }

        $rule = AgentRules::suggest($tool, $input, AgentRules::fromSuggestions($request['permission_suggestions'] ?? null));

        return ['input' => $original, 'ask' => array_filter([
            'type' => 'ask',
            'id' => $id,
            'kind' => 'permission',
            'tool' => $tool,
            'tool_kind' => $kind,
            'label' => AgentTools::label($tool),
            'tool_id' => is_string($request['tool_use_id'] ?? null) ? $request['tool_use_id'] : null,
            'summary' => mb_substr(AgentTools::summary($kind, $tool, $input), 0, 4000),
            'description' => mb_substr(Ansi::strip((string) ($request['description'] ?? $request['decision_reason'] ?? '')), 0, 1000),
            'input' => AgentTools::trimmed($input),
            // The plan Claude wants to leave plan mode with, to read before saying yes.
            'plan' => $kind === 'plan' && is_string($input['plan'] ?? null) ? Markdown::toHtml(mb_substr($input['plan'], 0, 40000)) : null,
            'rule' => $rule,
            'rule_label' => $rule !== null ? AgentRules::label($rule) : null,
        ], static fn (mixed $value): bool => $value !== null)];
    }

    public function answer(array $pending, array $answer): ?string
    {
        $input = clone $pending['input'];

        if ($answer['behavior'] === 'allow') {
            if (($answer['answers'] ?? []) !== []) {
                $input->answers = (object) $answer['answers'];
            }

            $response = ['behavior' => 'allow', 'updatedInput' => $input];
            $rules = array_values(array_filter($answer['rules'] ?? [], static fn (mixed $rule): bool => is_string($rule) && AgentRules::valid($rule)));

            if ($rules !== []) {
                // "Always allow": for the rest of this process at once; the
                // conversation keeps the rule for every process after it.
                $response['updatedPermissions'] = [[
                    'type' => 'addRules',
                    'rules' => array_map([AgentRules::class, 'value'], $rules),
                    'behavior' => 'allow',
                    'destination' => 'session',
                ]];
            }
        } else {
            $message = trim((string) ($answer['message'] ?? ''));
            $response = ['behavior' => 'deny', 'message' => $message !== '' ? $message : 'The person declined this action.', 'interrupt' => false];
        }

        return (string) json_encode(
            ['type' => 'control_response', 'response' => ['request_id' => $pending['ask']['id'], 'subtype' => 'success', 'response' => $response]],
            JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE
        );
    }

    public function events(array $line): array
    {
        return match ($line['type'] ?? null) {
            'system' => $this->system($line),
            'stream_event' => $this->delta($line),
            'assistant' => $this->assistant($line),
            'user' => $this->user($line),
            'result' => [$this->result($line) + ['denials' => $this->denials($line)]],
            default => [],
        };
    }

    /**
     * What Claude Code is told about where it runs.
     */
    protected function note(): string
    {
        return 'You are working from the chat of the Larapilot dashboard, in the root of this Laravel project. '
            .'The person reads your replies as Markdown and answers in the same chat. '
            .'When you need the person to choose before you can go on, ask with the AskUserQuestion tool: the chat shows it as a form and hands you the answers. '
            .'A message that starts with a slash, such as /larapilot-plan, starts the skill of that name.';
    }

    /**
     * @param  array<string, mixed>  $line
     * @return list<array<string, mixed>>
     */
    protected function system(array $line): array
    {
        return match ($line['subtype'] ?? null) {
            'init' => [[
                'type' => 'init',
                'session' => is_string($line['session_id'] ?? null) ? $line['session_id'] : null,
                'model' => is_string($line['model'] ?? null) ? $line['model'] : null,
                'mode' => is_string($line['permissionMode'] ?? null) ? $line['permissionMode'] : null,
                // Which credential the CLI really runs on: a key, or none — the sign-in.
                'source' => is_string($line['apiKeySource'] ?? null) ? $line['apiKeySource'] : null,
            ]],
            'status' => array_values(array_filter([
                ($line['status'] ?? null) === 'compacting' ? ['type' => 'notice', 'level' => 'info', 'text' => 'The conversation is long: Claude Code is compacting it.'] : null,
                // The mode it moved to by itself — out of plan mode, once the plan is approved.
                is_string($line['permissionMode'] ?? null) ? ['type' => 'mode', 'mode' => $line['permissionMode']] : null,
            ])),
            // Claude Code refused a tool on its own — a mode, a rule, nobody to ask.
            'permission_denied' => [[
                'type' => 'denied',
                'tool' => is_string($line['tool_name'] ?? null) ? $line['tool_name'] : (is_string($line['toolName'] ?? null) ? $line['toolName'] : 'A tool'),
                'reason' => mb_substr(Ansi::strip((string) ($line['reason'] ?? $line['message'] ?? $line['decision_reason'] ?? '')), 0, 600),
            ]],
            default => [],
        };
    }

    /**
     * @param  array<string, mixed>  $line
     * @return list<array<string, mixed>>
     */
    protected function delta(array $line): array
    {
        $event = is_array($line['event'] ?? null) ? $line['event'] : [];
        $delta = is_array($event['delta'] ?? null) ? $event['delta'] : [];

        // What a subagent writes is its own: it is not typed out in the chat.
        if (($event['type'] ?? null) !== 'content_block_delta' || ($delta['type'] ?? null) !== 'text_delta' || ($line['parent_tool_use_id'] ?? null) !== null) {
            return [];
        }

        return is_string($delta['text'] ?? null) && $delta['text'] !== '' ? [['type' => 'delta', 'text' => $delta['text']]] : [];
    }

    /**
     * @param  array<string, mixed>  $line
     * @return list<array<string, mixed>>
     */
    protected function assistant(array $line): array
    {
        $message = is_array($line['message'] ?? null) ? $line['message'] : [];
        $parent = is_string($line['parent_tool_use_id'] ?? null) ? $line['parent_tool_use_id'] : null;
        $events = [];

        foreach (is_array($message['content'] ?? null) ? $message['content'] : [] as $block) {
            if (! is_array($block)) {
                continue;
            }

            switch ($block['type'] ?? null) {
                case 'text':
                    if (is_string($block['text'] ?? null) && trim($block['text']) !== '') {
                        $events[] = array_filter(['type' => 'text', 'text' => $block['text'], 'parent' => $parent], static fn (mixed $value): bool => $value !== null);
                    }

                    break;
                case 'thinking':
                    if (is_string($block['thinking'] ?? null) && trim($block['thinking']) !== '') {
                        $events[] = array_filter(['type' => 'thinking', 'text' => mb_substr($block['thinking'], 0, 20000), 'parent' => $parent], static fn (mixed $value): bool => $value !== null);
                    }

                    break;
                case 'tool_use':
                    $events[] = AgentTools::call(
                        is_string($block['id'] ?? null) ? $block['id'] : null,
                        is_string($block['name'] ?? null) ? $block['name'] : 'tool',
                        is_array($block['input'] ?? null) ? $block['input'] : [],
                        $parent
                    );

                    break;
            }
        }

        return $events;
    }

    /**
     * @param  array<string, mixed>  $line
     * @return list<array<string, mixed>>
     */
    protected function user(array $line): array
    {
        $message = is_array($line['message'] ?? null) ? $line['message'] : [];
        $parent = is_string($line['parent_tool_use_id'] ?? null) ? $line['parent_tool_use_id'] : null;
        $events = [];

        foreach (is_array($message['content'] ?? null) ? $message['content'] : [] as $block) {
            if (is_array($block) && ($block['type'] ?? null) === 'tool_result') {
                $events[] = AgentTools::result(
                    is_string($block['tool_use_id'] ?? null) ? $block['tool_use_id'] : null,
                    AgentTools::text($block['content'] ?? null),
                    ($block['is_error'] ?? false) === true,
                    $parent
                );
            }
        }

        return $events;
    }

    /**
     * The tools Claude Code refused during the turn, a person's Deny included.
     *
     * @param  array<string, mixed>  $line
     * @return list<string>
     */
    protected function denials(array $line): array
    {
        $tools = [];

        foreach (is_array($line['permission_denials'] ?? null) ? $line['permission_denials'] : [] as $denial) {
            if (is_array($denial) && is_string($denial['tool_name'] ?? null)) {
                $tools[] = $denial['tool_name'];
            }
        }

        return array_values(array_unique($tools));
    }
}
