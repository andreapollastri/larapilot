<?php

declare(strict_types=1);

namespace Larapilot\Services\Agent;

use Illuminate\Support\Str;
use Larapilot\Support\Ansi;
use Larapilot\Support\Markdown;

/**
 * The chat, as a request sees it: the conversations, what was said in one
 * from a place on, and what the page asks — a message, an answer, a stop.
 *
 * A request never runs an agent. It writes what was asked in the inbox of
 * the conversation, wakes the runner when none is there, and answers; the
 * page then reads what the runner writes down, a moment at a time.
 */
class AgentService
{
    /** Seconds a runner is given to show up before it is taken for lost. */
    public const GRACE = 20;

    /** The longest message, in characters. */
    public const MESSAGE_LIMIT = 100_000;

    public function __construct(
        protected AgentStore $store,
        protected AgentSettings $settings,
        protected AgentLauncher $launcher,
        protected AgentFiles $files,
    ) {}

    /**
     * Every conversation, as the list of the page shows it.
     *
     * @return list<array<string, mixed>>
     */
    public function conversations(): array
    {
        return array_map(
            fn (array $conversation): array => $this->summary($this->reconcile($conversation)),
            $this->store->all()
        );
    }

    /**
     * @return array<string, mixed>|null
     */
    public function find(string $id): ?array
    {
        $conversation = $this->store->find($id);

        return $conversation !== null ? $this->reconcile($conversation) : null;
    }

    /**
     * A new conversation, set as the person asked or as the last one was.
     *
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    public function create(array $input, ?string $actor = null): array
    {
        $settings = $this->settings->all();
        $agent = is_string($input['agent'] ?? null) && AgentCatalog::has($input['agent']) ? $input['agent'] : $settings['default_agent'];
        $own = $settings['agents'][$agent];

        return $this->store->create([
            'agent' => $agent,
            'model' => is_string($input['model'] ?? null) ? $input['model'] : $own['model'],
            'mode' => is_string($input['mode'] ?? null) ? $input['mode'] : $own['mode'],
            'effort' => is_string($input['effort'] ?? null) ? $input['effort'] : $own['effort'],
            'actor' => $actor,
        ]);
    }

    /**
     * What was said and done in a conversation from a place on, ready for
     * the page: the replies as HTML, the output of a command with its
     * colours.
     *
     * @return array{conversation: array<string, mixed>, events: list<array<string, mixed>>, offset: int, more: bool}|null
     */
    public function events(string $id, int $offset = 0): ?array
    {
        $conversation = $this->find($id);

        if ($conversation === null) {
            return null;
        }

        $read = $this->store->read($id, $offset);

        return [
            'conversation' => $this->presentable($conversation),
            'events' => $this->decorate($read['events']),
            'offset' => $read['offset'],
            'more' => $read['more'],
        ];
    }

    /**
     * A message of the person: the next turn.
     *
     * @param  bool  $interrupt  stop the turn that runs, and take this one instead
     * @param  bool  $quiet  an answer the chat already shows as one
     * @param  bool  $steer  for the turn that runs, to read at its next step, when the agent takes one
     * @param  mixed  $files  what was attached, by the names it was kept under
     * @return array<string, mixed>|null
     */
    public function send(string $id, string $text, bool $interrupt = false, bool $quiet = false, bool $steer = false, mixed $files = []): ?array
    {
        $conversation = $this->find($id);

        if ($conversation === null) {
            return null;
        }

        if ($interrupt && $conversation['status'] !== 'idle') {
            $this->store->post($id, ['type' => 'interrupt']);
        }

        $this->store->post($id, array_filter([
            'type' => 'message',
            'text' => $text,
            // Its name, for an agent that keeps the files as they were before each message.
            'uuid' => (string) Str::uuid(),
            'files' => $this->files->claim($id, $files),
            'quiet' => $quiet,
            'steer' => $steer && ! $interrupt,
        ]));

        $title = $this->title($text);
        $conversation = $this->store->update($id, static fn (array $meta): array => array_merge($meta, [
            'title' => $meta['title'] !== '' || $quiet ? $meta['title'] : $title,
            'status' => $meta['status'] === 'idle' ? 'running' : $meta['status'],
            // A question asked in a reply is answered by whatever is said next.
            'pending' => array_values(array_filter($meta['pending'], static fn (array $ask): bool => ($ask['inline'] ?? false) !== true)),
            'launched_at' => time(),
        ]), true);

        $this->wake($id);

        return $conversation !== null ? $this->presentable($conversation) : null;
    }

