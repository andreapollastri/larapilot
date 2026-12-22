<?php

declare(strict_types=1);

namespace Larapilot\Services;

use Illuminate\Support\Arr;
use Illuminate\Support\Facades\File;
use Larapilot\Services\Stack\LocalEnvironment;
use Larapilot\Support\AtomicFile;
use Larapilot\Support\EnvWriter;
use Larapilot\Support\MockupAssetResolver;
use Symfony\Component\Yaml\Yaml;

class ConfigService
{
    /**
     * Where the living project handbook lives by default.
     */
    public const PROJECT_DOCS_PATH = '.larapilot/docs/handbook/';

    /**
     * The handbook's home before it moved under `.larapilot/docs/`. Configs
     * written back then still name it; nothing writes there any more.
     */
    public const LEGACY_PROJECT_DOCS_PATH = '_project_docs/';

    /**
     * @var array<string, mixed>|null
     */
    protected ?array $resolved = null;

    public function projectRoot(): string
    {
        return base_path();
    }

    /**
     * @return array<string, mixed>
     */
    public function resolve(): array
    {
        return $this->resolved ??= $this->resolveFresh();
    }

    /**
     * @return array<string, mixed>
     */
    protected function resolveFresh(): array
    {
        $configPath = $this->configPath();
        $parsed = is_file($configPath) ? Yaml::parseFile($configPath) : null;
        $merged = is_array($parsed)
            ? array_replace_recursive($this->defaults(), $parsed)
            : $this->defaults();

        // A config written before the handbook moved still names `_project_docs/`:
        // read it as the new home, and `larapilot:update` moves the files there.
        if (is_array($merged['paths'] ?? null) && $this->isLegacyProjectDocsPath($merged['paths']['project_docs'] ?? null)) {
            $merged['paths']['project_docs'] = self::PROJECT_DOCS_PATH;
        }

        return $merged;
    }

    protected function isLegacyProjectDocsPath(mixed $path): bool
    {
        return is_string($path)
            && trim((string) preg_replace('#^\./#', '', trim($path)), '/') === rtrim(self::LEGACY_PROJECT_DOCS_PATH, '/');
    }

    public function configPath(): string
    {
        return base_path('.larapilot/config.yaml');
    }

    public function hasProjectConfig(): bool
    {
        return is_file($this->configPath());
    }

    /**
     * @return array<string, mixed>
     */
    public function setupInfo(): array
    {
        $config = $this->resolve();

        return [
            'project_root' => $this->projectRoot(),
            'artisan' => $this->artisanCommand(),
            'connector' => $config['connector'] ?? 'file',
            'paths' => [
                'prd' => $this->absolutePath($config['paths']['prd'] ?? '.larapilot/docs/PRD.md'),
                'mockups' => $this->absolutePath($config['paths']['mockups'] ?? '.larapilot/mockups/'),
                'test_results' => $this->absolutePath($config['paths']['test_results'] ?? '.larapilot/docs/test-results/'),
                'review' => $this->absolutePath($config['paths']['review'] ?? '.larapilot/docs/review/'),
                'security' => $this->absolutePath($config['paths']['security'] ?? '.larapilot/docs/security/'),
                'launch' => $this->absolutePath($config['paths']['launch'] ?? '.larapilot/docs/launch/'),
                'support' => $this->absolutePath($config['paths']['support'] ?? '.larapilot/docs/support/'),
                'dev_docs' => $this->absolutePath($config['paths']['dev_docs'] ?? '.larapilot/docs/devs/'),
                'client_materials' => $this->absolutePath($config['paths']['client_materials'] ?? '.larapilot/client-materials/'),
                'legacy' => $this->absolutePath($config['paths']['legacy'] ?? '.larapilot/legacy/'),
                'research' => $this->absolutePath($config['paths']['research'] ?? '.larapilot/research/'),
                'design_systems' => $this->absolutePath($config['paths']['design_systems'] ?? '.larapilot/design-systems/'),
                'usage' => $this->absolutePath($config['paths']['usage'] ?? '.larapilot/usage/'),
                'choices' => $this->absolutePath($config['paths']['choices'] ?? '.larapilot/choices.yaml'),
                'schedule' => $this->absolutePath($config['paths']['schedule'] ?? '.larapilot/usage/schedule.yaml'),
                'decisions' => $this->absolutePath($config['paths']['decisions'] ?? '.larapilot/decisions.yaml'),
                'code_history' => $this->absolutePath($config['paths']['code_history'] ?? '.larapilot/code-history.yaml'),
                'releases' => $this->absolutePath($config['paths']['releases'] ?? '.larapilot/releases.yaml'),
                'roadmap' => $this->absolutePath($config['paths']['roadmap'] ?? '.larapilot/roadmap.yaml'),
                'release_notes' => $this->absolutePath($config['paths']['release_notes'] ?? '.larapilot/docs/releases/'),
                'project_docs' => $this->absolutePath($config['paths']['project_docs'] ?? self::PROJECT_DOCS_PATH),
                'custom_skills' => $this->absolutePath($config['paths']['custom_skills'] ?? '.larapilot/skills/'),
                'economics' => $this->absolutePath($config['paths']['economics'] ?? '.larapilot/economics.yaml'),
                'economics_snapshot' => $this->absolutePath($config['paths']['economics_snapshot'] ?? '.larapilot/economics.snapshot.yaml'),
                'economics_quote' => $this->absolutePath($config['paths']['economics_quote'] ?? '.larapilot/docs/quote.md'),
                'economics_market' => $this->absolutePath($config['paths']['economics_market'] ?? '.larapilot/economics.market.yaml'),
                'frontend_briefs' => $this->absolutePath($config['paths']['frontend_briefs'] ?? '.larapilot/docs/frontend-briefs/'),
                'upgrades' => $this->absolutePath($config['paths']['upgrades'] ?? '.larapilot/docs/upgrades/'),
                'hooks' => $this->hooksPath(),
                'backlog' => $this->absolutePath($config['file']['backlog'] ?? '.larapilot/backlog.yaml'),
                'planning' => $this->absolutePath($config['file']['planning'] ?? '.larapilot/plans/'),
            ],
            'workflow' => $config['workflow'] ?? config('larapilot.workflow'),
            'settings' => $this->settings(),
            'frontend' => $this->frontend(),
            'dev_docs' => $this->devDocsStatus(),
            'personas' => config('larapilot.personas'),
        ];
    }

    /**
     * State of the developer domain docs folder. `documented` is false while
     * the project has never written a domain file — the signal that the next
     * change owes the project a full catch-up, not just the touched domain.
     * `README.md` and `TEMPLATE.md` are scaffolding, never domains.
     *
     * @return array{path: string, documented: bool, count: int, domains: list<string>}
     */
    public function devDocsStatus(): array
    {
        $config = $this->resolve();
        $directory = rtrim(
            $this->absolutePath($config['paths']['dev_docs'] ?? '.larapilot/docs/devs/'),
            '/\\'
        );

        $domains = [];

        foreach (glob($directory.'/*.md') ?: [] as $file) {
            $slug = basename($file, '.md');

            if (in_array($slug, ['README', 'TEMPLATE'], true)) {
                continue;
            }

            $domains[] = $slug;
        }

        sort($domains);

        return [
            'path' => $this->relativePath($directory),
            'documented' => $domains !== [],
            'count' => count($domains),
            'domains' => $domains,
        ];
    }

