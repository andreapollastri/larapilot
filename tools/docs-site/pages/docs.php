<?php

return [
    'path' => '/docs/',
    'title' => 'Documentation',
    'nav' => 'Overview',
    'description' => 'The Larapilot documentation: install it, learn the loop, write stories you can see and prove, run the skills, read the dashboard, and connect your agents, trackers, and scanners.',
    'lead' => 'Larapilot is a Laravel package that gives your AI agent a product process — and keeps every step of it as a file in your repository. Start here.',
    'og' => ['title' => 'The Larapilot documentation', 'kicker' => 'Docs'],
    'body' => function () { ?>

<?= cards([
    ['/docs/getting-started/', 'Getting started', 'Install the package, set up Laravel Boost, and write your first story in five minutes.'],
    ['/docs/how-it-works/', 'How it works', 'The loop, the three layers, the status of a story, the team of personas, and the files in <code>.larapilot/</code>.'],
    ['/docs/stories/', 'Stories you can see and prove', 'The PRD, stories with screens and diagrams, EARS criteria, open questions, and <code>larapilot:verify</code>.'],
    ['/docs/skills/', 'Skills', 'Every <code>/larapilot-*</code> skill: which one to start with, and what each one does.'],
    ['/docs/dashboard/', 'The dashboard', 'Board, plan, versions, roadmap, design, and the pages for your app: database, logs, mail, queue, Git.'],
    ['/docs/agent/', 'The agent on the dashboard', 'A chat with Claude Code, Cursor, or Codex on your own plan: skills from a slash, questions and permissions answered on the page.'],
]) ?>

<h2>The idea in one minute</h2>
<p>An AI agent writes code faster than anyone. It does not, by itself, ask who the product is for, write down what “done” means, plan the work so somebody can see the dates, or prove that every requirement holds. Larapilot adds exactly that, inside the Laravel app you are building:</p>
<ul>
  <li><strong>Skills</strong> — <code>/larapilot-inception</code>, <code>/larapilot-spec</code>, <code>/larapilot-plan</code>, <code>/larapilot-implement</code>, <code>/larapilot-review</code>, and two dozen more — run the conversation in your editor, one job each.</li>
  <li><strong>Artisan commands</strong> — <code>php artisan larapilot:*</code> — are the only thing that writes the workflow. They validate every step and refuse an invalid one: no code before a plan, no review before every criterion is proven, no approval without you.</li>
  <li><strong>Files</strong> in <code>.larapilot/</code> — the PRD, the backlog, the plans, the decisions, the proof — committed with your code and reviewed in pull requests.</li>
  <li><strong>A dashboard</strong> at <code>/larapilot</code> draws all of it for the people who do not open an editor: your PM, your client, you on a Friday afternoon. On your own machine it also has <a href="/docs/agent/">a chat with your agent</a>, so a skill can start from the page.</li>
</ul>

<?= diagram('loop') ?>

<h2>Where to go next</h2>
<?= cards([
    ['/docs/mcp-cli-api/', 'MCP, CLI & API', 'The <code>larapilot</code> MCP server, the Artisan commands and their JSON envelope, and the read-only API.'],
    ['/docs/use-cases/', 'Use cases', 'A new product for a client, an app in production, a bug from Sentry, an upgrade, a team on one server.'],
    ['/docs/economics/', 'Economics & forecasts', 'Quotes, tax regimes, AI or the traditional way, forecasts, and the time and tokens each story took.'],
    ['/docs/configuration/', 'Configuration', 'Every project setting, and the switches that live in <code>.env</code>.'],
    ['/docs/whats-new/', 'What’s new in 6.2', 'What comes next in one command, an Agent page that works like a terminal, tests that keep off your database.'],
]) ?>

<?= callout('<p><strong>Prefer to read it all at once?</strong> The whole documentation is one plain-text file for you or your agent: <a href="/llms-full.txt">llms-full.txt</a>. The index of it is <a href="/llms.txt">llms.txt</a>.</p>', 'tip') ?>
<?php },
];
