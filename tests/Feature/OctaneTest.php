<?php

use Illuminate\Support\Facades\Route;
use Larapilot\Services\SpecService;

/**
 * Octane answers many requests with one application. In between it forgets the
 * scoped services and the controller of the route: a page shows the files as
 * they are now.
 */
function nextRequestOfTheWorker(): void
{
    app()->forgetScopedInstances();

    foreach (Route::getRoutes() as $route) {
        $route->flushController();
    }
}

it('reads the backlog again at every request of a worker', function (): void {
    $this->artisan('larapilot:install')->assertSuccessful();

    $backlog = base_path('.larapilot/backlog.yaml');
    $story = static fn (string $title): string => "specs:\n  - code: US-001\n    title: {$title}\n    status: TODO\n";

    file_put_contents($backlog, $story('A calendar of classes'));
    $this->get('/larapilot')->assertOk()->assertSee('A calendar of classes', false);

    // An agent, in its terminal; then the next request.
    file_put_contents($backlog, $story('A waitlist for full classes'));
    nextRequestOfTheWorker();

    $this->get('/larapilot')->assertOk()
        ->assertSee('A waitlist for full classes', false)
        ->assertDontSee('A calendar of classes', false);
});

it('shares one reading of the backlog within a request', function (): void {
    expect(app(SpecService::class))->toBe(app(SpecService::class));
});
