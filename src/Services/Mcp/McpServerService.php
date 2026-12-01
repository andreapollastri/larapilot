<?php

declare(strict_types=1);

namespace Larapilot\Services\Mcp;

use InvalidArgumentException;
use Larapilot\Services\ConfigService;
use Larapilot\Support\AtomicFile;
use Symfony\Component\Process\ExecutableFinder;

/**
 * The MCP servers of the project: what each coding agent finds in its own
 * project file, read as one list — and written back to every agent at once
 * when a server is added or removed.
 *
 *   Claude Code   .mcp.json                  mcpServers  {command, args, env} · {type: http, url, headers}
 *   Cursor        .cursor/mcp.json           mcpServers  {command, args, env} · {url, headers}
 *   VS Code       .vscode/mcp.json           servers     {type: stdio, …}     · {type: http, url, headers}
 *   Gemini CLI    .gemini/settings.json      mcpServers  {command, args, env} · {httpUrl, headers}
 *   Junie         .junie/mcp/mcp.json        mcpServers  {command, args, env} · {url, headers}
 *   Kiro          .kiro/settings/mcp.json    mcpServers  {command, args, env} · {url, headers}
 *   OpenCode      opencode.json              mcp         {type: local, command: [], environment} · {type: remote, url, headers}
 *
 * An agent counts when its file exists, or when `boost.json` names it. A
 * file that is not valid JSON is never rewritten; every other key of a file
 * is kept as it was. Values of `env` and `headers` are secrets until shown
 * otherwise: the list masks them, unless they are references (`${VAR}`).
 */
class McpServerService
{
    public const NAME_PATTERN = '/^[A-Za-z0-9][A-Za-z0-9_.-]{0,63}$/';

    /**
     * @var array<string, array{label: string, path: string, key: string, style: string, boost: list<string>}>
     */
    public const AGENTS = [
        'claude' => ['label' => 'Claude Code', 'path' => '.mcp.json', 'key' => 'mcpServers', 'style' => 'claude', 'boost' => ['claude_code']],
        'cursor' => ['label' => 'Cursor', 'path' => '.cursor/mcp.json', 'key' => 'mcpServers', 'style' => 'cursor', 'boost' => ['cursor']],
        'vscode' => ['label' => 'VS Code', 'path' => '.vscode/mcp.json', 'key' => 'servers', 'style' => 'vscode', 'boost' => ['copilot', 'vscode']],
        'gemini' => ['label' => 'Gemini CLI', 'path' => '.gemini/settings.json', 'key' => 'mcpServers', 'style' => 'gemini', 'boost' => ['gemini']],
        'junie' => ['label' => 'Junie', 'path' => '.junie/mcp/mcp.json', 'key' => 'mcpServers', 'style' => 'cursor', 'boost' => ['junie', 'phpstorm']],
        'kiro' => ['label' => 'Kiro', 'path' => '.kiro/settings/mcp.json', 'key' => 'mcpServers', 'style' => 'cursor', 'boost' => ['kiro']],
        'opencode' => ['label' => 'OpenCode', 'path' => 'opencode.json', 'key' => 'mcp', 'style' => 'opencode', 'boost' => ['opencode']],
    ];

    public function __construct(protected ConfigService $config) {}

    /**
     * The agents of the project: whose file exists, or whom `boost.json` names.
     *
     * @return list<array{key: string, label: string, path: string, exists: bool, boost: bool, valid: bool, count: int}>
     */
    public function agents(bool $all = false): array
    {
        $boost = $this->boostAgents();
        $agents = [];

        foreach (self::AGENTS as $key => $agent) {
            $path = $this->path($key);
            $exists = is_file($path);
            $named = array_intersect($agent['boost'], $boost) !== [];

            if (! $all && ! $exists && ! $named) {
                continue;
            }

            $document = $exists ? $this->read($key) : [];

            $agents[] = [
                'key' => $key,
                'label' => $agent['label'],
                'path' => $agent['path'],
                'exists' => $exists,
                'boost' => $named,
                'valid' => $document !== null,
                'count' => is_array($document) && is_array($document[$agent['key']] ?? null) ? count($document[$agent['key']]) : 0,
            ];
        }

        return $agents;
    }

