<?php

declare(strict_types=1);

namespace Larapilot\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Larapilot\Services\Auth\DashboardSession;
use Larapilot\Services\ConfigService;
use Larapilot\Services\DashboardAuthService;
use Symfony\Component\HttpFoundation\Response;

/**
 * The door of the Larapilot JSON API (`/larapilot/api/*`).
 *
 * The token — made on the API token page or with `larapilot:api-token`
 * and kept hashed in `.larapilot/auth.yaml`, or set as
 * `LARAPILOT_API_TOKEN` in `.env` — travels as a bearer token or in the
 * `X-Larapilot-Token` header. A request that carries one must carry the
 * right one.
 *
 *   - Once a token exists, every request needs it, reads and writes, in
 *     every environment — except a read from the browser of a user signed
 *     in on the dashboard whose role sees the API reference.
 *   - With no token, a developer's machine (`local`, `testing`) is open,
 *     as the dashboard is, unless the `api_auth` setting is ON — to a
 *     request that names the machine (localhost, an address, a `.test`
 *     domain, the host of `APP_URL`), so not to a page of another site
 *     whose name was made to resolve here. Anywhere else the API is closed
 *     (503) until a token is made, and says how.
 *   - In production the API is hidden, as the dashboard is, unless
 *     `LARAPILOT_FORCE_IN_PROD` is true.
 */
class EnsureApiAuthorized
{
    public function __construct(
        protected ConfigService $config,
        protected DashboardAuthService $users,
        protected DashboardSession $session,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $policy = $this->session->policy();

        if (! $policy->isOpen() && ! $policy->requiresSignIn()) {
            abort(404);
        }

        $provided = $request->bearerToken() ?? $request->header('X-Larapilot-Token');

        if (is_string($provided) && $provided !== '') {
            if (! $this->matches($provided)) {
                abort(401, 'Invalid Larapilot API token.');
            }

            return $next($request);
        }

        $configured = $this->tokenConfigured();

        // The reference of the API — its page and its OpenAPI document —
        // describes the endpoints and holds no data of the project: once a
        // token exists, whoever sees the dashboard reads it, as the sidebar
        // links it, and sends the token from there. With none yet, the
        // page that says how to make one is more use.
        if ($configured && $request->isMethodSafe() && $request->routeIs('larapilot.api.docs', 'larapilot.api.openapi')
            && ($policy->isOpen() || ($this->session->user() !== null && $this->session->allows('api')))) {
            return $next($request);
        }

        if (! $configured && $policy->isOpen() && ! $this->config->apiAuthEnabled()) {
            // Open to this machine, not to a name that merely resolves to it:
            // a page of another site made to point at 127.0.0.1 (DNS
            // rebinding) is same-origin to the browser, and would read the
            // project or run a tool of the MCP server.
            if (! $this->knownHost($request) && ! $request->routeIs('larapilot.api.docs', 'larapilot.api.openapi')) {
                abort(403, 'The open Larapilot API answers under a name of this machine — localhost, an address, a .test or .localhost domain, the host of APP_URL — and "'.$request->getHost().'" is not one. Make a token (php artisan larapilot:api-token generate), or list the host in LARAPILOT_API_OPEN_HOSTS.');
            }

            // Open, and with no CSRF in this group: a write must be one no
            // web page can send from a developer's browser — JSON, which a
            // cross-site form cannot post, and not from another site. A
            // call to the MCP server over HTTP runs a tool for the agent.
            if (! $request->isMethodSafe() && $this->crossSite($request)) {
                abort(403, 'On an open API a write is accepted only as JSON from this site or a client outside the browser. Send Content-Type: application/json, or make a token: php artisan larapilot:api-token generate.');
            }

            return $next($request);
        }

        // A signed-in reader of the API reference, from the browser: the
        // session is the credential. Never for a write — this group has no CSRF.
        if ($request->isMethodSafe() && ! $policy->isOpen() && $this->session->user() !== null && $this->session->allows('api')) {
            return $next($request);
        }

        if (! $configured) {
            return $this->tokenMissing($request);
        }

        abort(401, 'Missing Larapilot API token.');
    }

    /**
     * Whether a write could have been sent by another web site: a body that
     * is not JSON (a form posts without a preflight), a browser that says
     * the request is cross-site, or an Origin that is not this host.
     */
    protected function crossSite(Request $request): bool
    {
        if (! $request->isJson()) {
            return true;
        }

        $site = strtolower((string) $request->headers->get('Sec-Fetch-Site', ''));

        if ($site !== '' && ! in_array($site, ['same-origin', 'none'], true)) {
            return true;
        }

        $origin = $request->headers->get('Origin');

        return is_string($origin) && $origin !== '' && $origin !== 'null'
            ? rtrim($origin, '/') !== $request->getSchemeAndHttpHost()
            : $origin === 'null';
    }

    /**
     * Whether the request names this machine the way a developer does: an
     * IP address, a name with no dot (`localhost`, a Docker service), a
     * domain no one can register (`.test`, `.localhost`, `.local`,
     * `.internal`, `.home.arpa`), the host of `APP_URL`, or one listed in
     * `larapilot.api.open_hosts` (`*.example.dev` for every subdomain).
     */
    protected function knownHost(Request $request): bool
    {
        $host = strtolower(trim($request->getHost(), '[]'));

        // A name with no dot (`localhost`, a Docker service) is no public
        // domain: nobody outside can make it resolve here.
        if (! str_contains($host, '.') || filter_var($host, FILTER_VALIDATE_IP) !== false) {
            return true;
        }

        foreach (['.localhost', '.test', '.local', '.internal', '.home.arpa'] as $suffix) {
            if (str_ends_with($host, $suffix)) {
                return true;
            }
        }

        $listed = config('larapilot.api.open_hosts', []);
        $known = array_filter(array_map(
            static fn (mixed $name): string => strtolower(trim((string) $name)),
            [parse_url((string) config('app.url', ''), PHP_URL_HOST), ...(is_array($listed) ? $listed : explode(',', (string) $listed))]
        ));

        foreach ($known as $name) {
            if ($host === $name || (str_starts_with($name, '*.') && str_ends_with($host, substr($name, 1)))) {
                return true;
            }
        }

        return false;
    }

    protected function matches(string $provided): bool
    {
        $env = (string) config('larapilot.api.token', '');

        if ($env !== '' && hash_equals($env, $provided)) {
            return true;
        }

        return $this->users->apiTokenMatches($provided);
    }

    protected function tokenConfigured(): bool
    {
        return (string) config('larapilot.api.token', '') !== '' || $this->users->apiToken() !== null;
    }

    /**
     * The API is asked for a token and the server has none yet: it stays
     * closed and says what opens it. A browser that asks for a page — the
     * API docs — gets the explanation as a page; every other client as JSON.
     */
    protected function tokenMissing(Request $request): Response
    {
        if (in_array('text/html', $request->getAcceptableContentTypes(), true)) {
            return response()->view('larapilot::dashboard.protected', ['area' => 'api'], 503);
        }

        return response()->json([
            'message' => 'The Larapilot API asks for a token here — APP_ENV is '.app()->environment().($this->config->apiAuthEnabled() ? ' and the api_auth setting is ON' : ', not a developer\'s machine').' — and none exists yet. '
                .'Make one on the API token page of the dashboard (an admin), with php artisan larapilot:api-token generate, or set LARAPILOT_API_TOKEN in .env; '
                .'then send it as "Authorization: Bearer <token>" or in the X-Larapilot-Token header.',
        ], 503);
    }
}
