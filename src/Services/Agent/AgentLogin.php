<?php

declare(strict_types=1);

namespace Larapilot\Services\Agent;

use InvalidArgumentException;
use Larapilot\Support\Ansi;
use Larapilot\Support\AtomicFile;
use Larapilot\Support\TerminalScreen;
use Symfony\Component\Process\ExecutableFinder;
use Symfony\Component\Process\InputStream;
use Symfony\Component\Process\Process;

/**
 * The sign-in of a command line, from the page.
 *
 * An agent runs on the plan its command line is signed in to, and the
 * sign-in is the command line's own: `claude auth login`, `cursor-agent
 * login`, `codex login`. It is a thing of a terminal — a link to open, a
 * code to paste back — so the page is given one: the command is started on
 * a pseudo-terminal, in a process of its own (`php artisan
 * larapilot:agent-login`), what it draws is kept as a screen the page reads
 * a moment at a time, and what the person types on the page is written to
 * it as a terminal would.
 *
 * Larapilot is the terminal and nothing more. The exchange is between the
 * command line and its vendor; the login lands where the command line keeps
 * it, as when it is run by hand. No token is read, and nothing typed is
 * kept: a key travels through a file of `.larapilot/agent/login/{agent}/`
 * for the moment it takes the runner to read it, and what was pasted is
 * drawn as dots on the screen.
 *
 *   - `state.json`   the sign-in as the page shows it: where it is, its screen;
 *   - `inbox/`       what the page asks of the runner: keys, a stop;
 *   - `watched`      touched whenever the page reads the screen;
 *   - `runner.lock`  held by the one process that drives the command.
 */
class AgentLogin
{
    /** Seconds a sign-in is given. */
    public const LIMIT = 900;

    /** Seconds without the page reading the screen after which the sign-in is taken for left. */
    public const UNWATCHED = 180;

    /** The most one request types, in bytes. */
    public const INPUT_LIMIT = 4096;

    /** Seconds the end of a sign-in is still told. */
    protected const REMEMBERED = 600;

    /** Seconds a runner has to take its place before it is taken for gone. */
    protected const BOOT = 15;

    /**
     * The size the command is told its terminal has. Wide, so the link is
     * one line: a command that folds its link to a narrow terminal gives a
     * page nothing it can open.
     */
    protected const COLUMNS = 1000;

    protected const ROWS = 40;

    /** Where the sign-in of each agent happens: a link to anywhere else is not offered. */
    protected const HOSTS = [
        AgentCatalog::CLAUDE => ['claude.ai', 'claude.com', 'anthropic.com'],
        AgentCatalog::CURSOR => ['cursor.com', 'cursor.sh'],
        AgentCatalog::CODEX => ['openai.com', 'chatgpt.com'],
    ];

    public function __construct(
        protected AgentSettings $settings,
        protected AgentCli $cli,
        protected AgentEnvironment $environment,
        protected AgentLauncher $launcher,
    ) {}

    public function directory(string $agent): string
    {
        if (! AgentCatalog::has($agent)) {
            throw new InvalidArgumentException('Unknown agent.');
        }

        return $this->settings->directory().'/login/'.$agent;
    }