    /**
     * External frontend repository wiring for split-repo topology: where it
     * is (`.env`, never committed), its stack, the workspace projects that
     * belong to this product (a monorepo holds others), and who writes it —
     * this workspace (`driven`) or the frontend team from a brief (`handoff`).
     *
     * @return array{repo_path: string|null, workspace_path: string|null, stack: string|null, projects: list<string>, mode: string, configured: bool}
     */
    public function frontend(): array
    {
        $config = $this->resolve();
        $raw = is_array($config['frontend'] ?? null) ? $config['frontend'] : [];
        $defaults = $this->defaultFrontend();
        $merged = array_replace($defaults, array_intersect_key($raw, $defaults));

        $repoPath = $this->resolveFrontendRepoPath($merged);

        $stack = is_string($merged['stack'] ?? null) && trim($merged['stack']) !== ''
            ? trim($merged['stack'])
            : null;

        return [
            'repo_path' => $repoPath,
            'workspace_path' => $this->frontendWorkspacePath(),
            'stack' => $stack,
            'projects' => self::frontendProjects($merged['projects'] ?? []),
            'mode' => self::frontendMode($merged['mode'] ?? null),
            'configured' => is_string($repoPath) && is_dir($repoPath),
        ];
    }

    /**
     * @return list<string>
     */
    public static function frontendProjects(mixed $value): array
    {
        $items = is_array($value) ? $value : (is_string($value) ? explode(',', $value) : []);
        $projects = [];

        foreach ($items as $item) {
            if (is_string($item) && trim($item) !== '' && ! in_array(trim($item), $projects, true)) {
                $projects[] = trim($item);
            }
        }

        return $projects;
    }

    public static function frontendMode(mixed $value): string
    {
        $mode = is_string($value) ? strtolower(trim($value)) : '';

        return in_array($mode, ['driven', 'handoff'], true) ? $mode : 'driven';
    }

    /**
     * The workspace a frontend project builds in, when it is not the
     * repository itself nor one of its parent folders. Machine-specific:
     * `.env` only.
     */
    public function frontendWorkspacePath(): ?string
    {
        foreach ([
            EnvWriter::get('LARAPILOT_FRONTEND_WORKSPACE_PATH'),
            is_string(config('larapilot.frontend.workspace_path')) ? trim((string) config('larapilot.frontend.workspace_path')) : null,
        ] as $candidate) {
            if (is_string($candidate) && trim($candidate) !== '') {
                return rtrim(trim($candidate), '/\\');
            }
        }

        return null;
    }

    public function frontendRepoPath(): ?string
    {
        return $this->frontend()['repo_path'];
    }

    public function hasFrontendRepo(): bool
    {
        return $this->frontend()['configured'];
    }

    /**
     * @return array{repo_path: string|null, stack: string|null, projects: list<string>, mode: string}
     */
    public function defaultFrontend(): array
    {
        $defaults = config('larapilot.frontend', []);

        return [
            'repo_path' => $this->resolveFrontendRepoPath([]),
            'stack' => is_string($defaults['stack'] ?? null) && $defaults['stack'] !== ''
                ? $defaults['stack']
                : null,
            'projects' => self::frontendProjects($defaults['projects'] ?? []),
            'mode' => self::frontendMode($defaults['mode'] ?? null),
        ];
    }

    /**
     * Resolve the external frontend repo path from env first, then legacy YAML.
     *
     * @param  array<string, mixed>  $merged
     */
    protected function resolveFrontendRepoPath(array $merged): ?string
    {
        $candidates = [
            EnvWriter::get('LARAPILOT_FRONTEND_REPO_PATH'),
            is_string($merged['repo_path'] ?? null) ? trim($merged['repo_path']) : null,
            is_string(config('larapilot.frontend.repo_path')) ? trim((string) config('larapilot.frontend.repo_path')) : null,
        ];

        foreach ($candidates as $candidate) {
            if (is_string($candidate) && $candidate !== '') {
                return rtrim($candidate, '/\\');
            }
        }

        return null;
    }

    /**
     * Persist external frontend repo settings into `.larapilot/config.yaml`.
     *
     * @param  array<string, string|list<string>|null>  $partial
     * @return array{repo_path: string|null, workspace_path: string|null, stack: string|null, projects: list<string>, mode: string, configured: bool}
     */
    public function updateFrontend(array $partial): array
    {
        $path = $this->configPath();

        if (! is_file($path)) {
            $this->writeProjectConfig();
        }

        $parsed = Yaml::parseFile($path);
        $existing = is_array($parsed) ? $parsed : [];

        $current = is_array($existing['frontend'] ?? null) ? $existing['frontend'] : [];
        $frontend = array_replace($this->defaultFrontend(), array_intersect_key($current, $this->defaultFrontend()));

        foreach ($partial as $key => $value) {
            if ($key === 'workspace_path') {
                EnvWriter::set('LARAPILOT_FRONTEND_WORKSPACE_PATH', is_string($value) && trim($value) !== '' ? rtrim(trim($value), '/\\') : '');

                continue;
            }

            if (! array_key_exists($key, $this->defaultFrontend())) {
                continue;
            }

            if ($key === 'repo_path') {
                if ($value === null || $value === '') {
                    EnvWriter::set('LARAPILOT_FRONTEND_REPO_PATH', '');
                    unset($frontend['repo_path']);
                } else {
                    EnvWriter::set('LARAPILOT_FRONTEND_REPO_PATH', rtrim(trim((string) $value), '/\\'));
                    unset($frontend['repo_path']);
                }

                continue;
            }

            if ($key === 'projects') {
                $frontend['projects'] = self::frontendProjects($value);

                continue;
            }

            if ($key === 'mode') {
                $frontend['mode'] = self::frontendMode($value);

                continue;
            }

            if ($value === null || $value === '' || is_array($value)) {
                $frontend[$key] = null;

                continue;
            }

            $frontend[$key] = trim((string) $value);
        }

        // The path is machine-specific: it lives in `.env` only. A path an
        // older version left in the YAML moves there instead of being lost.
        $legacyPath = is_string($current['repo_path'] ?? null) ? trim($current['repo_path']) : '';

        if (! array_key_exists('repo_path', $partial) && $legacyPath !== '' && trim((string) EnvWriter::get('LARAPILOT_FRONTEND_REPO_PATH')) === '') {
            EnvWriter::set('LARAPILOT_FRONTEND_REPO_PATH', rtrim($legacyPath, '/\\'));
        }

        unset($frontend['repo_path']);
        $existing['frontend'] = $frontend;

        AtomicFile::write(
            $path,
            Yaml::dump($existing, 4, 2, Yaml::DUMP_MULTI_LINE_LITERAL_BLOCK)
        );

        $this->resolved = null;

        return $this->frontend();
    }

    /**
     * Agent-facing settings. Boolean settings are always the string YES|NO
     * (YAML stores booleans — YES/NO are YAML 1.1 bool tokens).
     *
     * @return array{
     *     effort: string,
     *     backlog: string,
     *     git_mode: string,
     *     testing: string,
     *     account: string,
     *     quality_scope: string,
     *     auto_approve: string,
     *     lucille: string,
     *     decision_log: string,
     *     code_history: string,
     *     traceability_comments: string,
     *     comments: string,
     *     api_auth: string,
     *     security_scan: string,
     *     aikido: string,
     *     security: string,
     *     security_provider: string,
     *     errors: string,
     *     boogle: string,
     *     github: string,
     *     gitlab: string,
     *     bitbucket: string,
     *     azure: string,
     *     notifications: string,
     *     notify_slack: string,
     *     notify_discord: string,
     *     notify_telegram: string,
     *     release_mode: string,
     *     project_docs: string,
     *     prior_art: string,
     *     hooks: string,
     *     sprints: string,
     *     public_roadmap: string,
     *     errors_provider: string
     * }
     */
    public function settings(): array
    {
        $config = $this->resolve();
        $raw = is_array($config['settings'] ?? null) ? $config['settings'] : [];
        $merged = array_replace($this->defaultSettings(), array_intersect_key($raw, $this->defaultSettings()));
        $boolDefaults = $this->booleanSettingDefaults();

        $settings = [
            'effort' => (string) $merged['effort'],
            'backlog' => (string) $merged['backlog'],
            'git_mode' => (string) $merged['git_mode'],
            'testing' => (string) $merged['testing'],
            'account' => $this->normalizeAccount($merged['account'] ?? 'NONE'),
            'quality_scope' => $this->normalizeQualityScope($merged['quality_scope'] ?? 'ALL'),
        ];

        foreach ($boolDefaults as $key => $default) {
            $settings[$key] = $this->normalizeYesNo($merged[$key] ?? $default, $default);
        }

        // `errors`, its tracker, and the old `boogle` flag are read as one
        // thing, so a file written before 4.1.3 says the same as a new one.
        [$errors, $provider] = $this->errorsWithTracker(
            $settings['errors'] === 'YES',
            $settings['boogle'] === 'YES',
            strtolower(trim((string) ($merged['errors_provider'] ?? '')))
        );

        $settings['errors'] = $errors ? 'YES' : 'NO';
        $settings['boogle'] = $errors && $provider === 'boogle' ? 'YES' : 'NO';
        $settings['errors_provider'] = $provider;

        // `security`, its scanner, and the old `aikido` flag are read as one
        // thing, so a file written before 5.1 says the same as a new one.
        [$security, $scanner] = $this->securityWithProvider(
            $settings['security'] === 'YES',
            $settings['aikido'] === 'YES',
            strtolower(trim((string) ($merged['security_provider'] ?? '')))
        );

        $settings['security'] = $security ? 'YES' : 'NO';
        $settings['aikido'] = $security && $scanner === 'aikido' ? 'YES' : 'NO';
        $settings['security_provider'] = $scanner;

        return $settings;
    }

