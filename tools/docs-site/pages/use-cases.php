<?php

return [
    'path' => '/docs/use-cases/',
    'title' => 'Use cases',
    'description' => 'How teams use Larapilot: a new product for a client, an app already in production, a Laravel package, a legacy rewrite, one more feature, a bug from production, a client who follows the work, an upgrade, a team on one server.',
    'lead' => 'Nine ways a project meets Larapilot — what you type, what happens, and what you have at the end.',
    'og' => ['title' => 'Larapilot use cases', 'kicker' => 'Docs · Start'],
    'body' => function () { ?>

<h2 id="a-new-product-for-a-client">A new product for a client</h2>
<p><em>A freelancer gets a call: an independent gym wants members to book classes online.</em></p>
<ol>
  <li><code>/larapilot-inception "class bookings for independent gyms"</code> — Mark and Tom ask about the members, the studios, the money, and what would make the project stop; Sebastian searches for what already exists and you record a verdict; the PRD is read back to you, then written.</li>
  <li><code>/larapilot-economics</code> — with <code>account=FREELANCE</code>: your tax regime, your rate, AI or the traditional way, and a client quote in the language of the PRD.</li>
  <li><code>/larapilot-spec</code> and <code>/larapilot-design</code> — sixteen stories in five epics, and the mockups of the booking flow in a design system your client approves.</li>
  <li>With versions on, the roadmap: <strong>0.1.0 internal demo</strong>, <strong>0.2.0 beta</strong>, <strong>0.3.0 launch</strong> — and the public link of it in your client’s inbox.</li>
</ol>
<p><strong>You end up with</strong> a quote, a PRD, a backlog with a forecast, and mockups — before the first migration.</p>

<h2 id="an-app-already-in-production">An app already in production</h2>
<p><em>A team inherits a Laravel app with years of code and no written requirements.</em></p>
<ol>
  <li><code>php artisan larapilot:install</code>, then <code>/larapilot-adopt</code> — it reads routes, models, migrations, views, and tests, writes the PRD the app never had, derives the design system of its screens, and documents every domain in <code>docs/devs/</code>.</li>
  <li>It proposes <code>quality_scope=CHANGED</code> and a Larastan baseline, so the gate judges new code, not the past.</li>
  <li><code>/larapilot-feature "…"</code> — the next feature starts from what exists, with its mockups in the app’s own look.</li>
</ol>

<h2 id="a-laravel-package">A Laravel package</h2>
<p><em>You are building a Composer package, not an app.</em> Inception knows: the project kind is a package, the delivery target is Packagist, the journeys are the developers who install it, and the stories cover the public API, the configuration, the tests on a Testbench matrix, and the README. Release mode keeps the semver of the package and drafts the release notes from the stories.</p>

<h2 id="a-legacy-system-rewritten-in-laravel">A legacy system rewritten in Laravel</h2>
<p><em>An old PHP or WordPress system becomes a Laravel app.</em> Drop a snapshot of it — code, a database dump, screenshots — in <code>.larapilot/legacy/</code> and run <code>/larapilot-inception</code>. Sabrine inventories the legacy, plans the porting of data and assets, and writes parity checks, so the new app is proven against the old one, screen by screen.</p>

<h2 id="one-more-feature">One more feature</h2>
<?= code('/larapilot-feature "members can buy a gift card for a friend"
/larapilot-plan US-017
/larapilot-implement US-017
/larapilot-review US-017', 'text', 'Your agent') ?>
<p>A mini-inception adds the requirement to the PRD, the story gets its screens, criteria, version, and sprint, and the rest of the loop is the one you know.</p>

<h2 id="a-bug-from-production">A bug from production</h2>
<p><em>Sentry shows a <code>ClassFullException</code> thrown forty times since Friday.</em></p>
<ol>
  <li><code>/larapilot-error</code> — reads the open errors of your tracker (Sentry, Flare, Bugsnag, Rollbar, Honeybadger, Datadog, CloudWatch, or Boogle), one entry per bug, and asks you about each: fix, ignore with a reason, or skip.</li>
  <li>The bugs to fix are grouped by place in the code and handed to <code>/larapilot-triage</code>, which measures each group against the PRD.</li>
  <li><code>/larapilot-bug</code> writes the fix story — with a test that throws the same exception before the fix — and reads the logs of the app, secrets redacted.</li>
  <li>Once released, <code>larapilot:errors-resolve</code> closes it in the tracker. If it comes back, it is shown first.</li>
</ol>

<h2 id="a-client-who-follows-the-work">A client who follows the work</h2>
<p><em>An agency wants fewer status calls.</em></p>
<ul>
  <li>Give the client an <code>ext</code> user on the staging dashboard: the board, the PRD, the plan, the versions, the roadmap, and the mockups — nothing of the code, the money, or the machine.</li>
  <li>Or send the <strong>public roadmap</strong> link: the versions in public words, with no codes, people, hours, or costs.</li>
  <li>Approve mockups together on <strong>Design</strong>; send the <strong>security register</strong> before the launch.</li>
</ul>

<h2 id="an-upgrade-of-laravel-php-or-the-database">An upgrade of Laravel, PHP, or the database</h2>
<?= code('php artisan larapilot:upgrade-check --laravel=13 --report
/larapilot-laravel-upgrade 13', 'text', 'Terminal and agent') ?>
<p>The readiness report lists every dependency with its verdict — <code>ok</code>, <code>update</code>, <code>bump</code>, <code>blocker</code> — every file that pins a version, and the criticalities. Then one major at a time, on its own branch, with the upgrade guide read from the docs (never from memory), the package playbooks, the gates after each step, and the rollback. <a href="/docs/upgrading/#laravel-php-and-database">Read more</a>.</p>

<h2 id="a-team-on-one-server-studio">A team on one server: Studio</h2>
<p>Larapilot runs where your agent runs — an editor or a terminal. Not everyone on a product team opens one. <a href="https://studio.web.ap.it/">Studio</a>, by the author of Larapilot and open source too, puts the same skills, the same backlog, and the same approvals on a server behind a web page: every person gets a workspace with their clone, their database, and their own Claude Code, and a chat that runs the Larapilot skills, with the live preview of the branch beside it.</p>
<?= code('# a fresh Ubuntu 24.04 or 26.04 server
wget -qO- https://raw.githubusercontent.com/andreapollastri/studio/refs/heads/main/installer/install.sh | sudo bash', 'bash') ?>
<figure class="shot"><div class="frame"><div class="frame-bar" aria-hidden="true"><i></i><i></i><i></i><span>studio</span></div><img src="<?= media('/img/studio/chat.webp') ?>" width="2160" height="1440" alt="Studio: Claude writes and plans a story with the Larapilot commands, the preview of the branch on the right" loading="lazy" decoding="async"></div><figcaption>Studio: the chat runs the skills; the preview of the branch sits beside it.</figcaption></figure>
<?php },
];
