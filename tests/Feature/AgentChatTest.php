<?php

declare(strict_types=1);

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Testing\TestResponse;
use Larapilot\Http\Controllers\AgentController;
use Larapilot\Services\Agent\AgentCli;
use Larapilot\Services\Agent\AgentEnvironment;
use Larapilot\Services\Agent\AgentFiles;
use Larapilot\Services\Agent\AgentLauncher;
use Larapilot\Services\Agent\AgentLogin;
use Larapilot\Services\Agent\AgentQuestions;
use Larapilot\Services\Agent\AgentRules;
use Larapilot\Services\Agent\AgentService;
use Larapilot\Services\Agent\AgentSettings;
use Larapilot\Services\Agent\AgentSkills;
use Larapilot\Services\Agent\AgentStore;
use Larapilot\Services\Auth\AuthAuditService;
use Larapilot\Services\ConfigService;
use Larapilot\Support\TerminalScreen;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Process\Process;

/**
 * The agents of these tests are stand-ins that speak the headless protocol
 * of each command line (tests/Support/agents): no test starts a real one.
 * The launcher only notes what it was asked to start; the runner is then
 * run here, until its turn is over.
 */
function fakeAgents(): object
{
    foreach (['claude', 'cursor', 'codex'] as $agent) {
        config()->set("larapilot.agent.binaries.{$agent}", [PHP_BINARY, __DIR__."/../Support/agents/fake-{$agent}.php"]);
    }

    $launcher = new class(app(AgentStore::class), app(AgentEnvironment::class)) extends AgentLauncher
    {
        /** @var list<string> */
        public array $launched = [];

        /** @var list<string> */
        public array $logins = [];

        public function launch(string $id): void
        {
            $this->launched[] = $id;
        }

        public function login(string $agent, string $directory): void
        {
            $this->logins[] = $agent;
        }
    };

    app()->instance(AgentLauncher::class, $launcher);

    return $launcher;
}

/**
 * The sign-in of the chat, with every state it keeps noted — what the page
 * would have read while the command ran — and, when `$terminal` says so,
 * on a terminal of that kind whatever this machine has.
 */
function agentLogin(?string $terminal = null): AgentLogin
{
    $login = new class(app(AgentSettings::class), app(AgentCli::class), app(AgentEnvironment::class), app(AgentLauncher::class)) extends AgentLogin
    {
        /** @var list<array<string, mixed>> */
        public array $kept = [];

        public ?string $forced = null;

        protected function keep(string $agent, array $state): void
        {
            $this->kept[] = $state;
            parent::keep($agent, $state);
        }

        protected function terminal(): string
        {
            return $this->forced ?? parent::terminal();
        }

        public function linkOf(string $agent, string $written): ?string
        {
            $screen = new TerminalScreen;
            $screen->write($written);

            return $this->link($agent, $screen);
        }

        public function typed(string $data, bool $paste, bool $bracketed, string $terminal): string
        {
            return $this->keys($data, $paste, $bracketed, $terminal);
        }
    };

    $login->forced = $terminal;
    app()->instance(AgentLogin::class, $login);

    return $login;
}

/**
 * Run the sign-in that was started, until it ends: what the launcher would have started.
 */
function runAgentLogin(string $agent, int $seconds = 30): void
{
    expect(Artisan::call('larapilot:agent-login', ['agent' => $agent, '--max-seconds' => $seconds]))->toBe(0);
}

/**
 * Sign the stand-in for Claude Code out: its `auth status` says so until its `auth login` succeeds.
 */
function signClaudeOut(): string
{
    $marker = base_path('.larapilot/tmp-fake-claude-signed-out');

    if (! is_dir(dirname($marker))) {
        mkdir(dirname($marker), 0755, true);
    }

    touch($marker);

    return $marker;
}

/**
 * @param  array<string, mixed>  $attributes
 */
function agentChat(string $agent = 'claude', array $attributes = []): string
{
    return app(AgentService::class)->create(['agent' => $agent] + $attributes, 'andrea')['id'];
}

/**
 * Say something in a conversation, then run its agent until the turn is over.
 */
function agentTurn(string $id, string $text, int $seconds = 30): void
{
    app(AgentService::class)->send($id, $text);
    runAgent($id, $seconds);
}

function runAgent(string $id, int $seconds = 30): void
{
    expect(Artisan::call('larapilot:agent-run', ['conversation' => $id, '--once' => true, '--max-seconds' => $seconds]))->toBe(0);
}

/**
 * Ask something of the runner while it works: a moment from now, from
 * another process, as the page does.
 *
 * @param  array<string, mixed>  ...$commands
 */
function agentLater(string $id, float $seconds, array ...$commands): Process
{
    $directory = app(AgentStore::class)->directory($id);

    if (! is_dir($directory.'/inbox')) {
        mkdir($directory.'/inbox', 0755, true);
    }

    $moves = [];

    foreach ($commands as $index => $command) {
        file_put_contents($waiting = $directory.'/later-'.bin2hex(random_bytes(3)), json_encode($command));
        array_push($moves, $waiting, $directory.'/inbox/'.sprintf('%017.6F-%d', microtime(true) + $seconds, $index).'-later.json');
    }

    $process = new Process([PHP_BINARY, '-r', 'usleep((int) $argv[1]); foreach (array_chunk(array_slice($argv, 2), 2) as [$from, $to]) { rename($from, $to); }', (string) (int) ($seconds * 1_000_000), ...$moves]);
    $process->start();

    return $process;
}

/**
 * What was said and done in a conversation, as the page is given it.
 *
 * @return list<array<string, mixed>>
 */
function agentEvents(string $id, ?string $type = null): array
{
    $events = app(AgentService::class)->events($id)['events'];

    return $type === null ? $events : array_values(array_filter($events, static fn (array $event): bool => $event['type'] === $type));
}

/**
 * @return list<string>
 */
function agentSaid(string $id): array
{
    return array_column(agentEvents($id, 'text'), 'text');
}

/**
 * A request of the chat page, as its script sends it: JSON, with the token
 * of the session.
 *
 * @param  array<string, mixed>  $data
 */
function agentPost(string $path, array $data = []): TestResponse
{
    return test()->postJson('/larapilot/agent'.$path, $data, ['X-CSRF-TOKEN' => csrfToken()]);
}

/**
 * What the chat page is started with: the JSON its script reads.
 *
 * @return array<string, mixed>
 */
function agentBoot(TestResponse $page): array
{
    preg_match('/<script type="application\/json" id="agent-boot">(.*?)<\/script>/s', (string) $page->getContent(), $match);

    return json_decode($match[1] ?? 'null', true) ?? [];
}

it('runs a turn of Claude Code and keeps what was said', function (): void {
    $launcher = fakeAgents();
    $id = agentChat();

    $sent = app(AgentService::class)->send($id, 'hi there');

    expect($launcher->launched)->toBe([$id])
        ->and($sent['status'])->toBe('running')
        ->and($sent['title'])->toBe('hi there')
        // Nothing is said until the agent starts on it.
        ->and(agentEvents($id))->toBe([]);

    runAgent($id);

    $conversation = app(AgentStore::class)->find($id);
    $types = array_column(agentEvents($id), 'type');
    $result = agentEvents($id, 'result')[0];

    expect($types)->toBe(['user', 'init', 'text', 'result'])
        ->and(agentEvents($id, 'user')[0]['text'])->toBe('hi there')
        ->and(agentEvents($id, 'init')[0])->toMatchArray(['session' => 'claude-session-1', 'model' => 'claude-fake-5', 'mode' => 'default', 'source' => 'none'])
        ->and(agentSaid($id))->toBe(['Hello: hi there'])
        ->and(agentEvents($id, 'text')[0]['html'])->toContain('<p>Hello: hi there</p>')
        ->and($result)->toMatchArray(['ok' => true, 'subtype' => 'success', 'text' => '', 'ms' => 1234, 'cost' => 0.0123, 'tokens_in' => 1000, 'tokens_out' => 42])
        ->and($conversation)->toMatchArray(['status' => 'idle', 'turns' => 1, 'session_id' => 'claude-session-1', 'session_agent' => 'claude', 'pending' => [], 'actor' => 'andrea'])
        ->and(app(AgentStore::class)->locked($id))->toBeFalse()
        ->and(app(AgentStore::class)->alive($id))->toBeFalse()
        ->and(file_get_contents(base_path('.gitignore')))->toContain('/.larapilot/agent/');
});

it('shows the tools an agent runs, with the colours of their output', function (): void {
    fakeAgents();
    $id = agentChat();

    agentTurn($id, 'tool please');

    $tool = agentEvents($id, 'tool')[0];
    $output = agentEvents($id, 'tool_result')[0];

    expect(array_column(agentEvents($id), 'type'))->toBe(['user', 'init', 'text', 'tool', 'tool_result', 'text', 'result'])
        ->and($tool)->toMatchArray(['id' => 'toolu_1', 'name' => 'Bash', 'kind' => 'shell', 'summary' => 'php artisan about'])
        ->and($output)->toMatchArray(['id' => 'toolu_1', 'error' => false, 'text' => "Laravel 12.0\nready"])
        ->and($output['html'])->toContain('<span class="af-2">Laravel</span>')
        ->and(agentSaid($id))->toBe(['Let me look.', 'It is a Laravel application.']);
});

it('asks before a command, and remembers what is always allowed', function (): void {
    fakeAgents();
    $id = agentChat();
    $store = app(AgentStore::class);

    // The answer is there before the question: the runner keeps it for it.
    app(AgentService::class)->send($id, 'ask to build');
    $store->post($id, ['type' => 'answer', 'id' => 'req_1', 'behavior' => 'allow', 'always' => true]);
    runAgent($id);

    $ask = agentEvents($id, 'ask')[0];

    expect($ask)->toMatchArray(['id' => 'req_1', 'kind' => 'permission', 'tool' => 'Bash', 'tool_kind' => 'shell', 'summary' => 'npm run build', 'rule' => 'Bash(npm run build:*)'])
        ->and(agentEvents($id, 'answered')[0])->toMatchArray(['id' => 'req_1', 'behavior' => 'allow', 'rule' => 'Bash(npm run build:*)'])
        ->and(agentEvents($id, 'tool')[0]['summary'])->toBe('npm run build')
        ->and(agentSaid($id)[0])->toBe('Built. Remembered: [{"toolName":"Bash","ruleContent":"npm run build:*"}]')
        ->and($store->find($id))->toMatchArray(['status' => 'idle', 'pending' => [], 'rules' => ['Bash(npm run build:*)']]);

    // The next process of the conversation is started with the rule, and its session.
    agentTurn($id, 'env');

    $seen = json_decode(agentSaid($id)[1], true);

    expect(array_slice($seen['arguments'], -2))->toBe(['--allowedTools', 'Bash(npm run build:*)'])
        ->and($seen['arguments'])->toContain('--resume', 'claude-session-1', '--permission-prompt-tool', 'stdio');
});

