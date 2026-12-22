<?php

declare(strict_types=1);

namespace Larapilot\Http;

use Illuminate\Support\Facades\Route;
use Larapilot\Http\Controllers\AccountController;
use Larapilot\Http\Controllers\AgentController;
use Larapilot\Http\Controllers\AnonymizationController;
use Larapilot\Http\Controllers\ApiTokenController;
use Larapilot\Http\Controllers\AuthController;
use Larapilot\Http\Controllers\DashboardController;
use Larapilot\Http\Controllers\DatabaseViewerController;
use Larapilot\Http\Controllers\FileManagerController;
use Larapilot\Http\Controllers\ForecastController;
use Larapilot\Http\Controllers\LaravelViewerController;
use Larapilot\Http\Controllers\LogViewerController;
use Larapilot\Http\Controllers\McpController;
use Larapilot\Http\Controllers\PasskeyController;
use Larapilot\Http\Controllers\RoadmapController;
use Larapilot\Http\Controllers\SearchController;
use Larapilot\Http\Controllers\StackController;
use Larapilot\Http\Controllers\UpdatesController;
use Larapilot\Http\Controllers\UsersController;
use Larapilot\Http\Controllers\VersionsController;
use Larapilot\Http\Middleware\AddLarapilotSecurityHeaders;
use Larapilot\Http\Middleware\EnsureDashboardAuthorized;
use Larapilot\Services\ConfigService;

