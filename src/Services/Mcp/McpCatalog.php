<?php

declare(strict_types=1);

namespace Larapilot\Services\Mcp;

/**
 * MCP servers a Laravel team adds most, ready to add in one click: the
 * services Larapilot already integrates with (trackers, error trackers,
 * forges), the docs and browser tools the skills lean on, and the design
 * tools behind the mockups. Hosted servers sign in with OAuth from the
 * agent itself the first time — nothing secret goes into the files.
 * Addresses as their publishers document them (checked 2026-12).
 */
final class McpCatalog
{
    /**
     * @return array<string, array{label: string, description: string, category: string, transport: string, url?: string, command?: string, args?: list<string>, package?: string, auth: string, docs: string}>
     */
    public static function entries(): array
    {
        return [
            'linear' => [
                'label' => 'Linear',
                'description' => 'Issues, projects, and cycles — beside the tracker sync of the backlog.',
                'category' => 'Tracker',
                'transport' => 'http',
                'url' => 'https://mcp.linear.app/mcp',
                'auth' => 'OAuth in the agent',
                'docs' => 'https://linear.app/docs/mcp',
            ],
            'github' => [
                'label' => 'GitHub',
                'description' => 'Repositories, pull requests, issues, and Actions runs.',
                'category' => 'Forge',
                'transport' => 'http',
                'url' => 'https://api.githubcopilot.com/mcp/',
                'auth' => 'OAuth in the agent, or a PAT header',
                'docs' => 'https://github.com/github/github-mcp-server',
            ],
            'sentry' => [
                'label' => 'Sentry',
                'description' => 'Issues, events, and traces — for /larapilot-bug and the Errors page.',
                'category' => 'Errors',
                'transport' => 'http',
                'url' => 'https://mcp.sentry.dev/mcp',
                'auth' => 'OAuth in the agent',
                'docs' => 'https://docs.sentry.io/ai/mcp/',
            ],
            'notion' => [
                'label' => 'Notion',
                'description' => 'Pages and databases: briefs, meeting notes, the client\'s docs.',
                'category' => 'Docs',
                'transport' => 'http',
                'url' => 'https://mcp.notion.com/mcp',
                'auth' => 'OAuth in the agent',
                'docs' => 'https://developers.notion.com/guides/mcp/get-started-with-mcp',
            ],
            'figma' => [
                'label' => 'Figma',
                'description' => 'Frames, components, and variables — the designs behind the mockups.',
                'category' => 'Design',
                'transport' => 'http',
                'url' => 'https://mcp.figma.com/mcp',
                'auth' => 'OAuth in the agent',
                'docs' => 'https://developers.figma.com/docs/figma-mcp-server/remote-server-installation',
            ],
            'context7' => [
                'label' => 'Context7',
                'description' => 'Current documentation of libraries and frameworks, by version.',
                'category' => 'Docs',
                'transport' => 'http',
                'url' => 'https://mcp.context7.com/mcp',
                'auth' => 'None, or an API key header for higher limits',
                'docs' => 'https://github.com/upstash/context7',
            ],
            'playwright' => [
                'label' => 'Playwright',
                'description' => 'A browser the agent drives: check a page, a flow, a mockup.',
                'category' => 'Browser',
                'transport' => 'stdio',
                'command' => 'npx',
                'args' => ['@playwright/mcp@latest'],
                'package' => '@playwright/mcp',
                'auth' => 'None — runs on the developer\'s machine (Node.js)',
                'docs' => 'https://playwright.dev/mcp/introduction',
            ],
            'yerd' => [
                'label' => 'Yerd',
                'description' => 'The local environment: sites, PHP versions, databases and their snapshots, captured mail, dumps, slow requests.',
                'category' => 'Local environment',
                'transport' => 'stdio',
                'command' => 'yerd',
                'args' => ['mcp'],
                'auth' => 'None — turn it on in Yerd: Settings, AI agents (MCP)',
                'docs' => 'https://yerd.app/guide/ai-agents',
            ],
            'lerd' => [
                'label' => 'Lerd',
                'description' => 'The local environment: sites, services, workers, databases, logs, dumps, request timing.',
                'category' => 'Local environment',
                'transport' => 'stdio',
                'command' => 'lerd',
                'args' => ['mcp'],
                'auth' => 'None — runs on the developer\'s machine',
                'docs' => 'https://lerd.sh/features/mcp',
            ],
        ];
    }

    /**
     * One entry as a server definition.
     *
     * @return array{transport: string, command: string|null, args: list<string>, url: string|null, env: array<string, string>, headers: array<string, string>}|null
     */
    public static function definition(string $key): ?array
    {
        $entry = self::entries()[$key] ?? null;

        if ($entry === null) {
            return null;
        }

        return [
            'transport' => $entry['transport'],
            'command' => $entry['command'] ?? null,
            'args' => $entry['args'] ?? [],
            'url' => $entry['url'] ?? null,
            'env' => [],
            'headers' => [],
        ];
    }
}
