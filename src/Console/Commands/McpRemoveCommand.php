<?php

declare(strict_types=1);

namespace Larapilot\Console\Commands;

use InvalidArgumentException;
use Larapilot\Services\Auth\AuthAuditService;
use Larapilot\Services\Mcp\McpServerService;
use Larapilot\Support\LarapilotCommand;

class McpRemoveCommand extends LarapilotCommand
{
    protected $signature = 'larapilot:mcp-remove
                            {name : The server to remove}
                            {--agent=* : Only from these agents — from every agent that has it when omitted}';

    protected $description = 'Remove an MCP server from the agents of the project';

    public function handle(McpServerService $mcp, AuthAuditService $audit): int
    {
        try {
            $removed = $mcp->remove((string) $this->argument('name'), (array) $this->option('agent'));
        } catch (InvalidArgumentException $exception) {
            return $this->failure('E_INVALID_INPUT', $exception->getMessage(), $this->exitForCode('E_INVALID_INPUT'));
        }

        if ($removed === []) {
            return $this->failure('E_NOT_FOUND', 'No agent of the project has an MCP server named '.$this->argument('name').'.', $this->exitForCode('E_NOT_FOUND'));
        }

        $audit->record('mcp.removed', ['server' => (string) $this->argument('name'), 'agents' => $removed, 'actor' => 'cli']);

        return $this->success('mcp_server_removed', ['name' => (string) $this->argument('name'), 'agents' => $removed]);
    }
}