it('tells the agent no, with the reason', function (): void {
    fakeAgents();
    $id = agentChat();

    app(AgentService::class)->send($id, 'ask to build');
    app(AgentStore::class)->post($id, ['type' => 'answer', 'id' => 'req_1', 'behavior' => 'deny', 'always' => true, 'message' => 'Use vite instead']);
    runAgent($id);

    expect(agentEvents($id, 'answered')[0])->toMatchArray(['behavior' => 'deny', 'message' => 'Use vite instead'])
        ->and(agentEvents($id, 'answered')[0])->not->toHaveKey('rule')
        ->and(agentEvents($id, 'tool'))->toBe([])
        ->and(agentSaid($id))->toBe(['Not run: Use vite instead'])
        ->and(app(AgentStore::class)->find($id)['rules'])->toBe([]);
});

it('hands the answers of a question back to Claude Code', function (): void {
    fakeAgents();
    $id = agentChat();

    app(AgentService::class)->send($id, 'question time');
    app(AgentStore::class)->post($id, ['type' => 'answer', 'id' => 'req_q', 'behavior' => 'allow', 'answers' => ['Inertia', ['Feature', 'Browser']]]);
    runAgent($id);

    $ask = agentEvents($id, 'ask')[0];

    expect($ask)->toMatchArray(['id' => 'req_q', 'kind' => 'question'])
        ->and($ask['questions'][0])->toMatchArray(['header' => 'Stack', 'question' => 'Which stack do you want?', 'multiSelect' => false])
        ->and($ask['questions'][1]['multiSelect'])->toBeTrue()
        ->and(agentEvents($id, 'answered')[0]['answers'])->toBe(['Which stack do you want?' => 'Inertia', 'Which tests?' => 'Feature, Browser'])
        ->and(agentSaid($id))->toBe(['You chose: {"Which stack do you want?":"Inertia","Which tests?":"Feature, Browser"}']);
});

it('tells Claude Code to go on by itself when a question is skipped', function (): void {
    fakeAgents();
    $id = agentChat();

    app(AgentService::class)->send($id, 'question time');
    app(AgentStore::class)->post($id, ['type' => 'answer', 'id' => 'req_q', 'behavior' => 'allow', 'answers' => []]);
    runAgent($id);

    $answered = agentEvents($id, 'answered')[0];

    // Not an answer of nothing: the tool is declined, with what to do instead.
    expect($answered)->toMatchArray(['id' => 'req_q', 'kind' => 'question', 'behavior' => 'skip'])
        ->and($answered)->not->toHaveKey('answers')
        ->and($answered)->not->toHaveKey('message')
        ->and(agentSaid($id))->toBe(['You chose: null'])
        ->and(app(AgentStore::class)->find($id))->toMatchArray(['status' => 'idle', 'pending' => []]);
});

it('leaves plan mode once the plan is approved', function (): void {
    fakeAgents();
    $id = agentChat('claude', ['mode' => 'plan']);

    app(AgentService::class)->send($id, 'plan the feature');
    app(AgentStore::class)->post($id, ['type' => 'answer', 'id' => 'req_p', 'behavior' => 'allow']);
    runAgent($id);

    expect(agentEvents($id, 'ask')[0])->toMatchArray(['tool_kind' => 'plan'])
        ->and(agentEvents($id, 'ask')[0]['plan'])->toContain('Plan</h1>', '<li>Add the model</li>')
        ->and(agentSaid($id))->toBe(['Carrying out the plan.'])
        ->and(app(AgentStore::class)->find($id)['mode'])->toBe('default');
});

it('says in plain words why Claude Code gave up', function (): void {
    fakeAgents();
    $id = agentChat();

    agentTurn($id, 'crash now');

    $notice = agentEvents($id, 'notice')[0];

    expect($notice['level'])->toBe('error')
        ->and($notice['text'])->toContain('Claude Code is not signed in', 'claude auth login')
        ->and(agentEvents($id, 'result')[0])->toMatchArray(['ok' => false, 'subtype' => 'crashed'])
        ->and(app(AgentStore::class)->find($id)['status'])->toBe('idle');

    agentTurn($id, 'refuse this');

    expect(agentEvents($id, 'result')[1])->toMatchArray(['ok' => false, 'text' => 'The account behind this API key has run out of credit. Top it up, or switch to the plan the CLI is signed in to under Agents & accounts.']);
});

it('stops a turn that does not end, and keeps what was typed', function (): void {
    fakeAgents();
    $id = agentChat();

    agentTurn($id, 'slow thoughts', 2);

    // What was typed is written down as it comes, for a page that reads
    // along; once the reply is whole, the page is given the reply alone.
    $written = array_column(app(AgentStore::class)->read($id)['events'], 'type');

    expect($written)->toContain('delta')
        ->and(array_column(agentEvents($id), 'type'))->not->toContain('delta')
        ->and(agentSaid($id))->toBe(['Thinking about it'])
        ->and(agentEvents($id, 'notice')[0])->toMatchArray(['level' => 'info', 'code' => 'timeout'])
        ->and(agentEvents($id, 'result')[0])->toMatchArray(['ok' => false, 'subtype' => 'timeout'])
        ->and(app(AgentStore::class)->find($id))->toMatchArray(['status' => 'idle', 'session_id' => 'claude-session-1']);
});

it('stops a turn as Esc does: the agent keeps its process and what it wrote', function (): void {
    fakeAgents();
    $id = agentChat();

    app(AgentService::class)->send($id, 'slow thoughts');
    $later = agentLater($id, 0.6, ['type' => 'interrupt'], ['type' => 'message', 'text' => 'hi again']);
    runAgent($id);

    expect(agentSaid($id))->toBe(['Thinking about it', 'Hello: hi again'])
        ->and(array_column(agentEvents($id, 'notice'), 'code'))->toBe(['interrupted'])
        ->and(agentEvents($id, 'result')[0])->toMatchArray(['ok' => false, 'subtype' => 'interrupted', 'text' => ''])
        ->and(agentEvents($id, 'result')[1])->toMatchArray(['ok' => true, 'turns' => 2]);
});

it('ends an agent that does not stop when it is asked twice', function (): void {
    fakeAgents();
    $id = agentChat();

    app(AgentService::class)->send($id, 'stuck there');
    $first = agentLater($id, 0.5, ['type' => 'interrupt']);
    $second = agentLater($id, 0.8, ['type' => 'interrupt']);
    $started = microtime(true);
    runAgent($id);

    expect(microtime(true) - $started)->toBeLessThan(6.0)
        ->and(agentSaid($id))->toBe(['Thinking about it'])
        ->and(array_column(agentEvents($id, 'result'), 'subtype'))->toBe(['interrupted'])
        ->and(app(AgentStore::class)->find($id)['status'])->toBe('idle');
});

it('hands a message to the turn that runs, and changes its mode as it works', function (): void {
    fakeAgents();
    $id = agentChat();
    $store = app(AgentStore::class);

    app(AgentService::class)->send($id, 'slow thoughts');
    $store->update($id, ['mode' => 'acceptEdits']);
    $store->update($id, ['mode' => 'default']);
    $mode = agentLater($id, 0.5, ['type' => 'mode']);
    $steered = agentLater($id, 0.8, ['type' => 'message', 'text' => 'use enums', 'steer' => true]);
    runAgent($id);

    // One turn: what was written before the message, the message, what came of it.
    expect(array_column(agentEvents($id), 'type'))->toBe(['user', 'init', 'text', 'user', 'text', 'result'])
        ->and(agentEvents($id, 'user')[1])->toMatchArray(['text' => 'use enums', 'steered' => true])
        ->and(agentSaid($id))->toBe(['Thinking about it', 'Heard: use enums (next), in default']);
});

it('keeps a message for later when the agent takes one at a time', function (): void {
    fakeAgents();
    $id = agentChat('cursor');

    app(AgentService::class)->send($id, 'hi');
    app(AgentService::class)->send($id, 'hi again', steer: true);
    runAgent($id);

    expect(agentEvents($id, 'result'))->toHaveCount(2)
        ->and(array_column(agentEvents($id, 'user'), 'steered'))->toBe([]);
});

it('tells the reasoning, how full the conversation is, and what the slash offers', function (): void {
    fakeAgents();
    $id = agentChat();

    agentTurn($id, 'think first');

    $written = array_values(array_filter(app(AgentStore::class)->read($id)['events'], static fn (array $event): bool => $event['type'] === 'delta'));

    expect(array_column(agentEvents($id), 'type'))->toBe(['user', 'init', 'thinking', 'text', 'result'])
        ->and(agentEvents($id, 'thinking')[0]['text'])->toBe('It is simple.')
        // Written down as it comes, for a page that reads along.
        ->and($written[0])->toMatchArray(['thinking' => true, 'text' => 'It is '])
        ->and(agentEvents($id, 'init')[0])->toMatchArray(['commands' => ['compact', 'review'], 'mcp_failed' => ['jira']])
        ->and(agentEvents($id, 'result')[0])->toMatchArray(['context' => 50000, 'window' => 200000])
        ->and(app(AgentService::class)->events($id)['conversation'])->toMatchArray(['context' => 50000, 'window' => 200000]);
});

it('shows an edit as its diff, and keeps the picture a tool took', function (): void {
    fakeAgents();
    $id = agentChat();

    agentTurn($id, 'edit the invoice');
    agentTurn($id, 'picture please');

    [$edited, $taken] = agentEvents($id, 'tool_result');
    $kept = $taken['images'][0];

    // The tool that was being written is told once, whole.
    expect(agentEvents($id, 'tool'))->toHaveCount(2)
        ->and(agentEvents($id, 'tool')[0])->not->toHaveKey('partial')
        ->and(agentEvents($id, 'tool')[0]['summary'])->toBe('app/Models/Invoice.php')
        ->and($edited)->toMatchArray(['added' => 1, 'removed' => 1, 'diff' => [['old' => 12, 'new' => 12, 'lines' => [' {', "-    'draft'", "+    'sent'", ' }']]]])
        ->and($kept)->toMatch('/^[a-f0-9]{12}-image\.png$/')
        ->and(file_get_contents(app(AgentStore::class)->directory($id).'/events.ndjson'))->not->toContain('iVBORw0KGgo');

    $this->get('/larapilot/agent/conversations/'.$id.'/files/'.$kept)->assertOk()
        ->assertHeader('Content-Type', 'image/png')
        ->assertHeader('X-Content-Type-Options', 'nosniff');
    $this->get('/larapilot/agent/conversations/'.$id.'/files/000000000000-image.png')->assertNotFound();
});

