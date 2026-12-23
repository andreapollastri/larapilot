<?php

declare(strict_types=1);

namespace Larapilot\Http\Controllers;

use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use InvalidArgumentException;
use Larapilot\Services\Agent\AgentCatalog;
use Larapilot\Services\Agent\AgentCli;
use Larapilot\Services\Agent\AgentFiles;
use Larapilot\Services\Agent\AgentLogin;
use Larapilot\Services\Agent\AgentService;
use Larapilot\Services\Agent\AgentSettings;
use Larapilot\Services\Agent\AgentSkills;
use Larapilot\Services\Agent\AgentTranscript;
use Larapilot\Services\Auth\AuthAuditService;
use Larapilot\Services\Auth\DashboardSession;
use Larapilot\Services\ConfigService;
use Larapilot\Support\MachineHost;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * The agent chat: a conversation with Claude Code, Cursor, or Codex — the
 * command line the person installed on this machine, signed in to their
 * plan here or in a terminal — from the dashboard, to start the work of
 * Larapilot without a terminal.
 *
 * An agent runs commands and edits the project, on the plan or the API key
 * of whoever set it up: the page is an admin's, it is served on a
 * developer's own machine unless `LARAPILOT_AGENT` says otherwise, and
 * never in production.
 */
class AgentController
{
    public function __construct(
        protected ConfigService $config,
        protected AgentService $agent,
        protected AgentSettings $settings,
        protected AgentCli $cli,
        protected AgentLogin $login,
        protected AgentSkills $skills,
        protected AgentFiles $files,
        protected AgentTranscript $transcript,
        protected DashboardSession $session,
        protected AuthAuditService $audit,
    ) {}

    public function index(Request $request): View
    {
        $this->guard($request);

        $conversations = $this->agent->conversations();
        $open = (string) $request->query('c', '');

        return view('larapilot::dashboard.agent', [
            'boot' => [
                'conversations' => $conversations,
                'open' => $this->agent->find($open) !== null ? $open : null,
                'agents' => $this->agents($this->cli->kept()),
                'checked' => $this->cli->kept() !== null,
                'default_agent' => $this->settings->all()['default_agent'],
                'skills' => $this->skills->list(),
                'prompt' => mb_substr((string) $request->query('prompt', ''), 0, 4000),
                'limit' => AgentService::MESSAGE_LIMIT,
                'file_limit' => AgentFiles::LIMIT,
                'files_per_message' => AgentFiles::PER_MESSAGE,
            ],
        ]);
    }

    /**
     * The agents as this machine has them: installed, signed in, and how
     * each is used. `fresh` asks the command lines again.
     */
    public function status(Request $request): JsonResponse
    {
        $this->guard($request);

        return response()->json([
            'agents' => $this->agents($this->cli->status($request->boolean('fresh')), true),
            'default_agent' => $this->settings->all()['default_agent'],
        ]);
    }

    /**
     * The account an agent runs on: the plan its CLI is signed in to, or an
     * API key of the person.
     */
    public function account(Request $request, string $agent): JsonResponse
    {
        $this->guard($request);

        if (! AgentCatalog::has($agent)) {
            abort(404);
        }

        $key = $request->input('api_key');

        try {
            $this->settings->setAccount(
                $agent,
                (string) $request->input('auth', AgentCatalog::AUTH_SUBSCRIPTION),
                $request->boolean('forget_key') ? '' : (is_string($key) && trim($key) !== '' ? $key : null)
            );
        } catch (InvalidArgumentException $exception) {
            return response()->json(['message' => $exception->getMessage()], 422);
        }

        $account = $this->settings->all()['agents'][$agent];
        // Never the key: which agent, and what it now runs on.
        $this->audit->record('agent.account', ['agent' => $agent, 'auth' => $account['auth'], 'actor' => $this->actor()]);

        return response()->json(['agents' => $this->agents($this->cli->kept())]);
    }

    /**
     * Start the sign-in of an agent — the command line's own, on a terminal
     * the page shows — or join the one that is going on.
     */
    public function login(Request $request, string $agent): JsonResponse
    {
        $this->guard($request);

        if (! AgentCatalog::has($agent)) {
            abort(404);
        }

        $joined = $this->login->state($agent)['active'];

        try {
            $state = $this->login->start($agent);
        } catch (InvalidArgumentException $exception) {
            return response()->json(['message' => $exception->getMessage()], 422);
        }

        if (! $joined) {
            // Who started a sign-in, and of which agent — never what was typed in it.
            $this->audit->record('agent.login', ['agent' => $agent, 'actor' => $this->actor()]);
        }

        return response()->json(['login' => $state]);
    }

    /**
     * The sign-in as it stands: its screen, and the page to open. Reading
     * it is what keeps it going.
     */
    public function loginState(Request $request, string $agent): JsonResponse
    {
        $this->guard($request);

        if (! AgentCatalog::has($agent)) {
            abort(404);
        }

        return response()->json(['login' => $this->login->state($agent, true)]);
    }

