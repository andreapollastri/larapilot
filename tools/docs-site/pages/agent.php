<?php

return [
    'path' => '/docs/agent/',
    'title' => 'The agent on the dashboard',
    'nav' => 'Agent',
    'description' => 'The Agent page of the Larapilot dashboard: a chat with Claude Code, Cursor, or Codex on your own plan — skills from a slash, questions and permissions answered on the page, sign-in without a terminal, and how it runs underneath.',
    'lead' => 'A chat at <code>/larapilot/agent</code> with the coding agent installed on your machine — <strong>Claude Code</strong>, <strong>Cursor</strong>, or <strong>Codex</strong> — on your own plan or API key. A slash starts a skill, the work shows as it happens, and what the agent asks — a question, or with Claude Code a permission — is answered on the page.',
    'og' => ['title' => 'The agent on the dashboard', 'kicker' => 'Docs · See'],
    'body' => function () { ?>

<?= video('agent', 'One turn of the Agent page on Fernway: a slash starts /larapilot-plan US-015, the agent asks before its first command, asks the open question of the story as a card, shows the file it writes before it is written, saves the plan, and the Board shows the story as planned.', [
    'url' => 'fernway.test/larapilot/agent',
    'caption' => 'One turn on Fernway, the demo app of these docs: <code>/larapilot-plan US-015</code>, from the slash to the Board. The agent of the recording is a scripted stand-in for Claude Code, so it can be shot again on any machine; the commands it runs, and what they print, are Larapilot’s own.',
]) ?>

<h2 id="what-it-is">What it is</h2>
<p>The Agent page is a window on the command line you already have: <code>claude</code>, <code>cursor-agent</code>, or <code>codex</code>, run in the root of the project. Larapilot installs none of them, holds no account of its own, and speaks to no model — it starts the command line, hands it your message, and draws what it answers. The agent is the one you would open in a terminal, with the same skills, the same guidelines, and the same files in <code>.larapilot/</code>.</p>
<ul>
  <li><strong>What it is for</strong> — starting the work of Larapilot without a terminal: an inception with the product owner beside you, a plan from the page of the story, a review while the Board is open in the next tab.</li>
  <li><strong>What it is not</strong> — a hosted agent. It is served on a developer’s machine, to admins, and never in production (<a href="#where-it-is-served">where it is served</a>). A team on one server, each person in a workspace of their own, is <a href="/docs/use-cases/#a-team-on-one-server-studio">Studio</a>.</li>
</ul>

<h2 id="before-you-start">Before you start</h2>
<p>Three things, once per machine:</p>
<ol>
  <li><strong>The dashboard, on your machine.</strong> With <code>APP_ENV=local</code> the page is at <code>/larapilot/agent</code> — <em>Workspace → Agent</em> in the sidebar.</li>
  <li><strong>A command line.</strong> Install the agent you use; the page finds it where its installer put it.</li>
  <li><strong>An account.</strong> Sign the command line in to your plan — from the page, or in a terminal — or give the page an API key (<a href="#agents-and-accounts">Agents &amp; accounts</a>).</li>
</ol>
<?= code("# Claude Code — on Claude Pro, Max, Team, or Enterprise
curl -fsSL https://claude.ai/install.sh | bash
claude auth login

# Cursor — on your Cursor plan
curl https://cursor.com/install -fsS | bash
cursor-agent login

# Codex — on ChatGPT Plus, Pro, Business, or Enterprise
npm install -g @openai/codex
codex login", 'bash', 'One of the three') ?>
<p>The sign-in can wait: <strong>Sign in here</strong> runs the same command from the page. And each agent can run on an API key instead of a plan — Anthropic’s, Cursor’s, or OpenAI’s — given to the page, not written in <code>.env</code>.</p>
<p>The skills come from the project, not from the page: <code>php artisan boost:install</code> (or <code>larapilot:update</code>) publishes them, and the slash lists what it finds — see <a href="/docs/getting-started/">Getting started</a>.</p>
<?= callout('<p><strong>“Not installed”, and it is?</strong> A web server has a shorter <code>PATH</code> than your terminal. The page looks in the places the installers use — <code>~/.local/bin</code>, <code>~/.claude/local</code>, the global folders of npm, pnpm, bun, Volta, nvm, and fnm, Herd, Homebrew, <code>/usr/local/bin</code> — and when the command is somewhere else, <code>.env</code> names it: <code>LARAPILOT_AGENT_CLAUDE_BIN</code>, <code>LARAPILOT_AGENT_CURSOR_BIN</code>, or <code>LARAPILOT_AGENT_CODEX_BIN</code>, with the path <code>which claude</code> prints.</p>', 'tip') ?>

<h2 id="a-first-turn">A first turn</h2>
<p>The pictures below are the turn of the video, stop by stop: on Fernway, the plan of <strong>US-015</strong> — a story that still has an open question.</p>

<h3 id="the-empty-chat">The empty chat</h3>
<p>A new chat offers the skills a project starts from — an inception, the backlog, a plan, an implementation, a review, autopilot, triage, design, ship — each one a slash command put in the message for you to complete. Only the skills the project has are offered.</p>
<?= shot('agent', 'The Agent page with no chat yet: “What are we building?”, the skills of the workflow as buttons, and the message box with the agent, the model, the mode, and the effort under it', ['url' => 'fernway.test/larapilot/agent']) ?>
<p>Under the message, four choices say how the chat runs: the <strong>agent</strong>, its <strong>model</strong> (<em>Other model…</em> takes any alias or id the command line knows), the <strong>mode</strong> — how much it may do by itself — and, where the agent has one, the reasoning <strong>effort</strong>. They can change between turns, and a new chat starts the way the last one was set.</p>

<h3 id="a-slash-starts-a-skill">A slash starts a skill</h3>
<p><kbd>/</kbd> at the start of a message lists the skills: Larapilot’s, and the custom ones of the project, marked <em>project</em>. Type to narrow the list, move with the arrows, take one with <kbd>Enter</kbd> or <kbd>Tab</kbd>, then write what it should work on — a story code, an idea in quotes, nothing at all. <kbd>Enter</kbd> sends; <kbd>Shift</kbd> <kbd>Enter</kbd> is a new line.</p>
<?= shot('agent-skills', 'The message box with /larapilot-p typed and the list of the skills that match: larapilot-plan, larapilot-prd, and the others, each with what it does', ['url' => 'fernway.test/larapilot/agent']) ?>
<p>Claude Code runs a skill by its name. Cursor and Codex — or any agent whose folder never received that skill — are told where its file is and to follow it from the first step, which is what the slash means. A slash that names no skill of the project goes to the agent as you wrote it; the commands Claude Code answers without a terminal (<code>/compact</code>, <code>/review</code>) are in the list too, under the skills.</p>

<h3 id="files-and-pictures">Files and pictures</h3>
<p><kbd>@</kbd> names a file of the project: type part of its path and take it from the list. The paper clip, a paste, or a drop attaches files of yours — up to 10 a message, 10 MB each. Claude Code sees the pictures; every other file, and every file with Cursor and Codex, is saved beside the chat and the agent is told where to read it.</p>

<h3 id="it-asks-before-it-acts">It asks before it acts</h3>
<p>With Claude Code in <em>Ask first</em>, a command or an edit waits for you. <strong>Allow</strong> lets this one through, <strong>Always allow</strong> adds a rule to the chat so the same kind of command stops asking, and <strong>Deny</strong> sends it back — with a note, when you write one, saying what to do instead.</p>
<?= shot('agent-permission', 'A permission request on the Agent page: Claude Code wants to run php artisan larapilot:spec-show US-015, with Deny, Always allow php artisan larapilot, and Allow', ['url' => 'fernway.test/larapilot/agent']) ?>

<h3 id="its-questions-are-cards">Its questions are cards</h3>
<p>US-015 has an open question, and <a href="/docs/stories/#open-questions">a plan waits for those</a>. The agent asks it where you are: pick an option — the number keys do it too — or write an answer of your own, and <strong>Send answer</strong>. Here the answer is then recorded on the story with <code>larapilot:spec-answer</code>, by the agent, for everyone who reads the story after you.</p>
<?= shot('agent-question', 'A question of the agent as a card: Is revenue shown with or without VAT? — three options with what each means, room for another answer, Skip, and Send answer', ['url' => 'fernway.test/larapilot/agent']) ?>

<h3 id="a-file-before-it-is-written">A file, before it is written</h3>
<p>An edit asks with its diff: what it takes away, what it puts in its place, and where. This one is the payload of the plan — the tasks, their hours, their order — before <code>larapilot:validate-plan</code> and <code>larapilot:spec-plan</code> read it.</p>
<?= shot('agent-write', 'A permission request to write a file: the path of the plan payload and its lines in green, with Deny and Allow', ['url' => 'fernway.test/larapilot/agent']) ?>

<h3 id="the-end-of-a-turn">The end of a turn</h3>
<p>The to-do list is ticked, every command shows how it ended, and the last line tells what the turn took: the time, the steps, the cost, and the tokens, when the agent reports them. The story is <strong>PLANNED</strong> — written by the same Artisan commands as from a terminal, so the Board, the Plan, and the story page show it at the next load.</p>
<?= shot('agent-done', 'The end of the turn: the to-do list complete, the commands that validated and saved the plan, the summary of the five tasks, and the line with the time, the cost, and the tokens', ['url' => 'fernway.test/larapilot/agent']) ?>
<?= shot('agent-board', 'The Board after the turn: US-015 in the Planned column, with none of its five tasks done yet', ['url' => 'fernway.test/larapilot', 'caption' => 'The Board after the turn: US-015 under Planned, its five tasks to do.']) ?>

<h2 id="what-you-see">What you see while it works</h2>
<?= shot('agent-chat', 'The same turn from its first line: the skill as a chip, the first reply, a command with the rule that always allows it, the question with its answer, the command that recorded the answer, and the file written', ['url' => 'fernway.test/larapilot/agent', 'caption' => 'The turn from its first line: what was asked, what was answered, and every command in between.']) ?>
<ul>
  <li><strong>Replies</strong> — as they are typed, as Markdown: tables, code, lists.</li>
  <li><strong>Reasoning</strong> — as it comes, then folded under <em>Reasoning</em>, when the model shares it.</li>
  <li><strong>Commands</strong> — a card each, with what the agent said it is for; open it for the output, in the colours of a terminal. A command that failed is marked, and so is one you denied.</li>
  <li><strong>Edits</strong> — the file and its diff, with the line numbers it has in the file. Searches, pages fetched from the web, and the tools of an MCP server (<em>server · tool</em>) are cards too; what a subagent does is nested under the task it was given.</li>
  <li><strong>The to-do list</strong> — one per turn, kept where the agent last touched it.</li>
  <li><strong>What runs in the background</strong> — a server, a watcher, a subagent: a strip above the message, with a stop for each. The turn can end while they go on.</li>
  <li><strong>How full the conversation is</strong> — a ring in the header, with Claude Code. A line in the chat says when it was compacted.</li>
  <li><strong>The result</strong> — <em>Done · 18s · 14 steps · $0.41 · 66.9k in · 3.2k out</em>, or why the turn did not finish.</li>
</ul>
<?= shot('agent-command', 'The command that saved the plan, opened: what the agent said it was for, the command, and the JSON envelope it printed', ['url' => 'fernway.test/larapilot/agent', 'caption' => 'A command of the turn, opened on what it printed.']) ?>
<p><strong>While a turn runs</strong> you can write the next message: it is queued — edit it, take it out — and sent when the turn ends. <strong>Send now</strong>, or <kbd>Ctrl</kbd>/<kbd>⌘</kbd> <kbd>Enter</kbd>, hands it to Claude Code in the middle of the turn, which reads it at its next step; Cursor and Codex cannot be told while they work, so their turn is stopped and the message sent. <kbd>Esc</kbd> or the button stops a turn: the session stays, and the next message goes on from there. The header says <em>Working</em> or <em>Waiting for you</em>, and the title of the tab gains a dot when an answer is yours to give.</p>
<p><strong>The page can be closed.</strong> The agent runs in a process of its own: the turn goes on, and the chat is there when you come back — listed on the left with the others, each with the agent it runs on and whether it is working or waiting. A chat is kept on the machine until you delete it.</p>
<p id="restore-files"><strong>Restore files</strong>, on a message of yours, puts the files Claude Code edited since then back as they were before it. The page shows which ones first. What a command changed is not among them — a migration, an install, a file written by a script: Git is for those.</p>
<h3 id="keys">Keys</h3>
<?= table(['Key', 'What it does'], [
    ['<kbd>Enter</kbd> · <kbd>Shift</kbd> <kbd>Enter</kbd>', 'Send · a new line'],
    ['<kbd>Ctrl</kbd>/<kbd>⌘</kbd> <kbd>Enter</kbd>', 'Send now, without waiting for the turn'],
    ['<kbd>/</kbd> · <kbd>@</kbd>', 'Skills and commands · files of the project'],
    ['<kbd>↑</kbd> <kbd>↓</kbd>', 'What you wrote before, in an empty message'],
    ['<kbd>Shift</kbd> <kbd>Tab</kbd>', 'The next mode — never the ones without a guard'],
    ['<kbd>Esc</kbd>', 'Close the list, or stop the turn'],
]) ?>
<p>A message not sent yet is kept as a draft, per chat. From the menu of a chat you can rename it, export it as Markdown, and turn on a notification for when a turn ends or something is asked.</p>
<div class="shot-phones">
  <?= shot('agent-mobile', 'The end of the same turn on a phone', ['url' => false, 'sizes' => '260px', 'caption' => 'On a phone']) ?>
  <?= shot('agent-dark', 'The end of the same turn in dark mode', ['url' => false, 'sizes' => '260px', 'caption' => 'In dark mode']) ?>
</div>

<h2 id="questions-and-permissions">Questions and permissions</h2>

<h3 id="modes">How much an agent may do</h3>
<p>The <strong>mode</strong> of a chat is the agent’s own — Claude Code’s permission mode, Cursor’s mode, Codex’s sandbox — under one name. With Claude Code a change applies at once, in the middle of a turn too; with Cursor and Codex, from the next turn.</p>
<?= table(['Agent', 'Mode', 'What it does'], [
    ['Claude Code', '<strong>Ask first</strong> — the default', 'Asks on the page before it edits a file or runs a command'],
    ['', '<strong>Accept edits</strong>', 'Edits files without asking; still asks before most commands'],
    ['', '<strong>Plan</strong>', 'Reads and plans, changes nothing — then asks you to approve the plan'],
    ['', '<strong>Auto</strong>', 'Claude Code decides what is safe to run by itself, on the plans and models that offer it'],
    ['', '<strong>Bypass permissions</strong>', 'Runs everything without asking. Only on a machine you can afford to break; refused when the agent runs as root'],
    ['Cursor', '<strong>Agent</strong> — the default', 'Edits files and runs commands on this machine <em>without asking</em>'],
    ['', '<strong>Plan</strong>, <strong>Ask</strong>', 'Plans, or answers about the code; change nothing'],
    ['Codex', '<strong>Workspace</strong> — the default', 'Edits the files of the project and runs commands inside Codex’s sandbox, <em>without asking</em>'],
    ['', '<strong>Read only</strong>', 'Reads and answers; changes nothing'],
    ['', '<strong>Full access</strong>', 'No sandbox: any command, with the network. Only on a machine you can afford to break'],
]) ?>
<?= callout('<p><strong>Cursor and Codex cannot ask a page.</strong> Their command lines have no way to stop and wait for an Allow, so they run in the mode you pick. To read what one would do before it does it, start the chat in <em>Plan</em>, <em>Ask</em>, or <em>Read only</em>, then change the mode for the next turn.</p>', 'warn') ?>

<h3 id="permissions">Permissions, with Claude Code</h3>
<ul>
  <li><strong>Allow</strong> — this command, this edit, once.</li>
  <li><strong>Always allow</strong> — a rule of this chat, in Claude Code’s own syntax: the one it suggests with the request, or one read from a plain command — <code>php artisan migrate …</code>, <code>npm run build …</code>, <code>vendor/bin/pest …</code>. A line with shell syntax in it — a pipe, <code>&amp;&amp;</code>, a redirect — gets no rule: nothing narrow enough says what it is, so it asks every time. A tool of an MCP server is allowed as that tool, and nothing wider.</li>
  <li><strong>The rules of a chat</strong> — counted in its header. Open the list and remove one, and the agent asks again. A rule never leaves its chat, and <em>Plan</em> still changes nothing.</li>
  <li><strong>Deny</strong> — with what to do instead, if you write it: the agent reads the note and goes on from there.</li>
  <li><strong>A plan</strong> — in <em>Plan</em> mode the agent ends with its plan, rendered, and waits: <strong>Approve, accept edits</strong> carries it out without asking for each file, <strong>Approve, ask me first</strong> asks as usual; <strong>Keep planning</strong> sends it back with your note.</li>
</ul>

<h3 id="questions">Questions, with every agent</h3>
<p>One question at a time, each with its options and room for your own words; several questions go <strong>Next</strong> and <strong>Back</strong>. <strong>Skip</strong> tells the agent to go on with what it thinks best and to say what it assumed. Claude Code asks through its question tool and waits for the answer. Cursor and Codex have no such tool when they run headless, so Larapilot tells them, once per session, how to end a reply with a question the chat can draw — and your answer goes back as the next message.</p>

<h2 id="agents-and-accounts">Agents &amp; accounts</h2>
<p><strong>Agents &amp; accounts</strong>, at the foot of the list of chats, shows what this machine has of each command line — whether it is installed, its version, the account it is signed in to — and takes the two decisions that are yours: what the agent runs on, and its sign-in. A dot on the button says the agent of the chat is missing one of the two.</p>
<?= shot('agent-accounts', 'Agents & accounts: Claude Code installed and signed in to a Max plan, with the choice between the plan and an API key; Cursor installed and not signed in, with its sign-in command and Sign in here', ['url' => 'fernway.test/larapilot/agent', 'caption' => 'One command line signed in, one waiting for its sign-in. An agent that is not installed shows the command that installs it.']) ?>

<h3 id="plan-or-api-key">A plan, or an API key</h3>
<ul>
  <li><strong>The plan the command line is signed in to</strong> — the default. The agent runs as it does in your terminal, on your subscription. An API key left in the environment of the web server is taken away from the agent first: it would be billed instead of the plan, without a word.</li>
  <li><strong>An API key</strong> — per agent, billed to the key. It is kept encrypted with <code>APP_KEY</code> in <code>.larapilot/agent/settings.json</code>, readable by the user of the web server alone and out of Git; the page shows its last four characters and never the key again. <strong>Forget the key</strong> removes it. If <code>APP_KEY</code> changes, the key cannot be read any more, and is asked again.</li>
</ul>
<p>The token of a Claude plan (<code>claude setup-token</code>) is not an API key, and is refused: Larapilot keeps no token of a plan. A plan is signed in to by its command line, which keeps its own credentials.</p>

<h3 id="signing-in-from-the-page">Signing in from the page</h3>
<p><strong>Sign in here</strong> runs the sign-in of the command line itself — <code>claude auth login</code>, <code>cursor-agent login</code>, <code>codex login</code> — on a terminal of its own, and shows its screen on the page. Open the page it gives, come back, type or paste what it asks for, and the agent is on your plan.</p>
<ul>
  <li><strong>Larapilot is that terminal and no more.</strong> The exchange is between the command line and its vendor. What you type goes to the command and is kept nowhere, a pasted code is drawn as dots, and the credentials land where the command line keeps them — as when you run it by hand.</li>
  <li><strong>The link is the vendor’s.</strong> The page offers to open it only when it points where that sign-in happens: Anthropic for Claude Code, Cursor for Cursor, OpenAI for Codex.</li>
  <li><strong>A sign-in nobody reads is stopped</strong> — after three minutes without the page open on it, and after fifteen in any case.</li>
  <li><strong>Codex</strong> takes its sign-in back on <code>localhost</code>: approve it in a browser on the machine the agent is on.</li>
  <li><strong>Windows</strong> gives a page no terminal to hand the command: sign in from a terminal there. The command is shown, with a button that copies it.</li>
</ul>

<h2 id="how-it-runs">How it runs</h2>
<?= diagram('agent') ?>
<p>The page and the agent never talk to each other. A request writes what you asked — a message, an answer, a stop — in the inbox of the chat, wakes the runner when none is there, and answers at once. The <strong>runner</strong> is <code>php artisan larapilot:agent-run</code>, started in the background: it takes the inbox in order, drives the command line, and appends everything said and done to one file. The page reads that file from where it left off, three times a second while a turn runs.</p>
<ul>
  <li><strong>In the root of the project</strong>, as the user of the web server — the files it writes and the commands it runs are that user’s.</li>
  <li><strong>With the environment of a developer’s shell</strong>: a home, so the command line finds its own sign-in, and a <code>PATH</code> with the PHP of the project first, so <code>php artisan</code> is the PHP the application runs on.</li>
  <li><strong>With nothing of <code>.env</code></strong>. Laravel puts those variables in the environment of a request; the agent is started without them, and a command it runs reads <code>.env</code> from the file, as in a terminal — so the test suite uses the database of <code>phpunit.xml</code>, not yours.</li>
  <li><strong>Claude Code</strong> stays up between turns: the next message is one more line on its input. A process that waits longer than <code>LARAPILOT_AGENT_IDLE_MINUTES</code> (10) is let go, and the chat goes on from its session at the next message. <strong>Cursor</strong> and <strong>Codex</strong> start once per turn, and resume their session each time.</li>
  <li><strong>A chat belongs to its agent’s session.</strong> Change the agent of a chat and the new one starts from your next message, without what the other was told.</li>
</ul>
<p>Everything is under <code>.larapilot/agent/</code>, which Larapilot adds to <code>.gitignore</code> the first time it writes there: chats and accounts are a machine’s, never a commit’s.</p>
<?= table(['File', 'What it holds'], [
    ['<code>settings.json</code>', 'The agent a new chat starts with, and for each agent the account, the model, the mode, and the effort last used. An API key is in here, encrypted'],
    ['<code>conversations/{id}/meta.json</code>', 'A chat: its agent and how it is set, the session to resume, its rules, whether a turn runs, what the agent is waiting to be told'],
    ['<code>conversations/{id}/events.ndjson</code>', 'Everything said and done, one JSON line each, only ever appended'],
    ['<code>conversations/{id}/files/</code>', 'What you attached, and the pictures its tools returned'],
    ['<code>conversations/{id}/inbox/</code>', 'What the page asked of the runner and it has not taken yet'],
    ['<code>conversations/{id}/runner.log</code>', 'What the runner said of itself: where to look when a turn never started'],
    ['<code>login/{agent}/</code>', 'A sign-in while it lasts: its screen, and the keys on their way to the command — nothing after it ends'],
]) ?>

<h2 id="where-it-is-served">Where it is served</h2>
<p>An agent runs commands and edits files, on the plan or the key of whoever set it up. So the page is narrower than the rest of the dashboard:</p>
<?= table(['Where', 'The Agent page'], [
    ['Your machine — <code>APP_ENV=local</code>', 'There, with nothing to set'],
    ['A shared host — staging, QA, a preview', 'Not there, unless <code>LARAPILOT_AGENT=true</code>: then behind the sign-in of the dashboard, for admins'],
    ['Anywhere, with <code>LARAPILOT_AGENT=false</code>', 'Not there'],
    ['Production', 'Never, whatever the setting'],
]) ?>
<ul>
  <li><strong>Admins only.</strong> On a dashboard with users, a developer, a PM, or a client never sees the page (<a href="/docs/access/">Sign-in, roles &amp; passkeys</a>).</li>
  <li><strong>The machine, by its own name.</strong> Where the dashboard is open with no sign-in, the page answers a request that names the machine — an IP address, <code>localhost</code>, a <code>.test</code>, <code>.localhost</code>, <code>.local</code>, <code>.internal</code>, or <code>.home.arpa</code> domain, the host of <code>APP_URL</code>, or one listed in <code>LARAPILOT_API_OPEN_HOSTS</code> — and refuses a domain that merely points at <code>127.0.0.1</code>, which a page of another site could use to reach it.</li>
  <li><strong>In the audit log</strong> — who started an agent, which one, and in which mode; who started a sign-in; a change of account. Never a key, and never what was said or typed.</li>
</ul>

<h2 id="settings">Settings</h2>
<p>All in <code>.env</code>, all optional:</p>
<?= table(['Variable', 'What it does'], [
    ['<code>LARAPILOT_AGENT</code>', 'Empty: the page is on a developer’s machine only. <code>true</code>: wherever the dashboard asks for a sign-in. <code>false</code>: nowhere. Never in production'],
    ['<code>LARAPILOT_AGENT_DEFAULT</code>', 'The agent a first chat starts with: <code>claude</code> (the default), <code>cursor</code>, or <code>codex</code>. After that, a new chat starts with the agent last used'],
    ['<code>LARAPILOT_AGENT_CLAUDE_BIN</code><br><code>LARAPILOT_AGENT_CURSOR_BIN</code><br><code>LARAPILOT_AGENT_CODEX_BIN</code>', 'The full path of a command line the web server does not find by itself'],
    ['<code>LARAPILOT_AGENT_IDLE_MINUTES</code>', 'Minutes a Claude Code process waits for the next message before it is let go (10)'],
    ['<code>LARAPILOT_API_OPEN_HOSTS</code>', 'More names the open dashboard answers the Agent page under, comma-separated; <code>*.example.dev</code> for every subdomain. Shared with the <a href="/docs/mcp-cli-api/#the-json-api">open API</a>'],
]) ?>

<h2 id="when-something-is-wrong">When something is wrong</h2>
<p>What a command line says when it gives up is meant for a terminal. The chat turns the cases it knows into a sentence you can act on:</p>
<?= table(['The chat says', 'What to do'], [
    ['<em>… is not installed on this machine, or the web server does not find it</em>', 'Install it — the command is on <strong>Agents &amp; accounts</strong> — or name its path in <code>.env</code> (<a href="#before-you-start">before you start</a>)'],
    ['<em>… is not signed in, or its credentials are no longer valid</em>', '<strong>Sign in here</strong>, the same command in a terminal, or an API key; then send the message again'],
    ['<em>The usage limit of … has been reached</em>', 'Wait for it to reset, or pick another agent for the next turn'],
    ['<em>The account behind this API key has run out of credit</em>', 'Top it up, or switch the agent to the plan its command line is signed in to'],
    ['<em>The model chosen is not available on this account</em>', 'Pick another model and send again'],
    ['<em>The earlier session of this conversation is no longer on this machine</em>', 'Send the message again: the chat starts from there'],
    ['<em>The agent of this chat is no longer running: its runner stopped, or could not start</em>', 'Send again. If it repeats, the last lines of <code>runner.log</code> are in the message: most often <code>php artisan</code> does not run as the user of the web server'],
    ['<em>“Bypass permissions” cannot be used while the agent runs as root</em>', 'Pick another mode — or do not run the web server as root'],
    ['<em>The agent answers this machine by its own name only</em>', 'Open the dashboard on <code>localhost</code>, a <code>.test</code> domain, or the host of <code>APP_URL</code>'],
    ['<em>Only an admin talks to the agent</em>', 'Sign in as an admin: the page runs commands and edits the project'],
    ['A 404 at <code>/larapilot/agent</code>', 'The page is not served here: not a developer’s machine and no <code>LARAPILOT_AGENT=true</code>, or production'],
]) ?>

<h2 id="the-page-or-your-editor">The page, or your editor?</h2>
<p>Both, as it suits the moment: they are the same agent on the same files. In your editor the agent sees what you have open, and the diff is where you review it. On the page nothing needs a terminal, the questions are cards anyone at the screen can answer, and the Board is one click away. A story planned from the page is implemented from the editor without a word of handover — the plan is in <code>.larapilot/</code>, where the next skill reads it.</p>
<?= cards([
    ['/docs/skills/', 'Skills', 'What each <code>/larapilot-*</code> skill does, and which one to start with.'],
    ['/docs/dashboard/', 'The dashboard', 'Every other page: the Board, a story, the Plan, the tools for the app.'],
    ['/docs/access/', 'Sign-in, roles &amp; passkeys', 'Who gets into the dashboard, and what each role sees.'],
]) ?>
<?php },
];