    /**
     * Every server of every agent, by name: its definition (from the first
     * agent that has it), the agents that list it, and whether they agree.
     *
     * @return list<array{name: string, transport: string, command: string|null, args: list<string>, url: string|null, env: array<string, string>, headers: array<string, string>, agents: list<string>, differs: bool, kind: string|null, found: bool|null}>
     */
    public function servers(bool $mask = true): array
    {
        $servers = [];

        foreach ($this->agents() as $agent) {
            if (! $agent['exists'] || ! $agent['valid']) {
                continue;
            }

            foreach ($this->entries($agent['key']) as $name => $definition) {
                if (! isset($servers[$name])) {
                    $servers[$name] = ['definition' => $definition, 'agents' => [], 'differs' => false];
                } elseif (self::fingerprint($servers[$name]['definition']) !== self::fingerprint($definition)) {
                    $servers[$name]['differs'] = true;
                }

                $servers[$name]['agents'][] = $agent['key'];
            }
        }

        ksort($servers, SORT_NATURAL | SORT_FLAG_CASE);
        $list = [];

        foreach ($servers as $name => $server) {
            $definition = $server['definition'];

            $list[] = [
                'name' => (string) $name,
                'transport' => $definition['transport'],
                'command' => $definition['command'],
                'args' => $definition['args'],
                'url' => $definition['url'],
                'env' => $mask ? self::mask($definition['env']) : $definition['env'],
                'headers' => $mask ? self::mask($definition['headers']) : $definition['headers'],
                'agents' => $server['agents'],
                'differs' => $server['differs'],
                'kind' => self::kind((string) $name, $definition),
                'found' => $definition['transport'] === 'stdio' ? $this->executableFound((string) $definition['command']) : null,
            ];
        }

        return $list;
    }

    /**
     * Add a server — or replace the one of that name — in the files of the
     * agents given (every agent of the project when none is), creating a
     * file that does not exist yet.
     *
     * @param  array{transport?: string, command?: string|null, args?: list<string>, url?: string|null, env?: array<string, string>, headers?: array<string, string>}  $definition
     * @param  list<string>  $agents
     * @return list<string> the agents written
     *
     * @throws InvalidArgumentException when the name, the definition, or an agent is not acceptable
     */
    public function add(string $name, array $definition, array $agents = []): array
    {
        $name = self::assertName($name);
        $definition = self::normalizeInput($definition);
        $targets = $this->targets($agents);

        foreach ($targets as $key) {
            if ($this->read($key) === null) {
                throw new InvalidArgumentException(self::AGENTS[$key]['path'].' is not valid JSON: fix it by hand first, Larapilot does not rewrite it.');
            }
        }

        foreach ($targets as $key) {
            $document = $this->readRaw($key) ?? new \stdClass;
            $section = self::AGENTS[$key]['key'];

            if (! isset($document->{$section}) || ! is_object($document->{$section})) {
                $document->{$section} = new \stdClass;
            }

            $document->{$section}->{$name} = self::objects($this->encode($key, $definition));

            $this->write($key, $document);
        }

        return $targets;
    }

    /**
     * Remove a server from the agents given (every agent that lists it when
     * none is). The agents it was removed from.
     *
     * @param  list<string>  $agents
     * @return list<string>
     *
     * @throws InvalidArgumentException
     */
    public function remove(string $name, array $agents = []): array
    {
        $name = self::assertName($name);
        $removed = [];

        foreach ($agents === [] ? array_column($this->agents(), 'key') : $this->targets($agents) as $key) {
            $document = $this->readRaw($key);
            $section = self::AGENTS[$key]['key'];

            if ($document === null || ! isset($document->{$section}) || ! is_object($document->{$section}) || ! property_exists($document->{$section}, $name)) {
                continue;
            }

            unset($document->{$section}->{$name});

            $this->write($key, $document);
            $removed[] = $key;
        }

        return $removed;
    }

    /**
     * The server Larapilot itself is, as an agent on this machine starts it.
     *
     * @return array{transport: string, command: string, args: list<string>, url: null, env: array<string, string>, headers: array<string, string>}
     */
    public function larapilotDefinition(): array
    {
        $parts = preg_split('/\s+/', trim($this->config->artisanCommand())) ?: ['php', 'artisan'];
        $command = (string) array_shift($parts);

        return [
            'transport' => 'stdio',
            'command' => $command,
            'args' => [...$parts, 'mcp:start', 'larapilot'],
            'url' => null,
            'env' => [],
            'headers' => [],
        ];
    }

