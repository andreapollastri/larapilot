<?php

$row = static fn (string $skill, string $what): array => ['<code>/'.$skill.'</code>', $what];

return [
    'path' => '/docs/skills/',
    'title' => 'Skills',
    'description' => 'Every /larapilot-* skill of Larapilot: inception, adopt, spec, feature, bug, triage, design, plan, implement, review, autopilot, ship, release, and the skills for security, errors, upgrades, trackers, and economics.',
    'lead' => 'Twenty-nine skills, published by Laravel Boost to every agent of the project. Each does one job, writes through Artisan, and hands over to the next.',
    'og' => ['title' => 'The Larapilot skills', 'kicker' => 'Docs · Build'],
    'body' => function () use ($row) { ?>

<p>A skill is typed where you talk to your agent: in Claude Code, Cursor, or any editor Boost set up — or, on your own machine, in <a href="/docs/agent/">the Agent page of the dashboard</a>, where <kbd>/</kbd> lists every skill of the project and what the agent asks is answered on the page.</p>

<h2 id="which-skill-to-start-with">Which skill to start with</h2>
<?= table(['When', 'Start with'], [
    ['A new product, site, app, Laravel package, a pivot, or a legacy rewrite', '<code>/larapilot-inception "…"</code>'],
    ['A Laravel app in production, built without Larapilot, with no PRD', '<code>/larapilot-adopt</code>'],
    ['One new capability on an existing product', '<code>/larapilot-feature "…"</code>'],
    ['A defect or a regression', '<code>/larapilot-bug "…"</code>'],
    ['A request that may be either — a ticket, a client email', '<code>/larapilot-triage "…"</code>'],
    ['A change to the PRD that is neither — priorities, scope, a decision reversed', '<code>/larapilot-prd "…"</code>'],
    ['Many planned stories at once', '<code>/larapilot-autopilot US-004 US-005 …</code>'],
    ['A ritual of your team the packaged skills do not cover', '<code>/larapilot-custom-skill</code>'],
]) ?>

<h2>Discover and specify</h2>
<?= table(['Skill', 'What it does'], [
    $row('larapilot-inception', 'Product discovery → PRD. A conversation with at least two challenge rounds on the goal itself, a prior-art search (with your consent) for what already exists, then journeys, the domain model, requirements with <em>Done means</em>, NFRs with targets, and the risks — read back to you before it is written'),
    $row('larapilot-adopt', 'Reverse-engineers the PRD of an app in production from its code, and derives its design system from its views, so the next mockups mirror the running product'),
    $row('larapilot-spec', 'The backlog from the PRD: stories in MoSCoW order with their screens, diagrams, EARS criteria, and open questions — asked in one round'),
    $row('larapilot-feature', 'A mini-inception for one capability: a new FR in the PRD and the stories for it, with a target version'),
    $row('larapilot-bug', 'Triages a bug into a fix story or a rework. Reads the logs of the application every time, secrets redacted'),
    $row('larapilot-triage', 'Bug or feature? Measures a request against the PRD and the backlog, then hands it over'),
    $row('larapilot-prd', 'Revises the PRD when the change is neither — sharpen, re-scope, re-model, re-decide — and aligns the stories that cite it'),
]) ?>

<h2>Design, plan, build</h2>
<?= table(['Skill', 'What it does'], [
    $row('larapilot-design', 'HTML mockups in a design system, with style variants to compare; presents the screens and takes changes at any time; can interview you to build a design system of the client’s own'),
    $row('larapilot-plan', 'The technical plan and the tasks of one story — hours, dependencies, the mockups each UI task mirrors, a sprint when sprints are on'),
    $row('larapilot-implement', 'Code and tests, one commit per task, the domain docs kept current; the UI mirrors the approved mockups'),
    $row('larapilot-autopilot', 'Plan and implement several stories, one at a time — each in a fresh sub-agent under <code>STANDARD</code> and <code>MAX</code> effort'),
    $row('larapilot-review', 'The human gate: approve to DONE, or send back with findings. A silent deviation from the mockups is a High finding'),
    $row('larapilot-ship', 'The OWASP gate, open advisories and scanner findings, and the deploy runbook of the platform in the PRD'),
    $row('larapilot-release', 'Versions: which story targets which one, progress, release notes, Gitflow <code>release/x.y.z</code> branches, the public wording of the roadmap'),
    $row('larapilot-schedule', 'Re-plans the order, the estimates, the epic deadlines, and the milestones against the forecast — with a dry run first'),
]) ?>

<h2>Operate and maintain</h2>
<?= table(['Skill', 'What it does'], [
    $row('larapilot-security', 'Reads the findings of Aikido or Hackly, has you confirm each one, groups them by fix, and hands every group to triage'),
    $row('larapilot-error', 'Reads the errors of production from Boogle, Sentry, Bugsnag, Flare, Datadog, Rollbar, Honeybadger, or CloudWatch, confirms them with you, and hands each group to triage'),
    $row('larapilot-vendor-check', 'Checks every dependency — Composer, the JavaScript of the repository, the frontend companion — against OSV.dev, then updates, plans, or waives each one with you'),
    $row('larapilot-laravel-upgrade', 'Upgrades Laravel to the version you name: a readiness report first, then one major at a time on its own branch, packages included'),
    $row('larapilot-php-upgrade', 'Upgrades PHP: the suite on the target, the packages that exclude it, deprecated code, every file that pins PHP'),
    $row('larapilot-db-upgrade', 'Upgrades or switches the database with portable SQL, a local rehearsal, and the cutover runbook'),
]) ?>

<h2>Workspace and integrations</h2>
<?= table(['Skill', 'What it does'], [
    $row('larapilot-settings', 'Sets the modes of the project — effort, backlog, git, testing, account, versions, sprints, scanners, forges, notifications'),
    $row('larapilot-economics', 'The quote: tax, rate, discount, market, packaging, payback, the client quote in the PRD’s language'),
    $row('larapilot-usage', 'Lucille’s ledger of time, tokens, and deadlines, as a report'),
    $row('larapilot-custom-skill', 'Writes a skill of your own under <code>.larapilot/skills/</code> and registers it with Boost'),
    $row('larapilot-project-docs', 'Bootstraps the living handbook of the project'),
    $row('larapilot-frontend-companion', 'Links an external frontend repository or monorepo — Angular, React, Vue, Svelte — driven from Laravel'),
    $row('larapilot-tracker', 'Mirrors the backlog into Linear, Asana, Jira, Trello, ClickUp, or Monday'),
    $row('larapilot-backstage', 'Publishes the project into a Backstage catalog and TechDocs'),
]) ?>

<h2 id="bug-or-feature">Bug or feature?</h2>
<p>A client writes “the export doesn’t include cancelled bookings”. Is that a defect, or a requirement nobody wrote? <code>/larapilot-triage</code> measures it against the PRD and the backlog before anyone writes code:</p>
<ul>
  <li>A requirement says it should work and it does not → <strong>bug</strong>: <code>/larapilot-bug</code> writes the fix story, with a test that fails before the fix.</li>
  <li>No requirement covers it → <strong>feature</strong>: <code>/larapilot-feature</code> adds the requirement and its stories.</li>
  <li>A requirement covers it differently → a <strong>change request</strong> on that FR, edited in place and recorded.</li>
</ul>
<p>The security findings of <code>/larapilot-security</code> and the production errors of <code>/larapilot-error</code> go through the same door — one group at a time, never guessed.</p>

<h2>Inception is a conversation</h2>
<p>Fixed choices are asked as choices; everything else gets a reaction before the next question. Four rounds always happen — <strong>project kind</strong>, <strong>delivery target</strong>, <strong>business model</strong>, <strong>operations &amp; support</strong> — and a skipped one is recorded as <em>Not decided</em>, never guessed. Before a requirement is written, Mark, Jennifer, and Benjamin challenge the goal: who has this problem and what they do instead, how you will know in 90 days, the riskiest assumption, what would make you stop.</p>

<h2>Effort</h2>
<p>The <code>effort</code> setting tells every skill how much ceremony to spend:</p>
<?= table(['Effort', 'For'], [
    ['<code>ECO</code>', 'Small budgets: no sub-agents, terse docs (the domain docs are still written), Lucille off'],
    ['<code>STANDARD</code>', 'The default: sub-agents for heavy writing, the full review'],
    ['<code>MAX</code>', 'Everything — every lens, every document, the most thorough review'],
]) ?>
<p>Need something the packaged skills do not do? <a href="/docs/customize/">Write your own</a>.</p>
<?php },
];
