<?php

declare(strict_types=1);

namespace Larapilot\Console\Commands;

use Larapilot\Services\Mcp\McpCatalog;
use Larapilot\Services\Mcp\McpProbe;
use Larapilot\Services\Mcp\McpServerService;
use Larapilot\Support\LarapilotCommand;

/**
 * The MCP servers of the project, as every coding agent sees them in its own
 * file: one list, each server with the agents that have it. Secrets masked.
 */
class McpListCommand extends LarapilotCommand
{
    protected $signature = 'larapilot:mcp-list
                            {--check : Ask every remote (http) server whether it answers, and how many tools it has}
                            {--catalog : Add the servers Larapilot can add in one step (larapilot:mcp-add --preset=…)}';

    protected $description = 'The MCP servers of the project, across the agents (Claude Code, Cursor, VS Code, Gemini, Junie, Kiro, OpenCode)';

    public function handle(McpServerService $mcp, McpProbe $probe): int
    {
        $servers = $mcp->servers();

        if ($this->option('check')) {
            $raw = [];

            foreach ($mcp->servers(false) as $server) {
                $raw[$server['name']] = $server;
            }

            foreach ($servers as $index => $server) {
                if ($server['url'] !== null) {
                    $result = $probe->probe($server['url'], $raw[$server['name']]['headers'] ?? []);
                    $servers[$index]['check'] = array_intersect_key($result, array_flip(['status', 'http', 'server', 'version', 'tools', 'message']));
                }
            }
        }

        $data = [
            'agents' => $mcp->agents(),
            'servers' => $servers,
            'count' => count($servers),
            'larapilot' => [
                'stdio' => $mcp->larapilotDefinition(),
                'http' => filter_var(config('larapilot.mcp.http', true), FILTER_VALIDATE_BOOL) && app('router')->has('larapilot.api.mcp')
                    ? route('larapilot.api.mcp')
                    : null,
            ],
        ];

        if ($this->option('catalog')) {
            $data['catalog'] = McpCatalog::entries();
        }

        return $this->success('mcp_servers', $data);
    }
}
