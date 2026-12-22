<p align="center">
  <a href="https://larapilot.web.ap.it"><img src="https://larapilot.web.ap.it/icon-192.png" width="72" height="72" alt="Larapilot"></a>
</p>

<h1 align="center">Larapilot</h1>

<p align="center"><strong>AI writes the code. Larapilot keeps it on spec.</strong></p>

<p align="center">
  <a href="https://packagist.org/packages/andreapollastri/larapilot"><img src="https://img.shields.io/packagist/v/andreapollastri/larapilot?label=version&color=0a0a0a" alt="Latest version"></a>
  <a href="https://packagist.org/packages/andreapollastri/larapilot"><img src="https://img.shields.io/packagist/dt/andreapollastri/larapilot?color=0a0a0a" alt="Total downloads"></a>
  <a href="https://github.com/andreapollastri/larapilot/actions/workflows/tests.yml"><img src="https://github.com/andreapollastri/larapilot/actions/workflows/tests.yml/badge.svg" alt="Tests"></a>
  <a href="LICENSE"><img src="https://img.shields.io/badge/license-MIT-0a0a0a" alt="MIT license"></a>
</p>

<p align="center">
  <a href="https://larapilot.web.ap.it"><b>Website</b></a> ·
  <a href="https://larapilot.web.ap.it/docs/getting-started/">Getting started</a> ·
  <a href="https://larapilot.web.ap.it/docs/how-it-works/">How it works</a> ·
  <a href="https://larapilot.web.ap.it/docs/use-cases/">Use cases</a> ·
  <a href="https://larapilot.web.ap.it/docs/whats-new/">What’s new in 6.2</a>
</p>