    /**
     * What the context of a skill says of the MCP servers: their names, how
     * they run, which agents have them.
     *
     * @return array{servers: list<array{name: string, transport: string, agents: list<string>, kind: string|null}>, agents: list<string>}
     */
    public function summary(): array
    {
        return [
            'servers' => array_map(static fn (array $server): array => [
                'name' => $server['name'],
                'transport' => $server['transport'],
                'agents' => $server['agents'],
                'kind' => $server['kind'],
            ], $this->servers()),
            'agents' => array_column(array_filter($this->agents(), static fn (array $agent): bool => $agent['exists']), 'key'),
        ];
    }

    // ---- the files ----

    public function path(string $agent): string
    {
        return rtrim($this->config->projectRoot(), '/\\').'/'.self::AGENTS[$agent]['path'];
    }

    /**
     * The decoded file of an agent: an empty document when there is none,
     * null when it is not valid JSON.
     *
     * @return array<string, mixed>|null
     */
    public function read(string $agent): ?array
    {
        $path = $this->path($agent);

        if (! is_file($path)) {
            return [];
        }

        $text = trim((string) file_get_contents($path));

        if ($text === '') {
            return [];
        }

        $decoded = json_decode($text, true);

        return is_array($decoded) ? $decoded : null;
    }

    /**
     * The servers of one agent, each in the shape of every agent.
     *
     * @return array<string, array{transport: string, command: string|null, args: list<string>, url: string|null, env: array<string, string>, headers: array<string, string>}>
     */
    public function entries(string $agent): array
    {
        $document = $this->read($agent);
        $section = self::AGENTS[$agent]['key'];
        $entries = [];

        foreach (is_array($document) && is_array($document[$section] ?? null) ? $document[$section] : [] as $name => $entry) {
            if (is_string($name) && is_array($entry)) {
                $entries[$name] = $this->decode($agent, $entry);
            }
        }

        return $entries;
    }

    /**
     * The file of an agent as objects, so that an empty `{}` anywhere in it
     * stays `{}` when it is written back: a new document when there is
     * none, null when it is not a JSON object.
     */
    protected function readRaw(string $agent): ?\stdClass
    {
        $path = $this->path($agent);
        $text = is_file($path) ? trim((string) file_get_contents($path)) : '';

        if ($text === '') {
            return new \stdClass;
        }

        $decoded = json_decode($text, false);

        return $decoded instanceof \stdClass ? $decoded : null;
    }

    /**
     * Maps as objects, lists as arrays — what JSON means by each.
     */
    protected static function objects(mixed $value): mixed
    {
        if (! is_array($value)) {
            return $value;
        }

        if ($value !== [] && array_is_list($value)) {
            return array_map(static fn (mixed $item): mixed => self::objects($item), $value);
        }

        if ($value === []) {
            return [];
        }

        $object = new \stdClass;

        foreach ($value as $key => $item) {
            $object->{$key} = self::objects($item);
        }

        return $object;
    }

