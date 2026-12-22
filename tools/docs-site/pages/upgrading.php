<?php

return [
    'path' => '/docs/upgrading/',
    'title' => 'Upgrading',
    'description' => 'Keep Larapilot current: composer update and larapilot:update, nightly self-updates from the Updates page, moving from 5.x to 6.0, and the skills that upgrade Laravel, PHP, and the database.',
    'lead' => 'Within a major, an update is two commands — or none, if you let Larapilot update itself every night. A new major is always your decision.',
    'og' => ['title' => 'Upgrading Larapilot', 'kicker' => 'Docs · Reference'],
    'body' => function () { ?>

<h2 id="within-a-major">Within a major</h2>
<?= code('composer update andreapollastri/larapilot laravel/boost --with-dependencies
php artisan larapilot:update
php artisan larapilot:doctor', 'bash') ?>
<p><code>larapilot:update</code> refreshes the rules behind the skills, the task templates, the integrations guide, and the packaged design systems (<code>--preserve-design-systems</code> keeps yours), re-registers your custom skills, realigns the forecast, then updates Boost and republishes. It never touches <code>config.yaml</code>, the PRD, the plans, the domain docs, or your skills.</p>

<h3 id="to-6-0-1">To 6.0.1</h3>
<p>Nothing to migrate. Four things behave differently from 6.0.0:</p>
<ul>
  <li><strong>Git follows the story.</strong> Under a Gitflow <code>git_mode</code>, <code>spec-start</code> puts the story on its branch and <code>spec-approve</code> merges it — the last item of the <a href="#from-an-older-major">list below</a>, which the 6.0.0 package did not carry yet. <code>LARAPILOT_STORY_BRANCHES=false</code> keeps git in your hands. See <a href="/docs/releases/#between-stories">Between stories</a>.</li>
  <li><strong><code>spec-show --task=</code> returns the task, not the story with it.</strong> A script of yours that read the story from that call adds <code>--story</code>.</li>
  <li><strong>With no token, the API and the MCP server over HTTP answer only under a name of your machine</strong> — <code>localhost</code>, an address, a <code>.test</code> domain, the host of <code>APP_URL</code>. Behind a tunnel or in a cloud workspace, make a token (<code>larapilot:api-token generate</code>) or list the host in <code>LARAPILOT_API_OPEN_HOSTS</code>.</li>
  <li><strong>Through MCP, <code>validate-prd</code>, <code>validate-spec</code>, and <code>validate-plan</code> read a payload or a document of the project</strong> — a YAML, JSON, or Markdown file inside it, never an environment or a credentials file.</li>
</ul>

<h2>Updates by themselves</h2>
<p>Larapilot can keep itself current within the constraint of your <code>composer.json</code>:</p>
<?= code('php artisan larapilot:self-update check          # what Packagist has, and what the constraint lets in
php artisan larapilot:self-update apply          # composer update, then larapilot:update in a new process
php artisan larapilot:self-update apply --force  # the same even when nothing is newer
php artisan larapilot:self-update auto --on      # every night at 04:MM, from the Laravel scheduler', 'bash') ?>
<p>The nightly run needs the scheduler, waits while <code>composer.json</code> or <code>composer.lock</code> has uncommitted changes, and never runs in production. A new major is announced, never installed by itself. Admins do the same from the <strong>Updates</strong> page — opened from the version number at the foot of the sidebar, with a dot when a release is ready — which also shows the last run and its log.</p>
<p>Started from the page, the update runs as it would from your shell: with your home directory, the PHP of the project, and a <code>composer.phar</code> at the root of the project when there is one. When the web server does not find Composer, name it: <code>LARAPILOT_COMPOSER=/full/path/to/composer</code>. On 6.0.0 and 6.0.1 the page stops on <em>The HOME or COMPOSER_HOME environment variable must be set</em> under PHP-FPM: update once from a terminal — the commands of <a href="#within-a-major">Within a major</a> — and the page works from 6.0.2 on.</p>
<?= shot('updates', 'The Updates page: the installed version, the newest release, check, update, force update, and nightly updates', ['url' => 'fernway.test/larapilot/updates']) ?>

<h2 id="from-an-older-major">From an older major</h2>
<p><code>composer update</code> stays inside the major your <code>composer.json</code> names, so raise the constraint first:</p>
<?= code('composer require andreapollastri/larapilot:^6.0 --dev --with-all-dependencies
php artisan larapilot:update
php artisan larapilot:doctor', 'bash') ?>
<p>Nothing in <code>.larapilot/</code> is migrated: the PRD, the backlog, the plans, the decisions, and the settings are read as they are. What changes from 5.x to 6.0:</p>
<ul>
  <li><strong>The dashboard’s CSS variables carry shadcn’s names</strong> — a stylesheet of yours that read <code>--bg</code> or <code>--accent</code> reads <code>--background</code> and <code>--primary</code>.</li>
  <li><strong><code>/larapilot/mcp</code></strong> is Larapilot’s MCP server over HTTP — an app route at that address is shadowed (<code>LARAPILOT_MCP_HTTP=false</code> frees it).</li>
  <li><strong><code>auth.yaml</code> holds passkeys</strong> — a downgrade to 5.x drops them, nothing else.</li>
  <li><strong>Story comments are gone</strong> — what changes the scope goes into the story; <code>spec-comment</code> and the <code>comments</code> setting are removed.</li>
  <li><strong><code>spec-plan</code> refuses a story with an open question</strong>, and <strong><code>spec-review</code> one whose numbered criteria are not verified</strong> — both take <code>--force</code>; stories written before 6.0 are not gated.</li>
  <li><strong><code>spec-start</code> moves git, <code>spec-approve</code> merges</strong> — under a Gitflow <code>git_mode</code> the story goes on its <code>feature/US-XXX-*</code> branch at start and back into its base at approval (<code>GITFLOW</code>); a story whose blockers are not implemented does not start. Plans have no TASK-00: tick an older one with <code>task-done</code>. <code>--no-branch</code>, <code>--no-land</code>, or <code>LARAPILOT_STORY_BRANCHES=false</code> keep git in your hands.</li>
  <li><strong>Forecast’s AI side</strong> reads the model Economics prices with, not a flat speed-up.</li>
</ul>
<p>The full list is in the <a href="<?= REPO ?>/blob/main/CHANGELOG.md">changelog</a>.</p>

<h2 id="laravel-php-and-database">Laravel, PHP, and the database</h2>
<p>Three skills move the project to a new version, and all three start the same way: a <strong>readiness report</strong> with the criticalities — <code>blocker</code>, <code>high</code>, <code>medium</code>, <code>low</code> — and nothing changes until you choose to upgrade now, add it to the backlog, or stop at the report.</p>
<?= code('php artisan larapilot:stack                                   # Laravel, PHP, database, packages, with support windows
php artisan larapilot:upgrade-check --laravel=13 --report
php artisan larapilot:upgrade-check --php=8.4
php artisan larapilot:upgrade-check --db=pgsql:17 --db-from=mysql:8.0', 'bash') ?>
<ul>
  <li><strong><code>/larapilot-laravel-upgrade</code></strong> asks Packagist which release of each dependency supports the target, then upgrades one major at a time on its own branch — the upgrade guide, Filament, Livewire, Inertia, Nova — with the gates after each step and an upgrade report with the rollback.</li>
  <li><strong><code>/larapilot-php-upgrade</code></strong> runs the suite on the target, finds the packages that exclude it and the deprecated code, and every file that pins PHP: Docker, CI, Vapor, Herd, Yerd, Lerd, DDEV, Sail.</li>
  <li><strong><code>/larapilot-db-upgrade</code></strong> never touches a shared database: portable code, a rehearsal on a scratch database, the data move, and the cutover runbook.</li>
</ul>
<p>The <strong>About</strong> page shows the same facts: each version with its support window, and the command that checks the next upgrade.</p>
<?php },
];
