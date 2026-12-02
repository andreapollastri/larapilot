<?php

return [
    'path' => '/docs/access/',
    'title' => 'Sign-in, roles & passkeys',
    'description' => 'Who gets into the Larapilot dashboard: open on your machine, a sign-in on shared hosts with passwords, an authenticator, or passkeys, four roles, and production hidden unless you force it.',
    'lead' => 'No HTTP Basic Auth, no sign-up, no password reset by email. The dashboard has its own door, and what it asks follows <code>APP_ENV</code>.',
    'og' => ['title' => 'Sign-in, roles & passkeys', 'kicker' => 'Docs · See'],
    'body' => function () { ?>

<?= diagram('environments') ?>
<?= table(['<code>APP_ENV</code>', 'What the dashboard does'], [
    ['<code>local</code>, <code>testing</code>', 'Open. Whoever reaches it acts as an admin'],
    ['Any other but <code>production</code> — <code>staging</code>, <code>qa</code>, <code>preview</code>, <code>development</code>…', 'A sign-in page: a username and a password, or a passkey. An authenticator app is optional, per user'],
    ['<code>production</code>', 'Not served (404), unless <code>LARAPILOT_FORCE_IN_PROD=true</code>. Then every user signs in with a passkey, or a password <strong>and</strong> an authenticator'],
]) ?>
<?= shot('login', 'The sign-in page: the form, and the loop of a story sketched by hand around the pilot', ['url' => 'staging.fernway.test/larapilot/login']) ?>

<h2>The first admin</h2>
<p>An admin creates the users and sets their passwords — on the <strong>Users</strong> page, or from the shell. The first admin of a server always comes from the shell: until a user exists, a shared host answers <strong>503</strong> with the command to run, and serves nothing else.</p>
<?= code('php artisan larapilot:dashboard-user add andrea --role=admin          # asks for the password (12+ characters)
php artisan larapilot:dashboard-user add giulia --role=pm
php artisan larapilot:dashboard-user role giulia dev                  # admin · dev · pm · ext
php artisan larapilot:dashboard-user password giulia                  # her open sessions end
php artisan larapilot:dashboard-user totp-reset giulia                # a lost phone
php artisan larapilot:dashboard-user passkey-reset giulia             # a lost laptop
php artisan larapilot:dashboard-user list', 'bash') ?>
<p>Users live in <code>.larapilot/auth.yaml</code> — password hashes, roles, authenticator secrets encrypted with <code>APP_KEY</code>, and the public keys of the passkeys — git-ignored, with no table and no model. Each server has its own users. A change takes effect on the next request of every open session.</p>

<h2>Roles</h2>
<?= table(['Role', 'Sees'], [
    ['<code>admin</code>', 'Everything: every page, Users, API token, Anonymization, the file manager, <a href="/docs/agent/">the Agent</a>, Updates, and where the database lives'],
    ['<code>dev</code>', 'Everything but Users, API token, Anonymization, the Agent, Updates, and the file manager. Never the host of the database; in production, the rows anonymized only'],
    ['<code>pm</code>', 'Workflow, Insights, and Reference — Board, PRD, Plan, Versions, Roadmap, Design, Forecast, Usage, Economics, Security, Errors, API — and the Logs outside production'],
    ['<code>ext</code>', 'Workflow only — Board, PRD, Inception, Plan, Versions, Roadmap, Design and its mockups. For your client'],
]) ?>
<p>Each role sees its pages in the menu and in the search; any other page answers <strong>403</strong> and says why.</p>
<?= shot('users', 'The Users page: one user per role, two with the authenticator on, one with two passkeys', ['url' => 'staging.fernway.test/larapilot/users']) ?>

<h2>Passkeys</h2>
<p>Every user adds passkeys from <strong>Account</strong> — Touch ID, Face ID, Windows Hello, a phone, a security key, or a password manager — and signs in with <strong>Sign in with a passkey</strong>, typing nothing.</p>
<ul>
  <li><strong>A passkey is both factors.</strong> The browser asks for the fingerprint, the face, or the PIN every time, so a passkey stands for the password and the authenticator together — in production too.</li>
  <li><strong>It cannot be phished</strong>: it answers this site only. The sign-in is discoverable, the challenge is one-time and lives five minutes in the session.</li>
  <li><strong>No dependency.</strong> Larapilot verifies the WebAuthn ceremonies itself — ES256, RS256 (Windows Hello), Ed25519 — checks the signature counter against cloning, and keeps only public keys. Removing a passkey signs out every session it opened.</li>
  <li>Browsers offer passkeys over <strong>HTTPS</strong> or on <code>localhost</code>. <code>LARAPILOT_PASSKEY_RP_ID</code> shares them across subdomains, <code>LARAPILOT_PASSKEY_ORIGINS</code> names the origins behind a proxy, <code>LARAPILOT_PASSKEYS=false</code> turns them off.</li>
</ul>
<?= shot('account', 'Account: Maya’s two passkeys, MacBook Pro and iPhone, and the authenticator', ['url' => 'staging.fernway.test/larapilot/account']) ?>

<h2>The authenticator</h2>
<p>Any TOTP app — Google Authenticator, Microsoft Authenticator, 1Password, Authy — enrolled from a QR code drawn on the server. The secret is encrypted with <code>APP_KEY</code> and never leaves the server; a code is good once. Optional on staging, required in production for a user without a passkey.</p>

<h2>Safety rails</h2>
<ul>
  <li><strong>Throttling</strong> — wrong passwords per address (20 a minute) and per name (5 a minute); behind a proxy, trust it with <code>TrustProxies</code>.</li>
  <li><strong>Sessions</strong> — forms with CSRF, regenerated at every sign-in.</li>
  <li><strong>Audit trail</strong> — <code>.larapilot/auth-audit.log</code>, one JSON line per sign-in, failure, second factor, passkey, user change, token, MCP server, anonymization map, and zip. Never a password, a code, or a token.</li>
  <li><strong>Separate doors</strong> — the sign-in never opens the API to a client without the token, and the token never opens the dashboard.</li>
  <li><strong>HTTPS</strong> on every shared host; in production, install the package with the app (a <code>--no-dev</code> deploy leaves it out).</li>
</ul>
<?php },
];