    /**
     * The person answers what the agent asked: a permission, a question.
     *
     * @param  array<string, mixed>  $given  behavior, answers, always, message
     * @return string|null what went wrong, or null
     */
    public function answer(string $id, string $ask, array $given): ?string
    {
        $conversation = $this->find($id);

        if ($conversation === null) {
            return 'This chat is no longer there.';
        }

        $asked = null;

        foreach ($conversation['pending'] as $pending) {
            if (($pending['id'] ?? null) === $ask) {
                $asked = $pending;
            }
        }

        if ($asked === null) {
            return 'This is no longer asked: the turn went on, or ended.';
        }

        $allowed = ($given['behavior'] ?? null) === 'allow';

        if (($asked['inline'] ?? false) === true) {
            // An agent with no question tool reads the answers as the next message.
            $questions = AgentQuestions::normalize($asked['questions'] ?? null);
            $answers = $allowed ? AgentQuestions::answers($questions, $given['answers'] ?? null) : [];

            $this->store->append($id, [array_filter([
                'type' => 'answered',
                'id' => $ask,
                'kind' => 'question',
                'behavior' => $answers !== [] ? 'allow' : 'skip',
                'answers' => $answers !== [] ? $answers : null,
            ], static fn (mixed $value): bool => $value !== null)]);

            $this->send($id, AgentQuestions::message($questions, $answers), false, true);

            return null;
        }

        if (! $this->store->alive($id) && ! $this->store->locked($id)) {
            return 'The agent that asked is no longer running. Send your message again.';
        }

        $this->store->post($id, [
            'type' => 'answer',
            'id' => $ask,
            'behavior' => $allowed ? 'allow' : 'deny',
            'answers' => is_array($given['answers'] ?? null) ? $given['answers'] : [],
            'always' => $allowed && ($given['always'] ?? false) === true,
            // How a plan is to be carried out.
            'mode' => $allowed && is_string($given['mode'] ?? null) ? $given['mode'] : null,
            'message' => is_string($given['message'] ?? null) ? mb_substr($given['message'], 0, 2000) : '',
        ]);

        return null;
    }

    /**
     * Stop the turn that runs.
     */
    public function interrupt(string $id): void
    {
        $conversation = $this->store->find($id);

        if ($conversation === null || $conversation['status'] === 'idle') {
            return;
        }

        if ($this->store->alive($id) || $this->store->locked($id)) {
            $this->store->post($id, ['type' => 'interrupt']);

            return;
        }

        $this->lost($conversation, 'Stopped.', 'interrupted');
    }

    /**
     * Stop one of the tasks the agent runs on their own time, and nothing else.
     */
    public function stopTask(string $id, string $task): void
    {
        if ($this->store->find($id) !== null && $this->store->locked($id)) {
            $this->store->post($id, ['type' => 'stop_task', 'task' => $task]);
        }
    }

    /**
     * Put the files the agent edited back as they were before a message —
     * or, on a dry run, ask which they are. The answer comes with the events.
     *
     * @return string|null what went wrong, or null
     */
    public function rewind(string $id, string $uuid, bool $dry): ?string
    {
        $conversation = $this->find($id);

        if ($conversation === null) {
            return 'This chat is no longer there.';
        }

        if ($conversation['status'] !== 'idle') {
            return 'The agent is working: stop it first.';
        }

        if (! Str::isUuid($uuid) || ! AgentCatalog::get($conversation['agent'])['rewinds'] || $conversation['session_agent'] !== $conversation['agent']) {
            return 'This agent keeps no copy of the files to go back to. Use Git instead.';
        }

        $this->store->post($id, ['type' => 'rewind', 'uuid' => $uuid, 'dry_run' => $dry]);
        $this->wake($id);

        return null;
    }

