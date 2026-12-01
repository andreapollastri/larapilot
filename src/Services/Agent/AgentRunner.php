<?php

declare(strict_types=1);

namespace Larapilot\Services\Agent;

use Larapilot\Services\Agent\Drivers\AgentDriver;
use Larapilot\Services\ConfigService;
use Symfony\Component\Process\InputStream;
use Symfony\Component\Process\Process;

/**
 * Drives the agent of one conversation, in a process of its own
 * (`php artisan larapilot:agent-run`), away from any request.
 *
 * It holds the lock of the conversation, so there is one of it; takes what
 * the page asks from the inbox — a message, an answer, a stop; starts the
 * command line of the agent and reads its stream, line by line, into the
 * events of the conversation; and leaves when nothing is asked of it for a
 * while. The page never waits for it: it reads the events as they are
 * written.
 */
class AgentRunner
{
    /** Seconds the text being typed is held before it is written down. */
    protected const TYPING = 0.08;

    /** Seconds a runner with no agent waiting stays for the next message. */
    protected const LINGER = 20.0;

    protected string $id = '';

    protected ?AgentDriver $driver = null;

    protected ?Process $process = null;

    protected ?InputStream $stdin = null;

    /** What the process was started with: see AgentDriver::signature(). */
    protected ?string $signature = null;

    /** The end of a line of the stream, not yet whole. */
    protected string $buffer = '';

    /** The last the agent said that was not a line of its stream. */
    protected string $said = '';

    /** Whether a turn runs. */
    protected bool $busy = false;

    /**
     * The messages waiting for the turn to end.
     *
     * @var list<array{text: string, quiet: bool}>
     */
    protected array $queue = [];

    /**
     * What the agent waits to be told, by the id of its request.
     *
     * @var array<string, array{ask: array<string, mixed>, input: object}>
     */
    protected array $pending = [];

    /**
     * Answers that came before their question.
     *
     * @var array<string, array<string, mixed>>
     */
    protected array $early = [];

    /**
     * The questions a reply ended with, for an agent with no question tool.
     *
     * @var list<array<string, mixed>>
     */
    protected array $inline = [];

    /** The text being typed, not yet written down. */
    protected string $typing = '';

    protected float $typingSince = 0.0;

    /** The text typed this turn that no whole reply has told yet. */
    protected string $typed = '';

    /**
     * The events to write down.
     *
     * @var list<array<string, mixed>>
     */
    protected array $outbox = [];

    public function __construct(
        protected AgentStore $store,
        protected AgentSettings $settings,
        protected AgentCli $cli,
        protected AgentEnvironment $environment,
        protected AgentDrivers $drivers,
        protected AgentSkills $skills,
        protected ConfigService $config,
    ) {}

    /**
     * Run until nothing is asked for a while.
     *
     * @param  bool  $once  leave as soon as nothing runs and nothing is asked
     * @param  float|null  $limit  seconds after which whatever runs is stopped
     */
    public function run(string $id, bool $once = false, ?float $limit = null): int
    {
        if ($this->store->find($id) === null) {
            return 1;
        }

        do {
            $lock = $this->store->lock($id, 2.0);

            if ($lock === null) {
                // Another runner drives this conversation: it takes what was asked.
                return 0;
            }

            $this->reset($id);

            try {
                $this->loop($once, $limit);
            } catch (\Throwable $exception) {
                $this->emit(['type' => 'notice', 'level' => 'error', 'text' => 'The runner of this chat stopped on an error: '.mb_substr($exception->getMessage(), 0, 400)]);

                if ($this->busy) {
                    $this->emit(['type' => 'result', 'ok' => false, 'subtype' => 'crashed', 'text' => '']);
                }
            } finally {
                $this->halt();
                $this->commit();
                $this->store->update($id, fn (array $meta): array => array_merge($meta, [
                    'status' => 'idle',
                    // A question asked in a reply stays to be answered; one the process waited on went with it.
                    'pending' => array_values(array_filter($meta['pending'], static fn (array $ask): bool => ($ask['inline'] ?? false) === true)),
                ]));
                $this->store->rest($id);
                $this->store->unlock($lock);
            }

            if ($this->store->discarded($id)) {
                $this->store->delete($id);

                return 0;
            }

            // What was asked while this runner was leaving is not lost: it stays for it.
        } while (! $once && $this->store->asked($id));

        return 0;
    }

