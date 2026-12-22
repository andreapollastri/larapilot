<?php

declare(strict_types=1);

namespace Larapilot\Console\Commands;

use Larapilot\Services\ClaudeSetupService;
use Larapilot\Support\LarapilotCommand;

class ClaudeSetupCommand extends LarapilotCommand
{
    protected $signature = 'larapilot:claude-setup
                            {--local : Write .claude/settings.local.json (only you) instead of .claude/settings.json (the team)}
                            {--no-hook : Leave out the session-start hook}
                            {--no-permissions : Leave out the permission to run the commands that only read}
                            {--remove : Take away what this command added}';

    protected $description = 'Tell Claude Code where the work stands at every session, and let it run the reading commands without asking';

    public function handle(ClaudeSetupService $setup): int
    {
        $local = (bool) $this->option('local');

        try {
            $result = (bool) $this->option('remove')
                ? $setup->remove($local) + ['removed' => true]
                : $setup->apply($local, ! (bool) $this->option('no-hook'), ! (bool) $this->option('no-permissions'));
        } catch (\RuntimeException $exception) {
            return $this->failure('E_PRECONDITION', $exception->getMessage(), $this->exitForCode('E_PRECONDITION'));
        }

        return $this->success('claude_setup', $result);
    }
}
