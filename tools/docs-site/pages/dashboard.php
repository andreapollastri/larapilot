<?php

return [
    'path' => '/docs/dashboard/',
    'title' => 'The dashboard',
    'description' => 'The Larapilot dashboard at /larapilot: board, global search, stories, plan, versions, roadmap, design, MCP servers, and read-only tools for the app — database, logs, mail, queue, dumps, Git.',
    'lead' => 'Your app serves it at <code>/larapilot</code>: everything the skills wrote, drawn for the people who do not open an editor — and a few tools every Laravel developer opens ten times a day.',
    'og' => ['title' => 'The Larapilot dashboard', 'kicker' => 'Docs · See'],
    'body' => function () { ?>

<p>The dashboard is built on <a href="https://ui.shadcn.com">shadcn/ui</a> tokens in plain CSS — no build step, no web font, nothing remote — in light and dark, on a phone too. A sidebar that folds to its icons (<kbd>Ctrl</kbd>/<kbd>⌘</kbd> <kbd>B</kbd>), a breadcrumb, the signed-in user top right, and the installed version at its foot. Who gets in follows <code>APP_ENV</code>: open on your machine, a sign-in on every shared host, hidden in production — see <a href="/docs/access/">Sign-in, roles &amp; passkeys</a>.</p>
<?= shot('board-dark', 'The Board of Fernway in dark mode', ['caption' => 'The Board, in dark mode.']) ?>

<h2 id="search">Search</h2>
<p><strong>Search Larapilot…</strong> in the header — or <kbd>Ctrl</kbd>/<kbd>⌘</kbd> <kbd>K</kbd>, or <kbd>/</kbd> anywhere you are not typing — searches everything Larapilot keeps, as you type: stories and tasks, the technical plans, the PRD section by section, the decisions, the versions and their release notes, the documents under <code>.larapilot/docs/</code> and <code>research/</code>, the mockups, the inception, the skills, and the settings.</p>
<ul>
  <li><strong>Matching</strong> — case and accents do not matter, every word must be found, a word in a title weighs more, and a code typed whole (<code>US-012</code>, <code>TASK-03</code>, <code>FR-004</code>, <code>release_mode</code>) comes first.</li>
  <li><strong>Where it opens</strong> — on its place: a task inside its story, the PRD on its section, a decision in the timeline, a setting on Settings. A document opens in a reader with the words marked.</li>
  <li><strong>All results</strong> — <kbd>Enter</kbd> with nothing selected opens <code>/larapilot/search</code>, with a filter per kind. A role finds only what it may open.</li>
</ul>
<?= shot('search', 'The command menu of the dashboard searching for waitlist: a story, a done story, two tasks, and the plan', ['url' => 'fernway.test/larapilot']) ?>
<p>The same search answers from the shell — <code>php artisan larapilot:search stripe webhook --in=documents</code> — and to agents through the MCP <code>SearchTool</code>.</p>

<h2 id="board">Board</h2>
<p>Every story by status, with search and filters on priority, epic, and status — or grouped by <strong>version</strong> or <strong>sprint</strong>, scoped to the versions you pick. A card shows the code, the title, the points, the priority, the version and sprint, the progress of its tasks, a mockup badge, and the merge that closed it. <strong>Download status</strong> and <strong>Download epics</strong> save the board as Markdown, filters included.</p>
<?= shot('board-versions', 'The Board grouped by version: 0.1.0, 0.2.0, 0.3.0', ['url' => 'fernway.test/larapilot?group=version']) ?>
<div class="shot-phones">
  <?= shot('board-mobile', 'The Board on a phone', ['url' => false, 'sizes' => '260px', 'caption' => 'The Board on a phone']) ?>
  <?= shot('spec-mobile', 'A story on a phone', ['url' => false, 'sizes' => '260px', 'caption' => 'A story on a phone']) ?>
</div>

<h2 id="a-story">A story</h2>
<p>A story opens on its <strong>TL;DR</strong>, then its body — the screens drawn, the Mermaid diagrams sketched — and its mockups in a frame of their own (desktop, tablet, phone; <strong>Open externally</strong> for a tab), then its plan and tasks (each task an anchor, so the search can open it), its mockups, its decisions, the open questions that hold the plan, and the <strong>Verification</strong> table of <code>larapilot:verify</code>. <strong>Download spec</strong> saves all of it as one Markdown file.</p>
<?= shot('spec', 'The story US-006 on the dashboard: its metadata, user story, and screens', ['url' => 'fernway.test/larapilot/specs/US-006']) ?>

<h2 id="plan">Plan</h2>
<p>Epics — or versions, or sprints — with milestones, schedule criticality, and the delivery forecast: a dependency-aware Gantt with open work queued from today. <strong>Estimates: Traditional · With AI</strong> lays it out either way, and the page says when the work ends both ways. <strong>Download plan</strong> saves it as Markdown.</p>
<?= shot('plan', 'The Plan: release milestones, the forecast, and the Gantt by epic', ['url' => 'fernway.test/larapilot/plan']) ?>

<h2 id="prd-and-inception">PRD and inception</h2>
<p>The PRD rendered, with a search of its own, the decision journal as a timeline, and two downloads: the PRD, and a functional analysis summary with the requirements numbered by priority. Inception shows the answers that shaped the product.</p>
<?= shot('prd', 'The PRD page: the rendered PRD and its sections', ['url' => 'fernway.test/larapilot/prd']) ?>

<h2 id="design">Design</h2>
<p>Every screen of the mockups as a card. A click opens the mockup as a site you browse — prev and next through every flow, the styles side by side with <strong>Use this style</strong>, and a zip to download.</p>

<h2 id="settings-and-skills">Settings, skills, docs</h2>
<p><strong>Settings</strong> explains every mode of the project and its options. <strong>Skills</strong> lists every skill your agents can run — Larapilot’s, Boost’s, another package’s, your own — and which agent has it, and shows what the agents are told: <code>CLAUDE.md</code>, <code>AGENTS.md</code>, and the rules around them. <strong>Docs</strong> is the delivery loop and the persona roster, in the app.</p>

<h2 id="mcp-servers">MCP servers</h2>
<p>Larapilot’s own MCP server — the stdio command and the HTTP address — and every MCP server of every agent of the project as one list. Admins add a server to all agents at once from a catalog (Linear, GitHub, Sentry, Notion, Figma, Context7, Playwright), remove one, and check whether a remote one answers. More in <a href="/docs/mcp-cli-api/#mcp-servers-of-the-project">MCP, CLI &amp; API</a>.</p>
<?= shot('mcp-servers', 'The MCP servers page: Larapilot over stdio and HTTP, and the servers of the project', ['url' => 'fernway.test/larapilot/mcp-servers']) ?>

<h2 id="agent">Agent</h2>
<p>For admins, on your own machine: a chat with the coding agent installed there — <strong>Claude Code</strong> (<code>claude</code>), <strong>Cursor</strong> (<code>cursor-agent</code>), or <strong>Codex</strong> (<code>codex</code>, ChatGPT) — run in the root of the project, to start the work of Larapilot without a terminal. Larapilot installs none of them: install the command line, and <strong>Agents &amp; accounts</strong> shows what the page found of it — where it is, its version, and the account it is signed in to.</p>
<ul>
  <li><strong>The account</strong> — the plan the command line is signed in to (Claude Pro or Max, your Cursor plan, ChatGPT Plus or Pro), or an API key of your own, per agent. A key is kept encrypted with <code>APP_KEY</code> in <code>.larapilot/agent/</code>, out of Git, and is never shown again; nothing of <code>.env</code> is handed to the agent.</li>
  <li><strong>Signing in</strong> — <strong>Sign in here</strong> runs the sign-in of the command line itself (<code>claude auth login</code>, <code>cursor-agent login</code>, <code>codex login</code>) and shows its terminal on the page: open the page it gives, type or paste what it asks for, and the agent is on your plan. Larapilot is that terminal and no more — what you type goes to the command and is kept nowhere, a pasted code is drawn as dots, and the credentials stay where the command line keeps them. The same command in a terminal of the machine does the same; on Windows, where the page has no terminal to give it, that is the way. Codex takes its sign-in back on <code>localhost</code>: approve it in a browser on the machine the agent is on.</li>
  <li><strong>The skills</strong> — <kbd>/</kbd> in a message lists them (<code>/larapilot-inception</code>, <code>/larapilot-plan US-001</code>…), and an empty chat offers the ones a project starts from.</li>
  <li><strong>What the agent does</strong> — its replies as they are typed, its reasoning, and every command, edit, search, and to-do list, with the output in the colours of a terminal; then the time, the cost, and the tokens of the turn, when the agent tells them.</li>
  <li><strong>Questions and permissions</strong> — a question of the agent is a card: pick an option, or write your own. With Claude Code in <em>Ask first</em>, an edit or a command waits for <strong>Allow</strong>, <strong>Always allow</strong> (a rule of the chat, which you can take back), or <strong>Deny</strong> with a note; a plan waits to be approved.</li>
  <li><strong>How it runs</strong> — per chat: the agent, the model, the reasoning effort, and how much it may do by itself. Cursor in <em>Agent</em> and Codex in <em>Workspace</em> edit files and run commands without asking — their command lines cannot ask a page; <em>Plan</em>, <em>Ask</em>, and <em>Read only</em> change nothing.</li>
  <li><strong>While it works</strong> — write the next message and it is sent when the turn ends, stop the turn, or stop it and send at once (<kbd>Ctrl</kbd>/<kbd>⌘</kbd> <kbd>Enter</kbd>). The turn goes on with the page closed; the chats are kept on the machine and go on from the session of the agent.</li>
</ul>
<p>An agent runs commands and edits files as the user of the web server. The page is there on a developer’s machine only (<code>APP_ENV=local</code>), and answers a request that names that machine — not a domain pointed at <code>127.0.0.1</code>. <code>LARAPILOT_AGENT=true</code> serves it where the dashboard asks for a sign-in, <code>false</code> nowhere; production never has it. See <a href="/docs/configuration/#the-env-file">Configuration</a>.</p>

<h2>Insights</h2>
<p><strong>Forecast</strong>, <strong>Usage</strong>, and <strong>Economics</strong> are on <a href="/docs/economics/">Economics &amp; forecasts</a>; <strong>Security</strong>, <strong>SBOM</strong>, and <strong>Errors</strong> on <a href="/docs/security/">Security &amp; quality</a>.</p>

<h2>Tools for the app</h2>
<p>These pages read the application the dashboard runs in. They never write, they follow the role, and they never show a secret.</p>

<h3 id="file-manager">File manager</h3>
<p>For admins: the five folders you hand the skills — <code>brand/</code>, <code>client-materials/</code>, <code>design-systems/</code>, <code>legacy/</code>, <code>skills/</code> — to browse, preview (PDFs read in the page), upload (whole folders keep their structure), rename, delete, and zip. A sixth, <strong>Project</strong>, shows the application itself, read only, with credentials masked and dot folders left out.</p>

<h3 id="database">Database</h3>
<p>The tables and views of the database in <code>.env</code>, whatever the driver: rows with sort, search, and foreign keys that lead to the row they point at; the structure and the <code>CREATE</code> statement; a <strong>diagram</strong> of the tables and their keys, as SVG or PDF; the <strong>migrations</strong> that ran and the ones to run. Downloads: the whole database as SQL, the structure alone, Laravel migrations, and seeders — with <strong>Anonymize personal data</strong>. Passwords and tokens are never shown; a developer in production sees anonymized rows only.</p>
<?= shot('database-diagram', 'The database diagram of Fernway: every table with its columns and the foreign keys between them', ['url' => 'fernway.test/larapilot/database?view=diagram']) ?>

<h3 id="anonymization">Anonymization</h3>
<p>For admins: what every column becomes in an anonymized copy — keep, hide, same shape, or any Faker formatter in any of its locales — with an example beside it. Safe defaults for every column with no line of its own; the same value always becomes the same replacement, so relations survive. The map is <code>anonymization.yaml</code>, committed.</p>

<h3 id="logs">Logs</h3>
<p>The log files of the app read as entries, the newest first: by level, period, or words, or with the repeats counted. An exception shows where it was thrown and the frames of your code apart from the framework’s. Passwords, tokens, keys, and cookies are <code>[REDACTED]</code>, on screen and in the download. Any size: a file is read from its end.</p>
<?= shot('logs', 'The Logs page: a ClassFullException opened on the frames of the application', ['url' => 'fernway.test/larapilot/logs']) ?>

<h3 id="laravel">Laravel</h3>
<p>Five tabs: the drivers in use and what is cached; the <strong>schedule</strong>, next run first; the <strong>queue</strong>, its jobs waiting, delayed, and failed; every <strong>mail</strong> the app sent, as it left; every <strong>dump</strong>, with the line that dumped it. Mail and dumps are kept on a developer’s machine only.</p>
<div class="shot-pair">
  <?= shot('laravel-mail', 'A booking confirmation as the application sent it', ['url' => 'fernway.test/larapilot/laravel/mail', 'sizes' => '(max-width: 640px) 100vw, 390px']) ?>
  <?= shot('laravel-queue', 'The queue: jobs waiting, delayed, and the failed ones', ['url' => 'fernway.test/larapilot/laravel/queue', 'sizes' => '(max-width: 640px) 100vw, 390px']) ?>
</div>

<h3 id="git">Git</h3>
<p>Twelve months of contributions as a heatmap, every branch measured against the branch it is heading for, and the history drawn as a graph with each commit on the branch it was made on. Filter by developer.</p>
<?= shot('git', 'The Git page: the history graph with Gitflow branches', ['url' => 'fernway.test/larapilot/git']) ?>

<h2>Workspace</h2>
<ul>
  <li><strong>About</strong> — Laravel, PHP, the database, and Node with their support windows, the packages that shape an upgrade, and every file that pins a version.</li>
  <li><strong>Updates</strong> — for admins, from the version number at the foot of the sidebar: the installed version, the newest release, <strong>Check now</strong>, <strong>Update</strong>, <strong>Force update</strong>, nightly updates, and the last run as a terminal — the colours Composer and Artisan wrote, followed line by line while the update runs (see <a href="/docs/upgrading/">Upgrading</a>).</li>
  <li><strong>Users</strong>, <strong>API token</strong> — for admins, on <a href="/docs/access/">Sign-in, roles &amp; passkeys</a> and <a href="/docs/mcp-cli-api/#the-json-api">the API</a>.</li>
</ul>
<?php },
];