class DashboardRouteRegistrar
{
    public static function register(): void
    {
        $prefix = trim((string) config('larapilot.dashboard_route.prefix', 'larapilot'), '/');
        $base = (array) config('larapilot.dashboard_route.middleware', ['web']);

        // The public roadmap is a token URL, not the dashboard: it answers
        // wherever the application runs, including production, as long as
        // the setting is on and the token matches.
        Route::middleware([...$base, AddLarapilotSecurityHeaders::class])
            ->prefix($prefix)
            ->group(function (): void {
                Route::get('/roadmap/p/{token}', [RoadmapController::class, 'public'])
                    ->where('token', '[A-Za-z0-9]{20,80}')
                    ->middleware('throttle:60,1')
                    ->name('larapilot.roadmap.public');
            });

        if (! app(ConfigService::class)->dashboardBrowsable()) {
            return;
        }

        $middleware = [
            ...$base,
            AddLarapilotSecurityHeaders::class,
            EnsureDashboardAuthorized::class,
        ];

        // The design viewer frames the presentation index, so that route runs
        // with same-origin framing allowed instead of the dashboard's DENY.
        $embedded = [
            ...$base,
            AddLarapilotSecurityHeaders::class.':embed',
            EnsureDashboardAuthorized::class,
        ];

        // The door: reached before any sign-in, so it runs without the gate.
        // The sign-in itself and every other write are POSTs with the CSRF
        // token of the `web` group; the limits on wrong passwords and codes
        // are kept per address and per name by the session service.
        Route::middleware([...$base, AddLarapilotSecurityHeaders::class])
            ->prefix($prefix)
            ->group(function (): void {
                Route::get('/login', [AuthController::class, 'showLogin'])
                    ->name('larapilot.auth.login');

                Route::post('/login', [AuthController::class, 'login'])
                    ->name('larapilot.auth.login.attempt');

                Route::get('/two-factor', [AuthController::class, 'showTwoFactor'])
                    ->name('larapilot.auth.two-factor');

                Route::post('/two-factor', [AuthController::class, 'twoFactor'])
                    ->name('larapilot.auth.two-factor.verify');

                Route::get('/two-factor/setup', [AuthController::class, 'showSetup'])
                    ->name('larapilot.auth.two-factor.setup');

                Route::post('/two-factor/setup', [AuthController::class, 'setup'])
                    ->name('larapilot.auth.two-factor.setup.confirm');

                Route::post('/logout', [AuthController::class, 'logout'])
                    ->name('larapilot.auth.logout');

                // A passkey: the options of the ceremony, then what the browser signed.
                Route::post('/passkeys/options', [PasskeyController::class, 'loginOptions'])
                    ->middleware('throttle:30,1')
                    ->name('larapilot.auth.passkey.options');

                Route::post('/passkeys/login', [PasskeyController::class, 'login'])
                    ->middleware('throttle:30,1')
                    ->name('larapilot.auth.passkey.login');
            });

        Route::middleware($middleware)
            ->prefix($prefix)
            ->group(function (): void {
                Route::get('/', [DashboardController::class, 'index'])
                    ->name('larapilot.dashboard.index');

                self::registerAccess();

                Route::get('/board.md', [DashboardController::class, 'boardDownload'])
                    ->name('larapilot.dashboard.board.download');

                Route::get('/epics.md', [DashboardController::class, 'epicsDownload'])
                    ->name('larapilot.dashboard.board.epics');

                Route::get('/prd', [DashboardController::class, 'prd'])
                    ->name('larapilot.dashboard.prd');

                Route::get('/prd/prd.md', [DashboardController::class, 'prdDownload'])
                    ->name('larapilot.dashboard.prd.download');

                Route::get('/prd/functional-summary.md', [DashboardController::class, 'functionalSummary'])
                    ->name('larapilot.dashboard.prd.summary');

                Route::get('/settings', [DashboardController::class, 'settings'])
                    ->name('larapilot.dashboard.settings');

                Route::get('/inception', [DashboardController::class, 'inception'])
                    ->name('larapilot.dashboard.inception');

                Route::get('/docs', [DashboardController::class, 'docs'])
                    ->name('larapilot.dashboard.docs');

                Route::get('/skills', [DashboardController::class, 'skills'])
                    ->name('larapilot.dashboard.skills');

                Route::get('/skills/guidelines/{id}', [DashboardController::class, 'guideline'])
                    ->where('id', '[a-z0-9][a-z0-9-]*')
                    ->name('larapilot.dashboard.skills.guideline');

                Route::get('/skills/{name}', [DashboardController::class, 'skill'])
                    ->where('name', '[A-Za-z0-9][A-Za-z0-9._-]*')
                    ->name('larapilot.dashboard.skill');

                Route::get('/skills/{name}/SKILL.md', [DashboardController::class, 'skillDownload'])
                    ->where('name', '[A-Za-z0-9][A-Za-z0-9._-]*')
                    ->name('larapilot.dashboard.skill.download');

                Route::get('/git', [DashboardController::class, 'git'])
                    ->name('larapilot.dashboard.git');

                Route::get('/mcp-servers', [McpController::class, 'index'])
                    ->name('larapilot.dashboard.mcp');

                Route::post('/mcp-servers', [McpController::class, 'store'])
                    ->name('larapilot.dashboard.mcp.store');

                Route::post('/mcp-servers/{server}/delete', [McpController::class, 'destroy'])
                    ->where('server', '[A-Za-z0-9][A-Za-z0-9_.-]*')
                    ->name('larapilot.dashboard.mcp.delete');

                Route::post('/mcp-servers/{server}/check', [McpController::class, 'check'])
                    ->where('server', '[A-Za-z0-9][A-Za-z0-9_.-]*')
                    ->middleware('throttle:20,1')
                    ->name('larapilot.dashboard.mcp.check');

                Route::get('/plan', [DashboardController::class, 'plan'])
                    ->name('larapilot.dashboard.plan');

                Route::get('/plan/plan.md', [DashboardController::class, 'planDownload'])
                    ->name('larapilot.dashboard.plan.download');

                Route::get('/roadmap', [RoadmapController::class, 'index'])
                    ->name('larapilot.dashboard.roadmap');

                Route::post('/roadmap/regenerate', [RoadmapController::class, 'regenerate'])
                    ->name('larapilot.dashboard.roadmap.regenerate');

                Route::get('/versions', [VersionsController::class, 'index'])
                    ->name('larapilot.dashboard.versions');

                Route::get('/versions/{version}', [VersionsController::class, 'show'])
                    ->where('version', 'v?\d+\.\d+\.\d+(?:-[0-9A-Za-z.-]+)?')
                    ->name('larapilot.dashboard.versions.show');

                Route::get('/versions/{version}/notes', [VersionsController::class, 'notes'])
                    ->where('version', 'v?\d+\.\d+\.\d+(?:-[0-9A-Za-z.-]+)?')
                    ->name('larapilot.dashboard.versions.notes');

                Route::get('/forecast', [ForecastController::class, 'index'])
                    ->name('larapilot.dashboard.forecast');

                Route::get('/forecast/report.md', [ForecastController::class, 'report'])
                    ->name('larapilot.dashboard.forecast.report');

                Route::get('/usage', [DashboardController::class, 'usage'])
                    ->name('larapilot.dashboard.usage');

                Route::get('/usage/report.md', [DashboardController::class, 'usageReport'])
                    ->name('larapilot.dashboard.usage.report');

                Route::get('/economics', [DashboardController::class, 'economics'])
                    ->name('larapilot.dashboard.economics');

                Route::get('/economics/panel', [DashboardController::class, 'economicsPanel'])
                    ->name('larapilot.dashboard.economics.panel');

                Route::get('/economics/quote.md', [DashboardController::class, 'economicsQuote'])
                    ->name('larapilot.dashboard.economics.quote');

                Route::get('/economics/report.md', [DashboardController::class, 'economicsReport'])
                    ->name('larapilot.dashboard.economics.report');

                Route::get('/security', [DashboardController::class, 'security'])
                    ->name('larapilot.dashboard.security');

                Route::get('/security/report.md', [DashboardController::class, 'securityReport'])
                    ->name('larapilot.dashboard.security.report');
                // The address the report had when Aikido was the only scanner.
                Route::get('/security/aikido.md', [DashboardController::class, 'securityReport'])
                    ->name('larapilot.dashboard.security.report.legacy');

                Route::get('/security/register.md', [DashboardController::class, 'securityRegister'])
                    ->name('larapilot.dashboard.security.register');

                Route::post('/security/repository', [DashboardController::class, 'chooseSecurityRepository'])
                    ->name('larapilot.dashboard.security.repository');

                Route::get('/security/checkpoint', [StackController::class, 'checkpoint'])
                    ->name('larapilot.dashboard.security.checkpoint');

                Route::post('/security/checkpoint/scan', [StackController::class, 'runCheckpoint'])
                    ->name('larapilot.dashboard.security.checkpoint.scan');

                Route::get('/security/checkpoint.md', [StackController::class, 'checkpointReport'])
                    ->name('larapilot.dashboard.security.checkpoint.report');

                Route::get('/sbom', [StackController::class, 'sbom'])
                    ->name('larapilot.dashboard.sbom');

                Route::get('/sbom/sbom.md', [StackController::class, 'sbomMarkdown'])
                    ->name('larapilot.dashboard.sbom.download');

                Route::get('/sbom/sbom.cdx.json', [StackController::class, 'sbomCyclonedx'])
                    ->name('larapilot.dashboard.sbom.cyclonedx');

                Route::get('/sbom/vendor-audit.md', [StackController::class, 'vendorAuditReport'])
                    ->name('larapilot.dashboard.sbom.report');

                Route::post('/sbom/audit', [StackController::class, 'runVendorAudit'])
                    ->name('larapilot.dashboard.sbom.audit');

                Route::get('/about', [StackController::class, 'about'])
                    ->name('larapilot.dashboard.about');

                Route::get('/search', [SearchController::class, 'index'])
                    ->name('larapilot.dashboard.search');

                Route::get('/search.json', [SearchController::class, 'json'])
                    ->middleware('throttle:240,1')
                    ->name('larapilot.dashboard.search.json');

                Route::get('/documents/{path}', [SearchController::class, 'document'])
                    ->where('path', '(?:docs|research)/.+')
                    ->name('larapilot.dashboard.document');

                Route::get('/updates', [UpdatesController::class, 'index'])
                    ->name('larapilot.dashboard.updates');

                Route::get('/updates/log', [UpdatesController::class, 'log'])
                    ->name('larapilot.dashboard.updates.log');

                Route::post('/updates/check', [UpdatesController::class, 'check'])
                    ->middleware('throttle:12,1')
                    ->name('larapilot.dashboard.updates.check');

                Route::post('/updates/start', [UpdatesController::class, 'start'])
                    ->middleware('throttle:6,1')
                    ->name('larapilot.dashboard.updates.start');

                Route::post('/updates/auto', [UpdatesController::class, 'automatic'])
                    ->name('larapilot.dashboard.updates.auto');

                Route::get('/errors', [DashboardController::class, 'errors'])
                    ->name('larapilot.dashboard.errors');

                Route::get('/errors/errors.md', [DashboardController::class, 'errorsReport'])
                    ->name('larapilot.dashboard.errors.report');
                // The address the report had when Boogle was the only tracker.
                Route::get('/errors/boogle.md', [DashboardController::class, 'errorsReport'])
                    ->name('larapilot.dashboard.errors.report.legacy');

                Route::get('/design', [DashboardController::class, 'design'])
                    ->name('larapilot.dashboard.design');

                Route::get('/design/package.zip', [DashboardController::class, 'designPackage'])
                    ->name('larapilot.dashboard.design.package');

                Route::post('/design/mockups/{code}/style', [DashboardController::class, 'chooseMockupStyle'])
                    ->where('code', '[A-Za-z0-9][A-Za-z0-9._-]*')
                    ->name('larapilot.dashboard.design.style');

                Route::get('/specs/{code}', [DashboardController::class, 'spec'])
                    ->where('code', '[A-Za-z0-9][A-Za-z0-9._-]*')
                    ->name('larapilot.dashboard.spec');

                Route::get('/specs/{code}/spec.md', [DashboardController::class, 'specDownload'])
                    ->where('code', '[A-Za-z0-9][A-Za-z0-9._-]*')
                    ->name('larapilot.dashboard.spec.download');

                self::registerFileManager();
                self::registerAgent();

                Route::get('/database', [DatabaseViewerController::class, 'index'])
                    ->name('larapilot.dashboard.database');

                // No extension in these addresses: a web server may keep
                // `.sql` and `.zip` for itself, as it does `.log`.
                Route::get('/database-export/sql', [DatabaseViewerController::class, 'dump'])
                    ->name('larapilot.dashboard.database.dump');
                // The address the dump had before.
                Route::get('/database.sql', [DatabaseViewerController::class, 'dump'])
                    ->name('larapilot.dashboard.database.dump.legacy');

                Route::get('/database-export/migrations', [DatabaseViewerController::class, 'migrations'])
                    ->name('larapilot.dashboard.database.migrations');

                Route::get('/database-export/seeders', [DatabaseViewerController::class, 'seeders'])
                    ->name('larapilot.dashboard.database.seeders');

                Route::get('/database-diagram.pdf', [DatabaseViewerController::class, 'diagram'])
                    ->name('larapilot.dashboard.database.diagram');

                // A table is found by name in what the connection lists, so
                // any name it holds is allowed here and nothing else is read.
                Route::get('/database/{table}', [DatabaseViewerController::class, 'table'])
                    ->where('table', '.+')
                    ->name('larapilot.dashboard.database.table');

                Route::get('/logs', [LogViewerController::class, 'index'])
                    ->name('larapilot.dashboard.logs');

                // A log is found by name — without its `.log`, which some web
                // servers keep for themselves — in what the folder lists, so
                // any name it holds is allowed here and nothing else is opened.
                Route::get('/logs/{file}', [LogViewerController::class, 'show'])
                    ->where('file', '.+')
                    ->name('larapilot.dashboard.logs.file');

                Route::get('/laravel', [LaravelViewerController::class, 'index'])
                    ->name('larapilot.dashboard.laravel');

                Route::get('/laravel/schedule', [LaravelViewerController::class, 'schedule'])
                    ->name('larapilot.dashboard.laravel.schedule');

                Route::get('/laravel/queue', [LaravelViewerController::class, 'queue'])
                    ->name('larapilot.dashboard.laravel.queue');

                Route::get('/laravel/mail', [LaravelViewerController::class, 'mail'])
                    ->name('larapilot.dashboard.laravel.mail');

                Route::post('/laravel/mail/clear', [LaravelViewerController::class, 'clearMail'])
                    ->name('larapilot.dashboard.laravel.mail.clear');

                // A mail is found by id in what the folder lists; an id is
                // digits and hex, so it is never read as a path.
                Route::get('/laravel/mail/{id}', [LaravelViewerController::class, 'message'])
                    ->where('id', '[0-9a-f]{26}')
                    ->name('larapilot.dashboard.laravel.mail.message');

                Route::get('/laravel/dumps', [LaravelViewerController::class, 'dumps'])
                    ->name('larapilot.dashboard.laravel.dumps');

                Route::post('/laravel/dumps/clear', [LaravelViewerController::class, 'clearDumps'])
                    ->name('larapilot.dashboard.laravel.dumps.clear');
            });

        Route::middleware($embedded)
            ->prefix($prefix)
            ->group(function (): void {
                Route::get('/design/presentation', [DashboardController::class, 'designPresentation'])
                    ->name('larapilot.dashboard.design.presentation');
            });
    }