    /**
     * Whether the security findings are read, and from which scanner, from
     * what the file holds. Before 5.1 the only scanner was Aikido, under
     * `aikido`: a project that turned it on reads Aikido still. With the
     * findings on and no scanner named, it is Aikido.
     *
     * @return array{0: bool, 1: string}
     */
    protected function securityWithProvider(bool $security, bool $aikido, string $provider): array
    {
        if ($aikido && ! $security) {
            return [true, 'aikido'];
        }

        return [$security, $security && $provider === '' ? 'aikido' : $provider];
    }

    /**
     * Whether the errors are on, and from which tracker, from what the
     * file holds. Before 4.1.3 the only tracker was Boogle, under
     * `boogle`: a project that turned it on reads its errors from Boogle
     * still. With the errors on and no tracker named, it is Boogle.
     *
     * @return array{0: bool, 1: string}
     */
    protected function errorsWithTracker(bool $errors, bool $boogle, string $provider): array
    {
        if ($boogle && ! $errors) {
            return [true, 'boogle'];
        }

        return [$errors, $errors && $provider === '' ? 'boogle' : $provider];
    }

    /**
     * @return array{
     *     effort: string,
     *     backlog: string,
     *     git_mode: string,
     *     testing: string,
     *     account: string,
     *     quality_scope: string,
     *     auto_approve: bool,
     *     lucille: bool,
     *     decision_log: bool,
     *     code_history: bool,
     *     traceability_comments: bool,
     *     comments: bool,
     *     api_auth: bool,
     *     security_scan: bool,
     *     aikido: bool,
     *     security: bool,
     *     security_provider: string,
     *     errors: bool,
     *     boogle: bool,
     *     github: bool,
     *     gitlab: bool,
     *     bitbucket: bool,
     *     azure: bool,
     *     notifications: bool,
     *     notify_slack: bool,
     *     notify_discord: bool,
     *     notify_telegram: bool,
     *     release_mode: bool,
     *     project_docs: bool,
     *     prior_art: bool,
     *     hooks: bool,
     *     sprints: bool,
     *     public_roadmap: bool,
     *     errors_provider: string
     * }
     */
    public function defaultSettings(): array
    {
        $defaults = config('larapilot.settings', []);
        $boolDefaults = $this->booleanSettingDefaults();

        $settings = [
            'effort' => (string) ($defaults['effort'] ?? 'STANDARD'),
            'backlog' => (string) ($defaults['backlog'] ?? 'STANDARD'),
            'git_mode' => (string) ($defaults['git_mode'] ?? 'GITFLOW'),
            'testing' => (string) ($defaults['testing'] ?? 'NORMAL'),
            'account' => $this->normalizeAccount($defaults['account'] ?? 'NONE'),
            'quality_scope' => $this->normalizeQualityScope($defaults['quality_scope'] ?? 'ALL'),
        ];

        foreach ($boolDefaults as $key => $default) {
            $settings[$key] = $this->yesNoToBool($defaults[$key] ?? $default, $default);
        }

        $settings['errors_provider'] = strtolower(trim((string) ($defaults['errors_provider'] ?? '')));
        $settings['security_provider'] = strtolower(trim((string) ($defaults['security_provider'] ?? '')));

        return $settings;
    }

    /**
     * Boolean settings and their default when unset / empty.
     *
     * @return array<string, bool>
     */
    public function booleanSettingDefaults(): array
    {
        return [
            'auto_approve' => false,
            'lucille' => true,
            'decision_log' => true,
            'code_history' => false,
            'traceability_comments' => true,
            'api_auth' => false,
            'security_scan' => false,
            'aikido' => false,
            'security' => false,
            'errors' => false,
            'boogle' => false,
            'github' => false,
            'gitlab' => false,
            'bitbucket' => false,
            'azure' => false,
            'notifications' => false,
            'notify_slack' => false,
            'notify_discord' => false,
            'notify_telegram' => false,
            'release_mode' => false,
            'project_docs' => false,
            'prior_art' => true,
            'hooks' => false,
            // Two-week sprints on the Board, the Plan, and in planning — OFF by default.
            'sprints' => false,
            // A public product roadmap at a token link — OFF by default.
            'public_roadmap' => false,
        ];
    }

