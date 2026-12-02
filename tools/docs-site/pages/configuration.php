<?php

return [
    'path' => '/docs/configuration/',
    'title' => 'Configuration',
    'description' => 'Every Larapilot project setting — effort, backlog, git mode, testing, account, versions, sprints, hooks, scanners — how to change them, and the switches that live in .env.',
    'lead' => 'Two layers: the workflow of the project in <code>.larapilot/config.yaml</code>, committed so the team shares one mode, and the switches of each machine in <code>.env</code>.',
    'og' => ['title' => 'Configuration', 'kicker' => 'Docs · Reference'],
    'body' => function () { ?>

<h2 id="change-a-setting">Change a setting</h2>
<p>Ask <code>/larapilot-settings</code>, which explains each option before you choose — or set it from the shell:</p>
<?= code('php artisan larapilot:settings-set --effort=ECO --testing=MINIMAL
php artisan larapilot:settings-set --release-mode=YES --sprints=YES --public-roadmap=YES
php artisan larapilot:config-show --only=settings', 'bash') ?>
<p>The <strong>Settings</strong> page of the dashboard shows every mode with its options explained, and the hooks of the project.</p>

<h2>Project settings</h2>
<?= table(['Group', 'Setting → default', 'Options'], [
    ['Process', '<code>effort</code> → <code>STANDARD</code>', '<code>ECO</code> · <code>MAX</code> — how much ceremony every skill spends'],
    ['', '<code>backlog</code> → <code>STANDARD</code>', '<code>LEAN</code> · <code>GRANULAR</code> — how fine the stories are cut'],
    ['', '<code>git_mode</code> → <code>GITFLOW</code>', '<code>NO_GITFLOW</code> · <code>GITFLOW_PUSH</code> — see <a href="/docs/releases/#git">Git</a>'],
    ['', '<code>testing</code> → <code>NORMAL</code>', '<code>MINIMAL</code> (no verification gate) · <code>BEST</code> (Playwright / E2E too)'],
    ['', '<code>quality_scope</code> → <code>ALL</code>', '<code>CHANGED</code> — Pint on the files the branch changed'],
    ['', '<code>auto_approve</code> → <code>NO</code>', '<code>YES</code> — implement approves for you'],
    ['Tracking', '<code>lucille</code> → <code>YES</code>', 'The ledger of time and tokens'],
    ['', '<code>decision_log</code> → <code>YES</code>', 'The decision journal and its regression guard'],
    ['', '<code>code_history</code> → <code>NO</code>', 'Files and lines per task'],
    ['', '<code>traceability_comments</code> → <code>YES</code>', 'PHPDoc naming the story and task of each method'],
    ['Discovery', '<code>prior_art</code> → <code>YES</code>', 'Search for existing solutions at inception, with consent'],
    ['Business', '<code>account</code> → <code>NONE</code>', '<code>FREELANCE</code> · <code>COMPANY</code> — unlock <a href="/docs/economics/">Economics</a>'],
    ['Delivery', '<code>release_mode</code> → <code>NO</code>', 'Semver <a href="/docs/releases/#versions">versions</a> and release branches'],
    ['', '<code>sprints</code> → <code>NO</code>', 'Two-week <a href="/docs/releases/#sprints">sprints</a>'],
    ['', '<code>public_roadmap</code> → <code>NO</code>', 'A secret public link to the <a href="/docs/releases/#the-roadmap">roadmap</a>'],
    ['', '<code>project_docs</code> → <code>NO</code>', 'A living handbook in <code>docs/handbook/</code>'],
    ['Automation', '<code>hooks</code> → <code>NO</code>', '<a href="/docs/customize/#workflow-hooks">Workflow hooks</a>'],
    ['Security', '<code>api_auth</code> → <code>NO</code>', 'The API token on a developer’s machine too'],
    ['', '<code>security_scan</code> → <code>NO</code>', '<a href="/docs/security/#checkpoint">Checkpoint</a> in review and ship'],
    ['', '<code>security_provider</code>', '<code>aikido</code> · <code>hackly</code> — <a href="/docs/security/#security-scanners">scanners</a>'],
    ['', '<code>errors</code> → <code>NO</code>, <code>errors_provider</code>', '<a href="/docs/security/#production-errors">Production errors</a>'],
    ['Integrations', '<code>github</code> · <code>gitlab</code> · <code>bitbucket</code> · <code>azure</code>', '<a href="/docs/integrations/#forges-and-notifications">Forges</a>'],
    ['', '<code>notifications</code> · <code>notify_slack</code> · <code>notify_discord</code> · <code>notify_telegram</code>', 'Chat notifications'],
]) ?>

<h2 id="the-env-file">The .env file</h2>
<p><code>config/larapilot.php</code> (publish it with <code>php artisan vendor:publish --tag=larapilot-config</code>) and <code>.env</code> own what belongs to a machine: routes, credentials, paths. The YAML wins for the workflow; the Laravel config only gives the defaults at install. A few switches live in <code>.env</code> alone, because they decide what the package registers before any YAML is read:</p>
<?= table(['Variable', 'Effect'], [
    ['<code>LARAPILOT_ENABLED=false</code>', 'Only the Artisan commands: no routes, no views, no MCP server'],
    ['<code>LARAPILOT_DASHBOARD_ROUTE=false</code>', 'No dashboard'],
    ['<code>LARAPILOT_MOCKUPS_ROUTE=false</code>', 'No mockups at <code>/mockups</code>'],
    ['<code>LARAPILOT_FORCE_IN_PROD=true</code>', 'Serve the dashboard, the mockups, and the API in production — passkey, or password and authenticator, for everyone'],
    ['<code>LARAPILOT_MCP_HTTP=false</code>', 'No MCP server over HTTP'],
    ['<code>LARAPILOT_PASSKEYS=false</code>', 'No passkeys'],
    ['<code>LARAPILOT_ARTISAN</code>', 'The Artisan of the project in a container: <code>docker compose exec app php artisan</code>'],
    ['<code>LARAPILOT_VERIFY_COMMAND</code>', 'The command that runs a story’s test group; <code>{php}</code>, <code>{group}</code>, <code>{junit}</code> are filled in'],
    ['<code>LARAPILOT_COMPOSER</code>', 'The Composer the updates call, by its full path, when the web server does not find <code>composer</code>'],
    ['<code>LARAPILOT_AGENT</code>', 'The <a href="/docs/agent/">agent chat</a> of the dashboard (<a href="/docs/agent/#where-it-is-served">where it is served</a>). Empty: on a developer’s machine only. <code>true</code>: wherever the dashboard asks for a sign-in. <code>false</code>: nowhere. Never in production'],
    ['<code>LARAPILOT_AGENT_DEFAULT</code>', 'The agent a first chat starts with: <code>claude</code> (the default), <code>cursor</code>, or <code>codex</code>'],
    ['<code>LARAPILOT_AGENT_CLAUDE_BIN</code>, <code>…_CURSOR_BIN</code>, <code>…_CODEX_BIN</code>', 'The full path of a command line the web server does not find by itself — what <code>which claude</code> prints (<a href="/docs/agent/#before-you-start">where it looks first</a>)'],
    ['<code>LARAPILOT_AGENT_IDLE_MINUTES</code>', 'Minutes a Claude Code process waits for the next message before it is let go (10); the chat then goes on from its session'],
    ['<code>LARAPILOT_API_TOKEN</code>', 'An API token from the environment'],
    ['<code>LARAPILOT_API_OPEN_HOSTS</code>', 'Hosts the tokenless API and MCP server also answer under on a developer’s machine — a tunnel, a cloud workspace: <code>*.example.dev,app.ngrok.dev</code>'],
    ['<code>LARAPILOT_STORY_BRANCHES=false</code>', 'Git stays in your hands: <code>spec-start</code> and <code>spec-approve</code> open and merge no branch'],
]) ?>
<p>Every other variable is documented beside its key in <code>config/larapilot.php</code>, and the ones of the integrations in <code>.larapilot/integrations.md</code> after install.</p>
<?php },
];
