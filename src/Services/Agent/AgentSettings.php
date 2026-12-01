<?php

declare(strict_types=1);

namespace Larapilot\Services\Agent;

use Illuminate\Support\Facades\Crypt;
use InvalidArgumentException;
use Larapilot\Services\ConfigService;
use Larapilot\Support\AtomicFile;
use Larapilot\Support\FileLock;

/**
 * How the agents of the chat are used on this machine: which one a new chat
 * starts with, and for each the account it runs on — the plan the CLI is
 * signed in to, or an API key of the person.
 *
 * It lives in `.larapilot/agent/settings.json`, out of Git: an account is a
 * person's, a machine's. A key is kept encrypted with the key of the
 * application and never leaves this class in clear but for the process of
 * the agent; a page is told that there is one, and how it ends.
 */
class AgentSettings
{
    public function __construct(
        protected ConfigService $config,
    ) {}

    /**
     * Where the chat keeps what it knows: the settings, the conversations.
     */
    public function directory(): string
    {
        return rtrim($this->config->absolutePath('.larapilot/agent'), '/\\');
    }

    public function path(): string
    {
        return $this->directory().'/settings.json';
    }

    /**
     * The settings as a page may show them: no key, only whether there is one.
     *
     * @return array{default_agent: string, agents: array<string, array{auth: string, has_key: bool, key_hint: string|null, model: string, mode: string, effort: string}>}
     */
    public function all(): array
    {
        $saved = $this->read();
        $agents = [];

        foreach (AgentCatalog::keys() as $agent) {
            $own = is_array($saved['agents'][$agent] ?? null) ? $saved['agents'][$agent] : [];
            $hasKey = is_string($own['api_key'] ?? null) && $own['api_key'] !== '';

            $agents[$agent] = [
                'auth' => ($own['auth'] ?? null) === AgentCatalog::AUTH_API_KEY && $hasKey ? AgentCatalog::AUTH_API_KEY : AgentCatalog::AUTH_SUBSCRIPTION,
                'has_key' => $hasKey,
                'key_hint' => $hasKey && is_string($own['key_hint'] ?? null) ? $own['key_hint'] : null,
                'model' => AgentCatalog::model(is_string($own['model'] ?? null) ? $own['model'] : ''),
                'mode' => AgentCatalog::mode($agent, is_string($own['mode'] ?? null) ? $own['mode'] : null),
                'effort' => AgentCatalog::effort($agent, is_string($own['effort'] ?? null) ? $own['effort'] : null),
            ];
        }

        return [
            'default_agent' => $this->defaultAgent($saved),
            'agents' => $agents,
        ];
    }

    /**
     * The account an agent runs on, with the key in clear: for the process
     * of the agent, and nothing else.
     *
     * @return array{auth: string, api_key: string|null}
     */
    public function account(string $agent): array
    {
        $own = $this->read()['agents'][$agent] ?? [];
        $key = null;

        if (is_array($own) && ($own['auth'] ?? null) === AgentCatalog::AUTH_API_KEY && is_string($own['api_key'] ?? null) && $own['api_key'] !== '') {
            try {
                $key = Crypt::decryptString($own['api_key']);
            } catch (\Throwable) {
                // The key of the application changed since: the key is lost, and asked again.
                $key = null;
            }
        }

        return [
            'auth' => $key !== null ? AgentCatalog::AUTH_API_KEY : AgentCatalog::AUTH_SUBSCRIPTION,
            'api_key' => $key,
        ];
    }