    /**
     * Persist one or more project settings into `.larapilot/config.yaml` without
     * wiping unrelated top-level keys the user may have added.
     *
     * @param  array<string, string|bool>  $partial
     * @return array{
     *     effort: string,
     *     backlog: string,
     *     git_mode: string,
     *     testing: string,
     *     auto_approve: string,
     *     lucille: string,
     *     decision_log: string,
     *     code_history: string,
     *     traceability_comments: string,
     *     comments: string,
     *     api_auth: string,
     *     security_scan: string,
     *     aikido: string,
     *     security: string,
     *     security_provider: string,
     *     errors: string,
     *     boogle: string,
     *     github: string,
     *     gitlab: string,
     *     bitbucket: string,
     *     azure: string,
     *     notifications: string,
     *     notify_slack: string,
     *     notify_discord: string,
     *     notify_telegram: string,
     *     errors_provider: string
     * }
     */
    public function updateSettings(array $partial): array
    {
        $path = $this->configPath();

        if (! is_file($path)) {
            $this->writeProjectConfig();
        }

        $parsed = Yaml::parseFile($path);
        $existing = is_array($parsed) ? $parsed : [];

        $current = is_array($existing['settings'] ?? null) ? $existing['settings'] : [];
        $settings = array_replace($this->defaultSettings(), array_intersect_key($current, $this->defaultSettings()));
        $boolDefaults = $this->booleanSettingDefaults();

        foreach ($boolDefaults as $key => $default) {
            $settings[$key] = $this->yesNoToBool($settings[$key] ?? $default, $default);
        }

        [$settings['errors'], $settings['errors_provider']] = $this->errorsWithTracker(
            $settings['errors'],
            $settings['boogle'],
            $settings['errors_provider']
        );

        [$settings['security'], $settings['security_provider']] = $this->securityWithProvider(
            $settings['security'],
            $settings['aikido'],
            strtolower(trim((string) $settings['security_provider']))
        );

        // Selecting ECO turns Lucille off unless the caller also sets lucille
        // explicitly (re-enable with settings-set --lucille=YES while staying on ECO).
        if (($partial['effort'] ?? null) === 'ECO' && ! array_key_exists('lucille', $partial)) {
            $partial['lucille'] = false;
        }

        foreach ($partial as $key => $value) {
            if (! array_key_exists($key, $this->defaultSettings())) {
                continue;
            }

            if (array_key_exists($key, $boolDefaults)) {
                $settings[$key] = $this->yesNoToBool($value, $boolDefaults[$key]);

                continue;
            }

            if ($key === 'errors_provider' || $key === 'security_provider') {
                $settings[$key] = strtolower(trim((string) $value));

                continue;
            }

            $settings[$key] = match ($key) {
                'account' => $this->normalizeAccount($value),
                'quality_scope' => $this->normalizeQualityScope($value),
                default => $value,
            };
        }

        if (array_key_exists('boogle', $partial)) {
            if ($settings['boogle'] === true) {
                // `--boogle=YES` is `--errors=YES --errors-provider=boogle`.
                $settings['errors'] = true;
                $settings['errors_provider'] = 'boogle';
            } elseif (! array_key_exists('errors', $partial) && in_array($settings['errors_provider'], ['', 'boogle'], true)) {
                // `--boogle=NO` turns the errors off when Boogle was the tracker.
                $settings['errors'] = false;
            }
        }

        if ($settings['errors'] === true && $settings['errors_provider'] === '') {
            $settings['errors_provider'] = 'boogle';
        }

        // `boogle` is the old name of errors=YES with provider boogle,
        // and is kept in step with them for the projects that read it.
        $settings['boogle'] = $settings['errors'] === true && $settings['errors_provider'] === 'boogle';

        if (array_key_exists('aikido', $partial)) {
            if ($settings['aikido'] === true) {
                // `--aikido=YES` is `--security=YES --security-provider=aikido`.
                $settings['security'] = true;
                $settings['security_provider'] = 'aikido';
            } elseif (! array_key_exists('security', $partial) && in_array($settings['security_provider'], ['', 'aikido'], true)) {
                $settings['security'] = false;
            }
        } elseif (array_key_exists('security_provider', $partial) && $settings['security_provider'] !== '' && ! array_key_exists('security', $partial)) {
            // Naming a scanner turns the findings on.
            $settings['security'] = true;
        }

        if ($settings['security'] === true && $settings['security_provider'] === '') {
            $settings['security_provider'] = 'aikido';
        }

        // `aikido` is the old name of security=YES with provider aikido.
        $settings['aikido'] = $settings['security'] === true && $settings['security_provider'] === 'aikido';

        $existing['settings'] = $settings;

        AtomicFile::write(
            $path,
            Yaml::dump($existing, 4, 2, Yaml::DUMP_MULTI_LINE_LITERAL_BLOCK)
        );

        $this->resolved = null;

        return $this->settings();
    }

    public function autoApproveEnabled(): bool
    {
        return $this->settings()['auto_approve'] === 'YES';
    }

    /**
     * Lucille · Project tracking is ON by default at every skill level. Only an explicit
     * `settings.lucille: false` / `NO` excludes her.
     */
    public function lucilleEnabled(): bool
    {
        return $this->settings()['lucille'] === 'YES';
    }

    /**
     * Decision journal + regression guard (`.larapilot/decisions.yaml`) — ON by default.
     * Only an explicit `settings.decision_log: false` / `NO` disables it.
     */
    public function decisionLogEnabled(): bool
    {
        return $this->settings()['decision_log'] === 'YES';
    }

    /**
     * Per spec/task code change history (`.larapilot/code-history.yaml`) — OFF by default.
     */
    public function codeHistoryEnabled(): bool
    {
        return $this->settings()['code_history'] === 'YES';
    }

    /**
     * Spec/task and technical-documentation PHPDoc on methods — ON by default.
     */
    public function traceabilityCommentsEnabled(): bool
    {
        return $this->settings()['traceability_comments'] === 'YES';
    }

    /**
     * Semver release ledger + Gitflow release branches — OFF by default.
     */
    public function releaseModeEnabled(): bool
    {
        return $this->settings()['release_mode'] === 'YES';
    }

    /**
     * Living project handbook in `.larapilot/docs/handbook/` — OFF by default.
     */
    public function projectDocsEnabled(): bool
    {
        return $this->settings()['project_docs'] === 'YES';
    }

    /**
     * Prior-art search for existing open-source / packaged solutions at inception — ON by default.
     * Only an explicit `settings.prior_art: false` / `NO` skips the round.
     */
    public function priorArtEnabled(): bool
    {
        return $this->settings()['prior_art'] === 'YES';
    }

    /**
     * Workflow hooks from `.larapilot/hooks.yaml` — OFF by default. The
     * machine-level switch `LARAPILOT_HOOKS_ENABLED` is applied by the hook
     * service, not here: this is what the project chose.
     */
    public function hooksEnabled(): bool
    {
        return $this->settings()['hooks'] === 'YES';
    }

    /**
     * Whether the Board, the Plan, and planning split the work into
     * two-week sprints.
     */
    public function sprintsEnabled(): bool
    {
        return $this->settings()['sprints'] === 'YES';
    }

    /**
     * Whether a public product roadmap is served at its token link.
     */
    public function publicRoadmapEnabled(): bool
    {
        return $this->settings()['public_roadmap'] === 'YES';
    }

    /**
     * Where the workflow hooks are defined (`paths.hooks`).
     */
    public function hooksPath(): string
    {
        return $this->absolutePath($this->resolve()['paths']['hooks'] ?? '.larapilot/hooks.yaml');
    }

    /**
     * Account mode for Economics quotes — NONE | FREELANCE | COMPANY.
     */
    public function accountMode(): string
    {
        return $this->normalizeAccount($this->settings()['account'] ?? 'NONE');
    }

    /**
     * Whether the Economics dashboard and tax engine are active.
     */
    public function accountEnabled(): bool
    {
        return $this->accountMode() !== 'NONE';
    }

    /**
     * Require the API token on every `/larapilot/api/*` request on a
     * developer's machine too — OFF by default. Outside `local` the token is
     * required whatever this says; when ON the API is closed in `local` as
     * well until a token exists. Never affects the dashboard UI or MCP.
     */
    public function apiAuthEnabled(): bool
    {
        return $this->settings()['api_auth'] === 'YES';
    }

    /**
     * Fold a static security scan (andreapollastri/checkpoint) into
     * `/larapilot-review` and the pre-ship gate — OFF by default. When ON the
     * review skill runs `php artisan checkpoint:scan` if the package is present
     * and treats FAIL findings as review blockers; when the package is missing
     * it reminds the user to `composer require --dev andreapollastri/checkpoint`.
     */
    public function securityScanEnabled(): bool
    {
        return $this->settings()['security_scan'] === 'YES';
    }

    /**
     * Read the security findings of this repository from the scanner the
     * project chose — Aikido or Hackly — OFF by default. When ON,
     * `/larapilot-security` downloads the open findings and hands them to
     * triage, and the ship gate stops on the ones nobody decided about.
     */
    public function securityEnabled(): bool
    {
        return $this->settings()['security'] === 'YES';
    }

    /**
     * The scanner the findings are read from — `aikido` or `hackly` — or
     * an empty string when the findings are off.
     */
    public function securityProvider(): string
    {
        $settings = $this->settings();

        return $settings['security'] === 'YES' ? $settings['security_provider'] : '';
    }

    /**
     * The scanners Larapilot reads, as `settings.security_provider` names them.
     *
     * @return list<string>
     */
    public function allowedSecurityProviders(): array
    {
        return ['aikido', 'hackly'];
    }

    /**
     * @return list<string>
     */
    public function allowedSecurityModes(): array
    {
        return $this->allowedYesNoModes();
    }

    /**
     * The findings are read from Aikido.
     */
    public function aikidoEnabled(): bool
    {
        return $this->securityProvider() === 'aikido';
    }

