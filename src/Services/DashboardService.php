<?php

declare(strict_types=1);

namespace Larapilot\Services;

use Larapilot\Services\Boogle\BoogleException;
use Larapilot\Services\Errors\ErrorTrackerManager;
use Larapilot\Support\AiLeverage;
use Larapilot\Support\Markdown;
use Larapilot\Support\SpecBlockers;
use Larapilot\Support\StoryBody;
use Throwable;

class DashboardService
{
    public function __construct(
        protected ConfigService $config,
        protected SpecService $specs,
        protected PlanService $plans,
        protected PrdService $prd,
        protected MockupService $mockups,
        protected ChoicesService $choices,
        protected UsageService $usageService,
        protected DecisionService $decisions,
        protected GitService $git,
        protected GitGraphService $gitGraph,
        protected CustomSkillService $customSkills,
        protected SkillLibraryService $skillLibrary,
        protected AgentGuidelineService $guidelines,
        protected SecurityService $security,
        protected BoogleService $boogle,
        protected ErrorTrackerManager $errorTrackers,
        protected EconomicsService $economicsService,
        protected VerifyService $verify,
    ) {}

    /**
     * @param  array<string, mixed>  $spec
     * @return array<string, mixed>
     */
    protected function enrichSpec(array $spec): array
    {
        $code = (string) ($spec['code'] ?? '');

        return array_merge($spec, [
            'tasks' => $code !== '' ? $this->plans->taskProgress($code) : ['total' => 0, 'done' => 0],
            'mockups' => $code !== '' ? $this->mockups->summary($code) : ['available' => false, 'screen_count' => 0],
        ]);
    }