    /**
     * The sign-in of an agent as the page shows it. `$watch` says the page
     * is there, reading: a sign-in nobody reads is stopped.
     *
     * @return array{agent: string, status: string, active: bool, command: string, terminal: bool, screen: string, html: string, link: string|null, message: string|null, started_at: int|null, ended_at: int|null}
     */
    public function state(string $agent, bool $watch = false): array
    {
        // The lock first: a runner that ends in between has written its last word by the time the file is read.
        $locked = $this->locked($agent);
        $kept = $this->read($agent);
        $status = $kept['status'] ?? null;
        $active = $status === 'starting' || $status === 'running';

        if ($active && ! $locked && time() - (int) ($kept['started_at'] ?? 0) > self::BOOT && ! $this->locked($agent)) {
            // The runner is gone without a word, or never came.
            $kept = ['status' => 'failed', 'message' => 'The sign-in stopped without a word. What it said last is in `.larapilot/agent/login/'.$agent.'/runner.log`.', 'ended_at' => time(), 'link' => null] + $kept;
            $this->keep($agent, $kept);
            $this->empty($agent);
            $active = false;
        }

        if (! $active && time() - (int) ($kept['ended_at'] ?? 0) > self::REMEMBERED) {
            $kept = [];
        }

        if ($active && $watch) {
            @touch($this->directory($agent).'/watched');
        }

        return [
            'agent' => $agent,
            'status' => in_array($kept['status'] ?? null, ['starting', 'running', 'done', 'failed', 'stopped'], true) ? $kept['status'] : 'idle',
            'active' => $active,
            'command' => AgentCatalog::get($agent)['login'],
            // Whether the command was given a terminal: without one, most sign-ins say so and leave.
            'terminal' => ($kept['terminal'] ?? true) !== false,
            'screen' => is_string($kept['screen'] ?? null) ? $kept['screen'] : '',
            'html' => is_string($kept['html'] ?? null) ? $kept['html'] : '',
            'link' => $active && is_string($kept['link'] ?? null) ? $kept['link'] : null,
            'message' => is_string($kept['message'] ?? null) ? $kept['message'] : null,
            'started_at' => is_int($kept['started_at'] ?? null) ? $kept['started_at'] : null,
            'ended_at' => is_int($kept['ended_at'] ?? null) ? $kept['ended_at'] : null,
        ];
    }

    /**
     * Start the sign-in of an agent, or join the one that is going on.
     *
     * @return array{agent: string, status: string, active: bool, command: string, terminal: bool, screen: string, html: string, link: string|null, message: string|null, started_at: int|null, ended_at: int|null}
     *
     * @throws InvalidArgumentException when the command line is not on this machine
     */
    public function start(string $agent): array
    {
        $directory = $this->directory($agent);

        if ($this->cli->command($agent) === null) {
            throw new InvalidArgumentException(AgentCatalog::get($agent)['label'].' is not installed on this machine, or the web server does not find it.');
        }

        $current = $this->state($agent);

        if ($current['active']) {
            return $current;
        }

        // What is typed passes through here: a folder of this user, and nobody else.
        if (! is_dir($directory)) {
            @mkdir(dirname($directory), 0755, true);
            @mkdir($directory, 0700);
        }

        @chmod($directory, 0700);
        $this->settings->ignore();
        $this->empty($agent);
        @touch($directory.'/watched');
        $this->keep($agent, ['status' => 'starting', 'started_at' => time()]);
        $this->launcher->login($agent, $directory);

        return $this->state($agent);
    }

    /**
     * Type into the sign-in, as into a terminal. A paste is told apart: it
     * goes to the command as one piece, and is never drawn back.
     */
    public function input(string $agent, string $data, bool $paste = false): bool
    {
        if ($data === '' || strlen($data) > self::INPUT_LIMIT || preg_match('//u', $data) !== 1 || ! $this->state($agent)['active']) {
            return false;
        }

        $this->post($agent, ['type' => 'data', 'data' => $data, 'paste' => $paste]);

        return true;
    }

    public function stop(string $agent): void
    {
        if (! $this->state($agent)['active']) {
            return;
        }

        if ($this->locked($agent)) {
            $this->post($agent, ['type' => 'stop']);

            return;
        }

        // No runner yet: when it comes, it finds there is nothing to start.
        $this->keep($agent, ['status' => 'stopped', 'message' => 'Stopped.', 'ended_at' => time()] + $this->read($agent));
        $this->empty($agent);
    }

    /**
     * Drive the sign-in that was asked for, until it ends: the work of
     * `php artisan larapilot:agent-login`. Leaves at once when another
     * process is on it, or when nothing was asked.
     */
    public function run(string $agent, ?float $limit = null): int
    {
        if (! AgentCatalog::has($agent)) {
            return 2;
        }

        $lock = $this->lock($agent);

        if ($lock === null) {
            return 0;
        }

        try {
            $kept = $this->read($agent);

            if (($kept['status'] ?? null) === 'starting') {
                $this->drive($agent, $kept, $limit ?? (float) self::LIMIT);
            }

            return 0;
        } finally {
            @flock($lock, LOCK_UN);
            @fclose($lock);
        }
    }