    /**
     * The findings are read from Hackly (https://hackly.web.ap.it), the
     * self-hosted scanner of the team.
     */
    public function hacklyEnabled(): bool
    {
        return $this->securityProvider() === 'hackly';
    }

    /**
     * Read the errors of production from the tracker the project chose —
     * OFF by default. `boogle` is the name the setting had when Boogle
     * was the only tracker, and still turns it on.
     */
    public function errorsEnabled(): bool
    {
        return $this->settings()['errors'] === 'YES';
    }

    /**
     * The trackers Larapilot can read, as `settings.errors_provider`
     * names them.
     *
     * @return list<string>
     */
    public function allowedErrorsProviders(): array
    {
        return ['boogle', 'sentry', 'bugsnag', 'flare', 'datadog', 'rollbar', 'honeybadger', 'cloudwatch'];
    }

    /**
     * @return list<string>
     */
    public function allowedErrorsModes(): array
    {
        return $this->allowedYesNoModes();
    }

    /**
     * The tracker the project chose, as it was written — `boogle` when
     * none was named, since Boogle was the only tracker before 4.1.3.
     */
    public function errorsProvider(): string
    {
        $provider = $this->settings()['errors_provider'];

        return $provider !== '' ? $provider : 'boogle';
    }

    /**
     * @deprecated Use errorsEnabled(): the errors may come from another tracker.
     */
    public function boogleEnabled(): bool
    {
        return $this->errorsEnabled();
    }

    /**
     * Optional GitHub remote integration via `gh` — OFF by default.
     */
    public function githubEnabled(): bool
    {
        return $this->settings()['github'] === 'YES';
    }

    /**
     * Optional GitLab remote integration via `glab` — OFF by default.
     */
    public function gitlabEnabled(): bool
    {
        return $this->settings()['gitlab'] === 'YES';
    }

    /**
     * Optional Bitbucket remote integration — OFF by default.
     */
    public function bitbucketEnabled(): bool
    {
        return $this->settings()['bitbucket'] === 'YES';
    }

    /**
     * Optional Azure DevOps (Azure Repos) remote integration — OFF by default.
     */
    public function azureEnabled(): bool
    {
        return $this->settings()['azure'] === 'YES';
    }

    /**
     * Master switch for chat notifications — OFF by default.
     */
    public function notificationsEnabled(): bool
    {
        return $this->settings()['notifications'] === 'YES';
    }

    public function notifySlackEnabled(): bool
    {
        return $this->notificationsEnabled() && $this->settings()['notify_slack'] === 'YES';
    }

    public function notifyDiscordEnabled(): bool
    {
        return $this->notificationsEnabled() && $this->settings()['notify_discord'] === 'YES';
    }

    public function notifyTelegramEnabled(): bool
    {
        return $this->notificationsEnabled() && $this->settings()['notify_telegram'] === 'YES';
    }

    /**
     * Settings keys that exist in the package defaults but are missing from
     * the on-disk `.larapilot/config.yaml` — typically after a package
     * upgrade introduced a new setting. Runtime falls back to defaults, but
     * doctor/update surface the drift so the file can be refreshed.
     *
     * @return list<string>
     */
    public function missingSettingKeys(): array
    {
        if (! $this->hasProjectConfig()) {
            return [];
        }

        $parsed = Yaml::parseFile($this->configPath());
        $settings = is_array($parsed) && is_array($parsed['settings'] ?? null) ? $parsed['settings'] : [];

        return array_values(array_diff(
            array_keys($this->defaultSettings()),
            array_keys($settings)
        ));
    }

    /**
     * Whether every persisted setting value is within its allowed list.
     */
    public function settingsValid(): bool
    {
        $settings = $this->settings();

        $ok = in_array($settings['effort'], $this->allowedEfforts(), true)
            && in_array($settings['backlog'], $this->allowedBacklogModes(), true)
            && in_array($settings['git_mode'], $this->allowedGitModes(), true)
            && in_array($settings['testing'], $this->allowedTestingModes(), true)
            && in_array($settings['account'], $this->allowedAccountModes(), true)
            && in_array($settings['quality_scope'], $this->allowedQualityScopes(), true);

        foreach (array_keys($this->booleanSettingDefaults()) as $key) {
            if (! in_array($settings[$key] ?? null, $this->allowedYesNoModes(), true)) {
                return false;
            }
        }

        return $ok;
    }

    /**
     * @param  bool  $defaultWhenEmpty  Fallback when the value is empty/unknown
     */
    protected function normalizeYesNo(mixed $value, bool $defaultWhenEmpty): string
    {
        return $this->yesNoToBool($value, $defaultWhenEmpty) ? 'YES' : 'NO';
    }

    /**
     * @param  bool  $defaultWhenEmpty  Fallback when the value is empty/unknown
     */
    protected function yesNoToBool(mixed $value, bool $defaultWhenEmpty): bool
    {
        if (is_bool($value)) {
            return $value;
        }

        $normalized = strtoupper(trim((string) $value));

        if ($normalized === '') {
            return $defaultWhenEmpty;
        }

        if (in_array($normalized, ['YES', 'SI', 'TRUE', 'ON', '1', 'ACTIVE', 'ENABLED'], true)) {
            return true;
        }

        if (in_array($normalized, ['NO', 'FALSE', 'OFF', '0', 'EXCLUDED', 'EXCLUDE', 'DISABLED'], true)) {
            return false;
        }

        return $defaultWhenEmpty;
    }

    /** @deprecated Use yesNoToBool() */
    protected function autoApproveToBool(mixed $value): bool
    {
        return $this->yesNoToBool($value, false);
    }

    /**
     * @return list<string>
     */
    public function allowedEfforts(): array
    {
        return ['ECO', 'STANDARD', 'MAX'];
    }

    /**
     * @return list<string>
     */
    public function allowedBacklogModes(): array
    {
        return ['LEAN', 'STANDARD', 'GRANULAR'];
    }

    /**
     * @return list<string>
     */
    public function allowedGitModes(): array
    {
        return ['NO_GITFLOW', 'GITFLOW', 'GITFLOW_PUSH'];
    }

    /**
     * @return list<string>
     */
    public function allowedTestingModes(): array
    {
        return ['MINIMAL', 'NORMAL', 'BEST'];
    }

    /**
     * What `larapilot:quality` checks: the whole repository, or the files
     * the branch changed — the way into a codebase that was never formatted.
     *
     * @return list<string>
     */
    public function allowedQualityScopes(): array
    {
        return ['ALL', 'CHANGED'];
    }

    public function qualityScope(): string
    {
        return $this->settings()['quality_scope'];
    }

    public function normalizeQualityScope(mixed $value): string
    {
        $scope = strtoupper(trim((string) $value));

        return in_array($scope, $this->allowedQualityScopes(), true) ? $scope : 'ALL';
    }

    /**
     * @return list<string>
     */
    public function allowedAccountModes(): array
    {
        return ['NONE', 'FREELANCE', 'COMPANY'];
    }

    public function normalizeAccount(mixed $value): string
    {
        if (is_bool($value)) {
            return $value ? 'FREELANCE' : 'NONE';
        }

        $normalized = strtoupper(trim((string) $value));
        $normalized = str_replace(['-', ' ', '/'], '_', $normalized);
        $normalized = (string) preg_replace('/_+/', '_', $normalized);
        $normalized = trim($normalized, '_');

        $aliases = [
            'OFF' => 'NONE',
            'NO' => 'NONE',
            'FALSE' => 'NONE',
            'DISABLED' => 'NONE',
            '0' => 'NONE',
            'SOLE' => 'FREELANCE',
            'SOLE_TRADER' => 'FREELANCE',
            'PIVA' => 'FREELANCE',
            'PARTITA_IVA' => 'FREELANCE',
            'IVA' => 'FREELANCE',
            'FORFETTARIO' => 'FREELANCE',
            'INDIPENDENTE' => 'FREELANCE',
            'SRL' => 'COMPANY',
            'SRLS' => 'COMPANY',
            'SPA' => 'COMPANY',
            'LTD' => 'COMPANY',
            'GMBH' => 'COMPANY',
            'LLC' => 'COMPANY',
            'SOCIETA' => 'COMPANY',
            'CORPORATE' => 'COMPANY',
        ];

        $mapped = $aliases[$normalized] ?? $normalized;

        return in_array($mapped, $this->allowedAccountModes(), true) ? $mapped : 'NONE';
    }

