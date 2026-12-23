<?php

return [
    'path' => '/docs/getting-started/',
    'title' => 'Getting started',
    'description' => 'Install Larapilot in a Laravel 10–13 app, set up Laravel Boost and the MCP server, and take your first story from an idea to reviewed code.',
    'lead' => 'Five minutes from <code>composer require</code> to a PRD you can read. You need a Laravel app, Composer, and an AI agent that Laravel Boost knows.',
    'og' => ['title' => 'Getting started with Larapilot', 'kicker' => 'Docs · Start'],
    'body' => function () { ?>

<h2>What you need</h2>
<?= table(['', 'Version'], [
    ['PHP', '8.1 or later, tested through 8.6 (8.2+ recommended)'],
    ['Laravel', '10.49+, 11.45.3+, 12, or 13'],
    ['Laravel Boost', '1 or 2 — Boost 2 needs PHP 8.2 and Laravel 11.45.3+; Composer picks Boost 1 below that'],
    ['An AI agent', 'Claude Code, Cursor, VS Code with Copilot, Gemini CLI, Junie, Kiro, OpenCode — any agent Boost sets up'],
]) ?>

<h2>Install</h2>
<p>Larapilot is a development dependency of the app you are building:</p>
<?= code("composer require andreapollastri/larapilot --dev\nphp artisan larapilot:install\nphp artisan boost:install", 'bash') ?>
<p><code>larapilot:install</code> scaffolds the <code>.larapilot/</code> workspace — settings, the folders for your briefs and brand, 15 design systems, the developer docs skeleton — and sets up the <strong>quality gate</strong>: <a href="https://github.com/larastan/larastan">Larastan</a> and <a href="https://laravel.com/docs/pint">Pint</a>, added with Composer when the project has neither. <code>boost:install</code> then publishes the <code>/larapilot-*</code> skills and the guidelines to every agent of the project.</p>
<?= callout('<p><strong>Already on Boost?</strong> Run <code>php artisan larapilot:update</code> instead: it adds the package to the list of <code>boost.json</code> and republishes. <code>php artisan larapilot:doctor --human</code> checks the whole install at any time.</p>', 'tip') ?>

<h3>The MCP server</h3>
<p>Boost registers the <code>larapilot</code> MCP server beside its own. If your editor does not list it, write it into the file of every agent of the project with one command:</p>
<?= code('php artisan larapilot:mcp-add --preset=larapilot', 'bash') ?>
<p>Or by hand, in <code>.mcp.json</code> (Claude Code) or the file of your agent:</p>
<?= code('{
  "mcpServers": {
    "laravel-boost": { "command": "php", "args": ["artisan", "boost:mcp"] },
    "larapilot":     { "command": "php", "args": ["artisan", "mcp:start", "larapilot"] }
  }
}', 'json', '.mcp.json') ?>

<h2 id="your-first-story">Your first story</h2>
<p>Open your agent in the project and say what you want to build. Every skill asks before it decides, writes through Artisan, and tells you what it wrote.</p>
<ol>
  <li><strong>Discover.</strong> <code>/larapilot-inception "class bookings for independent gyms"</code> — five short rounds: a setup card, the goal, the stack and the way it runs as proposals you accept or change, then a readback. The team proposes what it can infer and asks only what you alone know; the PRD lands in <code>.larapilot/docs/PRD.md</code>, opening on its TL;DR.</li>
  <li><strong>Specify.</strong> <code>/larapilot-spec</code> — the backlog: stories in MoSCoW order, each opening on a TL;DR and a summary, then its rules, screens, diagrams, numbered criteria, and open questions.</li>
  <li><strong>Plan.</strong> <code>/larapilot-plan US-001</code> — tasks with hours and dependencies. The plan waits until the questions of the story are answered.</li>
  <li><strong>Build.</strong> <code>/larapilot-implement US-001</code> — a branch that already holds what the story builds on, one commit per task, tests named after the criterion they prove.</li>
  <li><strong>Prove and review.</strong> <code>php artisan larapilot:verify US-001</code> maps every test to its criterion; <code>/larapilot-review US-001</code> is your gate — approve it to <strong>DONE</strong>, or send it back with feedback.</li>
</ol>
<?= code('/larapilot-inception "class bookings for independent gyms"
/larapilot-spec
/larapilot-plan US-001
/larapilot-implement US-001
/larapilot-review US-001', 'text', 'Your agent') ?>
<p>Then the next story, the same way — or a whole batch with <code>/larapilot-autopilot US-002 US-003 US-004</code>, which asks every open question up front and runs without stopping.</p>

<h2>Open the dashboard</h2>
<p>Run your app and open <code>/larapilot</code>. On your machine (<code>APP_ENV=local</code>) it is open; on a shared host it asks for a user — create the first one from the shell:</p>
<?= code('php artisan larapilot:dashboard-user add andrea --role=admin', 'bash') ?>
<?= shot('board', 'The Board of the dashboard: sixteen stories of Fernway from TODO to DONE', ['caption' => 'The Board of Fernway, the demo app these docs are written on.']) ?>
<p>More: <a href="/docs/dashboard/">The dashboard</a> · <a href="/docs/access/">Sign-in, roles &amp; passkeys</a>.</p>

<h3 id="start-a-skill-from-the-page">Start a skill from the page</h3>
<p>On your machine the dashboard has a chat with the agent installed there — <em>Workspace → Agent</em>. It is the same Claude Code, Cursor, or Codex as in your terminal, on your own plan: type <kbd>/</kbd>, pick <code>larapilot-plan</code>, name the story, and answer on the page what the agent asks.</p>
<?= shot('agent-skills', 'The Agent page of the dashboard: a slash in the message lists the Larapilot skills', ['url' => 'fernway.test/larapilot/agent', 'caption' => 'A slash lists the skills of the project. <a href="/docs/agent/">The agent on the dashboard</a> has the whole turn.']) ?>

<h2>Which skill to start with</h2>
<?= table(['Your project', 'Type'], [
    ['A new idea — an app, a site, or a Laravel package', '<code>/larapilot-inception "your idea"</code>'],
    ['A Laravel app in production, built without Larapilot', '<code>/larapilot-adopt</code>'],
    ['A legacy system you are rewriting in Laravel', '<code>/larapilot-inception</code> with a snapshot in <code>.larapilot/legacy/</code>'],
    ['One more feature on a product that has a PRD', '<code>/larapilot-feature "…"</code>'],
    ['A bug', '<code>/larapilot-bug "…"</code>'],
]) ?>

<h2 id="an-existing-codebase">An existing codebase</h2>
<p><code>larapilot:quality</code> asks Pint and Larastan for a clean result before every task is done. On an app that was never formatted, or that has Larastan errors today, that gate would stay red. Two settings make it fair — <code>/larapilot-adopt</code> proposes both:</p>
<?= code('php artisan larapilot:settings-set --quality-scope=CHANGED   # Pint reads only the files the branch changed
php artisan larapilot:quality --baseline                     # today\'s Larastan errors stay out; new ones do not', 'bash') ?>
<p><code>CHANGED</code> measures a branch against the one it came from, committed and uncommitted files alike. Larastan still reads the whole project — a change can break a caller it did not touch — and the baseline keeps the errors that were already there.</p>

<h2 id="laravel-10-php-81-and-boost-1">Laravel 10, PHP 8.1, and Boost 1</h2>
<p>Boost 2 needs PHP 8.2 and Laravel 11.45.3 or later, so an older app runs Boost 1. Larapilot works there with three differences:</p>
<ul>
  <li><strong>Skills</strong> — Boost 1 publishes guidelines, not skills. <code>larapilot:install</code> and <code>larapilot:update</code> copy the skills into the folders of your agents (<code>.claude/skills</code>, <code>.cursor/skills</code>, …) themselves; <code>doctor</code> reports a copy out of date.</li>
  <li><strong>Guidelines</strong> — choose <code>andreapollastri/larapilot</code> in <code>boost:install</code>; <code>larapilot:update</code> adds it to the list when it is missing.</li>
  <li><strong>Updates</strong> — <code>larapilot:update</code> moves to Boost 2 only when it can install.</li>
</ul>

<h2 id="local-environments">Local environments</h2>
<p>Larapilot reads which environment runs it from the process itself, and tells the agent the command that reaches the application there. <code>larapilot:doctor</code> says what it found.</p>
<?= table(['Environment', 'What the agent runs', 'File of the project'], [
    ['<a href="https://herd.laravel.com">Laravel Herd</a> · <a href="https://laravel.com/docs/valet">Valet</a>', '<code>php artisan</code>', '<code>herd.yml</code> · <code>.valetrc</code>'],
    ['<a href="https://yerd.app">Yerd</a> — open source, no Docker', '<code>yerd exec php artisan</code> when the project commits its file: a bare <code>php</code> is the default version of the machine, not the one of the site', '<code>.yerd.toml</code>'],
    ['<a href="https://lerd.sh">Lerd</a> — open source, rootless Podman', '<code>php artisan</code>, which Lerd sends to its container', '<code>.lerd.yaml</code>'],
    ['<a href="https://ddev.com">DDEV</a> — open source, Docker', '<code>ddev exec php artisan</code>', '<code>.ddev/config.yaml</code>'],
    ['<a href="https://lando.dev">Lando</a> — open source, Docker', '<code>lando php artisan</code>', '<code>.lando.yml</code>'],
    ['Laravel Sail', '<code>vendor/bin/sail artisan</code>', '<code>boost.json</code>'],
]) ?>
<p>The PHP, the Node, and the databases those files name count as pins: <code>/larapilot-php-upgrade</code> and <code>/larapilot-db-upgrade</code> list them with the ones of Docker and CI. Yerd and Lerd have an MCP server of their own — sites, databases, captured mail, dumps — which goes to every agent of the project with <code>larapilot:mcp-add --preset=yerd</code> or <code>--preset=lerd</code>.</p>

<h2 id="sail-and-docker">Sail and Docker</h2>
<p>When Artisan runs in a container, the agent on the host has to go through it. With <code>"sail": true</code> in <code>boost.json</code>, every skill runs <code>vendor/bin/sail artisan</code> and the JSON answers give paths relative to the project. Any other setup names its command in <code>.env</code>:</p>
<?= code('LARAPILOT_ARTISAN="docker compose exec app php artisan"   # empty: found as above
LARAPILOT_AGENT_PATHS=auto                                 # auto · relative · absolute', 'dotenv') ?>
<?= callout('<p>Sail publishes its port on every interface, so a dashboard left open on <code>local</code> is reachable from your whole network. Bind it to your machine: <code>APP_PORT=127.0.0.1:80</code>.</p>', 'warn') ?>

<h2>Next</h2>
<?= cards([
    ['/docs/how-it-works/', 'How it works', 'The loop, the layers, the status of a story, and what lands in <code>.larapilot/</code>.'],
    ['/docs/stories/', 'Stories you can see and prove', 'What a good story holds, and how it is proven.'],
]) ?>
<?php },
];
