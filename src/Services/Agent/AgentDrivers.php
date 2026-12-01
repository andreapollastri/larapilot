<?php

declare(strict_types=1);

namespace Larapilot\Services\Agent;

use Larapilot\Services\Agent\Drivers\AgentDriver;
use Larapilot\Services\Agent\Drivers\ClaudeDriver;
use Larapilot\Services\Agent\Drivers\CodexDriver;
use Larapilot\Services\Agent\Drivers\CursorDriver;

/**
 * The driver of each agent. A new one per turn or per process: a driver
 * remembers what its turn gathered.
 */
class AgentDrivers
{
    public function make(string $agent): AgentDriver
    {
        return match ($agent) {
            AgentCatalog::CURSOR => new CursorDriver,
            AgentCatalog::CODEX => new CodexDriver,
            default => new ClaudeDriver,
        };
    }
}