    /**
     * @param  array<string, mixed>  $kept
     */
    protected function drive(string $agent, array $kept, float $limit): void
    {
        $definition = AgentCatalog::get($agent);
        $command = $this->cli->command($agent);

        if ($command === null) {
            $this->keep($agent, ['status' => 'failed', 'message' => $definition['label'].' is not installed on this machine, or the web server does not find it.', 'ended_at' => time()] + $kept);

            return;
        }

        [$transport, $line] = $this->transport([...$command, ...$this->arguments($agent)]);
        $kept = ['status' => 'running', 'terminal' => $transport !== 'pipes'] + $kept;
        $screen = new TerminalScreen(self::ROWS);
        $stdin = new InputStream;
        $said = '';

        try {
            $process = new Process($line, base_path(), $this->environment->forCli($command[0], $this->variables($agent)), $stdin, null);
            $process->setPty($transport === 'native');
            $process->setIdleTimeout(null);
            // Nothing is kept of what it writes but the screen: each piece is taken as it is read, in the order it came.
            $process->disableOutput();
            $process->start(static function (string $type, string $data) use (&$said): void {
                $said .= $data;
            });
        } catch (\Throwable $exception) {
            $this->keep($agent, ['status' => 'failed', 'message' => $definition['label'].' could not be started: '.mb_substr($exception->getMessage(), 0, 300), 'ended_at' => time()] + $kept);

            return;
        }

        $started = microtime(true);
        $published = 0.0;
        $changed = true;
        $pasted = [];
        $link = null;
        $outcome = null;

        while (true) {
            $now = microtime(true);

            foreach ($this->take($agent) as $asked) {
                if ($asked['type'] === 'stop') {
                    $outcome = ['stopped', 'Stopped.'];
                } elseif ($asked['type'] === 'data' && is_string($asked['data'] ?? null)) {
                    $paste = ($asked['paste'] ?? false) === true;

                    if ($paste || mb_strlen($asked['data']) >= 8) {
                        // A code, by the look of it: never drawn back.
                        $pasted[] = $asked['data'];
                        $screen->hide($pasted);
                    }

                    $stdin->write($this->keys($asked['data'], $paste, $screen->bracketed(), $transport));
                }
            }

            // Looking is reading: what the command wrote since the last look is in `$said`.
            $running = $process->isRunning();

            if ($said !== '') {
                $screen->write($said);
                $said = '';
                $link = $this->link($agent, $screen) ?? $link;
                $changed = true;
            }

            if ($outcome === null && ! $running) {
                break;
            }

            if ($outcome === null && $now - $started > $limit) {
                $outcome = ['failed', 'The sign-in was not completed in time. Start it again when you are ready.'];
            }

            if ($outcome === null && ! $this->watched($agent)) {
                $outcome = ['stopped', 'The page was not there to read it: the sign-in was stopped.'];
            }

            if ($outcome !== null) {
                break;
            }

            if ($changed && $now - $published >= 0.1) {
                $this->keep($agent, ['screen' => $screen->text(), 'html' => $this->html($screen, true), 'link' => $link] + $kept);
                $published = $now;
                $changed = false;
            }

            usleep(40_000);
        }

        try {
            $stdin->close();

            if ($outcome !== null) {
                $process->stop(2.0);
            }
        } catch (\Throwable) {
            // Already gone.
        }

        // Its last words, read while it was stopped.
        $screen->write($said);
        $exit = $process->getExitCode();

        if ($outcome === null && $exit === 0) {
            // The command says it is done: what it says of its account now is what the page shows next.
            $account = $this->cli->status(true)['agents'][$agent] ?? [];
            $outcome = ($account['signed_in'] ?? null) === false
                ? ['failed', $definition['label'].' ended its sign-in, and is still not signed in.']
                : ['done', 'Signed in'.(is_string($account['account'] ?? null) ? ' as '.$account['account'] : '').'.'];
        }

        $outcome ??= ['failed', 'The sign-in did not complete.'.($transport === 'pipes' ? ' This machine gave the command no terminal to ask in: run `'.$definition['login'].'` in a terminal instead.' : '')];

        $this->empty($agent);
        $this->keep($agent, [
            'status' => $outcome[0],
            'message' => $outcome[1],
            'ended_at' => time(),
            'exit' => $exit,
            'screen' => $screen->text(),
            'html' => $this->html($screen, false),
            'link' => null,
        ] + $kept);
    }

