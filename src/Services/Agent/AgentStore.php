<?php

declare(strict_types=1);

namespace Larapilot\Services\Agent;

use Larapilot\Support\AtomicFile;
use Larapilot\Support\FileLock;

/**
 * The conversations of the chat, on disk: one folder each under
 * `.larapilot/agent/conversations/`, out of Git.
 *
 *   - `meta.json`      what the conversation is: its agent, model and mode,
 *                      the session of the CLI to resume, whether a turn runs,
 *                      and what the agent is waiting to be told;
 *   - `events.ndjson`  everything said and done, one JSON line each, only
 *                      ever appended — the page reads it from where it left;
 *   - `inbox/`         what the page asks of the runner: a message, an
 *                      answer, a stop — one file each, taken in order;
 *   - `runner.lock`    held by the one process that drives the agent;
 *   - `runner.beat`    touched by it every second, while it lives.
 *
 * The page and the runner are two processes that never talk but through
 * these files, so neither waits for the other.
 */
class AgentStore
{
    /** Seconds without a beat after which a runner is taken for gone. */
    public const BEAT_TTL = 6;

    /** The most one read of the events gives back, in bytes. */
    protected const READ_LIMIT = 2_097_152;

    public function __construct(
        protected AgentSettings $settings,
    ) {}

    public function root(): string
    {
        return $this->settings->directory().'/conversations';
    }

    public static function valid(string $id): bool
    {
        return preg_match('/^[a-f0-9]{16}$/', $id) === 1;
    }

