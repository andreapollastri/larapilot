<?php

return [
    'path' => '/docs/whats-new/',
    'title' => 'What’s new in 6.2',
    'nav' => 'What’s new in 6.2',
    'description' => 'Larapilot 6.2: an Agent page that works like a terminal, larapilot:next to say what comes next, tests that keep off your database, and everything in 6.1 and 6.0.',
    'lead' => 'The agent on the page works like the one in a terminal, the workflow says what comes next, and the tests an agent starts keep off your database.',
    'og' => ['title' => 'What’s new in Larapilot 6.2', 'kicker' => 'Release'],
    'body' => function () { ?>

<h2 id="6-2-0">6.2.0 — what comes next</h2>
<ul>
  <li><strong><code>larapilot:next</code></strong> — where the work stands and the one thing to do: the story in progress, its next task, the command that goes on, what waits for a person. An agent starts there when you say “go on”; the Board shows it above its columns. <a href="/docs/mcp-cli-api/#next">Read more</a>.</li>
  <li><strong>The Agent page, like a terminal</strong> — stop a turn and keep the session, say something in the middle of one, change the mode while it runs, <a href="/docs/agent/#restore-files">restore the files</a> as they were before a message, stop what runs in the background. Attach files and pictures, name one with <kbd>@</kbd>, and use the <a href="/docs/agent/#keys">keys</a> you know. Diffs have their line numbers, reasoning shows as it comes, and a ring says how full the conversation is.</li>
  <li><strong>Your database is not the tests’</strong> — <code>larapilot:verify</code> starts the tests without the variables of <code>.env</code>, which Artisan put before the ones of <code>phpunit.xml</code>, and refuses to start them when they would empty the development database. <a href="/docs/stories/#the-test-database">Read more</a>.</li>
  <li><strong>Yerd, Lerd, DDEV, Lando</strong> — the open-source local environments, known like Herd and Sail: the agent runs Artisan where the application runs, and their files count as version pins. <a href="/docs/getting-started/#local-environments">Read more</a>.</li>
  <li><strong>Claude Code, set up</strong> — <a href="/docs/mcp-cli-api/#claude-setup"><code>larapilot:claude-setup</code></a> tells it where the work stands at every session, and lets it run the commands that only read.</li>
  <li><strong>One session at a time on a transition</strong> — two agents that start the same story at the same moment no longer both do: the second is told where the work stands.</li>
</ul>

<h2 id="6-1-0">6.1.0 — an agent on the dashboard</h2>
<p>For admins on your own machine: a chat with <strong>Claude Code</strong>, <strong>Cursor</strong>, or <strong>Codex</strong> installed there — every reply as it is typed, reasoning, commands with their output in colour, edits, searches, to-do lists, and the time, cost, and tokens of each turn. Start a skill with <kbd>/</kbd>, answer questions and — with Claude Code — permission requests on the page, and let the turn go on with the tab closed: the agent runs in a process of its own.</p>
<?= video('agent', 'One turn of the Agent page on Fernway: /larapilot-plan US-015 from the slash to the Board, with the permission, the question, and the file the agent asks about on the way.', ['url' => 'fernway.test/larapilot/agent', 'caption' => 'A story planned from the dashboard, in a minute. <a href="/docs/agent/">The agent on the dashboard</a> walks through it.']) ?>
<p><strong>Sign in here</strong> on <em>Agents &amp; accounts</em> runs the sign-in of the command line (<code>claude auth login</code>, <code>cursor-agent login</code>, <code>codex login</code>) and shows its terminal on the page: open the link, type or paste what it asks for, and the agent is on your plan. Larapilot is that terminal and no more — nothing of what you type is kept. <a href="/docs/agent/#agents-and-accounts">Read more</a>.</p>
<p>The <strong>Updates</strong> page shows the last run the same way: colours as colours, not raw escape codes, and its lines followed as they are written while an update runs. <a href="/docs/dashboard/#workspace">Read more</a>.</p>

<h2 id="6-0-2">6.0.2 — updates from the dashboard</h2>
<p><strong>Update</strong> on the Updates page stopped on Composer under PHP-FPM, which hands no home directory down to what it starts. The update now runs as it would from your shell — your home, the PHP of the project, a <code>composer.phar</code> at its root when there is one — and says so when Composer is not found. Coming from 6.0.0 or 6.0.1, <a href="/docs/upgrading/#within-a-major">update once from a terminal</a>.</p>

<h2 id="6-0-1">6.0.1 — stories that keep moving</h2>
<p>The first tagged release with <a href="#stories-that-build-on-stories">one branch per story</a>, and the fixes that make it hold: the next story starts while the last one waits for review, and nothing in git stops it. Coming from 6.0.0, read <a href="/docs/upgrading/#to-6-0-1">To 6.0.1</a>.</p>
<ul>
  <li><strong>The workflow files travel with you.</strong> <code>spec-start</code>, <code>spec-branch</code>, and <code>spec-approve</code> take the backlog, the plans, and the reviews from one branch to the next, committed or not — no stash, no checkout by hand, no backlog that goes back in time. <a href="/docs/releases/#between-stories">Between stories</a>.</li>
  <li><strong>Approvals that land.</strong> An approved story merges even when <code>.larapilot/</code> is committed (it was left behind before), a conflict in the workflow files settles itself, a story built on one still in review waits for it and lands with it, and approving a story no longer takes you off the branch you are working on. <code>spec-branch --sync</code> brings a branch level with a base that moved on — what a pull request that no longer merges needs.</li>
  <li><strong>Fewer tokens.</strong> A story is read once: <code>spec-show --task=</code> returns the task, not the story again. Stories are sized to their work, and the guideline every agent loads is shorter than in 6.0.</li>
  <li><strong>Verification everywhere.</strong> <code>larapilot:verify</code> runs through the PHP that runs Artisan (Windows, Sail, the dashboard), says why a run wrote no report, survives a timeout, and takes an evidence file for a criterion whose test runs in the frontend repository.</li>
  <li><strong>CVEs and the systems under the app.</strong> Lars and Oliver check the known vulnerabilities of every dependency <em>and</em> of what the app runs on — runtimes out of support, the server, container images — and never quote a CVE from memory. <a href="/docs/security/#cves-and-systems">Read more</a>.</li>
  <li><strong>A tighter door.</strong> With no token, the API and the MCP server over HTTP answer only under a name of your machine — not to a domain pointed at <code>127.0.0.1</code>; a file read through MCP is a file of the project.</li>
</ul>

<h2>Stories you can see and prove</h2>
<p>Stories gained <strong>Screens</strong> as functional wireframes, <strong>How it works</strong> and <strong>Architecture</strong> as Mermaid diagrams the dashboard sketches by hand, like the drawings of this site, and acceptance criteria as <strong>numbered EARS requirements</strong> with <code>verify:</code> and <code>traces:</code>. <strong>Open questions</strong> hold the plan until <code>larapilot:spec-answer</code> records each answer as a decision, and <strong><code>larapilot:verify</code></strong> maps every test to the criterion it proves — <code>spec-review</code> waits for it. <a href="/docs/stories/">Read more</a>.</p>
<?= shot('spec-verify', 'The Verification table of a story: every criterion with its test or evidence', ['url' => 'fernway.test/larapilot/specs/US-006#verification']) ?>

<h2>Stories that build on stories</h2>
<p>A story opens on a <strong>TL;DR</strong> and a <strong>summary</strong>, then the detail — scope, business rules, data, edge cases, notes for the plan — and its mockups open in a frame on its own page. <code>spec-start</code> puts it on its branch with the work of the stories it is blocked by already in it, so a story never stops because the starter kit of the one before is still waiting for review; <code>spec-approve</code> merges it back. Plans lost their git bootstrap task, and the inception asks in five short rounds what it used to ask in twenty. <a href="/docs/releases/#git">Read more</a>.</p>

<h2>A dashboard on shadcn/ui</h2>
<p>Every screen drawn with the tokens and components of shadcn/ui, in plain CSS with nothing remote: the <em>sidebar-07</em> shell that folds to its icons, a header with the breadcrumb and the signed-in user, a robot for a logo, section cards, outline badges, light and dark. <a href="/docs/dashboard/">Read more</a>.</p>

<h2>Global search</h2>
<p><strong>Search Larapilot…</strong> in the header — <kbd>⌘K</kbd> or <kbd>/</kbd> — finds stories, tasks, PRD sections, decisions, versions, documents, mockups, skills, and settings as you type, and opens each one on its place. Also <code>larapilot:search</code> and the MCP <code>SearchTool</code>. <a href="/docs/dashboard/#search">Read more</a>.</p>
<?= shot('search-dark', 'The search of the dashboard in dark mode, searching for stripe', ['url' => 'fernway.test/larapilot']) ?>

<h2>A new door, with passkeys</h2>
<p>The sign-in stands on its own — the form on one side, the loop of a story sketched by hand on the other — and every user can add passkeys: Touch ID, Face ID, Windows Hello, a phone, a security key. A passkey stands for the password and the authenticator together, in production too. WebAuthn is verified by Larapilot itself, with no dependency. <a href="/docs/access/">Read more</a>.</p>

<h2>MCP both ways</h2>
<p>Larapilot’s MCP server now also speaks Streamable HTTP at <code>/larapilot/mcp</code>, behind the API token, for agents on other machines. And the MCP servers of Claude Code, Cursor, VS Code, Gemini CLI, Junie, Kiro, and OpenCode become one list — on a page and in three commands — written to every agent at once. <a href="/docs/mcp-cli-api/">Read more</a>.</p>

<h2>Economics with AI, or the traditional way</h2>
<p>The same scope priced both ways — hours, time, running costs, AI tools, the price each justifies — with <code>pricing_basis</code> deciding who keeps the saving. The Plan lays its Gantt out either way; the Forecast reads the same model. <a href="/docs/economics/#with-ai-or-the-traditional-way">Read more</a>.</p>

<h2>Updates by themselves</h2>
<p><code>larapilot:self-update</code> and the <strong>Updates</strong> page, from the version at the foot of the sidebar: check, update, force an update, and a nightly run within the constraint of <code>composer.json</code>. <a href="/docs/upgrading/">Read more</a>.</p>

<h2>Breaking changes</h2>
<p>CSS variables renamed to shadcn’s, <code>/larapilot/mcp</code> taken, passkeys in <code>auth.yaml</code>, story comments removed, the plan and review gates of 6.0 stories, git moved by <code>spec-start</code> and <code>spec-approve</code> — see <a href="/docs/upgrading/#from-an-older-major">From an older major</a>.</p>

<h2 id="earlier-versions">Earlier versions</h2>
<ul>
  <li><strong>5.2</strong> — Larapilot on the stack an app already runs (Laravel 10, PHP 8.1, Boost 1, Sail), and versions as a dimension of the whole product.</li>
  <li><strong>5.1</strong> — the dashboard sign-in with roles and an authenticator, the API token, and Aikido or Hackly as the security scanner.</li>
  <li><strong>5.0</strong> — a context five times smaller for the agent: <code>larapilot:context</code>, runtime packs compiled for the settings, session tokens; the frontend companion for monorepos; workflow hooks.</li>
</ul>
<p>Every change of every version: the <a href="<?= REPO ?>/blob/main/CHANGELOG.md">changelog</a>.</p>
<?php },
];