    protected function reset(string $id): void
    {
        $this->id = $id;
        $this->driver = null;
        $this->process = null;
        $this->stdin = null;
        $this->signature = null;
        $this->buffer = '';
        $this->said = '';
        $this->busy = false;
        $this->queue = [];
        $this->pending = [];
        $this->early = [];
        $this->inline = [];
        $this->typing = '';
        $this->typed = '';
        $this->outbox = [];
    }

    protected function loop(bool $once, ?float $limit): void
    {
        $started = microtime(true);
        $rested = $started;
        $beat = 0.0;

        while (true) {
            $now = microtime(true);

            if ($now - $beat >= 1.0) {
                $beat = $now;
                $this->store->beat($this->id);

                if ($this->store->discarded($this->id)) {
                    return;
                }
            }

            if ($limit !== null && $now - $started > $limit) {
                if ($this->busy) {
                    $this->stop('The runner of this chat reached its time limit.', 'timeout');
                }

                return;
            }

            $worked = false;

            foreach ($this->store->take($this->id) as $command) {
                $worked = true;

                if (! $this->receive($command)) {
                    return;
                }
            }

            $worked = $this->pump() || $worked;

            if (! $this->busy && $this->queue !== []) {
                $this->begin(array_shift($this->queue));
                $worked = true;
            }

            if ($this->typing !== '' && $now - $this->typingSince >= self::TYPING) {
                $this->type();
            }

            $this->commit();

            if ($this->busy) {
                $rested = $now;
            } elseif ($once) {
                if (! $worked) {
                    return;
                }
            } elseif ($now - $rested > $this->patience()) {
                return;
            }

            if (! $worked) {
                usleep($this->busy ? 15_000 : 120_000);
            }
        }
    }

    /**
     * How long a runner with nothing to do stays: as long as an agent that
     * keeps its process is worth keeping warm, a moment otherwise.
     */
    protected function patience(): float
    {
        if ($this->process !== null && $this->driver?->persistent() === true) {
            return max(1, (int) config('larapilot.agent.idle_minutes', 10)) * 60.0;
        }

        return self::LINGER;
    }

    /**
     * Something the page asked. False to leave.
     *
     * @param  array<string, mixed>  $command
     */
    protected function receive(array $command): bool
    {
        switch ($command['type']) {
            case 'message':
                if (is_string($command['text'] ?? null) && trim($command['text']) !== '') {
                    $this->queue[] = ['text' => $command['text'], 'quiet' => ($command['quiet'] ?? false) === true];
                }

                return true;

            case 'answer':
                $id = is_string($command['id'] ?? null) ? $command['id'] : '';

                if (isset($this->pending[$id])) {
                    $this->resolve($id, $command);
                } elseif ($id !== '') {
                    $this->early[$id] = $command;
                }

                return true;

            case 'interrupt':
                $this->queue = [];

                if ($this->busy) {
                    $this->stop('Stopped.', 'interrupted');
                }

                return true;

            case 'stop':
                return false;

            default:
                return true;
        }
    }

