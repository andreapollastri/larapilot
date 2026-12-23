<?php

declare(strict_types=1);

namespace Larapilot\Services\Agent;

/**
 * A tool call as the chat shows it. Each agent names its tools its own way
 * — `Bash`, `shellToolCall`, `command_execution` — and the chat reads one
 * line for each: what kind of thing it is, its name, and the command, the
 * file, the pattern, or the page it is about.
 */
final class AgentTools
{
    /** The most of one value of a tool's input the chat keeps, in characters. */
    public const VALUE_LIMIT = 6000;

    /** The most of a tool's result the chat keeps, in characters. */
    public const RESULT_LIMIT = 12000;

    /** The most pictures of one result the chat keeps. */
    public const IMAGES_PER_RESULT = 4;

    /**
     * The event of a tool call.
     *
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    public static function call(?string $id, string $name, array $input, ?string $parent = null): array
    {
        $kind = self::kind($name);

        return array_filter([
            'type' => 'tool',
            'id' => $id ?? 'tool_'.bin2hex(random_bytes(6)),
            'name' => $name,
            'kind' => $kind,
            'label' => self::label($name),
            'summary' => mb_substr(self::summary($kind, $name, $input), 0, 400),
            'input' => self::trimmed($input),
            'parent' => $parent,
        ], static fn (mixed $value): bool => $value !== null);
    }

    /**
     * The event of what a tool answered.
     *
     * @return array<string, mixed>
     */
    public static function result(?string $id, string $text, bool $error, ?string $parent = null): array
    {
        $text = rtrim($text);
        $length = mb_strlen($text);

        return array_filter([
            'type' => 'tool_result',
            'id' => $id,
            'text' => $length > self::RESULT_LIMIT ? mb_substr($text, 0, self::RESULT_LIMIT)."\n… (".number_format($length - self::RESULT_LIMIT).' more characters)' : $text,
            'error' => $error,
            'parent' => $parent,
        ], static fn (mixed $value): bool => $value !== null);
    }

    /**
     * The pictures a tool gave back — a screenshot, a drawing it read.
     *
     * @return list<array{media_type: string, data: string}>
     */
    public static function images(mixed $content): array
    {
        $images = [];

        foreach (is_array($content) ? $content : [] as $part) {
            $source = is_array($part) && ($part['type'] ?? null) === 'image' && is_array($part['source'] ?? null) ? $part['source'] : [];

            if (($source['type'] ?? null) === 'base64' && is_string($source['media_type'] ?? null) && is_string($source['data'] ?? null) && $source['data'] !== '') {
                $images[] = ['media_type' => $source['media_type'], 'data' => $source['data']];
            }
        }

        return array_slice($images, 0, self::IMAGES_PER_RESULT);
    }

    /**
     * What kind of thing a tool does: the chat draws an icon for it.
     */
    public static function kind(string $name): string
    {
        $plain = strtolower(preg_replace('/(ToolCall|_tool_call)$/', '', $name) ?? $name);

        return match (true) {
            str_starts_with($plain, 'mcp__'), $plain === 'mcp' => 'mcp',
            in_array($plain, ['bash', 'shell', 'command_execution', 'run_terminal_cmd', 'terminal', 'bashoutput', 'killshell', 'killbash'], true) => 'shell',
            in_array($plain, ['read', 'read_file', 'notebookread'], true) => 'read',
            in_array($plain, ['edit', 'multiedit', 'str_replace', 'search_replace', 'notebookedit', 'apply_patch'], true) => 'edit',
            in_array($plain, ['write', 'write_file', 'file_change', 'delete', 'delete_file'], true) => 'write',
            in_array($plain, ['grep', 'glob', 'ls', 'list', 'search', 'codebase_search', 'file_search', 'semsearch', 'toolsearch'], true) => 'search',
            in_array($plain, ['webfetch', 'websearch', 'web_search', 'web_fetch', 'fetch'], true) => 'web',
            in_array($plain, ['task', 'agent', 'subagent'], true) => 'task',
            in_array($plain, ['todowrite', 'todo', 'todo_list', 'update_plan', 'updatetodos', 'taskcreate', 'taskupdate', 'tasklist', 'taskget'], true) => 'todo',
            $plain === 'askuserquestion' => 'question',
            $plain === 'exitplanmode' => 'plan',
            $plain === 'skill' => 'skill',
            default => 'tool',
        };
    }

