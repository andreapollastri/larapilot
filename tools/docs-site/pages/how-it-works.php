<?php

return [
    'path' => '/docs/how-it-works/',
    'title' => 'How it works',
    'description' => 'The Larapilot loop from an idea to a release: skills, Artisan commands, and files; the status of a story and its gates; the 30 personas; and what lands in .larapilot/.',
    'lead' => 'Three layers with one job each, a loop with gates you can trust, and a folder you can read. That is the whole machine.',
    'og' => ['title' => 'How Larapilot works', 'kicker' => 'Docs · Start'],
    'body' => function () { ?>

<h2>The loop</h2>
<p>Every product built with Larapilot follows the same loop. The first two steps happen once — or whenever the product changes direction — and the rest repeats for every story.</p>
<?= diagram('loop') ?>
<?= table(['Step', 'Skill', 'What it leaves'], [
    ['Discover', '<code>/larapilot-inception</code> · <code>/larapilot-adopt</code>', 'The PRD, the inception choices, the decisions'],
    ['Specify', '<code>/larapilot-spec</code> · <code>/larapilot-feature</code> · <code>/larapilot-bug</code>', 'Stories in the backlog, with their epic, priority, points, and version'],
    ['Design', '<code>/larapilot-design</code> (optional)', 'HTML mockups in a design system — the contract of the frontend'],
    ['Plan', '<code>/larapilot-plan</code>', 'A technical plan and its tasks, with hours and dependencies'],
    ['Build', '<code>/larapilot-implement</code> · <code>/larapilot-autopilot</code>', 'A branch, a commit per task, tests, domain docs'],
    ['Prove', '<code>larapilot:verify</code>', 'The table of every criterion and the test or evidence that proves it'],
    ['Review', '<code>/larapilot-review</code>', 'DONE — or the story back to TODO with your feedback'],
    ['Ship', '<code>/larapilot-ship</code> · <code>/larapilot-release</code>', 'The security gate, release notes, the deploy runbook'],
]) ?>

<h2>Three layers, one job each</h2>
<?= table(['Layer', 'Job'], [
    ['<strong>Skills</strong> — <code>/larapilot-*</code>, published by Laravel Boost', 'Drive the conversation — in your editor, or in <a href="/docs/agent/">the chat of the dashboard</a>: ask, propose, write through the CLI, report'],
    ['<strong>Artisan commands</strong> — <code>php artisan larapilot:*</code>', 'Persist the state and enforce the workflow. Skills never write a workflow file by hand'],
    ['<strong>The MCP server</strong> — <code>larapilot</code>', 'Let any agent read the backlog, a spec, the search, and diagnostics mid-conversation'],
]) ?>
<p>The commands are the referee. They refuse an invalid step — implement before a plan, review before every criterion is proven, approve before review — with a stable error code and a hint. <code>--force</code> exists for the rare case, and it is always yours to type.</p>

<h2 id="the-status-of-a-story">The status of a story</h2>
<?= diagram('status') ?>
<ul>
  <li><strong>TODO → PLANNED</strong> — <code>spec-plan</code> validates the plan, and refuses a story whose <a href="/docs/stories/#open-questions">open questions</a> are not answered.</li>
  <li><strong>PLANNED → IN PROGRESS</strong> — <code>spec-start</code> opens the branch of the story, with the work of the stories it is blocked by already in it; it refuses a story whose blockers are not implemented yet.</li>
  <li><strong>IN PROGRESS → REVIEW</strong> — <code>spec-review</code> needs every task done and every numbered criterion <a href="/docs/stories/#proven-not-ticked">proven</a>.</li>
  <li><strong>REVIEW → DONE</strong> — <code>spec-approve</code>, after you said yes; under <code>GITFLOW</code> it merges the story into its base. With <code>auto_approve</code> on, implement approves for you; it is off by default.</li>
  <li><strong>REVIEW → TODO</strong> — <code>spec-request-changes</code> sends it back with your findings attached; it is planned again before the next start.</li>
</ul>

<h2>Human in the loop, always</h2>
<p>The agent proposes; you decide. Inception asks before it scopes, a deviation from a mockup is asked before it is coded, a change that contradicts an earlier decision is asked before it is written, and review is a person. Every explicit choice you make lands in <code>decisions.yaml</code>, with its date — so the agent of next month does not undo what you chose today.</p>
<?= code('php artisan larapilot:decision-check --topic="payment provider" --value="PayPal"
# → on 7 September you chose Stripe: confirm PayPal supersedes it', 'bash') ?>

<h2 id="the-team">The team</h2>
<p>The skills speak as thirty personas — not costumes, but review lenses, each with a stake in the decision. You will meet a few of them in every conversation:</p>
<?= table(['Persona', 'Lens'], [
    ['💎 Mark', 'Product manager — scope, MoSCoW, trade-offs; owns the edits of the PRD'],
    ['🔎 Tom', 'Requirements — Definition of Ready, EARS criteria, open questions'],
    ['📐 John', 'Architecture — SOLID, queries without N+1, APIs, queues'],
    ['🔧 Alex', 'Full-stack developer — the code, one commit per task'],
    ['🧪 Anne', 'Tests — the strategy the <code>testing</code> setting asks for'],
    ['🛡️ Robert', 'Code review — quality, Git hygiene, plan adherence'],
    ['🔐 Lars', 'Security — OWASP, the GO / NO-GO of the ship gate'],
    ['🎨 Elise · ✨ Joe', 'UX and frontend — the design system, WCAG 2.2 AA, dark mode'],
    ['💰 Aurora · 🧭 Jennifer · 🏢 Benjamin', 'FinOps, strategy, and market — the economics and the quote'],
    ['📒 Lucille', 'The quiet one — the ledger of time and tokens, deadlines, schedule drift'],
    ['🤖 Zoey', 'AI runtime — sharper prompts, smaller context, sub-agents when they pay'],
]) ?>
<p>The others — Sebastian for prior art, Sabrine for legacy porting, Matt for integrations, Mike for data, Violet for GDPR, Emma for SEO, Sarah for Git and the shell, and more — step in when the conversation needs them.</p>

<h2 id="everything-is-a-file">Everything is a file</h2>
<?= diagram('files') ?>
<p>There is no Larapilot server and no database. What the team decides is YAML and Markdown in <code>.larapilot/</code>, committed with the code it describes, reviewed in the same pull request, and as easy to <code>git blame</code> as a controller. A few paths that matter:</p>
<?= table(['Path', 'What it holds'], [
    ['<code>config.yaml</code>', 'The settings of the project — committed, so the team shares one mode'],
    ['<code>docs/PRD.md</code>', 'The product contract, with permanent ids: <code>FR-</code>, <code>J-</code>, <code>NFR-</code>, <code>Q-</code>'],
    ['<code>backlog.yaml</code> · <code>specs/US-XXX.yaml</code>', 'The stories and their status'],
    ['<code>plans/US-XXX-plan.yaml</code>', 'The technical plan and the tasks of a story'],
    ['<code>decisions.yaml</code>', 'Append-only journal of your choices'],
    ['<code>docs/test-results/US-XXX/</code>', 'The verification table and the evidence of each story'],
    ['<code>docs/devs/</code>', 'Developer domain docs — why the code is built the way it is'],
    ['<code>releases.yaml</code> · <code>roadmap.yaml</code>', 'Versions, and how the public reads them'],
    ['<code>mockups/</code> · <code>design-systems/</code>', 'The screens to build, and the systems they are drawn in'],
    ['<code>usage/ledger.jsonl</code>', 'Time and tokens per skill and story'],
    ['<code>brand/</code> · <code>client-materials/</code> · <code>legacy/</code>', 'What you hand the skills before they start'],
    ['<code>auth.yaml</code>', 'Dashboard users and the hash of the API token — git-ignored'],
]) ?>

<h2 id="developer-domain-docs">Developer domain docs</h2>
<p>The one place where the <em>reasoning</em> behind the code survives the session that wrote it. <code>/larapilot-implement</code> keeps a Markdown file per domain — <code>billing.md</code>, <code>bookings.md</code> — with its purpose, its runtime flow, the technical design, the choices made <strong>and the ones rejected</strong>, the invariants, and the traps. Always in English, updated in the same commit that changes the behaviour, never deferred: a task is not done while its domain doc describes the old code.</p>

<h2>A small context for the agent</h2>
<p>Every skill opens with one command, <code>php artisan larapilot:context {skill}</code>. It answers the settings, the paths, what the PRD says about the project, and exactly the rule files that skill needs — compiled for your settings, so an agent under <code>GITFLOW</code> never reads the rules of the other two modes. A session token keeps the next skill of the same conversation from loading a file twice.</p>
<?= table(['Loaded by the agent', 'v4', 'v5+'], [
    ['<code>/larapilot-implement</code>, first skill of a conversation', '~43k tokens', '~15k'],
    ['<code>/larapilot-review</code> after implement, same conversation', '~38k', '~2k'],
    ['triage → bug → plan → implement → review, one conversation', '~173k', '~31k'],
]) ?>

<h2>Traceability</h2>
<ul>
  <li><strong>Decision journal</strong> (<code>decision_log</code>, on) — every explicit choice, with a regression guard before it is contradicted.</li>
  <li><strong>Method traceability</strong> (<code>traceability_comments</code>, on) — every method Larapilot creates or changes gets PHPDoc naming its story and task, with <code>@see</code> to the domain doc.</li>
  <li><strong>Code history</strong> (<code>code_history</code>, off) — the files and lines each task touched: <code>larapilot:code-history --file=app/Models/Booking.php</code>.</li>
</ul>
<?php },
];
