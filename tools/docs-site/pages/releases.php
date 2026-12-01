<?php

return [
    'path' => '/docs/releases/',
    'title' => 'Versions, sprints & Git',
    'description' => 'Semver versions as a dimension of the whole product, release notes, the public roadmap and its secret link, two-week sprints, and the Git modes of Larapilot: Gitflow, release branches, one commit per task.',
    'lead' => 'Turn on <code>release_mode</code> and every page, every skill, and every branch knows which version a story belongs to. Turn on <code>sprints</code> and they know which two weeks too.',
    'og' => ['title' => 'Versions, roadmap, sprints & Git', 'kicker' => 'Docs · Build'],
    'body' => function () { ?>

<?= code('php artisan larapilot:settings-set --release-mode=YES --sprints=YES --public-roadmap=YES', 'bash') ?>

<h2 id="versions">Versions</h2>
<p>With <code>release_mode</code> on, Larapilot keeps a semver ledger in <code>releases.yaml</code>, and the version becomes a dimension of the product:</p>
<ul>
  <li><strong>In the skills</strong> — inception proposes the release roadmap, MVP first; feature, spec, and bug give every new story a version (a fix of a shipped version goes in its next patch); implement stops on a story with no version and asks; autopilot works one version at a time; ship refuses a version with open stories until they are delivered or moved.</li>
  <li><strong>On the dashboard</strong> — the <strong>Versions</strong> page shows each version with its progress, its forecast against its milestone (<em>Late</em>, <em>Overdue</em>), its release branch, and links to the Board, the Plan, and the Forecast scoped to it. A chip per version on those pages scopes them to one version, several, or <em>No version</em> — and the scope travels with you.</li>
  <li><strong>Release notes</strong> — drafted from the stories (Added, Changed, Fixed, Not delivered yet, Moved), kept in <code>docs/releases/vX.Y.Z.md</code>.</li>
</ul>
<?= shot('versions', 'The Versions page of Fernway: 0.1.0 shipped, 0.2.0 in progress against its milestone, 0.3.0 planned', ['url' => 'fernway.test/larapilot/versions']) ?>
<?= code('php artisan larapilot:release-add --semver=0.2.0 --title="Beta for 10 studios" --specs=US-006,US-007
php artisan larapilot:release-show --semver=0.2.0          # stories, open ones, forecast, risk
php artisan larapilot:release-notes --semver=0.2.0 --write # docs/releases/v0.2.0.md
php artisan larapilot:release-ship --semver=0.2.0 --defer-to=0.3.0', 'bash') ?>

<h2 id="the-roadmap">The roadmap</h2>
<p><code>/larapilot/roadmap</code> shows the versions as <strong>Shipped · Now · Next · Later</strong>, each story in public words. With <code>public_roadmap</code> on, it offers a secret link to send outside — <code>/larapilot/roadmap/p/{token}</code> — that shows the same lanes and leaves out codes, people, hours, points, costs, branches, and blockers. The link answers even in production, where the dashboard is hidden; one click regenerates it and the old one stops at once.</p>
<?= shot('roadmap-public', 'The public roadmap link of Fernway: the same lanes, in public words, with no code, person, or hour', ['url' => 'fernway.test/larapilot/roadmap/p/…']) ?>
<p>The public wording lives in <code>roadmap.yaml</code>, committed:</p>
<?= code('php artisan larapilot:roadmap-set --intro="What we are building for our studios."
php artisan larapilot:roadmap-set --semver=0.2.0 --title="Waitlists that fill themselves" --target="Q1 2027"
php artisan larapilot:roadmap-set --semver=0.2.0 --item=US-008 --hide
php artisan larapilot:roadmap-show   # what the public sees', 'bash') ?>

<h2 id="sprints">Sprints</h2>
<p>With <code>sprints</code> on, the work splits into two-week sprints of one person. A story carries the sprint someone decided — <code>larapilot:spec-sprint US-012 3</code> — or, until then, the sprint it is <em>proposed</em> for: the open stories laid one after another in delivery order into what one person does in two weeks. The Board and the Plan group by sprint; feature and plan propose one for every new story.</p>

<h2>The plan and the milestones</h2>
<p>The Plan lays every planned task on a dependency-aware Gantt, open work queued from today, one story at a time — the <strong>traditional</strong> way or <strong>with AI</strong> (see <a href="/docs/economics/#with-ai-or-the-traditional-way">Economics</a>). Milestones tie a date to a version; one that names a release is done once that release ships. <code>/larapilot-schedule</code> re-plans the order and the dates, with a dry run before it writes.</p>
<?= shot('plan-ai', 'The Plan with AI estimates: milestones for three versions and the Gantt by epic', ['url' => 'fernway.test/larapilot/plan?estimates=ai']) ?>

<h2 id="git">Git</h2>
<p>Git follows <code>git_mode</code>:</p>
<?= table(['Mode', 'What it does'], [
    ['<code>GITFLOW</code> (default)', '<code>spec-start</code> opens one <code>feature/US-XXX-*</code> branch per story from <code>develop</code> — or from <code>release/x.y.z</code> with versions on — one atomic Conventional Commit per plan task, and <code>spec-approve</code> merges it back. Nothing is pushed'],
    ['<code>GITFLOW_PUSH</code>', 'The same, and pushes and pull requests through the forge you connected (GitHub, GitLab, Bitbucket, Azure DevOps); the merge of the pull request lands the story'],
    ['<code>NO_GITFLOW</code>', 'Commits on the branch you are on'],
]) ?>
<p><strong>A story builds on the stories it is blocked by.</strong> It starts only when each of them is implemented — <code>spec-next</code> skips it until then, the board says <em>Waits for US-005</em> — and when one is still waiting for its review, <code>spec-start</code> merges its branch into the new one: the starter kit, the table, the service it needs are there from the first task, without waiting for a merge and without being installed twice. <code>larapilot:spec-branch US-006</code> does it again after a detour; <code>--land</code> merges an approved story by hand. <code>release-ship</code> refuses a version with a done story that never reached its branch.</p>
<h3 id="between-stories">Between stories</h3>
<p>The backlog, the plans, the reviews, and the ledgers under <code>.larapilot/</code> are one state for the whole project, while the code is per branch. So <strong>the workflow files travel with the work tree</strong>: when <code>spec-start</code>, <code>spec-branch</code>, or <code>spec-approve</code> moves to another branch, what the backlog says goes along — committed or not — and where two branches wrote the same file, each keeps its own lines and the newer one wins a line both changed. The documents that describe the code (<code>docs/devs</code>, the handbook) stay on the branch of their code. You never stash or check out between stories by hand, and a story left waiting for review does not hold the next one back.</p>
<?= table(['When', 'What happens'], [
    ['A story starts while the last one waits for review', 'It gets its own branch from the base; the backlog still shows the other one in <code>REVIEW</code>'],
    ['Code is uncommitted when a story starts or lands', 'The command refuses, names the files, and changes nothing: commit the task on its branch, then run it again'],
    ['A story built on a blocker is approved first', 'It is <code>DONE</code>, and its branch waits (<code>pending: blockers</code>): it merges by itself the moment the blocker is approved. <code>spec-branch US-006 --land --force</code> merges it anyway — your call'],
    ['A story is approved while you work on another', 'It is merged into its base, and the work tree comes back to the branch you were on'],
    ['A merge conflicts only on workflow files', 'Settled without you: the story being landed has the last word. A conflict in the code stops the merge, untouched, for you to resolve'],
]) ?>
<p>Under <code>GITFLOW_PUSH</code> the merge is the pull request’s, on the forge, which knows nothing of all this: when it says the branch no longer merges — two stories wrote the same line of <code>.larapilot/backlog.yaml</code> — bring the branch level and push it again:</p>
<?= code('git fetch
php artisan larapilot:spec-branch US-006 --sync   # merges what the base gained; the workflow files settled, the code never chosen for
git push', 'bash') ?>
<?= code('feat(US-006): PromoteWaitlist job on cancellation (TASK-02)
test(US-006): promotion and confirm window (TASK-05)', 'text', 'git log') ?>
<p>Every <code>task-done</code> records the commit of its task; every <code>spec-approve</code> the merge. The Git page of the dashboard draws the history as a graph, each commit on the branch it was made on.</p>
<?php },
];