    /**
     * One's own account, the users, the API token, and the anonymization
     * map. The account is every signed-in user's; the rest are the admins'
     * (`AccessPolicy`). A username in an address is whatever the file
     * holds: it is looked up there, never read as a path.
     */
    protected static function registerAccess(): void
    {
        Route::get('/account', [AccountController::class, 'show'])
            ->name('larapilot.dashboard.account');

        Route::post('/account/password', [AccountController::class, 'password'])
            ->name('larapilot.dashboard.account.password');

        Route::get('/account/two-factor', [AccountController::class, 'twoFactor'])
            ->name('larapilot.dashboard.account.two-factor');

        Route::post('/account/two-factor', [AccountController::class, 'enableTwoFactor'])
            ->name('larapilot.dashboard.account.two-factor.enable');

        Route::post('/account/two-factor/disable', [AccountController::class, 'disableTwoFactor'])
            ->name('larapilot.dashboard.account.two-factor.disable');

        Route::post('/account/passkeys/options', [PasskeyController::class, 'registerOptions'])
            ->middleware('throttle:30,1')
            ->name('larapilot.dashboard.account.passkeys.options');

        Route::post('/account/passkeys', [PasskeyController::class, 'register'])
            ->middleware('throttle:30,1')
            ->name('larapilot.dashboard.account.passkeys');

        Route::post('/account/passkeys/{passkey}/rename', [PasskeyController::class, 'rename'])
            ->where('passkey', '[A-Za-z0-9_-]+')
            ->name('larapilot.dashboard.account.passkeys.rename');

        Route::post('/account/passkeys/{passkey}/delete', [PasskeyController::class, 'destroy'])
            ->where('passkey', '[A-Za-z0-9_-]+')
            ->name('larapilot.dashboard.account.passkeys.delete');

        Route::get('/users', [UsersController::class, 'index'])
            ->name('larapilot.dashboard.users');

        Route::post('/users', [UsersController::class, 'store'])
            ->name('larapilot.dashboard.users.store');

        Route::post('/users/{user}/role', [UsersController::class, 'role'])
            ->where('user', '[^/]+')
            ->name('larapilot.dashboard.users.role');

        Route::post('/users/{user}/password', [UsersController::class, 'password'])
            ->where('user', '[^/]+')
            ->name('larapilot.dashboard.users.password');

        Route::post('/users/{user}/rename', [UsersController::class, 'rename'])
            ->where('user', '[^/]+')
            ->name('larapilot.dashboard.users.rename');

        Route::post('/users/{user}/two-factor/reset', [UsersController::class, 'resetTwoFactor'])
            ->where('user', '[^/]+')
            ->name('larapilot.dashboard.users.two-factor.reset');

        Route::post('/users/{user}/passkeys/reset', [UsersController::class, 'resetPasskeys'])
            ->where('user', '[^/]+')
            ->name('larapilot.dashboard.users.passkeys.reset');

        Route::post('/users/{user}/delete', [UsersController::class, 'destroy'])
            ->where('user', '[^/]+')
            ->name('larapilot.dashboard.users.delete');

        Route::get('/api-token', [ApiTokenController::class, 'index'])
            ->name('larapilot.dashboard.api-token');

        Route::post('/api-token', [ApiTokenController::class, 'issue'])
            ->name('larapilot.dashboard.api-token.issue');

        Route::post('/api-token/revoke', [ApiTokenController::class, 'revoke'])
            ->name('larapilot.dashboard.api-token.revoke');

        Route::get('/anonymization', [AnonymizationController::class, 'index'])
            ->name('larapilot.dashboard.anonymization');

        Route::post('/anonymization', [AnonymizationController::class, 'update'])
            ->name('larapilot.dashboard.anonymization.update');

        Route::post('/anonymization/locale', [AnonymizationController::class, 'locale'])
            ->name('larapilot.dashboard.anonymization.locale');
    }

