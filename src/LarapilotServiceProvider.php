<?php

declare(strict_types=1);

namespace Larapilot;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Http\Request;
use Illuminate\Mail\Events\MessageSent;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Larapilot\Console\Commands\AgentLoginCommand;
use Larapilot\Console\Commands\AgentRunCommand;
use Larapilot\Console\Commands\AikidoIssuesCommand;
use Larapilot\Console\Commands\AikidoLinkCommand;
use Larapilot\Console\Commands\AikidoPlanCommand;
use Larapilot\Console\Commands\AikidoPushCommand;
use Larapilot\Console\Commands\AikidoRegisterCommand;
use Larapilot\Console\Commands\AikidoReposCommand;
use Larapilot\Console\Commands\AikidoScanCommand;
use Larapilot\Console\Commands\AikidoStatusCommand;
use Larapilot\Console\Commands\ApiTokenCommand;
use Larapilot\Console\Commands\AzureDevopsStatusCommand;
use Larapilot\Console\Commands\BackstageExportCommand;
use Larapilot\Console\Commands\BitbucketStatusCommand;
use Larapilot\Console\Commands\CheckpointScanCommand;
use Larapilot\Console\Commands\ChoicesSetCommand;
use Larapilot\Console\Commands\ClaudeSetupCommand;
use Larapilot\Console\Commands\CodeHistoryLogCommand;
use Larapilot\Console\Commands\CodeHistoryShowCommand;
use Larapilot\Console\Commands\ConfigShowCommand;
use Larapilot\Console\Commands\ContextCommand;
use Larapilot\Console\Commands\CustomSkillAddCommand;
use Larapilot\Console\Commands\CustomSkillListCommand;
use Larapilot\Console\Commands\DashboardUserCommand;
use Larapilot\Console\Commands\DecisionCheckCommand;
use Larapilot\Console\Commands\DecisionLogCommand;
use Larapilot\Console\Commands\DiagnosticsCommand;
use Larapilot\Console\Commands\DoctorCommand;
use Larapilot\Console\Commands\EconomicsMarketWriteCommand;
use Larapilot\Console\Commands\EconomicsQuoteWriteCommand;
use Larapilot\Console\Commands\EconomicsSetCommand;
use Larapilot\Console\Commands\EconomicsShowCommand;
use Larapilot\Console\Commands\ErrorsLinkCommand;
use Larapilot\Console\Commands\ErrorsListCommand;
use Larapilot\Console\Commands\ErrorsPlanCommand;
use Larapilot\Console\Commands\ErrorsResolveCommand;
use Larapilot\Console\Commands\ErrorsStatusCommand;
use Larapilot\Console\Commands\FrontendBriefCommand;
use Larapilot\Console\Commands\FrontendRulesCommand;
use Larapilot\Console\Commands\FrontendScanCommand;
use Larapilot\Console\Commands\FrontendSetCommand;
use Larapilot\Console\Commands\GithubStatusCommand;
use Larapilot\Console\Commands\GitlabStatusCommand;
use Larapilot\Console\Commands\HookListCommand;
use Larapilot\Console\Commands\HookRunCommand;
use Larapilot\Console\Commands\InstallCommand;
use Larapilot\Console\Commands\LogsCommand;
use Larapilot\Console\Commands\McpAddCommand;
use Larapilot\Console\Commands\McpListCommand;
use Larapilot\Console\Commands\McpRemoveCommand;
use Larapilot\Console\Commands\MetricsCommand;
use Larapilot\Console\Commands\MockupChooseStyleCommand;
use Larapilot\Console\Commands\NextCommand;
use Larapilot\Console\Commands\NotifyCommand;
use Larapilot\Console\Commands\PrdImpactCommand;
use Larapilot\Console\Commands\PrdShowCommand;
use Larapilot\Console\Commands\PrdWriteCommand;
use Larapilot\Console\Commands\QualityCommand;
use Larapilot\Console\Commands\ReleaseAddCommand;
use Larapilot\Console\Commands\ReleaseCutCommand;
use Larapilot\Console\Commands\ReleaseFeatureCommand;
use Larapilot\Console\Commands\ReleaseImportCommand;
use Larapilot\Console\Commands\ReleaseListCommand;
use Larapilot\Console\Commands\ReleaseNotesCommand;
use Larapilot\Console\Commands\ReleaseSetCommand;
use Larapilot\Console\Commands\ReleaseShipCommand;
use Larapilot\Console\Commands\ReleaseShowCommand;
use Larapilot\Console\Commands\ReleaseSyncCommand;
use Larapilot\Console\Commands\RoadmapSetCommand;
use Larapilot\Console\Commands\RoadmapShowCommand;
use Larapilot\Console\Commands\SbomCommand;
use Larapilot\Console\Commands\ScheduleApplyCommand;
use Larapilot\Console\Commands\ScheduleSetCommand;
use Larapilot\Console\Commands\ScheduleShowCommand;
use Larapilot\Console\Commands\SearchCommand;
use Larapilot\Console\Commands\SecurityIssuesCommand;
use Larapilot\Console\Commands\SecurityLinkCommand;
use Larapilot\Console\Commands\SecurityPlanCommand;
use Larapilot\Console\Commands\SecurityPushCommand;
use Larapilot\Console\Commands\SecurityRegisterCommand;
use Larapilot\Console\Commands\SecurityReposCommand;
use Larapilot\Console\Commands\SecurityScanCommand;
use Larapilot\Console\Commands\SecurityStatusCommand;
use Larapilot\Console\Commands\SelfUpdateCommand;
use Larapilot\Console\Commands\SettingsSetCommand;
use Larapilot\Console\Commands\SpecAddCommand;
use Larapilot\Console\Commands\SpecAnswerCommand;
use Larapilot\Console\Commands\SpecApproveCommand;
use Larapilot\Console\Commands\SpecBranchCommand;
use Larapilot\Console\Commands\SpecDeleteCommand;
use Larapilot\Console\Commands\SpecListCommand;
use Larapilot\Console\Commands\SpecNextCommand;
use Larapilot\Console\Commands\SpecPlanCommand;
use Larapilot\Console\Commands\SpecRequestChangesCommand;
use Larapilot\Console\Commands\SpecReviewCommand;
use Larapilot\Console\Commands\SpecShowCommand;
use Larapilot\Console\Commands\SpecSprintCommand;
use Larapilot\Console\Commands\SpecStartCommand;
use Larapilot\Console\Commands\StackCommand;
use Larapilot\Console\Commands\TaskDoneCommand;
use Larapilot\Console\Commands\TraceCodeCommand;
use Larapilot\Console\Commands\TrackerPullCommand;
use Larapilot\Console\Commands\TrackerPushCommand;
use Larapilot\Console\Commands\TrackerStatusCommand;
use Larapilot\Console\Commands\UpdateCommand;
use Larapilot\Console\Commands\UpgradeCheckCommand;
use Larapilot\Console\Commands\UsageLogCommand;
use Larapilot\Console\Commands\UsageReportCommand;
use Larapilot\Console\Commands\ValidatePlanCommand;
use Larapilot\Console\Commands\ValidatePrdCommand;
use Larapilot\Console\Commands\ValidateSpecCommand;
use Larapilot\Console\Commands\VendorAuditCommand;
use Larapilot\Console\Commands\VendorLinkCommand;
use Larapilot\Console\Commands\VerifyCommand;
use Larapilot\Http\ApiRouteRegistrar;
use Larapilot\Http\DashboardRouteRegistrar;
use Larapilot\Http\MockupAssetsRouteRegistrar;
use Larapilot\Http\MockupRouteRegistrar;
use Larapilot\Mcp\LarapilotServer;
use Larapilot\Services\Agent\AgentCli;
use Larapilot\Services\Agent\AgentDrivers;
use Larapilot\Services\Agent\AgentEnvironment;
use Larapilot\Services\Agent\AgentLauncher;
use Larapilot\Services\Agent\AgentLogin;
use Larapilot\Services\Agent\AgentService;
use Larapilot\Services\Agent\AgentSettings;
use Larapilot\Services\Agent\AgentSkills;
use Larapilot\Services\Agent\AgentStore;
use Larapilot\Services\AgentGuidelineService;
use Larapilot\Services\Aikido\AikidoClient;
use Larapilot\Services\Aikido\AikidoLedger;
use Larapilot\Services\AikidoRegisterWriter;
use Larapilot\Services\AikidoService;
use Larapilot\Services\ApiAuditService;
use Larapilot\Services\ApiService;
use Larapilot\Services\Auth\AccessPolicy;
use Larapilot\Services\Auth\AuthAuditService;
use Larapilot\Services\Auth\DashboardSession;
use Larapilot\Services\AzureDevopsService;
use Larapilot\Services\BackstageService;
use Larapilot\Services\BitbucketService;
use Larapilot\Services\BoardViewService;
use Larapilot\Services\Boogle\BoogleClient;
use Larapilot\Services\Boogle\BoogleLedger;
use Larapilot\Services\BoogleService;
use Larapilot\Services\CodeHistoryService;
use Larapilot\Services\CodeQualityService;
use Larapilot\Services\CodeTraceabilityService;
use Larapilot\Services\CompanionService;
use Larapilot\Services\ConfigService;
use Larapilot\Services\ContextService;
use Larapilot\Services\CustomSkillService;
use Larapilot\Services\DashboardAuthService;
use Larapilot\Services\DashboardExportService;
use Larapilot\Services\DashboardService;
use Larapilot\Services\DatabaseAnonymizer;
use Larapilot\Services\DecisionService;
use Larapilot\Services\DiagnosticsService;
use Larapilot\Services\EconomicsMarketService;
use Larapilot\Services\EconomicsQuoteWriter;
use Larapilot\Services\EconomicsService;
use Larapilot\Services\Errors\ErrorDataHelper;
use Larapilot\Services\Errors\ErrorTrackerManager;
use Larapilot\Services\FileManagerService;
use Larapilot\Services\ForecastService;
use Larapilot\Services\FrontendBriefService;
use Larapilot\Services\FrontendService;
use Larapilot\Services\GitGraphService;
use Larapilot\Services\GithubService;
use Larapilot\Services\GitlabService;
use Larapilot\Services\GitService;
use Larapilot\Services\Hackly\HacklyClient;
use Larapilot\Services\Hackly\HacklyLedger;
use Larapilot\Services\HacklyService;
use Larapilot\Services\Laravel\DumpRecorder;
use Larapilot\Services\Laravel\MailRecorder;
use Larapilot\Services\LaravelViewerService;
use Larapilot\Services\LogViewerService;
use Larapilot\Services\MetricsService;
use Larapilot\Services\MockupPackageService;
use Larapilot\Services\MockupService;
use Larapilot\Services\NotifyService;
use Larapilot\Services\OpenApiService;
use Larapilot\Services\PackagedSkillService;
use Larapilot\Services\PlanService;
use Larapilot\Services\PrdService;
use Larapilot\Services\ReleaseFlowService;
use Larapilot\Services\ReleaseService;
use Larapilot\Services\RoadmapService;
use Larapilot\Services\SecurityService;
use Larapilot\Services\SelfUpdateService;
use Larapilot\Services\SkillLibraryService;
use Larapilot\Services\SpecService;
use Larapilot\Services\SprintService;
use Larapilot\Services\Tracker\TrackerLinkStore;
use Larapilot\Services\Tracker\TrackerManager;
use Larapilot\Services\TrackerService;
use Larapilot\Services\ValidationService;
use Larapilot\Services\VersionService;
use Larapilot\Support\MockupAssetResolver;
use Larapilot\Support\MockupCssProcessor;
use Larapilot\Support\MockupHtmlProcessor;
use Laravel\Mcp\Facades\Mcp;