    /**
     * What an agent is asked to sign in.
     *
     * @return list<string>
     */
    protected function arguments(string $agent): array
    {
        return $agent === AgentCatalog::CLAUDE ? ['auth', 'login'] : ['login'];
    }

    /**
     * What the sign-in is started with, beside a home and a PATH: a
     * terminal to draw for, and no API key — it is the plan that signs in.
     *
     * @return array<string, string|false>
     */
    protected function variables(string $agent): array
    {
        $variables = [AgentCatalog::get($agent)['key_env'] => false, 'TERM' => 'xterm-256color'];

        if ($agent === AgentCatalog::CURSOR) {
            // Its link is opened from the page, by whoever reads it: not on the screen of this machine.
            $variables['NO_OPEN_BROWSER'] = '1';
        }

        return $variables;
    }

    /**
     * How the command is given a terminal on this machine: `native`, the
     * pseudo-terminal of PHP; `script`, the one the `script` of the system
     * opens, where PHP has none; `pipes`, no terminal at all — Windows, or
     * a machine with neither — which most sign-ins refuse.
     */
    protected function terminal(): string
    {
        if (DIRECTORY_SEPARATOR === '\\') {
            return 'pipes';
        }

        if (Process::isPtySupported()) {
            return 'native';
        }

        return $this->script() !== null ? 'script' : 'pipes';
    }

    /**
     * The command as it is started, on the terminal this machine has for it.
     *
     * @param  list<string>  $command
     * @return array{0: string, 1: list<string>}
     */
    protected function transport(array $command): array
    {
        $terminal = $this->terminal();
        $script = $terminal === 'script' ? $this->script() : null;
        $sized = 'stty cols '.self::COLUMNS.' rows '.self::ROWS.' 2>/dev/null; exec ';

        if ($terminal === 'native') {
            return [$terminal, ['sh', '-c', $sized.'"$@"', 'larapilot-login', ...$command]];
        }

        if ($script !== null && PHP_OS_FAMILY === 'Linux') {
            // util-linux: the command is one string, and `-e` hands its exit code back.
            return [$terminal, [$script, '-qfec', $sized.implode(' ', array_map('escapeshellarg', $command)), '/dev/null']];
        }

        if ($script !== null) {
            // BSD, macOS: the command is the arguments that follow the file.
            return [$terminal, [$script, '-q', '/dev/null', 'sh', '-c', $sized.'"$@"', 'larapilot-login', ...$command]];
        }

        return ['pipes', $command];
    }