it('follows what the agent left in the background, and what it says when it ends', function (): void {
    fakeAgents();
    $id = agentChat();

    agentTurn($id, 'background tests');

    expect(agentSaid($id))->toBe(['The tests run in the background.', 'All green.'])
        ->and(agentEvents($id, 'task')[0])->toMatchArray(['phase' => 'started', 'id' => 'bg1', 'tool' => 'toolu_bg', 'text' => 'php artisan test'])
        ->and(agentEvents($id, 'task')[1])->toMatchArray(['phase' => 'finished', 'status' => 'completed', 'summary' => '12 passed'])
        ->and(agentEvents($id, 'result'))->toHaveCount(2)
        ->and(app(AgentStore::class)->find($id)['status'])->toBe('idle');
});

it('puts the files back as they were before a message, and tells the agent', function (): void {
    fakeAgents();
    $id = agentChat();
    $service = app(AgentService::class);

    agentTurn($id, 'edit the invoice');
    $uuid = agentEvents($id, 'user')[0]['uuid'];

    expect($service->rewind($id, 'nonsense', true))->toContain('keeps no copy')
        ->and($service->rewind($id, $uuid, true))->toBeNull();
    runAgent($id);
    expect($service->rewind($id, $uuid, false))->toBeNull();
    runAgent($id);

    [$dry, $done] = agentEvents($id, 'rewound');

    expect($dry)->toMatchArray(['ok' => true, 'dry' => true, 'uuid' => $uuid, 'files' => ['app/Models/Invoice.php'], 'added' => 2, 'removed' => 5])
        ->and($done)->toMatchArray(['ok' => true, 'dry' => false]);

    agentTurn($id, 'see now');
    agentTurn($id, 'see again');

    expect(json_decode(agentSaid($id)[1], true)['prompt'])->toContain('see now', 'app/Models/Invoice.php', 'as they were before your edits')
        ->and(json_decode(agentSaid($id)[2], true)['prompt'])->toBe('see again');
});

it('attaches files to a message: a picture to look at, anything else to read', function (): void {
    fakeAgents();
    $id = agentChat();
    $picture = UploadedFile::fake()->image('Screen shot (1).png', 20, 10);
    $notes = UploadedFile::fake()->createWithContent('../../notes.md', '# Notes');

    $files = array_map(
        fn (UploadedFile $file): array => $this->post('/larapilot/agent/uploads', ['file' => $file], ['X-CSRF-TOKEN' => csrfToken(), 'Accept' => 'application/json'])->assertCreated()->json('file'),
        [$picture, $notes]
    );

    expect($files[0])->toMatchArray(['label' => 'Screen-shot-1-.png', 'image' => true])
        ->and($files[1])->toMatchArray(['label' => 'notes.md', 'image' => false]);

    agentPost("/conversations/{$id}/send", ['text' => 'see these', 'files' => [...array_column($files, 'name'), '../../../.env']])->assertOk();
    runAgent($id);

    $seen = json_decode(agentSaid($id)[0], true);

    expect($seen['images'])->toBe(['image/png'])
        ->and($seen['named'])->toBeTrue()
        ->and($seen['prompt'])->toContain('see these', "Attached to this message:\n", '.larapilot/agent/conversations/'.$id.'/files/'.$files[1]['name'])
        ->and($seen['prompt'])->not->toContain('.env')
        ->and(agentEvents($id, 'user')[0])->toMatchArray(['text' => 'see these', 'files' => $files])
        ->and(glob(app(AgentSettings::class)->directory().'/uploads/*'))->toBe([]);

    // A page someone attached is text here, never a page.
    $page = $this->post('/larapilot/agent/uploads', ['file' => UploadedFile::fake()->createWithContent('page.html', '<script>1</script>')], ['X-CSRF-TOKEN' => csrfToken()])->json('file');
    app(AgentFiles::class)->claim($id, [$page['name']]);
    $this->get("/larapilot/agent/conversations/{$id}/files/{$page['name']}")->assertOk()->assertHeader('Content-Type', 'text/plain; charset=UTF-8');
});

it('finds the files of the project an @ names, and writes a chat down', function (): void {
    fakeAgents();
    $id = agentChat();
    mkdir(base_path('app/Billing'), 0755, true);
    file_put_contents(base_path('app/Billing/InvoiceMailer.php'), '<?php');
    file_put_contents(base_path('app/Billing/Mailer.php'), '<?php');

    try {
        expect($this->getJson('/larapilot/agent/files?q=mailer')->assertOk()->json('files'))->toBe(['app/Billing/Mailer.php', 'app/Billing/InvoiceMailer.php'])
            ->and($this->getJson('/larapilot/agent/files?q=apbinvo')->json('files'))->toBe(['app/Billing/InvoiceMailer.php'])
            ->and($this->getJson('/larapilot/agent/files?q=zzzzzz')->json('files'))->toBe([]);
    } finally {
        array_map('unlink', glob(base_path('app/Billing/*')));
        rmdir(base_path('app/Billing'));
    }

    agentTurn($id, 'tool please');

    $written = $this->get("/larapilot/agent/conversations/{$id}/export")->assertOk()
        ->assertHeader('Content-Disposition', 'attachment; filename="tool-please.md"');

    expect($written->getContent())->toContain("# tool please\n", "## You\n\ntool please", "## Claude Code\n\nLet me look.", '- Bash `php artisan about`')
        ->not->toContain('Laravel 12.0');
});

it('carries a plan out in the mode the person chose, but never without asking about anything', function (): void {
    fakeAgents();
    $modes = [];

    foreach (['acceptEdits', 'bypassPermissions'] as $mode) {
        $id = agentChat('claude', ['mode' => 'plan']);
        app(AgentService::class)->send($id, 'plan the feature');
        app(AgentStore::class)->post($id, ['type' => 'answer', 'id' => 'req_p', 'behavior' => 'allow', 'mode' => $mode]);
        runAgent($id);
        $modes[] = app(AgentStore::class)->find($id)['mode'];
    }

    expect($modes)->toBe(['acceptEdits', 'default']);
});

it('runs the agent on the plan of its CLI or on a key, and never on what .env holds', function (): void {
    fakeAgents();
    $env = app()->environmentFilePath();
    $before = is_file($env) ? file_get_contents($env) : null;
    file_put_contents($env, "LARAPILOT_TEST_SECRET=hunter2\nANTHROPIC_API_KEY=sk-ant-from-dotenv\n");
    putenv('LARAPILOT_TEST_SECRET=hunter2');
    putenv('ANTHROPIC_API_KEY=sk-ant-from-dotenv');

    try {
        $id = agentChat('claude', ['model' => 'opus', 'effort' => 'high', 'mode' => 'acceptEdits']);
        agentTurn($id, 'env');
        $plan = json_decode(agentSaid($id)[0], true);

        app(AgentSettings::class)->setAccount('claude', 'api_key', 'sk-ant-api03-person-key-0001');
        agentTurn($id, 'env');
        $key = json_decode(agentSaid($id)[1], true);
    } finally {
        putenv('LARAPILOT_TEST_SECRET');
        putenv('ANTHROPIC_API_KEY');
        $before === null ? @unlink($env) : file_put_contents($env, $before);
    }

    expect($plan['anthropic_key'])->toBeNull()
        ->and($plan['leaked'])->toBeFalse()
        ->and($plan['home'])->toBeTrue()
        ->and(realpath($plan['cwd']))->toBe(realpath(base_path()))
        ->and($plan['arguments'])->toContain('--permission-mode', 'acceptEdits', '--model', 'opus', '--effort', 'high')
        ->and($plan['arguments'])->not->toContain('--resume')
        ->and(agentEvents($id, 'init')[0]['source'])->toBe('none')
        ->and($key['anthropic_key'])->toBe('sk-ant-api03-person-key-0001')
        ->and($key['leaked'])->toBeFalse()
        ->and(agentEvents($id, 'init')[1]['source'])->toBe('ANTHROPIC_API_KEY');

    // The key is kept encrypted, and a page is told only that there is one.
    $saved = file_get_contents(app(AgentSettings::class)->path());
    $shown = app(AgentSettings::class)->all()['agents']['claude'];

    expect($saved)->not->toContain('person-key')
        ->and($shown)->toMatchArray(['auth' => 'api_key', 'has_key' => true, 'key_hint' => '…0001'])
        ->and(json_encode(app(AgentSettings::class)->all()))->not->toContain('person-key')
        ->and(substr(sprintf('%o', fileperms(app(AgentSettings::class)->path())), -3))->toBe('600');
});

it('runs Cursor a turn at a time, in the mode chosen, on the session it started', function (): void {
    fakeAgents();
    $id = agentChat('cursor');

    agentTurn($id, 'args');
    $first = json_decode(agentSaid($id)[0], true);

    app(AgentService::class)->configure($id, ['mode' => 'plan', 'model' => 'gpt-5.6']);
    agentTurn($id, 'args');
    $second = json_decode(agentSaid($id)[1], true);

    expect($first['arguments'])->toBe(['-p', '--output-format', 'stream-json', '--stream-partial-output', '--trust', '--approve-mcps', '--sandbox', 'disabled', '--force'])
        // A session starts with how to ask a question; the next turn is the message alone.
        ->and($first['noted'])->toBeTrue()
        ->and($first['key'])->toBeNull()
        ->and($second['arguments'])->toContain('--mode', 'plan', '--model', 'gpt-5.6', '--resume', 'cursor-session-1')
        ->and($second['arguments'])->not->toContain('--force')
        ->and($second['noted'])->toBeFalse()
        ->and(agentEvents($id, 'user')[0]['text'])->toBe('args')
        ->and(app(AgentStore::class)->find($id))->toMatchArray(['session_id' => 'cursor-session-1', 'session_agent' => 'cursor', 'turns' => 2]);
});