class LarapilotServiceProvider extends ServiceProvider
{
    public const VERSION = '6.2.0';

    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/larapilot.php', 'larapilot');

        // Scoped, not singletons: most of them remember what they read — the
        // backlog, the settings, git, what the visitor may open — for one
        // request. Under Octane the process answers the next one too, when an
        // agent may have changed the files from a terminal.
        $this->app->scoped(ConfigService::class);
        $this->app->scoped(ContextService::class);
        $this->app->scoped(CodeQualityService::class);
        $this->app->scoped(CodeTraceabilityService::class);
        $this->app->scoped(DecisionService::class);
        $this->app->scoped(CodeHistoryService::class);
        $this->app->scoped(CompanionService::class);
        $this->app->scoped(FrontendService::class);
        $this->app->scoped(FrontendBriefService::class);
        $this->app->scoped(BackstageService::class);
        $this->app->scoped(DiagnosticsService::class);
        $this->app->scoped(GitService::class);
        $this->app->scoped(GitGraphService::class);
        $this->app->scoped(SkillLibraryService::class);
        $this->app->scoped(PackagedSkillService::class);
        $this->app->scoped(AgentGuidelineService::class);
        $this->app->scoped(GithubService::class);
        $this->app->scoped(GitlabService::class);
        $this->app->scoped(BitbucketService::class);
        $this->app->scoped(AzureDevopsService::class);
        $this->app->scoped(AikidoClient::class);
        $this->app->scoped(AikidoLedger::class);
        $this->app->scoped(AikidoService::class);
        $this->app->scoped(AikidoRegisterWriter::class);
        $this->app->scoped(HacklyClient::class);
        $this->app->scoped(HacklyLedger::class);
        $this->app->scoped(HacklyService::class);
        $this->app->scoped(SecurityService::class);
        $this->app->scoped(BoogleClient::class);
        $this->app->scoped(BoogleLedger::class);
        $this->app->scoped(ErrorDataHelper::class);
        $this->app->scoped(ErrorTrackerManager::class);
        $this->app->scoped(BoogleService::class);
        $this->app->scoped(NotifyService::class);
        $this->app->scoped(PrdService::class);
        $this->app->scoped(SpecService::class);
        $this->app->scoped(PlanService::class);
        $this->app->scoped(MockupAssetResolver::class);
        $this->app->scoped(MockupHtmlProcessor::class);
        $this->app->scoped(MockupCssProcessor::class);
        $this->app->scoped(MockupService::class);
        $this->app->scoped(MockupPackageService::class);
        $this->app->scoped(DashboardService::class);
        $this->app->scoped(DashboardExportService::class);
        $this->app->scoped(ApiService::class);
        $this->app->scoped(ApiAuditService::class);
        $this->app->scoped(DashboardAuthService::class);
        $this->app->scoped(AccessPolicy::class);
        $this->app->scoped(AuthAuditService::class);
        $this->app->scoped(DashboardSession::class);
        $this->app->scoped(MetricsService::class);
        $this->app->scoped(OpenApiService::class);
        $this->app->scoped(ValidationService::class);
        $this->app->scoped(TrackerManager::class);
        $this->app->scoped(TrackerLinkStore::class);
        $this->app->scoped(TrackerService::class);
        $this->app->scoped(ReleaseService::class);
        $this->app->scoped(ReleaseFlowService::class);
        $this->app->scoped(CustomSkillService::class);
        $this->app->scoped(FileManagerService::class);
        $this->app->scoped(LogViewerService::class);
        $this->app->scoped(LaravelViewerService::class);
        // These two listen for the life of the process, and remember nothing of a request.
        $this->app->singleton(MailRecorder::class);
        $this->app->singleton(DumpRecorder::class);
        $this->app->scoped(EconomicsMarketService::class);
        $this->app->scoped(EconomicsQuoteWriter::class);
        $this->app->scoped(EconomicsService::class);
        $this->app->scoped(ForecastService::class);
        $this->app->scoped(SprintService::class);
        $this->app->scoped(BoardViewService::class);
        $this->app->scoped(VersionService::class);
        $this->app->scoped(RoadmapService::class);
        // The agent chat. The runner is made anew each time: it holds the
        // state of the conversation it drives.
        $this->app->scoped(AgentEnvironment::class);
        $this->app->scoped(AgentSettings::class);
        $this->app->scoped(AgentCli::class);
        $this->app->scoped(AgentStore::class);
        $this->app->scoped(AgentDrivers::class);
        $this->app->scoped(AgentSkills::class);
        $this->app->scoped(AgentLauncher::class);
        $this->app->scoped(AgentLogin::class);
        $this->app->scoped(AgentService::class);
        $this->app->scoped(DatabaseAnonymizer::class);
    }

    public function boot(): void
    {
        // The nightly self-update, when this machine turned it on.
        $this->callAfterResolving(Schedule::class, function (Schedule $schedule): void {
            $this->app->make(SelfUpdateService::class)->schedule($schedule);
        });

        // Commands and publishing stay available even when larapilot is
        // disabled, so larapilot:doctor can diagnose a disabled install.
        if ($this->app->runningInConsole()) {
            $this->commands([
                InstallCommand::class,
                UpdateCommand::class,
                SelfUpdateCommand::class,
                SearchCommand::class,
                DoctorCommand::class,
                DiagnosticsCommand::class,
                LogsCommand::class,
                FrontendSetCommand::class,
                FrontendScanCommand::class,
                FrontendRulesCommand::class,
                FrontendBriefCommand::class,
                BackstageExportCommand::class,
                ConfigShowCommand::class,
                ContextCommand::class,
                SettingsSetCommand::class,
                DashboardUserCommand::class,
                ApiTokenCommand::class,
                HookListCommand::class,
                HookRunCommand::class,
                NotifyCommand::class,
                GithubStatusCommand::class,
                GitlabStatusCommand::class,
                BitbucketStatusCommand::class,
                AzureDevopsStatusCommand::class,
                AikidoStatusCommand::class,
                SecurityStatusCommand::class,
                SecurityIssuesCommand::class,
                SecurityPlanCommand::class,
                SecurityLinkCommand::class,
                SecurityScanCommand::class,
                SecurityReposCommand::class,
                SecurityPushCommand::class,
                SecurityRegisterCommand::class,
                AikidoIssuesCommand::class,
                AikidoPlanCommand::class,
                AikidoLinkCommand::class,
                AikidoScanCommand::class,
                AikidoPushCommand::class,
                AikidoReposCommand::class,
                AikidoRegisterCommand::class,
                CheckpointScanCommand::class,
                SbomCommand::class,
                VendorAuditCommand::class,
                VendorLinkCommand::class,
                StackCommand::class,
                McpListCommand::class,
                McpAddCommand::class,
                McpRemoveCommand::class,
                UpgradeCheckCommand::class,
                ErrorsStatusCommand::class,
                ErrorsListCommand::class,
                ErrorsPlanCommand::class,
                ErrorsLinkCommand::class,
                ErrorsResolveCommand::class,
                PrdWriteCommand::class,
                ValidatePrdCommand::class,
                PrdImpactCommand::class,
                PrdShowCommand::class,
                SpecListCommand::class,
                SpecAddCommand::class,
                SpecShowCommand::class,
                SpecSprintCommand::class,
                SpecAnswerCommand::class,
                VerifyCommand::class,
                NextCommand::class,
                ClaudeSetupCommand::class,
                SpecNextCommand::class,
                SpecPlanCommand::class,
                SpecStartCommand::class,
                SpecBranchCommand::class,
                SpecReviewCommand::class,
                SpecRequestChangesCommand::class,
                TaskDoneCommand::class,
                TraceCodeCommand::class,
                MetricsCommand::class,
                MockupChooseStyleCommand::class,
                UsageLogCommand::class,
                UsageReportCommand::class,
                ScheduleSetCommand::class,
                ScheduleShowCommand::class,
                ScheduleApplyCommand::class,
                ChoicesSetCommand::class,
                DecisionLogCommand::class,
                DecisionCheckCommand::class,
                CodeHistoryLogCommand::class,
                CodeHistoryShowCommand::class,
                ReleaseListCommand::class,
                ReleaseShowCommand::class,
                ReleaseNotesCommand::class,
                ReleaseAddCommand::class,
                ReleaseSetCommand::class,
                ReleaseImportCommand::class,
                ReleaseCutCommand::class,
                ReleaseFeatureCommand::class,
                ReleaseSyncCommand::class,
                ReleaseShipCommand::class,
                RoadmapShowCommand::class,
                RoadmapSetCommand::class,
                CustomSkillListCommand::class,
                CustomSkillAddCommand::class,
                EconomicsMarketWriteCommand::class,
                EconomicsQuoteWriteCommand::class,
                EconomicsSetCommand::class,
                EconomicsShowCommand::class,
                QualityCommand::class,
                ValidateSpecCommand::class,
                ValidatePlanCommand::class,
                SpecApproveCommand::class,
                SpecDeleteCommand::class,
                TrackerStatusCommand::class,
                TrackerPushCommand::class,
                TrackerPullCommand::class,
                AgentRunCommand::class,
                AgentLoginCommand::class,
            ]);

            $this->publishes([
                __DIR__.'/../config/larapilot.php' => config_path('larapilot.php'),
            ], 'larapilot-config');
        }

        if (! config('larapilot.enabled', true)) {
            return;
        }

        Mcp::local('larapilot', LarapilotServer::class);

        $this->loadViewsFrom(__DIR__.'/../resources/views', 'larapilot');

        $this->registerApiRateLimiter();
        $this->registerLaravelRecorders();

        MockupRouteRegistrar::register();
        MockupAssetsRouteRegistrar::register();
        DashboardRouteRegistrar::register();
        ApiRouteRegistrar::register();
    }

    /**
     * What the Laravel page of the dashboard reads back: the mail the
     * application sends and what `dump()` and `dd()` print. Both are put
     * in place here and decide whether to keep anything when the moment
     * comes — on a developer's own machine, unless the config says
     * otherwise — so a request that sends and dumps nothing pays nothing.
     */
    protected function registerLaravelRecorders(): void
    {
        if ($this->app->environment('production')) {
            return;
        }

        $this->app['events']->listen(MessageSent::class, [MailRecorder::class, 'handle']);

        DumpRecorder::install();
    }

    /**
     * Per-IP rate limit for `/larapilot/api/*`, resolved from
     * `larapilot.api.rate_limit` ("max,minutes") at request time. An empty
     * value or a non-positive max means no limit.
     */
    protected function registerApiRateLimiter(): void
    {
        RateLimiter::for('larapilot-api', function (Request $request): Limit {
            $spec = trim((string) config('larapilot.api.rate_limit', '120,1'));

            if ($spec === '') {
                return Limit::none();
            }

            [$max, $minutes] = array_pad(explode(',', $spec, 2), 2, '1');
            $max = (int) trim($max);

            if ($max <= 0) {
                return Limit::none();
            }

            return Limit::perMinutes(max(1, (int) trim($minutes)), $max)
                ->by((string) $request->ip());
        });
    }
}