    /**
     * @return list<string>
     */
    public function allowedYesNoModes(): array
    {
        return ['YES', 'NO'];
    }

    /**
     * @return list<string>
     */
    public function allowedAutoApproveModes(): array
    {
        return $this->allowedYesNoModes();
    }

    /**
     * @return list<string>
     */
    public function allowedLucilleModes(): array
    {
        return $this->allowedYesNoModes();
    }

    /**
     * @return list<string>
     */
    public function allowedDecisionLogModes(): array
    {
        return $this->allowedYesNoModes();
    }

    /**
     * @return list<string>
     */
    public function allowedCodeHistoryModes(): array
    {
        return $this->allowedYesNoModes();
    }

    /**
     * @return list<string>
     */
    public function allowedTraceabilityCommentsModes(): array
    {
        return $this->allowedYesNoModes();
    }

    /**
     * @return list<string>
     */
    public function allowedApiAuthModes(): array
    {
        return $this->allowedYesNoModes();
    }

    /**
     * @return list<string>
     */
    public function allowedSecurityScanModes(): array
    {
        return $this->allowedYesNoModes();
    }

    /**
     * @return list<string>
     */
    public function allowedHooksModes(): array
    {
        return $this->allowedYesNoModes();
    }

    /**
     * @return list<string>
     */
    public function allowedSprintsModes(): array
    {
        return $this->allowedYesNoModes();
    }

    /**
     * @return list<string>
     */
    public function allowedPublicRoadmapModes(): array
    {
        return $this->allowedYesNoModes();
    }

    /**
     * @return list<string>
     */
    public function allowedAikidoModes(): array
    {
        return $this->allowedYesNoModes();
    }

    /**
     * @return list<string>
     */
    public function allowedBoogleModes(): array
    {
        return $this->allowedYesNoModes();
    }

    /**
     * @return list<string>
     */
    public function allowedGithubModes(): array
    {
        return $this->allowedYesNoModes();
    }

    /**
     * @return list<string>
     */
    public function allowedGitlabModes(): array
    {
        return $this->allowedYesNoModes();
    }

    /**
     * @return list<string>
     */
    public function allowedBitbucketModes(): array
    {
        return $this->allowedYesNoModes();
    }

    /**
     * @return list<string>
     */
    public function allowedAzureModes(): array
    {
        return $this->allowedYesNoModes();
    }

    /**
     * @return list<string>
     */
    public function allowedNotificationsModes(): array
    {
        return $this->allowedYesNoModes();
    }

    /**
     * @return list<string>
     */
    public function allowedNotifyChannelModes(): array
    {
        return $this->allowedYesNoModes();
    }

    /**
     * @return list<string>
     */
    public function allowedReleaseModeModes(): array
    {
        return $this->allowedYesNoModes();
    }

    /**
     * @return list<string>
     */
    public function allowedProjectDocsModes(): array
    {
        return $this->allowedYesNoModes();
    }

    /**
     * @return list<string>
     */
    public function allowedPriorArtModes(): array
    {
        return $this->allowedYesNoModes();
    }

    public function absolutePath(string $relative): string
    {
        if (str_starts_with($relative, '/') || preg_match('/^[A-Za-z]:[\\\\\\/]/', $relative) === 1) {
            return $relative;
        }

        return rtrim($this->projectRoot(), '/').'/'.ltrim($relative, '/');
    }

    /**
     * Make sure the project `.gitignore` lists an entry, with a comment line
     * above it. Best-effort: false when it was already there or the file
     * cannot be written.
     */
    public function ensureGitignored(string $entry, string $comment): bool
    {
        $gitignore = rtrim($this->projectRoot(), '/\\').'/.gitignore';
        $existing = is_file($gitignore) ? (string) file_get_contents($gitignore) : '';

        foreach (preg_split('/\r\n|\r|\n/', $existing) ?: [] as $line) {
            if (trim($line) === $entry || '/'.trim($line) === $entry) {
                return false;
            }
        }

        $prefix = ($existing !== '' && ! str_ends_with($existing, "\n")) ? "\n" : '';

        return @file_put_contents($gitignore, $existing.$prefix."\n# ".$comment."\n".$entry."\n") !== false;
    }

    /**
     * The payload files the skills write under `.larapilot/` and delete once
     * a command has read them. A skill cut short leaves one behind: it is
     * never committed.
     *
     * Beside a file that was written stays its lock, which is empty.
     */
    public function ignoreTemporaryFiles(): bool
    {
        $payloads = $this->ensureGitignored('/.larapilot/tmp-*', 'Larapilot skill payloads (.larapilot/tmp-*) — temporary, never commit');
        $locks = $this->ensureGitignored('/.larapilot/**/*.lock', 'Larapilot locks: they keep two commands from writing a file together, never commit');

        return $payloads || $locks;
    }

    /**
     * How an agent runs Artisan here: `LARAPILOT_ARTISAN`, else Sail when
     * Boost was set up for it, else through the local environment this
     * process runs in — DDEV, Lando, Yerd — else `php artisan`.
     */
    public function artisanCommand(): string
    {
        $configured = trim((string) config('larapilot.artisan', ''));

        if ($configured !== '') {
            return $configured;
        }

        $boost = rtrim($this->projectRoot(), '/\\').'/boost.json';
        $decoded = is_file($boost) ? json_decode((string) file_get_contents($boost), true) : null;

        if (is_array($decoded) && ($decoded['sail'] ?? false) === true) {
            $sail = trim((string) config('boost.executable_paths.sail', '')) ?: 'vendor/bin/sail';

            return $sail.' artisan';
        }

        return ($this->localEnvironment()->phpCommand(rtrim($this->projectRoot(), '/\\')) ?? 'php').' artisan';
    }

    /**
     * Whether the envelopes give paths relative to the project root. `auto`
     * says yes when Artisan runs in a container — through a command other
     * than `php artisan`, or inside Sail, DDEV, Lando — and the agent reads
     * the files from the host, where `/var/www/html` does not exist.
     */
    public function agentPathsRelative(): bool
    {
        $mode = strtolower(trim((string) config('larapilot.agent_paths', 'auto')));

        if ($mode === 'relative' || $mode === 'absolute') {
            return $mode === 'relative';
        }

        if (getenv('REMOTE_CONTAINERS') === 'true') {
            // A dev container: the agent runs in there too.
            return false;
        }

        $local = $this->localEnvironment();

        if ($local->container($local->running())) {
            return true;
        }

        // Yerd runs on the machine itself: the paths are the same for all.
        return ! in_array($this->artisanCommand(), ['php artisan', 'yerd exec php artisan'], true);
    }

    protected function localEnvironment(): LocalEnvironment
    {
        return app(LocalEnvironment::class);
    }

    /**
     * A value of an envelope with the project root taken out of every path
     * it holds, when the envelopes speak in relative paths: the root itself
     * becomes `.`.
     */
    public function forAgent(mixed $value): mixed
    {
        if (is_array($value)) {
            return array_map(fn (mixed $item): mixed => $this->forAgent($item), $value);
        }

        if (! is_string($value) || $value === '') {
            return $value;
        }

        $root = rtrim($this->projectRoot(), '/\\');

        if ($value === $root || $value === $root.'/') {
            return '.';
        }

        return str_contains($value, $root.'/') ? str_replace($root.'/', '', $value) : $value;
    }

