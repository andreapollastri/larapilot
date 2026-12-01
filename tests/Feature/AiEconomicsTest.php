<?php

declare(strict_types=1);

use Larapilot\Services\EconomicsService;
use Larapilot\Services\UsageService;
use Larapilot\Support\AiLeverage;

function aiPlanPayload(): array
{
    $task = static fn (string $id, string $title, string $type, float $hours, array $dependencies = []): array => [
        'id' => $id, 'title' => $title, 'type' => $type, 'status' => 'TODO', 'estimate_hours' => $hours,
        'body' => "## Description\nWork.", 'dependencies' => $dependencies,
    ];

    return [
        'plan_body' => "## Approach\nBookings.\n\n## Git & Branching\nfeature/US-001\n\n## Test Data Strategy\nFactories.",
        'tasks' => [
            $task('TASK-01', 'Booking model, migration, factory and seeder', 'Impl', 10),
            $task('TASK-02', 'Availability rules service', 'Impl', 10, ['TASK-01']),
            $task('TASK-03', 'Stripe payment integration', 'Impl', 10, ['TASK-02']),
            $task('TASK-04', 'Pest tests for booking', 'test', 10, ['TASK-03']),
        ],
    ];
}

it('sorts the work by kind and takes off the share each kind saves', function (): void {
    expect(AiLeverage::kind(['type' => 'Impl', 'title' => 'Booking model, migration, factory and seeder']))->toBe('scaffold')
        ->and(AiLeverage::kind(['type' => 'test', 'title' => 'Cover the booking']))->toBe('test')
        ->and(AiLeverage::kind(['type' => 'Impl', 'title' => 'Stripe payment integration']))->toBe('integration')
        ->and(AiLeverage::kind(['type' => 'Fix', 'title' => 'Double booking']))->toBe('fix')
        ->and(AiLeverage::kind(['type' => 'Impl', 'title' => 'Booking screens in Livewire']))->toBe('ui')
        ->and(AiLeverage::kind(['type' => 'docs', 'title' => 'README']))->toBe('docs')
        ->and(AiLeverage::kind(['type' => 'Impl', 'title' => 'Availability rules']))->toBe('build');

    expect(AiLeverage::saving('build'))->toBe(0.4)
        ->and(AiLeverage::saving('build', 'cautious'))->toBe(0.2)
        ->and(AiLeverage::saving('build', 'agentic'))->toBe(0.54)
        // Never more than 80% off, whatever the level.
        ->and(AiLeverage::saving('scaffold', 'agentic'))->toBe(0.8)
        ->and(AiLeverage::level('reckless'))->toBe('typical')
        // Review and coordination (15% of the work) keep all their hours.
        ->and(AiLeverage::effortRatio('typical'))->toBe(0.6522);
});

it('prices the same scope the traditional way and with AI, side by side', function (): void {
    $this->artisan('larapilot:install')->assertSuccessful();
    $this->artisan('larapilot:settings-set', ['--account' => 'FREELANCE'])->assertSuccessful();
    addSpec(['points' => 5]);
    $this->artisan('larapilot:spec-plan', ['code' => 'US-001', '--file' => payloadFile(aiPlanPayload(), 'tmp-plan.yaml')])->assertSuccessful();

    $snapshot = app(EconomicsService::class)->snapshot();
    $effort = $snapshot['effort'];
    $ai = $snapshot['ai'];

    // 40 h of plan + 15% review = 46 h traditionally.
    // With AI: scaffold 10 h × 40%, build 10 h × 60%, integration 10 h × 75%, tests 10 h × 45% = 22 h, plus the 6 h of review.
    expect($effort['billable_hours'])->toBe(46.0)
        ->and($effort['ai']['building_hours'])->toBe(22.0)
        ->and($effort['ai']['review_hours'])->toBe(6.0)
        ->and($effort['ai']['hours'])->toBe(28.0)
        ->and($effort['ai']['saved_hours'])->toBe(18.0)
        ->and($effort['ai']['saved_pct'])->toBe(39)
        ->and(collect($effort['ai']['kinds'])->keyBy('kind')['integration'])->toBe(['kind' => 'integration', 'traditional' => 10.0, 'ai' => 7.5, 'saving_pct' => 25]);

    // The quote is priced on the traditional effort: the saving is the builder's margin.
    expect($ai['basis'])->toBe('traditional')
        ->and($ai['traditional']['price'])->toBe($snapshot['quote']['gross'])
        ->and($ai['traditional']['keep'])->toBe($snapshot['quote']['net_to_owner'])
        ->and($ai['ai']['hours'])->toBe(28.0)
        ->and($ai['ai']['tools'])->toBeGreaterThan(0.0)
        ->and($ai['ai']['keep_per_hour'])->toBeGreaterThan($ai['traditional']['keep_per_hour'])
        ->and($ai['prices']['ai'])->toBeLessThan($ai['prices']['shared'])
        ->and($ai['prices']['shared'])->toBeLessThan($ai['prices']['traditional'])
        ->and($ai['client_saving'])->toBe(round($ai['prices']['traditional'] - $ai['prices']['ai'], 2));

    // Priced on the AI effort, the client gets the saving, and the AI tools are a cost of the work.
    $this->artisan('larapilot:economics-set', ['--pricing-basis' => 'ai', '--ai-tools-monthly' => 200])->assertSuccessful();

    $priced = app(EconomicsService::class)->snapshot();

    expect($priced['quote']['pricing_basis'])->toBe('ai')
        ->and($priced['quote']['billable_hours'])->toBe(28.0)
        ->and($priced['quote']['ai_tools'])->toBe($priced['effort']['ai']['tools'])
        ->and($priced['quote']['gross'])->toBe($priced['ai']['prices']['ai'])
        ->and($priced['effort']['ai']['tools_monthly'])->toBe(200.0);

    // Half the saving: half of the 18 saved hours are billed.
    $shared = app(EconomicsService::class)->snapshot(['pricing_basis' => 'shared']);

    expect($shared['quote']['billable_hours'])->toBe(37.0)
        ->and($shared['quote']['gross'])->toBe($shared['ai']['prices']['shared']);

    // A cautious team saves less; the console says what it would print.
    $cautious = app(EconomicsService::class)->snapshot(['ai_level' => 'cautious']);

    expect($cautious['effort']['ai']['hours'])->toBeGreaterThan(28.0)
        ->and($cautious['simulation']['command'])->toContain('--ai-level=cautious', '--pricing-basis=ai', '--ai-tools-monthly=200');

    $this->artisan('larapilot:economics-set', ['--pricing-basis' => 'cheap'])->assertExitCode(2);
});