    /**
     * Change how a conversation is run — its agent, model, mode, effort —
     * or what it is called. It applies from the next turn, but a mode the
     * agent takes while it works.
     *
     * @param  array<string, mixed>  $changes
     * @return array<string, mixed>|null
     */
    public function configure(string $id, array $changes): ?array
    {
        $settings = $this->settings->all();
        $before = $this->store->find($id)['mode'] ?? null;

        $conversation = $this->store->update($id, static function (array $meta) use ($changes, $settings): array {
            if (is_string($changes['agent'] ?? null) && AgentCatalog::has($changes['agent']) && $changes['agent'] !== $meta['agent']) {
                // Another agent, set as it last was: a model or a mode is one agent's.
                $own = $settings['agents'][$changes['agent']];
                $meta = array_merge($meta, ['agent' => $changes['agent'], 'model' => $own['model'], 'mode' => $own['mode'], 'effort' => $own['effort']]);
            }

            foreach (['model', 'mode', 'effort'] as $field) {
                if (is_string($changes[$field] ?? null)) {
                    $meta[$field] = $changes[$field];
                }
            }

            if (is_string($changes['title'] ?? null) && trim($changes['title']) !== '') {
                $meta['title'] = $changes['title'];
            }

            if (is_array($changes['rules'] ?? null)) {
                // Rules are only ever taken away here: one is added by answering "Always allow".
                $meta['rules'] = array_values(array_intersect($meta['rules'], $changes['rules']));
            }

            return $meta;
        });

        if ($conversation === null) {
            return null;
        }

        if ($conversation['mode'] !== $before && $this->store->locked($id)) {
            $this->store->post($id, ['type' => 'mode']);
        }

        $this->settings->remember($conversation['agent'], $conversation['model'], $conversation['mode'], $conversation['effort']);

        return $this->presentable($conversation);
    }

    /**
     * Remove a conversation: at once from the list, from the disk when the
     * runner that may hold it lets go.
     */
    public function delete(string $id): void
    {
        if ($this->store->find($id) === null) {
            return;
        }

        $this->store->discard($id);

        if ($this->store->locked($id)) {
            $this->store->post($id, ['type' => 'stop']);

            return;
        }

        $this->store->delete($id);
    }

    /**
     * A conversation as the page is given it.
     *
     * @param  array<string, mixed>  $conversation
     * @return array<string, mixed>
     */
    public function presentable(array $conversation): array
    {
        return [
            'id' => $conversation['id'],
            'title' => $conversation['title'],
            'agent' => $conversation['agent'],
            'model' => $conversation['model'],
            'mode' => $conversation['mode'],
            'effort' => $conversation['effort'],
            'status' => $conversation['status'],
            'pending' => $conversation['pending'],
            'rules' => array_map(static fn (string $rule): array => ['rule' => $rule, 'label' => AgentRules::label($rule)], $conversation['rules']),
            'turns' => $conversation['turns'],
            'context' => $conversation['context'],
            'window' => $conversation['window'],
            // Whether its runner is there: what the agent left in the background is at work only then.
            'live' => $this->store->alive((string) $conversation['id']),
            'resumable' => $conversation['session_id'] !== null && $conversation['session_agent'] === $conversation['agent'],
            'updated_at' => $conversation['updated_at'],
        ];
    }

    /**
     * @param  array<string, mixed>  $conversation
     * @return array<string, mixed>
     */
    protected function summary(array $conversation): array
    {
        return [
            'id' => $conversation['id'],
            'title' => $conversation['title'],
            'agent' => $conversation['agent'],
            'status' => $conversation['pending'] !== [] ? 'waiting' : $conversation['status'],
            'updated_at' => $conversation['updated_at'],
        ];
    }

    /**
     * Start the runner of a conversation, unless one is there.
     */
    protected function wake(string $id): void
    {
        if (! $this->store->locked($id)) {
            $this->launcher->launch($id);
        }
    }

