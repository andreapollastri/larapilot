<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Artisan;
use Larapilot\Mcp\LarapilotServer;
use Larapilot\Mcp\Tools\RunArtisanTool;
use Larapilot\Mcp\Tools\SearchTool;
use Larapilot\Services\PrdService;
use Larapilot\Services\SearchService;

function searchProject(): void
{
    test()->artisan('larapilot:install')->assertSuccessful();

    addSpec([
        'code' => 'US-001',
        'title' => 'Prenotazione di un posto barca',
        'body' => validSpecBody()."\n\nThe guest pays a deposit through Stripe Checkout.",
    ]);
    addSpec(['code' => 'US-002', 'title' => 'Season calendar', 'body' => validSpecBody()]);
    planSpec('US-002');

    app(PrdService::class)->write("# Harbor\n\n## Vision\nSmall marinas rent berths online.\n\n## Functional Requirements\n\n### FR-004 — Export the season\nThe harbor master exports the season as CSV.\n");

    test()->artisan('larapilot:decision-log', [
        '--topic' => 'payment provider',
        '--value' => 'Stripe',
        '--source' => 'askquestion',
        '--skill' => 'larapilot-spec',
        '--spec' => 'US-001',
    ])->assertSuccessful();

    $docs = base_path('.larapilot/docs/devs');

    if (! is_dir($docs)) {
        mkdir($docs, 0755, true);
    }

    file_put_contents($docs.'/bookings.md', "# Bookings\n\nA booking holds a berth. Payments go through the Stripe webhook.\n");
}

/**
 * @return array<string, array<string, mixed>>
 */
function searchGroups(string $query, ?array $only = null): array
{
    $results = app(SearchService::class)->search($query, null, 10, $only);

    return collect($results['groups'])->keyBy('key')->all();
}

it('finds everything Larapilot keeps, and puts a code typed whole first', function (): void {
    searchProject();

    $stripe = searchGroups('stripe');

    expect(array_keys($stripe))->toEqualCanonicalizing(['stories', 'decisions', 'documents'])
        ->and($stripe['stories']['results'][0]['title'])->toBe('US-001 — Prenotazione di un posto barca')
        ->and($stripe['stories']['results'][0]['url'])->toEndWith('/larapilot/specs/US-001')
        ->and($stripe['decisions']['results'][0]['title'])->toBe('payment provider: Stripe')
        ->and($stripe['decisions']['results'][0]['url'])->toMatch('#/larapilot/specs/US-001\#decision-.+#')
        ->and($stripe['documents']['results'][0]['title'])->toBe('Bookings')
        ->and($stripe['documents']['results'][0]['url'])->toEndWith('/larapilot/documents/docs/devs/bookings.md?q=stripe')
        ->and($stripe['documents']['results'][0]['snippet_html'])->toContain('<mark>Stripe</mark>');

    // A task by its id, and the section of the PRD a requirement heads.
    $task = app(SearchService::class)->search('TASK-02');

    expect($task['groups'][0]['key'])->toBe('tasks')
        ->and($task['groups'][0]['results'][0]['title'])->toBe('TASK-02 — Write tests')
        ->and($task['groups'][0]['results'][0]['url'])->toEndWith('/larapilot/specs/US-002#TASK-02');

    $requirement = app(SearchService::class)->search('fr-004');

    expect($requirement['groups'][0]['results'][0]['title'])->toBe('FR-004 — Export the season')
        ->and($requirement['groups'][0]['results'][0]['url'])->toEndWith('/larapilot/prd#fr-004-export-the-season');

    // A code typed whole beats a word found in many places.
    $story = app(SearchService::class)->search('US-002');

    expect($story['groups'][0]['key'])->toBe('stories')
        ->and($story['groups'][0]['results'][0]['title'])->toBe('US-002 — Season calendar');

    // Every word must be found, in any case, accents or not.
    expect(searchGroups('PRENOTAZIONE barca'))->toHaveKey('stories')
        ->and(searchGroups('prenotazione calendar'))->toBe([])
        ->and(searchGroups('s'))->toBe([]);

    // A setting by its key, written with spaces.
    expect(app(SearchService::class)->search('release mode')['groups'][0])
        ->toMatchArray(['key' => 'settings'])
        ->and(searchGroups('release mode')['settings']['results'][0]['url'])->toEndWith('/larapilot/settings#setting-release_mode');
});

it('searches from the CLI, one group at a time if asked', function (): void {
    searchProject();

    expect(Artisan::call('larapilot:search', ['query' => ['stripe'], '--in' => 'documents']))->toBe(0);

    $data = json_decode(Artisan::output(), true)['data'];

    expect($data['total'])->toBe(1)
        ->and($data['groups'][0])->toMatchArray(['group' => 'documents', 'total' => 1])
        ->and($data['groups'][0]['results'][0])->toMatchArray(['title' => 'Bookings', 'where' => '.larapilot/docs/devs/bookings.md']);

    $this->artisan('larapilot:search', ['query' => ['stripe'], '--in' => 'everything'])->assertExitCode(2);
    $this->artisan('larapilot:search', ['query' => ['x']])->assertExitCode(2);
});

