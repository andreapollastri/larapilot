<?php

declare(strict_types=1);

namespace Larapilot\Services\Agent;

use Symfony\Component\Process\Process;

/**
 * Starts what the chat runs away from a request, in a process of its own:
 * the runner of a conversation (`php artisan larapilot:agent-run`) and the
 * sign-in of a command line (`php artisan larapilot:agent-login`). The
 * request that asked for it answers at once, and the work goes on when the
 * page is closed. What such a process says of itself goes to a `runner.log`
 * beside what it drives.
 */
class AgentLauncher
{
    public function __construct(
        protected AgentStore $store,
        protected AgentEnvironment $environment,
    ) {}

    public function launch(string $id): void
    {
        $this->detach('larapilot:agent-run '.escapeshellarg($id), $this->store->directory($id).'/runner.log');
    }

    /**
     * The sign-in of an agent: `$directory` is where it keeps its screen.
     */
    public function login(string $agent, string $directory): void
    {
        $this->detach('larapilot:agent-login '.escapeshellarg($agent), $directory.'/runner.log');
    }

    protected function detach(string $arguments, string $log): void
    {
        $command = escapeshellarg($this->environment->php()).' artisan '.$arguments;
        $log = escapeshellarg($log);

        $detached = DIRECTORY_SEPARATOR === '\\'
            ? 'start /B "" '.$command.' >> '.$log.' 2>&1'
            : 'nohup '.$command.' >> '.$log.' 2>&1 &';

        Process::fromShellCommandline($detached, base_path(), $this->environment->forRunner())->run();
    }
}