    /**
     * The agent chat: the page, the agents of this machine, and the
     * conversations. The page reads what the agent wrote a moment at a
     * time, so nothing here is throttled but what starts a command line. A
     * conversation is sixteen hex digits, never read as a path. Admins
     * only, and never in production (`AgentController::guard`).
     */
    protected static function registerAgent(): void
    {
        $conversation = '[a-f0-9]{16}';

        Route::get('/agent', [AgentController::class, 'index'])
            ->name('larapilot.dashboard.agent');

        Route::get('/agent/status', [AgentController::class, 'status'])
            ->middleware('throttle:30,1')
            ->name('larapilot.dashboard.agent.status');

        Route::post('/agent/accounts/{agent}', [AgentController::class, 'account'])
            ->where('agent', '[a-z]+')
            ->middleware('throttle:30,1')
            ->name('larapilot.dashboard.agent.account');

        // The sign-in of a command line, on the page: started, read a moment
        // at a time, typed into, stopped. Only its start is throttled.
        Route::post('/agent/accounts/{agent}/login', [AgentController::class, 'login'])
            ->where('agent', '[a-z]+')
            ->middleware('throttle:12,1')
            ->name('larapilot.dashboard.agent.login');

        Route::get('/agent/accounts/{agent}/login', [AgentController::class, 'loginState'])
            ->where('agent', '[a-z]+')
            ->name('larapilot.dashboard.agent.login.state');

        Route::post('/agent/accounts/{agent}/login/input', [AgentController::class, 'loginInput'])
            ->where('agent', '[a-z]+')
            ->name('larapilot.dashboard.agent.login.input');

        Route::post('/agent/accounts/{agent}/login/stop', [AgentController::class, 'loginStop'])
            ->where('agent', '[a-z]+')
            ->name('larapilot.dashboard.agent.login.stop');

        Route::get('/agent/conversations', [AgentController::class, 'conversations'])
            ->name('larapilot.dashboard.agent.conversations');

        Route::post('/agent/conversations', [AgentController::class, 'create'])
            ->middleware('throttle:60,1')
            ->name('larapilot.dashboard.agent.create');

        Route::get('/agent/conversations/{conversation}/events', [AgentController::class, 'events'])
            ->where('conversation', $conversation)
            ->name('larapilot.dashboard.agent.events');

        Route::post('/agent/conversations/{conversation}/send', [AgentController::class, 'send'])
            ->where('conversation', $conversation)
            ->middleware('throttle:60,1')
            ->name('larapilot.dashboard.agent.send');

        Route::post('/agent/conversations/{conversation}/answer', [AgentController::class, 'answer'])
            ->where('conversation', $conversation)
            ->name('larapilot.dashboard.agent.answer');

        Route::post('/agent/conversations/{conversation}/interrupt', [AgentController::class, 'interrupt'])
            ->where('conversation', $conversation)
            ->name('larapilot.dashboard.agent.interrupt');

        Route::post('/agent/conversations/{conversation}/task/stop', [AgentController::class, 'stopTask'])
            ->where('conversation', $conversation)
            ->name('larapilot.dashboard.agent.task.stop');

        Route::post('/agent/conversations/{conversation}/rewind', [AgentController::class, 'rewind'])
            ->where('conversation', $conversation)
            ->middleware('throttle:30,1')
            ->name('larapilot.dashboard.agent.rewind');

        Route::get('/agent/conversations/{conversation}/export', [AgentController::class, 'export'])
            ->where('conversation', $conversation)
            ->name('larapilot.dashboard.agent.export');

        Route::get('/agent/conversations/{conversation}/files/{name}', [AgentController::class, 'file'])
            ->where(['conversation' => $conversation, 'name' => '[a-f0-9]{12}-[A-Za-z0-9][A-Za-z0-9._-]*'])
            ->name('larapilot.dashboard.agent.file');

        Route::post('/agent/uploads', [AgentController::class, 'upload'])
            ->middleware('throttle:60,1')
            ->name('larapilot.dashboard.agent.upload');

        Route::get('/agent/files', [AgentController::class, 'search'])
            ->name('larapilot.dashboard.agent.files');

        Route::post('/agent/conversations/{conversation}/configure', [AgentController::class, 'configure'])
            ->where('conversation', $conversation)
            ->name('larapilot.dashboard.agent.configure');

        Route::post('/agent/conversations/{conversation}/delete', [AgentController::class, 'destroy'])
            ->where('conversation', $conversation)
            ->name('larapilot.dashboard.agent.delete');
    }

