<?php

declare(strict_types=1);

namespace Larapilot\Http\Controllers;

use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Larapilot\Services\Auth\DashboardSession;
use Larapilot\Services\ConfigService;
use Larapilot\Services\SelfUpdateService;

/**
 * Updates of Larapilot, as on Studio's System page: what is installed and
 * what Packagist has, check now, update now, force an update, and the
 * nightly run on or off. An admin's page: an update rewrites the lock file
 * of the project.
 */
class UpdatesController
{
    public function __construct(
        protected ConfigService $config,
        protected SelfUpdateService $updates,
        protected DashboardSession $session,
    ) {}

    public function index(): View
    {
        $this->guard();

        $state = $this->updates->state();

        return view('larapilot::dashboard.updates', [
            'state' => $state,
            'constraint' => $state['constraint'] ?? $this->updates->constraint(),
            'nightly_at' => $this->updates->nightlyTime(),
            'log' => $this->updates->logTail(),
            'log_path' => '.larapilot/self-update.log',
            'production' => $this->updates->production(),
            'flash' => session('larapilot_updates'),
        ]);
    }

    public function check(): RedirectResponse
    {
        $this->guard();

        $state = $this->updates->check();

        return $this->back($state['check_error'] ?? ($state['update_available']
            ? 'Larapilot '.$state['target'].' is ready to install.'
            : 'Larapilot '.$state['current'].' is up to date.'));
    }

    public function start(Request $request): RedirectResponse
    {
        $this->guard();

        if ($this->updates->production()) {
            return $this->back('Larapilot does not update itself in production.');
        }

        if ($this->updates->state()['status'] === 'running') {
            return $this->back('An update is already running.');
        }

        $this->updates->startInBackground($request->boolean('force'));

        return $this->back($request->boolean('force') ? 'Forced update started.' : 'Update started.');
    }

    public function automatic(Request $request): RedirectResponse
    {
        $this->guard();

        $on = $request->boolean('auto');
        $this->updates->setAutomatic($on);

        return $this->back($on
            ? 'Nightly updates on: every night at '.$this->updates->nightlyTime().', while the Laravel scheduler runs.'
            : 'Nightly updates off.');
    }

    protected function back(string $message): RedirectResponse
    {
        return redirect()->route('larapilot.dashboard.updates')->with('larapilot_updates', $message);
    }

    protected function guard(): void
    {
        if (! $this->config->dashboardBrowsable()) {
            abort(404);
        }

        if (! $this->session->isAdmin()) {
            abort(403, 'Only an admin updates Larapilot.');
        }
    }
}