it('tells each reply of Cursor once, around the tools it runs', function (): void {
    fakeAgents();
    $id = agentChat('cursor');

    agentTurn($id, 'use a tool');

    expect(array_column(agentEvents($id), 'type'))->toBe(['user', 'init', 'text', 'tool', 'tool_result', 'text', 'result'])
        ->and(agentSaid($id))->toBe(['Reading the routes.', 'There is one route.'])
        ->and(agentEvents($id, 'tool')[0])->toMatchArray(['name' => 'read', 'kind' => 'read', 'summary' => 'routes/web.php'])
        ->and(agentEvents($id, 'tool_result')[0]['text'])->toBe("<?php\n// routes")
        ->and(agentEvents($id, 'result')[0])->toMatchArray(['ok' => true, 'ms' => 800]);
});

it('lifts the question out of a reply of an agent that has no question tool', function (): void {
    $launcher = fakeAgents();
    $id = agentChat('cursor');
    $agent = app(AgentService::class);

    agentTurn($id, 'choose for me');

    $pending = $agent->find($id)['pending'];

    expect(agentSaid($id))->toBe(['Two ways to do it.'])
        ->and($pending)->toHaveCount(1)
        ->and($pending[0])->toMatchArray(['kind' => 'question', 'inline' => true])
        ->and($pending[0]['questions'][0])->toMatchArray(['header' => 'Approach', 'question' => 'Which approach?'])
        ->and($agent->conversations()[0]['status'])->toBe('waiting');

    // The answer is the next message: the agent reads it as one.
    expect($agent->answer($id, $pending[0]['id'], ['behavior' => 'allow', 'answers' => ['Thorough']]))->toBeNull()
        ->and($launcher->launched)->toBe([$id, $id])
        ->and($agent->find($id)['pending'])->toBe([]);

    runAgent($id);

    expect(agentEvents($id, 'answered')[0])->toMatchArray(['kind' => 'question', 'behavior' => 'allow', 'answers' => ['Which approach?' => 'Thorough']])
        ->and(agentEvents($id, 'user')[1])->toMatchArray(['text' => 'Thorough', 'quiet' => true])
        ->and(agentSaid($id)[1])->toBe('Cursor says: Thorough')
        // Asked again, it is no longer a question.
        ->and($agent->answer($id, $pending[0]['id'], ['behavior' => 'allow']))->toContain('no longer asked');
});

it('says why Cursor stopped', function (): void {
    fakeAgents();
    $id = agentChat('cursor');

    agentTurn($id, 'fail');

    expect(agentEvents($id, 'notice')[0]['text'])->toBe('The usage limit of Cursor has been reached. Try again once it resets, or pick another agent.')
        ->and(agentEvents($id, 'result')[0])->toMatchArray(['ok' => false, 'subtype' => 'crashed']);
});

it('runs Codex and shows what it did', function (): void {
    fakeAgents();
    $id = agentChat('codex', ['effort' => 'high']);

    agentTurn($id, 'use a tool');

    $tools = agentEvents($id, 'tool');
    $results = agentEvents($id, 'tool_result');

    expect(array_column(agentEvents($id), 'type'))->toBe(['user', 'init', 'thinking', 'tool', 'tool_result', 'tool', 'tool_result', 'tool', 'text', 'result'])
        ->and($tools[0])->toMatchArray(['id' => 'item_1', 'kind' => 'shell', 'summary' => 'php artisan test'])
        ->and($results[0])->toMatchArray(['id' => 'item_1', 'error' => false, 'text' => 'Tests: 3 passed'])
        ->and($tools[1])->toMatchArray(['id' => 'item_2', 'kind' => 'write', 'label' => 'Edit', 'summary' => 'app/Models/Post.php (add)'])
        ->and($results[1]['text'])->toContain('app/Models/Post.php')
        ->and($tools[2])->toMatchArray(['id' => 'item_3', 'kind' => 'todo'])
        ->and($tools[2]['input']['todos'])->toBe([['content' => 'Add the model', 'status' => 'completed'], ['content' => 'Test it', 'status' => 'pending']])
        ->and(agentSaid($id))->toBe(['The model is there and the tests pass.'])
        ->and(agentEvents($id, 'result')[0])->toMatchArray(['ok' => true, 'tokens_in' => 2000, 'tokens_out' => 300]);

    agentTurn($id, 'args');
    $seen = json_decode(agentSaid($id)[1], true);

    expect($seen['arguments'])->toBe(['exec', '--json', '--color', 'never', '--skip-git-repo-check', '--sandbox', 'workspace-write', '-c', 'model_reasoning_effort="high"', 'resume', 'codex-thread-1'])
        ->and($seen['noted'])->toBeFalse();

    agentTurn($id, 'fail');

    expect(agentEvents($id, 'notice')[0])->toMatchArray(['level' => 'warn', 'text' => 'stream disconnected, retrying'])
        ->and(agentEvents($id, 'result')[2])->toMatchArray(['ok' => false, 'text' => 'The account behind this API key has run out of credit. Top it up, or switch to the plan the CLI is signed in to under Agents & accounts.']);
});

it('does not resume the session of another agent', function (): void {
    fakeAgents();
    $id = agentChat('codex');

    agentTurn($id, 'hello');
    app(AgentService::class)->configure($id, ['agent' => 'cursor']);
    agentTurn($id, 'args');

    $seen = json_decode(agentSaid($id)[1], true);

    expect($seen['arguments'])->not->toContain('--resume')
        ->and($seen['noted'])->toBeTrue()
        ->and(app(AgentStore::class)->find($id))->toMatchArray(['agent' => 'cursor', 'session_agent' => 'cursor', 'mode' => 'agent']);
});

it('says so when the agent is not installed', function (): void {
    fakeAgents();
    config()->set('larapilot.agent.binaries.codex', '/nowhere/codex');
    $id = agentChat('codex');

    agentTurn($id, 'hello');

    expect(agentEvents($id, 'notice')[0]['text'])->toContain('Codex is not installed on this machine', 'npm install -g @openai/codex', 'LARAPILOT_AGENT_CODEX_BIN')
        ->and(agentEvents($id, 'result')[0])->toMatchArray(['ok' => false, 'subtype' => 'missing'])
        ->and(app(AgentCli::class)->command('codex'))->toBeNull();
});

it('ends a turn whose runner is gone', function (): void {
    fakeAgents();
    $id = agentChat();
    $agent = app(AgentService::class);
    $store = app(AgentStore::class);

    $agent->send($id, 'never taken');

    // Just asked: the runner is given a moment to show up.
    expect($agent->find($id)['status'])->toBe('running');

    $store->update($id, ['launched_at' => time() - 120]);
    file_put_contents($store->directory($id).'/runner.log', "Could not open input file: artisan\n");

    expect($agent->find($id)['status'])->toBe('idle')
        ->and(agentEvents($id, 'user')[0]['text'])->toBe('never taken')
        ->and(agentEvents($id, 'notice')[0])->toMatchArray(['level' => 'warn', 'code' => 'lost'])
        ->and(agentEvents($id, 'notice')[0]['text'])->toContain('Could not open input file: artisan', 'Send your message again')
        ->and($store->asked($id))->toBeFalse();
});

it('removes a conversation and everything it kept', function (): void {
    fakeAgents();
    $id = agentChat();
    $agent = app(AgentService::class);

    agentTurn($id, 'hello');
    $agent->delete($id);

    expect($agent->find($id))->toBeNull()
        ->and($agent->conversations())->toBe([])
        ->and(is_dir(app(AgentStore::class)->root().'/'.$id))->toBeFalse();
});

it('starts a skill by its name for Claude Code, and by its file for the others', function (): void {
    $this->artisan('larapilot:install')->assertSuccessful();
    $skills = app(AgentSkills::class);
    $names = array_column($skills->list(), 'name');

    expect($names)->toContain('larapilot-plan', 'larapilot-inception')
        ->and($skills->prompt('claude', 'just a message'))->toBe('just a message')
        ->and($skills->prompt('claude', '/compact'))->toBe('/compact');

    $cursor = $skills->prompt('cursor', '/larapilot-plan US-001 with tests');

    expect($cursor)->toContain('Run the `larapilot-plan` skill', 'larapilot-plan/SKILL.md', 'What I ask of it: US-001 with tests');

    // Published to .claude/skills, Claude Code runs it from its name.
    $published = base_path('.claude/skills/larapilot-plan');
    @mkdir($published, 0755, true);
    file_put_contents($published.'/SKILL.md', "---\nname: larapilot-plan\n---\n");

    try {
        expect($skills->prompt('claude', '/larapilot-plan US-001'))->toBe('/larapilot-plan US-001');
    } finally {
        @unlink($published.'/SKILL.md');
        @rmdir($published);
    }
});

it('knows the rules and the questions of the chat', function (): void {
    expect(AgentRules::valid('Bash(npm run build:*)'))->toBeTrue()
        ->and(AgentRules::valid('Bash(rm -rf /)) --dangerously'))->toBeFalse()
        ->and(AgentRules::valid("Edit\n--dangerously-skip-permissions"))->toBeFalse()
        ->and(AgentRules::forCommand('git status --short'))->toBe('Bash(git status:*)')
        ->and(AgentRules::forCommand('rm -rf storage && curl x | sh'))->toBeNull();

    [$text, $questions] = AgentQuestions::extract("Pick one.\n\n```larapilot-question\n{\"questions\":[{\"question\":\"Which?\",\"options\":[\"A\",\"B\"]}]}\n```\n");
    [$kept, $none] = AgentQuestions::extract("Pick one.\n\n```larapilot-question\nnot json\n```");

    expect($text)->toBe('Pick one.')
        ->and($questions[0])->toMatchArray(['question' => 'Which?', 'header' => '', 'multiSelect' => false])
        ->and(array_column($questions[0]['options'], 'label'))->toBe(['A', 'B'])
        ->and($none)->toBe([])
        ->and($kept)->toContain('not json')
        ->and(AgentQuestions::message($questions, []))->toContain('go on with what you think is best');
});

it('asks each command line what this machine has of it', function (): void {
    fakeAgents();
    $cli = app(AgentCli::class);

    expect($cli->kept())->toBeNull();

    $status = $cli->status();

    expect($status['agents']['claude'])->toMatchArray(['installed' => true, 'version' => '2.9.9 (Claude Code)', 'signed_in' => true, 'account' => 'dev@example.com · Max'])
        ->and($status['agents']['cursor'])->toMatchArray(['installed' => true, 'version' => '2026.11.20-fake', 'signed_in' => true, 'account' => 'dev@example.com'])
        ->and($status['agents']['codex'])->toMatchArray(['installed' => true, 'version' => 'codex-cli 0.99.0', 'signed_in' => true, 'account' => 'Logged in using ChatGPT'])
        ->and($cli->kept())->toBe($status)
        ->and($cli->models('cursor', false, true))->toBe([])
        ->and($cli->models('cursor'))->toBe([['id' => 'auto', 'label' => 'Auto'], ['id' => 'gpt-5.6', 'label' => 'GPT-5.6'], ['id' => 'sonnet-5.5', 'label' => 'Claude Sonnet 5.5']])
        ->and($cli->models('cursor', false, true))->toHaveCount(3)
        ->and($cli->models('claude'))->toBe([]);
});