    protected function write(string $agent, \stdClass $document): void
    {
        $path = $this->path($agent);

        if (! is_dir(dirname($path))) {
            mkdir(dirname($path), 0755, true);
        }

        $indent = '    ';

        if (is_file($path) && preg_match('/^\{\R([ \t]+)"/', (string) file_get_contents($path), $match) === 1) {
            $indent = $match[1];
        }

        $json = (string) json_encode($document, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

        if ($indent !== '    ') {
            $json = (string) preg_replace_callback('/^( {4})+/m', static fn (array $spaces): string => str_repeat($indent, intdiv(strlen($spaces[0]), 4)), $json);
        }

        AtomicFile::write($path, $json."\n");
    }

    // ---- one entry, both ways ----

    /**
     * @param  array<string, mixed>  $entry
     * @return array{transport: string, command: string|null, args: list<string>, url: string|null, env: array<string, string>, headers: array<string, string>}
     */
    protected function decode(string $agent, array $entry): array
    {
        $style = self::AGENTS[$agent]['style'];
        $url = null;
        $command = null;
        $args = [];

        if ($style === 'opencode') {
            $parts = is_array($entry['command'] ?? null) ? array_values(array_filter($entry['command'], 'is_string')) : [];
            $command = $parts[0] ?? null;
            $args = array_slice($parts, 1);
            $url = is_string($entry['url'] ?? null) ? $entry['url'] : null;
            $env = $entry['environment'] ?? [];
        } else {
            $command = is_string($entry['command'] ?? null) ? $entry['command'] : null;
            $args = is_array($entry['args'] ?? null) ? array_values(array_map('strval', array_filter($entry['args'], 'is_scalar'))) : [];
            $url = is_string($entry['url'] ?? null) ? $entry['url'] : (is_string($entry['httpUrl'] ?? null) ? $entry['httpUrl'] : (is_string($entry['serverUrl'] ?? null) ? $entry['serverUrl'] : null));
            $env = $entry['env'] ?? [];
        }

        $type = strtolower((string) ($entry['type'] ?? ''));
        $transport = $url !== null ? (in_array($type, ['sse'], true) || str_ends_with(rtrim($url, '/'), '/sse') ? 'sse' : 'http') : 'stdio';

        return [
            'transport' => $transport,
            'command' => $url === null ? $command : null,
            'args' => $url === null ? $args : [],
            'url' => $url,
            'env' => self::stringMap($env),
            'headers' => self::stringMap($entry['headers'] ?? ($entry['requestInit']['headers'] ?? [])),
        ];
    }

    /**
     * @param  array{transport: string, command: string|null, args: list<string>, url: string|null, env: array<string, string>, headers: array<string, string>}  $definition
     * @return array<string, mixed>
     */
    protected function encode(string $agent, array $definition): array
    {
        $style = self::AGENTS[$agent]['style'];
        $remote = $definition['transport'] !== 'stdio';

        if ($style === 'opencode') {
            return $remote
                ? array_filter(['type' => 'remote', 'url' => $definition['url'], 'headers' => $definition['headers'] ?: null, 'enabled' => true], static fn (mixed $value): bool => $value !== null)
                : array_filter(['type' => 'local', 'command' => [$definition['command'], ...$definition['args']], 'environment' => $definition['env'] ?: null, 'enabled' => true], static fn (mixed $value): bool => $value !== null);
        }

        if ($remote) {
            $entry = match ($style) {
                'claude', 'vscode' => ['type' => $definition['transport'], 'url' => $definition['url']],
                'gemini' => $definition['transport'] === 'sse' ? ['url' => $definition['url']] : ['httpUrl' => $definition['url']],
                default => ['url' => $definition['url']],
            };

            if ($definition['headers'] !== []) {
                $entry['headers'] = $definition['headers'];
            }

            return $entry;
        }

        $entry = $style === 'vscode' ? ['type' => 'stdio'] : [];
        $entry['command'] = $definition['command'];
        $entry['args'] = $definition['args'];

        if ($definition['env'] !== []) {
            $entry['env'] = $definition['env'];
        }

        return $entry;
    }

    // ---- what is acceptable ----

    /**
     * @throws InvalidArgumentException
     */
    public static function assertName(string $name): string
    {
        $name = trim($name);

        if (preg_match(self::NAME_PATTERN, $name) !== 1) {
            throw new InvalidArgumentException('A server name is letters, digits, and . _ -, starts with a letter or a digit, and has at most 64 characters.');
        }

        return $name;
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array{transport: string, command: string|null, args: list<string>, url: string|null, env: array<string, string>, headers: array<string, string>}
     *
     * @throws InvalidArgumentException
     */
    public static function normalizeInput(array $input): array
    {
        $url = trim((string) ($input['url'] ?? ''));
        $command = trim((string) ($input['command'] ?? ''));
        $transport = strtolower(trim((string) ($input['transport'] ?? ($url !== '' ? 'http' : 'stdio'))));

        if (! in_array($transport, ['stdio', 'http', 'sse'], true)) {
            throw new InvalidArgumentException('The transport is stdio, http, or sse.');
        }

        $args = [];

        foreach ((array) ($input['args'] ?? []) as $arg) {
            if (is_scalar($arg) && trim((string) $arg) !== '') {
                $args[] = (string) $arg;
            }
        }

        $env = self::stringMap($input['env'] ?? []);
        $headers = self::stringMap($input['headers'] ?? []);

        if ($transport === 'stdio') {
            if ($command === '' || preg_match('/[\r\n\0]/', $command) === 1) {
                throw new InvalidArgumentException('A local (stdio) server needs the command that starts it, such as npx or php.');
            }

            return ['transport' => 'stdio', 'command' => $command, 'args' => $args, 'url' => null, 'env' => $env, 'headers' => []];
        }

        if (preg_match('#^https?://[^\s/$.?\#][^\s]*$#i', $url) !== 1) {
            throw new InvalidArgumentException('A remote server needs its http(s) URL, such as https://mcp.linear.app/mcp.');
        }

        return ['transport' => $transport, 'command' => null, 'args' => [], 'url' => $url, 'env' => [], 'headers' => $headers];
    }

    /**
     * `KEY=value` lines (or a map) as a map of strings.
     *
     * @return array<string, string>
     */
    public static function stringMap(mixed $value): array
    {
        if (is_string($value)) {
            $lines = preg_split('/\R/', $value) ?: [];
            $value = [];

            foreach ($lines as $line) {
                if (trim($line) === '') {
                    continue;
                }

                $separator = str_contains($line, '=') && (! str_contains($line, ':') || strpos($line, '=') < strpos($line, ':')) ? '=' : ':';
                [$key, $item] = array_pad(explode($separator, $line, 2), 2, '');
                $value[trim($key)] = trim($item);
            }
        }

        $map = [];

        foreach (is_array($value) ? $value : [] as $key => $item) {
            if (is_string($key) && trim($key) !== '' && is_scalar($item) && preg_match('/^[A-Za-z0-9_.-]+$/', trim($key)) === 1) {
                $map[trim($key)] = (string) $item;
            }
        }

        return $map;
    }

    /**
     * @param  array<string, string>  $values
     * @return array<string, string>
     */
    public static function mask(array $values): array
    {
        return array_map(
            static fn (string $value): string => preg_match('/^\s*(Bearer\s+)?\$\{[^}]+\}\s*$/i', $value) === 1 || $value === '' ? $value : '••••••',
            $values,
        );
    }

    /**
     * Which server a name and a definition are, when Larapilot knows it.
     *
     * @param  array{command: string|null, args: list<string>, url: string|null}  $definition
     */
    public static function kind(string $name, array $definition): ?string
    {
        $args = implode(' ', $definition['args']);

        if (str_contains($args, 'mcp:start larapilot')) {
            return 'larapilot';
        }

        if (str_contains($args, 'boost:mcp')) {
            return 'boost';
        }

        foreach (McpCatalog::entries() as $key => $entry) {
            if ($definition['url'] !== null && isset($entry['url']) && rtrim($definition['url'], '/') === rtrim($entry['url'], '/')) {
                return $key;
            }

            if ($definition['url'] === null && isset($entry['package']) && str_contains($args, $entry['package'])) {
                return $key;
            }
        }

        return null;
    }

    /**
     * @param  list<string>  $agents
     * @return list<string>
     *
     * @throws InvalidArgumentException
     */
    protected function targets(array $agents): array
    {
        if ($agents === []) {
            $agents = array_column($this->agents(), 'key');

            if ($agents === []) {
                // A project no agent is set up in yet: Claude Code's file is where everyone looks first.
                $agents = ['claude'];
            }
        }

        $targets = [];

        foreach ($agents as $agent) {
            $agent = strtolower(trim($agent));

            if (! isset(self::AGENTS[$agent])) {
                throw new InvalidArgumentException("Unknown agent {$agent}. Use one of: ".implode(', ', array_keys(self::AGENTS)).'.');
            }

            $targets[$agent] = true;
        }

        return array_keys($targets);
    }

    /**
     * @return list<string>
     */
    protected function boostAgents(): array
    {
        $path = rtrim($this->config->projectRoot(), '/\\').'/boost.json';
        $decoded = is_file($path) ? json_decode((string) file_get_contents($path), true) : null;

        return is_array($decoded) && is_array($decoded['agents'] ?? null) ? array_values(array_filter($decoded['agents'], 'is_string')) : [];
    }

    protected function executableFound(string $command): ?bool
    {
        if ($command === '' || str_contains($command, '/') || str_contains($command, '\\')) {
            return $command === '' ? false : (is_file($command) || is_file(rtrim($this->config->projectRoot(), '/\\').'/'.$command) ? true : null);
        }

        return (new ExecutableFinder)->find($command) !== null;
    }

    /**
     * @param  array{transport: string, command: string|null, args: list<string>, url: string|null, env: array<string, string>, headers: array<string, string>}  $definition
     */
    protected static function fingerprint(array $definition): string
    {
        return (string) json_encode([$definition['transport'], $definition['command'], $definition['args'], $definition['url']]);
    }
}