    /**
     * Choose the account of an agent. A key given is kept, encrypted; null
     * leaves the one that is there, an empty string removes it.
     *
     * @throws InvalidArgumentException when the key cannot be one, or cannot be kept
     */
    public function setAccount(string $agent, string $auth, ?string $apiKey = null): void
    {
        if (! AgentCatalog::has($agent)) {
            throw new InvalidArgumentException('Unknown agent.');
        }

        if (! in_array($auth, [AgentCatalog::AUTH_SUBSCRIPTION, AgentCatalog::AUTH_API_KEY], true)) {
            throw new InvalidArgumentException('An account is the plan of the CLI or an API key.');
        }

        $apiKey = $apiKey === null ? null : trim($apiKey);

        if ($apiKey !== null && $apiKey !== '' && (strlen($apiKey) < 12 || strlen($apiKey) > 512 || preg_match('/[\s\x00-\x1f\x7f]/', $apiKey) === 1)) {
            throw new InvalidArgumentException('This does not read as an API key: it is one line, with no spaces.');
        }

        // The token of a plan (`claude setup-token`) is not a key, and not one for Larapilot to hold:
        // a plan is signed in to by its command line, which keeps its own credentials.
        if ($apiKey !== null && $agent === 'claude' && str_starts_with($apiKey, 'sk-ant-oat')) {
            throw new InvalidArgumentException('This is the token of a Claude plan, not an API key. Larapilot keeps no token of a plan: choose the plan, and sign in to it here.');
        }

        $this->write(function (array $saved) use ($agent, $auth, $apiKey): array {
            $own = is_array($saved['agents'][$agent] ?? null) ? $saved['agents'][$agent] : [];

            if ($apiKey === '') {
                unset($own['api_key'], $own['key_hint']);
            } elseif ($apiKey !== null) {
                try {
                    $own['api_key'] = Crypt::encryptString($apiKey);
                } catch (\Throwable) {
                    throw new InvalidArgumentException('The key cannot be kept: the application has no APP_KEY to encrypt it with. Run php artisan key:generate.');
                }

                $own['key_hint'] = '…'.substr($apiKey, -4);
            }

            $hasKey = is_string($own['api_key'] ?? null) && $own['api_key'] !== '';

            if ($auth === AgentCatalog::AUTH_API_KEY && ! $hasKey) {
                throw new InvalidArgumentException('Enter the API key to use.');
            }

            $own['auth'] = $auth;
            $saved['agents'][$agent] = $own;

            return $saved;
        });
    }

    /**
     * What a chat was last set to, for the next one to start the same way.
     */
    public function remember(string $agent, string $model, string $mode, string $effort): void
    {
        if (! AgentCatalog::has($agent)) {
            return;
        }

        $this->write(static function (array $saved) use ($agent, $model, $mode, $effort): array {
            $own = is_array($saved['agents'][$agent] ?? null) ? $saved['agents'][$agent] : [];
            $saved['agents'][$agent] = array_merge($own, [
                'model' => AgentCatalog::model($model),
                'mode' => AgentCatalog::mode($agent, $mode),
                'effort' => AgentCatalog::effort($agent, $effort),
            ]);
            $saved['default_agent'] = $agent;

            return $saved;
        });
    }

    /**
     * @param  array<string, mixed>  $saved
     */
    protected function defaultAgent(array $saved): string
    {
        foreach ([$saved['default_agent'] ?? null, config('larapilot.agent.default')] as $agent) {
            if (is_string($agent) && AgentCatalog::has($agent)) {
                return $agent;
            }
        }

        return AgentCatalog::CLAUDE;
    }

    /**
     * @return array<string, mixed>
     */
    protected function read(): array
    {
        $path = $this->path();
        $saved = is_file($path) ? json_decode((string) file_get_contents($path), true) : null;

        return is_array($saved) ? $saved : [];
    }

    /**
     * @param  callable(array<string, mixed>): array<string, mixed>  $change
     */
    protected function write(callable $change): void
    {
        FileLock::withLock($this->path(), function () use ($change): void {
            AtomicFile::write($this->path(), json_encode($change($this->read()), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)."\n");
            @chmod($this->path(), 0600);
        });

        $this->ignore();
    }

    /**
     * The conversations and the accounts are a machine's: never a commit's.
     */
    public function ignore(): void
    {
        $this->config->ensureGitignored('/.larapilot/agent/', 'Larapilot agent chat: conversations and accounts — per machine, never commit');
    }
}