    /**
     * Start a turn: on the process that waits for it, or on a new one.
     *
     * @param  array{text: string, quiet: bool}  $message
     */
    protected function begin(array $message): void
    {
        $conversation = $this->store->find($this->id);

        if ($conversation === null) {
            return;
        }

        $text = $message['text'];
        $agent = (string) $conversation['agent'];
        $account = $this->settings->account($agent);
        $command = $this->cli->command($agent);

        $this->busy = true;
        $this->typed = '';
        $this->typing = '';
        $this->inline = [];
        $this->said = '';

        // The message takes its place in what was said as its turn starts —
        // as the person wrote it, whatever the agent is given to read.
        $this->emit(array_filter(['type' => 'user', 'text' => $text, 'quiet' => $message['quiet'] ?: null]));
        $this->commit();

        // A session is its agent's: another one starts from what it is told.
        if ($conversation['session_agent'] !== $agent) {
            $conversation['session_id'] = null;
        }

        $first = $conversation['session_id'] === null;
        $driver = $this->drivers->make($agent);

        if ($command === null) {
            $this->halt();
            $this->fail($driver->label().' is not installed on this machine, or the web server does not find it. '.$driver->installHint(), 'missing');

            return;
        }

        $signature = $driver->signature($conversation, $account);
        $text = $this->skills->prompt($agent, $text);

        $this->store->update($this->id, ['status' => 'running', 'pending' => []]);

        if ($driver->persistent() && $this->process !== null && $this->signature === $signature && $this->process->isRunning() && $this->driver !== null) {
            // The same agent, set the same way, still there: the turn is one more line.
            $this->write((string) $this->driver->input($this->driver->prompt($text, $first)));

            return;
        }

        $this->halt();
        $this->driver = $driver;
        $this->signature = $signature;
        $driver->begin();

        $prompt = $driver->prompt($text, $first);

        try {
            $this->stdin = $driver->persistent() ? new InputStream : null;
            $this->process = new Process(
                [...$command, ...$driver->arguments($conversation, $driver->persistent() ? null : $prompt)],
                $this->config->projectRoot(),
                $this->environment->forCli($command[0], $driver->environment($account)),
                $this->stdin,
                null
            );
            $this->process->setIdleTimeout(null);
            $this->process->start();
        } catch (\Throwable $exception) {
            $this->process = null;
            $this->stdin = null;
            $this->fail($driver->label().' could not be started: '.mb_substr($exception->getMessage(), 0, 300), 'missing');

            return;
        }

        if ($driver->persistent()) {
            $this->write((string) $driver->input($prompt));
        }
    }

    /**
     * Read what the agent wrote since the last look. True when there was
     * something.
     */
    protected function pump(): bool
    {
        if ($this->process === null || $this->driver === null) {
            return false;
        }

        $running = $this->process->isRunning();
        // Each stream is emptied as soon as it is read, before the other is looked at: looking reads
        // the pipes again, and a line that came in between would be thrown away with what was read.
        $out = $this->process->getIncrementalOutput();
        $this->process->clearOutput();
        $err = $this->process->getIncrementalErrorOutput();
        $this->process->clearErrorOutput();

        if ($err !== '') {
            $this->overhear($err);
        }

        $this->buffer .= $out;

        while (($end = strpos($this->buffer, "\n")) !== false) {
            $line = substr($this->buffer, 0, $end);
            $this->buffer = substr($this->buffer, $end + 1);
            $this->line($line);
        }

        if ($running) {
            return $out !== '' || $err !== '';
        }

        if ($this->buffer !== '') {
            $this->line($this->buffer);
            $this->buffer = '';
        }

        $this->gone();

        return true;
    }

    /**
     * One line of the stream.
     */
    protected function line(string $raw): void
    {
        $raw = trim($raw);

        if ($raw === '' || $this->driver === null) {
            return;
        }

        $line = $raw[0] === '{' ? json_decode($raw, true) : null;

        if (! is_array($line)) {
            // Not the stream: a warning, the last words before giving up.
            $this->overhear($raw."\n");

            return;
        }

        $control = $this->driver->control($line, $raw);

        if ($control !== null) {
            if (isset($control['write'])) {
                $this->write($control['write']);
            }

            if (isset($control['ask'], $control['input'])) {
                $this->ask($control['ask'], $control['input']);
            }

            return;
        }

        foreach ($this->driver->events($line) as $event) {
            $this->event($event);
        }
    }