it('calibrates the AI share on the sessions of delivered stories', function (): void {
    $this->artisan('larapilot:install')->assertSuccessful();
    $this->artisan('larapilot:settings-set', ['--account' => 'FREELANCE'])->assertSuccessful();

    foreach (['US-001', 'US-002', 'US-003', 'US-004'] as $code) {
        addSpec(['code' => $code, 'points' => 5, 'status' => 'DONE']);
    }

    $usage = app(UsageService::class);

    // Each delivered story: 20 h of estimate (5 SP × 4 h), 6 h of session.
    foreach (['US-001', 'US-002', 'US-003'] as $code) {
        $usage->log(['category' => 'implementation', 'spec' => $code, 'minutes' => 360, 'user' => 'git:Test']);
    }

    $ai = app(EconomicsService::class)->snapshot()['effort']['ai'];

    // Three stories measure 0.3 of the estimate; they weigh 30% against the 0.6 of the model.
    expect($ai['measured'])->toBe(['specs' => 3, 'share' => 0.3, 'logged_hours' => 18.0, 'estimate_hours' => 60.0])
        ->and($ai['measured_weight'])->toBe(0.3)
        ->and($ai['share'])->toBe(0.51)
        ->and($ai['model_share'])->toBe(0.6);
});

it('shows the comparison on the Economics page and both estimates on the Plan', function (): void {
    $this->artisan('larapilot:install')->assertSuccessful();
    $this->artisan('larapilot:settings-set', ['--account' => 'FREELANCE'])->assertSuccessful();
    addSpec(['points' => 5]);
    $this->artisan('larapilot:spec-plan', ['code' => 'US-001', '--file' => payloadFile(aiPlanPayload(), 'tmp-plan.yaml')])->assertSuccessful();

    $this->get('/larapilot/economics')
        ->assertOk()
        ->assertSee('With AI or the traditional way')
        ->assertSee('With AI the same scope takes 28h')
        ->assertSee('The gap: 18h fewer hours (39%)')
        ->assertSee('Which price goes on the quote')
        ->assertSee('Integrations, infrastructure, security')
        ->assertSee('name="pricing_basis"', false)
        ->assertSee('name="ai_level"', false);

    $traditional = $this->get('/larapilot/plan')->assertOk();
    $traditional->assertSee('Traditionally ~40 h left')->assertSee('with AI (typical) ~', false);

    $withAi = $this->get('/larapilot/plan?estimates=ai')->assertOk();
    $withAi->assertSee('class="chip current">With AI', false);

    // The AI chart lays out fewer hours than the traditional one.
    preg_match('/~([\d.]+) h · ~[\d.]+ work-days/', $withAi->getContent(), $ai);
    preg_match('/~([\d.]+) h · ~[\d.]+ work-days/', $traditional->getContent(), $plain);

    expect((float) $ai[1])->toBeLessThan((float) $plain[1]);
});