    /**
     * What was typed on the page, for the sign-in to read. It comes in
     * base64: a key is often one space, or Enter alone, and a request is
     * trimmed on its way in.
     */
    public function loginInput(Request $request, string $agent): JsonResponse
    {
        $this->guard($request);

        if (! AgentCatalog::has($agent)) {
            abort(404);
        }

        $encoded = $request->input('data');
        $data = is_string($encoded) && strlen($encoded) <= AgentLogin::INPUT_LIMIT * 2 ? base64_decode($encoded, true) : false;

        if (! is_string($data) || $data === '' || strlen($data) > AgentLogin::INPUT_LIMIT || preg_match('//u', $data) !== 1) {
            return response()->json(['message' => 'Nothing to type, or too much at once.'], 422);
        }

        if (! $this->login->input($agent, $data, $request->boolean('paste'))) {
            return response()->json(['message' => 'No sign-in is going on.'], 409);
        }

        return response()->json(['ok' => true]);
    }

    public function loginStop(Request $request, string $agent): JsonResponse
    {
        $this->guard($request);

        if (! AgentCatalog::has($agent)) {
            abort(404);
        }

        $this->login->stop($agent);

        return response()->json(['login' => $this->login->state($agent)]);
    }

    public function conversations(Request $request): JsonResponse
    {
        $this->guard($request);

        return response()->json(['conversations' => $this->agent->conversations()]);
    }

    public function create(Request $request): JsonResponse
    {
        $this->guard($request);

        $conversation = $this->agent->create($request->only(['agent', 'model', 'mode', 'effort']), $this->actor());

        return response()->json(['conversation' => $this->agent->presentable($conversation)], 201);
    }

    /**
     * What was said and done in a conversation since the page last read.
     */
    public function events(Request $request, string $conversation): JsonResponse
    {
        $this->guard($request);

        $events = $this->agent->events($conversation, max(0, (int) $request->query('offset', '0')));

        if ($events === null) {
            abort(404);
        }

        return response()->json($events);
    }

    public function send(Request $request, string $conversation): JsonResponse
    {
        $this->guard($request);

        $text = $request->input('text');

        if (! is_string($text) || trim($text) === '') {
            return response()->json(['message' => 'Write a message first.'], 422);
        }

        if (mb_strlen($text) > AgentService::MESSAGE_LIMIT) {
            return response()->json(['message' => 'This message is too long: keep it under '.number_format(AgentService::MESSAGE_LIMIT).' characters, and point the agent at the file instead.'], 422);
        }

        $first = ($this->agent->find($conversation)['turns'] ?? null) === 0;
        $sent = $this->agent->send($conversation, trim($text), $request->boolean('interrupt'), false, $request->boolean('steer'), $request->input('files'));

        if ($sent === null) {
            abort(404);
        }

        if ($first) {
            // Who started an agent, which one, and what it may do — never what was said.
            $this->audit->record('agent.chat', ['conversation' => $conversation, 'agent' => $sent['agent'], 'mode' => $sent['mode'], 'actor' => $this->actor()]);
        }

        return response()->json(['conversation' => $sent]);
    }

    /**
     * The answer to what the agent asked: a permission, a question.
     */
    public function answer(Request $request, string $conversation): JsonResponse
    {
        $this->guard($request);

        $problem = $this->agent->answer($conversation, (string) $request->input('ask', ''), [
            'behavior' => $request->input('behavior') === 'allow' ? 'allow' : 'deny',
            'answers' => $request->input('answers'),
            'always' => $request->boolean('always'),
            'mode' => $request->input('mode'),
            'message' => $request->input('message'),
        ]);

        return $problem !== null
            ? response()->json(['message' => $problem], 409)
            : response()->json(['ok' => true]);
    }

    public function interrupt(Request $request, string $conversation): JsonResponse
    {
        $this->guard($request);
        $this->agent->interrupt($conversation);

        return response()->json(['ok' => true]);
    }

    /**
     * Stop one task the agent runs on its own time.
     */
    public function stopTask(Request $request, string $conversation): JsonResponse
    {
        $this->guard($request);
        $this->agent->stopTask($conversation, (string) $request->input('task', ''));

        return response()->json(['ok' => true]);
    }

    /**
     * Put the files back as they were before a message, or ask which ones
     * that is. The agent answers in its own time: with the events.
     */
    public function rewind(Request $request, string $conversation): JsonResponse
    {
        $this->guard($request);

        $dry = $request->boolean('dry_run');
        $problem = $this->agent->rewind($conversation, (string) $request->input('uuid', ''), $dry);

        if ($problem !== null) {
            return response()->json(['message' => $problem], 409);
        }

        if (! $dry) {
            $this->audit->record('agent.rewind', ['conversation' => $conversation, 'actor' => $this->actor()]);
        }

        return response()->json(['ok' => true]);
    }

