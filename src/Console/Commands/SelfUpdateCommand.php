<?php

declare(strict_types=1);

namespace Larapilot\Console\Commands;

use Larapilot\Services\SelfUpdateService;
use Larapilot\Support\LarapilotCommand;

/**
 * Larapilot's own updates: `status`, `check` against Packagist, `apply`
 * within the constraint of composer.json (`--force` reinstalls and refreshes
 * even when nothing is newer), and `auto --on|--off` for the nightly run
 * the Laravel scheduler starts.
 */
class SelfUpdateCommand extends LarapilotCommand
{
    protected $signature = 'larapilot:self-update
                            {action=status : status, check, apply, or auto}
                            {--force : apply even when nothing is newer: reinstall and refresh}
                            {--nightly : apply as the scheduled run (only when automatic updates are on, and the lock file is clean)}
                            {--on : auto: turn the nightly update on}
                            {--off : auto: turn the nightly update off}';

    protected $description = 'Check for and install updates of Larapilot (nightly when turned on)';

    public function handle(SelfUpdateService $updates): int
    {
        $action = strtolower((string) $this->argument('action'));

        $state = match ($action) {
            'status' => $updates->state(),
            'check' => $updates->check(),
            'apply' => $updates->apply((bool) $this->option('force'), (bool) $this->option('nightly')),
            'auto' => $this->auto($updates),
            default => null,
        };

        if ($state === null) {
            return $this->failure(
                'E_INVALID_INPUT',
                $action === 'auto' ? 'auto needs --on or --off.' : "Unknown action {$action}.",
                $this->exitForCode('E_INVALID_INPUT'),
                'php artisan larapilot:self-update status|check|apply [--force]|auto --on|--off'
            );
        }

        $data = [
            'current' => $state['current'],
            'constraint' => $state['constraint'] ?? $updates->constraint(),
            'latest' => $state['latest'],
            'update_available' => $state['update_available'],
            'target' => $state['target'],
            'major' => $state['major'],
            'checked_at' => $state['checked_at'],
            'auto' => $state['auto'],
            'nightly_at' => $state['auto'] ? $updates->nightlyTime() : null,
            'status' => $state['status'],
            'message' => $state['message'] ?? $state['check_error'],
            'lock_changed' => $state['lock_changed'],
            'log' => $updates->logPath(),
        ];

        if ($action === 'check' && $state['check_error'] !== null) {
            return $this->failure('E_UNAVAILABLE', (string) $state['check_error'], 1, 'Check the network, or try again later.', $data);
        }

        if ($action === 'apply' && $state['status'] === 'failed') {
            return $this->failure('E_UPDATE_FAILED', (string) $state['message'], 1, 'The log has the output: '.$updates->logPath(), $data);
        }

        if ($action === 'apply' && $state['status'] === 'done' && $state['lock_changed']) {
            $data['hint'] = 'composer.lock changed: commit it, so the team and CI install the same version.';
        }

        return $this->success('self_update', $data);
    }

    /**
     * @return array<string, mixed>|null
     */
    protected function auto(SelfUpdateService $updates): ?array
    {
        if ($this->option('on') === $this->option('off')) {
            return null;
        }

        return $updates->setAutomatic((bool) $this->option('on'));
    }
}