    /**
     * The material folders under `.larapilot/`, and the project itself.
     * Only the known roots match, so `raw` and the action names can never
     * be read as a folder. The project is read only: the routes that write
     * do not know it.
     */
    protected static function registerFileManager(): void
    {
        $roots = 'brand|client-materials|design-systems|legacy|skills';
        $readable = $roots.'|project';

        Route::get('/files', [FileManagerController::class, 'index'])
            ->name('larapilot.dashboard.files');

        Route::get('/files/zip/{root}/{path?}', [FileManagerController::class, 'zip'])
            ->where('root', $readable)
            ->where('path', '.*')
            ->name('larapilot.dashboard.files.zip');

        Route::get('/files/raw/{root}/{path}', [FileManagerController::class, 'raw'])
            ->where('root', $readable)
            ->where('path', '.*')
            ->name('larapilot.dashboard.files.raw');

        Route::post('/files/{root}/upload', [FileManagerController::class, 'upload'])
            ->where('root', $roots)
            ->name('larapilot.dashboard.files.upload');

        Route::post('/files/{root}/folder', [FileManagerController::class, 'folder'])
            ->where('root', $roots)
            ->name('larapilot.dashboard.files.folder');

        Route::post('/files/{root}/rename', [FileManagerController::class, 'rename'])
            ->where('root', $roots)
            ->name('larapilot.dashboard.files.rename');

        Route::post('/files/{root}/delete', [FileManagerController::class, 'destroy'])
            ->where('root', $roots)
            ->name('larapilot.dashboard.files.delete');

        Route::get('/files/{root}/{path?}', [FileManagerController::class, 'browse'])
            ->where('root', $readable)
            ->where('path', '.*')
            ->name('larapilot.dashboard.files.browse');
    }
}