it('lets an agent search through MCP, read-only', function (): void {
    searchProject();

    LarapilotServer::tool(SearchTool::class, ['query' => 'stripe webhook', 'in' => 'documents'])
        ->assertHasNoErrors()
        ->assertSee('Bookings')
        // The JSON of laravel/mcp 0.5 (Laravel 10) escapes the slashes of the path: look for the file.
        ->assertSee('bookings.md')
        ->assertDontSee('Prenotazione');

    LarapilotServer::tool(SearchTool::class, ['query' => 'x'])->assertHasErrors();

    LarapilotServer::tool(RunArtisanTool::class, ['command' => 'larapilot:search', 'parameters' => ['query' => 'season calendar', '--in' => 'stories']])
        ->assertHasNoErrors()
        ->assertSee('Season calendar');
});

it('escapes what it shows and marks the words of the search', function (): void {
    $search = app(SearchService::class);

    expect($search->highlight('<script>alert(1)</script> Stripe & co', ['stripe']))
        ->toBe('&lt;script&gt;alert(1)&lt;/script&gt; <mark>Stripe</mark> &amp; co')
        // A word typed without its accent marks the letters it stands for.
        ->and($search->highlight('Città e perché', ['citta', 'perche']))->toBe('<mark>Città</mark> e <mark>perché</mark>');
});

it('searches from the top bar of the dashboard, as JSON for the command menu and as a page', function (): void {
    searchProject();

    $this->get('/larapilot')
        ->assertOk()
        ->assertSee('Search Larapilot…')
        ->assertSee('data-search-url="http://localhost/larapilot/search.json"', false)
        ->assertSee('data-cmdk-remote', false);

    $this->getJson('/larapilot/search.json?q=stripe')
        ->assertOk()
        ->assertJsonPath('total', 3)
        ->assertJsonPath('url', 'http://localhost/larapilot/search?q=stripe')
        ->assertJsonPath('groups.0.key', 'stories')
        ->assertJsonPath('groups.0.results.0.url', 'http://localhost/larapilot/specs/US-001')
        ->assertJsonPath('groups.0.results.0.snippet_html', fn (string $html): bool => str_contains($html, '<mark>Stripe</mark>'));

    $this->getJson('/larapilot/search.json?q=a')->assertOk()->assertJsonPath('total', 0);

    $this->get('/larapilot/search?q=stripe')
        ->assertOk()
        ->assertSee('US-001 — Prenotazione di un posto barca')
        ->assertSee('<mark>Stripe</mark>', false)
        ->assertSee('Decisions');

    $this->get('/larapilot/search?q=stripe&in=documents')
        ->assertOk()
        ->assertSee('Bookings')
        ->assertDontSee('Prenotazione di un posto barca');

    $this->get('/larapilot/search?q=nothing+like+this')->assertOk()->assertSee('Nothing in Larapilot matches');

    // The places a result opens on carry their anchor.
    $this->get('/larapilot/specs/US-002')->assertOk()->assertSee('id="TASK-02"', false)->assertSee('id="plan"', false);
    $this->get('/larapilot/specs/US-001')->assertOk()->assertSee('id="decision-', false);
    $this->get('/larapilot/settings')->assertOk()->assertSee('id="setting-release_mode"', false);
});

it('opens a document it found, and nothing outside docs and research', function (): void {
    searchProject();

    $this->get('/larapilot/documents/docs/devs/bookings.md?q=stripe')
        ->assertOk()
        ->assertSee('<h2>Bookings</h2>', false)
        ->assertSee('Payments go through the Stripe webhook.')
        ->assertSee('.larapilot/docs/devs/bookings.md')
        ->assertSee('Back to the results');

    file_put_contents(base_path('.larapilot/secret.md'), 'not for the reader');

    $this->get('/larapilot/documents/docs/../secret.md')->assertNotFound();
    $this->get('/larapilot/documents/docs/devs/missing.md')->assertNotFound();
    $this->get('/larapilot/documents/config.yaml')->assertNotFound();
    $this->get('/larapilot/documents/docs/devs/bookings.php')->assertNotFound();
});

it('leaves out what the role does not see', function (): void {
    searchProject();
    dashboardUser('andrea');
    dashboardUser('client', role: 'ext');
    sharedHost();
    signInDashboard('client')->assertRedirect();

    $json = $this->getJson('/larapilot/search.json?q=stripe')->assertOk()->json();

    // A stakeholder reads the stories and the decisions on them, not the team's documents.
    expect(array_column($json['groups'], 'key'))->toEqualCanonicalizing(['stories', 'decisions']);

    expect(array_column($this->getJson('/larapilot/search.json?q=release+mode')->json('groups'), 'key'))->toBe([]);

    $this->get('/larapilot/documents/docs/devs/bookings.md')->assertForbidden();
});

it('quotes the prose of a story, not the source of its diagrams', function (): void {
    $this->artisan('larapilot:install')->assertSuccessful();
    addSpec([
        'code' => 'US-001',
        'title' => 'Waitlist',
        'body' => validSpecBody()."\n**How it works**\n```mermaid\nsequenceDiagram\n    actor Member\n    Member->>App: cancel booking\n```\n\n**Screens**\n```text\n┌─ Class ─────┐\n│ Full · 20/20 │\n└─────────────┘\n```\n\nA cancelled booking promotes the first member.\n",
    ]);

    $result = app(SearchService::class)->search('booking')['groups'][0]['results'][0];

    expect($result['snippet'])->toContain('A cancelled booking promotes')
        ->not->toContain('sequenceDiagram')
        ->and(app(SearchService::class)->search('sequenceDiagram')['total'])->toBe(1);
});