    /**
     * One event of the chat, as the driver read it.
     *
     * @param  array<string, mixed>  $event
     */
    protected function event(array $event): void
    {
        switch ($event['type'] ?? null) {
            case 'delta':
                if ($this->busy && is_string($event['text'] ?? null)) {
                    if ($this->typing === '') {
                        $this->typingSince = microtime(true);
                    }

                    $this->typing .= $event['text'];
                    $this->typed .= $event['text'];
                }

                return;

            case 'init':
                $this->type();
                $this->emit($event);

                if (is_string($event['session'] ?? null) && $event['session'] !== '') {
                    $this->remember($event['session']);
                }

                $this->follow($event['mode'] ?? null);

                return;

            case 'mode':
                $this->follow($event['mode'] ?? null);

                return;

            case 'text':
                if (isset($event['parent'])) {
                    $this->type();
                    $this->emit($event);

                    return;
                }

                // The whole reply: what was typed of it is told again, in full.
                $this->typing = '';
                $this->typed = '';
                $this->say((string) ($event['text'] ?? ''));

                return;

            case 'result':
                if (! $this->busy) {
                    return;
                }

                $this->settle();

                if (is_string($event['session'] ?? null) && $event['session'] !== '') {
                    $this->remember($event['session']);
                }

                if (($event['ok'] ?? false) !== true && $this->lost((string) ($event['text'] ?? '').' '.$this->said)) {
                    $this->forget();
                }

                $this->finish($event);

                return;

            default:
                $this->type();
                $this->emit($event);
        }
    }

    /**
     * A whole reply of the agent — less the question it may end with, for
     * an agent that has no other way to ask.
     */
    protected function say(string $text): void
    {
        if ($this->driver !== null && ! AgentCatalog::get($this->driver->key())['asks']) {
            [$text, $questions] = AgentQuestions::extract($text);

            if ($questions !== []) {
                if (trim($text) !== '') {
                    $this->emit(['type' => 'text', 'text' => $text]);
                }

                $ask = ['type' => 'ask', 'id' => 'q_'.bin2hex(random_bytes(6)), 'kind' => 'question', 'inline' => true, 'questions' => $questions];
                $this->inline = [$ask];
                $this->emit($ask);

                return;
            }
        }

        if (trim($text) !== '') {
            $this->emit(['type' => 'text', 'text' => $text]);
        }
    }

    /**
     * The agent asks before it goes on: a permission, a question.
     *
     * @param  array<string, mixed>  $ask
     */
    protected function ask(array $ask, object $input): void
    {
        $id = (string) $ask['id'];

        $this->type();
        $this->emit($ask);
        $this->pending[$id] = ['ask' => $ask, 'input' => $input];

        if (isset($this->early[$id])) {
            $answer = $this->early[$id];
            unset($this->early[$id]);
            $this->resolve($id, $answer);

            return;
        }

        $this->commit();
        $this->store->update($this->id, ['status' => 'waiting', 'pending' => array_column($this->pending, 'ask')]);
    }