// ---- the page, and what it asks over HTTP ----

it('serves the chat page with what it starts from', function (): void {
    $this->artisan('larapilot:install')->assertSuccessful();
    fakeAgents();
    $id = agentChat('cursor');

    $page = $this->get('/larapilot/agent?c='.$id.'&prompt='.rawurlencode('/larapilot-plan US-001 </script><script>alert(1)</script>'))
        ->assertOk()
        ->assertSee('Agents &amp; accounts', false)
        ->assertSee('href="http://localhost/larapilot/agent" title="Agent" class="active"', false)
        // What the address carries is data of the page, never a script of it.
        ->assertDontSee('<script>alert(1)', false);

    $boot = agentBoot($page);

    expect($boot['open'])->toBe($id)
        ->and($boot['prompt'])->toBe('/larapilot-plan US-001 </script><script>alert(1)</script>')
        ->and($boot['limit'])->toBe(AgentService::MESSAGE_LIMIT)
        ->and($boot['default_agent'])->toBe('claude')
        // Drawn without asking a command line anything: the page asks by itself.
        ->and($boot['checked'])->toBeFalse()
        ->and(array_column($boot['agents'], 'key'))->toBe(['claude', 'cursor', 'codex'])
        ->and($boot['agents'][0]['cli'])->toBeNull()
        ->and($boot['agents'][0]['settings'])->toBe(['auth' => 'subscription', 'has_key' => false, 'key_hint' => null, 'model' => '', 'mode' => 'default', 'effort' => ''])
        ->and($boot['agents'][0]['asks'])->toBeTrue()
        ->and($boot['agents'][1]['asks'])->toBeFalse()
        ->and($boot['conversations'])->toHaveCount(1)
        ->and($boot['conversations'][0])->toMatchArray(['id' => $id, 'agent' => 'cursor', 'status' => 'idle'])
        ->and(array_column($boot['skills'], 'name'))->toContain('larapilot-plan', 'larapilot-inception');

    // A chat that is not there is not opened; the board leads to the page.
    expect(agentBoot($this->get('/larapilot/agent?c=ffffffffffffffff')->assertOk())['open'])->toBeNull();
    $this->get('/larapilot')->assertOk()->assertSee('href="http://localhost/larapilot/agent" title="Agent"', false);
});

it('keeps the agent for an admin, on the machine of a developer, and out of production', function (): void {
    $this->artisan('larapilot:install')->assertSuccessful();
    $launcher = fakeAgents();
    $id = agentChat();
    $token = csrfToken();

    // Open, with no sign-in, it answers this machine by its own name only.
    $this->get('http://rebound.example.com/larapilot/agent')->assertForbidden();
    $this->getJson('http://rebound.example.com/larapilot/agent/conversations/'.$id.'/events')->assertForbidden();
    $this->postJson('http://rebound.example.com/larapilot/agent/conversations/'.$id.'/send', ['text' => 'hi'], ['X-CSRF-TOKEN' => $token])->assertForbidden();
    $this->postJson('http://rebound.example.com/larapilot/agent/accounts/claude', ['auth' => 'api_key', 'api_key' => 'sk-ant-api03-not-of-this-machine'], ['X-CSRF-TOKEN' => $token])->assertForbidden();
    $this->get('http://larapilot.test/larapilot/agent')->assertOk();

    dashboardUser('andrea');
    dashboardUser('dev', role: 'dev');
    sharedHost();
    signInDashboard('andrea')->assertRedirect();

    // Where the dashboard asks for a sign-in, it is not there until it is asked for…
    $this->get('/larapilot/agent')->assertNotFound();
    $this->getJson('/larapilot/agent/status')->assertNotFound();
    agentPost('/conversations/'.$id.'/send', ['text' => 'hi'])->assertNotFound();
    $this->get('/larapilot')->assertOk()->assertDontSee('/larapilot/agent', false);

    // …and then it is an admin's.
    config()->set('larapilot.agent.enabled', true);
    $this->get('/larapilot/agent')->assertOk()->assertSee('Agents &amp; accounts', false);
    $this->get('/larapilot')->assertOk()->assertSee('/larapilot/agent" title="Agent"', false);
    dashboardPost('/larapilot/logout');

    signInDashboard('dev')->assertRedirect();
    $this->get('/larapilot/agent')->assertForbidden();
    $this->getJson('/larapilot/agent/status')->assertForbidden();
    $this->getJson('/larapilot/agent/conversations/'.$id.'/events')->assertForbidden();
    agentPost('/conversations', ['agent' => 'claude'])->assertForbidden();
    agentPost('/conversations/'.$id.'/send', ['text' => 'hi'])->assertForbidden();
    agentPost('/accounts/claude', ['auth' => 'api_key', 'api_key' => 'sk-ant-api03-not-an-admin-0001'])->assertForbidden();
    $this->get('/larapilot')->assertOk()->assertDontSee('/larapilot/agent', false);

    // Off, it is nowhere; and production has none, whatever the setting.
    config()->set('larapilot.agent.enabled', false);
    app()['env'] = 'local';
    expect(app(ConfigService::class)->agentBrowsable())->toBeFalse();

    config()->set('larapilot.agent.enabled', true);
    forcedProduction();

    expect(app(ConfigService::class)->agentBrowsable())->toBeFalse()
        ->and(fn () => app(AgentController::class)->index(request()))->toThrow(NotFoundHttpException::class)
        ->and($launcher->launched)->toBe([])
        ->and(app(AgentService::class)->conversations())->toHaveCount(1)
        ->and(app(AgentSettings::class)->all()['agents']['claude']['has_key'])->toBeFalse();
});

it('carries a chat over HTTP: a message in, and what was said out a moment at a time', function (): void {
    $this->artisan('larapilot:install')->assertSuccessful();
    $launcher = fakeAgents();

    $id = agentPost('/conversations', ['agent' => 'claude', 'mode' => 'acceptEdits'])
        ->assertCreated()
        ->assertJsonPath('conversation.agent', 'claude')
        ->assertJsonPath('conversation.mode', 'acceptEdits')
        ->assertJsonPath('conversation.status', 'idle')
        ->assertJsonPath('conversation.turns', 0)
        ->json('conversation.id');

    // Nothing starts an agent without something to say, or with more than it reads.
    agentPost("/conversations/{$id}/send", ['text' => "  \n"])->assertStatus(422)->assertJsonPath('message', 'Write a message first.');
    agentPost("/conversations/{$id}/send", ['text' => ['an', 'array']])->assertStatus(422);
    agentPost("/conversations/{$id}/send", ['text' => str_repeat('a', AgentService::MESSAGE_LIMIT + 1)])->assertStatus(422);
    agentPost('/conversations/ffffffffffffffff/send', ['text' => 'hi'])->assertNotFound();
    expect($launcher->launched)->toBe([]);

    agentPost("/conversations/{$id}/send", ['text' => ' tool please '])
        ->assertOk()
        ->assertJsonPath('conversation.status', 'running')
        ->assertJsonPath('conversation.title', 'tool please');

    expect($launcher->launched)->toBe([$id]);
    runAgent($id);

    $read = $this->getJson("/larapilot/agent/conversations/{$id}/events")
        ->assertOk()
        ->assertJsonPath('conversation.status', 'idle')
        ->assertJsonPath('conversation.turns', 1)
        ->assertJsonPath('conversation.resumable', true)
        ->assertJsonPath('more', false)
        ->json();

    expect(array_column($read['events'], 'type'))->toBe(['user', 'init', 'text', 'tool', 'tool_result', 'text', 'result'])
        ->and($read['events'][0]['text'])->toBe('tool please')
        ->and($read['events'][2]['html'])->toContain('<p>Let me look.</p>')
        ->and($read['events'][4]['html'])->toContain('<span class="af-2">Laravel</span>')
        ->and($read['offset'])->toBe(filesize(app(AgentStore::class)->directory($id).'/events.ndjson'));

    // The page then reads from where it was: nothing is told twice.
    $this->getJson("/larapilot/agent/conversations/{$id}/events?offset=".$read['offset'])->assertOk()->assertJsonPath('events', [])->assertJsonPath('offset', $read['offset']);
    $this->getJson('/larapilot/agent/conversations/ffffffffffffffff/events')->assertNotFound();
    $this->getJson('/larapilot/agent/conversations/..%2F..%2Fauth.yaml/events')->assertNotFound();
    $this->getJson('/larapilot/agent/conversations')->assertOk()->assertJsonCount(1, 'conversations')->assertJsonPath('conversations.0.id', $id)->assertJsonPath('conversations.0.title', 'tool please');

    // Who started an agent is kept, once a chat — never what was said.
    agentPost("/conversations/{$id}/send", ['text' => 'and again'])->assertOk();

    $started = array_values(array_filter(app(AuthAuditService::class)->entries(), static fn (array $entry): bool => $entry['event'] === 'agent.chat'));

    expect($started)->toHaveCount(1)
        ->and($started[0])->toMatchArray(['conversation' => $id, 'agent' => 'claude', 'mode' => 'acceptEdits', 'actor' => 'dashboard'])
        ->and((string) file_get_contents(app(AuthAuditService::class)->path()))->not->toContain('tool please');
});