    /**
     * The `script` of the system, when it is one whose options are known
     * here: the one of util-linux on Linux, the one of BSD and macOS.
     */
    protected function script(): ?string
    {
        $script = (new ExecutableFinder)->find('script', null, ['/usr/bin', '/bin']);

        if ($script === null || ! in_array(PHP_OS_FAMILY, ['Linux', 'Darwin', 'BSD'], true)) {
            return null;
        }

        if (PHP_OS_FAMILY !== 'Linux') {
            return $script;
        }

        try {
            $version = new Process([$script, '--version'], null, null, null, 5.0);
            $version->run();

            return str_contains($version->getOutput(), 'util-linux') ? $script : null;
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * What was typed, as the command reads it. A paste is text and no more
     * — nothing in it is a key, nothing around it ends the prompt it lands
     * in — and comes between the marks of a paste when the command asked
     * for them. Without a terminal, Enter is the end of a line.
     */
    protected function keys(string $data, bool $paste, bool $bracketed, string $transport): string
    {
        if ($paste) {
            $data = trim((string) preg_replace('/[\x00-\x08\x0b\x0c\x0e-\x1f\x7f]/', '', str_replace(["\r\n", "\n"], "\r", $data)));

            if ($bracketed && $transport !== 'pipes') {
                return "\e[200~".$data."\e[201~";
            }
        }

        return $transport === 'pipes' ? str_replace(["\r\n", "\r"], "\n", $data) : $data;
    }

    /**
     * The page to sign in on, when the screen shows one: an https address
     * of the vendor of the agent, and no other.
     */
    protected function link(string $agent, TerminalScreen $screen): ?string
    {
        foreach ($screen->links() as $link) {
            $host = strtolower((string) parse_url($link, PHP_URL_HOST));

            if (! str_starts_with($link, 'https://') || strlen($link) <= 40 || strlen($link) > 4000) {
                continue;
            }

            foreach (self::HOSTS[$agent] ?? [] as $known) {
                if ($host === $known || str_ends_with($host, '.'.$known)) {
                    return $link;
                }
            }
        }

        return null;
    }

    /**
     * The screen as the page draws it: its lines with their colours, and —
     * while the command runs — the place of the cursor.
     */
    protected function html(TerminalScreen $screen, bool $cursor): string
    {
        return str_replace(TerminalScreen::CURSOR, '<span class="term-cursor"></span>', Ansi::toHtml($screen->ansi($cursor)));
    }

    /**
     * Whether the page read the screen a moment ago.
     */
    protected function watched(string $agent): bool
    {
        $file = $this->directory($agent).'/watched';

        clearstatcache(true, $file);

        return ! is_file($file) || time() - (int) filemtime($file) <= self::UNWATCHED;
    }

    /**
     * @param  array<string, mixed>  $asked
     */
    protected function post(string $agent, array $asked): void
    {
        $name = sprintf('%017.6F-%s.json', microtime(true), bin2hex(random_bytes(3)));

        AtomicFile::write($this->directory($agent).'/inbox/'.$name, (string) json_encode($asked, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
    }

    /**
     * What the page asked since the runner last looked, in order. A file
     * is gone as soon as it is read: what was typed rests nowhere.
     *
     * @return list<array<string, mixed>>
     */
    protected function take(string $agent): array
    {
        $asked = [];
        $files = glob($this->directory($agent).'/inbox/*.json') ?: [];
        sort($files);

        foreach ($files as $file) {
            $one = json_decode((string) @file_get_contents($file), true);
            @unlink($file);

            if (is_array($one) && is_string($one['type'] ?? null)) {
                $asked[] = $one;
            }
        }

        return $asked;
    }

    /**
     * Leave nothing waiting to be typed.
     */
    protected function empty(string $agent): void
    {
        $inbox = $this->directory($agent).'/inbox';

        foreach ([...(glob($inbox.'/*') ?: []), ...(glob($inbox.'/.*.tmp') ?: [])] as $file) {
            @unlink($file);
        }
    }

    /**
     * @return array<string, mixed>
     */
    protected function read(string $agent): array
    {
        $path = $this->directory($agent).'/state.json';
        $kept = is_file($path) ? json_decode((string) @file_get_contents($path), true) : null;

        return is_array($kept) ? $kept : [];
    }

    /**
     * @param  array<string, mixed>  $state
     */
    protected function keep(string $agent, array $state): void
    {
        $path = $this->directory($agent).'/state.json';

        try {
            AtomicFile::write($path, json_encode($state, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE)."\n");
            @chmod($path, 0600);
        } catch (\Throwable) {
            // A folder that cannot be written: the page finds no sign-in, and says so.
        }
    }

    /**
     * Take the place of the runner: the handle to keep while it runs, or
     * null when another process holds it.
     *
     * @return resource|null
     */
    protected function lock(string $agent)
    {
        $handle = is_dir($this->directory($agent)) ? @fopen($this->directory($agent).'/runner.lock', 'c') : false;

        if ($handle === false) {
            return null;
        }

        if (flock($handle, LOCK_EX | LOCK_NB)) {
            return $handle;
        }

        fclose($handle);

        return null;
    }

    /**
     * Whether a process holds the place of the runner right now.
     */
    protected function locked(string $agent): bool
    {
        $path = $this->directory($agent).'/runner.lock';
        $handle = is_file($path) ? @fopen($path, 'c') : false;

        if ($handle === false) {
            return false;
        }

        $free = flock($handle, LOCK_EX | LOCK_NB);

        if ($free) {
            flock($handle, LOCK_UN);
        }

        fclose($handle);

        return ! $free;
    }
}