    /**
     * Board data with raw (un-enriched) specs, shared by the dashboard and
     * the API so each surface enriches specs exactly once.
     *
     * @return array{metrics: array<string, mixed>, columns: array<string, array<int, array<string, mixed>>>, statusOrder: list<string>}
     */
    public function rawBoard(): array
    {
        $workflow = $this->config->resolve()['workflow']['statuses'] ?? config('larapilot.workflow.statuses', []);

        $columns = [];

        foreach (array_values(is_array($workflow) ? $workflow : []) as $status) {
            $columns[(string) $status] = [];
        }

        foreach ($this->specs->allSpecs() as $spec) {
            $status = (string) ($spec['status'] ?? 'TODO');

            if (! array_key_exists($status, $columns)) {
                $columns[$status] = [];
            }

            $columns[$status][] = $spec;
        }

        return [
            'metrics' => array_merge($this->specs->metrics(), $this->plans->metrics()),
            'columns' => $columns,
            // include columns created for statuses outside the configured
            // workflow, so those specs still show on the board
            'statusOrder' => array_map('strval', array_keys($columns)),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function board(): array
    {
        $board = $this->rawBoard();
        $statusOf = [];
        $implemented = [strtoupper($this->config->status('review')), strtoupper($this->config->status('done'))];

        foreach ($board['columns'] as $status => $specs) {
            foreach ($specs as $spec) {
                $statusOf[strtoupper((string) ($spec['code'] ?? ''))] = strtoupper((string) $status);
            }
        }

        foreach ($board['columns'] as $status => $specs) {
            $board['columns'][$status] = array_map(function (array $spec) use ($statusOf, $implemented): array {
                $enriched = $this->enrichSpec($spec);

                // A story still to start says which stories it waits for.
                if (! in_array(strtoupper((string) ($spec['status'] ?? '')), [...$implemented, strtoupper($this->config->status('in_progress'))], true)) {
                    $enriched['waiting_on'] = array_values(array_filter(
                        SpecBlockers::read((string) ($spec['body'] ?? '')) ?? [],
                        static fn (string $code): bool => isset($statusOf[$code]) && ! in_array($statusOf[$code], $implemented, true)
                    ));
                }

                return $enriched;
            }, $specs);
        }

        $statuses = $this->config->resolve()['workflow']['statuses'] ?? [];
        $statuses = is_array($statuses) ? $statuses : [];

        $board['workflow'] = [
            'done' => (string) ($statuses['done'] ?? 'DONE'),
            'wip' => [
                (string) ($statuses['in_progress'] ?? 'IN PROGRESS'),
                (string) ($statuses['review'] ?? 'REVIEW'),
            ],
        ];

        return $board;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function prd(): ?array
    {
        $content = $this->prd->read();

        if ($content === null) {
            return null;
        }

        return [
            'content' => $content,
            'html' => Markdown::toHtml($content),
            'headings' => Markdown::headings($content),
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    public function spec(string $code): ?array
    {
        $data = $this->specs->show($code);

        if ($data === null) {
            return null;
        }

        $plan = $this->plans->read($code);
        $tasks = [];

        foreach ($data['tasks'] as $task) {
            if (! is_array($task)) {
                continue;
            }

            $tasks[] = array_merge($task, [
                'body_html' => Markdown::toHtml((string) ($task['body'] ?? ''), true),
            ]);
        }

        return [
            'spec' => $data['spec'],
            'tasks' => $tasks,
            'workdir' => $data['workdir'],
            'mockups' => $this->mockups->forSpec($code),
            // The TL;DR leads the page on its own; the body goes on from the summary.
            'tldr' => StoryBody::tldr((string) ($data['spec']['body'] ?? ''), 600),
            'spec_html' => Markdown::toHtml(StoryBody::without($this->withoutTitleLine((string) ($data['spec']['body'] ?? ''), $code), StoryBody::tldrNames()), true),
            'plan_html' => is_array($plan)
                ? Markdown::toHtml((string) ($plan['plan_body'] ?? ''))
                : null,
            'decisions' => $this->decisions($code),
            'open_questions' => StoryBody::openQuestions((string) ($data['spec']['body'] ?? '')),
            'verification' => $this->verification($code, (string) ($data['spec']['body'] ?? '')),
        ];
    }

    /**
     * The last `larapilot:verify` report of the story, and whether it still
     * speaks for the criteria the story has now.
     *
     * @return array<string, mixed>|null
     */
    protected function verification(string $code, string $body): ?array
    {
        $report = $this->verify->last($code);

        if ($report === null) {
            return null;
        }

        $report['stale'] = ($report['fingerprint'] ?? null) !== $this->verify->fingerprint(StoryBody::criteria($body));

        return $report;
    }

    /**
     * The page names the spec above its body, so the `#### US-001: Title`
     * line the spec template opens with would say it twice.
     */
    protected function withoutTitleLine(string $body, string $code): string
    {
        return preg_replace('/\A\s*#{1,6}[ \t]+'.preg_quote($code, '/').'\b[^\n]*\n?/', '', $body, 1) ?? $body;
    }

    /**
     * @return array<string, mixed>
     */
    public function decisions(?string $specCode = null): array
    {
        $payload = $this->decisions->forView($specCode);

        if ($specCode === null && is_array($payload['groups'] ?? null)) {
            $payload['groups'] = array_map(function (array $group): array {
                $code = $group['spec_code'] ?? null;

                if (! is_string($code) || $code === '') {
                    return $group;
                }

                $spec = $this->specs->find($code);
                $title = is_array($spec) ? trim((string) ($spec['title'] ?? '')) : '';

                $group['label'] = $title !== '' ? "{$code} — {$title}" : $code;

                return $group;
            }, $payload['groups']);
        }

        return $payload;
    }

    /**
     * @return array<string, mixed>
     */
    public function settings(): array
    {
        $data = $this->choices->dashboard();

        return [
            'settings' => $data['settings'],
            'hooks' => app(HookService::class)->listing(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function inception(): array
    {
        $data = $this->choices->dashboard();

        return [
            'inception' => $data['inception'],
            'path' => $data['path'],
            'updated_at' => is_string($data['raw']['updated_at'] ?? null) ? $data['raw']['updated_at'] : null,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function docs(): array
    {
        return [
            'settings' => $this->config->settings(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function skills(): array
    {
        $this->customSkills->registerAll();
        $library = $this->skillLibrary->all();

        return [
            'skills' => $library['custom'],
            'packaged' => $library['packaged'],
            'project' => $library['project'],
            'packages' => $library['packages'],
            'boost' => $library['boost'],
            'agent' => $library['agent'],
            'agents' => $library['agents'],
            'boostState' => $library['boost_state'],
            'guidelines' => $this->guidelines->all(),
            'directory' => $this->customSkills->directory(),
        ];
    }

    /**
     * The findings of the security scanner — Aikido or Hackly — or why they
     * cannot be read. The page never fails on a scanner that is down: it
     * says what is wrong.
     *
     * @return array<string, mixed>
     */
    public function security(bool $refresh = false): array
    {
        $provider = $this->security->provider();
        $enabled = $provider !== '';
        $data = [
            'enabled' => $enabled,
            'provider' => $enabled ? $provider : null,
            'scanner' => $enabled ? $this->security->label() : null,
            'status' => null,
            'findings' => null,
            'error' => null,
            'hint' => null,
            'repositories' => null,
        ];

        if (! $enabled) {
            return $data;
        }

        try {
            $data['findings'] = $this->security->findings([], $refresh);

            foreach ($data['findings']['issues'] as $index => $issue) {
                $data['findings']['issues'][$index]['spec_url'] = $issue['spec'] !== null
                    ? route('larapilot.dashboard.spec', $issue['spec'])
                    : null;
            }
        } catch (Throwable $e) {
            if (! $this->security->isScannerError($e) && ! $e instanceof \InvalidArgumentException) {
                throw $e;
            }

            $data['error'] = $e->getMessage();
            $data['hint'] = $this->security->hint($e);

            try {
                $data['status'] = $this->security->status();

                // None of the repositories of the scanner is this project:
                // the page asks which one it is.
                if ($data['status']['needs_repository']) {
                    $data['repositories'] = $this->security->repositories();
                }
            } catch (Throwable) {
                // what is wrong is already on the page
            }
        }

        return $data;
    }

    /**
     * Keep the repository of the scanner the user says this project is.
     *
     * @return array<string, mixed>
     */
    public function chooseSecurityRepository(string $id): array
    {
        return $this->security->useRepository($id);
    }

    /**
     * The register of the findings for the client, with the name of its file.
     *
     * @return array{content: string, filename: string}|null
     */
    public function securityRegister(): ?array
    {
        if (! $this->security->enabled()) {
            return null;
        }

        try {
            return $this->security->renderRegister($this->security->register());
        } catch (Throwable) {
            return null;
        }
    }

    public function securityReport(): ?string
    {
        if (! $this->security->enabled()) {
            return null;
        }

        try {
            return $this->security->report($this->security->findings([], false));
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * The errors Boogle recorded, or why they cannot be read. The page
     * never fails on a tracker that is down: it says what is wrong.
     *
     * @return array<string, mixed>
     */
    public function errors(bool $refresh = false): array
    {
        $enabled = $this->config->errorsEnabled();
        // Not `errors`: a view has a variable of that name already, the
        // validation errors of the request.
        $data = [
            'enabled' => $enabled,
            'status' => null,
            'boogle' => null,
            'error' => null,
            'hint' => null,
            'provider' => $this->config->errorsProvider(),
            'provider_label' => $this->errorTrackers->label(),
        ];

        if (! $enabled) {
            return $data;
        }

        try {
            $data['boogle'] = $this->boogle->errors([], $refresh);

            foreach ($data['boogle']['errors'] as $index => $error) {
                $data['boogle']['errors'][$index]['spec_url'] = $error['spec'] !== null
                    ? route('larapilot.dashboard.spec', $error['spec'])
                    : null;
            }
        } catch (BoogleException $e) {
            $data['error'] = $e->getMessage();
            $data['hint'] = $e->hint();
            $data['status'] = $this->boogle->status();
        }

        return $data;
    }

    /**
     * The name the report is saved as: the tracker, then the day.
     */
    public function errorsReportFilename(): string
    {
        $provider = $this->config->errorsProvider();

        return ($provider !== '' ? $provider : 'boogle').'-errors-'.now()->format('Y-m-d').'.md';
    }

    public function errorsReport(): ?string
    {
        if (! $this->config->errorsEnabled()) {
            return null;
        }

        try {
            return $this->boogle->report($this->boogle->errors([], false));
        } catch (BoogleException) {
            return null;
        }
    }

    /**
     * One skill to read, by the name of its slash command. When several
     * skills carry the name, `$from` says which one is meant.
     *
     * @return array<string, mixed>|null
     */
    public function skill(string $name, ?string $from = null): ?array
    {
        $this->customSkills->registerAll();

        return $this->skillLibrary->find($name, $from);
    }

    /**
     * One file the agents are told from, cut into what each package put
     * there.
     *
     * @return array<string, mixed>|null
     */
    public function guideline(string $id): ?array
    {
        return $this->guidelines->find($id);
    }

    /**
     * @return array<string, mixed>
     */
    public function usage(): array
    {
        return $this->usageService->dashboard();
    }

    /**
     * Schedule, epics, and the dependency-aware Gantt — kept off the token ledger page.
     *
     * @return array<string, mixed>
     */
    public function plan(string $estimates = 'traditional'): array
    {
        $estimates = $estimates === 'ai' ? 'ai' : 'traditional';
        $level = AiLeverage::level((string) ($this->economicsService->read()['ai_level'] ?? 'typical'));
        $traditional = $this->usageService->gantt();
        $ai = $this->usageService->gantt(['basis' => 'ai', 'ai_level' => $level]);
        $gantt = $estimates === 'ai' ? $ai : $traditional;

        return [
            'schedule' => $this->usageService->schedule(),
            'gantt' => $gantt,
            'criticality' => $this->usageService->criticality($gantt),
            // Both ways, whichever the chart shows.
            'estimates' => [
                'shown' => $estimates,
                'level' => $level,
                'traditional' => ['remaining_hours' => $traditional['remaining_hours'], 'forecast_end' => $traditional['forecast_end']],
                'ai' => ['remaining_hours' => $ai['remaining_hours'], 'forecast_end' => $ai['forecast_end']],
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function git(?string $authorEmail = null, int $commits = GitGraphService::DEFAULT_LIMIT): array
    {
        $activity = $this->git->contributionActivity($authorEmail);
        $graph = $this->gitGraph->graph($commits, $activity['selected_author']);

        // A branch or a commit that names a spec leads to it, when the
        // backlog knows that spec.
        $known = [];

        foreach ($this->specs->allSpecs() as $spec) {
            $known[strtoupper((string) ($spec['code'] ?? ''))] = (string) ($spec['code'] ?? '');
        }

        $link = static function (array $item) use ($known): array {
            $code = $known[strtoupper((string) ($item['spec'] ?? ''))] ?? null;
            $item['spec'] = $code;
            $item['spec_url'] = $code !== null ? route('larapilot.dashboard.spec', $code) : null;

            return $item;
        };

        foreach (['branches', 'remote_branches', 'commits'] as $list) {
            $graph[$list] = array_map($link, $graph[$list]);
        }

        return array_merge($activity, ['graph' => $graph]);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    public function economics(array $overrides = []): array
    {
        return $this->economicsService->dashboard($overrides);
    }

    /**
     * @return array<string, mixed>
     */
    public function design(): array
    {
        $prd = $this->prd->read();
        $catalog = $this->mockups->catalog();

        return [
            'catalog' => $catalog,
            'project_title' => $this->projectTitle($prd),
            'presentation_url' => $this->routeIfAvailable('larapilot.dashboard.design.presentation'),
            'package_url' => $this->routeIfAvailable('larapilot.dashboard.design.package'),
        ];
    }

    protected function projectTitle(?string $prd): string
    {
        if (is_string($prd) && preg_match('/^#\s+(.+)$/m', $prd, $matches) === 1) {
            $title = trim($matches[1]);

            if ($title !== '') {
                return $title;
            }
        }

        return 'Larapilot';
    }

    protected function routeIfAvailable(string $name): ?string
    {
        if (! app('router')->has($name)) {
            return null;
        }

        return route($name, absolute: false);
    }
}