    /**
     * The person answered what the agent asked.
     *
     * @param  array<string, mixed>  $answer
     */
    protected function resolve(string $id, array $answer): void
    {
        if ($this->driver === null) {
            return;
        }

        $pending = $this->pending[$id];
        $ask = $pending['ask'];
        unset($this->pending[$id]);

        $allowed = ($answer['behavior'] ?? null) === 'allow';
        $answers = $allowed && $ask['kind'] === 'question' ? AgentQuestions::answers($ask['questions'], $answer['answers'] ?? null) : [];
        // "Always allow" is the rule the question came with, and no other.
        $rules = $allowed && ($answer['always'] ?? false) === true && is_string($ask['rule'] ?? null) && AgentRules::valid($ask['rule']) ? [$ask['rule']] : [];
        $message = is_string($answer['message'] ?? null) ? mb_substr(trim($answer['message']), 0, 2000) : '';
        // A question left without an answer is not answered with nothing: the agent is told to go on by itself.
        $skipped = $allowed && $ask['kind'] === 'question' && $answers === [];

        $line = $this->driver->answer($pending, [
            'behavior' => $allowed && ! $skipped ? 'allow' : 'deny',
            'answers' => $answers,
            'rules' => $rules,
            'message' => $skipped ? 'The person skipped the question: go on with what you think is best, and say what you assumed.' : $message,
        ]);

        if ($line !== null) {
            $this->write($line);
        }

        $this->emit(array_filter([
            'type' => 'answered',
            'id' => $id,
            'kind' => $ask['kind'],
            'behavior' => $skipped ? 'skip' : ($allowed ? 'allow' : 'deny'),
            'answers' => $answers !== [] ? $answers : null,
            'rule' => $rules[0] ?? null,
            'message' => $message !== '' && ! $skipped ? $message : null,
        ], static fn (mixed $value): bool => $value !== null));
        $this->commit();

        $left = array_column($this->pending, 'ask');
        $plan = $allowed && ($ask['tool_kind'] ?? null) === 'plan';

        $conversation = $this->store->update($this->id, static function (array $meta) use ($left, $rules, $plan): array {
            $meta['pending'] = $left;
            $meta['status'] = $left === [] ? 'running' : 'waiting';
            $meta['rules'] = array_values(array_unique([...$meta['rules'], ...$rules]));

            if ($plan && $meta['mode'] === 'plan') {
                // The plan was approved: the agent leaves plan mode to carry it out.
                $meta['mode'] = AgentCatalog::get($meta['agent'])['default_mode'];
            }

            return $meta;
        });

        if ($conversation !== null && ($rules !== [] || $plan)) {
            // The process already runs with them: it is not one to replace.
            $this->signature = $this->driver->signature($conversation, $this->settings->account((string) $conversation['agent']));
        }
    }

    /**
     * The turn is over, as the agent told it.
     *
     * @param  array<string, mixed>  $result
     */
    protected function finish(array $result): void
    {
        $this->busy = false;
        $this->unanswered();
        $this->emit($result);
        $this->commit();

        $inline = $this->inline;
        $this->inline = [];

        $this->store->update($this->id, static fn (array $meta): array => array_merge($meta, [
            'status' => 'idle',
            'pending' => $inline,
            'turns' => $meta['turns'] + 1,
        ]), true);
    }

    /**
     * The turn is over because it could not go on.
     */
    protected function fail(string $reason, string $subtype): void
    {
        $this->settle();
        $this->emit(['type' => 'notice', 'level' => 'error', 'text' => $reason, 'code' => $subtype]);
        $this->finish(['type' => 'result', 'ok' => false, 'subtype' => $subtype, 'text' => '']);
    }

    /**
     * The turn is over because it was stopped: the agent goes, its session
     * stays to be resumed.
     */
    protected function stop(string $reason, string $subtype): void
    {
        // What it wrote up to now is kept — and it may have just ended by itself.
        $this->pump();

        if (! $this->busy) {
            return;
        }

        $this->halt();
        $this->settle();
        $this->emit(['type' => 'notice', 'level' => 'info', 'text' => $reason, 'code' => $subtype]);
        $this->finish(['type' => 'result', 'ok' => false, 'subtype' => $subtype, 'text' => '']);
    }

    /**
     * The process of the agent ended.
     */
    protected function gone(): void
    {
        $process = $this->process;
        $driver = $this->driver;
        $this->process = null;
        $this->stdin = null;
        $this->buffer = '';

        if ($process === null || $driver === null || ! $this->busy) {
            // It said the turn was over, or was waiting for one: nothing to tell.
            return;
        }

        $exit = $process->getExitCode();
        $signal = $process->hasBeenSignaled() ? $this->signal($process->getTermSignal()) : null;

        if ($exit === 0 && ! $driver->persistent()) {
            // It left without a word of the end, and without an error: the turn is what it wrote.
            $this->settle();
            $this->finish(['type' => 'result', 'ok' => true, 'subtype' => 'success', 'text' => '']);

            return;
        }

        if ($this->lost($this->said)) {
            $this->forget();
        }

        $this->fail($driver->explain($exit, $signal, $this->said), 'crashed');
    }