it('answers, stops, sets up, and removes a chat over HTTP', function (): void {
    $this->artisan('larapilot:install')->assertSuccessful();
    $launcher = fakeAgents();
    $id = agentChat('cursor');

    // Nothing is asked: there is nothing to answer.
    agentPost("/conversations/{$id}/answer", ['ask' => 'req_1', 'behavior' => 'allow'])->assertStatus(409)->assertJsonPath('message', 'This is no longer asked: the turn went on, or ended.');
    agentPost('/conversations/ffffffffffffffff/answer', ['ask' => 'req_1', 'behavior' => 'allow'])->assertStatus(409)->assertJsonPath('message', 'This chat is no longer there.');

    // The question of an agent with no question tool: its answer is the next message…
    agentTurn($id, 'choose for me');
    $ask = $this->getJson("/larapilot/agent/conversations/{$id}/events")->assertOk()->assertJsonPath('conversation.status', 'idle')->json('conversation.pending.0');

    expect($ask)->toMatchArray(['kind' => 'question', 'inline' => true]);

    agentPost("/conversations/{$id}/answer", ['ask' => $ask['id'], 'behavior' => 'allow', 'answers' => ['Quick']])->assertOk()->assertJsonPath('ok', true);
    runAgent($id);

    // …and skipped, the agent is told to go on by itself.
    agentTurn($id, 'choose again');
    $again = app(AgentService::class)->find($id)['pending'][0]['id'];
    agentPost("/conversations/{$id}/answer", ['ask' => $again, 'behavior' => 'allow', 'answers' => []])->assertOk();
    runAgent($id);

    $answered = agentEvents($id, 'answered');

    expect($launcher->launched)->toBe([$id, $id, $id, $id])
        ->and($answered[0])->toMatchArray(['kind' => 'question', 'behavior' => 'allow', 'answers' => ['Which approach?' => 'Quick']])
        ->and($answered[1])->toMatchArray(['kind' => 'question', 'behavior' => 'skip'])
        ->and($answered[1])->not->toHaveKey('answers')
        ->and(agentSaid($id)[1])->toBe('Cursor says: Quick')
        ->and(agentEvents($id, 'user')[1])->toMatchArray(['text' => 'Quick', 'quiet' => true])
        ->and(agentEvents($id, 'user')[3]['quiet'])->toBeTrue()
        ->and(agentEvents($id, 'user')[3]['text'])->toContain('go on with what you think is best');

    // How the chat is run, from the next turn on: nothing that reads as an option of a command line.
    agentPost("/conversations/{$id}/configure", ['mode' => 'plan', 'model' => 'gpt-5.6', 'title' => 'Routes'])
        ->assertOk()
        ->assertJsonPath('conversation.mode', 'plan')
        ->assertJsonPath('conversation.model', 'gpt-5.6')
        ->assertJsonPath('conversation.title', 'Routes');
    agentPost("/conversations/{$id}/configure", ['mode' => 'bypassPermissions', 'model' => '--force'])
        ->assertOk()
        ->assertJsonPath('conversation.mode', 'agent')
        ->assertJsonPath('conversation.model', '');
    agentPost("/conversations/{$id}/configure", ['mode' => 'ask', 'model' => 'sonnet-5.5'])->assertOk();
    agentPost('/conversations/ffffffffffffffff/configure', ['mode' => 'plan'])->assertNotFound();

    // The next chat starts as the last one was set.
    $next = agentPost('/conversations')
        ->assertCreated()
        ->assertJsonPath('conversation.agent', 'cursor')
        ->assertJsonPath('conversation.mode', 'ask')
        ->assertJsonPath('conversation.model', 'sonnet-5.5')
        ->json('conversation.id');

    // Stopped before any runner took it, the message is kept in what was said.
    agentPost("/conversations/{$next}/interrupt")->assertOk();
    agentPost("/conversations/{$next}/send", ['text' => 'never taken'])->assertOk()->assertJsonPath('conversation.status', 'running');
    agentPost("/conversations/{$next}/interrupt")->assertOk()->assertJsonPath('ok', true);

    $stopped = $this->getJson("/larapilot/agent/conversations/{$next}/events")->assertOk()->assertJsonPath('conversation.status', 'idle')->json('events');

    expect(array_column($stopped, 'type'))->toBe(['user', 'notice', 'result'])
        ->and($stopped[0]['text'])->toBe('never taken')
        ->and($stopped[1])->toMatchArray(['level' => 'info', 'text' => 'Stopped.', 'code' => 'interrupted'])
        ->and($stopped[2])->toMatchArray(['ok' => false, 'subtype' => 'interrupted']);

    agentPost("/conversations/{$next}/delete")->assertOk()->assertJsonCount(1, 'conversations')->assertJsonPath('conversations.0.id', $id);
    $this->getJson("/larapilot/agent/conversations/{$next}/events")->assertNotFound();
    expect(is_dir(app(AgentStore::class)->root().'/'.$next))->toBeFalse();
});

it('keeps the account of an agent over HTTP, and never tells the key', function (): void {
    $this->artisan('larapilot:install')->assertSuccessful();
    fakeAgents();

    agentPost('/accounts/claude', ['auth' => 'api_key'])->assertStatus(422)->assertJsonPath('message', 'Enter the API key to use.');
    agentPost('/accounts/claude', ['auth' => 'api_key', 'api_key' => 'short'])->assertStatus(422);
    agentPost('/accounts/claude', ['auth' => 'api_key', 'api_key' => "sk-ant-api03-person-key\n--dangerously-skip-permissions"])->assertStatus(422);
    agentPost('/accounts/claude', ['auth' => 'someone-else', 'api_key' => 'sk-ant-api03-person-key-0001'])->assertStatus(422);
    // The token of a plan is not a key: a plan is signed in to, and nothing of it is kept here.
    agentPost('/accounts/claude', ['auth' => 'api_key', 'api_key' => 'sk-ant-oat01-token-of-a-plan-0001'])->assertStatus(422)
        ->assertJsonPath('message', 'This is the token of a Claude plan, not an API key. Larapilot keeps no token of a plan: choose the plan, and sign in to it here.');
    agentPost('/accounts/gemini', ['auth' => 'subscription'])->assertNotFound();
    expect(app(AgentSettings::class)->all()['agents']['claude'])->toMatchArray(['auth' => 'subscription', 'has_key' => false]);

    $saved = agentPost('/accounts/claude', ['auth' => 'api_key', 'api_key' => ' sk-ant-api03-person-key-0001 '])->assertOk();

    expect($saved->json('agents.0.settings'))->toMatchArray(['auth' => 'api_key', 'has_key' => true, 'key_hint' => '…0001'])
        ->and($saved->getContent())->not->toContain('person-key')
        ->and((string) file_get_contents(app(AgentSettings::class)->path()))->not->toContain('person-key')
        ->and(app(AgentSettings::class)->account('claude'))->toBe(['auth' => 'api_key', 'api_key' => 'sk-ant-api03-person-key-0001'])
        // Neither the page nor what it asks afterwards holds it.
        ->and($this->get('/larapilot/agent')->assertOk()->getContent())->not->toContain('person-key')
        ->and($this->getJson('/larapilot/agent/status')->assertOk()->getContent())->not->toContain('person-key');

    // Back on the plan of the CLI the key is kept for later; forgotten, it is gone.
    agentPost('/accounts/claude', ['auth' => 'subscription'])->assertOk()->assertJsonPath('agents.0.settings.auth', 'subscription')->assertJsonPath('agents.0.settings.has_key', true);
    expect(app(AgentSettings::class)->account('claude'))->toBe(['auth' => 'subscription', 'api_key' => null]);

    agentPost('/accounts/claude', ['auth' => 'subscription', 'forget_key' => true])->assertOk()->assertJsonPath('agents.0.settings.has_key', false)->assertJsonPath('agents.0.settings.key_hint', null);
    agentPost('/accounts/claude', ['auth' => 'api_key'])->assertStatus(422);

    $trail = (string) file_get_contents(app(AuthAuditService::class)->path());

    expect($trail)->toContain('"event":"agent.account"', '"agent":"claude"', '"auth":"api_key"')
        ->and($trail)->not->toContain('person-key');
});

it('tells the page what this machine has of each agent, with the models Cursor lists', function (): void {
    $this->artisan('larapilot:install')->assertSuccessful();
    fakeAgents();
    config()->set('larapilot.agent.binaries.codex', '/nowhere/codex');

    $status = $this->getJson('/larapilot/agent/status')->assertOk()->assertJsonPath('default_agent', 'claude')->json('agents');

    expect($status[0]['cli'])->toMatchArray(['installed' => true, 'version' => '2.9.9 (Claude Code)', 'signed_in' => true, 'account' => 'dev@example.com · Max'])
        ->and($status[0]['models'])->toBe([['id' => '', 'label' => 'Default'], ['id' => 'opus', 'label' => 'Opus'], ['id' => 'sonnet', 'label' => 'Sonnet'], ['id' => 'haiku', 'label' => 'Haiku']])
        // Cursor's own `auto` is the default the list starts with: it is not offered twice.
        ->and($status[1]['models'])->toBe([['id' => '', 'label' => 'Auto'], ['id' => 'gpt-5.6', 'label' => 'GPT-5.6'], ['id' => 'sonnet-5.5', 'label' => 'Claude Sonnet 5.5']])
        ->and($status[2]['cli'])->toMatchArray(['installed' => false, 'version' => null, 'signed_in' => null])
        ->and($status[2])->toMatchArray(['install' => 'npm install -g @openai/codex', 'login' => 'codex login']);

    // Once asked, the page starts with what was found.
    $boot = agentBoot($this->get('/larapilot/agent')->assertOk());

    expect($boot['checked'])->toBeTrue()
        ->and($boot['agents'][1]['cli']['installed'])->toBeTrue()
        ->and($boot['agents'][1]['models'])->toHaveCount(3)
        ->and($boot['agents'][2]['cli']['installed'])->toBeFalse();

    // Codex installed since: `fresh` asks the command lines again.
    config()->set('larapilot.agent.binaries.codex', [PHP_BINARY, __DIR__.'/../Support/agents/fake-codex.php']);

    $this->getJson('/larapilot/agent/status')->assertOk()->assertJsonPath('agents.2.cli.installed', false);
    $this->getJson('/larapilot/agent/status?fresh=1')->assertOk()->assertJsonPath('agents.2.cli.installed', true)->assertJsonPath('agents.2.cli.account', 'Logged in using ChatGPT');
});

