<?php

declare(strict_types=1);

return [
    'enabled' => env('LARAPILOT_ENABLED', true),

    'data_directory' => base_path('.larapilot'),

    'connector' => env('LARAPILOT_CONNECTOR', 'file'),

    // How an agent runs Artisan in this project. Empty: `vendor/bin/sail artisan`
    // when Boost was set up for Sail (`"sail": true` in boost.json), the one of
    // the local environment that runs it (DDEV, Lando, Yerd), else `php artisan`.
    // Set it when the commands run anywhere else, e.g.
    // `docker compose exec app php artisan`. The Larapilot guideline and every
    // envelope carry it, so the skills run their commands through it.
    'artisan' => env('LARAPILOT_ARTISAN'),

    // The paths in the JSON envelopes: `absolute`, `relative` to the project
    // root, or `auto` — relative when Artisan runs through Sail or another
    // container, whose paths (`/var/www/html/...`) the agent on the host
    // cannot open.
    'agent_paths' => env('LARAPILOT_AGENT_PATHS', 'auto'),

    'settings' => [
        'effort' => 'STANDARD',
        'backlog' => 'STANDARD',
        'git_mode' => 'GITFLOW',
        'testing' => 'NORMAL',
        // Account mode — NONE, FREELANCE, or COMPANY. Unlocks /larapilot/economics
        // quotes calibrated to country tax (forfettario, SRL, Ltd, …).
        'account' => 'NONE',
        // What `larapilot:quality` checks — ALL (the whole repository) or CHANGED (the PHP
        // files the branch changed against its base, plus the working tree). CHANGED is
        // the way into a codebase that was never formatted; pair it with a PHPStan
        // baseline (`larapilot:quality --baseline`).
        'quality_scope' => 'ALL',
        'auto_approve' => false,
        // Lucille · Project tracking (usage ledger + schedule) is ON by default; set false to exclude explicitly.
        'lucille' => true,
        // Decision journal (.larapilot/decisions.yaml) — append-only log of every explicit user
        // choice across all phases, plus a regression guard that flags a new value when the same
        // topic already carries a recorded decision. ON by default; set false to disable.
        'decision_log' => true,
        // Code change history (.larapilot/code-history.yaml) — per spec/task list of files and line
        // ranges touched, derived from the task git commit. OFF by default; set true to enable.
        'code_history' => false,
        // PHPDoc traceability on methods written by Larapilot — spec/task title plus @see links
        // to technical documentation. ON by default; set false to keep generated code unannotated.
        'traceability_comments' => true,
        // Release mode — semver release ledger + Gitflow release branches. OFF by default.
        'release_mode' => false,
        // Living project handbook in .larapilot/docs/handbook/ — OFF by default.
        'project_docs' => false,
        // Prior-art search for existing open-source / packaged solutions at inception — ON by default.
        'prior_art' => true,
        // Workflow hooks (.larapilot/hooks.yaml) — the project's own commands and skills,
        // attached to the moments of the loop: plan saved, spec started, task done, review,
        // approval, rework, release, ship. A `before` hook that fails blocks the transition;
        // an `after` hook is reported. OFF by default; nothing runs until set true.
        'hooks' => false,
        // Two-week sprints on the Board, the Plan, and in planning — OFF by default.
        'sprints' => false,
        // A public product roadmap at a token link — OFF by default.
        'public_roadmap' => false,
        // Require the API token on every /larapilot/api/* request on a developer's
        // machine too — OFF by default. Outside `local` the token is always required:
        // this setting only closes the API in `local`/`testing`, where it is otherwise
        // open. The dashboard sign-in itself follows APP_ENV, not a setting (see
        // `dashboard_route` below).
        'api_auth' => false,
        // Fold a static security scan into /larapilot-review and the pre-ship gate — OFF by
        // default. When true, the review skill runs `php artisan checkpoint:scan` (from the
        // optional dev package andreapollastri/checkpoint) and treats FAIL findings as review
        // blockers; when the package is absent it points the user at `composer require --dev
        // andreapollastri/checkpoint`. Never runs the scanner automatically on its own.
        'security_scan' => false,
        // Read the security findings of this repository from a scanner — OFF by default.
        // When true, /larapilot-security downloads the open findings and hands each group to
        // /larapilot-triage, the ship gate stops on what nobody decided about, and
        // /larapilot/security shows them. The scanner is `security_provider`: `aikido`
        // (https://www.aikido.dev, SaaS) or `hackly` (https://hackly.web.ap.it, self-hosted).
        // It scans on its side; Larapilot only reads the result, with the credentials under
        // `aikido` or `hackly` below.
        'security' => false,
        'security_provider' => '',
        // The name the setting had before 5.1, when Aikido was the only scanner:
        // true is security=true with security_provider=aikido.
        'aikido' => false,
        // Read the errors of production from one tracker — OFF by default. When true,
        // /larapilot-error downloads the open errors, has you confirm them, groups them
        // with larapilot:errors-plan, and hands each group to /larapilot-triage;
        // /larapilot/errors shows them. The tracker is `errors_provider` below.
        'errors' => false,
        // The name `errors` had when Boogle was the only tracker: `--boogle=YES` is
        // `--errors=YES --errors-provider=boogle`, and the two are kept in step.
        'boogle' => false,
        // One of: boogle, sentry, bugsnag, flare, datadog, rollbar, honeybadger,
        // cloudwatch — /larapilot-error asks which when none is set. Credentials live
        // under `errors` and `boogle` below, from .env.
        'errors_provider' => '',
        // Optional remote forges + chat notifications — all OFF by default.
        'github' => false,
        'gitlab' => false,
        'bitbucket' => false,
        'azure' => false,
        'notifications' => false,
        'notify_slack' => false,
        'notify_discord' => false,
        'notify_telegram' => false,
    ],

    // Secrets for optional integrations (never commit these).
    'integrations' => [
        'slack_webhook_url' => env('LARAPILOT_SLACK_WEBHOOK_URL'),
        'discord_webhook_url' => env('LARAPILOT_DISCORD_WEBHOOK_URL'),
        'telegram_bot_token' => env('LARAPILOT_TELEGRAM_BOT_TOKEN'),
        'telegram_chat_id' => env('LARAPILOT_TELEGRAM_CHAT_ID'),
        // Bitbucket Cloud (optional; also accepted as BITBUCKET_* without prefix).
        'bitbucket_username' => env('LARAPILOT_BITBUCKET_USERNAME', env('BITBUCKET_USERNAME')),
        'bitbucket_app_password' => env('LARAPILOT_BITBUCKET_APP_PASSWORD', env('BITBUCKET_APP_PASSWORD')),
        'bitbucket_access_token' => env('LARAPILOT_BITBUCKET_ACCESS_TOKEN', env('BITBUCKET_ACCESS_TOKEN')),
        // Azure DevOps (optional; also accepted as AZURE_DEVOPS_EXT_PAT / AZURE_DEVOPS_PAT).
        'azure_devops_pat' => env('LARAPILOT_AZURE_DEVOPS_PAT', env('AZURE_DEVOPS_EXT_PAT', env('AZURE_DEVOPS_PAT'))),
    ],

    // Aikido (https://www.aikido.dev) — application security findings for this
    // repository, read through the public REST API. Create the credentials in
    // Aikido under Settings → Integrations → Public REST API and keep them in
    // .env. Reading needs the `issues:read` and `repositories:read` scopes;
    // telling Aikido a decision needs `issues:write`, and asking for a new
    // scan needs `repositories:write`.
    'aikido' => [
        'client_id' => env('LARAPILOT_AIKIDO_CLIENT_ID', env('AIKIDO_CLIENT_ID')),
        'client_secret' => env('LARAPILOT_AIKIDO_CLIENT_SECRET', env('AIKIDO_CLIENT_SECRET')),
        // Where the workspace lives: eu (default), us, au, or me.
        'region' => env('LARAPILOT_AIKIDO_REGION', 'eu'),
        // Overrides the address the region gives, for a proxy or a private instance.
        'base_url' => env('LARAPILOT_AIKIDO_BASE_URL'),
        // The repository in Aikido, by id or by name, for this machine. Empty: the one
        // chosen with `larapilot:aikido-repos --use`, or found from the git remote.
        'repository' => env('LARAPILOT_AIKIDO_REPOSITORY'),
        // Tell Aikido what is decided here: a waiver ignores the finding there with
        // its reason, a spec leaves a note on it. false keeps every decision local.
        'push_decisions' => (bool) env('LARAPILOT_AIKIDO_PUSH_DECISIONS', true),
        // Lowest severity that stops the ship gate: critical, high, medium, low, or none.
        'fail_on' => env('LARAPILOT_AIKIDO_FAIL_ON', 'high'),
        'timeout' => (int) env('LARAPILOT_AIKIDO_TIMEOUT', 15),
        // Seconds the dashboard keeps the findings before it asks Aikido again.
        'cache_seconds' => (int) env('LARAPILOT_AIKIDO_CACHE', 300),
    ],

    // Hackly (https://hackly.web.ap.it) — the self-hosted attack-surface and
    // application security scanner (Semgrep, Trivy, Gitleaks, Composer audit,
    // Checkpoint, Nuclei, ZAP…). Larapilot reads the findings of the repository of
    // this project — and of the domains linked to it in Hackly — through its API,
    // with a personal token (Profile → API tokens in Hackly, or `php artisan
    // hackly:token you@example.com --ability=write`). `read` lists; `write` lets
    // Larapilot tell Hackly a decision and ask for a scan. Keep the token in .env.
    'hackly' => [
        // Where YOUR Hackly is reached, such as https://hackly.example.com — the
        // address of the instance, not of the documentation site.
        'url' => env('LARAPILOT_HACKLY_URL'),
        'token' => env('LARAPILOT_HACKLY_TOKEN'),
        // The repository in Hackly, by id (uuid) or by owner/name, for this machine.
        // Empty: the one chosen with `larapilot:security-repos --use`, or found from the git remote.
        'repository' => env('LARAPILOT_HACKLY_REPOSITORY'),
        // Read the findings of the domains linked to the repository in Hackly too
        // (DAST: TLS, headers, exposed paths, Nuclei, ZAP).
        'include_targets' => (bool) env('LARAPILOT_HACKLY_INCLUDE_TARGETS', true),
        // Tell Hackly what is decided here: a spec or a waiver acknowledges the finding
        // there, a false positive marks it so with its reason. false keeps every decision local.
        'push_decisions' => (bool) env('LARAPILOT_HACKLY_PUSH_DECISIONS', true),
        // Lowest severity that stops the ship gate: high, medium, low, or none.
        'fail_on' => env('LARAPILOT_HACKLY_FAIL_ON', 'high'),
        // The profile of a scan asked for from Larapilot: quick, standard, or deep.
        'scan_profile' => env('LARAPILOT_HACKLY_SCAN_PROFILE', 'standard'),
        'timeout' => (int) env('LARAPILOT_HACKLY_TIMEOUT', 15),
        // Seconds the dashboard keeps the findings before it asks Hackly again.
        'cache_seconds' => (int) env('LARAPILOT_HACKLY_CACHE', 300),
    ],

    // Boogle (https://boogle.web.ap.it) — the self-hosted exception tracker and
    // uptime monitor. Larapilot reads the errors of this project through the
    // admin API, with the token of an admin user of that Boogle (its profile →
    // API tokens). The token reads every project of that Boogle: keep it in .env.
    'boogle' => [
        // Where Boogle is reached, such as https://boogle.example.com. Empty: taken
        // from BOOGLE_SERVER, which the client package uses to send the exceptions.
        'url' => env('LARAPILOT_BOOGLE_URL'),
        'server' => env('BOOGLE_SERVER'),
        'token' => env('LARAPILOT_BOOGLE_TOKEN'),
        // The project in Boogle, by id or by title. Empty: the one whose key is
        // BOOGLE_PROJECT_KEY, then the one whose address is APP_URL.
        'project' => env('LARAPILOT_BOOGLE_PROJECT'),
        'project_key' => env('BOOGLE_PROJECT_KEY'),
        'timeout' => (int) env('LARAPILOT_BOOGLE_TIMEOUT', 15),
        // Seconds the dashboard keeps the errors before it asks Boogle again.
        'cache_seconds' => (int) env('LARAPILOT_BOOGLE_CACHE', 300),
    ],

    // Production errors — the trackers `settings.errors_provider` can name, besides
    // Boogle above. Every credential comes from .env: a token that READS the tracker,
    // never the key the application reports with.
    'errors' => [
        'timeout' => (int) env('LARAPILOT_ERRORS_TIMEOUT', 15),
        // Seconds the dashboard keeps what it read before asking the tracker again.
        'cache_seconds' => (int) env('LARAPILOT_ERRORS_CACHE', env('LARAPILOT_BOOGLE_CACHE', 300)),
        'sentry' => [
            'url' => env('LARAPILOT_SENTRY_URL', env('SENTRY_URL', 'https://sentry.io')),
            // An auth token with event:read (event:write to close an issue from Larapilot).
            'token' => env('LARAPILOT_SENTRY_AUTH_TOKEN', env('SENTRY_AUTH_TOKEN')),
            'organization' => env('LARAPILOT_SENTRY_ORGANIZATION', env('SENTRY_ORG')),
            'project' => env('LARAPILOT_SENTRY_PROJECT', env('SENTRY_PROJECT')),
        ],
        'bugsnag' => [
            // A personal auth token of the Data Access API, not the notifier API key.
            'token' => env('LARAPILOT_BUGSNAG_AUTH_TOKEN'),
            'project_id' => env('LARAPILOT_BUGSNAG_PROJECT_ID'),
            'project_name' => env('LARAPILOT_BUGSNAG_PROJECT_NAME'),
        ],
        'flare' => [
            'url' => env('LARAPILOT_FLARE_URL', 'https://flareapp.io/api'),
            // A personal access token with the read scope (write to resolve), not FLARE_KEY.
            'token' => env('LARAPILOT_FLARE_TOKEN'),
            'project_id' => env('LARAPILOT_FLARE_PROJECT_ID'),
            'project_name' => env('LARAPILOT_FLARE_PROJECT_NAME'),
        ],
        'datadog' => [
            'site' => env('LARAPILOT_DATADOG_SITE', env('DD_SITE', 'datadoghq.com')),
            'api_key' => env('LARAPILOT_DATADOG_API_KEY', env('DD_API_KEY')),
            'application_key' => env('LARAPILOT_DATADOG_APP_KEY', env('DD_APP_KEY')),
            // The service the application is tagged with; empty = APP_NAME.
            'service' => env('LARAPILOT_DATADOG_SERVICE'),
            // error_tracking (default) reads the open issues of Error Tracking; logs reads
            // the error logs of the last two weeks from Log Management instead.
            'source' => env('LARAPILOT_DATADOG_SOURCE', 'error_tracking'),
            // The track of Error Tracking the issues are in: trace (APM), logs, or rum.
            'track' => env('LARAPILOT_DATADOG_TRACK', 'trace'),
        ],
        'rollbar' => [
            // A project access token with the read scope (write to resolve), not the
            // post_server_item token the application posts with.
            'access_token' => env('LARAPILOT_ROLLBAR_ACCESS_TOKEN'),
            'project_name' => env('LARAPILOT_ROLLBAR_PROJECT_NAME'),
        ],
        'honeybadger' => [
            // The personal authentication token of a user, not the project API key.
            'auth_token' => env('LARAPILOT_HONEYBADGER_AUTH_TOKEN'),
            'project_id' => env('LARAPILOT_HONEYBADGER_PROJECT_ID'),
            'project_name' => env('LARAPILOT_HONEYBADGER_PROJECT_NAME'),
        ],
        'cloudwatch' => [
            // Read with the AWS CLI signed in on this machine: no key is kept here.
            'log_group' => env('LARAPILOT_CLOUDWATCH_LOG_GROUP'),
            'region' => env('LARAPILOT_CLOUDWATCH_REGION', env('AWS_DEFAULT_REGION', 'eu-west-1')),
            'profile' => env('LARAPILOT_CLOUDWATCH_PROFILE'),
            'filter' => env('LARAPILOT_CLOUDWATCH_FILTER', '?ERROR ?Exception ?CRITICAL'),
        ],
    ],

    // External frontend repository (when PRD topology is API + external frontend).
    // Absolute path lives in LARAPILOT_FRONTEND_REPO_PATH (.env) — never commit user paths.
    // Stack, projects and mode persist in .larapilot/config.yaml via larapilot:frontend-set.
    'frontend' => [
        'repo_path' => env('LARAPILOT_FRONTEND_REPO_PATH'),
        // The workspace the frontend builds in, when it is neither the repo
        // nor one of its parent folders (an app kept in its own repository and
        // built inside a shared monorepo). Machine path: .env only.
        'workspace_path' => env('LARAPILOT_FRONTEND_WORKSPACE_PATH'),
        'stack' => null,
        // Workspace projects of this product when the repo is a monorepo
        // (Nx, Angular CLI, pnpm / yarn / npm workspaces, Turborepo, …).
        'projects' => [],
        // driven: Larapilot writes the frontend from this workspace.
        // handoff: the frontend team builds it from larapilot:frontend-brief.
        'mode' => 'driven',
    ],

    'paths' => [
        'prd' => '.larapilot/docs/PRD.md',
        'mockups' => '.larapilot/mockups/',
        'test_results' => '.larapilot/docs/test-results/',
        'review' => '.larapilot/docs/review/',
        'security' => '.larapilot/docs/security/',
        'launch' => '.larapilot/docs/launch/',
        'support' => '.larapilot/docs/support/',
        // Developer domain docs — one Markdown file per domain/entity/feature,
        // always English, rewritten by every spec that changes the domain.
        'dev_docs' => '.larapilot/docs/devs/',
        'client_materials' => '.larapilot/client-materials/',
        'legacy' => '.larapilot/legacy/',
        'research' => '.larapilot/research/',
        'design_systems' => '.larapilot/design-systems/',
        'usage' => '.larapilot/usage/',
        'choices' => '.larapilot/choices.yaml',
        'schedule' => '.larapilot/usage/schedule.yaml',
        'decisions' => '.larapilot/decisions.yaml',
        'code_history' => '.larapilot/code-history.yaml',
        'releases' => '.larapilot/releases.yaml',
        // Public product roadmap wording and token (.larapilot/roadmap.yaml).
        'roadmap' => '.larapilot/roadmap.yaml',
        // Release notes of each version, one Markdown file per version (release-notes --write).
        'release_notes' => '.larapilot/docs/releases/',
        // Living project handbook (settings.project_docs).
        'project_docs' => '.larapilot/docs/handbook/',
        'custom_skills' => '.larapilot/skills/',
        'economics' => '.larapilot/economics.yaml',
        'economics_snapshot' => '.larapilot/economics.snapshot.yaml',
        // Client-facing commercial quote, written by /larapilot-economics in the
        // PRD language. Absent = the built-in template renders the download.
        'economics_quote' => '.larapilot/docs/quote.md',
        'economics_market' => '.larapilot/economics.market.yaml',
        // Briefs for the frontend team when frontend.mode is handoff.
        'frontend_briefs' => '.larapilot/docs/frontend-briefs/',
        // Readiness reports and upgrade reports of /larapilot-laravel-upgrade,
        // /larapilot-php-upgrade, and /larapilot-db-upgrade.
        'upgrades' => '.larapilot/docs/upgrades/',
        // Workflow hooks (settings.hooks) — committed, so the team shares them.
        'hooks' => '.larapilot/hooks.yaml',
    ],

    // Workflow hooks — the project-level switch is `settings.hooks`; this is the
    // machine-level one. LARAPILOT_HOOKS_ENABLED=false runs no hook on this
    // machine (a CI runner, a teammate without the tools a hook calls), whatever
    // the project says. `timeout` is the default in seconds for a hook that sets
    // none; a hook may raise it up to one hour.
    'hooks' => [
        'enabled' => env('LARAPILOT_HOOKS_ENABLED', true),
        'timeout' => (int) env('LARAPILOT_HOOKS_TIMEOUT', 300),
    ],

    // larapilot:self-update: the Composer binary it calls to update the
    // package within the constraint of composer.json (the nightly run is
    // turned on per machine from the Updates page or with `self-update auto --on`).
    // `composer` is a composer.phar at the root of the project when there is
    // one, else the Composer of the PATH; name its full path when the web
    // server does not find it. The update is given a home and the PHP of the
    // project, which PHP-FPM does not hand down.
    'self_update' => [
        'composer' => env('LARAPILOT_COMPOSER', 'composer'),
        // What refreshes the runtime, skills, and Boost after the package
        // moved; empty means `php artisan larapilot:update`, in a new process.
        'refresh' => null,
    ],

    // larapilot:verify runs the tests of one story with this command:
    // {group} is the story code (its Pest group), {junit} the report to write,
    // {php} the PHP binary that runs Artisan. The default runs through {php}
    // (PHPUnit when Pest is not installed), so it works on Windows too.
    // spec-review asks for a passing verification once a story numbers its
    // acceptance criteria (AC-1, AC-2 …), unless settings.testing is MINIMAL.
    // The tests start without the variables of .env, so phpunit.xml has the
    // last word on their database — and not at all when they would empty yours.
    'verify' => [
        'command' => env('LARAPILOT_VERIFY_COMMAND', 'vendor/bin/pest --group={group} --log-junit={junit}'),
        'gate' => env('LARAPILOT_VERIFY_GATE', true),
    ],

    // Under a Gitflow git_mode, spec-start opens the story's feature branch
    // from its base (its release branch, else develop) with the branches of
    // the stories it is blocked by merged in, and spec-approve merges it back
    // under GITFLOW. Off: the agent moves between branches by hand.
    'story_branches' => env('LARAPILOT_STORY_BRANCHES', true),

    'api' => [
        // Optional shared token for the JSON API. When set, every request to
        // /larapilot/api/* must send it as a bearer token or X-Larapilot-Token
        // header. Strongly recommended on shared staging hosts. Turn the
        // `settings.api_auth` project setting ON to make this token mandatory
        // (the API then fails closed until it is configured).
        'token' => env('LARAPILOT_API_TOKEN'),

        // With no token, on a developer's machine, the API and the MCP server
        // over HTTP are open — to a request that names the machine: an IP
        // address, a name with no dot (localhost), a .test / .localhost /
        // .local / .internal domain, or the host of APP_URL. Any other name
        // (a tunnel, a cloud workspace) is listed here, comma-separated,
        // `*.example.dev` for every subdomain — or, better, given a token.
        // It keeps out a web page whose domain was pointed at 127.0.0.1.
        'open_hosts' => array_values(array_filter(array_map('trim', explode(',', (string) env('LARAPILOT_API_OPEN_HOSTS', ''))))),

        // Per-IP rate limit for /larapilot/api/*, as a Laravel throttle spec
        // "max,minutes". Empty or a non-positive max disables throttling.
        'rate_limit' => env('LARAPILOT_API_RATE_LIMIT', '120,1'),

        // Append one JSON line per mutating API request (method, path, IP,
        // whether a token was sent, status) to `api_file`. No bodies stored.
        'audit' => env('LARAPILOT_API_AUDIT', true),
        'audit_file' => env('LARAPILOT_API_AUDIT_FILE', '.larapilot/api-audit.log'),
    ],

    'diagnostics' => [
        'enabled' => env('LARAPILOT_DIAGNOSTICS_ENABLED', true),
        'default_log_lines' => (int) env('LARAPILOT_DIAGNOSTICS_LOG_LINES', 100),
        'max_log_lines' => (int) env('LARAPILOT_DIAGNOSTICS_MAX_LOG_LINES', 500),
    ],

    // Backstage (backstage.io) software catalog integration. Turns the
    // .larapilot/ workspace into a catalog-info.yaml descriptor, a TechDocs
    // site, and a live delivery snapshot for a Backstage plugin or entity
    // provider. Nothing is written until larapilot:backstage-export --write.
    'backstage' => [
        'enabled' => env('LARAPILOT_BACKSTAGE_ENABLED', true),

        // Entity identity. `name` defaults to a slug of app.name; `title` and
        // `description` fall back to app.name and the PRD elevator pitch.
        'name' => env('LARAPILOT_BACKSTAGE_NAME'),
        'namespace' => env('LARAPILOT_BACKSTAGE_NAMESPACE', 'default'),
        'title' => env('LARAPILOT_BACKSTAGE_TITLE'),
        'description' => env('LARAPILOT_BACKSTAGE_DESCRIPTION'),

        // Backstage requires an owner on Component/API entities. Accepts a
        // bare group name ("platform") or a full ref ("group:default/platform").
        'owner' => env('LARAPILOT_BACKSTAGE_OWNER', 'guests'),

        // Optional parent System entity ref ("checkout" or "system:default/checkout").
        'system' => env('LARAPILOT_BACKSTAGE_SYSTEM'),

        'component_type' => env('LARAPILOT_BACKSTAGE_COMPONENT_TYPE', 'service'),
        'lifecycle' => env('LARAPILOT_BACKSTAGE_LIFECYCLE', 'experimental'),
        'tags' => ['laravel', 'larapilot'],

        // Absolute base URL used for catalog links/annotations (board + API).
        // Falls back to app.url; the HTTP endpoints use the request host.
        'base_url' => env('LARAPILOT_BACKSTAGE_BASE_URL'),

        // Files written into the project by larapilot:backstage-export --write.
        'catalog_file' => 'catalog-info.yaml',
        'mkdocs_file' => 'mkdocs.yml',

        'techdocs' => [
            'enabled' => env('LARAPILOT_BACKSTAGE_TECHDOCS', true),
            'docs_dir' => '.larapilot/techdocs',
        ],

        // Register the dev-only Larapilot workflow API as its own Backstage
        // API entity. Off by default: it is tooling, not a product contract.
        'workflow_api' => env('LARAPILOT_BACKSTAGE_WORKFLOW_API', false),
    ],

    // Project-tracker integration. Pushes the backlog into Linear, Asana,
    // Jira, Trello, ClickUp, or Monday so non-developers can follow delivery
    // in the tool they already use. Off until a provider is configured.
    //
    // Direction: .larapilot/ is the source of truth. Push writes stories and
    // plan tasks out; pull reads remote state back as a drift report and only
    // touches the backlog with an explicit --apply.
    //
    // Credentials come from env and are never written into .larapilot/.
    'tracker' => [
        'enabled' => env('LARAPILOT_TRACKER_ENABLED', false),

        // linear | asana | jira | trello | clickup | monday
        'provider' => env('LARAPILOT_TRACKER_PROVIDER'),

        // Seconds before an API call to the provider is abandoned.
        'timeout' => (int) env('LARAPILOT_TRACKER_TIMEOUT', 15),

        // Mirror plan tasks as native sub-issues/subtasks under each story.
        'sync_tasks' => env('LARAPILOT_TRACKER_SYNC_TASKS', true),

        'pull' => [
            // Map remote status back to a Larapilot status in the drift report.
            'statuses' => env('LARAPILOT_TRACKER_PULL_STATUSES', true),
        ],

        'providers' => [
            // https://linear.app — Settings → API → Personal API keys.
            // status_map values are Linear workflow state names on the team.
            'linear' => [
                'api_key' => env('LARAPILOT_LINEAR_API_KEY'),
                'team' => env('LARAPILOT_LINEAR_TEAM'),          // team key, e.g. ENG
                'project' => env('LARAPILOT_LINEAR_PROJECT'),    // optional project id
                'status_map' => [
                    'TODO' => 'Todo',
                    'PLANNED' => 'Todo',
                    'IN PROGRESS' => 'In Progress',
                    'REVIEW' => 'In Review',
                    'DONE' => 'Done',
                ],
            ],

            // https://asana.com — personal access token.
            // status_map values are section names inside the project.
            'asana' => [
                'api_key' => env('LARAPILOT_ASANA_TOKEN'),
                'project' => env('LARAPILOT_ASANA_PROJECT'),     // project gid
                'status_map' => [
                    'TODO' => 'To Do',
                    'PLANNED' => 'To Do',
                    'IN PROGRESS' => 'In Progress',
                    'REVIEW' => 'In Review',
                    'DONE' => 'Done',
                ],
            ],

            // https://atlassian.com — Jira Cloud, REST v2, Basic auth with an
            // account email plus an API token. status_map values are workflow
            // status names; the driver resolves the matching transition.
            'jira' => [
                'base_url' => env('LARAPILOT_JIRA_BASE_URL'),    // https://acme.atlassian.net
                'email' => env('LARAPILOT_JIRA_EMAIL'),
                'api_key' => env('LARAPILOT_JIRA_API_TOKEN'),
                'project' => env('LARAPILOT_JIRA_PROJECT'),      // project key, e.g. LP
                'issue_type' => env('LARAPILOT_JIRA_ISSUE_TYPE', 'Task'),
                'subtask_type' => env('LARAPILOT_JIRA_SUBTASK_TYPE', 'Sub-task'),
                'status_map' => [
                    'TODO' => 'To Do',
                    'PLANNED' => 'To Do',
                    'IN PROGRESS' => 'In Progress',
                    'REVIEW' => 'In Review',
                    'DONE' => 'Done',
                ],
            ],

            // https://trello.com — API key plus token. Statuses are lists
            // (board columns); plan tasks become checklist items.
            'trello' => [
                'api_key' => env('LARAPILOT_TRELLO_KEY'),
                'token' => env('LARAPILOT_TRELLO_TOKEN'),
                'board' => env('LARAPILOT_TRELLO_BOARD'),        // board id
                'checklist' => env('LARAPILOT_TRELLO_CHECKLIST', 'Plan tasks'),
                'status_map' => [
                    'TODO' => 'To Do',
                    'PLANNED' => 'To Do',
                    'IN PROGRESS' => 'In Progress',
                    'REVIEW' => 'In Review',
                    'DONE' => 'Done',
                ],
            ],

            // https://clickup.com — personal token (pk_…). status_map values
            // are list statuses.
            'clickup' => [
                'api_key' => env('LARAPILOT_CLICKUP_TOKEN'),
                'list' => env('LARAPILOT_CLICKUP_LIST'),         // list id
                'status_map' => [
                    'TODO' => 'to do',
                    'PLANNED' => 'to do',
                    'IN PROGRESS' => 'in progress',
                    'REVIEW' => 'review',
                    'DONE' => 'complete',
                ],
            ],

            // https://monday.com — API token. status_map values are labels on
            // the board's status column.
            'monday' => [
                'api_key' => env('LARAPILOT_MONDAY_TOKEN'),
                'board' => env('LARAPILOT_MONDAY_BOARD'),        // board id
                'group' => env('LARAPILOT_MONDAY_GROUP'),        // optional group id
                'status_column' => env('LARAPILOT_MONDAY_STATUS_COLUMN', 'status'),
                // Monday items have no description field. Point this at a
                // long-text column id to carry the spec body; without it only
                // the title, status, and subitems are pushed.
                'description_column' => env('LARAPILOT_MONDAY_DESCRIPTION_COLUMN'),
                'api_version' => env('LARAPILOT_MONDAY_API_VERSION', '2025-04'),
                'status_map' => [
                    'TODO' => 'Not Started',
                    'PLANNED' => 'Not Started',
                    'IN PROGRESS' => 'Working on it',
                    'REVIEW' => 'Working on it',
                    'DONE' => 'Done',
                ],
            ],
        ],
    ],

    // The mockups follow the dashboard: served wherever it is, behind the same
    // sign-in. An `environments` list, if you add one, narrows that down.
    'mockups_route' => [
        'enabled' => env('LARAPILOT_MOCKUPS_ROUTE', true),
        'prefix' => 'mockups',
        'middleware' => ['web'],
    ],

    'mockup_assets_route' => [
        'enabled' => env('LARAPILOT_MOCKUPS_ROUTE', true),
        'prefix' => 'mockup-assets',
        'middleware' => ['web'],
    ],

    // Where the dashboard is served, and who gets in, follows APP_ENV alone:
    //   local (and testing)  open — no sign-in, whoever reaches it acts as an admin;
    //   production           hidden, unless LARAPILOT_FORCE_IN_PROD=true — then a
    //                        sign-in AND a second factor (TOTP) for every user;
    //   anything else        sign-in mandatory, second factor optional.
    // Users, roles (admin · dev · pm · ext), authenticators, and the API token live
    // hashed in `auth.file`, out of Git: `php artisan larapilot:dashboard-user`,
    // `php artisan larapilot:api-token`, or the Users and API token pages.
    // An `environments` list, if you add one, narrows the environments served further.
    'dashboard_route' => [
        'enabled' => env('LARAPILOT_DASHBOARD_ROUTE', true),
        'prefix' => 'larapilot',
        'middleware' => ['web'],
        'force_in_production' => (bool) env('LARAPILOT_FORCE_IN_PROD', false),

        'auth' => [
            'file' => base_path('.larapilot/auth.yaml'),
            // Wrong passwords allowed per minute from one address; 0 disables the limit.
            // One name takes five a minute from anywhere, whatever this says.
            'max_attempts' => (int) env('LARAPILOT_DASHBOARD_AUTH_MAX_ATTEMPTS', 20),
            // The name the authenticator app shows for the account.
            'issuer' => env('LARAPILOT_DASHBOARD_AUTH_ISSUER', env('APP_NAME', 'Larapilot')),
            // One JSON line per sign-in, failed sign-in, second factor, user, token,
            // anonymization map, or data export — never a password, a code, or a token.
            'audit' => env('LARAPILOT_DASHBOARD_AUTH_AUDIT', true),
            'audit_file' => env('LARAPILOT_DASHBOARD_AUTH_AUDIT_FILE', '.larapilot/auth-audit.log'),
            // Passkeys (WebAuthn): a user adds them from Account and signs in with
            // one — Touch ID, Windows Hello, a phone, a security key. The browser
            // asks for the PIN or the biometrics every time, so a passkey stands
            // for the password and the authenticator together, production included.
            // A browser offers passkeys over HTTPS, or on localhost.
            'passkeys' => [
                'enabled' => env('LARAPILOT_PASSKEYS', true),
                // The relying party id: the host of the dashboard by default. Set it
                // to a parent domain (example.com for staging.example.com) to share
                // passkeys between hosts — once set, keep it: passkeys are bound to it.
                'rp_id' => env('LARAPILOT_PASSKEY_RP_ID'),
                // The name the browser shows in its prompt.
                'rp_name' => env('LARAPILOT_PASSKEY_RP_NAME', env('APP_NAME', 'Larapilot')),
                // The origins a ceremony may come from, comma-separated; by default the
                // scheme and host of the request — set it when a proxy rewrites them.
                'origins' => env('LARAPILOT_PASSKEY_ORIGINS'),
                // Milliseconds the browser waits for the person.
                'timeout' => (int) env('LARAPILOT_PASSKEY_TIMEOUT', 120000),
            ],
        ],
    ],

    // MCP. Larapilot's own server (`larapilot`) runs over stdio for the agents
    // of this machine — `php artisan mcp:start larapilot` — and, with `http` on,
    // over Streamable HTTP at /larapilot/mcp for agents elsewhere (a teammate,
    // Studio, a CI runner): behind the API token, like the JSON API, and open
    // on a developer's machine while no token exists. The MCP servers page of
    // the dashboard (and larapilot:mcp-list / mcp-add / mcp-remove) manages the
    // servers every agent of the project reads: .mcp.json, .cursor/mcp.json,
    // .vscode/mcp.json, .gemini/settings.json, .junie/mcp/mcp.json, …
    'mcp' => [
        'http' => env('LARAPILOT_MCP_HTTP', true),
    ],

    // The agent on the dashboard (/larapilot/agent): a chat that drives the
    // coding agent installed on this machine — Claude Code (`claude`), Cursor
    // (`cursor-agent`), or Codex (`codex`, ChatGPT) — in the root of the
    // project, on the plan the CLI is signed in to or on an API key of your
    // own. The skills start from it with `/`, and the agent's questions and
    // permission requests are answered on the page. Nothing is installed by
    // Larapilot: the CLI must be on this machine. Its sign-in (`claude auth
    // login`, …) can be run from the page, on a terminal the page shows:
    // Larapilot keeps no code and no token of the plan.
    //
    // An agent runs commands and edits files as the user of the web server, so:
    //   - `enabled` left empty serves it only on a developer's own machine
    //     (APP_ENV local), `true` wherever the dashboard asks for a sign-in,
    //     `false` nowhere. It is never served in production.
    //   - it is an admin's page, and on an open dashboard it answers only to a
    //     request that names this machine (see `api.open_hosts`).
    // Conversations, and the API keys (encrypted with APP_KEY), stay in
    // `.larapilot/agent/`, out of Git, on this machine.
    'agent' => [
        'enabled' => env('LARAPILOT_AGENT'),
        // The agent a new chat starts with: claude, cursor, or codex.
        'default' => env('LARAPILOT_AGENT_DEFAULT', 'claude'),
        // The full path of a CLI the web server does not find on its PATH
        // (the path `which claude` prints). Empty: looked up where the
        // installers put it.
        'binaries' => [
            'claude' => env('LARAPILOT_AGENT_CLAUDE_BIN'),
            'cursor' => env('LARAPILOT_AGENT_CURSOR_BIN'),
            'codex' => env('LARAPILOT_AGENT_CODEX_BIN'),
        ],
        // Minutes a Claude Code process waits for the next message before it
        // is let go; the conversation is resumed from its session afterwards.
        'idle_minutes' => (int) env('LARAPILOT_AGENT_IDLE_MINUTES', 10),
    ],

    // File manager on the dashboard (/larapilot/files): browse, upload, rename,
    // and delete the material folders the skills read — brand, client-materials,
    // design-systems, legacy, skills — and the project itself, read only, with
    // a zip of any folder shown. It is served wherever the dashboard is and is
    // for admins alone: client documents and the files of the project stay
    // behind the sign-in and the role.
    'file_manager' => [
        'enabled' => env('LARAPILOT_FILE_MANAGER', true),
        // Largest single upload, in kilobytes. PHP's upload_max_filesize and
        // post_max_size still apply, and win when they are lower.
        'max_upload_kb' => (int) env('LARAPILOT_FILE_MANAGER_MAX_UPLOAD_KB', 51200),
        // Largest zip of a folder, in megabytes: past it the archive stops and says so.
        'max_zip_mb' => (int) env('LARAPILOT_FILE_MANAGER_MAX_ZIP_MB', 512),
    ],

    // Database viewer on the dashboard (/larapilot/database): the tables and
    // views of the application's database, their structure, and their rows,
    // read through Laravel's schema and query builders — MySQL, MariaDB,
    // PostgreSQL, SQLite, and SQL Server alike. It only reads. Served wherever
    // the dashboard is, to admins and developers; in production a developer
    // sees and downloads the rows anonymized only (see `/larapilot/anonymization`).
    // The map an admin saves is `.larapilot/anonymization.yaml`.
    'database_viewer' => [
        'enabled' => env('LARAPILOT_DATABASE_VIEWER', true),
        // The connection to read; empty means the default (DB_CONNECTION).
        'connection' => env('LARAPILOT_DATABASE_VIEWER_CONNECTION'),
        'per_page' => (int) env('LARAPILOT_DATABASE_VIEWER_PER_PAGE', 50),
        // Columns whose values are shown as asterisks, and never searched,
        // sorted, or filtered on. Case-insensitive shell patterns.
        'masked_columns' => [
            '*password*',
            'remember_token',
            'token',
            '*_token',
            '*secret*',
            'two_factor_recovery_codes',
            '*api_key*',
            '*private_key*',
        ],
    ],

    // Log viewer on the dashboard (/larapilot/logs): the `.log` files of the
    // application read as entries — newest first, by level, searched, the
    // repeats counted — and downloaded. Secrets are redacted on screen and in
    // the download. It only reads. Served wherever the dashboard is, to admins
    // and developers — and to product managers outside production.
    // `php artisan larapilot:logs` reads the same files for the skills and
    // follows `diagnostics.enabled` instead.
    'log_viewer' => [
        'enabled' => env('LARAPILOT_LOG_VIEWER', true),
        // The folder to read; empty means storage/logs. A path that is not
        // absolute is taken from the root of the project.
        'path' => env('LARAPILOT_LOG_VIEWER_PATH'),
        'per_page' => (int) env('LARAPILOT_LOG_VIEWER_PER_PAGE', 50),
        // How much of a file one request reads, from its end backwards, in
        // megabytes. A larger file is read further with "Keep reading".
        'scan_mb' => (int) env('LARAPILOT_LOG_VIEWER_SCAN_MB', 32),
    ],

    // Laravel on the dashboard (/larapilot/laravel): how the framework is set
    // up and what it is doing — the drivers in use, what is cached, the
    // scheduled tasks, the jobs that wait and the ones that failed — and what
    // the application sent and dumped: the outgoing mail and every dump() and
    // dd(), kept in storage/larapilot to be read on the page. Served wherever
    // the dashboard is, to admins and developers.
    'laravel_viewer' => [
        'enabled' => env('LARAPILOT_LARAVEL_VIEWER', true),
        // Keep the outgoing mail. Empty means on a developer's own machine
        // (local, development) and nowhere else: a mail carries reset links
        // and personal data. true keeps it wherever the page is served,
        // false never.
        'mail' => env('LARAPILOT_LARAVEL_VIEWER_MAIL'),
        // Keep what dump() and dd() print, by the same rule.
        'dumps' => env('LARAPILOT_LARAVEL_VIEWER_DUMPS'),
        // How many mails and how many dumps are kept; the oldest go first.
        'keep' => (int) env('LARAPILOT_LARAVEL_VIEWER_KEEP', 100),
        // The folder they are kept in; empty means storage/larapilot. A path
        // that is not absolute is taken from the root of the project.
        'path' => env('LARAPILOT_LARAVEL_VIEWER_PATH'),
    ],

    'workflow' => [
        'statuses' => [
            'todo' => 'TODO',
            'planned' => 'PLANNED',
            'in_progress' => 'IN PROGRESS',
            'review' => 'REVIEW',
            'done' => 'DONE',
        ],
    ],

    'file' => [
        'backlog' => '.larapilot/backlog.yaml',
        'specs' => '.larapilot/specs/',
        'planning' => '.larapilot/plans/',
    ],

    'personas' => [
        'product_manager' => ['name' => 'Mark', 'icon' => '💎', 'role' => 'Product Manager'],
        'business_strategist' => ['name' => 'Jennifer', 'icon' => '🧭', 'role' => 'Business Strategist'],
        'business_consultant' => ['name' => 'Benjamin', 'icon' => '🏢', 'role' => 'Business Consultant'],
        'innovator' => ['name' => 'Sebastian', 'icon' => '💡', 'role' => 'Innovator'],
        'requirements_analyst' => ['name' => 'Tom', 'icon' => '🔎', 'role' => 'Requirements Analyst'],
        'architect' => ['name' => 'John', 'icon' => '📐', 'role' => 'Architect'],
        'developer' => ['name' => 'Alex', 'icon' => '🔧', 'role' => 'Full-Stack Developer'],
        'test_architect' => ['name' => 'Anne', 'icon' => '🧪', 'role' => 'Test Architect'],
        'code_reviewer' => ['name' => 'Robert', 'icon' => '🛡️', 'role' => 'Code Reviewer'],
        'security_expert' => ['name' => 'Lars', 'icon' => '🔐', 'role' => 'Security Expert'],
        'devops' => ['name' => 'Jack', 'icon' => '🚀', 'role' => 'DevOps Engineer'],
        'seo_expert' => ['name' => 'Emma', 'icon' => '📈', 'role' => 'SEO & Web Performance Specialist'],
        'social_media_manager' => ['name' => 'Lauren', 'icon' => '💬', 'role' => 'Social Media Manager'],
        'legal_expert' => ['name' => 'Violet', 'icon' => '⚖️', 'role' => 'Legal Expert'],
        'finops' => ['name' => 'Aurora', 'icon' => '💰', 'role' => 'FinOps Expert'],
        'ux_designer' => ['name' => 'Elise', 'icon' => '🎨', 'role' => 'UX Designer'],
        'frontend_expert' => ['name' => 'Joe', 'icon' => '✨', 'role' => 'Frontend Expert'],
        'app_developer' => ['name' => 'Ricky', 'icon' => '📱', 'role' => 'App Developer'],
        'tech_writer' => ['name' => 'Albert', 'icon' => '📝', 'role' => 'Tech Writer'],
        'ai_guru' => ['name' => 'Zoey', 'icon' => '🤖', 'role' => 'AI Guru'],
        'copywriter' => ['name' => 'Marika', 'icon' => '✍️', 'role' => 'Copywriter'],
        'legacy_porting_specialist' => ['name' => 'Sabrine', 'icon' => '🔄', 'role' => 'Legacy Porting & Migration Specialist'],
        'laravel_expert' => ['name' => 'Andrew', 'icon' => '👾', 'role' => 'Laravel Expert'],
        'integration_manager' => ['name' => 'Matt', 'icon' => '🔗', 'role' => 'Integration Manager'],
        'ethical_hacker' => ['name' => 'Oliver', 'icon' => '🎯', 'role' => 'Ethical Hacker'],
        'support_manager' => ['name' => 'Sophia', 'icon' => '🎧', 'role' => 'Support Manager'],
        'translator' => ['name' => 'Emily', 'icon' => '🌍', 'role' => 'Translator'],
        'database_expert' => ['name' => 'Mike', 'icon' => '🗄️', 'role' => 'Database Expert'],
        'account' => ['name' => 'Lucille', 'icon' => '📒', 'role' => 'Project tracking'],
        'cli_expert' => ['name' => 'Sarah', 'icon' => '⌨️', 'role' => 'CLI, Git & Linux Expert'],
    ],
];
