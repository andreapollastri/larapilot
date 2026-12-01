<?php

declare(strict_types=1);

namespace Larapilot\Http;

use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Support\Facades\Route;
use Larapilot\Http\Controllers\ApiController;
use Larapilot\Http\Middleware\AddLarapilotSecurityHeaders;
use Larapilot\Http\Middleware\AuditLarapilotApiWrites;
use Larapilot\Http\Middleware\EnsureApiAuthorized;
use Larapilot\Mcp\LarapilotServer;
use Larapilot\Services\ConfigService;
use Laravel\Mcp\Facades\Mcp;

class ApiRouteRegistrar
{
    public static function register(): void
    {
        if (! app(ConfigService::class)->dashboardBrowsable()) {
            return;
        }

        $prefix = trim((string) config('larapilot.dashboard_route.prefix', 'larapilot'), '/');
        $middleware = config('larapilot.dashboard_route.middleware', ['web']);

        Route::middleware([
            ...(array) $middleware,
            AddLarapilotSecurityHeaders::class.':api',
            'throttle:larapilot-api',
            EnsureApiAuthorized::class,
            AuditLarapilotApiWrites::class,
        ])
            ->withoutMiddleware(self::csrfMiddleware())
            ->prefix($prefix.'/api')
            ->group(function (): void {
                Route::get('/board', [ApiController::class, 'board'])
                    ->name('larapilot.api.board');

                Route::get('/specs', [ApiController::class, 'specs'])
                    ->name('larapilot.api.specs.index');

                Route::get('/specs/{code}', [ApiController::class, 'spec'])
                    ->where('code', '[A-Za-z0-9][A-Za-z0-9._-]*')
                    ->name('larapilot.api.specs.show');

                Route::post('/specs/{code}/comments', [ApiController::class, 'storeComment'])
                    ->where('code', '[A-Za-z0-9][A-Za-z0-9._-]*')
                    ->name('larapilot.api.specs.comments.store');

                Route::get('/versions', [ApiController::class, 'versions'])
                    ->name('larapilot.api.versions.index');

                Route::get('/versions/{version}', [ApiController::class, 'version'])
                    ->where('version', 'v?\d+\.\d+\.\d+(?:-[0-9A-Za-z.-]+)?')
                    ->name('larapilot.api.versions.show');

                Route::get('/prd', [ApiController::class, 'prd'])
                    ->name('larapilot.api.prd');

                Route::get('/metrics', [ApiController::class, 'metricsSnapshot'])
                    ->name('larapilot.api.metrics');

                Route::get('/economics', [ApiController::class, 'economics'])
                    ->name('larapilot.api.economics');

                Route::get('/diagnostics', [ApiController::class, 'diagnostics'])
                    ->name('larapilot.api.diagnostics');

                Route::get('/backstage', [ApiController::class, 'backstage'])
                    ->name('larapilot.api.backstage');

                Route::get('/backstage/catalog-info.yaml', [ApiController::class, 'backstageCatalog'])
                    ->name('larapilot.api.backstage.catalog');

                Route::get('/openapi.json', [ApiController::class, 'openapi'])
                    ->name('larapilot.api.openapi');

                Route::get('/docs', [ApiController::class, 'docs'])
                    ->name('larapilot.api.docs');
            });

        self::registerMcp($prefix);
    }

    /**
     * Larapilot's MCP server over Streamable HTTP, at `/larapilot/mcp`: the
     * same tools as `php artisan mcp:start larapilot`, for agents that are not
     * on this machine. It stands behind the door of the API — its token
     * outside a developer's machine — and its throttle, with no CSRF: the
     * clients are agents, not pages, and the door turns away a request a
     * page of another site could send.
     */
    public static function registerMcp(string $prefix): void
    {
        if (! filter_var(config('larapilot.mcp.http', true), FILTER_VALIDATE_BOOL)) {
            return;
        }

        Mcp::web($prefix.'/mcp', LarapilotServer::class)
            ->middleware([
                ...(array) config('larapilot.dashboard_route.middleware', ['web']),
                AddLarapilotSecurityHeaders::class.':api',
                'throttle:larapilot-api',
                EnsureApiAuthorized::class,
            ])
            ->withoutMiddleware(self::csrfMiddleware())
            ->name('larapilot.api.mcp');
    }

    /**
     * CSRF middleware classes to exempt (token/env auth replaces CSRF here).
     * Newer framework versions register PreventRequestForgery in the web
     * group; ValidateCsrfToken covers Laravel 11, and VerifyCsrfToken covers
     * Laravel 10. Route exclusion matches exact classes (and their
     * subclasses), so every variant must be listed.
     *
     * @return list<class-string>
     */
    protected static function csrfMiddleware(): array
    {
        return array_values(array_filter([
            ValidateCsrfToken::class,
            'Illuminate\Foundation\Http\Middleware\VerifyCsrfToken',
            'Illuminate\Foundation\Http\Middleware\PreventRequestForgery',
        ], 'class_exists'));
    }
}
