<?php

declare(strict_types=1);

namespace Larapilot\Console\Commands;

use Illuminate\Console\Command;
use Larapilot\Services\Agent\AgentRunner;
use Larapilot\Services\Agent\AgentStore;

/**
 * The runner of one conversation of the agent chat. The dashboard starts
 * it in the background when a message is sent and no runner is there; it
 * leaves by itself when nothing is asked of it for a while. Not a command
 * to type: it is hidden from the list.
 */
class AgentRunCommand extends Command
{
    protected $signature = 'larapilot:agent-run
                            {conversation : the id of the conversation}
                            {--once : leave as soon as nothing runs and nothing is asked}
                            {--max-seconds= : stop whatever runs after this many seconds}';

    protected $description = 'Drive the agent of one conversation of the Larapilot chat (started by the dashboard)';

    protected $hidden = true;

    public function handle(AgentRunner $runner): int
    {
        $id = (string) $this->argument('conversation');

        if (! AgentStore::valid($id)) {
            $this->error('Not a conversation.');

            return self::INVALID;
        }

        if (app()->environment('production')) {
            // The chat is never served there; neither is its runner.
            $this->error('The agent chat does not run in production.');

            return self::FAILURE;
        }

        $limit = $this->option('max-seconds');

        // The agent may work for hours: this process is not one to time out.
        @set_time_limit(0);
        @ignore_user_abort(true);

        return $runner->run($id, (bool) $this->option('once'), is_numeric($limit) ? (float) $limit : null);
    }
}
