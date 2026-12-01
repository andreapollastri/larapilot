<?php

declare(strict_types=1);

namespace Larapilot\Services\Mcp;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use Larapilot\LarapilotServiceProvider;
use Throwable;

/**
 * Whether a remote MCP server answers: the `initialize` of the protocol over
 * Streamable HTTP, then `tools/list`, with a short timeout and no redirect.
 *
 * Headers that are references (`${VAR}`) are not resolved — the server's
 * own environment is not the developer's — so a server behind a token or
 * OAuth answers "sign-in needed", which is what an agent would see before
 * signing in. Nothing is kept.
 */
class McpProbe
{
    public const PROTOCOL = '2025-06-18';

    /**
     * @param  array<string, string>  $headers
     * @return array{status: string, http: int|null, server: string|null, version: string|null, protocol: string|null, tools: int|null, names: list<string>, message: string, ms: int}
     */
    public function probe(string $url, array $headers = []): array
    {
        $started = microtime(true);
        $result = ['status' => 'error', 'http' => null, 'server' => null, 'version' => null, 'protocol' => null, 'tools' => null, 'names' => [], 'message' => '', 'ms' => 0];

        if (preg_match('#^https?://#i', $url) !== 1) {
            return ['message' => 'Only http(s) servers can be checked from here.'] + $result;
        }

        $sent = [];

        foreach ($headers as $name => $value) {
            if (! str_contains($value, '${') && preg_match('/^[A-Za-z0-9_-]+$/', $name) === 1) {
                $sent[$name] = $value;
            }
        }

        try {
            $response = $this->client($sent)->post($url, [
                'jsonrpc' => '2.0',
                'id' => 1,
                'method' => 'initialize',
                'params' => [
                    'protocolVersion' => self::PROTOCOL,
                    'capabilities' => new \stdClass,
                    'clientInfo' => ['name' => 'larapilot', 'version' => LarapilotServiceProvider::VERSION],
                ],
            ]);
        } catch (ConnectionException $exception) {
            return ['message' => 'No answer: '.self::short($exception->getMessage()), 'ms' => self::ms($started)] + $result;
        } catch (Throwable $exception) {
            return ['message' => self::short($exception->getMessage()), 'ms' => self::ms($started)] + $result;
        }

        $result['http'] = $response->status();

        if (in_array($response->status(), [401, 403], true)) {
            return [
                'status' => 'auth',
                'message' => $response->header('WWW-Authenticate') !== ''
                    ? 'Answers, and asks for a sign-in (OAuth or a token): the agent signs in the first time it connects.'
                    : 'Answers, and asks for credentials.',
                'ms' => self::ms($started),
            ] + $result;
        }

        if (! $response->successful()) {
            return ['message' => 'HTTP '.$response->status().'.', 'ms' => self::ms($started)] + $result;
        }

        $initialize = self::message((string) $response->body(), (string) $response->header('Content-Type'));

        if (! is_array($initialize['result'] ?? null)) {
            return ['message' => is_array($initialize['error'] ?? null) ? 'Error: '.self::short((string) ($initialize['error']['message'] ?? '')) : 'The answer is not an MCP initialize result.', 'ms' => self::ms($started)] + $result;
        }

        $result['status'] = 'ok';
        $result['server'] = is_string($initialize['result']['serverInfo']['name'] ?? null) ? $initialize['result']['serverInfo']['name'] : null;
        $result['version'] = is_string($initialize['result']['serverInfo']['version'] ?? null) ? $initialize['result']['serverInfo']['version'] : null;
        $result['protocol'] = is_string($initialize['result']['protocolVersion'] ?? null) ? $initialize['result']['protocolVersion'] : null;
        $result['message'] = 'Answers.';

        $session = (string) $response->header('Mcp-Session-Id');
        $follow = $sent + array_filter(['Mcp-Session-Id' => $session, 'MCP-Protocol-Version' => $result['protocol']]);

        try {
            $this->client($follow)->post($url, ['jsonrpc' => '2.0', 'method' => 'notifications/initialized']);
            $tools = $this->client($follow)->post($url, ['jsonrpc' => '2.0', 'id' => 2, 'method' => 'tools/list']);
            $list = self::message((string) $tools->body(), (string) $tools->header('Content-Type'));

            if (is_array($list['result']['tools'] ?? null)) {
                $result['tools'] = count($list['result']['tools']);
                $result['names'] = array_values(array_slice(array_filter(array_map(
                    static fn (mixed $tool): ?string => is_array($tool) && is_string($tool['name'] ?? null) ? $tool['name'] : null,
                    $list['result']['tools'],
                )), 0, 40));
                $result['message'] = 'Answers, with '.$result['tools'].' tool'.($result['tools'] === 1 ? '' : 's').'.';
            }
        } catch (Throwable) {
            // The server answered initialize: that is the check. The tools are a bonus.
        }

        return ['ms' => self::ms($started)] + $result;
    }

    /**
     * @param  array<string, string>  $headers
     */
    protected function client(array $headers): PendingRequest
    {
        return Http::timeout(6)
            ->connectTimeout(4)
            ->withoutRedirecting()
            ->withHeaders(['Accept' => 'application/json, text/event-stream', 'User-Agent' => 'Larapilot/'.LarapilotServiceProvider::VERSION] + $headers)
            ->asJson();
    }

    /**
     * The JSON-RPC message of a response, whether it came as JSON or as a
     * stream of server-sent events.
     *
     * @return array<string, mixed>|null
     */
    public static function message(string $body, string $contentType): ?array
    {
        if (str_contains(strtolower($contentType), 'text/event-stream')) {
            foreach (preg_split('/\R/', $body) ?: [] as $line) {
                if (str_starts_with($line, 'data:')) {
                    $decoded = json_decode(trim(substr($line, 5)), true);

                    if (is_array($decoded) && (isset($decoded['result']) || isset($decoded['error']))) {
                        return $decoded;
                    }
                }
            }

            return null;
        }

        $decoded = json_decode($body, true);

        return is_array($decoded) ? $decoded : null;
    }

    protected static function short(string $message): string
    {
        return mb_substr(trim(preg_replace('/\s+/', ' ', $message) ?? ''), 0, 200);
    }

    protected static function ms(float $started): int
    {
        return (int) round((microtime(true) - $started) * 1000);
    }
}