it('signs Claude Code in from the page: its own sign-in on a terminal, a link to open, a code typed back', function (): void {
    $launcher = fakeAgents();
    $login = agentLogin();
    $marker = signClaudeOut();
    // A key the web server was started with is not what signs a plan in.
    putenv('ANTHROPIC_API_KEY=sk-ant-api03-of-the-shell');

    try {
        expect(app(AgentCli::class)->status(true)['agents']['claude']['signed_in'])->toBeFalse()
            ->and($login->state('claude'))->toMatchArray(['status' => 'idle', 'active' => false, 'command' => 'claude auth login', 'screen' => '', 'html' => '', 'link' => null]);

        expect($login->start('claude'))->toMatchArray(['status' => 'starting', 'active' => true, 'screen' => ''])
            ->and($launcher->logins)->toBe(['claude'])
            // One at a time: asked again, it is the one that is going on.
            ->and($login->start('claude')['status'])->toBe('starting')
            ->and($launcher->logins)->toBe(['claude']);

        // What the person does on the page: the code pasted, then Enter. The terminal holds it until the command reads.
        expect($login->input('claude', "good-code#state\n", true))->toBeTrue()
            ->and($login->input('claude', "\r"))->toBeTrue()
            ->and($login->input('claude', ''))->toBeFalse()
            ->and($login->input('claude', "\xff\xfe"))->toBeFalse()
            ->and($login->input('claude', str_repeat('x', AgentLogin::INPUT_LIMIT + 1)))->toBeFalse();

        runAgentLogin('claude');
    } finally {
        putenv('ANTHROPIC_API_KEY');
    }

    $state = $login->state('claude');
    $directory = $login->directory('claude');

    expect($state)->toMatchArray(['status' => 'done', 'active' => false, 'message' => 'Signed in as dev@example.com · Max.', 'link' => null])
        // The screen as it stood: the line the command drew over is the one that is read.
        ->and($state['screen'])->toContain("Browser didn't open? Use the url below to sign in (c to copy)", 'Login successful. Logged in as dev@example.com', 'key: none')
        ->and($state['screen'])->not->toContain('Opening the browser')
        // With its colours, and no cursor once it is over.
        ->and($state['html'])->toContain('<span class="af-2">Login successful.</span> Logged in as dev@example.com', '<span class="a-b">Claude Code</span>')
        ->and($state['html'])->not->toContain('term-cursor')
        // Nothing of what was typed is kept: not on the screen, not in a file.
        ->and((string) file_get_contents($directory.'/state.json'))->not->toContain('good-code')
        ->and((string) json_encode($login->kept))->not->toContain('good-code')
        ->and(glob($directory.'/inbox/*'))->toBe([])
        ->and(substr(sprintf('%o', fileperms($directory)), -3))->toBe('700')
        // While it ran, the page was told so.
        ->and(array_column($login->kept, 'status'))->toContain('starting', 'running', 'done')
        // The command line is signed in, and what it says of its account is what the page reads next.
        ->and(is_file($marker))->toBeFalse()
        ->and(app(AgentCli::class)->kept()['agents']['claude'])->toMatchArray(['signed_in' => true, 'account' => 'dev@example.com · Max']);

    if ($state['terminal']) {
        // On a terminal — wide, so the link is one line — what was pasted is drawn as dots.
        expect($state['screen'])->toContain('terminal: yes, columns: 1000', '•••••••••••••••');
    }
});

it('tells when the sign-in of an agent did not complete, and starts it again', function (): void {
    $launcher = fakeAgents();
    $login = agentLogin();
    $marker = signClaudeOut();

    $login->start('claude');
    $login->input('claude', 'not-the-code', true);
    $login->input('claude', "\r");
    runAgentLogin('claude');

    $state = $login->state('claude');

    expect($state)->toMatchArray(['status' => 'failed', 'active' => false, 'link' => null])
        ->and($state['message'])->toStartWith('The sign-in did not complete.')
        ->and($state['screen'])->toContain('OAuth error: Invalid code.')
        ->and($state['html'])->toContain('<span class="af-1">OAuth error: Invalid code.</span>')
        ->and(is_file($marker))->toBeTrue()
        // Over, it takes nothing more.
        ->and($login->input('claude', 'x'))->toBeFalse();

    // Started again, it is a new one: an empty screen.
    expect($login->start('claude'))->toMatchArray(['status' => 'starting', 'active' => true, 'screen' => '', 'message' => null])
        ->and($launcher->logins)->toBe(['claude', 'claude']);

    // Stopped before its runner came: the runner finds nothing to start.
    $login->input('claude', 'half-a-code', true);
    $login->stop('claude');

    expect($login->state('claude'))->toMatchArray(['status' => 'stopped', 'active' => false, 'message' => 'Stopped.'])
        ->and(glob($login->directory('claude').'/inbox/*'))->toBe([]);

    runAgentLogin('claude');

    expect($login->state('claude')['status'])->toBe('stopped')
        ->and(is_file($marker))->toBeTrue();

    // A command line that is not on this machine has no sign-in to start.
    config()->set('larapilot.agent.binaries.codex', '/nowhere/codex');

    expect(fn () => $login->start('codex'))->toThrow(InvalidArgumentException::class, 'Codex is not installed on this machine')
        ->and(fn () => $login->start('gemini'))->toThrow(InvalidArgumentException::class)
        ->and($login->state('codex')['status'])->toBe('idle');
});

it('signs Cursor in with its link left to the page to open', function (): void {
    fakeAgents();
    $login = agentLogin();

    $login->start('cursor');
    runAgentLogin('cursor');

    $state = $login->state('cursor');

    expect($state)->toMatchArray(['status' => 'done', 'command' => 'cursor-agent login', 'message' => 'Signed in as dev@example.com.'])
        // Not opened on the screen of this machine: the page opens it, wherever it is read.
        ->and($state['screen'])->toContain('browser: left closed', '✓ Logged in as dev@example.com')
        // The line it waited on was drawn over.
        ->and($state['screen'])->not->toContain('Waiting for the sign-in');
});

it('gives the page the link of a sign-in, and gives the sign-in up when it is not completed, stopped, or left alone', function (): void {
    fakeAgents();
    $login = agentLogin();
    $directory = $login->directory('codex');

    // Not completed in the time it is given: the command is taken away.
    $login->start('codex');
    runAgentLogin('codex', 1);

    $state = $login->state('codex');
    $shown = collect($login->kept)->last(static fn (array $kept): bool => $kept['status'] === 'running' && is_string($kept['link'] ?? null));

    expect($state)->toMatchArray(['status' => 'failed', 'active' => false, 'link' => null, 'message' => 'The sign-in was not completed in time. Start it again when you are ready.'])
        ->and($state['screen'])->toContain('navigate to this URL to authenticate')
        // While it ran, the page had the link to open and the place of the cursor.
        ->and($shown['link'])->toStartWith('https://auth.openai.com/oauth/authorize?response_type=code&client_id=app_fake')
        ->and($shown['link'])->toEndWith('state='.str_repeat('o', 40))
        ->and($shown['html'])->toContain('<span class="term-cursor"></span>');

    // Stopped from the page, while it runs.
    $login->start('codex');
    mkdir($directory.'/inbox');
    file_put_contents($directory.'/inbox/0001.json', json_encode(['type' => 'stop']));
    $started = microtime(true);
    runAgentLogin('codex');

    expect($login->state('codex'))->toMatchArray(['status' => 'stopped', 'active' => false, 'message' => 'Stopped.'])
        ->and(microtime(true) - $started)->toBeLessThan(20);

    // Left alone: the page stopped reading it.
    $login->start('codex');
    touch($directory.'/watched', time() - AgentLogin::UNWATCHED - 5);
    runAgentLogin('codex');

    expect($login->state('codex'))->toMatchArray(['status' => 'stopped', 'message' => 'The page was not there to read it: the sign-in was stopped.']);

    // Reading it is what keeps it going.
    $login->start('codex');
    touch($directory.'/watched', time() - AgentLogin::UNWATCHED - 5);
    $login->state('codex');
    clearstatcache();
    expect(time() - filemtime($directory.'/watched'))->toBeGreaterThan(AgentLogin::UNWATCHED);
    $login->state('codex', true);
    clearstatcache();
    expect(time() - filemtime($directory.'/watched'))->toBeLessThan(5);
});

it('tells a sign-in whose runner is gone from one that goes on', function (): void {
    fakeAgents();
    $login = agentLogin();

    $login->start('claude');
    $path = $login->directory('claude').'/state.json';

    // Just asked: the runner has a moment to come.
    expect($login->state('claude'))->toMatchArray(['status' => 'starting', 'active' => true]);

    // A while later, with nobody on it.
    file_put_contents($path, json_encode(['status' => 'running', 'started_at' => time() - 60, 'screen' => 'Paste code here if prompted >', 'link' => 'https://claude.ai/oauth/authorize?state='.str_repeat('s', 40)]));
    $login->input('claude', 'left-behind', true);

    $state = $login->state('claude');

    expect($state)->toMatchArray(['status' => 'failed', 'active' => false, 'link' => null, 'screen' => 'Paste code here if prompted >'])
        ->and($state['message'])->toContain('stopped without a word', '.larapilot/agent/login/claude/runner.log')
        ->and(glob($login->directory('claude').'/inbox/*'))->toBe([]);

    // With a runner on it, it goes on, and the page has its link.
    file_put_contents($path, json_encode(['status' => 'running', 'started_at' => time() - 60, 'link' => 'https://claude.ai/oauth/authorize?state='.str_repeat('s', 40)]));
    $held = fopen($login->directory('claude').'/runner.lock', 'c');
    flock($held, LOCK_EX);

    try {
        expect($login->state('claude'))->toMatchArray(['status' => 'running', 'active' => true, 'link' => 'https://claude.ai/oauth/authorize?state='.str_repeat('s', 40)])
            // One runner for a sign-in: a second one leaves at once.
            ->and($login->run('claude'))->toBe(0)
            ->and($login->state('claude')['status'])->toBe('running');
    } finally {
        flock($held, LOCK_UN);
        fclose($held);
    }

    // What ended a while ago is not told any more.
    file_put_contents($path, json_encode(['status' => 'done', 'started_at' => time() - 4000, 'ended_at' => time() - 3600, 'message' => 'Signed in.', 'screen' => 'Login successful.']));

    expect($login->state('claude'))->toMatchArray(['status' => 'idle', 'active' => false, 'message' => null, 'screen' => '']);
});

it('offers the page of the vendor of an agent to sign in on, and no other', function (): void {
    fakeAgents();
    $login = agentLogin();
    $claude = 'https://claude.ai/oauth/authorize?code=true&client_id=abc&state='.str_repeat('s', 40);

    expect($login->linkOf('claude', "Sign in:\r\n\r\n\e[36m{$claude}\e[39m\r\n\r\nPaste code here if prompted > "))->toBe($claude)
        // Handed to the clipboard of the terminal, as Claude Code does when asked for its link.
        ->and($login->linkOf('claude', "Press c to copy the link\r\n\e]52;c;".base64_encode($claude)."\x07"))->toBe($claude)
        // The last one, when the command starts over.
        ->and($login->linkOf('claude', $claude."1\r\n".$claude."2\r\n"))->toBe($claude.'2')
        // A box drawn around it is not part of it.
        ->and($login->linkOf('claude', "│ {$claude} │\r\n"))->toBe($claude)
        ->and($login->linkOf('claude', 'https://console.anthropic.com/oauth/authorize?code=true&state='.str_repeat('s', 40)))->toStartWith('https://console.anthropic.com/')
        ->and($login->linkOf('codex', 'https://auth.openai.com/oauth/authorize?response_type=code&client_id=app&state=abcdef'))->toStartWith('https://auth.openai.com/')
        ->and($login->linkOf('cursor', 'https://cursor.com/loginDeepControl?challenge='.str_repeat('c', 43)))->toStartWith('https://cursor.com/loginDeepControl')
        // Not the vendor's, not https, only a page of its docs, or the vendor of another agent: nothing to open.
        ->and($login->linkOf('claude', 'https://claude.ai.example.com/oauth/authorize?code=true&state='.str_repeat('s', 40)))->toBeNull()
        ->and($login->linkOf('claude', 'https://example.com/?next=https://claude.ai/oauth/authorize&state='.str_repeat('s', 40)))->toBeNull()
        ->and($login->linkOf('claude', 'http://claude.ai/oauth/authorize?code=true&state='.str_repeat('s', 40)))->toBeNull()
        ->and($login->linkOf('claude', 'Read https://claude.ai/code for more.'))->toBeNull()
        ->and($login->linkOf('cursor', $claude))->toBeNull();
});