    /**
     * A file attached to the message being written.
     */
    public function upload(Request $request): JsonResponse
    {
        $this->guard($request);

        $file = $request->file('file');

        if (! $file instanceof UploadedFile) {
            return response()->json(['message' => 'The file did not arrive: it may be larger than what this server takes (upload_max_filesize, post_max_size).'], 422);
        }

        try {
            return response()->json(['file' => $this->files->upload($file)], 201);
        } catch (InvalidArgumentException $exception) {
            return response()->json(['message' => $exception->getMessage()], 422);
        }
    }

    /**
     * A file of a conversation: what was attached, a picture the agent saw.
     */
    public function file(Request $request, string $conversation, string $name): BinaryFileResponse
    {
        $this->guard($request);

        $path = $this->files->path($conversation, $name);

        if ($path === null) {
            abort(404);
        }

        return response()->file($path, [
            'Content-Type' => $this->files->type($name),
            'X-Content-Type-Options' => 'nosniff',
            // Whatever it holds, it is looked at and never run.
            'Content-Security-Policy' => "default-src 'none'; img-src 'self' data:; style-src 'unsafe-inline'; sandbox",
            'Cache-Control' => 'private, max-age=86400',
        ]);
    }

    /**
     * The files of the project an `@` offers.
     */
    public function search(Request $request): JsonResponse
    {
        $this->guard($request);

        return response()->json(['files' => $this->files->search(mb_substr((string) $request->query('q', ''), 0, 200))]);
    }

    /**
     * The conversation as a Markdown file.
     */
    public function export(Request $request, string $conversation): Response
    {
        $this->guard($request);

        $meta = $this->agent->find($conversation);

        if ($meta === null) {
            abort(404);
        }

        $name = trim((string) preg_replace('/[^a-z0-9]+/', '-', strtolower(Str::ascii($meta['title']))), '-');

        return response($this->transcript->markdown($meta), 200, [
            'Content-Type' => 'text/markdown; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.($name !== '' ? mb_substr($name, 0, 60) : 'chat').'.md"',
        ]);
    }

    public function configure(Request $request, string $conversation): JsonResponse
    {
        $this->guard($request);

        $configured = $this->agent->configure($conversation, $request->only(['agent', 'model', 'mode', 'effort', 'title', 'rules']));

        if ($configured === null) {
            abort(404);
        }

        return response()->json(['conversation' => $configured]);
    }

    public function destroy(Request $request, string $conversation): JsonResponse
    {
        $this->guard($request);
        $this->agent->delete($conversation);

        return response()->json(['conversations' => $this->agent->conversations()]);
    }

    /**
     * Every agent as the page shows it: what it is, how it is set here,
     * and — once the command lines were asked — what this machine has of it.
     *
     * @param  array{checked_at: int, agents: array<string, array<string, mixed>>}|null  $status
     * @param  bool  $ask  ask an agent for its models when they are not kept — never while a page is drawn
     * @return list<array<string, mixed>>
     */
    protected function agents(?array $status, bool $ask = false): array
    {
        $settings = $this->settings->all();
        $agents = [];

        foreach (AgentCatalog::all() as $key => $definition) {
            $models = $definition['models'];
            $installed = $status !== null && ($status['agents'][$key]['installed'] ?? false) === true;

            // The models an agent lists by itself: Cursor's. Its `auto` is the default already offered.
            foreach ($this->cli->models($key, false, ! ($ask && $installed)) as $model) {
                if (strtolower($model['id']) !== 'auto' && ! in_array($model['id'], array_column($models, 'id'), true)) {
                    $models[] = $model;
                }
            }

            $agents[] = [
                'key' => $key,
                'label' => $definition['label'],
                'short' => $definition['short'],
                'vendor' => $definition['vendor'],
                'install' => $definition['install'],
                'docs' => $definition['docs'],
                'login' => $definition['login'],
                'plan' => $definition['plan'],
                'key_env' => $definition['key_env'],
                'key_hint' => $definition['key_hint'],
                'key_url' => $definition['key_url'],
                'asks' => $definition['asks'],
                'steers' => $definition['steers'],
                'rewinds' => $definition['rewinds'],
                'modes' => $definition['modes'],
                'default_mode' => $definition['default_mode'],
                'efforts' => $definition['efforts'],
                'models' => $models,
                'settings' => $settings['agents'][$key],
                'cli' => $status['agents'][$key] ?? null,
                // A sign-in going on, or just ended: the page shows it again when it comes back.
                'sign_in' => $this->login->state($key),
            ];
        }

        return $agents;
    }

    protected function actor(): string
    {
        return $this->session->name() ?? 'dashboard';
    }

    protected function guard(Request $request): void
    {
        if (! $this->config->agentBrowsable()) {
            abort(404);
        }

        if (! $this->session->isAdmin()) {
            abort(403, 'Only an admin talks to the agent: it runs commands and edits the project.');
        }

        // Open, with no sign-in, the agent is the machine's own: a page of
        // another site whose name was pointed at 127.0.0.1 is not it.
        if ($this->session->policy()->isOpen() && ! MachineHost::known($request)) {
            abort(403, 'The agent answers this machine by its own name only. Open the dashboard on localhost, a .test domain, or the host of APP_URL.');
        }
    }
}
