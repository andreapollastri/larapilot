<?php

declare(strict_types=1);

namespace Larapilot\Http\Controllers;

use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use InvalidArgumentException;
use Larapilot\Services\Auth\AuthAuditService;
use Larapilot\Services\Auth\DashboardSession;
use Larapilot\Services\ConfigService;
use Larapilot\Services\DashboardAuthService;
use Larapilot\Services\Mcp\McpCatalog;
use Larapilot\Services\Mcp\McpProbe;
use Larapilot\Services\Mcp\McpServerService;

/**
 * MCP servers: Larapilot's own — over stdio here, over HTTP for agents
 * elsewhere — and the servers every agent of the project reads from its
 * own file. Builders see the page; admins add, remove, and check servers,
 * because a server is a command that runs on every developer's machine.
 */
class McpController
{
    public function __construct(
        protected ConfigService $config,
        protected McpServerService $mcp,
        protected McpProbe $probe,
        protected DashboardSession $session,
        protected DashboardAuthService $users,
        protected AuthAuditService $audit,
    ) {}

    public function index(): View
    {
        $this->guard();

        $servers = $this->mcp->servers();
        $agents = $this->mcp->agents();
        $installed = [];

        foreach ($servers as $server) {
            if ($server['kind'] !== null) {
                $installed[$server['kind']] = $server['name'];
            }
        }

        $http = filter_var(config('larapilot.mcp.http', true), FILTER_VALIDATE_BOOL) && Route::has('larapilot.api.mcp');
        $tokenConfigured = (string) config('larapilot.api.token', '') !== '' || $this->users->apiToken() !== null;

        return view('larapilot::dashboard.mcp', [
            'servers' => $servers,
            'agents' => $agents,
            'all_agents' => McpServerService::AGENTS,
            'catalog' => McpCatalog::entries(),
            'installed' => $installed,
            'larapilot' => $this->mcp->larapilotDefinition(),
            'http' => $http ? route('larapilot.api.mcp') : null,
            'token' => $this->users->apiToken(),
            'token_configured' => $tokenConfigured,
            'open' => $this->session->policy()->isOpen(),
            'can_write' => $this->session->isAdmin(),
            'check' => session('larapilot_mcp_check'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->guardWrite();

        $preset = (string) $request->input('preset', '');
        $agents = array_values(array_filter((array) $request->input('agents', []), 'is_string'));

        if ($preset === 'larapilot') {
            $definition = $this->mcp->larapilotDefinition();
            $name = 'larapilot';
        } elseif ($preset !== '') {
            $definition = McpCatalog::definition($preset);
            $name = $preset;

            if ($definition === null) {
                abort(404);
            }
        } else {
            $name = (string) $request->input('name', '');
            $definition = [
                'transport' => (string) $request->input('transport', 'stdio'),
                'command' => (string) $request->input('command', ''),
                'args' => preg_split('/\R/', trim((string) $request->input('args', ''))) ?: [],
                'url' => (string) $request->input('url', ''),
                'env' => (string) $request->input('env', ''),
                'headers' => (string) $request->input('headers', ''),
            ];
        }

        try {
            $written = $this->mcp->add($name, $definition, $agents);
        } catch (InvalidArgumentException $exception) {
            return redirect()->route('larapilot.dashboard.mcp')
                ->with('larapilot_error', 'The server was not added.')
                ->with('larapilot_details', [$exception->getMessage()])
                ->withInput();
        }

        $this->audit->record('mcp.added', ['server' => $name, 'agents' => $written, 'actor' => $this->session->name() ?? 'dashboard']);

        $labels = array_map(static fn (string $agent): string => McpServerService::AGENTS[$agent]['label'], $written);

        return redirect()->route('larapilot.dashboard.mcp')
            ->with('larapilot_success', "“{$name}” is in ".implode(', ', $labels).'. Reload the MCP servers of the agent to pick it up.');
    }

    public function destroy(string $server): RedirectResponse
    {
        $this->guardWrite();

        try {
            $removed = $this->mcp->remove($server);
        } catch (InvalidArgumentException) {
            abort(404);
        }

        if ($removed === []) {
            abort(404);
        }

        $this->audit->record('mcp.removed', ['server' => $server, 'agents' => $removed, 'actor' => $this->session->name() ?? 'dashboard']);

        return redirect()->route('larapilot.dashboard.mcp')->with('larapilot_success', "“{$server}” is removed from every agent of the project.");
    }

    /**
     * Ask a remote server whether it answers. Admins only: the request
     * leaves this server for an address someone typed.
     */
    public function check(string $server): RedirectResponse
    {
        $this->guardWrite();

        $found = null;

        foreach ($this->mcp->servers(false) as $candidate) {
            if ($candidate['name'] === $server) {
                $found = $candidate;
                break;
            }
        }

        if ($found === null || $found['url'] === null) {
            abort(404);
        }

        $result = $this->probe->probe($found['url'], $found['headers']);

        return redirect()->to(route('larapilot.dashboard.mcp').'#server-'.$server)
            ->with('larapilot_mcp_check', ['name' => $server] + $result);
    }

    protected function guard(): void
    {
        if (! $this->config->dashboardBrowsable()) {
            abort(404);
        }
    }

    protected function guardWrite(): void
    {
        $this->guard();

        if (! $this->session->isAdmin()) {
            abort(403, 'Only an admin changes the MCP servers of the project.');
        }
    }
}