    public function directory(string $id): string
    {
        if (! self::valid($id)) {
            throw new \InvalidArgumentException('Not a conversation.');
        }

        return $this->root().'/'.$id;
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @return array<string, mixed>
     */
    public function create(array $attributes): array
    {
        $id = bin2hex(random_bytes(8));
        $now = now()->toIso8601String();
        $meta = $this->shape(array_merge($attributes, ['id' => $id, 'created_at' => $now, 'updated_at' => $now]));

        $this->write($id, $meta);
        $this->settings->ignore();

        return $meta;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function find(string $id): ?array
    {
        if (! self::valid($id)) {
            return null;
        }

        $path = $this->directory($id).'/meta.json';
        $meta = is_file($path) ? json_decode((string) @file_get_contents($path), true) : null;

        return is_array($meta) && ($meta['discarded'] ?? false) !== true ? $this->shape($meta) : null;
    }

    /**
     * Take a conversation out of sight at once; its folder goes when the
     * runner that may still hold it lets go (`delete`).
     */
    public function discard(string $id): void
    {
        if (! self::valid($id) || ! is_file($this->directory($id).'/meta.json')) {
            return;
        }

        FileLock::withLock($this->directory($id).'/meta.json', function () use ($id): void {
            $this->write($id, ['id' => $id, 'discarded' => true]);
        });
    }

    public function discarded(string $id): bool
    {
        if (! self::valid($id)) {
            return false;
        }

        $path = $this->directory($id).'/meta.json';
        $meta = is_file($path) ? json_decode((string) @file_get_contents($path), true) : null;

        return ! is_array($meta) || ($meta['discarded'] ?? false) === true;
    }

    /**
     * Every conversation, the one last touched first.
     *
     * @return list<array<string, mixed>>
     */
    public function all(): array
    {
        $conversations = [];

        foreach (glob($this->root().'/*/meta.json') ?: [] as $file) {
            $meta = $this->find(basename(dirname($file)));

            if ($meta !== null) {
                $conversations[] = $meta;
            }
        }

        usort($conversations, static fn (array $a, array $b): int => strcmp((string) $b['updated_at'], (string) $a['updated_at']));

        return $conversations;
    }

    /**
     * Change a conversation: read, change, write, with nobody in between.
     *
     * @param  array<string, mixed>|callable(array<string, mixed>): array<string, mixed>  $changes
     * @return array<string, mixed>|null
     */
    public function update(string $id, array|callable $changes, bool $touch = false): ?array
    {
        if (! self::valid($id)) {
            return null;
        }

        return FileLock::withLock($this->directory($id).'/meta.json', function () use ($id, $changes, $touch): ?array {
            $meta = $this->find($id);

            if ($meta === null) {
                return null;
            }

            $meta = $this->shape(is_callable($changes) ? $changes($meta) : array_merge($meta, $changes));

            if ($touch) {
                $meta['updated_at'] = now()->toIso8601String();
            }

            $this->write($id, $meta);

            return $meta;
        });
    }

    /**
     * Remove a conversation and everything it kept.
     */
    public function delete(string $id): void
    {
        if (self::valid($id) && is_dir($this->directory($id))) {
            $this->remove($this->directory($id));
        }
    }

    /**
     * Add to what was said and done.
     *
     * @param  list<array<string, mixed>>  $events
     */
    public function append(string $id, array $events): void
    {
        if ($events === [] || ! is_dir($this->directory($id))) {
            return;
        }

        $lines = '';
        $at = (int) round(microtime(true) * 1000);

        foreach ($events as $event) {
            $line = json_encode(['at' => $at] + $event, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);

            if (is_string($line)) {
                $lines .= $line."\n";
            }
        }

        file_put_contents($this->directory($id).'/events.ndjson', $lines, FILE_APPEND | LOCK_EX);
    }

    /**
     * What was said and done from a place in the file on: whole lines only,
     * and the place to read from next.
     *
     * @return array{events: list<array<string, mixed>>, offset: int, more: bool}
     */
    public function read(string $id, int $offset = 0): array
    {
        $path = $this->directory($id).'/events.ndjson';

        clearstatcache(true, $path);
        $size = is_file($path) ? (int) filesize($path) : 0;

        if ($offset < 0 || $offset > $size) {
            $offset = 0;
        }

        if ($size === $offset) {
            return ['events' => [], 'offset' => $offset, 'more' => false];
        }

        $handle = fopen($path, 'rb');

        if ($handle === false) {
            return ['events' => [], 'offset' => $offset, 'more' => false];
        }

        fseek($handle, $offset);
        $chunk = (string) stream_get_contents($handle, self::READ_LIMIT);
        fclose($handle);

        $end = strrpos($chunk, "\n");

        if ($end === false) {
            // A line longer than one read, or one still being written.
            return ['events' => [], 'offset' => $offset, 'more' => false];
        }

        $events = [];

        foreach (explode("\n", substr($chunk, 0, $end)) as $line) {
            $event = $line === '' ? null : json_decode($line, true);

            if (is_array($event) && is_string($event['type'] ?? null)) {
                $events[] = $event;
            }
        }

        return ['events' => $events, 'offset' => $offset + $end + 1, 'more' => $offset + $end + 1 < $size];
    }

    /**
     * Ask something of the runner.
     *
     * @param  array<string, mixed>  $command
     */
    public function post(string $id, array $command): void
    {
        $name = sprintf('%017.6F-%s.json', microtime(true), bin2hex(random_bytes(3)));

        AtomicFile::write($this->directory($id).'/inbox/'.$name, (string) json_encode($command, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
    }

    /**
     * What was asked of the runner since it last looked, in order.
     *
     * @return list<array<string, mixed>>
     */
    public function take(string $id): array
    {
        $commands = [];
        $files = glob($this->directory($id).'/inbox/*.json') ?: [];
        sort($files);

        foreach ($files as $file) {
            $command = json_decode((string) @file_get_contents($file), true);
            @unlink($file);

            if (is_array($command) && is_string($command['type'] ?? null)) {
                $commands[] = $command;
            }
        }

        return $commands;
    }

    public function asked(string $id): bool
    {
        return (glob($this->directory($id).'/inbox/*.json') ?: []) !== [];
    }

    /**
     * Take the place of the runner of a conversation: the handle to keep
     * while it runs, or null when another process holds it.
     *
     * @return resource|null
     */
    public function lock(string $id, float $patience = 0.0)
    {
        $directory = $this->directory($id);

        if (! is_dir($directory)) {
            return null;
        }

        $handle = @fopen($directory.'/runner.lock', 'c');

        if ($handle === false) {
            return null;
        }

        $until = microtime(true) + $patience;

        do {
            if (flock($handle, LOCK_EX | LOCK_NB)) {
                return $handle;
            }

            usleep(50_000);
        } while (microtime(true) < $until);

        fclose($handle);

        return null;
    }

    /**
     * @param  resource  $handle
     */
    public function unlock($handle): void
    {
        @flock($handle, LOCK_UN);
        @fclose($handle);
    }

    /**
     * Whether a process holds the place of the runner right now.
     */
    public function locked(string $id): bool
    {
        $path = $this->directory($id).'/runner.lock';
        $handle = is_file($path) ? @fopen($path, 'c') : false;

        if ($handle === false) {
            return false;
        }

        $free = flock($handle, LOCK_EX | LOCK_NB);

        if ($free) {
            flock($handle, LOCK_UN);
        }

        fclose($handle);

        return ! $free;
    }

    public function beat(string $id): void
    {
        @touch($this->directory($id).'/runner.beat');
    }

    public function rest(string $id): void
    {
        @unlink($this->directory($id).'/runner.beat');
    }

    /**
     * Whether the runner gave a sign of life a moment ago.
     */
    public function alive(string $id): bool
    {
        $beat = $this->directory($id).'/runner.beat';

        clearstatcache(true, $beat);

        return is_file($beat) && time() - (int) filemtime($beat) <= self::BEAT_TTL;
    }

    /**
     * A conversation with every field it is read by, whatever the file held.
     *
     * @param  array<string, mixed>  $meta
     * @return array<string, mixed>
     */
    protected function shape(array $meta): array
    {
        $agent = is_string($meta['agent'] ?? null) && AgentCatalog::has($meta['agent']) ? $meta['agent'] : AgentCatalog::CLAUDE;
        $status = in_array($meta['status'] ?? null, ['idle', 'running', 'waiting'], true) ? $meta['status'] : 'idle';

        return [
            'id' => (string) ($meta['id'] ?? ''),
            'title' => mb_substr(trim((string) ($meta['title'] ?? '')), 0, 120),
            'agent' => $agent,
            'model' => AgentCatalog::model(is_string($meta['model'] ?? null) ? $meta['model'] : ''),
            'mode' => AgentCatalog::mode($agent, is_string($meta['mode'] ?? null) ? $meta['mode'] : null),
            'effort' => AgentCatalog::effort($agent, is_string($meta['effort'] ?? null) ? $meta['effort'] : null),
            // The session of the CLI, and the agent it belongs to: another agent cannot resume it.
            'session_id' => is_string($meta['session_id'] ?? null) && $meta['session_id'] !== '' ? $meta['session_id'] : null,
            'session_agent' => is_string($meta['session_agent'] ?? null) ? $meta['session_agent'] : null,
            'status' => $status,
            // What the agent waits to be told: permissions and questions, by their id.
            'pending' => array_values(array_filter(is_array($meta['pending'] ?? null) ? $meta['pending'] : [], 'is_array')),
            // What the person said the agent may always run, in the rule syntax of Claude Code.
            'rules' => array_values(array_unique(array_filter(is_array($meta['rules'] ?? null) ? $meta['rules'] : [], static fn (mixed $rule): bool => is_string($rule) && AgentRules::valid($rule)))),
            'turns' => max(0, (int) ($meta['turns'] ?? 0)),
            // How many tokens the conversation holds, of how many the model can.
            'context' => is_int($meta['context'] ?? null) ? $meta['context'] : null,
            'window' => is_int($meta['window'] ?? null) ? $meta['window'] : null,
            // What the agent is told with the next message: the files it knew were put back.
            'note' => is_string($meta['note'] ?? null) ? $meta['note'] : '',
            'launched_at' => is_int($meta['launched_at'] ?? null) ? $meta['launched_at'] : null,
            'actor' => is_string($meta['actor'] ?? null) ? $meta['actor'] : null,
            'created_at' => (string) ($meta['created_at'] ?? ''),
            'updated_at' => (string) ($meta['updated_at'] ?? ''),
        ];
    }

    /**
     * @param  array<string, mixed>  $meta
     */
    protected function write(string $id, array $meta): void
    {
        AtomicFile::write($this->directory($id).'/meta.json', json_encode($meta, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)."\n");
    }

    protected function remove(string $directory): void
    {
        foreach (scandir($directory) ?: [] as $entry) {
            if ($entry === '.' || $entry === '..') {
                continue;
            }

            $path = $directory.'/'.$entry;

            is_dir($path) && ! is_link($path) ? $this->remove($path) : @unlink($path);
        }

        @rmdir($directory);
    }
}
