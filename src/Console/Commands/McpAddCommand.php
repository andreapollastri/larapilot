<?php

declare(strict_types=1);

namespace Larapilot\Console\Commands;

use InvalidArgumentException;
use Larapilot\Services\Auth\AuthAuditService;
use Larapilot\Services\Mcp\McpCatalog;
use Larapilot\Services\Mcp\McpServerService;
use Larapilot\Support\LarapilotCommand;

/**
 * Add an MCP server to the project, in the file of every agent at once — or
 * of the agents named. A preset of the catalog, Larapilot itself, or any
 * server: a command (stdio) or a URL (http).
 */
class McpAddCommand extends LarapilotCommand
{
    protected $signature = 'larapilot:mcp-add
                            {name? : The name the agents show (letters, digits, . _ -); the preset\'s key when omitted}
                            {--preset= : A server of the catalog: linear, github, sentry, notion, figma, context7, playwright, yerd, lerd — or larapilot}
                            {--url= : A remote server: its http(s) address}
                            {--transport= : http (default for --url), sse, or stdio}
                            {--command= : A local server: the command that starts it (npx, php, docker, uvx, …)}
                            {--arg=* : An argument of the command, once per argument, in order}
                            {--env-var=* : KEY=value for a local server; for a secret prefer a reference to a variable of the developer}
                            {--header=* : Name: value for a remote server; for a secret prefer a reference to a variable of the developer}
                            {--agent=* : claude, cursor, vscode, gemini, junie, kiro, opencode — every agent of the project when omitted}';

    protected $description = 'Add an MCP server to the agents of the project (.mcp.json, .cursor/mcp.json, .vscode/mcp.json, …)';

    public function handle(McpServerService $mcp, AuthAuditService $audit): int
    {
        $preset = strtolower(trim((string) $this->option('preset')));

        if ($preset === 'larapilot') {
            $definition = $mcp->larapilotDefinition();
        } elseif ($preset !== '') {
            $definition = McpCatalog::definition($preset);

            if ($definition === null) {
                return $this->failure('E_INVALID_INPUT', "Unknown preset: {$preset}.", $this->exitForCode('E_INVALID_INPUT'), 'Presets: larapilot, '.implode(', ', array_keys(McpCatalog::entries())).'.');
            }
        } else {
            $definition = [
                'transport' => $this->option('transport') ?: null,
                'command' => $this->option('command'),
                'args' => (array) $this->option('arg'),
                'url' => $this->option('url'),
                'env' => implode("\n", (array) $this->option('env-var')),
                'headers' => implode("\n", (array) $this->option('header')),
            ];

            if ($definition['transport'] === null) {
                unset($definition['transport']);
            }
        }

        $name = trim((string) $this->argument('name')) ?: $preset;

        try {
            $agents = $mcp->add($name, $definition, (array) $this->option('agent'));
        } catch (InvalidArgumentException $exception) {
            return $this->failure('E_INVALID_INPUT', $exception->getMessage(), $this->exitForCode('E_INVALID_INPUT'));
        }

        $audit->record('mcp.added', ['server' => $name, 'agents' => $agents, 'actor' => 'cli']);

        return $this->success('mcp_server_added', [
            'name' => $name,
            'agents' => $agents,
            'files' => array_map(static fn (string $agent): string => McpServerService::AGENTS[$agent]['path'], $agents),
            'hint' => 'Restart the agent, or reload its MCP servers (/mcp in Claude Code), to pick it up. A hosted server asks for a sign-in the first time.',
        ]);
    }
}
