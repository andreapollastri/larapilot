<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Http;
use Larapilot\Services\DashboardAuthService;
use Larapilot\Services\Mcp\McpProbe;
use Larapilot\Services\Mcp\McpServerService;

/**
 * Write an agent file of the test project.
 *
 * @param  array<string, mixed>|string  $content
 */
function agentFile(string $path, array|string $content): void
{
    $full = base_path($path);

    if (! is_dir(dirname($full))) {
        mkdir(dirname($full), 0755, true);
    }

    file_put_contents($full, is_string($content) ? $content : json_encode($content, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
}

/**
 * @return array<string, mixed>
 */
function agentJson(string $path): array
{
    return json_decode((string) file_get_contents(base_path($path)), true);
}

beforeEach(function (): void {
    foreach (['.mcp.json', '.cursor/mcp.json', '.vscode/mcp.json', '.gemini/settings.json', '.junie/mcp/mcp.json', '.kiro/settings/mcp.json', 'opencode.json', 'boost.json'] as $path) {
        @unlink(base_path($path));
    }
});

afterEach(function (): void {
    foreach (['.mcp.json', '.cursor/mcp.json', '.vscode/mcp.json', '.gemini/settings.json', '.junie/mcp/mcp.json', '.kiro/settings/mcp.json', 'opencode.json', 'boost.json'] as $path) {
        @unlink(base_path($path));
    }
});

it('reads the servers of every agent as one list, with the secrets masked', function (): void {
    agentFile('.mcp.json', ['mcpServers' => [
        'laravel-boost' => ['command' => 'php', 'args' => ['artisan', 'boost:mcp']],
        'linear' => ['type' => 'http', 'url' => 'https://mcp.linear.app/mcp'],
        'github' => ['type' => 'http', 'url' => 'https://api.githubcopilot.com/mcp/', 'headers' => ['Authorization' => 'Bearer ghp_realsecret']],
    ]]);
    agentFile('.vscode/mcp.json', ['servers' => [
        'linear' => ['type' => 'http', 'url' => 'https://mcp.linear.app/mcp'],
        'tool' => ['type' => 'stdio', 'command' => 'npx', 'args' => ['-y', 'some-tool'], 'env' => ['KEY' => '${KEY}', 'SECRET' => 'plain']],
    ], 'inputs' => []]);

    $servers = collect(app(McpServerService::class)->servers())->keyBy('name');

    expect($servers->keys()->all())->toBe(['github', 'laravel-boost', 'linear', 'tool'])
        ->and($servers['linear']['agents'])->toBe(['claude', 'vscode'])
        ->and($servers['linear']['kind'])->toBe('linear')
        ->and($servers['laravel-boost']['kind'])->toBe('boost')
        ->and($servers['github']['headers'])->toBe(['Authorization' => '••••••'])
        ->and($servers['tool']['env'])->toBe(['KEY' => '${KEY}', 'SECRET' => '••••••'])
        ->and($servers['tool']['transport'])->toBe('stdio');

    $this->artisan('larapilot:mcp-list')
        ->assertSuccessful()
        ->expectsOutputToContain('"kind":"mcp_servers"')
        ->doesntExpectOutputToContain('ghp_realsecret');
});

it('adds a server to every agent in the shape each one reads, and keeps the rest of the files', function (): void {
    agentFile('.mcp.json', ['mcpServers' => ['keep' => ['command' => 'php', 'args' => [], 'env' => new stdClass]], 'other' => ['x' => 1]]);
    agentFile('.vscode/mcp.json', ['servers' => new stdClass, 'inputs' => []]);
    agentFile('.gemini/settings.json', ['theme' => 'dark']);
    agentFile('opencode.json', ['$schema' => 'https://opencode.ai/config.json']);
    agentFile('boost.json', ['agents' => ['cursor', 'junie']]);

    $this->artisan('larapilot:mcp-add', ['--preset' => 'sentry'])->assertSuccessful()->expectsOutputToContain('"name":"sentry"');
    $this->artisan('larapilot:mcp-add', ['name' => 'pw', '--command' => 'npx', '--arg' => ['@playwright/mcp@latest', '--headless'], '--env-var' => ['DEBUG=1']])->assertSuccessful();

    $claude = agentJson('.mcp.json');

    expect($claude['mcpServers']['sentry'])->toBe(['type' => 'http', 'url' => 'https://mcp.sentry.dev/mcp'])
        ->and($claude['mcpServers']['pw'])->toBe(['command' => 'npx', 'args' => ['@playwright/mcp@latest', '--headless'], 'env' => ['DEBUG' => '1']])
        ->and($claude['other'])->toBe(['x' => 1])
        ->and((string) file_get_contents(base_path('.mcp.json')))->toContain('"env": {}');

    expect(agentJson('.vscode/mcp.json')['servers']['sentry'])->toBe(['type' => 'http', 'url' => 'https://mcp.sentry.dev/mcp'])
        ->and(agentJson('.vscode/mcp.json')['servers']['pw']['type'])->toBe('stdio')
        ->and(agentJson('.gemini/settings.json'))->toMatchArray(['theme' => 'dark', 'mcpServers' => ['sentry' => ['httpUrl' => 'https://mcp.sentry.dev/mcp'], 'pw' => ['command' => 'npx', 'args' => ['@playwright/mcp@latest', '--headless'], 'env' => ['DEBUG' => '1']]]])
        ->and(agentJson('opencode.json')['mcp']['pw'])->toBe(['type' => 'local', 'command' => ['npx', '@playwright/mcp@latest', '--headless'], 'environment' => ['DEBUG' => '1'], 'enabled' => true])
        ->and(agentJson('opencode.json')['mcp']['sentry'])->toBe(['type' => 'remote', 'url' => 'https://mcp.sentry.dev/mcp', 'enabled' => true])
        // Named in boost.json, no file yet: made with the first server.
        ->and(agentJson('.cursor/mcp.json')['mcpServers']['sentry'])->toBe(['url' => 'https://mcp.sentry.dev/mcp'])
        ->and(agentJson('.junie/mcp/mcp.json')['mcpServers'])->toHaveKeys(['sentry', 'pw']);

    $listed = collect(app(McpServerService::class)->servers())->keyBy('name');

    expect($listed['sentry']['agents'])->toBe(['claude', 'cursor', 'vscode', 'gemini', 'junie', 'opencode'])
        ->and($listed['sentry']['differs'])->toBeFalse()
        ->and($listed['pw']['kind'])->toBe('playwright');

    $this->artisan('larapilot:mcp-remove', ['name' => 'sentry', '--agent' => ['opencode']])->assertSuccessful();
    expect(agentJson('opencode.json')['mcp'])->not->toHaveKey('sentry')
        ->and(agentJson('.mcp.json')['mcpServers'])->toHaveKey('sentry');

    $this->artisan('larapilot:mcp-remove', ['name' => 'sentry'])->assertSuccessful();
    expect(agentJson('.mcp.json')['mcpServers'])->not->toHaveKey('sentry');

    $this->artisan('larapilot:mcp-remove', ['name' => 'sentry'])->assertFailed();
});

it('adds Larapilot itself with the Artisan of the project, Sail included', function (): void {
    agentFile('boost.json', ['agents' => ['claude_code'], 'sail' => true]);

    $this->artisan('larapilot:mcp-add', ['--preset' => 'larapilot'])->assertSuccessful();

    expect(agentJson('.mcp.json')['mcpServers']['larapilot'])->toBe(['command' => 'vendor/bin/sail', 'args' => ['artisan', 'mcp:start', 'larapilot']])
        ->and(app(McpServerService::class)->servers()[0]['kind'])->toBe('larapilot');
});

it('never rewrites a file that is not valid JSON, and refuses what is not a server', function (): void {
    agentFile('.mcp.json', '{ "mcpServers": { broken ');

    $this->artisan('larapilot:mcp-add', ['--preset' => 'linear'])->assertFailed()->expectsOutputToContain('not valid JSON');
    expect((string) file_get_contents(base_path('.mcp.json')))->toBe('{ "mcpServers": { broken ');

    @unlink(base_path('.mcp.json'));

    $this->artisan('larapilot:mcp-add', ['name' => 'bad name!', '--command' => 'npx'])->assertFailed();
    $this->artisan('larapilot:mcp-add', ['name' => 'x', '--url' => 'ftp://nope'])->assertFailed();
    $this->artisan('larapilot:mcp-add', ['name' => 'x'])->assertFailed();
    $this->artisan('larapilot:mcp-add', ['--preset' => 'nope'])->assertFailed();
    $this->artisan('larapilot:mcp-add', ['name' => 'x', '--command' => 'npx', '--agent' => ['emacs']])->assertFailed();

    // No agent set up yet: Claude Code's file is the one made.
    $this->artisan('larapilot:mcp-add', ['--preset' => 'context7'])->assertSuccessful();
    expect(agentJson('.mcp.json')['mcpServers']['context7']['url'])->toBe('https://mcp.context7.com/mcp');
});

it('shows the MCP servers page, and lets an admin add, check, and remove servers', function (): void {
    $this->artisan('larapilot:install')->assertSuccessful();
    agentFile('.mcp.json', ['mcpServers' => ['linear' => ['type' => 'http', 'url' => 'https://mcp.linear.app/mcp']]]);

    $this->get('/larapilot/mcp-servers')->assertOk()
        ->assertSee('MCP servers')
        ->assertSee('>MCP servers</a>', false)
        ->assertSee('Larapilot over HTTP')
        ->assertSee('mcp:start larapilot')
        ->assertSee('https://mcp.linear.app/mcp')
        ->assertSee('Add Larapilot to every agent');

    dashboardPost('/larapilot/mcp-servers', ['preset' => 'larapilot'])->assertRedirect('/larapilot/mcp-servers')->assertSessionHas('larapilot_success');
    dashboardPost('/larapilot/mcp-servers', ['name' => 'docs', 'transport' => 'http', 'url' => 'https://mcp.example.test/mcp', 'headers' => 'Authorization: Bearer ${DOCS_TOKEN}', 'agents' => ['claude', 'cursor']])->assertSessionHas('larapilot_success');

    expect(agentJson('.mcp.json')['mcpServers'])->toHaveKeys(['linear', 'larapilot', 'docs'])
        ->and(agentJson('.mcp.json')['mcpServers']['docs']['headers'])->toBe(['Authorization' => 'Bearer ${DOCS_TOKEN}'])
        ->and(agentJson('.cursor/mcp.json')['mcpServers']['docs'])->toBe(['url' => 'https://mcp.example.test/mcp', 'headers' => ['Authorization' => 'Bearer ${DOCS_TOKEN}']]);

    Http::fake([
        'mcp.linear.app/*' => Http::response(['error' => 'unauthorized'], 401, ['WWW-Authenticate' => 'Bearer resource_metadata="x"']),
        'mcp.example.test/*' => Http::sequence()
            ->push(['jsonrpc' => '2.0', 'id' => 1, 'result' => ['protocolVersion' => McpProbe::PROTOCOL, 'serverInfo' => ['name' => 'Docs', 'version' => '1.2.0'], 'capabilities' => []]], 200, ['Mcp-Session-Id' => 'abc'])
            ->push('', 202)
            ->push("event: message\ndata: ".json_encode(['jsonrpc' => '2.0', 'id' => 2, 'result' => ['tools' => [['name' => 'search'], ['name' => 'fetch']]]])."\n\n", 200, ['Content-Type' => 'text/event-stream']),
    ]);

    dashboardPost('/larapilot/mcp-servers/linear/check')->assertRedirect(url('/larapilot/mcp-servers').'#server-linear');
    $this->get('/larapilot/mcp-servers')->assertOk()->assertSee('asks for a sign-in');

    dashboardPost('/larapilot/mcp-servers/docs/check');
    $this->get('/larapilot/mcp-servers')->assertOk()->assertSee('Answers, with 2 tools.')->assertSee('search · fetch');

    // The reference is not resolved on the server: the header goes out only when it holds no reference.
    Http::assertSent(fn ($request) => $request->url() === 'https://mcp.example.test/mcp' && ! $request->hasHeader('Authorization'));

    dashboardPost('/larapilot/mcp-servers/docs/delete')->assertSessionHas('larapilot_success');
    expect(agentJson('.cursor/mcp.json')['mcpServers'])->not->toHaveKey('docs');

    dashboardPost('/larapilot/mcp-servers/nothing/delete')->assertNotFound();
    expect(file_get_contents(base_path('.larapilot/auth-audit.log')))->toContain('"event":"mcp.added"')->toContain('"event":"mcp.removed"');
});

it('shows a developer the servers and keeps the changes for admins', function (): void {
    $this->artisan('larapilot:install')->assertSuccessful();
    dashboardUser('andrea');
    dashboardUser('dev', role: 'dev');
    dashboardUser('ext', role: 'ext');
    sharedHost();

    signInDashboard('dev');
    $this->get('/larapilot/mcp-servers')->assertOk()->assertSee('Only an admin adds or removes MCP servers')->assertDontSee('Add the server');
    dashboardPost('/larapilot/mcp-servers', ['preset' => 'linear'])->assertForbidden();
    dashboardPost('/larapilot/logout');

    signInDashboard('ext');
    $this->get('/larapilot/mcp-servers')->assertForbidden();
});

it('serves the Larapilot MCP server over HTTP behind the door of the API', function (): void {
    $initialize = ['jsonrpc' => '2.0', 'id' => 1, 'method' => 'initialize', 'params' => ['protocolVersion' => McpProbe::PROTOCOL, 'capabilities' => new stdClass, 'clientInfo' => ['name' => 'test', 'version' => '1']]];

    // A developer's machine with no token: open, like the API.
    $this->postJson('/larapilot/mcp', $initialize)->assertOk()->assertJsonPath('result.serverInfo.name', 'Larapilot');

    // A page of another site cannot reach it.
    $this->postJson('/larapilot/mcp', $initialize, ['Origin' => 'https://evil.example', 'Sec-Fetch-Site' => 'cross-site'])->assertForbidden();

    // Once a token exists, every call needs it.
    $token = app(DashboardAuthService::class)->issueApiToken('test');

    $this->postJson('/larapilot/mcp', $initialize)->assertUnauthorized();
    $this->postJson('/larapilot/mcp', $initialize, ['Authorization' => 'Bearer '.$token])->assertOk()->assertJsonPath('result.serverInfo.name', 'Larapilot');
    $this->postJson('/larapilot/mcp', $initialize, ['Authorization' => 'Bearer wrong'])->assertUnauthorized();

    $tools = $this->postJson('/larapilot/mcp', ['jsonrpc' => '2.0', 'id' => 2, 'method' => 'tools/list'], ['Authorization' => 'Bearer '.$token])->assertOk();

    expect(collect($tools->json('result.tools'))->pluck('name')->all())->toContain('run-artisan-tool');

    // On a shared host it is closed until a token exists.
    app(DashboardAuthService::class)->revokeApiToken();
    sharedHost();
    $this->postJson('/larapilot/mcp', $initialize)->assertStatus(503);
});

it('tells the skills which MCP servers the agents have beside Larapilot and Boost', function (): void {
    $this->artisan('larapilot:install')->assertSuccessful();
    agentFile('.mcp.json', ['mcpServers' => [
        'larapilot' => ['command' => 'php', 'args' => ['artisan', 'mcp:start', 'larapilot']],
        'laravel-boost' => ['command' => 'php', 'args' => ['artisan', 'boost:mcp']],
        'linear' => ['type' => 'http', 'url' => 'https://mcp.linear.app/mcp'],
    ]]);

    Artisan::call('larapilot:context', ['skill' => 'feature']);
    $context = json_decode(Artisan::output(), true);

    expect($context['data']['mcp']['servers'] ?? null)->toBe(['linear' => 'http'])
        ->and($context['data']['mcp']['use'] ?? '')->toContain('through them');
});
