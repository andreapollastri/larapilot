<?php

return [
    'path' => '/docs/economics/',
    'title' => 'Economics & forecasts',
    'description' => 'Price a Laravel project with Larapilot: hours from the plans, tax regimes of 38 countries, the client quote, AI or the traditional way and who keeps the saving, forecasts, and the time and tokens each story took.',
    'lead' => 'What the project costs, what the client pays, what is left for you — and how long it takes, by a person and with AI. Every figure with the sum that produced it.',
    'og' => ['title' => 'Economics & forecasts', 'kicker' => 'Docs · See'],
    'body' => function () { ?>

<p>Economics is off until you say what kind of account you are — then <code>/larapilot-economics</code> and <code>/larapilot/economics</code> unlock:</p>
<?= code('php artisan larapilot:settings-set --account=FREELANCE      # or COMPANY
php artisan larapilot:economics-set --country=IT --regime=forfettario_15 --hourly-rate=55
php artisan larapilot:economics-set --product-model=saas --price-monthly=29 --churn=4', 'bash') ?>
<p>Freelance uses sole-trader regimes (the Italian <em>forfettario</em>, IRPEF, <em>autónomo</em>…), a company uses corporate tax and how the owner takes the money out (SRL, Ltd, GmbH, C-Corp…) — FY-2026 rates across 38 countries.</p>

<h2>A page for someone who never read a balance sheet</h2>
<ul>
  <li><strong>The short answer</strong> — one sentence and four figures: what the client pays, what you keep, the time to deliver, the upkeep each year.</li>
  <li><strong>Two receipts</strong>, each under a bar drawn to scale — how the price is built (work + running costs + margin − discount, + VAT) and where the money goes (− running costs − tax − accountant = what you keep).</li>
  <li><strong>A subscription, one step at a time</strong> — what one customer leaves, what the product costs each month, how many customers it takes, and when the money comes back, in three forecasts.</li>
  <li><strong>A console of dropdowns</strong> recomputes everything on the server. Nothing is written from the browser: a simulation prints the command that would make it real.</li>
</ul>
<?= shot('economics', 'The Economics page of Fernway: the short answer, four figures, and the same scope with AI', ['url' => 'fernway.test/larapilot/economics']) ?>
<p>Hours come from the backlog — planned task hours per story, story points where no plan exists — and refresh whenever the specs, the plans, or the PRD change. <code>/larapilot-economics</code> writes the client quote in the language of the PRD, with infrastructure and security chapters drawn from the real settings of the project.</p>

<h2 id="with-ai-or-the-traditional-way">With AI or the traditional way</h2>
<p>The hours of the plans and the story points are the <strong>traditional effort</strong>: a developer writing every line — the way estimates have always been made, and the way a client reads them. Economics sets the same scope <strong>with AI</strong> beside it:</p>
<?= diagram('ai-vs-traditional') ?>
<?= table(['Kind of work (by task type and title)', 'AI saves, <code>typical</code>'], [
    ['Models, migrations, factories, scaffolding · documentation and copy', '60%'],
    ['Tests', '55%'],
    ['Screens and UI', '45%'],
    ['Business logic (and points not planned yet)', '40%'],
    ['Fixes and rework', '30%'],
    ['Integrations, infrastructure, security', '25%'],
    ['Review and coordination — the 15% PM/QA buffer', '0%'],
]) ?>
<p><code>ai_level</code> <code>cautious</code> halves the saving and <code>agentic</code> raises it by a third (never above 80% on a task); at the default level a backlog takes about a third fewer hours. These are middle readings of the controlled studies — from AI slowing experienced developers down in large codebases they knew (<a href="https://metr.org/blog/2025-07-10-early-2025-ai-experienced-os-dev-study/">METR, 2025</a>) to a fifth faster on an enterprise task (<a href="https://arxiv.org/abs/2410.12944">Google, 2024</a>) and more than half on a well-scoped one (<a href="https://arxiv.org/abs/2302.06590">GitHub Copilot, 2023</a>). Once three delivered stories have session minutes in the ledger, the project’s own pace replaces the model.</p>
<p>The page shows both ways in plain words — hours, time, running costs, AI tools, the price each justifies, what you keep — and <code>pricing_basis</code> decides who keeps the saving:</p>
<?= table(['<code>pricing_basis</code>', 'The quote is priced on', 'The saving goes to'], [
    ['<code>traditional</code> (default)', 'The market effort of the work', 'You — it is your margin'],
    ['<code>shared</code>', 'Half the saved hours billed', 'Half each'],
    ['<code>ai</code>', 'The AI hours plus the AI tools', 'Your client'],
]) ?>
<?= code('php artisan larapilot:economics-set --ai-level=typical --ai-tools-monthly=100 --pricing-basis=shared', 'bash') ?>

<h2 id="how-it-is-sold">How it is sold</h2>
<p><code>product_model</code> — <code>fixed</code>, <code>saas</code>, <code>ecommerce</code>, or <code>package</code> — changes how the payback is read, never the hours or the build price. On <code>auto</code> it follows the business model you chose at inception. Market research by Jennifer and Benjamin is plotted when it exists, never invented; the maintenance retainer is priced from the inception answers, with the arithmetic shown.</p>

<h2 id="forecast">Forecast</h2>
<p><code>/larapilot/forecast</code> answers how long the backlog takes — by a person, and with Larapilot — and says where every number comes from:</p>
<?= table(['Figure', 'How it is computed'], [
    ['Story points', 'Done, under way, to do — a story with no points is counted apart'],
    ['Hours a point stands for', 'Task hours over points, once two stories and five points are planned; until then 3, 4, or 5.5 by <code>effort</code>'],
    ['A sprint', 'Two weeks of one person: 60 hours with the six-hour delivery day'],
    ['With Larapilot, measured', 'The hours delivered stories took in the ledger, over their points'],
    ['With Larapilot, modelled', 'Before that, the model above: about 35% fewer hours (typical) to 47% (agentic)'],
]) ?>
<?= shot('forecast', 'The Forecast of Fernway: story points, sprints for one person, and the same work with Larapilot', ['url' => 'fernway.test/larapilot/forecast']) ?>

<h2 id="time-and-tokens">Time and tokens</h2>
<p>Lucille keeps a quiet ledger of every skill — tokens, minutes, the story — in <code>usage/ledger.jsonl</code>, committed. <strong>Usage</strong> draws it, with <strong>Estimate vs build</strong>: every delivered story with the hours it was estimated at, the time it spent in progress, the wait in review, how many times it was sent back, and its tokens. <code>/larapilot-usage</code> answers in words; <code>larapilot:usage-report</code> writes it as Markdown.</p>
<?= shot('usage', 'Usage: the ledger of tokens and hours by skill and story', ['url' => 'fernway.test/larapilot/usage']) ?>
<?= callout('<p>Figures are planning estimates, not tax advice.</p>') ?>
<?php },
];