    /**
     * What was typed and never told as a whole reply becomes one: the chat
     * keeps replies, not keystrokes.
     */
    protected function settle(): void
    {
        $typed = $this->typed;
        $this->typing = '';
        $this->typed = '';

        if (trim($typed) !== '') {
            $this->say($typed);
        }
    }

    /**
     * What the agent was waiting to be told when the turn ended is no
     * longer asked.
     */
    protected function unanswered(): void
    {
        foreach (array_keys($this->pending) as $id) {
            $this->emit(['type' => 'answered', 'id' => $id, 'kind' => $this->pending[$id]['ask']['kind'], 'behavior' => 'cancelled']);
        }

        $this->pending = [];
        $this->early = [];
    }

    /**
     * Write down the text typed so far.
     */
    protected function type(): void
    {
        if ($this->typing !== '') {
            $this->emit(['type' => 'delta', 'text' => $this->typing]);
            $this->typing = '';
        }
    }

    /**
     * @param  array<string, mixed>  $event
     */
    protected function emit(array $event): void
    {
        $this->outbox[] = $event;
    }

    protected function commit(): void
    {
        if ($this->outbox !== [] && $this->id !== '') {
            $this->store->append($this->id, $this->outbox);
            $this->outbox = [];
        }
    }

    /**
     * A line for the agent, on its stdin.
     */
    protected function write(string $line): void
    {
        if ($line !== '' && $this->stdin !== null && ! $this->stdin->isClosed()) {
            $this->stdin->write($line."\n");
        }
    }

    /**
     * Let the process of the agent go.
     */
    protected function halt(): void
    {
        $process = $this->process;
        $this->process = null;

        try {
            $this->stdin?->close();
            $process?->stop(2.0);
        } catch (\Throwable) {
            // Already gone.
        }

        $this->stdin = null;
        $this->buffer = '';
        $this->signature = null;
    }

    /**
     * The session the agent works in, to resume it with.
     */
    protected function remember(string $session): void
    {
        if ($this->driver === null) {
            return;
        }

        $agent = $this->driver->key();

        $this->store->update($this->id, static fn (array $meta): array => $meta['session_id'] === $session && $meta['session_agent'] === $agent
            ? $meta
            : array_merge($meta, ['session_id' => $session, 'session_agent' => $agent]));
    }

    /**
     * A session that is no longer on this machine is not asked for again.
     */
    protected function forget(): void
    {
        $this->store->update($this->id, ['session_id' => null, 'session_agent' => null]);
    }

    protected function lost(string $said): bool
    {
        return preg_match('/no conversation found with session id|session .{0,40}not found|could not find (session|thread)|no rollout found/i', $said) === 1;
    }

    /**
     * The mode the agent says it is in, when it changed it by itself.
     */
    protected function follow(mixed $mode): void
    {
        if (! is_string($mode) || $this->driver === null) {
            return;
        }

        $agent = $this->driver->key();

        if (! in_array($mode, array_column(AgentCatalog::get($agent)['modes'], 'id'), true)) {
            return;
        }

        $conversation = $this->store->find($this->id);

        if ($conversation === null || $conversation['agent'] !== $agent || $conversation['mode'] === $mode) {
            return;
        }

        $conversation = $this->store->update($this->id, ['mode' => $mode]);

        if ($conversation !== null) {
            $this->signature = $this->driver->signature($conversation, $this->settings->account($agent));
        }
    }

    /**
     * Keep the last of what the agent said outside its stream.
     */
    protected function overhear(string $text): void
    {
        $this->said = substr($this->said.$text, -4000);
    }

    protected function signal(int $number): string
    {
        return match ($number) {
            2 => 'SIGINT',
            9 => 'SIGKILL',
            15 => 'SIGTERM',
            default => 'signal '.$number,
        };
    }
}