    /**
     * The name of a tool as the chat shows it: the agent's own as it is, an
     * MCP tool as "server · tool".
     */
    public static function label(string $name): string
    {
        if (preg_match('/^mcp__(.+?)__(.+)$/', $name, $match) === 1) {
            return $match[1].' · '.str_replace('_', ' ', $match[2]);
        }

        return match (strtolower($name)) {
            'command_execution', 'shell' => 'Shell',
            'file_change' => 'Edit',
            'web_search' => 'Web search',
            'todo_list', 'todo', 'todowrite', 'update_plan' => 'To-do',
            default => ucfirst(str_replace('_', ' ', preg_replace('/(ToolCall|_tool_call)$/', '', $name) ?? $name)),
        };
    }

    /**
     * One line for a tool call: the command, the file, the pattern, the
     * page, or what a subagent was asked to do.
     *
     * @param  array<string, mixed>  $input
     */
    public static function summary(string $kind, string $name, array $input): string
    {
        $first = static function (string ...$keys) use ($input): string {
            foreach ($keys as $key) {
                $value = $input[$key] ?? null;

                if (is_string($value) && $value !== '') {
                    return $value;
                }

                if (is_array($value) && $value !== [] && array_is_list($value) && count(array_filter($value, 'is_string')) === count($value)) {
                    return implode(' ', $value);
                }
            }

            return '';
        };

        return match ($kind) {
            'shell' => $first('command', 'cmd', 'script', 'bash_id', 'shell_id'),
            'read', 'edit' => $first('file_path', 'path', 'target_file', 'notebook_path', 'filePath'),
            'write' => $first('file_path', 'path', 'target_file', 'filePath') ?: self::changes($input),
            'search' => $first('pattern', 'query', 'globPattern', 'glob_pattern', 'glob', 'path', 'target_directory'),
            'web' => $first('url', 'query'),
            'task' => trim($first('description').(is_string($input['subagent_type'] ?? null) ? ' · '.$input['subagent_type'] : '')),
            'skill' => $first('skill', 'command', 'name'),
            'question' => implode(' · ', array_filter(array_map(
                static fn (mixed $question): string => is_array($question) && is_string($question['header'] ?? null) ? $question['header'] : '',
                is_array($input['questions'] ?? null) ? $input['questions'] : []
            ))),
            'todo', 'plan' => '',
            default => $input === [] ? '' : mb_substr((string) json_encode($input, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE), 0, 160),
        };
    }

    /**
     * The files a change touches, for an agent that reports them together.
     *
     * @param  array<string, mixed>  $input
     */
    public static function changes(array $input): string
    {
        $paths = [];

        foreach (is_array($input['changes'] ?? null) ? $input['changes'] : [] as $key => $change) {
            $path = is_array($change) && is_string($change['path'] ?? null) ? $change['path'] : (is_string($key) ? $key : null);

            if ($path !== null) {
                $paths[] = $path.(is_array($change) && is_string($change['kind'] ?? null) ? ' ('.$change['kind'].')' : '');
            }
        }

        return implode(', ', $paths);
    }

    /**
     * The input of a tool with its long values cut: a file written whole
     * is not kept twice, in the project and in the chat.
     *
     * @param  array<array-key, mixed>  $input
     * @return array<array-key, mixed>
     */
    public static function trimmed(array $input, int $depth = 0): array
    {
        $trimmed = [];
        $kept = 0;

        foreach ($input as $key => $value) {
            if (++$kept > 60) {
                $trimmed['…'] = (count($input) - 60).' more';

                break;
            }

            if (is_string($value) && mb_strlen($value) > self::VALUE_LIMIT) {
                $value = mb_substr($value, 0, self::VALUE_LIMIT)."\n… (".number_format(mb_strlen($value) - self::VALUE_LIMIT).' more characters)';
            } elseif (is_array($value)) {
                $value = $depth >= 4 ? '…' : self::trimmed($value, $depth + 1);
            }

            $trimmed[$key] = $value;
        }

        return $trimmed;
    }

    /**
     * What a tool answered, as text: a string as it is, blocks of text
     * joined, anything else as JSON.
     */
    public static function text(mixed $content): string
    {
        if (is_string($content)) {
            return $content;
        }

        if ($content === null) {
            return '';
        }

        if (is_array($content) && array_is_list($content)) {
            $parts = [];

            foreach ($content as $part) {
                if (is_array($part) && ($part['type'] ?? null) === 'text' && is_string($part['text'] ?? null)) {
                    $parts[] = $part['text'];
                } elseif (is_array($part) && ($part['type'] ?? null) === 'image') {
                    $parts[] = '[image]';
                } elseif (is_string($part)) {
                    $parts[] = $part;
                }
            }

            if ($parts !== []) {
                return implode("\n", $parts);
            }
        }

        return (string) json_encode($content, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    }
}