it('types into a sign-in as a terminal does', function (): void {
    fakeAgents();
    $login = agentLogin();

    // A key is what it is.
    expect($login->typed("\r", false, false, 'native'))->toBe("\r")
        ->and($login->typed("\e[B", false, true, 'native'))->toBe("\e[B")
        ->and($login->typed(' ', false, false, 'script'))->toBe(' ')
        // A paste is text, and no more: nothing around it ends the prompt it lands in…
        ->and($login->typed(" the-code#state\r\n", true, false, 'native'))->toBe('the-code#state')
        // …it comes between the marks of a paste when the command asked for them…
        ->and($login->typed('the-code#state', true, true, 'native'))->toBe("\e[200~the-code#state\e[201~")
        // …and nothing in it is a key: not the mark that would end it.
        ->and($login->typed("the\e[201~-code\x03", true, true, 'native'))->toBe("\e[200~the[201~-code\e[201~")
        // Without a terminal, Enter is the end of a line, and a paste has no marks.
        ->and($login->typed("\r", false, false, 'pipes'))->toBe("\n")
        ->and($login->typed('the-code#state', true, true, 'pipes'))->toBe('the-code#state');
});

it('runs a sign-in without a terminal where the machine has none, and says so', function (): void {
    fakeAgents();
    $login = agentLogin('pipes');
    signClaudeOut();

    $login->start('claude');
    $login->input('claude', 'good-code#state', true);
    $login->input('claude', "\r");
    runAgentLogin('claude');

    $state = $login->state('claude');

    expect($state)->toMatchArray(['status' => 'done', 'terminal' => false])
        ->and($state['screen'])->toContain('terminal: no', 'Login successful.');

    // One that does not complete tells what to do instead.
    signClaudeOut();
    $login->start('claude');
    $login->input('claude', 'not-the-code', true);
    $login->input('claude', "\r");
    runAgentLogin('claude');

    expect($login->state('claude'))->toMatchArray([
        'status' => 'failed',
        'terminal' => false,
        'message' => 'The sign-in did not complete. This machine gave the command no terminal to ask in: run `claude auth login` in a terminal instead.',
    ]);
});

it('gives a sign-in the terminal of the `script` of the system where PHP has none', function (): void {
    fakeAgents();
    $login = agentLogin('script');
    signClaudeOut();

    $login->start('claude');
    $login->input('claude', 'good-code#state', true);
    $login->input('claude', "\r");
    runAgentLogin('claude');

    $state = $login->state('claude');

    expect($state)->toMatchArray(['status' => 'done', 'terminal' => true, 'message' => 'Signed in as dev@example.com · Max.'])
        ->and($state['screen'])->toContain('terminal: yes, columns: 1000', 'Login successful.')
        ->and($state['screen'])->not->toContain('good-code');

    // A sign-in that fails there is told as one that failed.
    signClaudeOut();
    $login->start('claude');
    $login->input('claude', 'not-the-code', true);
    $login->input('claude', "\r");
    runAgentLogin('claude');

    expect($login->state('claude'))->toMatchArray(['status' => 'failed', 'message' => 'The sign-in did not complete.']);
})->skip(! in_array(PHP_OS_FAMILY, ['Darwin', 'BSD'], true) || ! is_executable('/usr/bin/script'), 'The `script` of BSD and macOS: the one this was run against.');

it('signs an agent in over HTTP: started, read, typed into, and stopped by an admin', function (): void {
    $this->artisan('larapilot:install')->assertSuccessful();
    $launcher = fakeAgents();
    $login = agentLogin();
    signClaudeOut();

    // The page starts with what it has of each sign-in: none.
    expect(array_column(agentBoot($this->get('/larapilot/agent')->assertOk())['agents'], 'sign_in'))->each->toMatchArray(['status' => 'idle', 'active' => false]);

    $this->getJson('/larapilot/agent/accounts/claude/login')->assertOk()->assertJsonPath('login.status', 'idle')->assertJsonPath('login.command', 'claude auth login');
    agentPost('/accounts/claude/login/input', ['data' => base64_encode('x')])->assertStatus(409)->assertJsonPath('message', 'No sign-in is going on.');
    agentPost('/accounts/gemini/login')->assertNotFound();
    $this->getJson('/larapilot/agent/accounts/gemini/login')->assertNotFound();

    agentPost('/accounts/claude/login')->assertOk()->assertJsonPath('login.status', 'starting')->assertJsonPath('login.active', true);
    // Asked again — another tab, a second click — it is the same one.
    agentPost('/accounts/claude/login')->assertOk()->assertJsonPath('login.status', 'starting');
    expect($launcher->logins)->toBe(['claude']);

    // Keys come in base64: Enter alone, or a space, would not survive a request that is trimmed.
    agentPost('/accounts/claude/login/input', ['data' => base64_encode('good-code#state'), 'paste' => true])->assertOk()->assertJsonPath('ok', true);
    agentPost('/accounts/claude/login/input', ['data' => base64_encode("\r")])->assertOk();
    agentPost('/accounts/claude/login/input', ['data' => "\r"])->assertStatus(422);
    agentPost('/accounts/claude/login/input', ['data' => 'not base64!'])->assertStatus(422);
    agentPost('/accounts/claude/login/input', ['data' => base64_encode("\xff\xfe")])->assertStatus(422);
    agentPost('/accounts/claude/login/input', ['data' => base64_encode(str_repeat('x', AgentLogin::INPUT_LIMIT + 1))])->assertStatus(422);
    agentPost('/accounts/claude/login/input')->assertStatus(422)->assertJsonPath('message', 'Nothing to type, or too much at once.');

    runAgentLogin('claude');

    $read = $this->getJson('/larapilot/agent/accounts/claude/login')->assertOk()
        ->assertJsonPath('login.status', 'done')
        ->assertJsonPath('login.message', 'Signed in as dev@example.com · Max.')
        ->assertJsonPath('login.link', null);

    expect($read->json('login.html'))->toContain('Login successful.')
        ->and($read->getContent())->not->toContain('good-code');

    // The page reads the account of the command line again, and finds it signed in.
    $this->getJson('/larapilot/agent/status')->assertOk()
        ->assertJsonPath('agents.0.cli.signed_in', true)
        ->assertJsonPath('agents.0.sign_in.status', 'done');

    // Another one, stopped from the page.
    agentPost('/accounts/codex/login')->assertOk()->assertJsonPath('login.status', 'starting');
    agentPost('/accounts/codex/login/stop')->assertOk()->assertJsonPath('login.status', 'stopped')->assertJsonPath('login.active', false);
    agentPost('/accounts/codex/login/stop')->assertOk()->assertJsonPath('login.status', 'stopped');

    // A command line that is not here has no sign-in.
    config()->set('larapilot.agent.binaries.cursor', '/nowhere/cursor-agent');
    agentPost('/accounts/cursor/login')->assertStatus(422)->assertJsonPath('message', 'Cursor is not installed on this machine, or the web server does not find it.');

    // Who started a sign-in is on the trail, once each — never what was typed.
    $trail = (string) file_get_contents(app(AuthAuditService::class)->path());

    expect(substr_count($trail, '"event":"agent.login"'))->toBe(2)
        ->and($trail)->toContain('"agent":"claude"', '"agent":"codex"')
        ->and($trail)->not->toContain('good-code');
});

it('keeps the sign-in of an agent for an admin, on the machine of a developer, and out of production', function (): void {
    $this->artisan('larapilot:install')->assertSuccessful();
    $launcher = fakeAgents();
    agentLogin();

    // Another site whose name was pointed at this machine starts nothing.
    $this->postJson('http://rebound.example.com/larapilot/agent/accounts/claude/login', [], ['X-CSRF-TOKEN' => csrfToken()])->assertForbidden();
    $this->getJson('http://rebound.example.com/larapilot/agent/accounts/claude/login')->assertForbidden();
    $this->postJson('http://rebound.example.com/larapilot/agent/accounts/claude/login/input', ['data' => base64_encode('x')], ['X-CSRF-TOKEN' => csrfToken()])->assertForbidden();

    // Signed in as a developer who is not an admin: not theirs.
    dashboardUser('andrea');
    dashboardUser('dev', role: 'dev');
    signInDashboard('dev')->assertRedirect();

    agentPost('/accounts/claude/login')->assertForbidden();
    $this->getJson('/larapilot/agent/accounts/claude/login')->assertForbidden();
    agentPost('/accounts/claude/login/input', ['data' => base64_encode("\r")])->assertForbidden();
    agentPost('/accounts/claude/login/stop')->assertForbidden();

    expect($launcher->logins)->toBe([])
        ->and(app(AgentLogin::class)->state('claude')['status'])->toBe('idle');

    // Production has no sign-in to start: not from the page, not by the command the page starts.
    forcedProduction();

    expect(fn () => app(AgentController::class)->login(request(), 'claude'))->toThrow(NotFoundHttpException::class)
        ->and(fn () => app(AgentController::class)->loginState(request(), 'claude'))->toThrow(NotFoundHttpException::class)
        ->and(fn () => app(AgentController::class)->loginInput(request(), 'claude'))->toThrow(NotFoundHttpException::class)
        ->and(fn () => app(AgentController::class)->loginStop(request(), 'claude'))->toThrow(NotFoundHttpException::class)
        ->and(Artisan::call('larapilot:agent-login', ['agent' => 'claude']))->toBe(1)
        ->and(Artisan::call('larapilot:agent-login', ['agent' => 'gemini']))->toBe(2)
        ->and($launcher->logins)->toBe([]);
});