    public function relativePath(string $absolute): string
    {
        $root = rtrim($this->projectRoot(), '/').'/';

        return str_starts_with($absolute, $root)
            ? substr($absolute, strlen($root))
            : $absolute;
    }

    /**
     * @return array<string, mixed>
     */
    public function defaults(): array
    {
        return [
            'connector' => config('larapilot.connector', 'file'),
            'settings' => $this->defaultSettings(),
            'frontend' => $this->defaultFrontend(),
            'paths' => config('larapilot.paths'),
            'workflow' => config('larapilot.workflow'),
            'file' => config('larapilot.file'),
        ];
    }

    /**
     * @return list<string> Absolute workspace directory paths created on install.
     */
    public function workspaceDirectoryPaths(): array
    {
        $config = $this->resolve();
        $designSystemsRoot = $this->absolutePath($config['paths']['design_systems'] ?? '.larapilot/design-systems/');
        $designSystems = [];

        foreach (MockupAssetResolver::PACKAGED as $slug) {
            $designSystems[] = $designSystemsRoot.'/'.$slug;
            $designSystems[] = $designSystemsRoot.'/'.$slug.'/html';
        }

        return array_values(array_unique([
            dirname($this->configPath()),
            dirname($this->absolutePath($config['file']['backlog'] ?? '.larapilot/backlog.yaml')),
            $this->absolutePath($config['file']['specs'] ?? '.larapilot/specs/'),
            $this->absolutePath($config['file']['planning'] ?? '.larapilot/plans/'),
            $this->absolutePath($config['paths']['mockups'] ?? '.larapilot/mockups/'),
            $this->absolutePath($config['paths']['test_results'] ?? '.larapilot/docs/test-results/'),
            $this->absolutePath($config['paths']['review'] ?? '.larapilot/docs/review/'),
            $this->absolutePath($config['paths']['security'] ?? '.larapilot/docs/security/'),
            $this->absolutePath($config['paths']['launch'] ?? '.larapilot/docs/launch/'),
            $this->absolutePath($config['paths']['support'] ?? '.larapilot/docs/support/'),
            $this->absolutePath($config['paths']['dev_docs'] ?? '.larapilot/docs/devs/'),
            $this->absolutePath($config['paths']['client_materials'] ?? '.larapilot/client-materials/'),
            $this->absolutePath($config['paths']['legacy'] ?? '.larapilot/legacy/'),
            $this->absolutePath($config['paths']['research'] ?? '.larapilot/research/'),
            $this->absolutePath($config['paths']['research'] ?? '.larapilot/research/').'/reference-products',
            $this->absolutePath($config['paths']['design_systems'] ?? '.larapilot/design-systems/'),
            ...$designSystems,
            $this->absolutePath($config['paths']['usage'] ?? '.larapilot/usage/'),
            dirname($this->absolutePath($config['paths']['prd'] ?? '.larapilot/docs/PRD.md')),
            $this->absolutePath('.larapilot/brand/'),
            dirname($this->absolutePath($config['paths']['releases'] ?? '.larapilot/releases.yaml')),
            $this->absolutePath($config['paths']['project_docs'] ?? self::PROJECT_DOCS_PATH),
            $this->absolutePath($config['paths']['custom_skills'] ?? '.larapilot/skills/'),
        ]));
    }

    public function ensureDirectories(): void
    {
        foreach ($this->workspaceDirectoryPaths() as $path) {
            if (! is_dir($path)) {
                mkdir($path, 0755, true);
            }
        }

        $this->ensureIntakeReadmes();
        $this->ensureDevDocsScaffold();
        $this->ensureProjectDocsScaffold();
        $this->ensureHooksScaffold();
        $this->ensureGitkeeps();
    }

    public function ensureGitkeeps(): void
    {
        foreach ($this->workspaceDirectoryPaths() as $directory) {
            $gitkeep = rtrim($directory, '/\\').DIRECTORY_SEPARATOR.'.gitkeep';

            if (! is_file($gitkeep)) {
                AtomicFile::write($gitkeep, '');
            }
        }
    }

    public function ensureIntakeReadmes(): void
    {
        $intakeReadmes = [
            '.larapilot/client-materials/README.md' => 'client-materials/README.md',
            '.larapilot/legacy/README.md' => 'legacy/README.md',
            '.larapilot/research/README.md' => 'research/README.md',
            '.larapilot/usage/README.md' => 'usage/README.md',
        ];

        foreach ($intakeReadmes as $projectRelative => $packageRelative) {
            $target = $this->absolutePath($projectRelative);
            $source = dirname(__DIR__, 2).'/resources/larapilot/'.$packageRelative;

            if (! is_file($target) && is_file($source)) {
                AtomicFile::write($target, (string) file_get_contents($source));
            }
        }
    }

    /**
     * Seed the developer domain docs folder with its contract (README) and
     * the per-domain skeleton (TEMPLATE.md). Both are scaffolding: written
     * once, never overwritten, so a project can adapt them.
     */
    public function ensureDevDocsScaffold(): void
    {
        $config = $this->resolve();
        $directory = rtrim(
            $this->absolutePath($config['paths']['dev_docs'] ?? '.larapilot/docs/devs/'),
            '/\\'
        );

        foreach (['README.md', 'TEMPLATE.md'] as $filename) {
            $target = $directory.DIRECTORY_SEPARATOR.$filename;
            $source = dirname(__DIR__, 2).'/resources/larapilot/dev-docs/'.$filename;

            if (! is_file($target) && is_file($source)) {
                AtomicFile::write($target, (string) file_get_contents($source));
            }
        }
    }

    public function projectDocsDirectory(): string
    {
        return rtrim(
            $this->absolutePath($this->resolve()['paths']['project_docs'] ?? self::PROJECT_DOCS_PATH),
            '/\\'
        );
    }

    /**
     * Seed the handbook folder with a README that says what the folder is for while
     * `project_docs` is off. Written once, never overwritten: the bootstrap
     * replaces it with the handbook index.
     */
    public function ensureProjectDocsScaffold(): void
    {
        $target = $this->projectDocsDirectory().DIRECTORY_SEPARATOR.'README.md';
        $source = $this->projectDocsReadmeStub();

        if (! is_file($target) && is_file($source)) {
            AtomicFile::write($target, (string) file_get_contents($source));
        }
    }

    /**
     * Seed `.larapilot/hooks.yaml` with every event listed and every example
     * commented out, so turning `hooks` on runs nothing until a hook is
     * written. Written once, never overwritten: the file belongs to the team.
     */
    public function ensureHooksScaffold(): void
    {
        $target = $this->hooksPath();
        $source = dirname(__DIR__, 2).'/resources/larapilot/hooks.yaml.stub';

        if (! is_file($target) && is_file($source)) {
            AtomicFile::write($target, (string) file_get_contents($source));
        }
    }

    protected function projectDocsReadmeStub(): string
    {
        return dirname(__DIR__, 2).'/resources/larapilot/handbook/README.md';
    }