    /**
     * A conversation that says a turn runs, with no runner to run it: the
     * runner was killed, or never started. It is said, and the chat is the
     * person's again.
     *
     * @param  array<string, mixed>  $conversation
     * @return array<string, mixed>
     */
    protected function reconcile(array $conversation): array
    {
        if ($conversation['status'] === 'idle') {
            return $conversation;
        }

        $id = (string) $conversation['id'];

        if ($this->store->alive($id) || $this->store->locked($id)) {
            return $conversation;
        }

        if ($conversation['launched_at'] !== null && time() - $conversation['launched_at'] < self::GRACE) {
            return $conversation;
        }

        $said = $this->lastWords($id);

        return $this->lost(
            $conversation,
            'The agent of this chat is no longer running: its runner stopped, or could not start.'.($said !== '' ? ' It said: '.$said : '').' Send your message again.',
            'lost'
        );
    }

    /**
     * End, from here, a turn no runner is there to end.
     *
     * @param  array<string, mixed>  $conversation
     * @return array<string, mixed>
     */
    protected function lost(array $conversation, string $reason, string $subtype): array
    {
        $id = (string) $conversation['id'];
        $events = [];

        // What was asked and never taken is kept in what was said, not for a later runner.
        foreach ($this->store->take($id) as $command) {
            if ($command['type'] === 'message' && is_string($command['text'] ?? null) && ($command['quiet'] ?? false) !== true) {
                $events[] = ['type' => 'user', 'text' => $command['text']];
            }
        }

        $events[] = ['type' => 'notice', 'level' => $subtype === 'lost' ? 'warn' : 'info', 'text' => $reason, 'code' => $subtype];
        $events[] = ['type' => 'result', 'ok' => false, 'subtype' => $subtype, 'text' => ''];
        $this->store->append($id, $events);

        return $this->store->update($id, static fn (array $meta): array => array_merge($meta, [
            'status' => 'idle',
            'pending' => array_values(array_filter($meta['pending'], static fn (array $ask): bool => ($ask['inline'] ?? false) === true)),
        ])) ?? $conversation;
    }

    /**
     * The last a runner wrote outside the conversation: why it did not start.
     */
    protected function lastWords(string $id): string
    {
        $log = $this->store->directory($id).'/runner.log';

        if (! is_file($log) || filesize($log) === 0) {
            return '';
        }

        $tail = (string) file_get_contents($log, false, null, max(0, (int) filesize($log) - 2000));
        $lines = array_values(array_filter(array_map('trim', preg_split('/\R/', Ansi::strip($tail)) ?: [])));

        return mb_substr(implode(' ', array_slice($lines, -2)), -300);
    }

    /**
     * The events as the page draws them.
     *
     * @param  list<array<string, mixed>>  $events
     * @return list<array<string, mixed>>
     */
    protected function decorate(array $events): array
    {
        // What was typed before a whole reply, or before the end of a turn,
        // is told again by it: the keystrokes are not sent.
        $settled = -1;

        $whole = [];

        foreach ($events as $index => $event) {
            if (in_array($event['type'], ['result', 'text', 'thinking'], true) && ! isset($event['parent'])) {
                $settled = $index;
            }

            if ($event['type'] === 'tool' && ! isset($event['partial'])) {
                $whole[(string) ($event['id'] ?? '')] = true;
            }
        }

        $decorated = [];

        foreach ($events as $index => $event) {
            if ($event['type'] === 'delta' && $index < $settled) {
                continue;
            }

            if (isset($event['partial']) && isset($whole[(string) ($event['id'] ?? '')])) {
                // A tool being written, that is already whole a few events on.
                continue;
            }

            if ($event['type'] === 'text' && is_string($event['text'] ?? null)) {
                $event['html'] = Markdown::toHtml($event['text']);
            }

            if ($event['type'] === 'tool_result' && is_string($event['text'] ?? null) && str_contains($event['text'], "\x1b")) {
                $event['html'] = Ansi::toHtml($event['text']);
                $event['text'] = Ansi::strip($event['text']);
            }

            $decorated[] = $event;
        }

        return $decorated;
    }

    /**
     * What a conversation is called: the start of its first message.
     */
    protected function title(string $text): string
    {
        $line = trim((string) preg_replace('/\s+/', ' ', strtok(trim($text), "\n") ?: ''));

        return mb_strlen($line) > 60 ? rtrim(mb_substr($line, 0, 59)).'…' : $line;
    }
}
