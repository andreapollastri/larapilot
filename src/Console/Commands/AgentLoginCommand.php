<?php

declare(strict_types=1);

namespace Larapilot\Console\Commands;

use Illuminate\Console\Command;
use Larapilot\Services\Agent\AgentCatalog;
use Larapilot\Services\Agent\AgentLogin;

/**
 * The runner of a sign-in started from the agent chat: it gives the
 * command line of an agent a terminal for its own sign-in (`claude auth
 * login`, `cursor-agent login`, `codex login`), keeps what it draws for the
 * page to read, and types what the page sends. The dashboard starts it in
 * the background; it leaves when the sign-in ends. Not a command to type —
 * in a terminal, the sign-in of the agent is run as it is: it is hidden
 * from the list.
 */
class AgentLoginCommand extends Command
{
    protected $signature = 'larapilot:agent-login
                            {agent : claude, cursor, or codex}
                            {--max-seconds= : give the sign-in up after this many seconds}';

    protected $description = 'Give the sign-in of an agent a terminal the Larapilot chat can show (started by the dashboard)';

    protected $hidden = true;

    public function handle(AgentLogin $login): int
    {
        $agent = (string) $this->argument('agent');

        if (! AgentCatalog::has($agent)) {
            $this->error('Not an agent.');

            return self::INVALID;
        }

        if (app()->environment('production')) {
            // The chat is never served there; neither is what it starts.
            $this->error('The agent chat does not run in production.');

            return self::FAILURE;
        }

        $limit = $this->option('max-seconds');

        @set_time_limit(0);
        @ignore_user_abort(true);

        return $login->run($agent, is_numeric($limit) ? (float) $limit : null);
    }
}