    /**
     * Move a handbook written in `_project_docs/` into `.larapilot/docs/handbook/`, point
     * `paths.project_docs` at it, and drop the old folder once it is empty.
     * A file the new folder already holds is never overwritten — except the
     * untouched README stub, which the old index replaces — and stays behind
     * in `_project_docs/` for a person to reconcile. Null when the project
     * has no `_project_docs/` folder.
     *
     * @return array{from: string, to: string, moved: list<string>, kept: list<string>, removed: bool}|null
     */
    public function migrateLegacyProjectDocs(): ?array
    {
        $this->forgetLegacyProjectDocsPath();

        $legacy = $this->absolutePath(rtrim(self::LEGACY_PROJECT_DOCS_PATH, '/'));

        if (! is_dir($legacy)) {
            return null;
        }

        $target = $this->projectDocsDirectory();
        $stub = is_file($this->projectDocsReadmeStub()) ? (string) file_get_contents($this->projectDocsReadmeStub()) : null;
        $moved = [];
        $kept = [];

        foreach (File::allFiles($legacy, true) as $file) {
            $relative = str_replace('\\', '/', $file->getRelativePathname());

            if (basename($relative) === '.gitkeep') {
                continue;
            }

            $destination = $target.DIRECTORY_SEPARATOR.$relative;
            $replacesStub = $relative === 'README.md'
                && is_file($destination)
                && (string) file_get_contents($destination) === $stub;

            if (is_file($destination) && ! $replacesStub) {
                $kept[] = $relative;

                continue;
            }

            File::ensureDirectoryExists(dirname($destination));
            File::move($file->getPathname(), $destination);
            $moved[] = $relative;
        }

        sort($moved);
        sort($kept);

        return [
            'from' => $this->relativePath($legacy).'/',
            'to' => $this->relativePath($target).'/',
            'moved' => $moved,
            'kept' => $kept,
            'removed' => $this->removeEmptyDirectory($legacy),
        ];
    }

    /**
     * Rewrite a config that still names `_project_docs/`. The resolver already
     * reads it as the new folder; this keeps the file honest.
     */
    protected function forgetLegacyProjectDocsPath(): void
    {
        $path = $this->configPath();

        if (! is_file($path)) {
            return;
        }

        $parsed = Yaml::parseFile($path);

        if (! is_array($parsed) || ! is_array($parsed['paths'] ?? null) || ! $this->isLegacyProjectDocsPath($parsed['paths']['project_docs'] ?? null)) {
            return;
        }

        $parsed['paths']['project_docs'] = self::PROJECT_DOCS_PATH;

        AtomicFile::write($path, Yaml::dump($parsed, 4, 2, Yaml::DUMP_MULTI_LINE_LITERAL_BLOCK));

        $this->resolved = null;
    }

    /**
     * Remove a directory tree that holds nothing but `.gitkeep` files.
     */
    protected function removeEmptyDirectory(string $directory): bool
    {
        $empty = true;

        foreach (scandir($directory) ?: [] as $entry) {
            if ($entry === '.' || $entry === '..' || $entry === '.gitkeep') {
                continue;
            }

            $path = $directory.DIRECTORY_SEPARATOR.$entry;

            if (! is_dir($path) || ! $this->removeEmptyDirectory($path)) {
                $empty = false;
            }
        }

        if (! $empty) {
            return false;
        }

        if (is_file($directory.DIRECTORY_SEPARATOR.'.gitkeep')) {
            unlink($directory.DIRECTORY_SEPARATOR.'.gitkeep');
        }

        return rmdir($directory);
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    public function writeProjectConfig(array $overrides = []): void
    {
        $config = array_replace_recursive($this->defaults(), $overrides);
        $this->ensureDirectories();

        AtomicFile::write(
            $this->configPath(),
            Yaml::dump($config, 4, 2, Yaml::DUMP_MULTI_LINE_LITERAL_BLOCK)
        );

        $this->resolved = null;
    }

    public function status(string $key): string
    {
        $config = $this->resolve();

        return Arr::get($config, "workflow.statuses.{$key}", strtoupper($key));
    }

    /**
     * Whether the mockup preview route may serve files in the current
     * environment. Never true in production.
     */
    public function mockupsBrowsable(): bool
    {
        return $this->devRouteBrowsable('mockups_route');
    }

    /**
     * Whether the workflow dashboard is served in the current environment:
     * everywhere but production, and in production only when
     * `LARAPILOT_FORCE_IN_PROD` is true. Who gets in once it is served is
     * the matter of `Auth\AccessPolicy`.
     */
    public function dashboardBrowsable(): bool
    {
        return $this->devRouteBrowsable('dashboard_route');
    }

    /**
     * Whether the dashboard is served in production, on the one switch
     * that opens it there: `LARAPILOT_FORCE_IN_PROD=true`. Every user then
     * signs in with a password and an authenticator.
     */
    public function dashboardForcedInProduction(): bool
    {
        return (bool) config('larapilot.dashboard_route.force_in_production', false);
    }

    /**
     * Whether the agent of the dashboard is served. It runs commands and
     * edits files, so with the setting left empty it is there on a
     * developer's own machine alone; `true` serves it wherever the dashboard
     * asks for a sign-in — and never in production, whatever the setting.
     */
    public function agentBrowsable(): bool
    {
        if (! $this->dashboardBrowsable() || app()->environment('production')) {
            return false;
        }

        $setting = config('larapilot.agent.enabled');

        if ($setting === null || $setting === '') {
            return app()->environment(['local', 'testing']);
        }

        return filter_var($setting, FILTER_VALIDATE_BOOL);
    }

    /**
     * Whether the dashboard file manager is available: wherever the
     * dashboard is, unless switched off. Outside a developer's machine the
     * dashboard asks for a sign-in, and the file manager is for admins.
     */
    public function fileManagerBrowsable(): bool
    {
        return $this->protectedToolBrowsable('file_manager');
    }

    /**
     * Whether the dashboard database viewer is available: wherever the
     * dashboard is, unless switched off. Admins and developers see it; in
     * production a developer sees the rows anonymized only.
     */
    public function databaseViewerBrowsable(): bool
    {
        return $this->protectedToolBrowsable('database_viewer');
    }

    /**
     * Whether the dashboard log viewer is available: wherever the
     * dashboard is, unless switched off. Admins and developers see it,
     * product managers outside production.
     */
    public function logViewerBrowsable(): bool
    {
        return $this->protectedToolBrowsable('log_viewer');
    }

    /**
     * Whether the Laravel page of the dashboard is available: wherever the
     * dashboard is, unless switched off. Admins and developers see it.
     */
    public function laravelViewerBrowsable(): bool
    {
        return $this->protectedToolBrowsable('laravel_viewer');
    }

    /**
     * Whether the outgoing mail (`mail`) or the dumps (`dumps`) are kept for
     * the Laravel page. Never where the page is not served. With the setting
     * left empty, only on a developer's own machine — and not while the
     * tests of the project run, which would fill the folder with theirs.
     */
    public function laravelViewerRecords(string $what): bool
    {
        $setting = config("larapilot.laravel_viewer.{$what}");
        $automatic = $setting === null || $setting === '';

        if ($automatic ? ! app()->environment(['local', 'development']) : ! filter_var($setting, FILTER_VALIDATE_BOOL)) {
            return false;
        }

        return $this->laravelViewerBrowsable();
    }

    /**
     * The gate the file manager, the database viewer, the log viewer, and
     * the Laravel page share: the dashboard is served and the tool is not
     * switched off. Outside a developer's machine the dashboard itself
     * asks for a sign-in, and the role decides the rest.
     */
    protected function protectedToolBrowsable(string $tool): bool
    {
        return $this->dashboardBrowsable() && (bool) config("larapilot.{$tool}.enabled", true);
    }

    /**
     * Whether mockup design-system assets may be served. Requires the
     * mockups route to be browsable and honors the dedicated
     * `mockup_assets_route` toggle/environments.
     */
    public function mockupAssetsBrowsable(): bool
    {
        return $this->mockupsBrowsable() && $this->devRouteBrowsable('mockup_assets_route');
    }

    protected function devRouteBrowsable(string $routeKey): bool
    {
        if (! config('larapilot.enabled', true) || ! config("larapilot.{$routeKey}.enabled", true)) {
            return false;
        }

        if (app()->environment('production')) {
            // The one switch that serves the dashboard — and with it the
            // mockups and the API — in production.
            return $this->dashboardForcedInProduction();
        }

        $allowed = config("larapilot.{$routeKey}.environments");

        if (is_array($allowed) && $allowed !== []) {
            return app()->environment($allowed);
        }

        return true;
    }
}