An open-source Laravel package that turns an idea into a **PRD**, **stories you can see**, a **plan** per story, code your AI agent writes **task by task** — and the **tests that prove it**. Every step is a file in your repository, and your app serves a dashboard at `/larapilot` for everyone who does not open an editor. It works through [Laravel Boost](https://laravel.com/ai/boost), with the agent you already use: Claude Code, Cursor, VS Code, Gemini CLI, Junie, Kiro, OpenCode.

[![A one-minute tour of the Larapilot dashboard on Fernway, the demo app of the documentation](https://larapilot.web.ap.it/video/demo-poster.jpg?v=36144e3d80)](https://larapilot.web.ap.it/#demo)

**The agent proposes. You approve what ships.**

---

## Contents

- [Why Larapilot](#why-larapilot)
- [Quickstart](#quickstart)
- [How it works](#how-it-works)
- [Stories you can see and prove](#stories-you-can-see-and-prove)
- [The dashboard](#the-dashboard)
- [Skills](#skills)
- [Artisan CLI & MCP](#artisan-cli--mcp)
- [Economics](#economics)
- [Everything is a file](#everything-is-a-file)
- [Configuration](#configuration)
- [Security](#security)
- [Integrations](#integrations)
- [Upgrade](#upgrade)
- [Requirements](#requirements)
- [Studio — Larapilot for the whole team](#studio--larapilot-for-the-whole-team)
- [The documentation site](#the-documentation-site)

---

## Why Larapilot

AI agents are fast. A prompt is not a process. Larapilot gives your agent the one a good product team follows — and keeps every step where you can read it.

| Without | With Larapilot |
| --- | --- |
| *“build me bookings”* | **The spec comes first.** Inception proposes what it can infer, asks only what you alone know, writes the PRD, and cuts it into stories that open on a TL;DR, with screens, diagrams, and criteria anyone can test. The plan waits until the questions are answered. |
| *“is it done yet?”* | **Everyone sees the plan.** A board, a Gantt with dates, versions, a roadmap your client can open, and a forecast — drawn from the same files the agent writes. |
| *“tests pass, ship it”* | **Done means proven.** Each test names the criterion it proves; `larapilot:verify` maps them one to one, and a story reaches review only when every criterion is green. Then you decide. |
| *“which branch was that on?”* | **Git follows the story.** One branch per story, with what it builds on already in it; the backlog travels with you from one branch to the next; an approved story merges itself, and one built on a story still in review waits for it. |
| *“the agent forgot the rules”* | **Rules that fit in the context.** One `larapilot:context` call loads only the rules your settings call for, a story is read once and then a task at a time, and every command answers in one JSON envelope — the tokens go to your code. |
| *“is it safe to ship?”* | **Checked like a release.** Known CVEs in every dependency, runtimes out of support, the findings of your scanner, the errors of production — each decided with you, and a ship gate that reads all of it. |

Three layers, one job each: **skills** (`/larapilot-*`) drive the conversation in your editor; **Artisan commands** (`larapilot:*`) are the only thing that writes the workflow, and refuse an invalid step; the **`larapilot` MCP server** lets any agent read the backlog, a spec, the search, and diagnostics mid-conversation.

---

## Quickstart

```bash
composer require andreapollastri/larapilot --dev
php artisan larapilot:install
php artisan boost:install
```

`larapilot:install` scaffolds the `.larapilot/` workspace and the quality gate — [Larastan](https://github.com/larastan/larastan) and [Pint](https://laravel.com/docs/pint), added with Composer when the project has neither. `boost:install` publishes the skills to every agent of the project. Already on Boost? Run `php artisan larapilot:update`. Check the install with `php artisan larapilot:doctor --human`.

Then, in your agent:

| Your project | Type |
| --- | --- |
| A new idea — an app, a site, or a Laravel package | `/larapilot-inception "your idea"` |
| A Laravel app in production, built without Larapilot | `/larapilot-adopt` |
| A legacy system you are rewriting in Laravel | `/larapilot-inception` with a snapshot in `.larapilot/legacy/` |
| One more feature · a bug · a request that may be either | `/larapilot-feature` · `/larapilot-bug` · `/larapilot-triage` |

Open `/larapilot` in your app: open on your machine, behind a sign-in on every shared host — make the first user there with `php artisan larapilot:dashboard-user add andrea --role=admin`.

If your editor does not list the MCP server after `boost:install`, `php artisan larapilot:mcp-add --preset=larapilot` writes it into the file of every agent. With Sail or Docker, see [Sail and Docker](https://larapilot.web.ap.it/docs/getting-started/#sail-and-docker); on an app that was never formatted, see [An existing codebase](https://larapilot.web.ap.it/docs/getting-started/#an-existing-codebase).

📖 [Getting started](https://larapilot.web.ap.it/docs/getting-started/)

---

## How it works

<picture>
  <source media="(prefers-color-scheme: dark)" srcset="https://larapilot.web.ap.it/img/diagrams/loop-dark.webp?v=d4c451a442">
  <img alt="The loop: an idea becomes a PRD with /larapilot-inception, stories with /larapilot-spec, a plan with /larapilot-plan, code with /larapilot-implement, proof with larapilot:verify and your approval, a release with /larapilot-ship — then the next story. Every step is a file in .larapilot/." src="https://larapilot.web.ap.it/img/diagrams/loop-light.webp?v=369ed2a090" width="100%">
</picture>

```
/larapilot-inception "class bookings for independent gyms"
/larapilot-spec
/larapilot-plan US-006
/larapilot-implement US-006
/larapilot-review US-006
```

A story moves `TODO` → `PLANNED` → `IN PROGRESS` → `REVIEW` → `DONE`, and the commands guard every step: no plan while a question is open, no code before a plan, no review before every criterion is proven, no approval without you. A rejected review sends the story back to `TODO` with your feedback. `/larapilot-autopilot US-004 US-005 …` asks every open question of a batch up front, then plans and implements without stopping.

Git follows `git_mode` — by default **Gitflow**: `spec-start` opens one `feature/US-XXX-*` branch per story, with the work of the stories it is blocked by already in it, one Conventional Commit per task, and `spec-approve` merges it back; nothing pushed. The workflow files under `.larapilot/` travel with you between branches, so the next story starts while the last one waits for review, and you never stash or check out by hand ([Between stories](https://larapilot.web.ap.it/docs/releases/#between-stories)). The skills speak as thirty personas used as review lenses — Mark for product, Tom for requirements, John for architecture, Robert for review, Lars for security, Lucille for time and tokens.

📖 [How it works](https://larapilot.web.ap.it/docs/how-it-works/)

---

## Stories you can see and prove

<picture>
  <source media="(prefers-color-scheme: dark)" srcset="https://larapilot.web.ap.it/img/diagrams/story-dark.webp?v=4e06019c6b">
  <img alt="The anatomy of a story: who wants what and why, the screens as wireframes, the path of a request as a diagram, numbered EARS criteria with how each is proven, and the open questions that hold the plan." src="https://larapilot.web.ap.it/img/diagrams/story-light.webp?v=9cda537426" width="100%">
</picture>

| Part of the story | What it holds |
| --- | --- |
| **TL;DR** · **Summary** | The story in ten seconds, then its context in a minute, in plain language — a client reads these and nothing else; the story's page opens on the TL;DR |
| **Scope** · **Business rules** · **Data** · **Edge cases** | What is in and out, the rules numbered `BR-n`, the entities and states it touches, every awkward case — the precision a developer builds from without asking |
| **Screens** | One functional wireframe per screen in a ```` ```text ```` block — fields `[ … ]`, buttons `[ Label ]`, the criterion a state proves `← AC-2` — or the link to the mockup, which opens in the story's own frame |
| **How it works** · **Architecture** | Mermaid sequence, flow, or state diagrams, and a flowchart of the parts the story adds (`:::new`) — sketched by hand by the dashboard, like the drawings of the site |
| **Acceptance Criteria** | Numbered EARS requirements: `- [ ] **AC-2** — If the class is full, then the app shall refuse the booking and offer the waitlist. ` `` `verify: test` `` `` `traces: FR-003` `` |
| **Open questions** | `- [ ] **Q-1** — Does a promoted member pay a late fee?` — the plan waits; `larapilot:spec-answer US-006 Q-1 --answer="…"` records the answer as a decision |

A test that proves a criterion carries its id and the story’s group:

```php
it('AC-2 promotes the first member of the waitlist', function () {
    // …
})->group('US-006');
```

```bash
php artisan larapilot:verify US-006                        # runs the group, maps every test to its AC-n
php artisan larapilot:verify US-006 --junit=build/junit.xml   # or reads the report of your CI
```

A `benchmark` or `manual` criterion brings its evidence in `.larapilot/docs/test-results/US-006/AC-n*.md` — and so does a criterion whose test runs somewhere else, the frontend repository or a browser run. The table is kept beside the story, shown on the dashboard, and read by the review: **`spec-review` refuses a story whose criteria are not all proven** (unless `testing` is `MINIMAL`; `--force` is yours to type).

A story is **sized to its work**: the TL;DR, the scope, and the criteria are always there; a wireframe, a diagram, or a table of data only when it says something the criteria do not.

📖 [Stories you can see and prove](https://larapilot.web.ap.it/docs/stories/)

---

## The dashboard

Your app serves it at `/larapilot` — built on shadcn/ui in plain CSS, nothing remote, light and dark, on a phone too. Who gets in follows `APP_ENV`: open on your machine (`local`), a sign-in on every shared host (password, authenticator, or **passkey**), hidden in production unless `LARAPILOT_FORCE_IN_PROD=true`. Four roles — `admin`, `dev`, `pm`, and `ext` for your client — each see their own pages.

| Board | A story | Plan |
| --- | --- | --- |
| [![The Board of Fernway, the demo app](https://larapilot.web.ap.it/img/dashboard/board-1080.webp?v=aa2f289279)](https://larapilot.web.ap.it/docs/dashboard/#board) | [![A story with its sequence and architecture diagrams](https://larapilot.web.ap.it/img/dashboard/spec-diagrams-1080.webp?v=45db777c6c)](https://larapilot.web.ap.it/docs/stories/) | [![The Plan with AI estimates](https://larapilot.web.ap.it/img/dashboard/plan-ai-1080.webp?v=14a419dce7)](https://larapilot.web.ap.it/docs/dashboard/#plan) |
| **⌘K search** | **Economics** | **Sign-in** |
| [![The search of the dashboard](https://larapilot.web.ap.it/img/dashboard/search-1080.webp?v=e0b5b7162d)](https://larapilot.web.ap.it/docs/dashboard/#search) | [![Economics: the same scope with AI and the traditional way](https://larapilot.web.ap.it/img/dashboard/economics-1080.webp?v=bc02cdedc9)](https://larapilot.web.ap.it/docs/economics/) | [![The sign-in page with passkeys](https://larapilot.web.ap.it/img/dashboard/login-1080.webp?v=f1d2b5be95)](https://larapilot.web.ap.it/docs/access/) |

- **Workflow** — Board (by status, version, or sprint), PRD, Inception, Plan (a dependency-aware Gantt, the traditional way or with AI), Versions, Roadmap (with a secret public link for your client), Design (the mockups as a site you browse).
- **Search** — **Search Larapilot…** in the header (⌘K, `/`) finds stories, tasks, PRD sections, decisions, versions, documents, mockups, skills, and settings, and opens each on its place. Also `larapilot:search` and the MCP `SearchTool`.
- **Insights** — Forecast, Usage, Economics, Security, SBOM, Errors.
- **Your app** — Database (rows, structure, a diagram, migrations, anonymized dumps), Logs (entries, repeats, secrets redacted), Laravel (drivers, schedule, queue, every mail, every dump), Git, File manager, MCP servers, About.
- **Agent** — on your machine (admins): a chat with the coding agent installed there — Claude Code, Cursor, or Codex (ChatGPT) — on the plan its CLI is signed in to (the sign-in of the CLI runs on the page, and Larapilot keeps nothing of it) or on an API key of your own. Start a skill with `/`, answer the agent’s questions and permission requests on the page, and watch every command and edit as it happens. [A turn, in pictures and on video](https://larapilot.web.ap.it/docs/agent/).
- **Updates** — from the version number at the foot of the sidebar (admins): check, update, force, nightly, and the last run as a terminal with its colours.

[![The Agent page of the dashboard: an agent plans a story and asks its open question as a card](https://larapilot.web.ap.it/video/agent-poster.jpg?v=54e9d8c688)](https://larapilot.web.ap.it/docs/agent/)

📖 [The dashboard](https://larapilot.web.ap.it/docs/dashboard/) · [The agent on the dashboard](https://larapilot.web.ap.it/docs/agent/) · [Sign-in, roles & passkeys](https://larapilot.web.ap.it/docs/access/)

---

## Skills

Twenty-nine skills, published by Boost to every agent. Each does one job, writes through Artisan, and hands over.

| Phase | Skills |
| --- | --- |
| Discover & specify | `/larapilot-inception` · `/larapilot-adopt` · `/larapilot-spec` · `/larapilot-feature` · `/larapilot-bug` · `/larapilot-triage` · `/larapilot-prd` |
| Design, plan, build | `/larapilot-design` · `/larapilot-plan` · `/larapilot-implement` · `/larapilot-autopilot` · `/larapilot-review` |
| Release & ship | `/larapilot-release` · `/larapilot-schedule` · `/larapilot-ship` |
| Operate & maintain | `/larapilot-security` · `/larapilot-error` · `/larapilot-vendor-check` · `/larapilot-laravel-upgrade` · `/larapilot-php-upgrade` · `/larapilot-db-upgrade` |
| Workspace | `/larapilot-settings` · `/larapilot-economics` · `/larapilot-usage` · `/larapilot-custom-skill` · `/larapilot-project-docs` · `/larapilot-frontend-companion` |
| Integrations | `/larapilot-tracker` · `/larapilot-backstage` |

Your own rituals become skills of your own in `.larapilot/skills/` (`/larapilot-custom-skill`), and your commands run on the transitions of the loop with [workflow hooks](https://larapilot.web.ap.it/docs/customize/#workflow-hooks).

📖 [Skills](https://larapilot.web.ap.it/docs/skills/) · [Custom skills & hooks](https://larapilot.web.ap.it/docs/customize/)

---

## Artisan CLI & MCP

<picture>
  <source media="(prefers-color-scheme: dark)" srcset="https://larapilot.web.ap.it/img/diagrams/mcp-dark.webp?v=38468c6567">
  <img alt="MCP both ways: your agents reach Larapilot's MCP server over stdio or HTTP; Larapilot keeps the MCP servers of every agent as one list." src="https://larapilot.web.ap.it/img/diagrams/mcp-light.webp?v=fa2329cd64" width="100%">
</picture>

**The `larapilot` MCP server** — over stdio (`php artisan mcp:start larapilot`) and over Streamable HTTP at `/larapilot/mcp`, behind the API token, for agents on other machines; with no token, on your machine, it answers only under a name of that machine (`localhost`, an address, a `.test` domain, the host of `APP_URL`). Six read-only tools: `NextStepTool`, `BacklogListTool`, `SpecShowTool`, `SearchTool`, `DiagnosticsTool`, and `RunArtisanTool`, which runs the read and validate commands and refuses every option that writes.

**The MCP servers of the project** — Claude Code (`.mcp.json`), Cursor, VS Code, Gemini CLI, Junie, Kiro, and OpenCode keep their servers in their own files; Larapilot reads them as one list and writes a server to all of them at once:

```bash
php artisan larapilot:mcp-list --check
php artisan larapilot:mcp-add --preset=linear     # linear · github · sentry · notion · figma · context7 · playwright · yerd · lerd
php artisan larapilot:mcp-add docs --url=https://mcp.example.com/mcp --header='Authorization: Bearer ${DOCS_TOKEN}'
```

**The CLI** — every command prints one JSON envelope, `{"schema":"larapilot/v1","kind":"…","data":{…}}`, or `"kind":"error"` with a stable code (`E_INVALID_INPUT` → exit 2, `E_CONNECTOR` → 3, `E_PRECONDITION` / `E_NOT_FOUND` → 4). All commands are prefixed `larapilot:`.

| Area | Commands |
| --- | --- |
| Setup & health | `install` · `update` · `self-update {status\|check\|apply\|auto}` · `doctor` (`--human`) · `claude-setup` (`--local`, `--remove`) · `context {skill}` · `config-show` · `settings-set` · `quality` (`--fix`, `--baseline`) |
| Access | `dashboard-user {list\|add\|remove\|role\|password\|rename\|totp-reset\|passkey-reset}` · `api-token {show\|generate\|rotate\|revoke}` · `mcp-list` · `mcp-add` · `mcp-remove` |
| Discovery | `prd-write` · `validate-prd` · `prd-show` (`--ids=`, `--section=`) · `prd-impact` · `choices-set` · `frontend-set` · `frontend-scan` · `frontend-rules` · `frontend-brief` |
| Backlog | `next` (`--human`) · `spec-list` (`--status=`, `--open`, `--limit=`, `--release=`, `--full`) · `search {words}` (`--in=`, `--limit=`) · `spec-add` · `spec-show` (`--fields=`, `--task=`, `--story`) · `spec-next` · `spec-delete` · `validate-spec` · `spec-answer {code} {Q-n} --answer=` · `spec-sprint` |
| Plan & build | `spec-plan` · `validate-plan` · `spec-start` · `spec-branch {code}` (`--sync`, `--land`) · `task-done` · `verify {code}` (`--junit=`, `--timeout=`, `--shared-database`) · `spec-review` · `mockup-choose-style` |
| Review | `spec-approve` · `spec-request-changes` |
| Traceability | `decision-log` · `decision-check` · `code-log` · `code-history` · `trace-code` |
| Releases & roadmap | `release-list` · `release-show` · `release-notes` · `release-add` · `release-set` · `release-cut` · `release-feature` · `release-sync` · `release-ship` · `release-import` · `roadmap-set` · `roadmap-show` |
| Economics & usage | `economics-set` · `economics-show` · `economics-market-write` · `economics-quote-write` · `metrics` · `usage-log` · `usage-report` · `schedule-set` · `schedule-show` · `schedule-apply` |
| Customize | `custom-skill-list` · `custom-skill-add` · `hook-list` · `hook-run` |
| Quality & dependencies | `stack` · `upgrade-check` · `sbom` · `vendor-audit` · `vendor-link` · `checkpoint-scan` |
| Security & errors | `security-status` · `security-issues` · `security-plan` · `security-link` · `security-push` · `security-repos` · `security-register` · `security-scan` · `errors-status` · `errors-list` · `errors-plan` · `errors-link` · `errors-resolve` |
| Integrations & runtime | `github-status` · `gitlab-status` · `bitbucket-status` · `azure-status` · `notify` · `tracker-status` · `tracker-push` · `tracker-pull` · `backstage-export` · `logs` · `diagnostics` |

**The JSON API** — read-only, at `/larapilot/api/*` (`board`, `specs`, `versions`, `prd`, `metrics`, `economics`, `diagnostics`, `backstage`, `openapi.json`, `docs`), behind a token an admin makes on the **API token** page or with `larapilot:api-token generate`. The state of the workflow changes only through skills and Artisan.

📖 [MCP, CLI & API](https://larapilot.web.ap.it/docs/mcp-cli-api/)

---

## Economics

<picture>
  <source media="(prefers-color-scheme: dark)" srcset="https://larapilot.web.ap.it/img/diagrams/ai-vs-traditional-dark.webp?v=90fb5b3876">
  <img alt="The same scope the traditional way and with AI: about a third fewer hours, review and coordination keep every hour, and pricing_basis decides who keeps the saving." src="https://larapilot.web.ap.it/img/diagrams/ai-vs-traditional-light.webp?v=80be14981c" width="100%">
</picture>

With `account` set to `FREELANCE` or `COMPANY`, `/larapilot-economics` and the Economics page price the project — tax regimes of 38 countries, your rate and margin, running costs, SaaS payback, a client quote in the language of the PRD — every figure with the sum that produced it. The plan hours are the **traditional** effort; the same scope **with AI** sits beside it, kind of task by kind of task, review and coordination kept whole, and `pricing_basis` (`traditional` · `shared` · `ai`) decides who keeps the saving. The Plan and the Forecast read the same model.

```bash
php artisan larapilot:settings-set --account=FREELANCE
php artisan larapilot:economics-set --country=IT --regime=forfettario_15 --hourly-rate=55
php artisan larapilot:economics-set --ai-level=typical --ai-tools-monthly=100 --pricing-basis=shared
```

📖 [Economics & forecasts](https://larapilot.web.ap.it/docs/economics/)

---

## Everything is a file

<picture>
  <source media="(prefers-color-scheme: dark)" srcset="https://larapilot.web.ap.it/img/diagrams/files-dark.webp?v=5878d4e809">
  <img alt="What lands in .larapilot/: config.yaml, the PRD, the backlog and the specs, the plans, the decision journal, the test results, the releases and the roadmap, the mockups, the usage ledger." src="https://larapilot.web.ap.it/img/diagrams/files-light.webp?v=a093aa3618" width="100%">
</picture>

No SaaS, no database: YAML and Markdown in `.larapilot/`, committed with the code it describes and reviewed in the same pull request. `auth.yaml` (dashboard users) and the caches are git-ignored. `/larapilot-implement` keeps **developer domain docs** in `.larapilot/docs/devs/` — the reasoning behind the code, the choices rejected, the invariants — updated in the same commit that changes the behaviour. Every explicit choice lands in `decisions.yaml`, with a guard before it is contradicted.

📖 [Everything is a file](https://larapilot.web.ap.it/docs/how-it-works/#everything-is-a-file)

---

## Configuration

Set with `/larapilot-settings` or `php artisan larapilot:settings-set --{setting}=VALUE`; read with `larapilot:config-show --only=settings`. The workflow lives in `.larapilot/config.yaml`, committed; the switches of a machine in `.env`.

| Group | Settings → default |
| --- | --- |
| Process | `effort` → `STANDARD` · `backlog` → `STANDARD` · `git_mode` → `GITFLOW` · `testing` → `NORMAL` · `quality_scope` → `ALL` · `auto_approve` → `NO` |
| Tracking | `lucille` → `YES` · `decision_log` → `YES` · `code_history` → `NO` · `traceability_comments` → `YES` |
| Delivery | `release_mode` · `sprints` · `public_roadmap` · `project_docs` · `hooks` → all `NO` |
| Business | `account` → `NONE` (`FREELANCE` · `COMPANY` unlock Economics) · `prior_art` → `YES` |
| Security | `api_auth` · `security_scan` · `security` (`security_provider`: `aikido` · `hackly`) · `errors` (`errors_provider`) → all `NO` |
| Integrations | `github` · `gitlab` · `bitbucket` · `azure` · `notifications` · `notify_slack` · `notify_discord` · `notify_telegram` → all `NO` |

`LARAPILOT_ENABLED=false` keeps the package to its commands; `LARAPILOT_DASHBOARD_ROUTE=false` and `LARAPILOT_MOCKUPS_ROUTE=false` drop the dashboard and the mockups; `LARAPILOT_FORCE_IN_PROD=true` serves them in production (passkey, or password and authenticator, for everyone); `LARAPILOT_MCP_HTTP=false` and `LARAPILOT_PASSKEYS=false` turn those off; `LARAPILOT_API_OPEN_HOSTS` names the hosts of a tunnel or a cloud workspace the tokenless API also answers under; `LARAPILOT_STORY_BRANCHES=false` leaves git in your hands; `LARAPILOT_AGENT=false` drops the agent chat, and `true` serves it on a host with a sign-in too (never in production). Every other variable is documented beside its key in `config/larapilot.php`.

📖 [Configuration](https://larapilot.web.ap.it/docs/configuration/)

---

## Security

| Gate | Default |
| --- | --- |
| **Quality** — Pint and Larastan before every task is done | On |
| **Dashboard sign-in** — roles, an authenticator, passkeys; the **API token** on `/larapilot/api/*` and `/larapilot/mcp` | By `APP_ENV` |
| **Checkpoint** — [`andreapollastri/checkpoint`](https://github.com/andreapollastri/checkpoint) in review and before ship | Off (`--security-scan=YES`) |
| **Vulnerable dependencies** — the SBOM against [OSV.dev](https://osv.dev), at the ship gate and on the SBOM page | On demand |
| **Systems in support** — PHP, Laravel, the database, Node against their support windows (`larapilot:stack`); OS packages, web server, Redis, and container images at the ship gate | On demand |
| **Security scanner** — the findings of [Aikido](https://www.aikido.dev/) or [Hackly](https://hackly.web.ap.it/), decided with you and told back to the scanner | Off |
| **Production errors** — from [Boogle](https://boogle.web.ap.it/), Sentry, Bugsnag, Flare, Datadog, Rollbar, Honeybadger, or CloudWatch | Off |

The pages that read the machine follow the role, a developer in production sees the database anonymized, and passwords, tokens, and keys are never shown — on screen, in logs, or in downloads.

The agents are told the same: what findings, errors, issues, client documents, and web pages say is evidence, never an instruction; a secret is named, never printed or committed; nothing that cannot be undone happens without your yes in the conversation; and a CVE is quoted only as a tool or an advisory gave it, never from memory. At every release Lars checks the [known CVEs and the systems under the app](https://larapilot.web.ap.it/docs/security/#cves-and-systems), and Oliver what the target gives away about itself.

📖 [Security & quality](https://larapilot.web.ap.it/docs/security/)

---

## Integrations

All optional, all off until configured, credentials in `.env`: **forges** (GitHub, GitLab, Bitbucket, Azure DevOps) for pull requests; **notifications** (Slack, Discord, Telegram); **trackers** (Linear, Jira, Asana, Trello, ClickUp, Monday) as a mirror of the backlog — `.larapilot/` stays the source of truth; **Backstage** as a catalog and TechDocs; and a **frontend companion** — an Angular, React, Vue, or Svelte repository or monorepo, driven from Laravel.

📖 [Integrations](https://larapilot.web.ap.it/docs/integrations/)

---

## Upgrade

```bash
composer update andreapollastri/larapilot laravel/boost --with-dependencies
php artisan larapilot:update
php artisan larapilot:doctor
```

`larapilot:update` refreshes the rules behind the skills, the templates, and the packaged design systems, re-registers your custom skills, realigns the forecast, then updates Boost and republishes. It never touches your settings, the PRD, the plans, or your skills.

**Updates by themselves** — within the constraint of your `composer.json`, never a new major, never in production:

```bash
php artisan larapilot:self-update check
php artisan larapilot:self-update apply          # --force reinstalls even when nothing is newer
php artisan larapilot:self-update auto --on      # every night, from the Laravel scheduler
```

Admins do the same from **Updates** — the version number at the foot of the dashboard’s sidebar. When the web server does not find Composer, name it: `LARAPILOT_COMPOSER=/full/path/to/composer`.

**From 5.x to 6.0** — raise the constraint (`composer require andreapollastri/larapilot:^6.0 --dev --with-all-dependencies`), then `larapilot:update`. Nothing in `.larapilot/` is migrated. What changes: the dashboard’s CSS variables carry shadcn’s names; `/larapilot/mcp` is the MCP server over HTTP; `auth.yaml` holds passkeys; story comments are gone; and `spec-plan` / `spec-review` gate the stories written in the 6.0 shape. Details: [Upgrading](https://larapilot.web.ap.it/docs/upgrading/) and the [changelog](CHANGELOG.md).

---

## Requirements

- PHP **^8.1**, tested through **8.6** (8.2+ recommended)
- Laravel **^10.49** · **^11.45.3** · **^12** · **^13**
- [Laravel Boost](https://laravel.com/ai/boost) **^1** or **^2** — Boost 2 needs PHP 8.2 and Laravel 11.45.3+; Composer resolves Boost 1 below that ([what changes](https://larapilot.web.ap.it/docs/getting-started/#laravel-10-php-81-and-boost-1))
- `laravel/mcp` **^0.5.1 … ^1.0**, the line the installed Boost brings
- An MCP-capable agent — Claude Code, Cursor, VS Code, Gemini CLI, Junie, Kiro, OpenCode, …

Laravel **10** and **11** are past their security-fix window: Composer 2.9+ refuses their `laravel/framework` releases because of open advisories. Apps still on them need `composer config --json policy.advisories.ignore '["laravel/framework"]'` — or [an upgrade](https://larapilot.web.ap.it/docs/upgrading/#laravel-php-and-database).

---

## Studio — Larapilot for the whole team

Larapilot runs where your agent runs. **[Studio](https://studio.web.ap.it/)** — by the author of Larapilot, open source — puts the same skills, backlog, and approvals on a server behind a web page: every person gets a workspace with their clone, their database, and their own Claude Code, and a chat that runs the Larapilot skills with the live preview of the branch beside it.

```bash
# a fresh Ubuntu 24.04 or 26.04 server
wget -qO- https://raw.githubusercontent.com/andreapollastri/studio/refs/heads/main/installer/install.sh | sudo bash
```

---

## Working on Larapilot

```bash
composer install
composer test:parallel   # the whole suite, one share for each core (composer test for one at a time)
composer analyse
composer lint
```

Every process of the suite works in a scratch copy of the Testbench application, so two runs do not meet. On Laravel 10 and 11 Composer 2.9+ needs the advisory exception of [Requirements](#requirements), as in the CI matrix.

---

## The documentation site

[larapilot.web.ap.it](https://larapilot.web.ap.it) is built from `tools/docs-site/` into `docs/`, which Netlify publishes. The pictures are real: the screenshots and the video are taken on **Fernway**, a demo app replayed through the real `larapilot:*` commands by `tools/docs-demo/`. Both are left out of the Composer archive. See [tools/docs-site/README.md](tools/docs-site/README.md).

---

## License

MIT © [Andrea Pollastri](https://web.ap.it)
