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
 *
 * It takes requests too, on the same stdin: stop the turn and keep the
 * session, change the permission mode, put the files back as they were
 * before a message, stop one task of several. And a message written while
 * a turn runs is read at its next step.
 */
class ClaudeDriver extends AgentDriver
{
    /** Claude Code keeps the files as they were before each message, to go back to. */
    protected const CHECKPOINTS = ['CLAUDE_CODE_ENABLE_SDK_FILE_CHECKPOINTING' => '1'];

    /** The most lines of a diff the chat keeps, and the most of one line. */
    protected const DIFF_LINES = 400;

    protected const DIFF_WIDTH = 500;

    /** Tokens the conversation holds, as the last answer of the model tells. */
    protected ?int $context = null;

    /** The model of the session: its context window is the one that counts. */
    protected ?string $model = null;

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
            return ['ANTHROPIC_API_KEY' => $account['api_key'], 'CLAUDE_CODE_OAUTH_TOKEN' => false] + self::CHECKPOINTS;
        }

        // The plan `claude` is signed in to: a key left in the environment
        // would be billed instead, without a word.
        return ['ANTHROPIC_API_KEY' => false] + self::CHECKPOINTS;
    }

    public function input(string $prompt, array $with = []): ?string
    {
        $content = array_map(static fn (array $image): array => [
            'type' => 'image',
            'source' => ['type' => 'base64', 'media_type' => $image['media_type'], 'data' => $image['data']],
        ], $with['images'] ?? []);
        $content[] = ['type' => 'text', 'text' => $prompt];

        return $this->encode(array_filter([
            'type' => 'user',
            // The name of the message: a checkpoint of the files is kept under it.
            'uuid' => $with['uuid'] ?? null,
            // Read between two steps of the turn that runs, not after it.
            'priority' => ($with['now'] ?? false) ? 'next' : null,
            'message' => ['role' => 'user', 'content' => $content],
        ], static fn (mixed $value): bool => $value !== null));
    }

    public function seesPictures(): bool
    {
        return true;
    }

    public function request(string $what, string $id, array $with = []): ?string
    {
        $request = match ($what) {
            'interrupt' => ['subtype' => 'interrupt'],
            'mode' => ['subtype' => 'set_permission_mode', 'mode' => (string) ($with['mode'] ?? '')],
            'rewind' => ['subtype' => 'rewind_files', 'user_message_id' => (string) ($with['uuid'] ?? ''), 'dry_run' => ($with['dry_run'] ?? false) === true],
            'stop_task' => ['subtype' => 'stop_task', 'task_id' => (string) ($with['task'] ?? '')],
            default => null,
        };

        return $request === null ? null : $this->encode(['type' => 'control_request', 'request_id' => $id, 'request' => $request]);
    }

    public function reply(array $line): ?array
    {
        $response = is_array($line['response'] ?? null) ? $line['response'] : [];

        if (($line['type'] ?? null) !== 'control_response' || ! is_string($response['request_id'] ?? null)) {
            return null;
        }

        return [
            'id' => $response['request_id'],
            'ok' => ($response['subtype'] ?? null) === 'success',
            'data' => is_array($response['response'] ?? null) ? $response['response'] : [],
            'error' => is_string($response['error'] ?? null) ? Ansi::strip($response['error']) : '',
        ];
    }

    public function withdrawn(array $line): ?string
    {
        return ($line['type'] ?? null) === 'control_cancel_request' && is_string($line['request_id'] ?? null) ? $line['request_id'] : null;
    }

    /**
     * @param  array<string, mixed>  $line
     */
    protected function encode(array $line): string
    {
        return (string) json_encode($line, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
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
            } elseif (is_string($answer['mode'] ?? null)) {
                // A plan is approved together with how it is to be carried out.
                $response['updatedPermissions'] = [['type' => 'setMode', 'mode' => $answer['mode'], 'destination' => 'session']];
            }
        } else {
            $message = trim((string) ($answer['message'] ?? ''));
            $response = ['behavior' => 'deny', 'message' => $message !== '' ? $message : 'The person declined this action.', 'interrupt' => false];
        }

        return $this->encode(['type' => 'control_response', 'response' => ['request_id' => $pending['ask']['id'], 'subtype' => 'success', 'response' => $response]]);
    }

    public function events(array $line): array
    {
        $this->measure($line);

        return match ($line['type'] ?? null) {
            'system' => $this->system($line),
            'stream_event' => $this->delta($line),
            'assistant' => $this->assistant($line),
            'user' => $this->user($line),
            'result' => [$this->result($line) + ['denials' => $this->denials($line), 'context' => $this->context, 'window' => $this->window($line)]],
            default => [],
        };
    }

    /**
     * What Claude Code is told about where it runs.
     */
    protected function note(): string
    {
        return 'You are working from the chat of the Larapilot dashboard, in the root of this Laravel project. '
            .'`php artisan larapilot:next` tells where the work stands and what comes next. '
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
                // What a slash may start besides the skills, less what only means something in a terminal.
                'commands' => $this->commands($line),
                // The MCP servers that did not connect: their tools are not there.
                'mcp_failed' => $this->unreachable($line),
            ]],
            'status' => array_values(array_filter([
                ($line['status'] ?? null) === 'compacting' ? ['type' => 'status', 'status' => 'compacting'] : null,
                ($line['compact_result'] ?? null) === 'failed' ? ['type' => 'notice', 'level' => 'warn', 'text' => trim('The conversation could not be compacted. '.Ansi::strip((string) ($line['compact_error'] ?? '')))] : null,
                // The mode it moved to by itself — out of plan mode, once the plan is approved.
                is_string($line['permissionMode'] ?? null) ? ['type' => 'mode', 'mode' => $line['permissionMode']] : null,
            ])),
            // What was said so far was summed up to make room: from here on the agent remembers the summary.
            'compact_boundary' => [[
                'type' => 'compact',
                'before' => is_numeric($line['compact_metadata']['pre_tokens'] ?? null) ? (int) $line['compact_metadata']['pre_tokens'] : null,
                'after' => is_numeric($line['compact_metadata']['post_tokens'] ?? null) ? (int) $line['compact_metadata']['post_tokens'] : null,
            ]],
            // The service did not answer and the CLI tries again by itself: the wait has a reason.
            'api_retry' => [[
                'type' => 'status',
                'status' => 'retry',
                'attempt' => is_numeric($line['attempt'] ?? null) ? (int) $line['attempt'] : null,
                'of' => is_numeric($line['max_retries'] ?? null) ? (int) $line['max_retries'] : null,
            ]],
            'task_started' => [$this->task($line, 'started')],
            'task_progress' => [$this->task($line, 'progress')],
            'task_notification' => [$this->task($line, 'finished')],
            'local_command_output' => $this->told($line['content'] ?? null, 'info'),
            'informational' => ($line['level'] ?? 'info') === 'info' ? [] : $this->told($line['content'] ?? null, ($line['level'] ?? null) === 'warning' ? 'warn' : 'info'),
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
     * What the CLI says outside a reply — what `/usage` printed, a warning.
     *
     * @return list<array<string, mixed>>
     */
    protected function told(mixed $said, string $level): array
    {
        $text = is_string($said) ? trim(Ansi::strip((string) preg_replace('/<\/?local-command-std(?:out|err)>/', '', $said))) : '';

        return $text === '' ? [] : [['type' => 'notice', 'level' => $level, 'text' => mb_substr($text, 0, 4000)]];
    }

    /**
     * A subagent, or a command left running in the background: it starts,
     * goes on, and ends on its own time.
     *
     * @param  array<string, mixed>  $line
     * @return array<string, mixed>
     */
    protected function task(array $line, string $phase): array
    {
        $usage = is_array($line['usage'] ?? null) ? $line['usage'] : [];

        return array_filter([
            'type' => 'task',
            'phase' => $phase,
            'id' => is_string($line['task_id'] ?? null) ? $line['task_id'] : null,
            'tool' => is_string($line['tool_use_id'] ?? null) ? $line['tool_use_id'] : null,
            'text' => is_string($line['description'] ?? null) ? mb_substr($line['description'], 0, 300) : null,
            'status' => is_string($line['status'] ?? null) ? $line['status'] : null,
            'summary' => is_string($line['summary'] ?? null) ? mb_substr($line['summary'], 0, 8000) : null,
            'background' => is_bool($line['is_backgrounded'] ?? null) ? $line['is_backgrounded'] : null,
            'last' => is_string($line['last_tool_name'] ?? null) ? AgentTools::label($line['last_tool_name']) : null,
            'tools' => is_numeric($usage['tool_uses'] ?? null) ? (int) $usage['tool_uses'] : null,
            'tokens' => is_numeric($usage['total_tokens'] ?? null) ? (int) $usage['total_tokens'] : null,
        ], static fn (mixed $value): bool => $value !== null);
    }

    /**
     * @param  array<string, mixed>  $line
     * @return list<string>
     */
    protected function commands(array $line): array
    {
        $terminal = is_array($line['terminal_slash_commands'] ?? null) ? $line['terminal_slash_commands'] : [];

        return array_slice(array_values(array_filter(
            is_array($line['slash_commands'] ?? null) ? $line['slash_commands'] : [],
            static fn (mixed $name): bool => is_string($name) && preg_match('/^[A-Za-z0-9][A-Za-z0-9._:-]{0,80}$/', $name) === 1 && ! in_array($name, $terminal, true)
        )), 0, 200);
    }

    /**
     * @param  array<string, mixed>  $line
     * @return list<string>
     */
    protected function unreachable(array $line): array
    {
        $names = [];

        foreach (is_array($line['mcp_servers'] ?? null) ? $line['mcp_servers'] : [] as $server) {
            if (is_array($server) && is_string($server['name'] ?? null) && ($server['status'] ?? null) === 'failed') {
                $names[] = mb_substr($server['name'], 0, 80);
            }
        }

        return array_slice($names, 0, 20);
    }

    /**
     * How full the conversation is: what the last answer read and wrote, or
     * what a compaction left. A subagent has a context of its own; and what
     * a turn adds up is what it cost, not what the model holds.
     *
     * @param  array<string, mixed>  $line
     */
    protected function measure(array $line): void
    {
        $type = $line['type'] ?? null;

        if ($type === 'system' && ($line['subtype'] ?? null) === 'init' && is_string($line['model'] ?? null)) {
            $this->model = $line['model'];
        }

        if ($type === 'system' && ($line['subtype'] ?? null) === 'compact_boundary') {
            $left = $line['compact_metadata']['post_tokens'] ?? null;
            $this->context = is_numeric($left) ? (int) $left : null;
        }

        $usage = $type === 'assistant' && ($line['parent_tool_use_id'] ?? null) === null && ($line['message']['model'] ?? null) !== '<synthetic>'
            ? ($line['message']['usage'] ?? null)
            : null;

        if (is_array($usage)) {
            $this->context = (int) array_sum(array_map(
                static fn (string $key): int => (int) ($usage[$key] ?? 0),
                ['input_tokens', 'cache_read_input_tokens', 'cache_creation_input_tokens', 'output_tokens']
            ));
        }
    }

    /**
     * What the model can hold, as the end of a turn tells it. Several may
     * have worked, a subagent on a smaller one: the session's own counts,
     * the widest when it is not named.
     *
     * @param  array<string, mixed>  $line
     */
    protected function window(array $line): ?int
    {
        $windows = [];

        foreach (is_array($line['modelUsage'] ?? null) ? $line['modelUsage'] : [] as $model => $usage) {
            if (is_array($usage) && is_numeric($usage['contextWindow'] ?? null) && (int) $usage['contextWindow'] > 0) {
                $windows[(string) $model] = (int) $usage['contextWindow'];
            }
        }

        return $windows === [] ? null : ($windows[$this->model ?? ''] ?? max($windows));
    }

    /**
     * What is being written, a piece at a time: the reply, the reasoning,
     * the tool about to be called — its name comes well before its input is
     * whole, and a long file takes its time.
     *
     * @param  array<string, mixed>  $line
     * @return list<array<string, mixed>>
     */
    protected function delta(array $line): array
    {
        // What a subagent writes is its own: it is not typed out in the chat.
        if (($line['parent_tool_use_id'] ?? null) !== null) {
            return [];
        }

        $event = is_array($line['event'] ?? null) ? $line['event'] : [];
        $delta = is_array($event['delta'] ?? null) ? $event['delta'] : [];
        $block = is_array($event['content_block'] ?? null) ? $event['content_block'] : [];

        if (($event['type'] ?? null) === 'content_block_start' && ($block['type'] ?? null) === 'tool_use' && is_string($block['id'] ?? null) && is_string($block['name'] ?? null)) {
            return [array_merge(AgentTools::call($block['id'], $block['name'], []), ['partial' => true])];
        }

        if (($event['type'] ?? null) !== 'content_block_delta') {
            return [];
        }

        return match (true) {
            ($delta['type'] ?? null) === 'text_delta' && is_string($delta['text'] ?? null) && $delta['text'] !== '' => [['type' => 'delta', 'text' => $delta['text']]],
            ($delta['type'] ?? null) === 'thinking_delta' && is_string($delta['thinking'] ?? null) && $delta['thinking'] !== '' => [['type' => 'delta', 'thinking' => true, 'text' => $delta['thinking']]],
            default => [],
        };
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

        // What a command of the CLI itself printed (`/usage`); a compaction tells of itself.
        if (is_array($line['local_command_run'] ?? null) && is_string($message['content'] ?? null)) {
            return ($line['local_command_run']['command'] ?? null) === 'compact' ? [] : $this->told($message['content'], 'info');
        }

        $results = array_values(array_filter(
            is_array($message['content'] ?? null) ? $message['content'] : [],
            static fn (mixed $block): bool => is_array($block) && ($block['type'] ?? null) === 'tool_result'
        ));

        return array_map(fn (array $block): array => array_merge(
            AgentTools::result(
                is_string($block['tool_use_id'] ?? null) ? $block['tool_use_id'] : null,
                AgentTools::text($block['content'] ?? null),
                ($block['is_error'] ?? false) === true,
                $parent
            ),
            // One result a line is what the CLI writes: its structured output speaks of that one.
            count($results) === 1 ? $this->details($line['tool_use_result'] ?? null) : [],
            array_filter(['images' => AgentTools::images($block['content'] ?? null)])
        ), $results);
    }

    /**
     * What the text of a result does not say: the diff an edit made, with
     * the lines where they really are, and whether the file is new.
     *
     * @return array<string, mixed>
     */
    protected function details(mixed $output): array
    {
        if (! is_array($output)) {
            return [];
        }

        $details = [];
        $left = self::DIFF_LINES;
        $added = 0;
        $removed = 0;
        $diff = [];

        foreach (is_array($output['structuredPatch'] ?? null) ? $output['structuredPatch'] : [] as $hunk) {
            $lines = array_values(array_filter(is_array($hunk) && is_array($hunk['lines'] ?? null) ? $hunk['lines'] : [], 'is_string'));

            foreach ($lines as $text) {
                $added += str_starts_with($text, '+') ? 1 : 0;
                $removed += str_starts_with($text, '-') ? 1 : 0;
            }

            if ($left > 0 && $lines !== []) {
                $diff[] = [
                    'old' => max(1, (int) ($hunk['oldStart'] ?? 1)),
                    'new' => max(1, (int) ($hunk['newStart'] ?? 1)),
                    'lines' => array_map(static fn (string $text): string => mb_strlen($text) > self::DIFF_WIDTH ? mb_substr($text, 0, self::DIFF_WIDTH).'…' : $text, array_slice($lines, 0, $left)),
                ];
            }

            $left -= count($lines);
        }

        if ($diff !== []) {
            $details = ['diff' => $diff, 'added' => $added, 'removed' => $removed];

            if ($left < 0) {
                $details['diff_cut'] = -$left;
            }
        }

        if (($output['type'] ?? null) === 'create') {
            $details['created'] = true;
        }

        // The number the task list gave a new task: what later changes call it by.
        if (is_scalar($output['task']['id'] ?? null)) {
            $details['task'] = (string) $output['task']['id'];
        }

        return $details;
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
