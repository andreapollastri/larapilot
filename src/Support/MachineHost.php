<?php

declare(strict_types=1);

namespace Larapilot\Support;

use Illuminate\Http\Request;

/**
 * Whether a request names this machine the way a developer does.
 *
 * What is open on a developer's machine — the API with no token, the agent
 * of the dashboard — is open to that machine, not to a name that merely
 * resolves to it: a page of another site whose domain was pointed at
 * 127.0.0.1 (DNS rebinding) is same-origin to the browser.
 */
final class MachineHost
{
    /**
     * An IP address, a name with no dot (`localhost`, a Docker service), a
     * domain no one can register (`.test`, `.localhost`, `.local`,
     * `.internal`, `.home.arpa`), the host of `APP_URL`, or one listed in
     * `larapilot.api.open_hosts` (`*.example.dev` for every subdomain).
     */
    public static function known(Request $request): bool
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
}
