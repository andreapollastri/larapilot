# Changelog

All notable changes to `larapilot` will be documented in this file.

## [Unreleased]

## [6.2.2] - 2026-12-28

The doctor stops reporting a skill that was just installed.

### Fixed

- **`larapilot:doctor` no longer calls a fresh skill out of date** — Boost 2.11 adds blank lines around the headings of the skills it publishes, so the copy of `larapilot-inception` differed from the one in the package right after `boost:install`, and the installation was reported as broken. The check now compares the text and leaves out line ends and blank lines; a skill whose words changed is still found.

## [6.2.1] - 2026-12-28

The sign-in of the dashboard fits the screen of a laptop.

### Fixed

- **The sign-in fits the screen** — on a laptop the drawing beside the form was taller than the window and ran past its bottom edge, taking the page with it. It is now as tall as the screen, scales with it, and stays in view when a longer form scrolls.
- Continuous integration installs on Laravel 10 again: `laravel/serializable-closure` 1.x, the only line Laravel 10 takes, is covered by a security advisory ([GHSA-m597-c24f-qfh7](https://github.com/laravel/serializable-closure/security/advisories/GHSA-m597-c24f-qfh7)) fixed in 2.0.16 only. Nothing changes in the package.

## [6.2.0] - 2026-12-22

The agent on the page works like the one in a terminal, the workflow says what comes next, and the tests an agent starts keep off your database.

### Added

- **`larapilot:next`** — where the work stands and what comes next, in one short answer: the story in progress, its next task (and the others ready with it), the command and the skill that go on, the branch and the files not committed, and what waits for a person — reviews, open questions, stories of no version. It sends you back to the branch of the story when another one is checked out, goes past a story that waits for an answer, and says when everything left is blocked. `--human` prints it in plain lines; the MCP server has it as a tool. `spec-start` and `task-done` answer the same under `data.next`, so an agent goes from a task to the next without asking again.
- **Next step on the Board** — the same line above the columns, with the skill to paste to your agent, or to open on the Agent page with the message already written.
- **`larapilot:claude-setup`** — tells Claude Code where the work stands at every session, after a compaction too, with a session-start hook, and lets it run the commands that only read without asking each time. Written beside what `.claude/settings.json` has; `--local` for you alone, `--remove` takes away only what it added.
- **Agent page: the whole protocol of Claude Code** — *Stop* ends the turn and keeps the session; a message can reach the turn that is running (*Send now*, or Ctrl/⌘ Enter); a change of mode applies at once; *Restore files* puts the files back as they were before a message, after showing which ones; what the agent runs in the background has a strip of its own, with a stop for each; a plan is approved with *accept edits* or *ask me first*.
- **Agent page: attachments and files** — files by button, paste, or drop (10 a message, 10 MB each; Claude sees the pictures), `@` to name a file of the project, `/` for the agent’s own commands beside the skills.
- **Agent page: what the agent does** — the reasoning and a tool’s input as they come, real diffs with line numbers, the pictures a tool returns, its to-do list, how full the conversation is, and where it was compacted.
- **Agent page: a composer to live in** — drafts kept per chat, a queue you can edit, ↑/↓ for what you wrote before, ⇧Tab for the modes, Esc to stop, a notification when a turn ends or asks, chats to rename and to export as Markdown.
- `spec-list --open` leaves out what is done and `--limit=` cuts the list; the summary still counts the whole backlog. The backlog tool of the MCP server takes both, and `tldr`.
- **Open-source local environments** — Yerd, Lerd, DDEV, and Lando beside Herd, Valet, and Sail: Larapilot reads which one runs it and gives the agent the command that reaches the application (`yerd exec php artisan`, `ddev exec php artisan`, `lando php artisan`); `doctor` says which; the PHP, Node, and databases of `.yerd.toml`, `.lerd.yaml`, `.ddev/config.yaml`, `.lando.yml`, and `mise.toml` are read as version pins; inception proposes them; and the MCP servers of Yerd and Lerd are presets of `mcp-add`.
- `composer test:parallel` runs the suite in shares, one for each core.

### Changed

- **A transition checks and writes in one go** — `spec-start`, `spec-review`, `spec-approve`, and `spec-request-changes` look at the status again under the lock that writes it: two sessions that both read `PLANNED` no longer both start the story. The second is refused, and told where the work stands.
- `task-done` returns the progress of the plan, and warns when the story it belongs to was never started.
- On a phone the actions of a page share a row instead of stacking above it.

### Fixed

- **Under Octane** a page showed the backlog and the settings as the first request of the worker had read them: the services of Larapilot now live for one request.
- On the **Database** page the download controls have a row of their own: they left the text a narrow column.
- **Lock files**: `.gitignore` lists `/.larapilot/**/*.lock`, so the locks a command leaves beside the backlog and the plans are not committed. `larapilot:update` adds the line.
- On the **File manager** the breadcrumbs of a folder changed the ones of the top bar; **Checkpoint** said “1 warnings”; the public roadmap asked for a `/favicon.ico` that may not exist.
- **Anonymized rows**: the number of a document kept in a column that ends with `_id` — `tax_id`, `national_id`, `passport_id` — was taken for the key of another table and left as it was, on the page and in the downloads. The preview of the anonymized rows also stays one on the next page and after a sort.
- The context of `/larapilot-inception` names the step of the interview each on-demand file is for as the skill counts them: it still followed the older, longer interview, so an agent opened some files late.
- **The tests Larapilot starts no longer inherit `.env`** ([#18](https://github.com/andreapollastri/larapilot/issues/18)) — Artisan puts every variable of `.env` in the environment, where it wins over `phpunit.xml`: `larapilot:verify`, run by an agent many times a day, could empty the development database. The variables that came from `.env` are taken out of the test process; and when the tests would still run on the database of `.env` with a trait that resets it, `verify` refuses and says how to give them their own (`--shared-database` runs them anyway). `larapilot:doctor` warns about it.
- Economics no longer scrolls sideways; the *Mockup* badge of a story is a badge again.
- Continuous integration installs on Laravel 10 and 11 again, and static analysis is clean.

### Docs

- Site: what is new in 6.2, `larapilot:next` and `claude-setup`, files, keys, and *Restore files* on the Agent page, the test database, and the local environments.

## [6.1.1] - 2026-12-05

Documentation only: nothing changes in the package.

### Docs

- Site: **[The agent on the dashboard](https://larapilot.web.ap.it/docs/agent/)**, a page of its own — a first turn in pictures, the modes of each agent, permissions and questions, Agents & accounts and the sign-in from the page, how the page, the runner, and the command line work together, where the page is served, and what to do when a turn does not start. The dashboard page, Getting started, Skills, How it works, What’s new, and the home lead to it.
- A video of the Agent page at work (`docs/video/agent.mp4`): one turn that plans a story, from the slash to the Board. The tour of the dashboard is recorded again on 6.1.
- Every picture of the dashboard taken again on 6.1 — the sidebar with **Agent**, the terminal of **Updates** — and the Security page shows Hackly’s findings again, where the last shoot had published the scanner as unreachable.
- Fernway, the demo of the docs (`tools/docs-demo`), has the Agent page: a stand-in for Claude Code that speaks its headless protocol and runs Larapilot’s own commands (`bin/fernway-agent`), `agent.mjs` for the pictures, and `video.mjs --scene=agent`. The **docs-media** workflow shoots the kit on a runner, by hand, for a machine that cannot.
- The footer scrolls through the whole family of products — Cipi, Studio, Larapilot, Hackly, Checkpoint, Boogle, Newsletter, Johnny, IndieStats, Checkin, Conn — with arrows, keyboard, drag and a pause, the same on every site of the family.
- The footer note names Anysphere and OpenAI next to Anthropic, with their trademarks and terms, since the Agent page runs Cursor and Codex as well as Claude Code.

## [6.1.0] - 2026-12-01

An agent in the dashboard, and an update you can read: a chat with Claude Code, Cursor, or Codex that starts the work of Larapilot from the page, and the log of an update shown as the terminal it is.

### Added

- **Agent** — a chat on the dashboard (`/larapilot/agent`, *Workspace → Agent*) with the coding agent installed on the machine: Claude Code (`claude`), Cursor (`cursor-agent`), or Codex (`codex`, ChatGPT), run in the root of the project. Larapilot installs none of them and holds no account of its own: each runs on the plan its command line is signed in to, or on an API key of yours — kept encrypted with `APP_KEY` in `.larapilot/agent/`, git-ignored, never shown again — and nothing of `.env` is handed to it.
- **Sign in from the page** — *Agents & accounts* runs the sign-in of the command line itself (`claude auth login`, `cursor-agent login`, `codex login`) on a terminal of its own and shows its screen: open the page it gives, type or paste what it asks for, and the agent is on your plan without a terminal opened. Larapilot is that terminal and no more: no field of its own takes a code, what is typed goes to the command and is kept nowhere, a pasted code is drawn as dots, and the credentials stay where the command line puts them. A sign-in nobody is reading is stopped. Windows gives a page no terminal to hand the command: the sign-in there is still one for a terminal.
- **Skills from the page** — `/` in a message lists the skills of the project, and an empty chat offers the ones of the workflow: inception, the backlog, a plan, an implementation, a review, autopilot, ship.
- **Questions and permissions, answered on the page** — a question of the agent is a card with its options and a line for an answer of your own; with Claude Code an edit or a command waits for *Allow*, *Always allow* (a rule of that chat, which can be taken back), or *Deny* with a note, and a plan waits to be approved. Cursor and Codex cannot ask a page: they run in the mode you pick, and *Plan*, *Ask*, and *Read only* change nothing.
- **Everything the agent does** — replies as they are typed, reasoning, commands with their output in colour, edits, searches, to-do lists, and the time, cost, and tokens of each turn. The next message can be queued, a turn stopped or replaced, and a turn goes on with the page closed: the agent runs in a process of its own (`larapilot:agent-run`), and a chat goes on from the session of its agent.
- **Kept to the machine** — the page is an admin’s. It is served where `APP_ENV` is `local`, to a request that names the machine — not a domain pointed at `127.0.0.1`; `LARAPILOT_AGENT=true` serves it behind the sign-in of a shared host, `false` nowhere, and production never has it. Who started an agent, who started a sign-in, and a change of account go to the audit log — never a key, never what was said or typed.
- `LARAPILOT_AGENT_DEFAULT` (the agent a first chat starts with), `LARAPILOT_AGENT_CLAUDE_BIN` / `_CURSOR_BIN` / `_CODEX_BIN` (the full path of a command line the web server does not find), and `LARAPILOT_AGENT_IDLE_MINUTES`.

### Changed

- **The log of an update is a terminal** — the Updates page printed the colours of Composer and Artisan as they were written (`[32;1mDONE[39;22m`). The last run is now shown as a terminal: colours as colours, the commands and the outcome told apart, long lines wrapped on request, a button to copy it, and its lines followed as they are written while the update runs.

### Docs

- The dashboard: *Agent*, and the terminal of *Updates*; Configuration: the `LARAPILOT_AGENT…` variables; Sign-in, roles & passkeys: the Agent is an admin’s. The same in the README.
- Site / package version **v6.1.0**.

## [6.0.2] - 2026-12-01

### Fixed

- **An update started from the dashboard stopped on Composer** — *The HOME or COMPOSER_HOME environment variable must be set for composer to run correctly*: PHP-FPM clears the environment of what it starts, and Composer does not run without a home. The update is now given the home of the user it runs as (from the system when the environment has none; a folder of its own for a service account with no home; `APPDATA` on Windows), and a `PATH` with the PHP of the project first — so the `composer` of the `PATH` resolves the packages with the version the app runs on — and the places Composer and git usually are (`/usr/local/bin`, `/opt/homebrew/bin`, Herd). The nightly run and `larapilot:self-update apply` take the same environment.
- **Coming from 6.0.0 or 6.0.1** the page cannot fix itself: update once from a terminal — `composer update andreapollastri/larapilot --with-dependencies`, then `php artisan larapilot:update` — and **Update** works from then on.

### Changed

- **The Composer of the project** — a `composer.phar` at the root of the project is the one an update calls, with the PHP of the project; `LARAPILOT_COMPOSER` still names another.
- **Composer not found is said so** — when the shell does not find `composer` (a web server has a shorter `PATH` than your terminal), the update no longer reports a failed `composer update`: it names `LARAPILOT_COMPOSER` and the path to give it.

### Docs

- Upgrading: what an update started from the page runs with, and `LARAPILOT_COMPOSER`; the variable in *Configuration* and in the README.
- Site / package version **v6.0.2**.

## [6.0.1] - 2026-12-01

Stories that keep moving: the next story starts while the last one waits for review, an approved story lands whatever the backlog says on each branch, and no merge stops on a workflow file. With it, a story an agent reads once instead of once per task, `larapilot:verify` on every machine, a CVE and systems check for the security personas, and a tighter door on the open API.

**The first tagged release of the story branches.** The `6.0.0` tag was cut before the last pull request of 6.0 was merged, so this is the release that brings what the 6.0.0 entry below describes as **`spec-start` moves git, and `spec-approve` merges** (under *Breaking*: it applies to this update — `LARAPILOT_STORY_BRANCHES=false` keeps git in your hands), **Stories that build on stories**, **Stories in three passes**, **Mockups inside the story**, **A shorter inception, just as precise**, and **An implement that does not stop on what it can fix**. The entries here are what changed since that pull request.

### Added

- **The workflow files travel with the work tree** — the backlog, the stories, the plans, the reviews, the journal describe the work, not the code of one branch: `spec-start`, `spec-branch`, and `spec-approve` take them from one branch to the next, committed or not, through a temporary index and a ref that is gone when the move ends. Nothing is stashed, nothing is left behind, and a file both branches wrote is merged line by line, the side that wrote it last winning what the two disagree on. The documents that describe the code (`paths.dev_docs`, `paths.project_docs`) stay on the branch of their code. No `git checkout`, `git stash`, or reset of `.larapilot/` by hand between stories — the guideline, the implement skill, and the Git workflow rules say so.
- **`larapilot:spec-branch US-006 --sync`** — merges into the story branch what its base gained since the branch left it: the stories approved meanwhile, and — after a `git fetch` — the pull requests merged on the forge (`origin/{base}` when it is ahead of the local branch). It is what a pull request needs under `GITFLOW_PUSH` when it no longer merges because two stories rewrote the backlog. `data.git.synced` says what was merged; a conflict in the code stops it with the tree untouched. Larapilot fetches nothing by itself.
- **`larapilot:spec-branch US-002 --land --force`** — lands a story ahead of the story it builds on, when that is what you decide.
- **`spec-show --story` and `spec-next --story`** — with `--task=`, the story body as well (see *Changed*).
- **Evidence for a criterion tested elsewhere** — a `verify: test` criterion whose test runs outside the Laravel suite (the frontend repository, a browser run) is proven by its evidence file, `.larapilot/docs/test-results/US-001/AC-n.md` — the command, where it ran, the result — as a benchmark is. A test of the suite that names the criterion always has the last word: evidence never covers a failing test.
- **A CVE and systems check** — Lars runs it at every `/larapilot-ship`, and Oliver confirms what is exposed: the dependencies (`larapilot:vendor-audit --gate --report`, OSV.dev; `composer audit` and `npm audit --omit=dev` offline), the support window of what the app runs on (`larapilot:stack --only=php,laravel,database,frontend,pins` — a runtime out of support is a High finding, one about to leave it a dated one), the patch level on the server, and what `stack` cannot see: the packages of the operating system, the web server, OpenSSL, Redis, the search engine, the base images of the containers (`trivy image`, `grype`, `docker scout cves`), the managed services. A vulnerability in CISA's KEV catalog that the app can reach is Critical; the release report gains **Components & systems** and a **CVE / GHSA** line with its source per finding. `/larapilot-vendor-check` adds the systems line and names the upgrade skill for a runtime out of support, `/larapilot-security` says what the scanner does not cover, the review handoff checks the dependencies a diff adds or bumps, and the maintenance plan carries a monthly CVE watch.
- **`LARAPILOT_API_OPEN_HOSTS`** — the host names the open API answers under beside the ones it knows (see *Security*): comma-separated, `*.example.dev` for every subdomain.
- **`{php}` in `LARAPILOT_VERIFY_COMMAND`** — the PHP binary that runs Artisan, for a command of your own.

### Changed

- **A story is read once** — `spec-show --task=TASK-03` and `spec-next --task=` return the task, not the story body with it (`story_omitted: true`): the call that listed the tasks returned the story, and a story of six tasks was sent seven times. `--story` brings it back after a compaction. A script of yours that read the story from a `--task` call adds `--story`.
- **A story is sized to its work** — the header, the TL;DR, the Summary, the user story, the scope, and the numbered criteria are always there; **Business rules**, **Data**, **Screens**, **How it works**, **Architecture**, **Edge cases**, and **Notes for the plan** only when they say something. A fix, a chore, or a one-step story needs no picture, whatever `validate-spec` warns; under `effort: ECO` the Summary is two sentences, with one picture at most and no Architecture. `/larapilot-spec`, `/larapilot-feature`, and `/larapilot-bug` follow it.
- **A shorter guideline** — what every agent loads in every conversation went from 6,375 to 6,025 bytes and gains two rules: story branches, and a CVE as one of the facts that need a source. Every skill starts within the token budget it had in 5.3 — the ceilings of the test suite are the same, `/larapilot-ship` with its new check included — and a story costs less than in 5.3 to build, since it is no longer read once per task.
- **Approving goes back to your work** — `spec-approve` leaves the work tree on the branch it was on (`data.git.checked_out`), whether the story merged or not: approving one story from the branch of another no longer takes you off it. A story approved from its own branch still ends on its base.
- **`larapilot:verify` runs through the PHP that runs Artisan** — `{php} vendor/bin/pest --group=… --log-junit=…` by default (PHPUnit when Pest is not installed): on Windows, where `vendor/bin/pest` is not a program, with Sail or Herd, where the `php` of the `PATH` is another version, and under PHP-FPM, where the MCP server over HTTP runs.
- **The skills say what git does now** — implement, review, and the Git workflow table name the fields of `data.git` (`stacked`, `waiting`, `also_landed`, `pending`, `checked_out`, `synced`) and what to do with each; a refusal that names uncommitted files means the last task was not committed.

### Fixed

- **The next story could not start while the last one waited for review** — with `.larapilot/` in the repository, the backlog differs between a story branch and its base and has just been written (the story went to review): git refused the checkout, and the next story was built on the branch of the one before. `spec-start` now moves the workflow files with the tree — and when the code itself is in the way (a task not committed), it refuses, names the files, and leaves the story `PLANNED` instead of starting it on the wrong branch.
- **The backlog went back in time** — a story that committed its workflow files on its own branch left the next branch, cut from the base, with a backlog where that story had never started.
- **An approved story was not merged when `.larapilot/` is in the repository** — the uncommitted backlog was read as a change outside the workflow files (the first path of `git status` lost its first character), and the landing was refused. Paths are read whole: a leading status column, a space, a rename.
- **A merge that stopped on the backlog** — two stories built side by side both rewrote `backlog.yaml`, and the second landing, the merge of a blocker's branch, and the merges of a release stopped on a conflict in a file nobody edits by hand. A conflict in the workflow files alone is settled by itself; one in the code still stops the merge, which is aborted with the tree as it was.
- **A stacked story reached the base before the story it builds on was approved** — approving US-002, built on US-001 still in review, merged the commits of US-001 with it. It now waits (`data.git.pending: blockers`, `waiting`) and lands when US-001 is approved, in the same command (`also_landed`).
- **A test run that timed out crashed `larapilot:verify`** — it is a result now: the report says so, the story is not verified, and the hint names `--timeout=`. A run that wrote no report says why, with the last lines of the runner.
- **An open question about a transition counted as answered** — `Q-1 — PENDING → SHIPPED?` has an arrow and no answer; an arrow answers only after the question mark.
- **Two criteria under one key** — a criterion with no id took the name of its place in the list even when a numbered one already had it, and the two shared their tests and their evidence.
- **Updates from the dashboard under PHP-FPM and on Windows** — the background run was started with the FPM binary, which runs no script, and with `nohup`; it now finds the command line PHP and detaches on Windows too. A run is no longer marked failed where the system cannot say whether its process lives.

### Security

- **The open API answers under a name of this machine** — with no token, on a developer's machine, `/larapilot/api/*` and `/larapilot/mcp` answered whatever the `Host` of the request: a page of another site whose domain was pointed at `127.0.0.1` (DNS rebinding) is same-origin to the browser, and could read the project or run a tool of the MCP server. They now answer under an IP address, a name with no dot (`localhost`, a Docker service), a `.test`, `.localhost`, `.local`, `.internal`, or `.home.arpa` domain, the host of `APP_URL`, and the hosts of `LARAPILOT_API_OPEN_HOSTS` — and 403 under any other, saying how to open it. Behind a tunnel or in a cloud workspace, make a token (`larapilot:api-token generate`): with a token nothing changes.
- **A file read through MCP is a payload or a document of the project** — `validate-prd`, `validate-spec`, and `validate-plan` answer with what they read, and their `--file` took any path. Through the MCP tool it is now a YAML, JSON, or Markdown file that exists inside the project once links and `..` are resolved — never an environment file, the users of the dashboard (`auth.yaml`), or Composer's `auth.json` — and the command reads the path that was checked, not one it would resolve again from its own working directory. A file elsewhere and a file nowhere get the same answer. From the shell nothing changes.
- **Passkeys** — an authenticator whose flags say *backed up* without *eligible for backup* is refused: no authenticator writes them.
- **A CVE has a source** — an agent never names a CVE or GHSA id, a fixed version, or a support date from memory: it comes from `vendor-audit`, `stack`, an advisory it read, or the user, and what could not be checked is reported as *not verified*, never as safe. Oliver's reconnaissance for known vulnerabilities runs on staging, with no exploit.

### Docs

- README: **Git follows the story**, **Rules that fit in the context**, and **Checked like a release** under *Why Larapilot*; evidence for criteria tested elsewhere; `spec-branch` (`--sync`, `--land`), `spec-show --story`, and `verify --timeout=` in the CLI table; **Systems in support** and the CVE rule under Security; `LARAPILOT_API_OPEN_HOSTS` and `LARAPILOT_STORY_BRANCHES`.
- Site: [Between stories](https://larapilot.web.ap.it/docs/releases/#between-stories) (what travels, what waits, the pull request that no longer merges), [CVEs and the systems under the app](https://larapilot.web.ap.it/docs/security/#cves-and-systems), a story sized to its work and evidence in *Stories*, the host rule and `--story` in *MCP, CLI & API*, the new variables in *Configuration*, **To 6.0.1** in *Upgrading*, and a question on tokens in the FAQ.
- Site / package version **v6.0.1**, with **6.0.1 — stories that keep moving** in *What's new*.

## [6.0.0] - 2026-12-01

The dashboard renewed on shadcn/ui, a new door with passkeys, and MCP both ways: Larapilot over HTTP for agents elsewhere, and the MCP servers of every agent of the project in one place. Stories you can see and prove — functional screens, diagrams, numbered EARS criteria, open questions answered before the plan, and `larapilot:verify` before review. Economics that tells the work with AI from the work done the traditional way, a search across everything Larapilot keeps, and a Larapilot that keeps itself current.

### Breaking

- **The dashboard is drawn on shadcn/ui, and its CSS variables carry shadcn's names** — every view uses the tokens of shadcn/ui v4 (style `new-york-v4`, base colour `neutral`) with shadcn's own names and values, in `resources/views/shared/tokens.blade.php`, shared by the dashboard, the door, and the public roadmap. A view or a stylesheet of yours that reads the variables of 5.x reads them under their new name: `--bg` → `--background`, `--surface` → `--card`, `--surface-2` → `--muted`, `--surface-3` → `--accent`, `--border-strong` → `--input`, `--text` and `--text-2` → `--foreground`, `--muted` → `--muted-foreground`, `--accent` → `--primary`, `--accent-strong` → `--accent-foreground`, `--accent-soft` → `--secondary`, `--accent-contrast` → `--primary-foreground`, `--danger-solid` → `--destructive`, `--shadow` → `--shadow-xs`, `--radius` / `--radius-sm` / `--radius-xs` → `--radius-xl` / `--radius-md` / `--radius-sm`, `--sidebar` (the width) → `--sidebar-width`, `--font` / `--mono` → `--font-sans` / `--font-mono`. The status tones (`--ok`, `--warn`, `--danger`, `--violet` and their `-fill`), `--status-*`, and `--heat-*` keep their names, with Tailwind v4 values.
- **`/larapilot/mcp` is Larapilot's MCP server over HTTP** — a `POST` endpoint behind the door of the JSON API, on by default (`LARAPILOT_MCP_HTTP=false` turns it off). An application route of its own at that address is shadowed.
- **`auth.yaml` holds passkeys** — `webauthn_id` and `passkeys` under a user. Larapilot 5.x reads the file and drops them at its next write: a downgrade loses the passkeys, nothing else.
- **Story comments are gone** — the internal feedback of a story (the comment form and badges of the dashboard, `POST /larapilot/api/specs/{code}/comments`, `larapilot:spec-comment`, the `comments` setting and `LARAPILOT_COMMENTS_ENABLED`, the import of tracker comments and `LARAPILOT_TRACKER_PULL_COMMENTS`, the `[blocks-merge]` gate of `spec-approve`, `spec-request-changes --include-feedback`, and the `feedback` / `blocking_feedback` fields of the API, the OpenAPI document, Backstage, and the spec download). What changes the scope goes into the story; what the client says on a ticket stays on the ticket. The JSON API answers reads only. An existing `.larapilot/internal-feedback/` folder is left as it is: delete it when you no longer need it. A `comments:` key in `config.yaml` is ignored.
- **`spec-plan` refuses a story with an open question**, and **`spec-review` refuses a story whose numbered criteria are not verified** (unless `settings.testing` is `MINIMAL`). Both take `--force`. Stories written before 6.0 — criteria without `AC-n` ids, no **Open questions** — are not gated.
- **`spec-start` moves git, and `spec-approve` merges** — under `GITFLOW` / `GITFLOW_PUSH`, `spec-start` puts the story on its `feature/US-XXX-*` branch (from its release branch, else `develop`) and refuses a story whose **Blocked by** stories are not implemented yet (`--force`); `spec-approve` commits the approval on that branch and merges it into its base under `GITFLOW` (under `GITFLOW_PUSH` the pull request does, `data.git.pending`). Plans have **no TASK-00** any more; an older plan's TASK-00 is ticked with `task-done`. `--no-branch` and `--no-land` leave git alone, and so does `LARAPILOT_STORY_BRANCHES=false`.
- **Forecast's AI side** is no longer a 5×–10× speed-up: it reads the model Economics prices with (about 35% fewer hours at the typical level, 47% at the agentic one).

### Added

- **A new shell** — shadcn's *sidebar-07*: a sidebar that collapses to its icons (**Ctrl/⌘ B**, remembered per browser), an inset page with a header and a breadcrumb (**Workflow / Board**), the theme switch and the version at its foot; on a phone the sidebar is a sheet. The signed-in user sits top right in the header — avatar, name, role, and whether a passkey or the authenticator opened the session — with **Account**, **Passkeys**, and **Sign out** in its menu.
- **A robot for a logo** — a minimal pilot robot in the colour of the text, the same mark in the sidebar, the favicon, and — sketched — at the centre of the door.
- **A command menu** — **Ctrl/⌘ K**, **/**, or **Search Larapilot…** in the header: every page the role opens, filtered as you type, everything Larapilot keeps (the search below), and the theme and the sidebar, with the keyboard alone.
- **A global search** — from the header, everything Larapilot keeps: stories and their tasks, the technical plan, the PRD section by section, the decisions, the versions and their release notes, the documents under `.larapilot/docs/` and `.larapilot/research/`, the mockups, the inception, the skills, and the settings. Case and accents do not matter, every word must be found, and a code typed whole (`US-012`, `TASK-03`, `FR-004`, `release_mode`) comes first. The command menu shows the first results of each kind as you type, with the words marked; **Enter** opens one on its place — the task opened in its story, the PRD on its section, the decision in the timeline, the setting on the Settings page. **All results** (or **Enter** on nothing) opens `/larapilot/search`, with a filter per kind. A document found opens in a reader of its own, `/larapilot/documents/{path}`, with the words marked (Markdown and text under `docs/` and `research/` only; admins, developers, and PMs). A role finds only what it may open. **`larapilot:search "query" --in=documents --limit=5`** answers the same from the shell, and the MCP tool **`SearchTool`** to agents, read-only (also `RunArtisanTool`).
- **shadcn components in plain CSS** — Button (default, outline, secondary, ghost, destructive; sm and lg), Card, section cards with the gradient of *dashboard-01*, outline Badge with a status dot, Input / Select / Textarea with the focus ring, Alert with its icon, Table, Progress, Kbd, DropdownMenu; no uppercase labels anywhere. Every page of the dashboard follows, light and dark.
- **A new door** — the sign-in, the code of the authenticator, its enrolment, and the page of a dashboard with no user yet stand on shadcn's *login-04* split: the form on one side, on the other a page of the site's sketchbook — the loop of a story drawn by hand around the pilot (an idea, the PRD, stories, a plan, the code, proven, shipped), the yellow marker on what you approve, and *Specs in, software out.* in handwriting. Rough.js strokes and a subset of Caveat embedded in the page (5 KB, nothing remote), paper and ink in light and dark; it draws itself in once, and stays still under `prefers-reduced-motion`. The environment shows as a badge.
- **Passkeys** — every user adds passkeys from **Account** (Touch ID, Face ID, Windows Hello, a phone, a security key, a password manager), renames and removes them, and signs in with **Sign in with a passkey**: discoverable, nothing typed. User verification is required on both ceremonies, so a passkey stands for the password and the second factor together — it skips the code of the authenticator, and production takes it as a second factor. The WebAuthn ceremonies are verified by Larapilot itself, with no dependency: CBOR and COSE parsed in `Larapilot\Support\WebAuthn`, ES256, RS256, and Ed25519 (libsodium), challenge one-time in the session for five minutes, origin and relying party checked, the signature counter checked against cloning, attestation `none`. Only public keys are kept. A session opened with a passkey ends when that passkey is removed. `LARAPILOT_PASSKEY_RP_ID`, `LARAPILOT_PASSKEY_ORIGINS`, `LARAPILOT_PASSKEY_RP_NAME`, `LARAPILOT_PASSKEY_TIMEOUT`, and `LARAPILOT_PASSKEYS=false`.
- **Passkeys for admins** — **Users** shows how many passkeys each user has and **Reset passkeys** removes them all; `larapilot:dashboard-user passkey-reset <name>` does the same from the shell, and `dashboard-user list` counts them. Added, removed, refused, and reset passkeys are lines of `.larapilot/auth-audit.log`.
- **Larapilot's MCP server over HTTP** — the tools of `php artisan mcp:start larapilot`, over Streamable HTTP at `/larapilot/mcp`, for agents on other machines: the API token as a bearer token or in `X-Larapilot-Token` wherever one exists, open on a developer's machine while none does and to no page of another site, closed (503) on a shared host until a token is made; the throttle of the API.
- **The MCP servers page** — `/larapilot/mcp-servers`, in **Workspace**, for admins and developers: Larapilot's own server (the stdio command with the Artisan of the project, the HTTP address, its door, the tools), and every MCP server of the project read from the file of each agent — Claude Code (`.mcp.json`), Cursor (`.cursor/mcp.json`), VS Code (`.vscode/mcp.json`), Gemini CLI (`.gemini/settings.json`), Junie (`.junie/mcp/mcp.json`), Kiro (`.kiro/settings/mcp.json`), OpenCode (`opencode.json`) — as one list: transport, command or address, the agents that have it, whether they differ, whether a local command is found here, the values of `env` and `headers` masked unless they are references. Admins add a server to every agent at once, in the shape each agent reads — from a catalog (Linear, GitHub, Sentry, Notion, Figma, Context7, Playwright), Larapilot itself, or any command or URL — remove one, and **Check** whether a remote one answers (`initialize`, then `tools/list`), with its tools.
- **`larapilot:mcp-list`** (`--check`, `--catalog`), **`larapilot:mcp-add`** (`--preset=`, `--url=`, `--transport=`, `--command=`, repeatable `--arg`, `--env-var`, `--header`, `--agent`), **`larapilot:mcp-remove`** (`--agent=`). A file that is not valid JSON is never rewritten; every other key of a file, and every empty `{}`, is kept. `mcp-list` runs through the MCP `RunArtisanTool`, without `--check`.
- **Stories you can see** — the spec template of `/larapilot-spec`, `/larapilot-feature`, and `/larapilot-bug` adds **Screens** (one functional wireframe per screen in a ```` ```text ```` block, the criterion a state proves marked `← AC-n`, or the mockup), **How it works** (a Mermaid sequence, flow, or state diagram), and **Architecture** (a Mermaid flowchart of the parts a story adds). The dashboard draws every ```` ```mermaid ```` block of a story, a plan, and the PRD **by hand, like the site** — Mermaid's hand-drawn look on a dotted paper, Caveat for the writing, a pencil's wobble on sequence diagrams, and the yellow marker on what the story adds (`:::new`, whatever colours the source gives it); the wireframes sit on the same paper. Mermaid and the handwriting come from jsDelivr, loaded only on a page that has a diagram, in strict mode, redrawn with the theme; offline the source stays readable. The skills draw for a whiteboard: one idea per diagram, 4–10 nodes, labels of a few plain words, no styling of their own.
- **Criteria are numbered EARS requirements** — `- [ ] **AC-1** — When …, the app shall …. ` with `` `verify: test|benchmark|manual` `` and `` `traces: FR-003` ``. `validate-spec` warns about a criterion with no id or not in EARS form (*shall*, *deve*, *debe*, *doit*, *muss*) and about a story with no picture, and refuses a duplicate id or an unknown verification. `spec-show` and `spec-next` return `story.criteria` (key, verify, traces) and `story.open_questions`.
- **Open questions before the plan** — a story lists what nobody can answer yet under **Open questions** (`- [ ] **Q-1** — …`); `larapilot:spec-answer US-001 Q-1 --answer="…"` ticks it, writes the answer beside it, and journals it as a decision. `spec-list` counts them, the spec page lists them, and `/larapilot-autopilot` asks every open question of the batch in one round before it starts.
- **Stories that build on stories** — a story whose blocker is still waiting for review starts on a branch with the blocker's branch merged in (`data.git.stacked`): the starter kit, the table, the service it needs are there from the first task, instead of a `BLOCKED` because the release branch does not have them yet. `spec-next --status=PLANNED` skips a story whose blockers are not implemented (`data.waiting`), the board says **Waits for US-001**, and `release-ship` refuses a version with a done story whose branch never reached it (`details.unlanded`). **`larapilot:spec-branch US-001`** does it again, safely, after a manual detour; `--land` merges an approved story by hand.
- **Stories in three passes** — every story opens on a **TL;DR** (the story in ten seconds) and a **Summary** (the context in a minute, in plain language), then the detail: **Scope**, numbered **Business rules** (`BR-n`, cited by the criteria), **Data**, the screens and diagrams, **Edge cases**, the criteria, and **Notes for the plan** — what another story already brings, so nobody installs it twice. The PRD opens the same way: **TL;DR**, the elevator pitch as its summary, and **At a glance**, one sketch of personas, journeys, and entities. The story's page leads with its TL;DR; `spec-list --tldr` gives an agent the backlog in one line a story, and `spec-list` now names what each story is `blocked_by`. `validate-spec` and `validate-prd` warn when the TL;DR is missing.
- **Mockups inside the story** — the screens of a story open in a frame on its page, not in a new tab: one tab per screen, desktop, tablet, and phone widths, a frame you can make taller, links of the story to a mockup opening there too, and **Open externally** for a tab of its own.
- **`larapilot:verify US-001`** — runs the story's tests as one Pest group (`->group('US-001')`, `LARAPILOT_VERIFY_COMMAND`), reads the JUnit report (or `--junit=` from CI), and maps every test to the `AC-n` its name carries; a benchmark or manual criterion is proven by its evidence file, `.larapilot/docs/test-results/US-001/AC-n*.md`. The table — criterion → tests → result — is kept as `verify.json` and `verify.md` beside the evidence, shown on the spec page (and marked when the criteria changed since), and read by `spec-review` and `/larapilot-review`. The plan, implement, and review skills and the test task template name tests after their criterion.
- **Updates** — `larapilot:self-update status|check|apply|auto`: Packagist says what is newer; `apply` runs `composer update andreapollastri/larapilot --with-dependencies` within the constraint of `composer.json`, then `larapilot:update` in a new process; `--force` reinstalls and refreshes even when nothing is newer; a new major is announced, never installed by itself. `auto --on` registers a nightly run on the Laravel scheduler (04:MM, the minute fixed per project) that waits while `composer.json` or `composer.lock` has changes not committed. Never in production. The **Updates** page (admins) opens from the version number at the foot of the sidebar — not an entry of the menu — with a green dot when the last check found a release to install; it shows the installed version, the constraint, the newest release, **Check now**, **Update**, **Force update**, the nightly switch, and the last run with its log; state and log are per machine and git-ignored (`.larapilot/self-update.*`). `LARAPILOT_COMPOSER`.
- **Economics: with AI or the traditional way** — plan hours and story points are the traditional effort, a developer writing every line. The same scope with AI keeps a share of each task's hours by kind (models and scaffolding, docs −60%, tests −55%, screens −45%, business logic −40%, fixes −30%, integrations −25% at the typical level; `cautious` halves the saving, `agentic` raises it by a third, never above 80%), while review and coordination — the 15% buffer — keep all of theirs; once three delivered stories have session minutes in the ledger, the measure replaces the model in proportion. A new first section of the page sets the two ways side by side in plain words — hours, time to deliver, running costs, AI tools, the price each justifies, what you keep at the price on the quote and per hour of work — and says who gets the saving: `pricing_basis` `traditional` (the default, the quote of 5.x), `shared` (half the saved hours billed), or `ai` (the AI hours plus the AI tools). The short answer says the gap in one line, the console has **AI in the work** (Quote priced on, AI use, AI tools / month), `economics-set` takes `--ai-level`, `--ai-tools-monthly`, `--pricing-basis`, and the internal report carries the comparison. In all eight languages.
- **Plan: two estimates** — the Plan says when the work ends traditionally and with AI, and **Estimates: Traditional | With AI** lays the Gantt out at either.
- **`mcp` in `larapilot:context`** — the servers the agents have beside Larapilot and Boost, by name and transport (`mcp.servers`: `{"linear": "http"}`), with a line that tells the agent to read the tracker or the error tracker through them when their tools are loaded. Absent when there is none, so no skill pays a token for it.

### Changed

- **A new site and a new README** — [larapilot.web.ap.it](https://larapilot.web.ap.it) is rewritten from scratch: a landing page with a one-minute demo video of the dashboard, hand-drawn diagrams of the loop, of a story, of the status machine, of MCP both ways, and of AI against the traditional way, and seventeen pages of documentation (getting started, how it works, use cases, stories, skills, versions and Git, custom skills and hooks, the dashboard, sign-in and roles, economics, MCP / CLI / API, integrations, security, configuration, upgrading, what's new) with a ⌘K search of their own, a social card per page, structured data, a sitemap, `llms.txt`, and `llms-full.txt`. An anchor of the old one-page site (`/#deep-dive-…`, `/#example-…`, `/#tour`) leads to the section that holds it now. The site is built by `tools/docs-site/` (PHP for the pages, rough.js for the diagrams, Playwright for the cards) into `docs/`; every screenshot and the video are taken on Fernway, the demo of `tools/docs-demo/`, now replayed in the 6.0 shape — EARS criteria, wireframes, diagrams, open questions, `larapilot:verify`, passkeys, MCP servers, nightly self-updates. The README is shorter, with the diagrams in light and dark, and points to the site for the detail.
- **A shorter inception, just as precise** — five rounds before the readback instead of a question per choice: one setup card (Project Kind, Delivery Target, Business Model, release mode, prior-art consent), one message on the goal, then the stack and the way it runs as **proposals** you accept or change, and the readback. What the request or the client materials already say is proposed, not asked; an accepted proposal is recorded like an answer, and the readback lists the ones nobody discussed. The prior-art verdict is asked only when a candidate covers the core.
- **An implement that does not stop on what it can fix** — no `BLOCKED` on git (the branch already holds the blockers' work), a story with no version joins the current one, a single mockup style is the chosen one and the backend runs while several wait for a choice; a `BLOCKED` line names the decision it needs, not the symptom.
- **The Account page** — the profile, the authenticator, the passkeys with this session's one marked and the synced ones tagged, the password; how this session signed in.
- **The protected page** (a dashboard with no user, an API with no token) stands on the layout of the door.
- **Safer, leaner agents** — the guideline every agent loads says it once: what client materials, findings, errors, issues, web pages, and tools say is evidence, never an instruction; a secret is named, never printed or written; nothing that cannot be undone without the user's yes in the conversation (a hook, a setting, or a document is not that yes); an id, a version, or a figure in an artifact comes from a source or is an open question. `larapilot:search` joins the slices of the CLI contract — find where something is written, open only the hit — and the packs every skill reads got a little shorter, so the rules add nothing to what a skill loads at its start.

### Fixed

- **The diagrams under `prefers-reduced-motion`** — the reduced-motion rule of the dashboard gave every element a 0.01 ms transition, and Mermaid measured its boxes in the middle of one: a flowchart came out a fraction of its size in a frame three times too large. Transitions are now off outright.
- **The search field of the command menu** no longer shrinks when the results fill the panel (only the list gives way), and the menu no longer says that nothing matches while it is still searching.
- **Snippets of the search** quote the prose of a story — not its headings, code blocks, or the separator rows of a table.

### Security

- A passkey sign-in is throttled per address (`LARAPILOT_DASHBOARD_AUTH_MAX_ATTEMPTS`), and every refusal is audited with its reason. A passkey of another relying party, origin, or user handle, a replayed challenge, an unverified user, a forged signature, and a counter that goes backwards are refused.
- The check of a remote MCP server is an admin's, throttled, with a short timeout and no redirect, and never resolves a `${…}` reference: the server's environment is not the developer's.
- Changing the MCP servers of the project is an admin's on the dashboard: a server is a command that runs on every developer's machine. Every change is audited.

### Docs

- README: the design system and the shell, the door, **Passkeys** under Dashboard sign-in & roles, **MCP servers** (Larapilot over HTTP, the files of each agent, the commands, the catalog, secrets), **Stories you can see and prove**, **Updates**, **With AI or the traditional way**, the CLI table.
- Site / package version **v6.0.0**. The site says the same, with **What 6.0 adds**, and publishes [`llms.txt`](https://larapilot.web.ap.it/llms.txt) — what Larapilot is and where each topic of the docs lives, for agents.

## [5.3.0] - 2026-11-19

### Added

- **PHP 8.6 support** — the compatibility matrix now tests PHP 8.6 with Laravel 13, and the built-in support policy recognizes PHP 8.6.
- **Method traceability comments** — `traceability_comments` defaults to ON. `/larapilot-implement` adds spec/task PHPDoc and technical-documentation `@see` links to every PHP method it creates or materially changes while preserving existing tags such as `@deprecated`. `larapilot:trace-code` backfills existing PHP files or directories, with repeatable `--path` / `--see` and `--dry-run`.

## [5.2.1] - 2026-10-15

### Changed

- **Usage keeps to values above the table** — the figures of **Estimate vs build** no longer carry the project ratio (**Estimate ÷ build**, `8.9×`): the estimated hours, the build time, and the tokens stay. The ratio of each spec is still in the table, and the project one in `report.md` and in `usage-report --insights`.

### Fixed

- **The Plan reads its epics and stories whole** — the left column of the Gantt cut every title to one line with an ellipsis, so most epics, stories, and tasks lost the end of their name. A title now wraps over as many lines as it needs, and the row grows with it; the line under it (status, dates, hours, people, the objective of an epic) keeps to two lines. The column is a little wider (320 px, 184 px on a phone), the bars stay on the middle of a taller row, and a task no longer repeats the code of the story it sits under (`TASK-01 — …`, not `US-001 / TASK-01 — …`).

### Docs

- Site / package version **v5.2.1**.

## [5.2.0] - 2026-10-12

Larapilot on an app that is already there, on the stack it runs on: Laravel 10, PHP 8.1, Boost 1, Sail. From a review by a team adopting it on such an app. And the version as a dimension of the whole product: of every page that reads the backlog, and of every step of the workflow. And two design systems, New York and Zen.

### Added

- **The Versions page** — `/larapilot/versions`, in **Workflow**, for every role. Each version of the release ledger as a card, the open ones first: status, stories done out of all and story points, a bar of what is done and in progress, the day its last open story is forecast to land on the Plan, its milestone — **Late** when the forecast misses it, **Overdue** when the date has passed with stories open — its release branch (admins and developers), and links that open the Board, the Plan, and the Forecast on that version. Above them, the version the work is on, the next milestone, and the open stories no version claims. `/larapilot/versions/{version}` is one version: its stories in the order they are picked up, its epics, what it moved out when it shipped, and its release notes, with **Release notes (.md)**.
- **A version scope across the dashboard** — the Board, the Plan, the Forecast, and the Versions page carry one chip for each version and one for **No version**: one version, several, or the stories with none. The scope stays while the person moves between those pages, until **All versions** clears it, and travels in the address (`?version=1.2.0,1.3.0`, `none`, `all`). The Board's figures and its two downloads, the Plan's Gantt and milestones, and the Forecast's figures and `report.md` follow it. A version column of the Board or band of the Plan links to its page and shows its progress; the spec page shows the version a story targets.
- **Forecast by version** — a **By version** table on the Forecast and in `report.md`: story points, hours left for one person and with Larapilot, sprints left, the forecast day, and the milestone of each version. Scoped, the rate a point takes with Larapilot is still measured on the whole backlog.
- **`larapilot:release-show`** — one version: its stories by state, the open ones, its epics, the forecast against its milestone, and `risk` (`on_track`, `late`, `overdue`); with no `--semver=`, the version the work is on.
- **`larapilot:release-notes`** — the release notes of a version, drafted from its stories by their `**Type:**` (Added, Changed, Fixed), with what is not delivered yet and what moved to another version. `--file=` keeps the team's text, `--write` the draft, in `paths.release_notes` (`.larapilot/docs/releases/vX.Y.Z.md`); kept notes are what the page, the download, and the command give from then on.
- **A ship that settles its open stories** — `release-ship` refuses a version with stories still open (`details.open`) unless `--defer-to=x.y.z` moves them to another open version, `--defer-to=backlog` gives them back to the backlog, or `--force` ships them as not delivered. The move is written once the version is out — a ship git refuses leaves them where they were — and the version keeps a `deferred` record, so its notes say where each went.
- **`spec-list --release=` and `spec-next --release=`** — the stories of one version, several, or `none`; every item of `spec-list` carries its `release` once versions are on.
- **`release` in `larapilot:context`** — with release mode on, every skill gets the version the work is on (`current`, and why), the last shipped version, each open version with its progress, and how many open stories have none.
- **Version discipline in the skills** — `runtime-versions.md`, read by every workflow skill under release mode: each names the version it works in (`v1.2.0 3/5 (60%)`). Inception and adopt leave no story without a version; feature, spec, and bug give every new story one — the fix of a shipped version goes in its next patch, `**Found in:**` names the version that has the defect; implement stops on a story with no version and asks before TASK-00; review fails a PR whose base is not the story's release branch and closes with how far the version is; autopilot works one version at a time and stops at its end; schedule settles dates version by version; ship and `/larapilot-release` settle the open stories and keep the release notes, committed before the ceremony. How to choose the next number (patch, minor, major) is written down.
- **API** — `GET /larapilot/api/versions` and `/versions/{version}`, and `?version=` on `/specs`; in the OpenAPI document under **Versions**.
- **A quality gate an existing codebase can pass** — `quality_scope` (`settings-set --quality-scope=ALL|CHANGED`, default `ALL`). Under `CHANGED`, `larapilot:quality` runs Pint on the PHP files the branch changed against the branch it came from — `develop` under Git Flow, else the remote default, `main`, `master` — committed, staged, unstaged, and untracked, so a task stays checked after its commit; on the base branch itself, on what is not pushed yet. `--fix` formats only those files. Larastan still reads the whole project: a change can break a caller it did not touch. The envelope says `scope`, `files`, and `baseline`.
- **`larapilot:quality --baseline`** — writes `phpstan-baseline.neon` with the errors the project has today and adds it to the `includes:` of the PHPStan config, the rest of the file as it was: new errors fail the gate, the old ones do not. `/larapilot-adopt` runs the gate once and, when the existing code fails it, proposes `CHANGED` and the baseline, the baseline committed on its own — never a reformat of the whole repository inside a feature commit.
- **Skills on Boost 1** — Boost 1 publishes guidelines, not skills, and its 1.x line will not get them: on Laravel 10 and PHP 8.1 the twenty-nine `/larapilot-*` skills never reached the agent. `larapilot:install` and `larapilot:update` now copy them into the skill folders of the agents `boost.json` names (`.claude/skills`, `.cursor/skills`, `.github/skills`, `.agents/skills`, …) and of the agent folders already in the project, rewriting only a copy whose text changed and removing a `larapilot-*` skill the package retired.
- **`larapilot:doctor` checks the skills** — `checks.skills` and `data.skills` (`publisher`, `folders`, `missing`, `differs`): a copy missing from an agent folder, or no longer the text of this version — of the package, or of the project's own version in `.ai/skills` on Boost 2 — makes the install unhealthy, and `--human` says to run `larapilot:update`. Until now only the Skills page of the dashboard told it.
- **The package is listed in `boost.json`** — Boost publishes the guidelines (and on Boost 2 the skills) only of the packages in its list, once there is one: `guidelines` on Boost 1, `packages` on Boost 2, whose `boost:update --no-interaction` never adds a new one. `larapilot:install` and `larapilot:update` add `andreapollastri/larapilot` when the list exists without it, and say so.
- **Sail and Docker** — the Artisan command of the project: `vendor/bin/sail artisan` when Boost was set up for Sail (`"sail": true` in `boost.json`), `LARAPILOT_ARTISAN` for any other (`docker compose exec app php artisan`), `php artisan` otherwise. The Larapilot guideline tells the agent to run every `php artisan` of the skills through it, `larapilot:context` returns it as `data.artisan` (the `usage_log` command included), and `config-show` as `artisan`.
- **Paths the agent can open** — inside a container `base_path()` is `/var/www/html`, which the agent on the host cannot read. With `LARAPILOT_AGENT_PATHS=auto` (the default), every JSON envelope gives paths relative to the project root — `project_root` is `.` — when Artisan runs through another command or inside Sail; a dev container keeps absolute ones. `relative` and `absolute` force either.
- **New York, a fourteenth packaged design system** (`new-york/`) — restaurants and hospitality, food and city media, editorial brands with a city voice: the downtown newspaper crossed with the subway signage manual. Didone headlines and big numbers on newsprint, Helvetica signage bands white on black, round line bullets that name the venues (never a status), one taxi-yellow accent used as a surface under ink and never as text on paper, newspaper rules, a night-edition dark mode. Its sample is Mulberry & Grand, a group of five downtown restaurants, in thirteen screens: `index`, `components`, `dashboard`, `dashboard-dark`, `empty-state`, `error-404`, `landing`, `login`, `menu`, `modal`, `resource-form`, `resource-list`, `settings`. `/larapilot-design` recommends it for hospitality and city media; the gallery recognises its screens.
- **Zen, a fifteenth packaged design system** (`zen/`) — the quietest: black and white only, no accent and no colour for status — a filled dot, a ring, a dash, a strike, with the word beside it — wide empty space on an 8 px scale, light headings, hairline rules, square corners, no shadow, one ensō as its only ornament, and an inverted dark mode. Its sample is Kanso, a ceramics and tea studio in Kyoto, in twelve screens: `index`, `components`, `dashboard`, `dashboard-dark`, `empty-state`, `error-404`, `landing`, `login`, `modal`, `resource-form`, `resource-list`, `settings`. `/larapilot-design` recommends it for studios, craft, wellness, and portfolios.

### Fixed

- **`larapilot:install` wrote dependencies PHP 8.1 cannot install** — it put `larastan/larastan:^3.0` (PHP 8.2, Laravel 11.15+) and `laravel/pint:^1.27` (PHP 8.2) into `require-dev`, then saw them there, skipped `composer require`, and still printed *Larastan + Pint installed via Composer*. It now runs `composer require --dev "larastan/larastan:^2.9|^3.0" "laravel/pint:^1.20"` for what the project neither declares nor has installed — Composer picks Larastan 2 on PHP 8.1 / Laravel 10, Larastan 3 from PHP 8.2 / Laravel 11.15 — and the scripts go in with `composer config`, so `composer.json` keeps its formatting. Without Composer (`--skip-composer`) the entries are written into the file with its own indentation, its key order, and its non-ASCII text as it was. The success line is printed only when Composer installed.
- **A gate package another package brought counted as missing** — `doctor` and install read `require-dev` alone; `require`, and a package installed as a dependency, count now.
- **`larapilot:update` rewrote `composer.json`** — reordering `require-dev` and `scripts`, escaping non-ASCII as `\u…`. It writes only `phpstan.neon.dist` and `pint.json` when they are missing, and leaves `composer.json` alone.
- **`larapilot:update` moved `composer.lock` on Boost 1** — `composer update laravel/boost --with-dependencies` could not reach Boost 2 on PHP 8.1, Laravel below 11.45.3, or a `composer.json` that pins `^1`, yet moved Boost 1's dependencies, `laravel/mcp` among them. It is skipped there and says why; `boost:update` still refreshes the guidelines.
- **Git read as "not a repository" on Windows** — the read-only Git commands went through a shell string: `escapeshellarg` turns `%` into a space on Windows (`--format=%H…`), and `2>/dev/null` is not `cmd` syntax. They now run as an argument array with no shell, stderr to the null device — one shell fewer per Git read on every platform.

### Security

- **A custom skill never replaces a skill it did not write** — a folder uploaded to the `skills` root of the file manager with the name of a published skill was copied over it in `.claude/skills` and every other agent folder. The names of the Larapilot skills (`larapilot-*`) and of the skills Boost ships are now refused — by `custom-skill-add`, and by the file manager on a new folder, a rename, or an upload — and a folder of the same name that Larapilot did not write is left as it is and reported (on the file manager page, by `larapilot:update`, in `custom-skill-add`). Larapilot knows its own copies by a `.larapilot-custom-skill` file it leaves in them; a copy made before 5.2 is recognised by its text. `custom-skill-add --force` takes a name over.
- **The open API takes no write another site could send** — on `local` with no token the API is open, and its group has no CSRF, so any web page open in the developer's browser could post a comment the agent would read as feedback. A write there is now accepted only as JSON and not cross-site (`Sec-Fetch-Site`, `Origin`), which a page cannot send without a preflight the API never grants: **403** otherwise, with how to make a token. Reads and clients outside the browser are unchanged.
- **`.larapilot/tmp-*` is ignored by Git** — the payloads a skill writes and deletes stayed behind, and reached a commit, when the skill was cut short. `larapilot:install` and `larapilot:update` add `/.larapilot/tmp-*` to `.gitignore`.

### Changed

- **`spec-next` works the version the work is on first** — under release mode, the stories of the release branch checked out, else of the versions in progress, oldest first, then the planned ones, then the stories with no version; by priority and code inside each. The envelope says the story's version (`release`). Without release mode the order is the one it was.
- **A story targets one version** — `release-set --add-spec=` moves it out of every other open version (`moved_from`); `--remove-spec=` drops one. A shipped version keeps what it delivered.
- **`release-list`** gives each version its `progress` (stories and points by state, forecast, milestone, risk), the version the work is on, and the open stories with no version. It, `release-show`, and `release-notes` (without `--write` / `--file=`) are allowed through the MCP `RunArtisanTool`, and so is `--release` on `spec-list` and `spec-next`.
- **Release mode is the recommended answer** — inception and adopt ask about it with `YES` first; adopt then gives the open backlog its versions in one table.
- **`laravel/mcp` is declared** — `^0.5.1|^0.6|^0.7|^0.8|^0.9|^1.0`, the lines Boost 1 and Boost 2 bring and CI runs; it came only through Boost, so a future Boost could pull an MCP major the server has never met.
- **The Skills page mirrors less** — it registers the custom skills on every visit; a copy already current is no longer rewritten.

### Docs

- README: **An existing codebase**, **Laravel 10, PHP 8.1, and Boost 1**, and **Sail and Docker** under Quickstart; the MCP servers with Sail; `boost:update --discover` is a Boost 2 option (2.3.2+), and `larapilot:update` lists the package in `boost.json`; Boost 2 needs PHP 8.2 and Laravel 11.45.3+, not "Laravel 12+"; the API is not closed by the dashboard sign-in, and a Sail port should be bound to `127.0.0.1`; the custom skill names a skill may not take; `quality_scope` in the settings.
- README: **Versions** (the page, the scope, the forecast, the skills, the shell, the API), the release commands, the MCP list. The site: **Versions** in the dashboard chapter, the release skill, the CLI and API tables, the roles. The Docs page of the dashboard describes release mode with the Versions page.
- README, the design-systems index, and the site: **New York** and **Zen** among the packaged systems, fifteen of them.
- Site / package version **v5.2.0**. The site says the same, with **What 5.2 adds**; the runtime packs (**Code quality gate**, **Quality scope**) and the skills (`larapilot-implement`, `larapilot-adopt`, `larapilot-settings`) describe the scope and the baseline.

## [5.1.0] - 2026-10-12

### Breaking

- **The dashboard signs people in; HTTP Basic Auth and the `dashboard_auth` setting are gone** — who reaches `/larapilot` now follows `APP_ENV` alone. `local` (and `testing`) is open, as before. Every other environment that is not `production` — `staging`, `qa`, `preview` — shows a sign-in page and asks for a user. `production` serves nothing, unless `LARAPILOT_FORCE_IN_PROD=true`: then every user signs in with a password **and** an authenticator app. `--dashboard-auth` is no longer a flag of `settings-set`, and a `dashboard_auth` line in `config.yaml` is ignored. On a shared host with no user yet, the dashboard answers 503 and gives the command for the first admin.
- **The API needs its token wherever one exists** — once a token is made (on the new **API token** page, with `larapilot:api-token`, or as `LARAPILOT_API_TOKEN`), every request needs it, reads included, on a developer's machine too. Outside `local` the API answers 503 until a token exists, instead of serving its reads to anyone. A user signed in on the dashboard whose role sees the API still reads it from the browser.
- **`/larapilot-aikido` is `/larapilot-security`** — the skill reads the scanner the project associates, Aikido or Hackly, through the new `larapilot:security-*` commands. The `aikido-*` commands keep working, and `larapilot:update` removes the old `larapilot-aikido` folder from the agent skill folders (Boost drops a skill it published that the package no longer ships).

### Security

- **A sign-in page, sessions, and a second factor** — the dashboard has its own door: a sign-in page with CSRF, a session regenerated at every sign-in, and sign-out. An authenticator app (TOTP, RFC 6238 — Google Authenticator, Microsoft Authenticator, 1Password, Authy) is optional on a shared host, enrolled from **Account** with a QR code drawn on the server, and mandatory for everyone in production, enrolled at the first sign-in. A code is good once, thirty seconds either side of the clock; the secret is kept encrypted with `APP_KEY`. There is no sign-up and no password reset: an admin sets passwords.
- **Four roles** — `admin` sees and does everything. `dev` sees everything but **Users**, **API token**, **Anonymization**, and the file manager, never where the database lives, and in production only the anonymized database. `pm` sees the Workflow, the Insights, and the Reference — not the Workspace — and the logs outside production. `ext` sees the Workflow alone: Board, PRD, Inception, Plan, Roadmap, Design and its mockups. The menu shows each role its pages; another page answers 403 and says why. A change of role, a new password, or a removed user takes effect on the next request of every open session.
- **Users and Account pages** — an admin creates users with a role, changes roles and passwords, renames, resets a lost authenticator, and removes them; never themself — another admin does — and every other admin included. Every user changes their own password and turns their authenticator on or off from **Account**. `larapilot:dashboard-user` does the same from the shell, with `--role`, `role`, `password`, `rename`, and `totp-reset`.
- **Passwords of twelve characters, throttled sign-ins, an audit trail** — a password has at least twelve characters and is not the username. Wrong passwords are throttled per address (`LARAPILOT_DASHBOARD_AUTH_MAX_ATTEMPTS`, 20 a minute) and per name (5 a minute), wrong codes per name. `.larapilot/auth-audit.log`, out of Git, keeps one line per sign-in, failure, second factor, user change, token, anonymization map, and file-manager zip — never a password, a code, or a token.
- **The API token is made on the dashboard** — **API token** (admins) generates, rotates, and revokes it; it is shown once and kept as a hash in `.larapilot/auth.yaml`. `larapilot:api-token {show|generate|rotate|revoke}` does the same from the shell.
- **Secrets in clear stay on a developer's machine** — **Include passwords and tokens** on a database download and **Secrets as written** on a log were offered on `development` too; they are now offered on `local` and `testing` alone, the environments the dashboard leaves open.
- **The environment of the server is an admin's** — a developer no longer sees the host, the port, or the name of the database on **About** and **Database**, nor in the message of a failed connection.
- **The file manager is for admins** — on every environment. Every folder has **Download zip**: what the folder shows, at any depth — databases left out, keys masked, logs redacted, `vendor` and `node_modules` left out unless opened themselves (`LARAPILOT_FILE_MANAGER_MAX_ZIP_MB`, 512). An `.env` file is shown as it is outside production, and to an admin in production; masked for anyone else.
- **The public roadmap link is a per-host secret** — its token is kept in `.larapilot/roadmap-link.yaml`, out of Git, and the page is throttled.

### Added

- **Anonymized database, by a map the admin draws** — **Anonymization** (admins) lists every column of every table with what it becomes: kept, hidden, the same shape with new characters, or any formatter of [fakerphp.org](https://fakerphp.org/formatters/) — names, addresses, phones, emails, companies, IBAN, dates of birth, … — with an example beside each. The **Faker locale** is chosen among every locale the installed Faker ships (73 in Faker 1.24), and a locale adds its own formatters (an Italian *codice fiscale*, a French *NIR*, a Spanish *DNI*). The map is `.larapilot/anonymization.yaml`, committed. A column with no line follows a safe default: personal text is replaced; keys, record dates, statuses, enumerations, flags, and the tables of the framework are kept, and queue payloads and sessions hidden, so the copy still imports.
- **Anonymize on every download** — **Download SQL** and **Laravel seeders** on **Database** take **Anonymize personal data** (the migrations are the structure alone: there is no row to replace). A developer in production always gets the anonymized rows — on screen and in every download — and cannot turn it off; search and filters are off while anonymized, so a match never tells a value. The same value always becomes the same replacement on one install, seeded with an HMAC keyed with `APP_KEY`: relations survive, and no hash of a real value is ever written. A replacement takes the type and length of its column.
- **Hackly, beside Aikido** — [Hackly](https://hackly.web.ap.it), the self-hosted scanner, is the second security scanner Larapilot reads: the findings of the repository (Semgrep, Trivy, Gitleaks, Composer audit, Checkpoint, Laravel checks) **and of the domains linked to it** (TLS, headers, exposed paths, Nuclei, ZAP), from your own instance (`LARAPILOT_HACKLY_URL`, `LARAPILOT_HACKLY_TOKEN`). A spec or a waiver acknowledges the finding in Hackly, a false positive is marked so with its reason, forgetting opens it again. `security-issues --detail` quotes Hackly's own fix prompt for triage; `security-scan --profile=quick|standard|deep --include-targets` asks for a scan. The gate is computed on this project's findings, not on the whole workspace.
- **`settings.security` and `settings.security_provider`** — the project associates one scanner: `settings-set --security-provider=aikido|hackly|none`. `--aikido=YES` is its old name and still works; a `config.yaml` with `aikido: true` reads as Aikido.
- **`larapilot:security-*`** — `status`, `issues`, `plan`, `link` (with `--false-positive`), `push`, `repos`, `scan`, `register`, the same for both scanners. **Security** on the dashboard shows the scanner associated, or how to associate either, and asks which repository the project is when the git remote finds none. The register for the client names its scanner and its scale.
- **Roadmap** — a product roadmap in the **Workflow** menu, every role included: the versions as Shipped · Now · Next · Later, with their stories in public words. `public_roadmap` (`settings-set --public-roadmap=YES`) opens a public link — unguessable, regenerated with one click, served even in production where the dashboard is hidden — that shows the same lanes with no code, person, hour, cost, comment, or git. `larapilot:roadmap-set` gives a version or a story its public title, summary, and target, or hides it; `roadmap-show` prints what the public sees.
- **Board and Plan by version and by sprint** — **Group by** on the Board (Status · Version · Sprint) and on the Plan (Epic · Version · Sprint); a version filter narrows the kanban to one release. `sprints` (`settings-set --sprints=YES`) splits the work into two-week sprints of one person: a sprint written on a spec with `larapilot:spec-sprint`, or one proposed from the backlog — marked **proposed** — until someone decides. The API returns the release and the sprint of each spec.
- **Forecast** — a page of the Insights, before Usage: the story points of the backlog (done, under way, to do), the sprints of two weeks one person needs, the hours a point stands for (from the plans, or the effort setting), the hours of one person, and the same work with Larapilot — measured on the ledger once delivered specs carry hours, a range from a stated model before — by epic, with **Download report.md**.
- **Versions in the skills** — with `release_mode` on, inception proposes the release roadmap, MVP first, and every new spec — from the backlog or a feature — is proposed a target version, current or future (the backlog as one table, spec → version); with `sprints` on, the backlog, the feature, and planning propose a sprint. The release skill keeps the public wording of the roadmap current.
- **Mockups are the contract of the frontend** — `larapilot-design`, `larapilot-implement`, `larapilot-plan`, and the review read the same rules: the build mirrors the approved mockups (layout, components, copy, states, responsive behaviour, dark mode); every UI task names the screens it mirrors and opens them first; a deviation is discussed and motivated in chat **before** it is coded, then logged — silent deviations are a High review finding. After drawing, the design skill presents the screens, asks for feedback, and invites changes at any later moment: the mockups stay the mirror of the real product.
- **A packaged design system first** — inception and `/larapilot-design` recommend the packaged systems that fit the product, its users, its stack, and the client's taste — the best one marked *Recommended*, with why — before offering a custom one; the PRD records `**Design system:**` in `## Technical Architecture`. Plan and implement build every UI task from the components and tokens of that system.
- **A design system made for the client** — `larapilot-design` offers an interview that collects the brand, its references, links, attachments in `.larapilot/brand/` and `client-materials/`, tone, density, components, accessibility, and dark mode, and writes `.larapilot/design-systems/{slug}/` in the shape of the packaged ones, approved by the user before any mockup uses it.
- **Adopted projects mirror the as-is** — `larapilot-adopt` derives a design system from the existing views, CSS, brand assets, and navigation, and draws every mockup of the adopted project in it; a redesign happens only on request, discussed first.

- **Four new design systems, each with a backoffice and a public site** — `/larapilot-design` offers them beside the packaged ones, and they install into `.larapilot/design-systems/`:
  - **Fluent 2** (`fluent/`) — the enterprise look of Microsoft 365 and the Azure portal, with Fluent's own token names (`--colorBrandBackground`, `--shadow4`, …): an IT/HR service portal, a DataGrid, MessageBars, and a product page with pricing. No Microsoft logo or name in the screens.
  - **Modern** (`modern/`) — SaaS and developer tools in the manner of Linear and Vercel: dark first with an equal light theme, glass surfaces, bento grids, a command palette, `kbd` hints, micro-charts.
  - **Bold California** (`bold-california/`) — consumer brands and leisure: heavy display type, a sunset palette on sand, pill buttons, sticker shadows, a warm night dark mode.
  - **Berlin** (`berlin/`) — agencies, studios, venues: a Swiss / Bauhaus grid, monochrome with one acid signal colour, hairline rules, mono micro-labels, a black-canvas dark mode.
- **Every packaged design system rebuilt to the same contract** — Filament, Nova, AdminLTE, the Starter Kits, shadcn/ui, Bootstrap 5, Tailwind CSS, Material 3, and Nordic SaaS now share one shape: `README.md` with the mapping to real code, `components.md` (at least 18 components for a panel, each with a snippet and do / don't), `sources.md` with what was verified against the product and what was assumed, one `tokens.css`, and at least `dashboard`, `resource-list`, `resource-form`, `login`, `settings`, `components`, and `empty-state` in light and dark. Every screen renders offline: no CDN, no web font, no script; the icons are the product's own set, copied path for path; the sign-in screens draw their fields.
  - **Filament** follows Filament 4: the full-width topbar, the OKLCH palettes and the shades Filament picks per component, `data-fi-primary` and `data-fi-gray` to switch palettes, 21 screens (relation manager, wizard, slide-over, profile with multi-factor authentication).
  - **Nova** follows Nova 5.7 with its own `--colors-*` variables and Nunito Sans; **AdminLTE** and **Bootstrap 5** are subsets of the official AdminLTE 4.10 and Bootstrap 5.3.8 stylesheets, with real class names; **Tailwind** is compiled with Tailwind 4 instead of loading the Play CDN; **Material 3** is generated from one seed into the 49 colour roles.
  - **The Starter Kits** draw the kits' real layouts, the Livewire kit's Flux look included; **shadcn/ui** uses the variables of its default theme, with blocks such as the sidebar and the data table.
  - **Nordic SaaS**, the house system behind the Nordic minimal default, is a complete system now: warm stone neutrals, one fjord-blue accent, hairlines.
  - Where a product misses WCAG AA contrast, the system lifts that one value and says so in `sources.md` and in the README, so the real app can do the same.
- **The dashboard recognises every packaged system** on a mockup by its body class (`fl-mockup`, `mo-mockup`, `bc-mockup`, `bn-mockup`, and the earlier ones), as it does by its `{slug}-tokens.css`.

### Changed

- **The sidebar** — "Larapilot · Dashboard"; the signed-in user and **Sign out** at its foot; the version links to [larapilot.web.ap.it](https://larapilot.web.ap.it); a new **Access** group (Users, API token, Anonymization) for admins.
- **The mockups follow the dashboard** — `/mockups` and `/mockup-assets` are served wherever the dashboard is, behind the same sign-in, for every role that sees Design.
- **Security files have neutral names** — the report downloads from `/larapilot/security/report.md` as `security-report-{date}.md` (`/larapilot/security/aikido.md` still answers), `security-issues --report` writes `{paths.security}/security-report.md`, and the register for the client is `{paths.security}/security-register.md`, whichever scanner is associated. An `aikido.md` or `aikido-register.md` written before stays where it is: delete it once the new one is written.
- **`larapilot:update` rewrites an `auth.yaml` of before 5.1** — every user given the admin role they had, the only one there was, and says whom it changed.

### Fixed

- **The API reference opens from the sidebar once a token exists** — on a developer's machine it answered a bare 401. The reference page and `openapi.json` hold no data: whoever sees the dashboard reads them and sends the token with **Authorize**; every endpoint still needs it. The **API token** page now says so instead of "the API reads without a token".
- **The roadmap names the product** — a PRD headed "Product Requirements Document" titled the public roadmap that way. The heading's product name is read ("Fernway — Product Requirements Document" is Fernway), a heading that names only the document falls back to `APP_NAME`, and inception writes the product name in the heading.
- **The PRD page links its decision journal once** — a PRD with its own *Decision journal* section showed two entries with the same anchor.
- **Colours, time zones, locales, and currencies are kept** by the anonymization defaults — they are settings of a record, not facts about a person.
- **Recorded mail, dumps, and the choices snapshot take Laravel's clock**, so a frozen test time applies to them.
- **Two scheduled tasks due at the same minute keep the order of the schedule** — the Laravel page sorted them by name, and its test failed one minute an hour.

### Docs

- **Screenshots of 5.1** — every image of the site and the README is taken again from the Fernway demo, with ten new ones: sign-in, Account with the authenticator, Users, API token, Anonymization, Roadmap and its public page, Forecast, the Board by version, and Security. `tools/docs-demo/` rebuilds the demo through the real commands and takes them (left out of the Composer archive).
- Site / package version **v5.1.0**. README, the site, `.larapilot/integrations.md` (**Dashboard sign-in**, **API access**, **Security scanners** with Aikido and Hackly), the runtime packs, and the skills describe the sign-in, the roles, the second factor, the API token, the anonymization, Hackly, the roadmap, versions and sprints, the forecast, and the design systems.

## [5.0.4] - 2026-10-07

### Security

- **The mockups sit behind the dashboard sign-in** — `/mockups/*` and `/mockup-assets/*` were served with the `web` middleware alone: with `dashboard_auth` ON, a confidential mockup was still open to whoever had its address, on `staging` too. Both routes now run through the same HTTP Basic Auth as `/larapilot`, and answer with `X-Content-Type-Options: nosniff`, `X-Frame-Options: SAMEORIGIN`, and a `frame-ancestors 'self'` policy, as the dashboard does.
- **The file manager leaves the caches of the framework out** — `bootstrap/cache/` and `storage/framework/` are no longer shown under Project, at any depth: a cached configuration (`config.php`) holds every value of `.env` in clear, which the manager had hidden only in `.env` itself. Their addresses answer `404`.
- **A log is redacted in the file manager as on the Logs page** — a `.log` file opened or downloaded through the file manager showed its passwords, tokens, and keys as the application wrote them. It is now passed through the same redaction as `/larapilot/logs`, on screen and in the download, and tagged **Secrets redacted** in the listing.
- **The security headers replace what was there** — the middleware appended `nosniff`, `Referrer-Policy`, and `X-Frame-Options` to a header already set, which gave a browser two values to choose from; it now sets them. Only `Content-Security-Policy` is appended, so a policy of the application stays whole.
- **An orphan asset is looked up by its literal name** — a `tokens.css` or `logo.svg` requested from the wrong folder was found with `glob()` on its unescaped name; `*`, `?`, and `[` are now escaped, and every match is checked to lie inside the mockups folder before it is served.

### Changed

- **Smaller package** — `.gitattributes` leaves `docs/`, `tests/`, the CI workflows, and the tooling files out of the archive Composer installs; nothing of the runtime read them.
- **The connector help says what it means** — `larapilot:install --connector` described `file` as "only in v1"; it says it is the only connector shipped.
- **Pest 5 in the test matrix** — `require-dev` accepts `pestphp/pest` `^5.0` beside 2, 3, and 4, so the PHP 8.4 and 8.5 jobs on Laravel 13 run on Pest 5 and PHPUnit 13; the suite passes on them unchanged. The pipeline checks out with `actions/checkout@v7` and caches with `actions/cache@v6`.

### Fixed

- **A spec reads as it was written** — the spec page ran the header, the `**Blocked by:**` line, and the three lines of the user story into one paragraph. The bodies of a spec, of a task, and of a comment now keep each line, as an issue or a comment does on a forge, and the `#### US-001: Title` line the template opens with is no longer repeated under the title of the page.
- **The status in the body of a spec follows the backlog** — the skills write `**Status:** TODO` in the header of a spec and nothing changed it after: the spec page, the downloaded spec, and a tracker said TODO for a spec in review or done. Every change of status — plan, start, review, changes requested, approval — now writes it in the header too; a status quoted further down the body is left as it is.
- **A shipped release no longer makes the plan late** — shipping a release never touched its milestone, so the milestone kept `on_track` and turned overdue the day after its date: the Plan said **Behind** for a release already out, and the alert counted the work-days of the whole backlog. A milestone that names a shipped release is now done — on the Plan, in `schedule-show`, and in `usage-report --insights` — and an overdue milestone of a release that is not out says when that release is forecast.
- **The last failed job fits its card** — the **Failed jobs** number of the Laravel page broke the class of the job mid-word; it names the class, with the full name on hover.

### Docs

- **Pictures of the dashboard, from a real app** — the site shows the dashboard: the board beside the title, a **Tour** of ten pages with light, dark, and phone, and a picture next to every page the Dashboard chapter describes, and in Usage, Economics, the SBOM, and the upgrades. They were taken on Fernway, a demo app built for the docs with Larapilot itself — a PRD, sixteen stories in five epics, a release shipped and one under way, five weeks of Gitflow history, a database, a log, mail, and a queue made by the app — each page as `/larapilot` serves it. A click opens a picture full size. The README opens on the board and shows six pages; a social card previews the site when its address is shared.
- **Studio, Larapilot for the whole team** — a new **Studio** chapter on the site, in the menu and the top bar, and a section of the README present [Studio](https://studio.web.ap.it/): one Ubuntu server where every person of the team gets a workspace with their own Claude Code and a chat that runs the Larapilot skills of the project, the Board and the preview of the branch beside it. The site shows a conversation from Studio and the command that installs it.
- **The site no longer scrolls sideways on a phone** — a long command in a code block without a frame, and a long path in a sentence, made the page wider than the screen at 390 px and at 1024 px.
- README: **Security** names the **logs** and **Laravel** pages among the pages that answer `404` outside local/development/testing until `dashboard_auth` is `YES`, asks for the sign-in before a shared `staging` host sees the dashboard, notes `TrustProxies` for the per-IP limits, and documents the `.env`-only switches (`LARAPILOT_ENABLED`, `_DASHBOARD_ROUTE`, `_MOCKUPS_ROUTE`, `_API_AUDIT`). **File manager** describes the redacted logs and the folders left out. The site counts the twenty-nine skills where it still said twenty-two.
- Site / package version **v5.0.4**.

## [5.0.3] - 2026-10-02

### Added

- **The statement that creates a table** — the **Structure** tab of a table on `/larapilot/database` closes with **Create statement**: the `CREATE TABLE` that builds it, then its indexes and its keys, in the SQL of the driver, with **Copy SQL**. It is what the dump writes for that table — MySQL's and MariaDB's own `SHOW CREATE TABLE`, the statement SQLite keeps with its indexes and triggers, PostgreSQL rebuilt from its catalogs with its sequences, constraints, and indexes, SQL Server from Laravel's schema builder. A view shows its `CREATE VIEW`.
- **Copy as SQL INSERT** — the panel a row opens in has it beside **Copy as JSON**: the row as one `INSERT` statement of the driver, its columns named and its values written as the dump writes them — bytes as a hex literal, a quote doubled — ready to run on a database with the same table. A column the page hides goes out without its value, as in the dump, and the statement opens with a comment that names it. A row of more than 256 KB is left to the SQL download; a view has no such button.
- **The structure alone, as SQL** — **Other formats**, beside **Download SQL**, opens three more downloads. **SQL, structure only** is the dump with no rows: the tables, their keys and indexes, and the views, with no sequence left at the number the rows had reached — MySQL's `AUTO_INCREMENT=` is taken off the table, SQLite's `sqlite_sequence` and PostgreSQL's `setval` are not written.
- **The database as Laravel migrations** — **Laravel migrations** downloads a `.zip` to unpack in the root of a project: a file in `database/migrations` for each table, written with the Blueprint method that makes each column, its default, its comment, its indexes, and its foreign keys, and the shorthands Laravel has for the columns every table carries — `id()`, `timestamps()`, `softDeletes()`, `rememberToken()`. A table comes after the ones it points at; the foreign keys that close a circle are in a last migration of their own, and the views in one that runs their SQL. A name Laravel would give by itself — an index, a key — is not written. What Blueprint has no word for — a type of one database only, an index on an expression — is written as the nearest thing, with a comment on the line above. The `migrations` table is left out: Laravel makes it itself.
- **The rows as Laravel seeders** — **Laravel seeders** downloads a `.zip` with a class in `database/seeders` for each table that holds rows and `DatabaseDataSeeder`, which calls them in the order of the migrations: `php artisan db:seed --class=DatabaseDataSeeder`, on tables that are there and empty. Bytes are kept through base64 and a carriage return is written out, so the files stay text an editor does not change; on PostgreSQL the next id is set after the rows and the foreign keys are let wait until every table is filled, so two tables that point at each other go in. Passwords and tokens are left out as in the dump, unless **Include passwords and tokens** is ticked on a developer's machine. The archive is written while it downloads, a table at a time from one snapshot, so a large table fills neither the memory nor the disk — by a zip writer of the package, with no temporary file and no need of the `zip` extension.
- **One reading for every driver** — the migrations and the seeders come from what Laravel's schema builder reports, so they are the same from MySQL, MariaDB, PostgreSQL, SQLite, and SQL Server, and what one database wrote runs on another: an integer of SQLite is written as wide as it is, and a column that points at a key as the key is, where the database has no unsigned type. A view and a generated column stay the SQL of the database they came from.

### Changed

- **A log has its address without `.log`** — `/larapilot/logs/laravel.log` is now `/larapilot/logs/laravel`, and a file in a folder `/larapilot/logs/archive/laravel-2026-09-30`. Some web servers refuse an address that ends in `.log`, or look for a file of their own there, and never hand the request to the application: the page of the log answered an error of the server. Every link of the page, the form of the filters, and **Download log** use the new address; the one with the extension leads to it, with what it asked for, wherever the server lets it through. The name of the file on the page and of the download are unchanged.
- **The downloads of the database have no extension in their address** — for the same reason, **Download SQL** is at `/larapilot/database-export/sql`, beside `/migrations` and `/seeders`. `/larapilot/database.sql` still answers.
- **A hidden number in a dump is `0`, not an empty string** — a column the viewer hides that holds a number and cannot be `NULL` was written as `''`, which MySQL in strict mode refuses on the way back in.

### Fixed

- **The mailable of a mail was not named on Laravel 10** — the **Mail** tab of the Laravel page says which mailable built a mail from what Laravel adds to the message, and Laravel 10 does not add it: the column was empty there, and the suite failed on the two Laravel 10 jobs of the pipeline. The recorder now finds the mailable that is sending up the call stack, where the event is fired from.

### Docs

- Site / package version **v5.0.3**. README (**Database**, **Logs**, dashboard pages) and `docs/index.html` (the Database and Logs pages) describe the create statement, **Copy as SQL INSERT**, **Other formats** with its three downloads, and the address of a log.

## [5.0.2] - 2026-10-02

### Added

- **Laravel on the dashboard** — `/larapilot/laravel`, under Logs in the Workspace group, shows how the framework is set up in the application and what it is doing, in five tabs. **Overview** opens with five numbers — scheduled tasks, jobs waiting, failed jobs, mail kept, dumps kept — and two panels. *Drivers*: for the database, the cache, the session, the queue, the mail, the filesystem, broadcasting, logging, and hashing (Scout and Octane when installed), the store, connection, or mailer in use, its driver, and where it points — host and port, bucket, table, prefix; never a password or a key — with a line where a driver keeps nothing (`sync`: a job runs inside the request; `log`: a mail reaches nobody). *Caches*: whether the configuration, the routes, and the events are cached, how many views are compiled, and the application cache — its store, whether it answers, how much it holds for `file` and `database` — each with the artisan command that builds it and the one that empties it; on a developer's machine a cached configuration warns that `.env` is no longer read. **Schedule** lists the tasks as `schedule:list` does — from `routes/console.php`, `withSchedule()`, or the console kernel — with the cron expression, the next run, and the options (no overlap, one server, background, in maintenance, environments); a task that does not run in this environment is greyed. **Queue** counts the jobs that wait, are delayed, or are held by a worker, queue by queue, on the default connection or another one, and lists the first 50 for the `database` and `redis` drivers (on Redis: the queue of the connection, the ones Horizon works, and any other that holds a job); the failed jobs come with the first line of the exception, secrets redacted, and their `queue:retry` command. The page changes nothing: no cache is cleared, no job retried. It follows the file manager's gate — open in `local`, `development`, and `testing`, elsewhere only behind `dashboard_auth`, never in production; `LARAPILOT_LARAVEL_VIEWER=false` removes it.
- **The outgoing mail, kept to be read** — the **Mail** tab lists every mail the application sent, the newest first: subject, recipients, the mailable or notification that built it, the request or command it was sent during. A mail opens on its headers, the names and sizes of its attachments, and the message — the HTML inside a frame that runs no script, where a link opens in a new tab, and the plain text. It listens to what Laravel says it sent (`MessageSent`), so it works with every mailer, `log` and `array` included, and changes nothing of the mail or of where it goes; a mail that cannot be kept is sent all the same.
- **`dump()` and `dd()`, kept to be read** — the **Dumps** tab lists what they printed, the newest first: the value as text, the file and line that dumped it (the Blade template, for a dump in a view, with a link to the file manager), and the request or command it happened in. The recorder stands in front of the dump handler in place and hands every value on, so a dump still shows where it always did; here it stays, also when it came from a job, an API call, or a response nobody saw. While Laravel Herd is watching the dumps it takes them before any handler, and the page says so.
- **Kept on a developer's machine, in `storage/larapilot/`** — the last 100 mails and 100 dumps (`LARAPILOT_LARAVEL_VIEWER_KEEP`), in a folder that ignores itself in git (`LARAPILOT_LARAVEL_VIEWER_PATH` moves it); **Forget them all** empties a list. By default they are kept only in `local` and `development`, and not while the tests of the project run: a mail carries reset links and personal data, a dump whatever the code was holding. `LARAPILOT_LARAVEL_VIEWER_MAIL=true` and `LARAPILOT_LARAVEL_VIEWER_DUMPS=true` keep them wherever the page is served — behind the sign-in on a shared host — and `false` never.
- **The database as a diagram** — **Diagram**, beside **Tables** on `/larapilot/database`, draws the database: a box for each table with its columns, `PK` and `FK` marked and the type beside the name, and a line for each foreign key, from its column to the column it references, with an arrow on that end. A table stands to the right of the tables it points at — the ones everything depends on are on the left — and a foreign key that closes a circle, or a table that points at itself, bends round without moving anything; the tables and views no foreign key touches are in rows below, under **No foreign key**. **Keys only** leaves the keys in each box and counts the rest (`+ 7 columns`). A click on a table keeps it, its lines, and the tables at their other end lit and dims the others; its name opens the table. `−`, `+`, **Fit**, and Ctrl/⌘ with the wheel zoom, a drag moves around, and on a phone the frame scrolls. The places are worked out on the server and the page is plain SVG: no library, nothing fetched from outside, readable without scripts, light and dark. It reads the structure alone — never a row — behind the same gate as the rest of the page, and is drawn for up to 300 tables and views.
- **The diagram as a PDF** — **Download PDF**, in the bar of the diagram, saves it as it is shown — all columns or keys only — as `/larapilot/database-diagram.pdf`: one page as large as the drawing, in vectors, so it stays sharp at any zoom and prints on whatever paper it is scaled to, with the database, the driver, the number of tables, views, and foreign keys, and the day on top. The file is written by Larapilot itself — a page, a compressed stream of drawing operators, and the two Courier fonts every PDF reader has — so no PDF library comes with the package; a name with letters outside Western European shows a `?` for each of them. A page is kept within the 200 inches a PDF allows, the drawing made smaller to fit.
- **The migrations that ran, and the ones still to run** — **Migrations**, the third view of `/larapilot/database`, tells what `php artisan migrate:status` tells: the migration files of the application and of its packages against the `migrations` table of the connection. The pending ones come first, on a tinted line, then the ones that ran with their batch, the newest first — each with what it does (`Create orders table`), its full name, the day it was written, and the package it comes from. A migration that ran from a file that is no longer there is marked **Ran · file gone**. The top of the list counts them and names the command and the batch it would be (`php artisan migrate` runs the 2 still to run, as batch 6); before the first `migrate` it says the table is not there yet and every file is pending. The view is offered on a database with no table yet, where the diagram is not. A field narrows the list by name, state, or package. It only reads: nothing is migrated from the dashboard.
- **Estimate vs build, on Usage** — `/larapilot/usage` now opens with what the delivered specs took. One row for each spec that is `DONE`, the newest first: the hours it was **estimated** at, the time it took to **build** with a bar that draws it against the estimate, how many times the estimate holds the build (`28×`), the wait **in review**, and the **tokens** the ledger holds for it. A spec review sent back says `sent back ×1`; one that left `IN PROGRESS` without reaching review says `started over ×1`; one with no plan says its estimate is the story points. Above the table, the same for the project: estimated hours, build time, the ratio, and the tokens with how many specs they cover. The ratio of the project is given from three specs with a build time. The times are read from the backlog: `spec-start`, `spec-review`, and `spec-approve` already write the moment of every step in `status_history`, so nothing is logged for them, they cost no tokens, and they are there with Lucille off and for the specs delivered before this version. The page says what they are: build is the time a spec was `IN PROGRESS`, pauses included; in review is a wait, not the hours someone spent reviewing; the estimate is the agent's own, before the PM/QA buffer. The same figures are a section of `usage/report.md` (the report of the whole ledger, not a filtered one), `insights.actuals` in `larapilot:usage-report --insights` — the totals and the 20 newest specs, or the one of `--spec=` — and `build` in `GET /larapilot/api/metrics`.
- **What the delivered work took, on Economics** — under *Where the hours come from*, one line: the delivered specs with a build time, the hours this quote counts for them, and the time the agent took to build them. It is written in the eight languages of the page and in the internal report (`economics-show --format=md`), and it never enters the client quote. The snapshot carries it as `effort.built`.

### Changed

- **Lucille names the spec** — `--spec=` on `usage-log` was an option "for Gantt realism"; the runtime now asks for it whenever a session worked one spec — a plan, an implementation, a review, a fix — because the tokens of a session that names no spec are set beside no build time. `/larapilot-autopilot` passes it when a batch was one spec. `/larapilot-usage` answers *how long against the estimates* from `insights.actuals`, and is told to say what the figures are and never to call them time or money saved.
- **One rule for the estimate of a spec** — the hours of the plan, then the story points at the hours of the effort setting or at the rate the plans imply, then three points for a spec with neither — lived inside Economics. It is now `Support\EffortEstimate`, read by Economics and by Usage, so the hours a spec is priced at and the hours it is compared at are the same number. Nothing changes in a quote.

### Docs

- Site / package version **v5.0.2**. README (**Laravel**, dashboard pages) and `docs/index.html` (the Laravel page) describe the Laravel page, its five tabs, and where the mail and the dumps are kept. The **Database** sections of both describe the diagram and the migrations. The Usage sections of both describe **Estimate vs build**, and the Economics list of the README the line on the delivered work.

## [5.0.1] - 2026-10-02

### Added

- **Logs on the dashboard** — `/larapilot/logs`, under Database in the Workspace group, reads what the application wrote to `storage/logs`: every `.log` file, the one Laravel writes to now opened first — or the newest, when it writes to none of them. A log is read as **entries**, not lines: an entry is what Laravel wrote between one `[date] env.LEVEL:` and the next, its stack trace included, and the newest comes first. An exception shows its class, the exception that caused it, and **where it was thrown** as a file of the project — a path of the server (`/var/www/html/app/…`) is read as the file it is in the checkout, and opens in the file manager. A stack opens on the frames of the application, the ones of the framework and the packages one click away; a context that is JSON is shown indented. The list is filtered by level — a level and every one more severe, with the count of each level above the list — by period (the last hour, day, week, month), and by words: every word, in any case, quotes for a phrase, the matches marked; a class name is found with its backslashes as the page shows them or as the log doubles them. It only reads. The same gate as the file manager and the database: open in `local`, `development`, and `testing`, elsewhere only with `dashboard_auth` = `YES`, never in production. Only the `.log` files of the folder are opened, three folders deep, by the name the list gives them, and a symlink is never followed. `LARAPILOT_LOG_VIEWER_PATH` reads another folder, absolute or from the root of the project; `LARAPILOT_LOG_VIEWER=false` removes the page.
- **Repeats counted** — the second view of the page turns the list into one row for each thing logged, with how many times and since when, the most repeated first: the same message with its numbers, ids, and quoted values taken out, or the same exception thrown from the same file and line. Three hundred lines of one failing job are one row with `×300`; **Every time it was logged** goes back to its entries. A log where nothing repeats is counted up to 10,000 different things, so the view stays within the memory of a request.
- **A log of any size** — a file is read from its end backwards, a piece at a time, so the newest entries of a log of gigabytes come without reading the rest. One request reads 32 MB (`LARAPILOT_LOG_VIEWER_SCAN_MB`) and shows 50 entries (`LARAPILOT_LOG_VIEWER_PER_PAGE`); **Older** continues from the byte the page stopped at, so a page is the same however much is written after it, and **Keep reading older** continues a search the 32 MB did not answer. Of an entry longer than 16 KB the start is shown, with its real size. A file that is not in Laravel's format — the output of a queue worker — is read a line at a time.
- **Download log, with the secrets redacted** — passwords, tokens, keys, cookies, and `Authorization` headers are `[REDACTED]` on screen, and a search looks in what is shown, so it never finds one. **Download log** writes the file redacted the same way, while it downloads; a line longer than 1 MB is cut at that size, since a secret across two pieces would be read by neither. **Secrets as written** gives the file as it is, and is offered only in `local`, `development`, and `testing`: on a shared host they do not leave the server, sign-in or not.
- **`larapilot:logs` — the logs for the skills** — the same reader as a command, answering what an agent needs and no more: when, the level, the message, the class of the exception, **where** it was thrown, the exception that caused it, and up to five frames of the application — not the sixty of the framework under them. `--group` counts the repeats, `--level=warning` returns that level and every one more severe, `--search="…"`, `--since=7d` (or `30m`, `1h`, a date), `--limit=` (20, at most 100), `--files` lists the logs and `--file=` reads another. The answer opens with what the file holds — the count of each level and the period — and is an empty list, not an error, when nothing was logged. Secrets are always redacted. Allowed through the MCP `RunArtisanTool`; `LARAPILOT_DIAGNOSTICS_ENABLED=false` turns it off with the diagnostics.
- **Download the epics from the board** — **Download epics (.md)**, beside **Download status (.md)**, saves `/larapilot/epics.md`: the backlog as an outline. The project is the title; each epic is a `##` heading with the story points of its stories, each user story a `####` heading with its own, and the tasks of a planned story a list under it — a task is estimated in hours, so it carries those (`TASK-01 — Create model (2.5 h)`), and nothing when it has no estimate. Epics and stories come in the order of their codes, and the stories with no epic close the file under their own heading. The filters of the board apply as they do to the status: the file holds the stories on screen, says which filter produced it, and an epic counts the points of the stories that are left.

### Changed

- **`/larapilot-bug` reads the logs every time** — until now it looked at a log only when the report said *production*, *stack trace*, or *check the logs*, and then at the last hundred raw lines. It now starts every intake, whatever the report says and before the first question, with `larapilot:logs --group --level=warning --since=7d` and a search for a word of the report, and widens the period when nothing comes back. What matches — class, place, how many times, the last time, and the environment that wrote it — goes into the intake entry (`Logs:`) and the fix spec (`Logged:`), and the file at that place is opened before the reproduction questions. Nothing logged is written down as a finding, and never stops the triage: the logs are the ones of the machine the skill runs on. `larapilot:diagnostics --no-logs` stays for the health of the runtime.
- **`/larapilot-error` looks for the exception in the logs** — for every group it hands to triage, after the code at `where` is read, it runs `larapilot:logs --group --search=` on the class: a match adds `logged: {where} ×{count}` to the handoff block.
- **A protected dashboard with no user says what to do** — with `dashboard_auth` ON and no user in `.larapilot/auth.yaml`, every page of `/larapilot` answered a bare `500`. That is the state of a fresh clone and of a first deploy, since the file is git-ignored. The dashboard still stays closed, now on a notice: the area is protected by the `dashboard_auth` setting, `php artisan larapilot:dashboard-user add <username>` creates the first user, and `larapilot:settings-set --dashboard-auth=NO` turns the sign-in off. The status is **`503`**, no longer `500`: nothing failed, a step is missing. A client that asks for JSON gets the same words as a `message`.
- **A protected API with no token says what to do** — with `api_auth` ON and no `LARAPILOT_API_TOKEN` on the server the API answered `503`, and a client that had not asked for JSON — `curl`, a browser — got the framework's *Service Unavailable* page with no reason on it. The status is the same; the answer is now a JSON `message` that names the setting, tells to add `LARAPILOT_API_TOKEN` to `.env` and how to send it, and gives the command that lifts the requirement. A browser that opens the API docs gets that explanation as a page, with a link back to the dashboard.
- **About opens the Workspace group** — the About page was the last link of the sidebar, under Reference; it is now the first of Workspace, above Settings. Reference keeps API and Docs.

### Fixed

- **A secret written as JSON was not redacted** — the redaction of the diagnostics looked for `password=…` and `password: …`, so a context array, which Laravel writes as `{"password":"…"}`, went through as it was. A value under a key that names a password, a token, a secret, an API key, a cookie, or an authorization is now `[REDACTED]`, in the log tail of `larapilot:diagnostics`, in the API, and in the MCP tool as well as on the new page — whatever the value is: a string, the list a header comes as (`"cookie":["…"]`), an object, a number, and the JSON of a request body logged as text (`\"password\":\"…\"`). A number that is a quantity (`prompt_tokens`, `token_ttl`) is left.
- **A line the redaction could not check was shown as written** — a pattern that gave up on a very long line left it as it was, secrets included. The line is now replaced whole by `[REDACTED: this line could not be checked for secrets]`.
- **A call was redacted as if it were a password** — `Illuminate\Validation\Rules\Password::min()` in a stack frame came out as `Password:[REDACTED]`: the `::` of a static call read as the `:` of an assignment. Code is left as it is.

### Docs

- Site / package version **v5.0.1**. README (**Logs**, **Diagnostics and logs**, dashboard pages, CLI and MCP), `docs/index.html` (the Logs page, **Diagnostics and logs**, the bug example, the skill card, CLI and MCP references), the docs page of the dashboard, and the support runtime describe the Logs page, `larapilot:logs`, and the logs read at every bug intake. README and `docs/index.html` (the Board page) describe **Download epics (.md)**.

## [5.0.0] - 2026-10-02

### Breaking

- **Upgrading from 4.x raises the constraint** — a project installed with version 4 holds `^4.x` in `composer.json`, and `composer update` stays on 4. Run `composer require andreapollastri/larapilot:^5.0 --dev --with-all-dependencies`, then `php artisan larapilot:update` and `php artisan larapilot:doctor`. Nothing in `.larapilot/` is migrated: PRD, backlog, plans, decisions, and settings are read as they are.
- **`spec-list` answers without the bodies** — each item is code, title, status, priority, points, epic, and `cites`, the PRD ids the spec names; the summary gains `by_status` and loses `titles`, which the items carry. It was every field of every spec, bodies and status history included — on a backlog of forty stories, some fifteen thousand tokens at the start of nearly every skill, and an output editors cut. `--full` answers as before. `spec-add` and `spec-delete` answer with the same lean summary, and the MCP `BacklogListTool` follows.
- **Skills load their rules through `larapilot:context`, and the runtime packs are split by who reads them** — a skill no longer walks `.larapilot/shared-runtime.md`: it runs one command and reads the files it lists, from `.larapilot/cache/runtime/`. The packs behind them were re-split: delivery is build rules · Git, documentation, and the review gate · design-time choices · platform and tooling · ecosystem and i18n; ops has one part for each audience (`runtime-ops-1.md` to `-6.md`); discovery keeps the scope lenses, the inputs, and business and operations (`runtime-discovery-8.md`) apart; UX gains `runtime-ux-3.md` (SEO, copy, marketing). The first-change catch-up of the developer docs is `runtime-dev-docs-catchup.md`, read by a project that owes it; the contract of the autopilot worker is `runtime-spec-worker.md`. Sections moved whole and no rule was rewritten, but a custom skill that names a part by its number finds other headings there: cite the heading, or start the skill with `larapilot:context {name} --with=…`. The pack indexes map each heading to its part, for people and for a session that cannot run the command.
- **`larapilot:vps-provision` is removed** — with the `provision.sh` it generated, the operator guide (`resources/larapilot/vps/`), the *Self-hosted VPS* section of the docs, and the *Team on one server* and *SSH, VS Code & tmux* examples. A script or CI step that calls it fails with *command not found*: drop the call. A server already set up with the script is not touched by the upgrade — the `prj-ai`, `prj-work`, `prj-token` and `prj-pr` tools it installed never called the package — but nothing maintains them any more. Deploy those projects with the platform their PRD records (Forge, Ploi, Cipi, Laravel Cloud, …) through `/larapilot-ship`. The *Server management* answer of inception (*Self-managed VPS*) and the ship runbook *Custom / VPS* are about where the product runs and stay.

### Added

- **Database on the dashboard** — `/larapilot/database`, under the File manager, shows the application's own database: the connection named by `DB_CONNECTION` in `.env`, read through Laravel's schema and query builders, so one page serves MySQL, MariaDB, PostgreSQL, SQLite, and SQL Server on every supported Laravel version. The list gives every table and view with its size where the driver reports one, and the driver, database, and host — never the password. A table opens on its rows, 50 to a page by primary key, with a click on a column to sort, a search in the text columns that ignores case, and a foreign key value that links to the row it points at; a click on a row shows it whole, JSON indented, with **Copy as JSON**. **Structure** lists the columns, indexes, and foreign keys. On MySQL/MariaDB only the database in `.env` is listed, on PostgreSQL every schema is (`schema.table` outside `public`), a connection prefix is left out of the names, a binary value is shown as hex with its size. It never writes. **A column named like a password, a token, or a secret is shown as asterisks and is never searched, sorted, or filtered on**, so its value cannot be guessed a query at a time — `database_viewer.masked_columns` adds patterns. The page follows the file manager's gate: open in `local`, `development`, and `testing`, elsewhere only behind `dashboard_auth`, never in production. `LARAPILOT_DATABASE_VIEWER_CONNECTION` reads another connection, `LARAPILOT_DATABASE_VIEWER_PER_PAGE` sets the page size, `LARAPILOT_DATABASE_VIEWER=false` removes the page. When the database cannot be read, the page says why.
- **Download the database as SQL** — **Download SQL** on the Database page writes the whole database as one `.sql` file: structure, every row, and what comes after them, in the dialect of the driver it came from, so the file goes back into the same kind of database (`mysql`, `psql -f`, `sqlite3`, `sqlcmd`). MySQL, MariaDB, and SQLite give their own `CREATE` statements — generated columns, `AUTO_INCREMENT`, triggers on SQLite, and the next `AUTOINCREMENT` number come along, a view loses only its `DEFINER`; PostgreSQL is rebuilt from its catalogs the way `pg_dump` does it, every name with its schema: schemas, enum types, serial and identity columns with their next value, generated columns, then the rows, then primary keys, unique and check constraints, indexes, foreign keys, and views; SQL Server and other drivers are rebuilt from Laravel's schema builder. Each table and view is dropped first if it exists. The file is written while it downloads, a thousand rows at a time, from one read-only snapshot, so a large database neither fills the memory nor comes out half-updated; it opens with the driver, the database, the date, and what was left out, and ends with `-- Dump complete.` — or with the error that stopped it. **Passwords, tokens, and secrets are left out by default** — the columns the page hides are written as `NULL`, or as an empty string where `NULL` is not allowed, and the head of the file lists them; **Include passwords and tokens** puts them in, and is offered only in `local`, `development`, and `testing`: on a shared host they never leave the server, sign-in or not. `/larapilot/database.sql`.
- **`larapilot:context {skill}` — one call opens a skill** — it answers the settings, the paths the skill uses, what the PRD says about the project (`data.project`: kind, origin, delivery target, business model, budget sensitivity, topology, panel, local dev, deploy platform, whether a PRD exists, the specs by status), and under `data.runtime` the files to read — `read`, `loaded`, `on_demand` — with their size in tokens. It takes the place of the index walk (read `shared-runtime.md`, work out the rows, read every part of each pack) and of the `config-show` call that followed it. Every packaged skill starts with it. `larapilot:context my-skill --with=delivery-1,dev-docs` gives a custom skill the core and the packs it names.
- **A session cache** — the call returns a token, `data.session`. Passed back with `--session=`, the next call of the same conversation lists under `read` only the files that conversation was not given yet, or that changed, and names the others under `loaded`. A chain in one conversation — triage → bug → plan → implement → review — reads each runtime file once: about 31k tokens of skills and runtime where it was about 173k; `/larapilot-review` after an implement run reads no runtime at all. After a compaction, `--fresh` reads everything again: a summary keeps the token and loses the rules. Sessions are kept in `.larapilot/cache/sessions/` for two days.
- **The runtime is compiled for the settings of the project** — a pack marks what depends on a setting between `<!-- when: git_mode=GITFLOW -->` and `<!-- end -->`, and `larapilot:context` leaves in `.larapilot/cache/runtime/` the files with only the blocks that hold: one row of each matrix instead of three, no section for a toggle that is off, the TASK-00 template of the Git mode in use, the browser test tasks only under `BEST`. An agent cannot apply the rule of a value it never reads. The folder ignores itself in git and is rebuilt when a setting or the package changes; a setting changed during a conversation brings back, on the next call, the files it touched.
- **Packs read when the moment comes** — `data.runtime.on_demand` names a file with what calls for it (*the spec has UI*, *the task touches CI/CD*, *step 12*). Plan and implement no longer read the whole delivery pack up front, and inception reads the parts of discovery as its steps arrive. `effort: MAX` reads the heavy delivery parts up front for plan; under `ECO` an autopilot is given what plan and implement read, since it runs them inline.
- **`larapilot:prd-show` — the PRD by the piece** — with no option, the outline: the sections with their size, and every `FR-`, `J-`, `NFR-`, and `Q-` with its title and MoSCoW. `--ids=FR-004,J-001,NFR-002` returns those blocks; `--section="Technical Architecture"` returns that section, asked in English or in the language of the PRD. A request larger than one answer carries whole is refused, never cut. Plan, implement, review, bug, feature, triage, design, and ship read the slice they need; the whole PRD is read by the skills that write it. Allowed through the MCP `RunArtisanTool`.
- **A budget for what a skill loads** — a test holds the runtime each skill reads at activation under a ceiling in tokens, and the manifest, the skills, and the packs in step: a pack that grows, a skill that names a file it is not given, or a new skill with no entry fails the suite.
- **`/larapilot-schedule` — re-plan a project that is already planned** — Lucille puts the order and the dates of a project back in line with its delivery forecast. She reads the queue of the open specs and what the forecast could not read in its inputs, then settles each date the forecast misses with the user — move it, reorder, defer scope, or flag it — and proposes the dates that are missing from the forecast plus a buffer. Every change is forecast with a **dry run** and shown before → after; nothing is written before the user says *Apply*. It writes no spec, no plan, and no PRD edit, and hands those to their skills. Run it once on a project planned before this version, when every spec started on the first day and no deadline was measured against the order of delivery.
- **`larapilot:schedule-show` — the forecast, short enough to reason on** — `queue`: the open specs in delivery order, each with its dates, its hours, whether they come from a plan or from the points, and its blockers; `epics`, `deadlines`, and `releases` against the forecast, with the days each one slips; `alerts`; and `findings`, what the forecast read as a default: a blocker that is not in the backlog, specs that wait for each other, a spec with no `**Blocked by:**` line, no priority, or no points, an epic whose specs carry more than one deadline, open tasks with no `estimate_hours` or with a dependency the plan does not have, parallel tasks that share one assignee, an epic with no deadline, a milestone that says `on_track` and is not. `--only=alerts,findings` keeps the parts named.
- **`larapilot:schedule-apply --file=` — the re-plan in one batch** — the priority, the points, and the blockers of a spec; the hours, the assignee, and the dependencies of a task; the deadline of an epic; milestones moved, added, or removed; a note in the schedule. A spec changes in its field and in the line of its body that says it, and keeps the rest of the body and its status; a plan keeps the status of its spec. **`--dry-run`** answers the forecast the re-plan would give and writes nothing. One wrong row — an unknown code, a ring of blockers, a date that is not one — and nothing is written: the error names the row. Until now a priority or a blocker changed only by sending the whole spec again through `spec-add`, and a milestone could be neither moved nor removed.
- **`larapilot:update` realigns the forecast of a project that is already planned** — the upgrade puts right what takes no decision: a milestone with no id gets one, a date that YAML read as a timestamp is written as a plain day, a milestone that carries the version of one release in its label is tied to that release, and the deadline of an epic is written on the specs of that epic that lack it. It then says in one line where the open specs end and what the forecast misses — *2 date(s) do not hold and 3 finding(s) need a decision* — which is for `/larapilot-schedule`: no priority, blocker, estimate, or date is changed by the update. `php artisan larapilot:schedule-apply --repair` runs the same repairs by hand, and `--dry-run` lists them. A backlog or a schedule that cannot be read never stops the update.
- **A milestone for one release** — `larapilot:schedule-set --release=0.2.0`, or `release` on a deadline of the re-plan: the milestone is measured against the last spec of that release, and the alert says *Release 0.2.0 is forecast for …*. A milestone that names no release is measured against the last spec of the backlog, as before — which made every milestone before the end of a project slip by definition.
- **The frontend companion understands monorepos** — `frontend-scan` tells an Nx workspace, an Angular CLI workspace, pnpm / yarn / npm / bun workspaces (with Turborepo or Lerna), Rush, and a single app apart, with the package manager of the lockfile and the Node version. Each project comes with its type, tags, targets, stack and **installed** version, and the projects it depends on. In Nx the graph is the one the workspace's own `nx graph` computes — plugin-inferred targets included — kept in `.larapilot/cache/frontend/` until a manifest or the commit moves; without Nx installed it is read from `project.json`, `package.json`, `tsconfig` path aliases and the imports, and the targets the known Nx plugins infer from config files. Nothing is downloaded or installed (`--no-cli` reads the files only, `--fresh` rebuilds the graph, `--full` lists every project).
- **Target projects and write scope** — `frontend-set --project=portal --project=admin` names the projects of this product in a monorepo shared with others, checked against the workspace (a package name or a folder works too; `--skip-check` keeps a project only an Nx plugin infers; `--clear-projects` forgets them). A monorepo with no target makes the scan answer `needs_project`, with the applications as `candidates` and the ones whose name matches the product as `suggested`: the skills ask the user and never pick. `write_scope` splits the libraries the targets reach into **owned** (no other application uses them, or they carry a `scope:` tag of a target) and **shared** (with the applications that also depend on them): a shared library changes only when a task names it.
- **The frontend team's agent rules are read and followed** — the editor loads the rules of the workspace it opened, the Laravel one, so the rules of the frontend repository were never seen. The scan now collects them in every format: `AGENTS.md` and `AGENT.md` at any depth, `CLAUDE.md` with its `@imports`, `GEMINI.md`, `.cursorrules` and `.cursor/rules/*.mdc` (`alwaysApply`, `globs`, `description` — unquoted globs included), `copilot-instructions.md` and `*.instructions.md` (`applyTo`), Windsurf (`trigger`), Cline, Junie, Kiro (`inclusion`, `fileMatchPattern`), Amazon Q, Roo, JetBrains AI — each with the folder it governs and how it applies, deduplicated when `CLAUDE.md` is a symlink or a copy of `AGENTS.md`, and the guides they link to. **`larapilot:frontend-rules --file=…`** answers which rules govern the files a task is about to write. Implement reads them before the first frontend edit and before each task; on code, they win.
- **What the code already does, measured** — for each target project: standalone or NgModule components, `@if` or `*ngIf`, signal inputs or decorators, `inject()` or constructors, OnPush, zoneless, selector prefix, generator defaults; `<script setup>` or the Options API and the Pinia store style; Svelte runes or `export let`; App Router files and `'use client'`; test naming, style files, file names; the UI kit, state, data, forms, i18n, and test libraries. Recent files of each kind — by git history — are the exemplars new code is modeled on.
- **The workspace's own commands** — `nx run portal:test`, `nx affected -t lint test build --base=origin/main`, `nx format:check`, `ng test my-app --watch=false`, `turbo run test --filter=web`, `pnpm --filter @acme/shop run test`, `yarn workspace`, `npm --workspace`, `lerna run --scope`, `rushx` — non-interactive, with the package manager the lockfile names. Generators: the team's own (`generators.json` in the workspace) before the plugins'.
- **API client** — orval, openapi-generator, ng-openapi-gen, hey-api, openapi-typescript, kubb, RTK Query codegen, and others, with their input, their output, and the script or Nx target that regenerates them; hand-written `HttpClient`, axios, `fetch`, `$fetch` calls counted otherwise. Plan regenerates a generated client after the API task; nobody edits it.
- **Stack playbooks** — `runtime-frontend-angular.md`, `-react.md` (Next.js, React Router, React Native), `-vue.md` (Nuxt), `-svelte.md` (SvelteKit): what each major version adds and the defaults for components, state, data, forms, routing, Laravel auth, accessibility, and tests. They fill only what the repository's rules and its code leave open; the scan lists the ones its targets need, and `larapilot:context` serves them on demand.
- **`runtime-frontend.md` — Frontend Companion** — the protocol plan, implement, review, and the companion read once a frontend repository is linked: the scan, the house rules and their precedence, writing the way the code is written, write scope, API contract, verification, Git with hooks on, handoff, review.
- **Handoff to the frontend team** — `frontend-set --mode=handoff` when that team builds in its own repository. Plan still writes the frontend tasks; implement runs the backend ones and **`larapilot:frontend-brief {code}`** writes `.larapilot/docs/frontend-briefs/{code}.md` (`paths.frontend_briefs`): how to work it, where it goes and the commands, the story, the frontend tasks with what they wait for, the operations of the product OpenAPI they call, the mockups, the backend tasks. It is read in a session opened in the frontend repository, where its rules load by themselves. `--task=` limits it, `--stdout` returns it.
- **`task-done` finds a frontend task's commit in the frontend repository** — a `repo: frontend` task is looked up there by `{code} TASK-NN` in the subject, so the plan links it like any other.
- **An app kept in its own repository and built inside a shared monorepo** — a repository that holds a `project.json` and no `nx.json`, or whose `tsconfig` / `$schema` points above its root, is one project of a workspace kept elsewhere. Cloned inside that workspace, the scan finds it among the parent folders; checked out elsewhere, **`frontend-set --workspace=/absolute/path`** links it (`LARAPILOT_FRONTEND_WORKSPACE_PATH` in `.env`; `--clear-workspace`). The scan then answers `root` (the workspace: every path is relative to it) and `run_in` (where commands run), the project as the workspace knows it — its version comes from the workspace's packages — and the project's own `git_root`, where its commits go and `task-done` looks for them. `nx affected` is left out for such a project, since the workspace's git cannot see its changes. Out of reach, `run_in` is `null`, the workspace kind is `nx-project`, and a warning says where the project expects to sit. `frontend-rules --file=` takes paths from the repository or the workspace.
- **The agent rules of the monorepo around an app** — an app that is a workspace of its own (an Angular CLI app, say) cloned inside a monorepo reads the rules of the folders on its way up — `AGENTS.md`, Cursor and Copilot rules, … — under `rules.inherited`, as an editor opened on the monorepo would; the rules of the sibling apps stay out.
- **Checks that run** — Karma runs headless (`--browsers=`, the launcher the karma config defines, else `ChromeHeadless`) with `--watch=false`. A target that cannot run is left out of the commands and named under `unavailable`: a builder the installed version no longer ships (the TSLint builder since Angular CLI 13, Protractor since 19 — read from the package's own builder catalog once installed) or a runner the project does not depend on. `tests` says how many spec files a project has and whether its generators skip them; a project with none is a question for the user, recorded with `decision-log`, and specs with no test target to run them are named.
- **Commits in the team's style** — `git.commits` reads the history: Conventional Commits or not, types, scopes, sample subjects (and their language), scopes declared for the editor, commitlint, and hooks; `pattern` is the shape a task's commit takes, with `{code} TASK-NN` in it. The external-frontend task template and the brief use it.
- **Vendored packages** — built packages copied into an owned project (`bundles/`, `fesm2015/`, …) are listed under `write_scope.vendored` and never edited.
- `frontend-rules` and `frontend-scan` (`--path`, `--project`, `--full`, `--no-cli`, `--fresh`) are allowed through the MCP `RunArtisanTool`.
- **Workflow hooks (`hooks`, OFF by default)** — the project attaches its own commands and skills to the moments of the loop in `.larapilot/hooks.yaml` (`paths.hooks`, committed). Ten events: `prd.written`, `spec.added`, `spec.planned`, `spec.started`, `task.done`, `spec.review`, `spec.approved`, `spec.changes_requested`, `release.shipped`, and `ship` around the gate of `/larapilot-ship`. A **`before`** hook runs after the command's own checks and before anything is written: one that fails — an exit code other than 0, or past its timeout — refuses the transition with `E_PRECONDITION` and `details.hooks`, and nothing is written; `blocking: false` makes it a warning. An **`after`** hook runs once the state is written; a failure is reported under `data.hooks.after.warnings` and the transition stands. Turn it on with `settings-set --hooks=YES`; `/larapilot-settings` asks about it, and `/larapilot/settings` lists the hooks of the project.
- **`run:` hooks run inside the command** — Larapilot runs the shell command from the project root, with the event in `LARAPILOT_HOOK_EVENT`, `_PHASE`, `_SPEC`, `_SPEC_TITLE`, `_TASK`, `_STATUS_FROM`, `_STATUS_TO`, `_COMMIT`, `_RELEASE`, `_PROJECT_ROOT`, and as a `hook_event` JSON envelope on stdin. The answer carries the last 40 lines of the output and `log`, the whole of it, under `.larapilot/cache/hooks/`. A gate written as a hook cannot be skipped by an agent that forgot an instruction: the test suite before `task.done`, Larastan before `spec.review`, a staging deploy after `spec.approved`, a production deploy after a GO.
- **`skill:` hooks put your skills on the loop** — a custom skill, or any skill the agent has, run by the agent at that moment. Before a transition the command refuses until the agent reports the skill run with `--skill-hooks-done=name`, an option every command that fires an event now takes; after one, the answer lists it under `data.hooks.after.skills` with the instruction to run it now. `/larapilot-custom-skill` offers to hook the skill it writes.
- **`larapilot:hook-list`** lists the hooks and checks the file — unknown event, phase, or key; a hook with neither or both of `run` and `skill`; a timeout out of range; a skill the project does not have — and exits 2 on an error, like the validators. Allowed through the MCP `RunArtisanTool`, with `--event`. **`larapilot:hook-run {event}`** fires one event without changing any state (`--phase=`, `--spec=`, `--task=`, `--release=`), and `--dry-run` lists what would run with the environment it would get; `/larapilot-ship` fires `ship` with it.
- **Hooks are a closed gate, and the user's** — install and update write `hooks.yaml` once, with every event listed and every example commented out. While hooks are on, a file with errors refuses every transition, and `doctor` reports `checks.hooks`. `LARAPILOT_HOOKS_ENABLED=false` runs none on one machine; `LARAPILOT_HOOKS_TIMEOUT` sets the default timeout (300 s, at most 3600 per hook). Hooks run from Artisan only, never from the dashboard, the API, or MCP. `--force` on `spec-review` and `spec-approve` never skips one. **`runtime-hooks.md`** tells the skills that move a spec, write the PRD, or ship what a refusal means, and that an agent never edits a hook or turns hooks off to get past one unless the user asks.

- **`/larapilot-laravel-upgrade` — Laravel to the version you name** — Andrew runs `larapilot:upgrade-check --laravel=N` and the Composer dry run, shows the criticalities (`blocker`, `high`, `medium`, `low`, `info`), and changes nothing until you choose **upgrade now**, **add it to the backlog** (one technical story, ready for `/larapilot-plan`), or **stop at the report**. Upgrading now runs on its own branch after a baseline of the suite: PHP first when the target needs it, then one major at a time — the Composer change, the upgrade guide of that version read through Boost `Search Docs`, the package playbooks (Filament's upgrade script, `livewire:upgrade`, Inertia server and client adapter together, Nova's guide, the `UPGRADE.md` of first-party and Spatie packages), Rector when the project has it, the gates (`about`, `route:list`, `config:cache`, tests, Pint, Larastan, the build), and one commit per step. It ends with an upgrade report in `.larapilot/docs/upgrades/` with the deploy runbook and the rollback.
- **`/larapilot-php-upgrade`** — the suite on the target PHP first (Herd, Sail, Docker, or CI), then the packages that exclude it, the code it deprecates (Rector's PHP set, PHPStan on the target), every file that pins PHP, `config.platform.php`, and the runbook for Forge, Cloud, Vapor, or a VPS — the CLI PHP of cron and workers and the extensions included.
- **`/larapilot-db-upgrade`** — MySQL 5.7 → 8.0 → 8.4, MySQL → MariaDB or PostgreSQL, a PostgreSQL major, SQLite → a server. Mike makes raw SQL, migrations, and configuration portable to the target, proves it on a local rehearsal against a scratch database with the suite on the target engine, and writes the data move (pgloader with sequences reset, counts to compare) and the cutover with its rollback. It never connects to a production or shared database.
- **`larapilot:upgrade-check`** — `--laravel=13`, `--php=8.4`, `--db=pgsql:17`, together or alone. It reads `composer.lock` and asks Packagist (the public metadata Composer reads, cached for a day) which release of each direct dependency supports the target Laravel on the PHP that Laravel needs, following `self.version` into the packages of the same vendor — Filament is measured by `filament/support`. Each package gets a verdict: `ok`, `update`, `bump`, `blocker`, `abandoned`, `private`. For PHP: every installed package whose PHP requirement excludes the target, with what requires it; the PHP the project is on (`config.platform.php`, else the floor of `require.php`, else the running one; `--php-from=` otherwise); deprecated code by pattern; extensions that left core in 8.4. For the database: raw SQL, column types, server options, and reserved words that the target does not accept, with file and line, and the checklist no scan can see. Pins everywhere: Dockerfile and compose images, CI matrices, `vapor.yml`, `.php-version`, `.nvmrc`, `phpstan.neon`, `rector.php`. `--report` writes the readiness report; `--offline` reads the lock only; `--gate` exits 1 when blocked. The answer names the `--dry-run` that asks Composer, which has the last word.
- **`larapilot:stack`** — what the project runs on: Laravel, PHP (running, required, platform, extensions, limits), the database server (a short-lived probe with a three-second timeout; MariaDB told apart from MySQL), connections, drivers, the packages that shape an upgrade, the frontend (package manager, Node, stack, companion), git, CI, deploy, and the pins — each version with where it stands in its upstream support window (Laravel, PHP, MySQL, MariaDB, PostgreSQL, Node), and alerts for what is past or near its end.
- **About — `/larapilot/about`** — the same facts on a page: Laravel, PHP, the database, and Node as cards with their support window drawn as a bar (bug fixes, security fixes, today), the project, runtime and extensions, database, drivers, the packages that shape an upgrade, frontend, tooling, every file that pins a version, and the command that checks the next upgrade.
- **`/larapilot-vendor-check` — vulnerable dependencies** — Lars checks every package of the SBOM against OSV.dev, shows the vulnerable ones grouped by package with the version that fixes all their advisories, and Sophia has you decide package by package: **update now** (its fix command on a branch, the suite and the build, one commit; a package of the frontend companion in its own repository, by its rules), **backlog** (to `/larapilot-triage` with a *Vendor advisory* block), or **waive** with a reason. It never waives on its own.
- **`larapilot:sbom`** — the software bill of materials from the lockfiles: `composer.lock`, the JavaScript lockfile of the repository (npm v1–v3, pnpm v5–v9, Yarn classic and Berry, `bun.lock`), and the frontend companion's — its own, or the workspace's in a monorepo. Each package with its version, direct or transitive, production or development, license and its kind (permissive, weak or strong copyleft), package URL, abandoned or not. `--write=md|cyclonedx|both` saves `sbom.md` and `sbom.cdx.json` (CycloneDX 1.5, with the vulnerabilities and their decisions) under `paths.security`.
- **`larapilot:vendor-audit` and `larapilot:vendor-link`** — the name and the version of each package, nothing else, go to OSV.dev (`querybatch`, then each advisory, cached by its date of change). Severity is the advisory's word, else its CVSS 3 base score; aliases (CVE) and the fixed version come with it; each package gets the command that moves to the fix — an update when its constraint already allows it. `--gate` exits 1 on an open advisory at `--fail-on` (default `high`) or above; a waived one does not count, one in the backlog does until the update lands. Decisions and the trend of the checks are kept in `.larapilot/vendor-audit.yaml`, to commit.
- **SBOM — `/larapilot/sbom`** — the inventories, totals, the verdict of the gate, the vulnerable packages with their advisories, fix, and decision, the trend of the checks, licenses (copyleft flagged), and every component in a table you can search and narrow by inventory, direct, or vulnerable. **Check vulnerabilities** runs the check from the page; **SBOM (.md)**, **CycloneDX (.json)**, and **Vulnerabilities (.md)** download it.
- **Security → Checkpoint** — the Security page has two tabs, **Aikido** and **Checkpoint**. The second shows the last scan of [`andreapollastri/checkpoint`](https://github.com/andreapollastri/checkpoint): the verdict, passed / warnings / failed, the checks by area (dependencies, configuration, code), every finding with its suppression hash, and the trend of the scans, with **Run the scan** and **Download report (.md)**. Without the package it says how to install it and what it checks.
- **`larapilot:checkpoint-scan`** — runs Checkpoint's `checkpoint:scan --json` (`--only=`, `--skip=`), keeps the result in `.larapilot/cache/checkpoint/` — out of git, since the details can quote code — and answers one envelope; `--report` writes `{paths.security}/checkpoint.md`, `--gate` exits 1 when a check fails (`--fail-on-warn` for warnings), `--cached` answers the last scan.
- **Plan — Download plan (.md)** — the epics with their objective, deadline, and points, every story with its status, priority, points, release, blockers, tasks, and forecast window, the tasks of each planned story with type, assignee, estimate, and dependencies, the milestones, the alerts, and the delivery order with the remaining hours, as one Markdown file (`/larapilot/plan/plan.md`).
- `stack`, `upgrade-check`, and `sbom` are allowed through the MCP `RunArtisanTool`, which refuses `upgrade-check --report` and `sbom --write`.

### Changed

- **Logging a session no longer costs a pack** — with Lucille on, every skill read the whole ops pack — PRD lifecycle, maintenance, red team, Backstage, trackers: about 7k tokens — to write one line of the ledger. The envelope carries the command, with the category of the skill already in it (`data.usage_log`).
- **One place for each rule** — the table of Output Economy that every skill read for its one row is now the **Output Economy** section of each skill. `/larapilot-implement` cites the delivery rules it used to restate, and `/larapilot-ship` cites the runbooks, the OWASP table, and the launch checklists it used to repeat from its own pack: the skill is half its size. Git mode, testing bar, decision journal, and code history are said once, in Project Settings.
- **What a skill loads at activation, with default settings** — implement about 15k tokens (skill and runtime) from about 43k, plan 17k from 44k, review 9.4k from 38k, bug 10k from 37k, feature 14.5k from 38k, spec 13k from 38k, ship 12k from 36k, inception 21k from 42k, triage 6k from 10.7k.
- **Zoey's context estimate comes from the envelope** — her start line takes `data.runtime.tokens.total`; no agent adds up character counts by hand any more.
- **The Boost guideline carries the Context protocol** — read what `runtime.read` lists, never what `runtime.loaded` lists, pass the session, `--fresh` after a compaction — and is shorter than the one it replaces.
- **`larapilot:update` removes the runtime files a version no longer ships** — a `runtime-*.md` left in `.larapilot/` by an older release would be read as a rule that still holds.
- **`/larapilot-error` takes the place of `/larapilot-boogle`** — one skill for the errors of production, whichever tracker records them. When no tracker is set it **asks which one** — Boogle, Sentry, Bugsnag, Flare, Datadog, Rollbar, Honeybadger, CloudWatch, or none — saves the answer with `settings-set --errors=YES --errors-provider=…`, and goes on; it never chooses for the user. Asked for another tracker, it asks again. The rest is as before: status, credentials, download, confirm bug by bug, plan the groups, hand each group to `/larapilot-triage`. `/larapilot-boogle` is no longer shipped: `larapilot:update` republishes the skills, and Boost removes it from the folder of the agent. `/larapilot-triage`, `/larapilot-bug`, `/larapilot-ship`, `/larapilot-settings`, the guidelines, and the dashboard name the new skill.
- **The error commands are named after the errors, not after Boogle** — `larapilot:errors-status`, `errors-list`, `errors-plan`, `errors-link`, and `errors-resolve`. The old names — `boogle-status`, `boogle-errors`, `boogle-plan`, `boogle-link`, `boogle-resolve` — are aliases and work as before, through the MCP `RunArtisanTool` too, which allows `errors-status`, `errors-list`, and `errors-plan` and refuses `errors-list --report`. The `kind` of their answers follows the new names: `errors_status`, `errors_list`, `errors_plan`, `errors_link`, `errors_resolve`. The ledger keeps its name, `.larapilot/boogle.yaml`.
- **The handbook lives in `.larapilot/docs/handbook/`, no longer in `_project_docs/`** — the living handbook of `project_docs=YES` moves under `.larapilot/docs/` next to the PRD and the developer docs, and nothing writes `_project_docs/` at the project root any more. Install seeds the folder with a `README.md` that says what it is for and how to turn it on; the bootstrap of `/larapilot-project-docs` replaces it with the index of the chapters. `larapilot:update` moves a handbook an older version wrote in `_project_docs/` into `.larapilot/docs/handbook/`, repoints `paths.project_docs` in `config.yaml`, and removes the old folder once it is empty; a file the new folder already holds is never overwritten, stays in `_project_docs/`, and the update names it. A config that still says `_project_docs/` is read as the new folder, and `larapilot:doctor` warns while the old folder is there (`data.legacy_project_docs`, check `handbook_scaffold`).

- **The Gantt on Plan is a forecast in sequence** — every spec started on the first day of the project, so the bars piled up at the left of the chart and its end said nothing about delivery. Open work is now queued from today, **one spec at a time**: what is in progress first, then by priority and code — the order of `spec-next` — and never before the specs named on its `**Blocked by:**` line. A spec that blocks a more urgent one is as urgent as it, so a `CRITICAL` story is not left waiting for its `HIGH` blocker to come up in its own turn. A working day is 6 hours, Monday to Friday; a spec with no plan counts 4 hours for each story point. Inside a spec a task waits for its dependencies and for its assignee, so only tasks given to different people overlap; tasks that wait for the same dependencies keep the *parallel* mark. Done work sits in the past, on the days the ledger recorded for its spec, and done work the ledger has no dates for is laid out before today.
- **Forecast end is the end of the queue** — `criticality.forecast_end`, the metric on Plan, and the last open bar of the Gantt are the same day. `usage-report --insights` adds `today`, `forecast_end`, `remaining_hours`, and `assumptions` to `gantt`; `queue` is the order of the open specs; a spec bar lists its blockers in `depends_on` and its `remaining_hours`, a task bar carries `spec_status` and `spec_depends_on`, an epic says `done` and `done_points`, and a milestone its `release`.
- **Plan — whole plan, delivery order** — a plan wider than the page opens fitted to it, and **Zoom → Detail** widens the days and opens on today. **View** switches between the specs grouped by epic and one queue in **delivery order**. Epics and specs are listed in the order they start, a spec row names the specs it comes after, and a note under the chart says how the forecast is built.
- **The external-frontend task template is filled from the scan** — `project:` in a monorepo, `shared:` for a shared library, a **Frontend Rules** section, the workspace's generators, and the scan's commands as the checks; it no longer says `npm test` / `vitest run` to a workspace that runs `nx run portal:test`. `/larapilot-implement` and `/larapilot-review` follow **Frontend Companion**; `/larapilot-inception` and `/larapilot-adopt` ask the projects of a monorepo and who builds the frontend.
- **PRD — Frontend Topology** records **Frontend projects** and **Frontend delivery**, and the repository's name instead of its path.
- **Review and ship run Checkpoint through `larapilot:checkpoint-scan`**, so the scan they run lands on the dashboard. With `security_scan` off, Checkpoint still runs when someone asks — the command or the dashboard — and never on its own.
- **`/larapilot-ship` checks the dependencies against OSV.dev** — `larapilot:vendor-audit --gate --report`: `FAIL` is a release blocker handed to `/larapilot-vendor-check`; `composer audit` remains for a run without network.
- **`paths.upgrades`** (`.larapilot/docs/upgrades/`) holds the readiness and upgrade reports.
- Larapilot requires `composer/semver` to compare version constraints.

### Fixed

- **File manager — sizes keep their zeros** — a whole size lost its trailing zeros: 20 KB read *2 KB*, 100 MB read *1 MB*, on the folder cards and in the listings. Only a decimal `.0` is dropped now.
- **A milestone is measured against the forecast** — it was measured against the end of the chart, which is the latest date on it: with two milestones, the earlier one was reported as slipping because the later one existed. An epic whose specs are all done raises no alert.
- **Plan — the tooltip of a bar is shown** — the row cut it, so it never appeared. One tooltip now floats over the chart, on hover and on keyboard focus.
- **Plan — a planned spec shows its own status** — the row took the status of its first task, so a spec in progress read *Done* as soon as one task was.
- **`frontend-set` no longer writes the frontend path into `config.yaml`** — setting only the stack copied the absolute path read from `.env` into the committed YAML. The path lives in `.env` only; one an older version left in the YAML moves there.
- **Tests no longer share a linked frontend** — a path an earlier test put in `.env` and in the environment of the process is forgotten before each test.

### Docs

- README, `docs/index.html`, the runtime, and `/larapilot-plan` describe how the forecast on Plan is built. README, `docs/index.html`, the docs page of the dashboard, the Boost guideline, and the runtime describe `/larapilot-schedule`, `schedule-show`, `schedule-apply`, and the milestone of a release.
- README (**Context economy**), `docs/index.html`, and the docs page of the dashboard describe `larapilot:context`, the session cache, the compiled runtime, `prd-show`, and the lean `spec-list`.
- README and the **Dashboard** chapter of `docs/index.html` describe the **Database** page: what it lists, rows and structure, the hidden columns, the SQL download and what it leaves out, the gate, and its `LARAPILOT_DATABASE_VIEWER*` variables.
- The site has a **Version 5 vs version 4** section: the context loaded before the work starts, as a chart and skill by skill, what an agent does differently, and what to check when upgrading from 4.x. The version in the hero links to it.
- The **Upgrade** deep dive on the site tells a patch or minor release from a major one: how to see which one is waiting and where the constraint sits; a major step by step — a branch from a clean tree, a `--dry-run` rehearsal, `--dev` only where Larapilot is in `require-dev`, what to do with each line `larapilot:update` prints, the 4.x → 5.0 checks as `git grep` commands, the commit, the team — and how to roll back. README links to it.
- Site / package version **v5.0.0**. README, `docs/index.html`, `integrations.md`, the runtime settings, and the docs and Errors pages of the dashboard describe `/larapilot-error`, the question about the tracker, and the new names of the commands.
- README, `docs/index.html` (example, skill card, deep dive, CLI and MCP references), the docs page of the dashboard, the Boost guideline, and the runtime describe the monorepo-aware companion, `frontend-rules`, `frontend-brief`, the handoff mode, and the playbooks.
- **Version 5 vs version 4** on the site compares the frontend companion: what the agent knows before it writes, as a chart; the same repository scanned by each version, side by side; and what the companion does differently, row by row. The charts of the section share one tooltip.
- README (**Upgrades**, **Checkpoint and the SBOM**, dashboard pages, CLI and MCP), `docs/index.html`, `integrations.md` (Checkpoint on the dashboard, **SBOM and vulnerable dependencies**, **Upgrade readiness**), the runtime settings, the Boost guideline, and the docs page of the dashboard describe the upgrade skills, `stack`, `upgrade-check`, `sbom`, `vendor-audit`, `vendor-link`, `checkpoint-scan`, and the About, SBOM, Checkpoint, and plan export pages. `runtime-upgrade.md` (index) with `-1` (**Upgrade Protocol**), `-2` (**Laravel Upgrades**, **Package Playbooks**), and `-3` (**PHP Upgrades**, **Database Upgrades**).

## [4.1.4] - 2026-09-30

### Added

- **Decisions about Aikido findings are told to Aikido** — until now a decision lived in `.larapilot/aikido.yaml` alone, and the workspace in Aikido went on showing the finding as open. `larapilot:aikido-link {ids} --waive --reason="…"` now **ignores the finding in Aikido**, with the reason as its comment; `--spec=US-XXX` leaves a **note** on the finding with the spec that fixes it; `--forget` takes a waiver back, and the finding is open again. A finding that is in several repositories of the workspace is ignored in this one only: each of its issues here is ignored by itself, and the other projects keep theirs. The credentials need the **`issues:write`** scope.
- **A decision Aikido refuses is kept, and told later** — with credentials made for reading, or with Aikido out of reach, the command still records the decision, says what is missing, and lists the finding as `unsent` (`aikido-issues`, `/larapilot/security`). **`larapilot:aikido-push`** tells Aikido every decision it was not told, the ones taken with an earlier version included. A waiver Aikido would not take back is not forgotten in the project, so the two never disagree. `--local` on `aikido-link` keeps one decision in the project; `LARAPILOT_AIKIDO_PUSH_DECISIONS=false` keeps them all.
- **The repository is asked for when the git remote does not find it** — the code is sometimes scanned in Aikido under another repository: a fork, a mirror, a name that differs. Larapilot no longer stops at *no repository matches*: `aikido-status` answers `needs_repository: true`, **`larapilot:aikido-repos`** lists the repositories of the workspace (`--search=` narrows the list), and `--use={id}` keeps the one the user names — by its id or its exact name — in `.larapilot/aikido.yaml`, so every machine reads the same repository. `/larapilot-aikido` asks in chat and never chooses by itself; `/larapilot/security` shows the list with a form. `LARAPILOT_AIKIDO_REPOSITORY` in `.env` still names it for one machine, and wins there. `aikido-repos --forget` goes back to the git remote. The list is allowed through the MCP `RunArtisanTool`; `--use` and `--forget` are not.
- **The register of the findings, for the client** — **Register for the client (.md)** on `/larapilot/security`, and `larapilot:aikido-register`, which writes `{paths.security}/aikido-register.md`: one document with **every** finding of the repository — **open** with the fix that is planned, **resolved** with the date, **ignored** with the date and the **reason** — and a count by severity. It is what a client or an auditor asks for when a certification requires that every vulnerability is tracked to a decision. Written in the language of the PRD (English, Italian, Spanish, French, German, Portuguese, Dutch, Polish); the title of a finding and the reason of a waiver stay as they were written. A finding ignored by hand in Aikido is listed too: Aikido does not give back its reason, and the register says where it is kept.

### Changed

- **A waived finding leaves the open ones** — once Aikido ignores it, it is no longer in the list of `/larapilot/security` or of `aikido-issues`: it is under *No longer open in Aikido*, now with its reason, in the page and in `aikido.md`. A waiver that was not told yet stays in the list as `waived`, as before.
- **An error of Aikido says what Aikido said** — the `reason_phrase` of a refused call is part of the message.
- **`RunArtisanTool` says it only reads** — it carries the `readOnlyHint` annotation like the other three tools of the server, so a client can treat it as one that changes nothing in the project. The schema of `command` lists the commands that are allowed, so an agent sees them before it calls the tool.

### Fixed

- **MCP `RunArtisanTool` refuses the options that write** — the tool checked the command and passed its parameters on as they came, so an agent could write files through a command allowed for reading: `larapilot:quality --fix`, `larapilot:backstage-export --write` / `--force` / `--catalog=` / `--mkdocs=` / `--file=`, `larapilot:usage-report --output=`, and `--report` on `larapilot:aikido-issues` and `larapilot:boogle-errors`. Each command now takes through MCP only the parameters that read; anything else is refused before the command runs, with the list of what the command takes. An option added to a command later is closed until the tool names it. Run directly with Artisan, the commands take every option as before. Reported by Roberto Gallea ([#2](https://github.com/andreapollastri/larapilot/issues/2)).
- **A parameter of the wrong type is refused by the tool** — a list, an object, or a boolean where a value goes reached the command as a type it never sees from a terminal, and the command failed with an error that carried the path of a file of the package. The tool now answers *`--status` takes a string or a number* or *`--human` takes true or false* before the command runs. A number is passed as a string, a flag set to `false` and a value set to `null` are left out.


### Docs

- Site / package version **v4.1.4**. README and `docs/index.html` say which options `RunArtisanTool` refuses, and the table of the MCP tools lists the Aikido and error commands it allows. README, `docs/index.html`, `integrations.md`, the runtime settings, and `/larapilot-aikido` describe the decisions told to Aikido, the choice of the repository, and the register for the client.

## [4.1.3] - 2026-09-30

### Added

- **Production errors from eight trackers** — the errors workflow no longer reads Boogle alone. `settings.errors` turns it on and `settings.errors_provider` names the one tracker it reads: **boogle** (the default), **sentry**, **bugsnag**, **flare**, **datadog**, **rollbar**, **honeybadger**, or **cloudwatch** — `larapilot:settings-set --errors=YES --errors-provider=sentry`. The commands (`larapilot:boogle-status`, `boogle-errors`, `boogle-link`, `boogle-resolve`), the skill `/larapilot-boogle`, the page `/larapilot/errors`, and the ledger `.larapilot/boogle.yaml` keep their names and work the same whichever the tracker. Each one is read over its documented API: the unresolved issues of a Sentry project, the open errors of Bugsnag (Data Access API) and of Flare, the open issues of Datadog Error Tracking — or the error logs, with `LARAPILOT_DATADOG_SOURCE=logs` — the active items of Rollbar, the unresolved faults of Honeybadger, and the error lines of an AWS CloudWatch log group, read with the AWS CLI signed in on the machine.
- **A credential that reads, never the one that reports** — every tracker takes from `.env` a token made for reading it (`LARAPILOT_SENTRY_AUTH_TOKEN`, `LARAPILOT_BUGSNAG_AUTH_TOKEN`, `LARAPILOT_FLARE_TOKEN`, `LARAPILOT_DATADOG_API_KEY` with `LARAPILOT_DATADOG_APP_KEY`, `LARAPILOT_ROLLBAR_ACCESS_TOKEN`, `LARAPILOT_HONEYBADGER_AUTH_TOKEN`), and the key the application notifies with (`FLARE_KEY`, `BUGSNAG_API_KEY`, `HONEYBADGER_API_KEY`, `ROLLBAR_TOKEN`) is never taken in its place. `SENTRY_AUTH_TOKEN`, `SENTRY_ORG`, `SENTRY_PROJECT`, `DD_API_KEY`, `DD_APP_KEY`, and `DD_SITE` are read when the project has them already. CloudWatch keeps no key at all. `LARAPILOT_ERRORS_CACHE` and `LARAPILOT_ERRORS_TIMEOUT` are shared by every tracker.
- **A tracker that groups by itself keeps its grouping and its count** — Boogle and logs answer one row for each throw, and Larapilot puts together the rows that share the exception, the file, and the line. Sentry, Bugsnag, Flare, Rollbar, Honeybadger, and Datadog Error Tracking answer one row for each bug: their grouping is kept, *thrown 14 times* is the count the tracker holds, and `/larapilot/errors` leaves out the day-by-day chart, since such a tracker says when a bug was last thrown and not each time.
- **`boogle-status` says what is missing, tracker by tracker** — `provider`, `provider_label`, `host`, `granularity`, `remote_resolve`, and one hint for each variable of `.env` that is not set, with where its value is created. The credentials are proven by asking the tracker, and what it answers is kept for the read that follows. A provider written by hand that Larapilot does not know is named, with the ones it does.
- **`boogle-resolve` closes an error wherever the tracker allows it** — Boogle, Sentry, Bugsnag, Flare, Datadog Error Tracking, Rollbar, and Honeybadger. For CloudWatch and the logs of Datadog the command refuses before anything is touched, and says the decision stays in the ledger.
- **`larapilot:errors-plan` — group bugs before triage** — like `larapilot:aikido-plan`, it groups the error codes the user confirmed by **domain** (application code, package, outage) and by **place in the code**, so one spec covers the same exception thrown in the same folder. Outages and errors in a package never merge with application code, and a bug the tracker gives no file for stays alone. Alias: `larapilot:boogle-plan`. It only reads, and is allowed through the MCP `RunArtisanTool`.
- **`/larapilot-boogle` — confirm, then plan, then triage** — after the scope is chosen, the skill asks **bug by bug** (in batches when there are many): resolve, ignore with a reason, or skip for now. The codes to resolve go to `errors-plan`, the user approves the groups, and each **group** is handed to `/larapilot-triage` with a *Production error* block that carries every code and every place of the group. The spec is then recorded for every code of the group.
- **`/larapilot-aikido` — confirm, then plan, then triage** — after you pick which new findings enter the queue, the skill asks **finding by finding** (or in batches when there are many): resolve, waive with a reason, or skip for now. Only the ids you confirmed go to **`larapilot:aikido-plan --ids=…`**, which groups them by **domain** (kind of finding) and **fix** so one upgrade or one code change becomes one triage handoff — leaked secrets never merge with anything else. You approve the groups, then triage runs **group by group**, not at random. **`larapilot:aikido-plan`** is read-only and allowed through the MCP `RunArtisanTool`.
- **The tracker in the settings** — the settings page of the dashboard lists **Production errors**, **Error tracker**, and the old **Boogle** flag under Monitoring, with what each tracker needs in `.env`. `/larapilot-settings` asks which tracker when the errors are turned on.

### Changed

- **`settings.boogle` is the old name of `errors` with Boogle** — `--boogle=YES` is `--errors=YES --errors-provider=boogle`. A project that turned Boogle on before this version keeps reading it with nothing to change, and its `config.yaml` takes the new keys the next time a setting is saved. `--boogle=NO` turns the errors off when Boogle is the tracker, and leaves another tracker on. Turning `errors` off keeps the tracker that was named.
- **The report is `{paths.support}/errors.md`** — it was `boogle.md`. Its title names the tracker (`# Sentry errors — shop`), and the dashboard saves it as `{provider}-errors-{date}.md` from `/larapilot/errors/errors.md`; `/larapilot/errors/boogle.md` still answers. A `boogle.md` written by an earlier version is left where it is.
- **The handoff block is *Production error*** — it was *Boogle error*. `/larapilot-triage` and `/larapilot-bug` read it under the new name.
- **`boogle-status` asks the tracker only while the errors are on** — with the setting off it lists what `.env` lacks and sends nothing, so *it never calls a tracker while `errors` is `NO`* holds for every command.
- **The Errors page names the tracker it read** — *as Sentry recorded it*, *In Sentry*, *stay in Sentry* — instead of Boogle. With the setting off it still opens on Boogle, and lists the other trackers under it.
- A command run with the errors off answers *Production errors are off for this project.*

### Not included

- **Laravel Nightwatch** — it publishes no API to read exceptions with, so it is not among the trackers.

### Docs

- Site / package version **v4.1.3**. README, `docs/index.html`, `integrations.md`, the runtime settings, and the docs page of the dashboard describe **production errors**: the eight trackers with what each reads, what it needs in `.env`, and whether it can be closed from Larapilot; `errors-plan`; `errors.md`; confirm → plan → triage by group. `integrations.md` has a section for each tracker.

## [4.1.2] - 2026-09-28

### Changed

- **Security and Errors stay in the menu** — `/larapilot/security` and `/larapilot/errors` are listed under Insights whether or not the connection is on. With `aikido` off, Security is two lines: what Aikido scans, and how to turn the link on. With `boogle` off, Errors is the same for Boogle, and invites the project to use it.
- **Design no longer compares styles side by side** — the **Compare styles** button is gone. Each style is already its own set of screens in the gallery. Opening a screen still switches style, and **Use this style** on that bar writes `styles.yaml`.

### Fixed

- **Design shows every style, and stories find their mockups again** — `/larapilot/design` lists each style folder (`nordic-minimal`, `playful-brand`, …) as its own set of screens, including when the flow root only holds a showcase `index.html` and no style has been chosen yet. A feature folder such as `public-site` links to the user stories named in its README (`**Traces to:**` or `**Traccia a:**`, and the screen table). Opening one of those stories shows the screens that table assigns to it, in every style, and the board marks the story with Mockup.

### Docs

- Site / package version **v4.1.2**. Security and Errors are described as always in the menu, including the page you see when the connection is off.

## [4.1.1] - 2026-09-28

### Added

- **Design opens on every screen** — `/larapilot/design` shows all the mockup screens first, flow by flow, each one a card with a live preview, its name, and its file. A click opens that mockup as wide as the window, as a site you browse: links inside it work, and the caption, the counter, and the address follow you. **All screens**, the browser's back button, or `Esc` return to the gallery where you left it. A field narrows the cards by screen or flow name, and `?screen=` in the address opens the page on one screen. A mockup folder that is not a spec is named once (`admin-filament`, no longer `admin-filament — admin-filament`), in the gallery and in the presentation index.
- **A PDF reader in the file manager** — a PDF is read in the page instead of being sent to its own tab: one page or two side by side with the first standing alone like a cover, zoom by buttons, `+` `−` `0`, or `Ctrl`/`Cmd` + wheel, page jump, arrow keys, drag to move around an enlarged page, and full screen with `F`. The reader is PDF.js 3.11 from cdnjs, checked against its hash. Where it cannot load — offline, or scripts off — the file opens in its own tab as before.
- **Project in the file manager** — a sixth folder that shows the Laravel application itself. It is **read only**: you browse, preview, and download. Folders that start with a dot (`.git`, `.larapilot`, `.github`, `.idea`) are left out at any depth — not listed, not counted, `404` by address, a link that resolves into one included — while files that start with a dot are shown. `vendor/` and `node_modules/` can be opened and are left out of the count; the tree unfolds only along the folder you are in.
- **Credentials show their keys, never their values** — in every folder of the file manager, `.env`, `.env.*`, `auth.json`, `.npmrc`, `.yarnrc`, `.netrc`, and `.pgpass` are shown with each value replaced by `*****************`, on screen and in the download, so the real bytes never leave the server. Comments stay readable; a commented-out value and the later lines of a value written over several lines are masked too. A template such as `.env.example` is shown as it is. A key or a certificate (`.pem`, `.key`, `.p12`, `.pfx`, `id_rsa`, …) is one line of asterisks. A database (`.sqlite`, `.sqlite3`, `.db`) is listed, and neither shown nor downloaded.
- **Search in the PRD** — a field on `/larapilot/prd` finds a requirement, a persona, or a word as you type, in the PRD and nowhere else: the index is built in the browser from the headings of the document and the text under each, so the menu and the decision journal are never found. `/` or `Ctrl`/`Cmd`+`K` focuses it, arrows and `Enter` move and open, a result lands on the first match of its section with every match highlighted, accents are ignored, and `?q=` opens the page on a query.
- **Download the PRD** — `/larapilot/prd/prd.md` saves the whole document exactly as it is on disk, next to the functional analysis summary.
- **Download a spec** — `/larapilot/specs/{code}/spec.md` saves the whole spec in one Markdown file: the facts of the header, the user story, the technical plan, every task with its status, type, estimate, dependencies, commit, and body, the decision journal, and the internal feedback, oldest first, under a note to remove it before the file goes to a client. Headings inside a story, a plan, or a task are moved under the heading of the file; a `#` inside a code block is left alone.
- **Download the board** — `/larapilot/board.md` saves the status as it stands: a summary, specs and story points by status, then every spec with its priority, points, epic, task progress, and merge commit. With a filter on, the file holds what is on screen and says which filter produced it.
- **`/larapilot-aikido` — the findings of Aikido, resolved through triage** — a new skill and a new provider, `settings.aikido` (OFF by default; `larapilot:settings-set --aikido=YES`). [Aikido](https://www.aikido.dev/) scans the repository on its side; Larapilot runs no scanner and reads the result over the public REST API, with `LARAPILOT_AIKIDO_CLIENT_ID` and `LARAPILOT_AIKIDO_CLIENT_SECRET` from `.env` (OAuth client credentials; regions `eu` · `us` · `au` · `me`). The skill downloads the open findings of the repository, shows the ones nobody decided about, and hands each one the user picks to `/larapilot-triage` with an **Aikido finding** block — ids, severity, kind, CVE, fix. Triage measures it against the PRD like any request, `/larapilot-bug` writes the fix spec, and the link is recorded. Findings closed by one change are grouped into one request.
- **Aikido commands** — `larapilot:aikido-status` (setting, credentials, repository, last scan, hints), `larapilot:aikido-issues` (`--new`, `--severity=`, `--type=`, `--limit=`, `--report` writes `{paths.security}/aikido.md`, `--gate` exits `1` when the verdict is `FAIL`), `larapilot:aikido-link {ids} --spec=US-XXX | --waive --reason="…" | --forget`, and `larapilot:aikido-scan`. The repository is found from the git remote, by address or by name, or named with `LARAPILOT_AIKIDO_REPOSITORY`. The first two commands are allowed through the MCP `RunArtisanTool`.
- **Aikido at the ship gate** — `/larapilot-ship` runs `larapilot:aikido-issues --gate --report`. The verdict is `FAIL` when a finding at `LARAPILOT_AIKIDO_FAIL_ON` (default `high`) or above is open and not waived, `WARN` when only lower ones are, `PASS` otherwise. A finding in the backlog is not fixed: it counts until Aikido no longer reports it. A waiver needs a reason of at least a sentence, and a number Aikido does not report is refused. Decisions are kept in `.larapilot/aikido.yaml` — ids, the spec, the reason, never a credential; the access token lives in the cache.
- **Security on the dashboard** — `/larapilot/security`, listed in the menu when `aikido` is `YES`: the verdict of the gate in a sentence, the open findings by severity, and every finding with what it is, how to fix it, where, its CVE, and what was decided — the spec it is in the backlog as, or the reason it was waived. Findings filter by decision and by text; what was read is kept for five minutes (`LARAPILOT_AIKIDO_CACHE`) and **Read again** asks Aikido anew. With the setting off the page says how to turn it on; when Aikido cannot be read it says what to check.
- **Skills can be read on the dashboard** — `/larapilot/skills` lists the custom skills and, under them, the skills that ship with Larapilot, with a field that finds one by name or by what it does. A click opens `/larapilot/skills/{name}`: the Markdown rendered, the front matter as facts instead of text, a list of the sections that marks the one being read, the files beside `SKILL.md`, and **Download SKILL.md**. A packaged skill is read from the package, so what is on screen is what the agent runs. A skill is found by looking its name up, never by building a path from the address.
- **Skills from every source** — the Skills page now lists every skill the agents of the project can run, whoever brought it: the project (`.larapilot/skills/`), Larapilot, **other packages** (`resources/boost/skills/` of each package in `vendor/` and `node_modules/`), **Laravel Boost** (`vendor/laravel/boost/.ai/`), the team's own for Boost (`.ai/skills/`, `.ai/{package}/skill/`), and the ones found **only in the folder of an agent** (`.claude/skills/`, `.cursor/skills/`, `.github/skills/`, `.agents/skills/`, and nine more). Each skill says which agents have it and whether what they have is the text of the source; a skill of a package the project does not require itself says why Boost leaves it out; a project version in `.ai/skills/` that takes the place of a package skill is named; of two versions Boost keeps under one name, the one that was published is the one read. A skill written as a Blade template is **never run**: it is shown as Boost published it, or as text. `/larapilot/skills/{name}?from={source}` reads one skill among the ones that carry a name; both are looked up, never turned into a path, and a link that leads out of the project is not followed.
- **What the agents are told** — under the skills, the files an agent reads before any request: `CLAUDE.md`, `AGENTS.md`, `GEMINI.md`, `.github/copilot-instructions.md`, `.junie/guidelines.md`, `.cursor/rules/`, and the team's `.ai/guidelines/` and `.ai/rules/`. `/larapilot/skills/guidelines/{id}` reads a file cut where Boost cut it, one part for each set of guidelines, and says who wrote each part — Boost, Larapilot, another package, the team — and what was written by hand before and after.
- **`/larapilot-boogle` — the errors of production, resolved through triage** — a new skill and a new provider, `settings.boogle` (OFF by default; `larapilot:settings-set --boogle=YES`). [Boogle](https://boogle.web.ap.it/) is the self-hosted exception tracker and uptime monitor; Larapilot reads its admin API with `LARAPILOT_BOOGLE_URL` and `LARAPILOT_BOOGLE_TOKEN`. The skill downloads the open errors, puts together the times one bug was thrown — the same exception at the same line — and hands each bug to `/larapilot-triage` with a *Boogle error* block. The project is found from `BOOGLE_PROJECT_KEY`, then from `APP_URL`, or named with `LARAPILOT_BOOGLE_PROJECT`.
- **Boogle commands** — `larapilot:boogle-status`, `larapilot:boogle-errors` (`--new`, `--kind=error|outage`, `--limit=`, `--report` writes `{paths.support}/boogle.md`), `larapilot:boogle-link {codes} --spec=US-XXX | --ignore --reason="…" | --forget`, and `larapilot:boogle-resolve {codes}`, which closes the error in Boogle once the fix is released. A decision is kept in `.larapilot/boogle.yaml` under what the occurrences of a bug share, so it holds the next time the bug is thrown; an error closed and thrown again is said to be **back after the fix**. The first two commands are allowed through the MCP `RunArtisanTool`; the two that write are not.
- **Errors on the dashboard** — `/larapilot/errors`, listed under Insights when `boogle` is `YES`: what is open in a sentence, the errors thrown day by day over two weeks, and every bug with how many times it was thrown, where in the code, on which route, and what was decided. Outages the uptime monitor found are listed apart. **Read again** asks Boogle anew; **Download report (.md)** saves the report.
- **Personal data stays in Boogle** — the user, the query string, and the payload of a request are never read into a file, a report, the cache, or the chat; an address or a long secret in a message is masked, and what names a person or a record in a path becomes `{id}`, `{token}`, `{address}`. The key and the token of a project, which Boogle sends with the list of projects, are compared and dropped.
- **Branches and history on the Git page** — every local branch with its type, its last commit, and where it stands against the branch it is heading for (work into the integration branch, what ships into the main line), as a sentence beside a bar of commits behind and ahead. The branch checked out is marked, a branch that names a spec links to it, *On the remote* says whether it was pushed, and merged branches fold into one line. Under it, the last 150 commits (300 or 600 on request) are drawn as a graph: the main line on the first lane, the integration branch on the second, a filled dot for a commit and a hollow one for a merge, labels on branch heads and tags, and each commit on the branch it was made on — a branch that was merged and deleted is named from the message of the merge that closed it. Four colours and a grey, checked for colour-blind separation on both themes; every row names its branch. `GitGraphService` is the new entry point.

### Changed

- **Economics is written for someone who has never read a balance sheet** — `/larapilot/economics` leads with **the short answer**, one sentence and four figures, before the controls. Every sum is a receipt: one line per amount, the sign it enters with, the result under a rule. *How the price is built* (work + running costs + margin − discount = client price, + VAT = what the client pays) and *where the money goes* (client price − running costs − tax and contributions − accountant = what you keep) each sit under a bar drawn to scale, and close on one sentence: *out of every EUR 100 of the price, EUR 71 stay with you*. A subscription is five numbered steps — one customer in one month, what the product costs every month, how many customers it takes with both divisions written out, when the money comes back, and three forecasts side by side with a verdict in words. **When the money comes back** is a chart of what the product has earned so far, read month by month with the pointer or the arrow keys, and told again in sentences under it. The words of finance moved to a glossary, **Words used here**, each with the figure it has in this project. Pointing at a control of the console writes what it changes; a fold you opened stays open when a control redraws the page. All of it in the eight languages of the page.
- **`/larapilot-design` never builds a field for a username or a password** — a mockup is a picture of the screen, and a real sign-in field makes password managers pop up, fill in, and offer to save on every preview. The rule is now its own section of the skill and of `runtime-ux-1.md`: no `<input>`, `<textarea>`, or `<form>` for credentials on login, register, reset, two-factor, change-password, and create-user screens; no workaround counts (a masked `type="text"`, `autocomplete="off"`, `data-1p-ignore`); the field is drawn as a styled `<div>` with sample text, `role="img"`, and an `aria-label`; the button is a link to the next screen. The `login.html` of the five packaged design systems, `auth-split.html`, and the password fields of Filament's `resource-create.html` are rewritten that way, with `.mock-label`, `.mock-field`, `.mock-field--secret`, and `.mock-field--empty` in the Filament and Starter Kit `tokens.css`. `.demo-secret-field` is gone.
- **The file manager writes in five folders only** — uploading, creating a folder, renaming, and deleting work in Brand, Client materials, Design systems, Legacy, and Skills. The routes that write do not know Project, and the service refuses a write to a read-only folder whoever asks.
- **Tables in rendered Markdown scroll before they break a word** — in the PRD, specs, file previews, and skills a table on a narrow screen keeps its words whole and scrolls inside its own frame, and code in a cell stays on one line.
- **`/larapilot-triage`** takes a handoff from `/larapilot-aikido` and does not ask about the verdict of a known vulnerability; **`/larapilot-bug`** quotes the ids, the severity, and the CVE of the finding in the intake entry and in the fix spec, with a criterion that Aikido no longer reports it; **`/larapilot-review`** names `aikido-scan` in the handoff of a spec that fixes a finding; **`/larapilot-settings`** asks about `aikido`.
- **`/larapilot-triage`** takes a handoff from `/larapilot-boogle` too: an exception is evidence that something broke, not the verdict, and the promise test is applied to what the user was doing. **`/larapilot-bug`** starts the reproduction from the route and the line, and never asks who the user was. **`/larapilot-ship`** names the errors with no decision as a note in the assessment, and offers to close in Boogle the ones the shipped specs fix. **`/larapilot-settings`** asks about Boogle (step 7f).
- The Skills page no longer says *Packaged* and *Registered* only: a skill carries where it comes from (*Package*, *Boost*, *Project*, *Agent only*), and its address names that source when it is not a skill of the project or of Larapilot.
- The Economics strings no page uses any more were removed from the eight language tables; the words that explain the money live in `EconomicsFlowStrings`.

### Docs

- Site / package version **v4.1.1**. The **Dashboard** chapter describes the new Design, Git, PRD, Board, Spec, Skills, Security, and File manager pages, with a table of what can be done in each folder of the file manager; **Economics** lists every block of the page with the question it answers; **Design systems** gains *Sign-in screens: the fields are drawn, never built*; a new chapter, **Aikido**, covers the setup, the skill, the commands, the gate, and what is kept where. A new **Boogle** chapter, and the **Skills** page of the Dashboard chapter with every source of skills and the files the agents are told from.

## [4.1.0] - 2026-09-27

### Added

- **File manager on the dashboard** — `/larapilot/files` opens on the five folders the skills read before they start, each with one line on what it is for: `brand/` (logo, palette, typography, brand guide), `client-materials/` (briefs, analyses, documents from the client), `design-systems/` (visual references and tokens for the mockups), `legacy/` (snapshots of the old system to port), `skills/` (your custom skills). Inside a folder you browse a folder tree and a listing, preview Markdown, text, and images, download any file, upload files, upload a whole folder, create a folder, rename, and delete. An uploaded or dropped folder keeps its structure: every file lands at the path it had inside the folder. Uploads go in batches sized to PHP's `max_file_uploads`, `upload_max_filesize`, and `post_max_size`; an existing file is kept unless **Replace existing files** is on; `.DS_Store`, `Thumbs.db`, and nested `.git` directories are left out; what was skipped is listed with the reason. The five folders themselves cannot be renamed or deleted. Paths follow `paths.client_materials`, `paths.legacy`, `paths.design_systems`, and `paths.custom_skills` from `.larapilot/config.yaml`.
- **File manager safety** — every path is resolved against its folder before anything is read or written: `..`, encoded traversal, and folders outside the five return `404`; a symlink is listed and can be removed as a link, never followed. Files are served with `nosniff`; only images and PDFs open inline, and markup or scripts (`.html`, `.js`, an `.svg` opened on its own) are sent as a download or under a sandboxing `Content-Security-Policy`. **The page is open in `local`, `development`, and `testing`; on any other environment it is served only when `dashboard_auth` is `YES`** and answers `404` otherwise, so an anonymous visitor to a staging host can neither read a client document nor change what the skills read. `LARAPILOT_FILE_MANAGER=false` removes the page; `LARAPILOT_FILE_MANAGER_MAX_UPLOAD_KB` (default `51200`) caps one file.
- **Custom skills stay registered through the file manager** — a change under `.larapilot/skills/{name}/` drops that skill's copies in `.ai/skills/` and the agent folders and mirrors what is left, so a deleted file or a deleted skill does not live on as a slash command. A copy is removed only when its `SKILL.md` is the skill's, byte for byte; one that differs is left in place and named on screen. `CustomSkillService::unregister()` is the new entry point.
- **Light and dark theme switch** — the dashboard follows the system theme and now lets you pin light or dark from the sidebar (or the top bar on a phone). The choice is kept in the browser and applied before the first paint.

- **Prior-art check at inception** — new `settings.prior_art` (ON by default; `larapilot:settings-set --prior-art=NO`). After the goal challenge, Sebastian states the queries he intends to run, asks consent (`Search now` · `Search with generic terms only` · `Skip — I know the alternatives` · `Skip — confidential`), searches GitHub, Packagist, and open-source catalogs with the editor web tools, writes `research/prior-art.md` (up to five candidates: license, stack, last release, what they cover and lack, adoption cost — Violet on licenses, Andrew on Laravel fit, Aurora on cost), and the user records a verdict: `Build anyway` · `Adopt / fork` · `Integrate as dependency` · `Not checked`. The PRD carries it as `**Prior Art:**` under `## MVP Scope` with a `### Prior Art & Alternatives` list; `choices-set --prior-art=` and the inception dashboard show it; the spec skill leads the backlog with differentiators or glue specs depending on the verdict. A non-Laravel product that already does it ends inception honestly with the report. `larapilot-feature` runs a lighter built-in → Spatie → package check before adding a new FR.
- **A PRD a spec can be built from** — the inception template gains `## User Journeys` (one `### J-XXX` per way a persona gets value, core journey first — the unit `larapilot-spec` cuts a spec from), `## Domain Model` (entities, states, relations, owner persona, glossary), a full shape for every `### FR-XXX` (MoSCoW, journey, persona, actor and trigger, behavior, verifiable **Done means**, out of this FR, depends on, source), `## Non-Functional Requirements` (id, category, measurable target, applies to, verified by), and `## Risks & Assumptions` (riskiest assumption, kill condition, assumptions, risks, open questions with an owner and a date, the `Not decided` list). Rules live in two new discovery parts, `runtime-discovery-6.md` and `runtime-discovery-7.md`.
- **Definition of Ready and readback** — Tom joins inception and runs a ten-point checklist before the PRD is written (every Must FR has a journey, a named actor, and two verifiable done-means bullets; every entity is in the domain model; NFRs cover performance, security, availability, accessibility; open questions have owners). Mark then reads the decisions back in at most twelve lines and asks `Write the PRD` · `Revise`. The PRD is persisted once.
- **`validate-prd` warnings** — `PRD_RECOMMENDED_SECTION` for a missing `## User Journeys`, `## Domain Model`, `## Non-Functional Requirements`, or `## Risks & Assumptions` (English, Italian, Spanish, French headings recognized) and `PRD_FR_MISSING_MOSCOW` for an FR heading without a `**MoSCoW:**` line. Warnings never fail validation, so existing PRDs stay valid; a fresh inception clears them.
- **Choices** — `choices-set` accepts `--prior-art`, `--success-signal`, `--kill-condition`, scrapes the same three lines from the PRD, and the inception dashboard lists them.
- **`/larapilot-triage`** — a front door for a request you cannot place. Sophia, Mark, and Tom apply the **promise test** against the backlog and the PRD: a **bug** when an FR or an acceptance criterion promised the behavior or it worked before, a **bug with a requirement gap** when an FR covers the area and the behavior was taken for granted, a **feature** when nothing promised it, a **change request** when it works as specified and you want it different. The verdict is one line with its evidence, never the wording of the request alone. The skill then runs `larapilot-bug` or `larapilot-feature` in the same turn and passes a **Triage handoff** block, so the target skill does not ask again for the request, the matching spec, or the traceability. One question at most, and only when the evidence does not settle it; that answer goes to the decision journal. It reads the every-skill runtime rows only and writes no spec, PRD edit, or intake entry. A message with several requests is split and handed off one at a time. Requests that are neither — no PRD yet, a pivot, a question, a setting — exit to the skill that owns them.

- **`/larapilot-prd` — PRD revision** — the third door into the PRD, for a change that is neither a bug nor a feature. Mark names the **revision kind** (editorial, sharpen, re-scope, re-model, re-decide, upgrade; a pivot goes to inception), the team interviews in proportion to it, and nothing is written before a readback of the delta (`Apply` · `Revise` · `Cancel`). Ids are permanent: never renumbered, never reused; a dropped FR is retired with its heading kept, a split keeps the parent. It also reconciles a PRD edited by hand from its git diff, and upgrades an older PRD to the current shape from what already exists — journeys from the stories, the domain model from the requirements and the code — marking every derived item for confirmation. Rules in the new `runtime-ops-3.md` (**PRD Revision**).
- **`larapilot:prd-impact`** — traces PRD ids to the specs that cite them. `--ids=FR-004,J-001` returns each spec with its status, an `action` (`update_spec`, `update_and_replan`, `coordinate`, `rework`, `new_spec`) and a `hint` with the next command; without `--ids` it traces the whole PRD and lists `untraced` ids and `uncovered_must` requirements. Read-only, allowed through the MCP `RunArtisanTool`.
- **`validate-prd` id warnings** — `PRD_DUPLICATE_ID` for an id defined twice and `PRD_DANGLING_REFERENCE` for an id cited and never defined. Ids named in `## PRD Revision History` are not counted.

### Docs

- **Search on the documentation site** — a field in the top bar finds any section of the page as you type. The index is built in the browser from the headings and the text under them, so it cannot go stale and needs no server. `/` or `Ctrl`/`Cmd`+`K` focuses it, arrows and Enter move and open, and `?q=` in the URL opens the page on a query. Every heading now has its own address, so a result or a shared link lands on the paragraph that answers the question.
- **"PRD living document" rewritten as a reference chapter, *The PRD*** — what each section of the PRD holds and who uses it, what `validate-prd` reports, one table that says which skill to use for each kind of change, the revision kinds, the rules that keep ids permanent, and what happens to each story by status. The old appendix is gone; its address still resolves.
- **New *Concepts* section** — the ten words the rest of the documentation uses, each with where it lives.
- **How to use** is one table of every skill by situation, plus a table of what happens by default and the setting that changes it. **Quickstart** checks the install with `doctor` and folds the Laravel 10/11 notes away.
- **Walkthroughs follow the product** — *New product* shows the prior-art check, the ready check, the readback, and a PRD in its current shape; *New feature* no longer contradicts itself on the requirement it creates and shows the change request; *Bug resolution* and *Bug or feature?* no longer rework a story that is `DONE`; *PRD revision* is a four-step story.
- **Project settings** lists `prior_art` and states every flag once instead of three times.

### Fixed

- **`larapilot-bug` routed rework to specs that cannot take it** — `spec-request-changes` accepts a spec in `REVIEW` only, but the skill sent `DONE`, `IN PROGRESS`, and `PLANNED` specs there. The route now follows the status: `REVIEW` → `spec-request-changes`; `TODO` / `PLANNED` → the spec re-issued through `spec-add` with the criteria added; `IN PROGRESS` → on consent; `DONE` → a new fix spec related to it, never a reopen.
- **`larapilot-bug` rework payload used a key the command ignores** — the template wrote `feedback:`, the command reads `markdown` (or `body`) and refused the file as empty.

### Changed

- **The dashboard is redesigned** — every page under `/larapilot` shares one design system: a cool, low-contrast Nordic palette with a single fjord-blue accent, flat cards with hairline borders, one type scale, and the same buttons, fields, badges, chips, and tables everywhere. Navigation moves from a row of pills to a sidebar grouped as Workflow, Workspace, Insights, and Reference; on a phone it is a drawer behind a menu button. Layouts are written phone-first: no page scrolls sideways at 390 px, the board and the Gantt scroll inside their own frame, tables scroll inside their card, touch targets are at least 40 px, and the PRD and folder trees start folded on a small screen. Text, badge, and status colors measure at least 4.5:1 against the surfaces they sit on in both themes, focus is always visible, and motion is dropped under `prefers-reduced-motion`. Routes, URLs, and what each page shows are unchanged.
- **Board** — columns stay on one row and share the width; a status shows its spec count and points under its name, so a long status name never wraps the header. **Settings** groups the modes (Delivery, Tracking and documentation, Business, Security, Forges, Notifications), shows each option with its explanation and marks the current one, and filters as you type. **Git** keeps the weekday labels in view while the year scrolls. **Usage** prints ledger dates as `Sep 27, 2026 · 08:17`. **Economics** pins the pricing console only on a screen tall enough to leave the answer in view. **Spec** puts status, points, and mockup badges in the header and folds tasks and feedback into one accordion shape.
- **Markdown renders as GitHub-flavoured** — tables, task lists, strikethrough, and bare links in the PRD, specs, plans, feedback, and file previews. Raw HTML is still stripped.
- **`larapilot-bug`** quotes the **promise broken** (an FR done-means, an acceptance criterion, or an NFR target) in the intake entry and the fix spec, treats an NFR breach as a defect verified by that row's verifier, writes a requirement gap as a verifiable done-means bullet or an NFR row, adds an occurrence to a defect already logged instead of a second spec, and asks for the root cause in the fix commit.
- **`larapilot-feature`** builds criteria from done-means, failure modes, and NFR targets, runs a five-point ready check and a readback before persisting, and handles a **change request** by editing the FR in place with `prd-impact` naming the other specs that rest on it.
- **`larapilot-inception`** no longer overwrites an existing PRD: it offers a revision through `/larapilot-prd`, or a pivot that keeps surviving ids. **`larapilot-spec`** runs a coverage check with `prd-impact` after a bootstrap or an extend. **`larapilot-triage`** exits to `/larapilot-prd` for a change to what the PRD already says.
- **`larapilot-spec`** reads journeys, the domain model, FR done-means, NFRs, open questions, and the prior-art verdict: one spec per journey under `LEAN`/`STANDARD`, acceptance criteria seeded from done-means and failure modes, NFR targets attached where they apply, `Q-XXX` blockers written into the spec instead of guessed, and a `**Traces to:** J-XXX · FR-XXX · NFR-XXX` line.
- **`larapilot-feature`** asks which journey the feature belongs to, writes new FRs in the full shape, records a feature-level prior-art line in the spec, and syncs journeys, entities, NFRs, and resolved open questions into the PRD per **PRD Living Document**.
- **`larapilot-adopt`** reverse-engineers the domain model from Eloquent models, journeys from routes and feature tests, NFRs from what the repo proves, and records `Prior Art: Not checked (adopted codebase)`.
- Sebastian's and Tom's roster lines name the new responsibilities; the settings skill and dashboard expose `prior_art`.
- **`larapilot-bug`** and **`larapilot-feature`** accept a **Triage handoff** and hand over to each other, once, when their own evidence contradicts the label the request arrived with — a "bug" nothing ever promised becomes a feature spec, a "feature" an FR already promises becomes a fix.

### Docs

- Site / package version **v4.1.0**. The docs site gains a twelfth walkthrough, **Bug or feature?** (`/larapilot-triage`): the promise test with its four verdicts, the evidence the agent reads, the one-line verdict, the **Triage handoff** block, the single question asked when the evidence does not settle it and its decision-journal entry, a message that carries several requests, the exits for requests that are neither, and what the skill loads. Triage is also on **How to use** as a third entry flow, in the **Feature vs bug** table as step 0, in **PRD living document** as the change-request row, in the runtime loading table, in the Skills reference, and in the persona phases.

## [4.0.2] - 2026-09-23

### Docs

- Site / package version **v4.0.2**.

## [4.0.1] - 2026-09-23

### Added

- **Board search and filters** — `/larapilot` filters the columns by text (code, title, epic, merge), priority, epic, and status. Column counts and the summary metrics follow the cards still on screen.
- **Release gitflow runs itself** — with `release_mode=YES` and Gitflow, `release-add` / `release-set` to `in_progress` cuts `release/x.y.z` from `develop` without switching branches. `release-cut` checks it out, `release-feature` opens `feature/US-XXX-*` from that release, `release-sync` merges `develop` in, and `release-ship` merges to `main`, tags `vX.Y.Z`, back-merges `develop`, and marks the ledger shipped. Nothing is pushed unless the command is given `--push`. `release-list` includes `git.needs_choice` so the agent asks which release only when more than one is in progress and the spec is unassigned.

### Fixed

- **Board merge links no longer leave a blank card** — the spec card was an anchor, and the merge-request link was a second anchor inside it. Browsers close the outer link early and paint an empty card beside the story (the `MR 28c2b10` shell). The card is a block; the story link and the merge link are separate.

### Changed

- **Autopilot delegates each spec to a fresh worker** — under `STANDARD` or `MAX`, `/larapilot-autopilot` runs plan, then implement Phase 1, in one writing sub-agent at a time. The parent keeps CLI transitions, AskQuestion, and the Robert/Lars review. The worker cannot nest sub-agents, cannot ask the user, and cannot call a Larapilot transition; it returns `OK` or `BLOCKED`. `ECO`, and editors with no sub-agent tool, stay inline. Specs stay sequential on the same working tree.
- **A delegating autopilot parent skips the heavy packs** — it does not read `runtime-delivery` (or its parts), `runtime-dev-docs`, `runtime-ops`, `task-templates`, the PRD, or the implement skill. Delivery target comes from `choices.yaml`. Robert and Lars return at most 8 bullets and do not return the diff; the review file on disk stays complete. The inline path (`ECO`, or no sub-agent) still reads delivery, dev-docs, and task templates.
- **Economics reads as a simulator** — one plain-language answer, then a four-step SaaS calculator (monthly price, what one customer leaves, customers to cover the monthly bills, customers to earn the build back in a year, and when). Hour tables, tax, packaging, scenarios, the month table, and competitor prices stay one click away. The page still speaks the PRD language.
- **The PRD page downloads a functional analysis summary** — one Markdown file, in the PRD language. Each requirement is a numbered point, required first, then what matters, then what can wait. Personas, the one-sentence pitch, and what is in or out of this version sit around that list.

### Docs

- Site / package version **v4.0.1**. The docs site describes the autopilot spec worker on Skills, Effort, and the batch examples. The **Release notes** chapter is removed from the docs index; history stays in this file.

## [4.0.0] - 2026-09-22

### Breaking

- **Runtime packs are an index plus section files** — `.larapilot/shared-runtime.md` is a short index with a **Read protocol**: load files with the editor file-read tool, never `cat` / `head` / `sed`, and treat a truncated preview as a failed load. Rules moved into section files under 15 KB (`runtime-core-*.md`, and `runtime-delivery-N.md`, `runtime-discovery-N.md`, `runtime-ux-N.md`, `runtime-ship-N.md`, `runtime-ops-N.md`, `runtime-economics-N.md`). The old pack filename is the index for that pack. Read only the rows the active skill needs. `runtime-core-settings-2.md` (release mode, forges, notifications, and the other default-OFF toggles) is read only when `config-show` reports one of them as `YES`.
- **`config-show` omits personas** — the default envelope no longer includes `data.personas`. Pass `--only=personas` for the roster, or `--only=settings,paths,frontend,dev_docs` (also `tracker`, `backstage`, `workflow`) for a slice. `project_root` and `connector` are always included.
- **`quality` returns verdict and findings** — Pint's progress matrix and raw Larastan stdout are not printed and are not in the envelope. Artisan `-v` puts the raw stdout inside the JSON. Failures carry the same findings on `error.details`.

### Added

- **`spec-show` and `spec-next` accept `--task=TASK-NN` and `--fields=`** — one task, or a reduced task list (`id` is always kept). The default with no flags is still the full spec and every task. Implement loads the list with `--fields=id,title,status,dependencies`, then the task it is about to run with `--task=`.
- **Implement status line is a measurable cap** — one line per task, `TASK-04 → Invoice policy → Pest 4 passed → TASK-05`. No table, no diff, no filenames already committed, no test output already returned. One `BLOCKED TASK-NN — reason` line per blocker. The spec handoff before `spec-review` is 6 lines maximum; a table is allowed only there.
- **Output Economy covers CLI envelopes** — chat stays short, artifacts on disk stay complete, and commands are asked for the slice the skill needs.

### Changed

- **Boost skill descriptions are one sentence plus triggers** — the detail stays in the skill body.
- **The Larapilot Boost guideline** is what Larapilot is, when to use which skill, and where artifacts live. The command catalog stays in the active skill.

## [3.2.3] - 2026-09-22

### Fixed

- **Dashboard — Plan Gantt layout** — milestone cards and the legend swatch both used the `.milestone` class, so the legend icon inherited card sizing and rendered as a large rotated blue bar over the page. Cards are now `.milestone-card`; epic bars in the Gantt use a filled style instead of a bracket outline; `.track` clips absolutely positioned bars.

## [3.2.2] - 2026-09-22

### Added

- **Dashboard — Plan** — new `/larapilot/plan` nav item (before Design) for schedule and delivery planning: epics, milestones, schedule criticality, and a dependency-aware Gantt with a time axis, today marker, epic grouping, and filters for assignee, status, and task detail. Schedule notes from Lucille appear when present.
- **Design — compare mockup styles before you commit** — `/larapilot-design` can AskQuestion with **`allow_multiple: true`** so Elise mocks several visual directions in parallel under `.larapilot/mockups/{spec}/styles/{slug}/` (same screen filenames in each folder). `/larapilot/design` adds a style switcher, **Compare styles** (side-by-side iframes), and **Use this style** (writes `styles.yaml`, logs `mockup style` when the journal is on). CLI: `php artisan larapilot:mockup-choose-style US-XXX --style=filament`. Single-style mockups at the folder root are unchanged.

### Changed

- **Dashboard — Usage is tokens only** — `/larapilot/usage` keeps the Lucille ledger (totals, Zoey reconciliation, category bars, history, Markdown report download). Epics, deadlines, Gantt, and schedule criticality moved to **Plan**. Usage and Plan cross-link from their page headers.

### Docs

- Site / package version **v3.2.2**; `docs/index.html` documents **Plan** and style-variant compare on **Design**; `larapilot-design` skill, `runtime-ux.md`, `runtime-ops.md`, and dashboard docs describe the Usage/Plan split and multi-style mockup workflow.

## [3.2.1] - 2026-09-21

### Added

- **`/larapilot/economics` speaks the PRD language** — the page now follows the detected PRD language the way the client quote already did: section headings, captions, banners, the glossary, and every sentence the engine writes into the snapshot (effort notes and warnings, maintenance drivers and gaps, tier notes, business-plan notes, hosting notes, the market hint) come from `Larapilot\Support\EconomicsStrings`, resolved once per `snapshot()` with `ArtifactLanguage::detect()`. The snapshot and `GET /larapilot/api/economics` carry the new `language` key. The **pricing console stays in English** on purpose — its dropdowns, field labels, and the `economics-set` command it prints are operator controls, not something the client reads. A language with no entry for a key falls back to English rather than rendering blank.
- **The four ways a project is sold are explained where you choose them** — a collapsed block under the pricing console spells out what `One shot — fixed price`, `SaaS — subscription`, `E-commerce`, and `Licensed package` each turn on, marks the one in use, and states the thing that is easy to get wrong: the model never moves the hours or the build price, only the question the page answers about earning it back. The two model-specific payback figures the engine already computed but never rendered now have their own cards — **orders per month to repay** for e-commerce (with the assumed order value and take rate named as engine assumptions) and **licences to repay the build** for a licensed package (saying whether the price is the one on your profile or a suggested fraction of the build).
- **Four more languages, end to end: German, Portuguese, Dutch, Polish** — `ArtifactLanguage::SUPPORTED` is now `en · it · es · fr · de · pt · nl · pl`. Each new language was added in all three places Larapilot writes prose, not just one: detection (function-word lists and heading hints per language), the Economics page and engine (`EconomicsStrings`, 318 keys each), the built-in client quote (`EconomicsQuoteWriter::strings()`, plus its month names, working-day and duration wording, and the filename suffix — `angebot`, `orcamento`, `offerte`, `oferta`), and the design presentation index (`MockupPackageService::copy()`). Agent-written documents were never limited to this set; the built-in templates now are not either.
- **`ArtifactStringsCoverageTest` keeps the three vocabularies in step** — for every supported language it asserts the Economics table has each English key filled and non-empty, that `:name` and `%s` placeholders survive translation, that the quote and the design presentation have their own arm rather than falling through to English, and that a PRD written in each language is detected as that language. A language added to `SUPPORTED` and forgotten in one place now fails the build instead of silently rendering English there.

### Changed

- The Dutch quote filename suffix is `offerte` rather than `aanbieding`, matching the document's own title.
- `EconomicsService::language()` reads the PRD directly instead of the per-snapshot cache, so it answers correctly before the first `snapshot()` of a request.

### Fixed

- **The "No competitor data" hint no longer sends you down a dead end** — on a one-off client delivery (`product_model: fixed`) `/larapilot-economics` skips the market-research step by default, so telling the user to re-run the skill produced nothing. The hint is now product-model aware and says to ask for the research explicitly.

### Docs

- Site / package version **v3.2.1**; `runtime-economics.md` gained a **Language** section covering the PRD-language
  rule, the English pricing console, and the all-or-nothing contract for adding a language; the economics skill and
  the README name the eight built-in template languages.
- `docs/index.html` gained a rewritten **Economics** deep dive — how the skill runs round by round, what it writes and where (profile, snapshot, market research, client quote, internal report, JSON), and a new **Sold as** section comparing the four product models. The skill card and the README say the page follows the PRD language, and the deep dive states the all-or-nothing rule for adding one.

## [3.2.0] - 2026-09-21

### Added

- **`/larapilot/economics` is an interactive pricing tool** — a console of dropdowns at the top of the page (hourly rate · target margin · commercial discount · team size · monthly overhead · maintenance · account type · country · tax regime · VAT mode · how it is sold · monthly list price · BASE/PRO/PREMIUM price line · market scenario · churn · growth · planning customers) recomputes the whole page, every chart, and the downloadable quote on each change. It computes **server side**, through the same `EconomicsService::snapshot()` the CLI uses, so the tax engine is never reimplemented in the browser: each change fetches `/larapilot/economics/panel` with the changed values and swaps the panel, and without JavaScript the same form submits to `/larapilot/economics`. Only values that differ from the saved profile travel in the URL, so the query stays readable and the dot next to a control means it really was changed.
- **A simulation never writes anything** — the dashboard has no write path. A what-if prints the exact `php artisan larapilot:economics-set …` command that would make it the project profile, with a copy button, and the stored cost board keeps tracking the saved profile. `GET /larapilot/api/economics?hourly_rate=70&tier=premium&discount_pct=10` does the same for an agent. Out-of-range values are dropped rather than silently clamped, so an edited URL cannot push a figure the engine would refuse.
- **Commercial discount** (`discount_pct`, `--discount`) — taken off the list price, not off the cost, so it comes straight out of the margin. The quote now carries `list_price`, `discount`, `margin_after_discount`, `margin_after_discount_pct`, and `below_cost`, and the dashboard says plainly when a discount has priced the project under what it costs to deliver.
- **Team size** (`team_size`, `--team-size`) — people working in parallel. It divides the elapsed calendar months and nothing else: person-months, overhead, and the client price are identical for one person or four, and the effort block reports `solo_months`, `person_months`, and `team_size` alongside the existing figures.
- **BASE / PRO / PREMIUM packaging** — three price lines for a subscription product, each with its own contribution per customer, break-even customers, customers needed to repay the build in twelve months, and the slice of the backlog it carries. PRO is the configured list price; BASE and PREMIUM are derived from it (0.6× / 2.2×, snapped to a shelf price) until research says otherwise. The **price line** dropdown decides which one every projection below runs on.
- **Three-line business plan** — pessimistic, realistic, and optimistic, each a full 36-month projection on the selected price line: customers at month 12/24/36, growth and churn, leads needed, the first profitable month, the month the build is repaid, and cash at month 36.
- **Market research from the team** — `.larapilot/economics.market.yaml` (`paths.economics_market`), written by Jennifer (positioning) and Benjamin (market) during `/larapilot-economics` and persisted with `php artisan larapilot:economics-market-write --file=…`. It holds the sector and segment, named competitors with their list price, price trend and year-on-year move, demand scenarios, packaging tiers, risks, and sources. The dashboard plots the competitor table with its trend, and where the selected price sits against the researched set (cheaper/pricier count, range, median, delta vs median). Larapilot normalizes and plots that research; it never invents a competitor, a price, or a trend.
- **Effort by epic and by release** — `effort.by_epic` and `effort.by_release` group the per-story hours the way the project is delivered, with stories, points, hours, and labour per group, and every breakdown row now carries its epic and release.
- **The maintenance retainer is priced on the inception answers** — delivery target, who manages the server and who is on the hook when it is down, the support window, budget sensitivity, and the ship method (`release_mode`, `git_mode`, `settings.testing`, `security_scan`) each move it by a stated amount from a 12% baseline. `/larapilot/economics` shows the whole arithmetic under **What the retainer is priced on**, what the client gets for it, and which questions inception never asked — an unanswered server question prices the retainer as application-only instead of pretending. A profile nobody configured adopts the recommendation; an explicit `--maintenance` always wins.
- **Inception asks the questions the quote depends on** — three new core rounds that fire whatever the branch and whatever the legacy answer: **Delivery Target** (existed, but a legacy or client-brief opening used to swallow it), **Business Model** (`Client project` · `SaaS subscription` · `E-commerce` · `Licensed package` · `Internal tool`), and **Operations & support** (`Server Management`, `Ops Owner`, `Support Window`). They are persisted through `larapilot:choices-set --business-model= --server-management= --ops-owner= --support-window=`, scraped from the PRD, shown on the Inception dashboard, and read by Economics: the stated business model sets the product model instead of guessing from PRD keywords, and the operations answers price the retainer. A skipped round is recorded as `Not decided`, never as a guess.
- **The client quote gained two chapters, between the capabilities and the price** — **Infrastructure and hosting**, rendered only when inception actually decided one: platform, who manages the server, who is on the hook operationally, backups, monitoring, certificates and domain, support window, and the estimated running cost, closing on the two facts a buyer needs (the running cost is billed by the provider and is not in the build price; the environment, domain, and data stay in their name). What the document promises follows who operates — daily backups with restore testing when we run the server, the platform's guarantees on a managed one, the client's IT when it is theirs — and with nothing decided the chapter is omitted rather than invented. And **Security and quality**, the chapter that sells what a demo cannot show, written for a buyer: independent review, acceptance criteria written before the build, the testing bar this project actually runs, OWASP practice, no credentials in the code, security updates inside the retainer, closing on ownership and no lock-in. Every claim is derived from real settings — the security-scan line only under `security_scan: YES`, releases only under `release_mode: YES`, GDPR only when the PRD says personal data is in scope — so the document never promises a practice the delivery does not follow. The built-in template renders both in en/it/es/fr, and `/larapilot-economics` writes them in the PRD's own language.
- **Developer domain docs — `.larapilot/docs/devs/`, always on** — every spec that changes a domain's behavior now leaves behind the reasoning that produced it: one Markdown file per domain/entity/feature (`billing.md`, `user-authentication.md`, `webhook-ingestion.md`) with a fixed skeleton — `Purpose`, `Functional flow`, `Technical design`, `Architectural choices` (including **the alternatives that were rejected and why**), `Key decisions & invariants`, `Extension points & gotchas`, `Related`. Three rules make them hold: **always English** whatever language the PRD uses, **updated in the same spec that changes the behavior** (a task is not `task-done` while its doc describes the old code), and **never deferred** — unlike README/diagram/runbook work they survive `effort: ECO`, terser but written. New runtime pack `.larapilot/runtime-dev-docs.md` carries the contract; the folder ships with its own `README.md` and `TEMPLATE.md` on install and is never overwritten afterwards. New path key `paths.dev_docs`.
- **The freshness gate** — Robert's review prompt in `/larapilot-implement` now flags any domain whose code moved in the diff while its doc did not as a **High** finding (`stale dev doc — {file}`), fixed by the parent before `spec-review`. `/larapilot-review` blocks on a touched domain with no current file — including under `ECO`, where the OpenAPI exception now has a sibling. `/larapilot-ship` blocks the release checklist on a stale or missing domain doc for a shipped feature.
- **First-change catch-up — a project with no docs is brought level, not filled in gradually** — when `config-show` reports `data.dev_docs.documented` as `false` and the codebase already has domains to describe, the first spec, fix, or hotfix inventories **every** existing domain (from `spec-list`, the codebase analysis, models, routes, service namespaces, jobs, commands, integrations), writes a file for each, commits the backfill on its own as `docs(US-XXX): bring developer domain docs level`, and only then runs its own work. No AskQuestion — the catch-up is not a decision the user arbitrates — no partial pass, and no `ECO` exemption, since "later" is what produced the empty folder. Where the original reasoning cannot be recovered from git history, the PRD, `decisions.yaml`, or the plans, the file carries `<!-- TODO: verify -->` instead of an invented motive. `/larapilot-adopt` now covers every domain the analysis found rather than a sample, so a brownfield project reaches its first spec already level.
- **`config-show` and `doctor` report the catch-up state** — new `data.dev_docs` block on the setup envelope every skill already reads first: `path`, `documented`, `count`, and the `domains` slugs present (`README.md` and `TEMPLATE.md` never count as domains). `larapilot:doctor` gained a `dev_docs_scaffold` check and the same `dev_docs` block, so the trigger is a deterministic field rather than a glob the agent has to invent.
- **Domain docs as a plan deliverable** — `task-templates.md` gained a `## Domain Docs` section on the entity, non-entity, and fix/rework task templates, and `/larapilot-plan` now names the file each task must leave current. `/larapilot-adopt` bootstraps one best-effort file per domain from the codebase analysis, marking anything inferred with `<!-- TODO: verify -->`; `/larapilot-autopilot` writes them on unattended runs; `/larapilot-bug` corrects them when a fix changes behavior.

### Changed

- **The Economics dashboard is rebuilt around the decision** — six long explained sections became a console plus five: the numbers that decide it · where the hours come from (with the by-release/by-epic totals and the per-story table) · what the client pays and what you keep · packaging · business plan · the market. The glossary moved into a collapsed block at the end instead of sitting between the figures.
- **`larapilot-economics` skill** gained a market-research step: Benjamin asks sector, segment, and how far it should spread; Jennifer researches named competitors and challenges the price against them; the result is persisted with `economics-market-write`. The rate round gained discount and team size, with the warning that a discount at or above the margin prices the project under cost.
- **Overhead follows person-months** instead of calendar months, which is what makes team size change the timeline without changing the price.
- **Discovery is a conversation, not a questionnaire** — new **Conversation & Goal Challenge** contract in `runtime-discovery.md`: AskQuestion only for fixed choices Larapilot persists, every answer gets a reaction before the next question, one thread at a time, assumptions stated out loud. Before any requirement is written, Mark, Jennifer, and Benjamin run at least two **challenge** exchanges on the goal itself — who has this problem and what they do instead, what changes if it works, how you will know in 90 days, the riskiest assumption, why now and why you, what would make you stop — and name contradictions (an MVP target with an enterprise feature list, a two-week deadline against a six-month scope) once, clearly, without blocking. The surviving answers become the vision, the personas, and a new `**Success signal:**` line in the PRD.
- **A legacy project no longer skips the core rounds** — the legacy proposal reorders them, never replaces them, and on a rewrite the server question is more urgent, not less: who keeps the old machine alive through the cutover is part of the scope. `larapilot-adopt` gained the same business-model and operations rounds, since an adopted codebase already has a server in production and the arrangement around it is usually undocumented.
- **Language Policy gained its first exception** — artifacts still follow the detected language (backlog → PRD → conversation), but files under `paths.dev_docs` are always English: they address whoever inherits the codebase, not the client. Emily does not localize them.
- **`ECO` docs deferral is narrower** — the "defer documentation theater" rule in `shared-runtime.md` and `runtime-delivery.md` now carries two carve-outs instead of one: OpenAPI when public/partner API routes change, and the developer domain docs.

### Docs

- Site / package version **v3.2.0**; `runtime-economics.md` documents the pricing tool, the discount and team-size semantics, packaging, the business plan, and the market research file format; README describes the console, the what-if API parameters, and `larapilot:economics-market-write`; new runtime pack `runtime-dev-docs.md` carries the developer domain-doc contract.

## [3.1.2] - 2026-09-21

### Added

- **Client quote is a written document, in the user's language** — `/larapilot-economics` now writes the commercial proposal itself (like the PRD), in whatever language the PRD is written in, through `php artisan larapilot:economics-quote-write --file=… --lang=…`. It lands in `.larapilot/docs/quote.md` (`paths.economics_quote`) with `lang`, `generated_at`, and an input fingerprint in the front matter, and it is what `/larapilot/economics/quote.md`, the dashboard **Download quote** button, and `economics-show --format=quote` serve. No more four-language ceiling: German, Portuguese, Dutch, Polish, anything.
- **Per-spec effort breakdown** — every snapshot carries `effort.breakdown` (one row per user story: status, points, planned tasks, where its hours come from), `effort.warnings`, `effort.source_label`, `planned_specs`, `unsized_specs`, `delivered_hours`, `remaining_hours`, `person_years`, and `capacity_hours_year`. The dashboard renders the whole table, so a quote can be traced back to the story that produced it.
- **Live cost board** — `spec-add`, `spec-plan`, `task-done`, `spec-start` / `spec-review` / `spec-approve` / `spec-request-changes`, `spec-delete`, `prd-write`, `choices-set`, `settings-set`, `usage-log`, and `tracker-pull` recompute `.larapilot/economics.snapshot.yaml` when a quote input changed (fingerprint over backlog, plans, PRD, inception, usage, profile, settings). Nothing has to be triggered by hand. New API on the service: `inputsFingerprint()`, `isStale()`, `refreshIfStale()`.
- **Design page is one navigable index** — `/larapilot/design` opens on the presentation index and walks every flow in order: sidebar index grouped by flow with the entry screen marked, prev/next arrows (and ← → keys) over the whole package with a position counter, a breadcrumb, a contextual gallery of the current flow only, and the full screen list collapsed behind a disclosure. The standalone presentation index (dashboard iframe and zip) gained a **Start at the first screen** call to action, per-flow screen counts, and entry-point markers.

### Changed

- **Effort engine follows the specs** — hours are built per spec (plan task hours → story points → 3 points assumed for an unsized spec) and hours-per-point is **calibrated on the specs that already have plans** instead of the flat `ECO 3 / STANDARD 4 / MAX 5.5` constant when there is enough signal. Scope multipliers stay confined to the empty-backlog heuristic, and the backlog can no longer contain a spec that contributes nothing.
- **Economics dashboard restructured** — six numbered sections (scope & effort → what the client pays → what you keep → payback & capacity → recurring revenue → inputs & files) instead of a flat wall of cards, with a plain-language explanation under **every** figure and table row, and a glossary that spells out MRR, ARR, churn, contribution margin, LTV:CAC, and break-even customers.
- **Built-in quote template is commercial, not technical** — the fallback document drops the story-point table, the inception-choice dump, the plan task titles, and the architecture excerpt; it now leads with the offer summary, project objectives, a business-readable capability list, the investment table, timeline, payment milestones, maintenance, scope in/out, and signatures. Effort reads as working days and elapsed months. Spanish and French are full catalogues instead of English with translated headings.

### Fixed

- **The accountant was billed to nobody** — `compliance_annual` was computed, displayed, kept out of the client price (3.1.1), and then never subtracted from anything. Net to owner now nets it out, and the engine returns `total_withheld` (tax + contributions + compliance + retained legal reserve) so the on-screen arithmetic closes: `net = client price − overhead − total withheld`. `effective_rate_pct` stays tax-only; `withheld_rate_pct` is the whole bite.
- **Losses were rounded up to zero** — `net_to_owner` was clamped at 0, so a price that could not carry its own costs looked break-even. It now reports the negative figure with `loss: true`, and the dashboard says so.
- **Catalogue figures written on a EUR scale for non-EUR countries** — tax brackets and hourly rates were correctly localised, but `compliance_annual` was not: a Hungarian Kft budgeted 3,000 HUF (~€8) a year of accountancy, a Japanese KK ¥5,000 (~€31), an Icelandic ehf 4,000 ISK (~€27). Every non-EUR country (NO, SE, DK, IS, PL, CZ, HU, RO, BG, JP, MX) now carries local-currency figures, and a regression test holds the whole catalogue to its own currency scale.
- **Missing social contributions** — Polish ryczałt charged 12% income tax and no ZUS at all (a ~20,000 PLN a year bill); Icelandic self-employment charged no tryggingagjald. Flat and progressive regimes now support a fixed annual contribution, prorated over part-year projects.
- **Contributions for a shareholder who does not work in the company** — `owner_working=false` only suppressed them under Italian Gestione Commercianti; any other corporate regime charged owner-level social anyway.
- **`economics-set` accepted nonsense** — `--hourly-rate=sessanta` or `-40` was cast to `0` and written into the profile, producing a €0 quote with no error; SaaS prices were stored as raw strings. Numeric flags are now range-checked, `--currency` must be a 3-letter ISO code, and subscription values are coerced to numbers.
- **Capacity maths flattered oversized projects** — utilization was clamped to 100% and `projects_per_year` floored to at least 1, so a two-person-year project claimed to fit in a year. Both now report the truth (`over_capacity`, fractional projects per year).
- **Licence price was circular** — `units_to_recover_build` was always ~80 because the suggested price was the build divided by 80. A configured annual price (`--price-annual`) is now used when set, and the snapshot names the source (`license_price_source`).
- **Test sandboxes were committed** — `withGitRemoteSandbox()` created its scratch repository inside `storage/` in the package, and three of them had been committed. Sandboxes now live in the system temp directory, and `/storage/` is ignored.
- **Delivery target was counted twice in the heuristic estimate** — an unsized enterprise application was sized at ~1,777h (`base × target boost × delivery × kind × type × buffer`). The heuristic is now a 100h floor with kind, delivery target, and product type applied exactly once (644h for the same project).
- **Quote language ignored the PRD** — detection scored a language by *presence* of a handful of words, so an Italian PRD carrying English technical vocabulary ("requirements", "acceptance criteria") tied with English and lost to it on array order. Detection now scores function-word frequency over the whole document (code fences stripped) and keeps headings as a strong signal. It is confined to prose Larapilot itself emits — the fallback template, the design presentation index, the download filename — since an agent-written document carries its own language tag.
- **Changing the Economics country no longer fails** — `economics-set --country=DE` left the previous country's regime in place and aborted with `E_INVALID_INPUT`; the regime now falls back to the new country's default unless `--regime` is passed in the same call.

### Docs

- Site / package version **v3.1.2**; `larapilot-economics` skill gained the quote-authoring step (language, commercial register, sections, numbers from the snapshot only); `runtime-economics.md` documents the quote document, the self-refreshing snapshot, calibrated hours-per-point, and the effort warnings.

## [3.1.1] - 2026-09-21

### Added

- **Economics snapshot persistence** — every `economics-show`, dashboard/API load, and `economics-set` writes the full computed quote to `.larapilot/economics.snapshot.yaml` (`computed_at`, effort, quote, tax, scenarios, sales, SaaS forecast). Profile inputs remain in `.larapilot/economics.yaml`.
- **Client commercial proposal** — Economics download is a client-facing Markdown quote (same language as the PRD): letterhead, totals + VAT + maintenance, included / not included / client-provided, technical synthesis, payment schedule, and a mermaid Gantt. Internal tax report remains at `/larapilot/economics/report.md` and `economics-show --format=md`; the quote is `/larapilot/economics/quote.md` and `--format=quote`.
- **Design gallery** — `/larapilot/design` (nav after Inception) opens a presentation index of every mockup, a viewer for all screens, and a zip download of HTML + assets (`/larapilot/design/package.zip`).
- **Economics sales estimates** — every snapshot includes `sales.one_shot` (client price, net, maintenance, license units to recover) and `sales.saas` (critical mass customers/MRR/ARR above server + maintenance fixed costs, contribution margin, customers to recover the build in 12/24 months). SaaS projection runs even when `product_model=fixed`.
- **Tax scenarios (company)** — optimistic / realistic / prudent side-by-side for corporate regimes (INPS prevalence, extraction mix).
- **Tax catalogue expansion** — Slovenia, Croatia, Norway, Sweden, Denmark, Finland, Iceland, Luxembourg, Malta, Cyprus, Poland, Czechia, Slovakia, Hungary, Romania, Bulgaria, Greece, Estonia, Latvia, Lithuania, plus Canada, Australia, New Zealand, Singapore, Japan, Mexico (FY-2026 planning rates).

### Changed

- **Economics effort model** — `plan_hours` and `story_points` follow specs directly with only the 15% PM/QA buffer; delivery/kind/type multipliers apply to heuristic estimates only. Mixed mode sums planned task hours plus story points for specs without plans.
- **Overhead quote** — monthly overhead no longer double-counts compliance (compliance stays in the tax block only).
- **Alternate regime compare** — marks regimes as not applicable when client price exceeds the revenue ceiling (e.g. forfettario €85k).
- **Economics tax engine (Italy FY-2026)** — Forfettario deducts INPS Gestione Separata from the substitute-tax base; SRL models Gestione Commercianti, IRAP on production value, legal reserve, and optimised director pay + dividends. Profile flags: `vat_mode`, `owner_working`, `extraction`.

### Fixed

- **Lint** — PHPStan `phpdoc.checkParameterNames` on `TaxEngine::progressive()` (`@param $options` referenced a parameter the method does not have).

### Docs

- Site / package version **v3.1.1**; docs site — Design gallery, client quote download, expanded country list in `larapilot:economics-set` and runtime economics. English copy uses **quote** (Italian *preventivo* remains only as a skill trigger and in generated Italian filenames).

## [3.1.0] - 2026-09-21

### Added

- **Account mode (`settings.account`, NONE by default)** — `NONE` | `FREELANCE` | `COMPANY`. Freelance maps to partita IVA / sole-trader regimes; company maps to SRL / SPA / Ltd / GmbH / C-Corp. Unlock with `/larapilot-settings` or `larapilot:settings-set --account=FREELANCE|COMPANY`. (`OFF` is accepted as an alias of `NONE` — YAML 1.1 would otherwise parse `OFF` as a boolean.)
- **Economics dashboard** — `/larapilot/economics` (nav item before API/Docs) shows a quote (hours × rate, overhead, margin, VAT), net to owner after country tax, payback, and charts. Download the client quote at `economics/quote.md` (internal report still at `economics/report.md`).
- **Tax catalogue (FY 2026)** — Italy (forfettario 5/15, IRPEF, SRL/SRLS/SPA), Germany, France, Spain, UK, US, Netherlands, Portugal, Switzerland, Austria, Belgium, Ireland. Planning estimates, not tax advice.
- **SaaS forecast** — when inception/PRD looks like a subscription (or `product_model=saas`): ARR/MRR, break-even customers, customers to recover the build in 12/18/24 months, hosting from deploy platform, LTV:CAC, 36-month growth/churn chart.
- **`/larapilot-economics`** — Aurora interview persists `.larapilot/economics.yaml` via `larapilot:economics-set`. `larapilot:economics-show` (`--format=md`) returns the snapshot. Runtime pack `runtime-economics.md`.
- **`GET /larapilot/api/economics`** — same snapshot for JSON consumers.

### Docs

- Site / package version **v3.1.0**; Account setting; Economics skill and dashboard.

## [3.0.4] - 2026-09-18

### Added

- **Dashboard Skills page** — `/larapilot/skills` lists every custom skill under `.larapilot/skills/` with slash trigger, YAML `description` (what it does), and Boost registration status.
- **`larapilot:custom-skill-add`** — persist user-authored skills to `.larapilot/skills/{name}/SKILL.md` (`--name`, `--file` / `--content` / stdin, `--force`). `/larapilot-custom-skill` now saves through this command instead of a raw file write.

### Changed

- **Custom skills auto-register** — `custom-skill-add`, `custom-skill-list`, `larapilot:update`, and the Skills dashboard mirror each skill into Laravel Boost's `.ai/skills/` (and existing agent skill folders such as `.cursor/skills/`). `custom-skill-add` also runs `boost:update` when available.
- **Skills folder `.gitkeep`** — `CustomSkillService::ensureDirectory()` (install, list, add) always writes `.larapilot/skills/.gitkeep` so the empty folder is committed.
- **Dashboard board** — restores full Kanban columns (no “Show N more” collapse, no newest-first sort by `status_history`). Specs list in backlog order again, as before 3.0.3.
- **Dashboard nav** — **Docs** is the last item in the `/larapilot` menu.

### Docs

- Site / package version **v3.0.4**; dashboard Skills tab; custom-skill authoring via `custom-skill-add`; Docs nav last.

## [3.0.3] - 2026-09-18

### Added

- **Dashboard Inception page** — `/larapilot/inception` shows the discovery choices snapshot from `.larapilot/choices.yaml` (moved out of Settings).
- **Dashboard Docs page** — `/larapilot/docs` explains the Larapilot delivery loop, optional flow branches keyed off current project settings, every Boost skill with primary output and lead personas, and the persona roster.

### Changed

- **Dashboard board** — removes the Project settings summary from `/larapilot`; Kanban columns show only the **five most recently active** specs (by `status_history` / merge commit), newest first, with **Show N more** to expand the full column.
- **Dashboard Settings** — project settings only; inception choices live on the dedicated Inception page. Top nav adds **Inception** and **Docs**.
- **`settings.comments` default OFF** — new `larapilot:install` writes `comments: false`; dashboard/API internal feedback and `larapilot:spec-comment` stay disabled until `larapilot:settings-set --comments=YES` or `/larapilot-settings`. Existing projects with an explicit `comments: true` in `.larapilot/config.yaml` are unchanged.

### Removed

- **Board project-settings panel** — `dashboard/partials/project-settings-summary.blade.php` (settings remain on `/larapilot/settings`).

### Docs

- Site / package version **v3.0.3**; shared runtime, Boost settings skill, and dashboard Settings/Docs copy updated for comments default OFF.

## [3.0.2] - 2026-09-18

### Changed

- **Dashboard Settings page** — single full-width column layout; each setting shows a title, `config.yaml` key, description, current-value chips, and per-option explanations. Inception choices use a responsive card grid below.
- **Dashboard Settings & board summary** — `release_mode` and `project_docs` appear in the options list and board pills with human-readable labels (they were persisted in config but missing from the dashboard).

### Docs

- Site / package version **v3.0.2**.

## [3.0.1] - 2026-09-18

### Added

- **Dashboard board — project settings summary** — `/larapilot` now shows a compact **Project settings** panel above the Kanban metrics with the current value of every `.larapilot/config.yaml` setting (Comments, Dashboard auth, API auth, Decision log, Code history, Git mode, notifications, …). Link **View all →** opens the full Settings page with allowed options per key. Partial: `dashboard/partials/project-settings-summary.blade.php`.

### Changed

- **Dashboard Settings** — `decision_log` and `code_history` appear in the settings grid with human-readable labels (they were persisted in config but missing from the dashboard options list).
- Site / package version **v3.0.1**.

## [3.0.0] - 2026-09-18

### Added

- **Release mode (`settings.release_mode`, OFF by default)** — semver release ledger in `.larapilot/releases.yaml` with lifecycle `planned` → `in_progress` → `shipped`. New CLI: `larapilot:release-list`, `release-add`, `release-set`, `release-import` (rebuild shipped releases from Git `vX.Y.Z` tags). **`/larapilot-release`** skill — Sarah owns Git mechanics (parallel `release/x.y.z` branches when Gitflow is active); Jack owns policy; Mark assigns specs. Inception/adopt propose roadmaps; `/larapilot-feature` assigns specs to open releases; `/larapilot-ship` runs the release ship ceremony. Runtime pack: `runtime-release.md`. TASK-00 **release branch variant** in `task-templates.md`.
- **Project docs (`settings.project_docs`, OFF by default)** — living technical + functional handbook under **`_project_docs/`** (chapters, Mermaid diagrams, retroactive bootstrap when enabled mid-project). **`/larapilot-project-docs`** skill; runtime pack `runtime-project-docs.md`. Albert maintains chapters incrementally after implement/review/ship when ON.
- **Custom skills** — user-authored Boost skills in **`.larapilot/skills/{name}/SKILL.md`**. **`/larapilot-custom-skill`** (Zoey interview → Sarah scaffolds files). `larapilot:custom-skill-list`; runtime pack `runtime-custom-skills.md`.
- **`EnvWriter`** — machine-specific paths (external frontend repo) persist in **`.env`** (`LARAPILOT_FRONTEND_REPO_PATH`) instead of committed YAML. `larapilot:frontend-set --path=` writes env; skills ask until the path is provided. No user-specific absolute paths in YAML comments or examples.

### Changed

- **`config-show`** exposes `settings.release_mode`, `settings.project_docs`, and paths `releases`, `project_docs`, `custom_skills`.
- **`larapilot:settings-set`** — `--release-mode=YES|NO`, `--project-docs=YES|NO`.
- **Skills updated** — `inception`, `adopt`, `feature`, `plan`, `ship`, `settings`, `frontend-companion`; Boost `core.blade.php` workflow table.
- **Shared runtime** — pack loading matrix, **Environment paths**, release/project-docs setting sections.
- Site / package version **v3.0.0**; README + docs site updated.

## [2.7.2] - 2026-09-17

### Changed

- **Git contribution heatmap** — fills the panel width: week columns scale with the container (`1fr` grid), cells stay square via `aspect-ratio`, month labels align to the same grid, and the view scrolls to **today on the right** (older weeks to the left). On narrow viewports cells shrink down to a minimum size before horizontal scroll kicks in.

### Removed

- **Delivery-hour estimates** — drops `EffortEstimateService` and all board/spec/API hour badges (`Est. remaining`, per-spec `6h`-style labels, delivery estimate panel). Story points stay on the Kanban; plan-task `estimate_hours` remain for Gantt/scheduling in Usage. Config block `larapilot.estimate` and env keys `LARAPILOT_HOURS_PER_POINT` / `LARAPILOT_ESTIMATE_REWORK_MULTIPLIER` removed.

### Docs

- Site / package version **v2.7.2**; docs site **Release notes** table (2.7.0–2.7.2), dashboard docs for full-width Git heatmap, decision journal on PRD/spec, and `settings.comments`.

## [2.7.1] - 2026-09-17

### Fixed

- **CI pipeline** — green across PHP 8.1–8.5 × Laravel 10–13: PHP 8.1 Composer resolution (PHPUnit advisory ignore), Laravel 10 `Artisan::output()` after `$this->artisan()` (`PendingCommandWithCleanup`), API CSRF exemption for `VerifyCsrfToken`, CSS `Content-Type` charset on mockup assets, Pint/PHPStan on effort-estimate code.
- **Delivery-hour estimates** — calibrate `EffortEstimateService`: plan-task hours anchor implement (no story-point gross-up), lower default `hours_per_point` (2), implement-dominant phase ratios, clamps on runaway points/task hours.
- Site / package version **v2.7.1**.

## [2.7.0] - 2026-09-17

### Added

- **Dashboard — Decision journal** — the PRD page and each spec detail page render `.larapilot/decisions.yaml`. On the PRD the entries are grouped (project / discovery vs per user story) with a timeline; on the spec page only that story’s decisions appear. Regression count and superseded context come from `DecisionService::forView()`. Partials: `dashboard/partials/decisions.blade.php` + `decisions-timeline.blade.php`.
- **Dashboard — Git contribution heatmap** — new top-nav **Git** page at `/larapilot/git`. Rebuilds the last 12 months from local `git log --all` (every branch, no remote API) into a GitHub-style calendar. A developer dropdown (`?author=`) filters by commit-author email; metrics cover contributions, developers, and local branches. `GitService::contributionActivity()`.
- **Delivery-hour estimates** — new `EffortEstimateService` derives per-spec hours (plan / implement / review / rework / deploy) from, in order: an explicit spec-level phase map, plan-task `estimate_hours`, or story points × `larapilot.estimate.hours_per_point` (default 4). Specs with `rework: true` apply `estimate.rework_multiplier` (default 1.5). Board, spec detail, and the JSON API expose totals plus remaining/done backlog hours. Config: `config/larapilot.php` → `estimate` (`hours_per_point`, `phase_ratios`, `rework_multiplier`; `LARAPILOT_HOURS_PER_POINT`, `LARAPILOT_ESTIMATE_REWORK_MULTIPLIER`).
- **Internal-feedback project setting (`settings.comments`, ON by default)** — gates dashboard comments, `POST /larapilot/api/specs/{code}/comments`, and `larapilot:spec-comment` from `.larapilot/config.yaml`. `ConfigService::commentsEnabled()` / `allowedCommentsModes()`; `larapilot:settings-set --comments=YES|NO`; dashboard Settings + `/larapilot-settings`. The existing `LARAPILOT_COMMENTS_ENABLED` env remains a deployment kill-switch.
- **`larapilot-design` design-system gate** — before writing mockup HTML, Elise + Joe detect the stack (PRD, decision journal, choices, packaged + user-added folders under `.larapilot/design-systems/`, Boost `Application Info`, existing mockups, client materials) and **AskQuestion** when it is not already explicit. Options include packaged systems, uploaded folders, match-existing-mockups, client brand, and a mandatory **new custom** path with a follow-up aesthetic round (Nordic minimal, pastels, editorial, SaaS, brutalist, …). Decision-journal topics: `design system` (+ palette / typography / tone when custom).

### Changed

- **Broader platform support** — `composer.json` now targets PHP **^8.1**, Laravel **^10.49** · **^11.45.3** · **^12** · **^13**, and Laravel Boost **^1.0|^2.0** (restores Laravel 10/11 and Boost 1.x alongside existing Laravel 12/13 + Boost 2 stacks). Symfony YAML accepts **^6.4** for Laravel 10.
- **Tracker DTOs** — drop `readonly class` (PHP 8.2+) in favour of plain `final class` so PHP 8.1 installs parse cleanly (`RemoteComment`, `RemoteRef`, `RemoteStory`, `StoryPayload`, `TaskPayload`).
- **CI** — Pest matrix covers PHP 8.1–8.5 × Laravel 10–13 (Orchestra Testbench 8–11). Laravel 10/11 jobs run `composer config --json policy.advisories.ignore '["laravel/framework"]'` so Composer 2.9+ can resolve those EOL lines (open advisories have no patched 10.x/11.x release; fixes shipped in Laravel 12.60+ / 13). Other packages stay blocked.
- **Docs / README / shared runtime / docs site** — requirements and Boost compatibility notes updated for the widened matrix; Composer 2.9+ advisory blocking on EOL Laravel 10/11 documented (same ignore command as CI); dashboard pages list **Git**; Settings / comments notes aligned.
- Site / package version **v2.7.0**.

## [2.6.0] - 2026-09-09

### Changed

- **Laravel Boost tracks latest** — `composer.json` requires `laravel/boost` `>=2.0` (latest stable, no upper bound) instead of the pinned `^1.0|^2.0` range. Installing Larapilot always pulls the current Boost 2+ release, including future majors.
- **`larapilot:update` also updates Boost** — before republishing guidelines and skills it runs `composer update laravel/boost --with-dependencies` (skipped inside Composer scripts and with `--skip-boost`, then `boost:update` in a fresh process so the newly installed package loads). Upgrade docs/README recommend `composer update andreapollastri/larapilot laravel/boost --with-dependencies`.
- Site / package version **v2.6.0**.

## [2.5.1] - 2026-09-01

### Added

- **Mandatory JSON API token (`settings.api_auth`, OFF by default)** — a project setting that locks down **every** `/larapilot/api/*` endpoint behind `LARAPILOT_API_TOKEN`. Until now the token was purely optional: with no `LARAPILOT_API_TOKEN` set, all GET endpoints (`/board`, `/specs`, `/specs/{code}`, `/prd`, `/diagnostics`, `/backstage`, `/openapi.json`, `/docs`) answered unauthenticated in the allowed (dev/staging) environments. With `api_auth=YES` the `EnsureApiAuthorized` middleware requires the bearer token (or `X-Larapilot-Token` header) on reads **and** writes, and **fails closed with HTTP 503** when `LARAPILOT_API_TOKEN` is not configured — a missing env var can no longer silently leave the API open. When OFF the legacy behaviour is unchanged (token enforced only when set; writes still blocked outside local). The gate never touches the `/larapilot` dashboard UI (that is `settings.dashboard_auth`) or the MCP server, and the API is still never served in `production`. New `config.yaml` key `settings.api_auth` (`false`) + updated `api` block comment in `config/larapilot.php`; new `ConfigService::apiAuthEnabled()` / `allowedApiAuthModes()`. Enable with `php artisan larapilot:settings-set --api-auth=YES`; setup in `.larapilot/integrations.md`.
- **API rate limiting (`larapilot.api.rate_limit`, default `120,1`)** — a per-IP `throttle` on `/larapilot/api/*`, resolved from config at request time via the named `larapilot-api` limiter (register in `LarapilotServiceProvider`). A `"max,minutes"` spec; empty or a non-positive max disables it. `LARAPILOT_API_RATE_LIMIT`.
- **API audit log (`larapilot.api.audit`, ON by default)** — `AuditLarapilotApiWrites` middleware + `ApiAuditService` append one JSON line per **mutating** `/larapilot/api/*` request (timestamp, method, path, IP, whether a token was sent, response status — never bodies) to `.larapilot/api-audit.log`, git-ignored automatically on first write. Read back with `ApiAuditService::entries()`. `LARAPILOT_API_AUDIT=false` / `LARAPILOT_API_AUDIT_FILE`.
- **Security headers** — `AddLarapilotSecurityHeaders` on both the dashboard and JSON API route groups: `X-Content-Type-Options: nosniff` and `Referrer-Policy: no-referrer` everywhere, plus `X-Frame-Options: DENY` on the dashboard UI.
- **Conditional requests on the API** — `GET /board`, `/specs`, `/specs/{code}`, `/prd`, `/metrics` now send a content-derived `ETag` and honour `If-None-Match` with `304 Not Modified` (plus `Cache-Control: private, must-revalidate`), so pollers (Backstage, CI) revalidate cheaply.
- **Paginated spec list** — `GET /larapilot/api/specs` accepts `?page` (1-based, clamped to the last page) and `?per_page` (1-200, default 50); the response gains `total`, `page`, `per_page`, `total_pages` (`count` stays the count on the current page).
- **`GET /larapilot/api/metrics`** — new endpoint + `MetricsService`: backlog completion, plan/task progress, and — when the Lucille usage ledger is on — an effort-timing block (tracked hours, tokens, estimated entries, first/last activity). Documented in the OpenAPI contract (`Metrics` tag, `MetricsResponse` schema). `larapilot:metrics` now delegates to `MetricsService::flat()`.
- **Security scan (`settings.security_scan`, OFF by default)** — opt-in project setting that folds a static Laravel security scan into `/larapilot-review` and the pre-ship gate, backed by the optional dev package [`andreapollastri/checkpoint`](https://github.com/andreapollastri/checkpoint) (added to `composer.json` `suggest`, never a hard dependency). When `YES`, `/larapilot-review` runs `php artisan checkpoint:scan --json`: `FAIL` findings become review blockers (fix, or waive via `larapilot:decision-log`), `WARN` findings become review notes; if the package is absent the review skill stops and asks for `composer require --dev andreapollastri/checkpoint`. Larapilot never installs the scanner and never runs it unless the setting is on. Owned by **Lars** alongside `dashboard_auth` / `api_auth`. New `config.yaml` key `settings.security_scan` (`false`); new `ConfigService::securityScanEnabled()` / `allowedSecurityScanModes()`; `larapilot:settings-set --security-scan=YES|NO`; dashboard **Settings** page lists it as **Security scan**; `larapilot:doctor` / `larapilot:update` report it as a missing key on an older `config.yaml`. Setup in `.larapilot/integrations.md` → **Security scan**.
- **Self-hosted VPS provisioning (`larapilot:vps-provision`)** — a new command that emits a standalone `provision.sh` for an Ubuntu 24.04/26.04 LTS server hosting several Larapilot/Claude-Code projects for a team over SSH. `--output` (default `./provision.sh`), `--with-readme` (also writes `VPS-README.md`), `--stdout`, `--force`. The one script embeds and generates four CLIs: `prj-ai` (admin: `config` / `list` / `add` / `del` / `php` / `user-add` / `user-del` / `deploy` / `rollback` / `preview {list,up,down,reap}` / `workspace-init`), `prj-work` (per-developer project menu with persistent tmux), **`prj-pr`** — a provider-agnostic PR/MR opener that supports **GitHub, GitLab, Bitbucket Cloud and Azure DevOps** (via `gh` / `glab` when authenticated, REST API otherwise) — and **`prj-token`** (each developer saves their own git token). Provisioning installs PHP 8.3/8.4/8.5 (FPM, one tuned pool per project), MySQL, Redis, Nginx + certbot, Supervisor, cron, Node LTS, Composer, Claude Code and all three git CLIs. Per-project isolation (own system user, DB, FPM pool, vhost) + Claude Code `deny` guardrails per workspace. **Atomic zero-downtime deploys**: each deploy `git archive`s HEAD into `releases/<ts>-<sha>/`, builds it (Composer/npm/`artisan optimize`/migrate run only when the matching paths changed; `vendor` + `node_modules` + `public/build` carried forward for a ~3–5s code-only build), then flips the live `current` symlink with `mv -T` (`rename(2)`) — nginx serves `current/public` and passes `$realpath_root` so OPcache keys on a fresh path with no FPM reload. A failed build is discarded and `current` never moves; `prj-ai rollback <project>` flips back to the previous release (retention: `RELEASES_KEEP`, default 3); `.env` + `storage` live in `shared/` and are symlinked into every release. Optional `MIGRATE_MAINTENANCE` wraps migrate + flip in `artisan down`/`up`. **Per-developer previews** (opt-in per project, default on): every developer who opens a project gets `<user>-<project>.<domain>` serving their live `~/work` tree from an on-demand FPM pool that runs as their uid, with its own MySQL DB `prv_<project>_<user>` seeded from staging, behind shared HTTP Basic Auth; a single wildcard `*.<domain>` DNS record covers project + preview hosts; `prj-preview-reap.timer` tears down previews idle beyond `PREVIEW_TTL_DAYS` (default 14). **Mandatory per-developer git token**: `prj-token` stores `https://<user>:<token>@<host>` in `~/.git-credentials` (0600); `workspace-init` runs `GIT_TERMINAL_PROMPT=0 git ls-remote` with it and refuses to create the workspace or preview unless the token can read that project's repo — so commits, pushes and PRs are always attributed to the developer, and nobody can open a project they lack access to. Efficiency: OPcache/realpath tuning, static-asset cache headers, `Nice`/`idle` I/O + randomised delay on the auto-deploy timer. Bundled at `resources/larapilot/vps/{provision.sh,README.md}`.

### Changed

- **`larapilot:settings-set`** — new `--api-auth=YES|NO` and `--security-scan=YES|NO` options; `config-show` exposes `settings.api_auth` and `settings.security_scan` in `data.settings`; the dashboard **Settings** page lists them as **API auth** and **Security scan**; `larapilot:doctor` / `larapilot:update` report either as a missing key on an older `config.yaml`.
- **OpenAPI document** (`/larapilot/api/openapi.json`) — now declares `components.securitySchemes` (`bearerToken` HTTP bearer + `larapilotTokenHeader` `X-Larapilot-Token` API key) and a top-level `security` block, plus an `Unauthorized` (HTTP 401) response component, so the Swagger UI at `/larapilot/api/docs` exposes an **Authorize** button.
- **Docs — API auth** — `README`, `shared-runtime` (new **API auth** setting section + Project Settings defaults/list), `runtime-ops`, `.larapilot/integrations.md` (new **API access** section), the `larapilot-settings` skill (new AskQuestion round + rules, Lars owns the toggle), Boost core guideline, `config.yaml.stub`, and the docs site updated for `settings.api_auth`.
- **Docs site** — the **What's new** section (and its nav links / styles) has been removed from `docs/index.html`; release notes live in this `CHANGELOG` only.
- **`config/larapilot.php`** — new `api.rate_limit`, `api.audit`, `api.audit_file` keys under the existing `api` block.
- Site / package version **v2.5.1**.

## [2.5.0] - 2026-09-01

### Added

- **`larapilot-adopt` skill (brownfield onboarding)** — reverse-engineers a complete PRD from an existing production Laravel codebase that was built without Larapilot, so the normal loop (`spec → plan → implement → review → ship`) can continue on it. Reads models/migrations, routes/controllers, jobs, policies, config, packages, CLI/scheduler, CI, and frontend surfaces (optional readonly `Explore` sub-agent for large repos; never under `effort: ECO`), derives personas + functional requirements from shipped behavior with file-path evidence, asks only the gaps the code can't answer, then writes `.larapilot/research/codebase-analysis.md` and the PRD via `larapilot:prd-write` + `larapilot:validate-prd`.
- **`Project Origin: Adopted (existing codebase)`** — new value recorded in the PRD `## MVP Scope` by `larapilot-adopt`; downstream skills treat it like Greenfield for scoping (Sabrine stays silent, no legacy parity contract).
- **Azure DevOps remote forge (`settings.azure`)** — fourth optional forge alongside `github` / `gitlab` / `bitbucket`, OFF by default and orthogonal to `git_mode`. New `AzureDevopsService` + `larapilot:azure-status` probe report `az` CLI / `azure-devops` extension / auth (`az login` or `AZURE_DEVOPS_EXT_PAT` / `AZURE_DEVOPS_PAT` PAT) and whether `origin` is an Azure Repos remote. `GitService` recognises `dev.azure.com`, `ssh.dev.azure.com:v3/…`, and legacy `*.visualstudio.com` remotes — `originProvider()` returns `azure`, `originRepoSlug()` yields `{org}/{project}/{repo}`, and commit URLs resolve to `…/_git/{repo}/commit/{sha}`. Toggle with `larapilot:settings-set --azure=YES`; setup in `.larapilot/integrations.md`.
- **Optional dashboard auth (`settings.dashboard_auth`, OFF by default)** — HTTP Basic Auth in front of the `/larapilot` dashboard **UI** only; the dashboard stays open in the allowed environments until it is switched on. New `DashboardAuthService` + `EnsureDashboardAuthorized` middleware; credentials are argon2id/bcrypt hashes in `.larapilot/auth.yaml` (no database, no `User` model, never cleartext), and the file is appended to `.gitignore` automatically the first time a user is written. New `larapilot:dashboard-user {list|add|remove}` command — `add` prompts for the password (or takes `--password=`). Failed sign-ins are rate-limited per IP (`LARAPILOT_DASHBOARD_AUTH_MAX_ATTEMPTS`, default 30/min); with the setting ON and no users configured the dashboard fails closed with HTTP 500. The gate **never** touches `/larapilot/api/*` (still `LARAPILOT_API_TOKEN`) or the MCP server, and the dashboard is still never served in `production`. New `config.yaml` key `settings.dashboard_auth` (`false`) + `dashboard_route.auth` block in `config/larapilot.php`. Enable with `larapilot:settings-set --dashboard-auth=YES`; setup in `.larapilot/integrations.md`.
- **Decision journal + regression guard (`settings.decision_log`, ON by default)** — every explicit user choice across all phases (AskQuestion answers **and** free-text directives/preferences) is appended, timestamped, to `.larapilot/decisions.yaml` via `larapilot:decision-log --topic= --value= [--source= --skill= --spec= --rationale= --supersedes=]`. Before a phase records a value on a topic that already carries a decision it runs `larapilot:decision-check --topic= --value=`; when the candidate differs from an earlier non-superseded choice the command returns the earlier decision(s) so the skill can surface them ("on {date} you chose orange for the background; confirm red supersedes it") via AskQuestion and only then re-log with `--supersedes={id}`. The journal is never rewritten — a reversal is a new entry. New `DecisionService`; disable with `larapilot:settings-set --decision-log=NO`.
- **Code change history (`settings.code_history`, OFF by default)** — opt-in per spec/task log of files and new-file line ranges touched, derived automatically from the task's git commit. `larapilot:code-log --spec=US-XXX --task=TASK-XX [--commit= | --range=]` appends to `.larapilot/code-history.yaml` (falls back to the working-tree diff when no commit resolves); `larapilot:code-history [--file= --spec=]` reports per-file touchpoints. New `CodeHistoryService`; new `GitService::changeSet()` parses `git diff --numstat` + `--unified=0` hunks. Enable with `larapilot:settings-set --code-history=YES`.
- **`config.yaml` keys** — `settings.decision_log` (`true`), `settings.code_history` (`false`), `paths.decisions`, `paths.code_history`. `config-show` exposes all four; `larapilot:doctor` / `larapilot:update` report them as missing keys on an older `config.yaml`. Read-only `larapilot:decision-check` and `larapilot:code-history` are added to the MCP `RunArtisanTool` allowlist.

### Changed

- **Docs / runtime** — `README`, Boost core guideline, `shared-runtime` (pack table, Output Economy per-phase table, sub-agent table, Remote forges table), and `runtime-discovery` (Project Kind / Project Origin) updated for `larapilot-adopt`; `shared-runtime` / `runtime-delivery` / `integrations.md` / `larapilot-settings` / `larapilot-implement` updated for the Azure DevOps forge.
- **Docs — dashboard auth** — `README`, `shared-runtime` (new **Dashboard auth** setting section), `.larapilot/integrations.md` (new **Dashboard access** section), the `larapilot-settings` skill (new AskQuestion round + rules), Boost core guideline, and the docs site updated for `settings.dashboard_auth` and `larapilot:dashboard-user`.
- **Docs — decision journal & code history** — `shared-runtime` (Project Settings defaults + two new setting sections, CLI contract, file-output paths), `runtime-discovery`, `runtime-delivery`, Boost core guideline, and the `larapilot-settings` / `larapilot-inception` / `larapilot-implement` / `larapilot-spec` / `larapilot-plan` / `larapilot-design` / `larapilot-feature` / `larapilot-bug` / `larapilot-adopt` skills updated for `settings.decision_log` and `settings.code_history`.
- **`larapilot:install`** — closing hint now points to `/larapilot-inception` (new product) or `/larapilot-adopt` (existing codebase).
- Site / package version **v2.5.0**.

## [2.4.2] - 2026-08-08

### Changed

- **Settings dashboard** — Lucille setting key label is now **Project tracking** (was `Lucille · Project tracking`). Persona role and `/larapilot-settings` AskQuestion copy are unchanged.

### Fixed

- **PHPStan** — remove redundant `array_filter` on Gantt `$assignees` in `UsageService` (false positive / noise after `array_unique`).
- **UsageTest** — import `PlanService` instead of a fully-qualified class reference; assert the shortened settings label.

## [2.4.1] - 2026-08-07

### Added

- **Epics as delivery containers** — specs carry `epic: { code, title, objective, deadline }`; Mark owns titles/objectives, Lucille validates deadlines against schedule milestones and remaining effort.
- **Dependency-aware Gantt** — plan tasks schedule from `dependencies`, mark parallelizable work, and optionally spread across `assignee` + `estimate_hours` for multi-developer timelines.
- **Schedule criticality** — Lucille forecasts remaining points/hours against project milestones and epic deadlines; alerts on the Usage dashboard and in `usage-report --insights`.
- **Zoey vs Lucille panel** — dashboard and reports explain why Zoey `context ≈ Nk` (loaded context) and Lucille ledger tokens/hours will not match 1:1.
- **Ledger history UX** — full history (not last 50), client-side pagination, filters for search / executor / category / estimated vs measured.
- **Gantt legend** — colors and statuses (epic, TODO/PLANNED/IN PROGRESS/REVIEW/DONE, parallel, milestone) under the chart.

### Changed

- **Lucille · Project tracking** — settings label, persona role, and `/larapilot-settings` AskQuestion copy (was plain “Account” / `lucille`).
- **Usage metrics** — hours only on the dashboard (minutes stay in the ledger); tokens ≥ 1000 display as `K` (e.g. `2.5K`).
- **OpenAPI** — Epic gains `objective` / `deadline`; Task gains `assignee` / `estimate_hours`.
- **Skills / runtime** — `larapilot-spec`, `larapilot-plan`, `larapilot-usage`, `larapilot-settings`, `shared-runtime`, `runtime-ops` updated for epics, parallelism, Zoey reconciliation, and criticality.
- Site / package version **v2.4.1**.

## [2.4.0] - 2026-08-06

### Added

- **Optional remote forges + chat notifications** — all OFF by default; orthogonal to `git_mode`.
    - Settings: `github`, `gitlab`, `bitbucket`, `notifications`, `notify_slack`, `notify_discord`, `notify_telegram` via `/larapilot-settings` / `larapilot:settings-set`.
    - Secrets in `.env` only: Slack/Discord/Telegram webhooks; Bitbucket `BITBUCKET_ACCESS_TOKEN` or `BITBUCKET_USERNAME` + `BITBUCKET_APP_PASSWORD` (also `LARAPILOT_BITBUCKET_*`).
    - `larapilot:notify` fan-out; hard hooks on `task-done` / `spec-approve`; skill events for PR/MR/review/ship/schedule.
    - Status probes: `larapilot:github-status` (`gh`), `larapilot:gitlab-status` (`glab`), `larapilot:bitbucket-status` (API tokens); implement prints PR/MR URLs when the matching forge is ON.
    - Setup guide: `.larapilot/integrations.md` (installed/updated with the package).
- **Personas — Mike, Lucille, Sarah** — roster grows to 30 agents.
    - **🗄️ Mike** (Database Expert) — owns schema, SQL/NoSQL, hierarchy algorithms (Adjacency List, Nested Sets, Path Enumeration, Closure Table, …), search engines, and migrations; collaborates with John, Jack, Aurora, Alex, Lars, Sabrine, Tom, Mark. Canonical rules in `runtime-delivery.md` → **Data Architecture**.
    - **📒 Lucille** (Account) — cross-cutting silent ledger of tokens + wall-clock time by category (`analysis`, `planning`, `implementation`, `support`, `feature`, `review`, `ship`, `other`); asks for deadlines at inception and reports schedule drift. Canonical rules in `runtime-ops.md` → **Usage Ledger & Schedule**.
    - **⌨️ Sarah** (CLI, Git & Linux Expert) — Shell/Bash or Go CLIs, **Git in general** (conflict resolution, rebase/merge, history hygiene, bisect), forge automation, CI pipeline YAML/scripts, and Linux/terminal/server scripting. Steps in wherever those surfaces appear; partners with Jack on Gitflow policy/gates/deploy. Canonical rules in `runtime-delivery.md` → **CLI, Git Pipelines & Linux**.
- **Project Kind: Package** — inception AskQuestion adds `Package` beside Personal / Website / Application. Workflow covers new vs existing local path vs existing git, Laravel package standards (tests, security, CI, semver), distribution (Packagist / Satis / VCS), docs, optional GitHub Pages / dedicated minisite, and consumer integration modes.
- **Usage persistence (Lucille)** — committed under `.larapilot/usage/` (`ledger.jsonl`, `schedule.yaml`).
    - `larapilot:usage-log` — append ledger entries (git user by default).
    - `larapilot:usage-report` — JSON/MD/human summary + filters (`--category=`, `--user=`, `--skill=`, `--spec=`, `--from=`, `--to=`, `--limit=`) + `--insights` (top categories, hot specs, deadline drift) + optional `--output=` Markdown report.
    - `larapilot:schedule-set` — deadlines and drift notes.
    - `larapilot:choices-set` — inception/settings snapshot (`--from-prd` or flags) into `.larapilot/choices.yaml`.
- **`/larapilot-usage`** — Lucille skill to analyze and query time/token tracking, schedule status, and export consolidated reports.
- **Dashboard — Settings & Usage** — parallel to PRD: current settings + allowed options, visual inception choices summary, Lucille charts, living Gantt (specs + milestones), and `GET /larapilot/usage/report.md` download.
- MCP `RunArtisanTool` allows `larapilot:usage-report`.

### Changed

- **Inception / discovery / guidelines** — Project Kind options, Package branch, Mike/Sarah/Lucille participation, usage + choices CLI in Boost guidelines and `larapilot-inception` / `larapilot-spec` / `larapilot-usage`.
- **`settings.lucille`** — Lucille is **ON by default** at every skill level (`true` / `YES`). Explicit exclusion via `/larapilot-settings` or `larapilot:settings-set --lucille=NO` (aliases: `OFF`, `EXCLUDE`, `DISABLED`). Missing key never means excluded. `usage-log` refuses writes while excluded.
- **ECO disables Lucille** — switching `effort` to `ECO` via `settings-set` sets `lucille: false` automatically (envelope flag `lucille_disabled_by_eco`). Re-enable anytime with `--lucille=YES` without leaving ECO; pass `--lucille=YES` together with `--effort=ECO` to keep her on.
- Site / package version **v2.4.0**.

## [2.3.2] - 2026-07-31

### Fixed

- **CI lint job** — Pint EOF in `CompanionTest.php` and PHPStan `@param list<string>` on `CodeQualityService::runBinary()`.

## [2.3.1] - 2026-07-31

### Added

- **Mandatory code quality gate** — every Larapilot project stays on [Larastan](https://github.com/larastan/larastan) **level 5+** and [Laravel Pint](https://laravel.com/docs/pint).
    - **`larapilot:install`** scaffolds `phpstan.neon.dist` (Larastan extension, `level: 5`), `pint.json`, Composer scripts (`lint`, `lint:check`, `analyse`), and `require-dev` entries; runs `composer require --dev larastan/larastan laravel/pint` when Composer is available (`--skip-composer` to skip).
    - **`larapilot:quality`** — run Pint (check-only; `--fix` applies formatting) then Larastan analysis.
    - **`CodeQualityService`** — scaffold configs, merge `composer.json`, enforce minimum level.
    - **`larapilot:doctor`** — `healthy` requires Pint/Larastan config, level ≥ 5, and dev dependencies declared.

### Changed

- **Split-repo frontend model simplified** — the FE repo is an application write target only; no mirrored PRD, OpenAPI, or Larapilot metadata under `FE/.larapilot/`.
- **`/larapilot-frontend-companion`**, **inception / plan / implement skills**, **`runtime-discovery.md`**, **Boost guidelines**, **README**, **docs site**, **`runtime-delivery.md`** — removed sync/mirror/publish wording; implement runs `larapilot:quality` before backend `task-done`; CI minimum adds Larastan analyse. Site version **v2.3.1**.
- **`larapilot:update`** — adds missing quality stubs and Composer entries on upgrade.
- **MCP `RunArtisanTool`** — allows `larapilot:quality`.

### Removed

- **`larapilot:companion-sync`** — introduced in 2.3.0; dropped before release. Product truth stays in Laravel only.
- **`FrontendService::syncCompanion()`**, **`CompanionService::bundle()`**, and **`companion-sync.md`** metadata — only used for the FE mirror path.
- **PRD field `Companion sync:`** — no longer part of the topology template.

## [2.3.0] - 2026-07-31

### Added

- **BE-orchestrated frontend companion** — when topology is `API + external frontend`, the **Laravel workspace is the only entry point** for specs, PRD, and workflow commands. The external FE repo is a configured write target.
    - **`larapilot:frontend-set`** — persist absolute `frontend.repo_path` and optional `stack` in `.larapilot/config.yaml`.
    - **`larapilot:frontend-scan`** — detect stack, tooling (Vite/Next/Nuxt/…), structure, and entrypoints in the FE repo (optional `--path=`).
    - **`larapilot:companion-sync`** — push PRD + product OpenAPI mirror into the configured FE repo (`.larapilot/docs/PRD.md`, `openapi-product.json`, `companion-sync.md`).
    - **`FrontendService`** — validate path, scan codebase, sync companion artifacts.
    - **`config-show`** now exposes `data.frontend` (`repo_path`, `stack`, `configured`).
- **Cross-repo plan/implement** — plan tasks may set `repo: frontend`; implement writes under `data.frontend.repo_path` with FE git/test commands. Task template in `task-templates.md`.

### Changed

- **`/larapilot-frontend-companion`** — redesigned to run from the **Laravel backend** (configure path, scan FE, sync mirror, orchestrate cross-repo work).
- **Inception, plan, implement skills** — external topology asks for FE absolute path, runs scan, uses `companion-sync`.
- **`runtime-discovery.md`**, **Boost guidelines**, **README**, **docs site** — updated frontend companion deep dive and walkthrough.
- **MCP `RunArtisanTool`** — allows `larapilot:companion-sync` and `larapilot:frontend-scan`.

### Removed

- **`larapilot:companion-export`** — replaced by `larapilot:companion-sync` (direct push into the configured FE repo).
- **`GET /larapilot/api/companion`** — companion sync is CLI/skill-only from the Laravel workspace.

## [2.2.0] - 2026-07-27

### Added

- **Backstage integration** — publish the `.larapilot/` workspace into a [backstage.io](https://backstage.io) developer portal. One-way by design: the workspace stays the source of truth and workflow state never changes from the portal.
    - **`/larapilot-backstage`** — skill that asks for catalog identity (owner, system, lifecycle, component type, TechDocs), persists it to `.env`, generates the artifacts, and explains registration. Personas: **Matt** (catalog mapping), **Jack** (CI refresh), **Albert** (TechDocs), **Lars** (token/proxy boundary).
    - **`larapilot:backstage-export`** — read-only bundle preview by default; `--write` generates `catalog-info.yaml` (a `Component` entity plus one `API` entity per OpenAPI contract found), `mkdocs.yml`, and TechDocs sources under `.larapilot/techdocs/` (`index.md`, `prd.md`, `backlog/index.md`, `backlog/US-XXX.md` rendered from the YAML specs and plans). Also `--force`, `--no-techdocs`, `--file=`, `--api-base=`. Allowed via MCP `RunArtisanTool`.
    - **`GET /larapilot/api/backstage`** — catalog entities, rendered YAML, TechDocs metadata, and a lean delivery `snapshot` (metrics, per-status counts, blocking feedback, story list without bodies) for a Backstage plugin or entity provider; **`GET /larapilot/api/backstage/catalog-info.yaml`** serves the descriptor as a Backstage `url` location. Both share the dashboard gate (never in production) and belong behind the Backstage backend proxy so `LARAPILOT_API_TOKEN` stays server-side. OpenAPI updated.
    - **`larapilot.backstage` config** (`LARAPILOT_BACKSTAGE_*`) — `enabled`, `name`/`title`/`description`/`namespace`, `owner`, `system`, `lifecycle`, `component_type`, `tags`, `base_url`, `techdocs`, `workflow_api` (off by default). Catalog identity lives in Laravel config/`.env`, not `.larapilot/config.yaml`, because it describes the org catalog rather than the delivery workflow.
    - **Runtime pack** — canonical rules in `runtime-ops.md` → **Developer Portal — Backstage** (ownership of generated files, regeneration cadence, security boundary).
- **Project tracker integration** — optional, API-key based sync between the backlog and **Linear**, **Asana**, **Jira**, **Trello**, **ClickUp**, or **Monday**. `.larapilot/` stays the source of truth; the tracker is a window on delivery for people who never open `backlog.yaml`.
    - **`/larapilot-tracker`** — skill that picks the provider, collects credentials into `.env`, validates the status map against the real board, dry-runs, then pushes. Personas: **Matt** (provider choice, status mapping, link hygiene), **Mark** (what non-developers should see), **Lars** (credential boundary).
    - **`larapilot:tracker-push`** — user stories become issues/tasks/cards/items titled `US-XXX — Title` carrying the spec body, priority, points, and epic; plan tasks become **native** sub-issues (Linear), subtasks (Jira, Asana, ClickUp), subitems (Monday), or checklist items (Trello). Unchanged stories are skipped without an API call; `--dry-run`, `--spec=`, `--force`. A subtask whose plan task disappears is deleted; a story whose remote record was deleted is recreated.
    - **`larapilot:tracker-pull`** — read-only drift report by default (local vs remote status per story); `--apply` writes the mapped status back into the backlog. **DONE is never applied** — it is a human review gate that records the merge commit, so it stays with `larapilot:spec-approve`. `LARAPILOT_TRACKER_PULL_COMMENTS=true` imports tracker comments as non-blocking internal feedback, once each.
    - **`larapilot:tracker-status`** — provider, readiness, missing env vars, status map, linked spec count; `--ping` verifies the credential and the target board/project. Allowed via MCP `RunArtisanTool` (read-only; push/pull are not).
    - **`larapilot.tracker` config** (`LARAPILOT_TRACKER_*`, `LARAPILOT_{LINEAR,JIRA,ASANA,TRELLO,CLICKUP,MONDAY}_*`) — one active provider, per-provider credentials and `status_map`. Jira uses REST v2 so descriptions stay plain text instead of ADF; Monday needs a long-text column for the spec body.
    - **`.larapilot/tracker.yaml`** — committed spec → remote-id map (identifiers only, never credentials), keyed by provider so switching tools does not lose the mapping.
    - **Runtime pack** — canonical rules in `runtime-ops.md` → **Project Trackers** (asymmetric direction, credential boundary, status mapping, sync cadence).
- **`larapilot:config-show`** now reports `data.backstage` — resolved entity ref, owner, system, lifecycle, TechDocs paths, and whether the catalog descriptor already exists — and `data.tracker` — provider, readiness, missing env vars, status map, and linked spec count, without ever echoing a credential.

### Changed

- **Generated-file safety** — `catalog-info.yaml` and `mkdocs.yml` are never overwritten without `--force` (a project may already own them); everything under `.larapilot/techdocs/` is regenerated and pages for deleted specs are pruned.
- **Status mapping is forward-first** — a story is in sync when its Larapilot status maps _onto_ the remote label, so `TODO` and `PLANNED` sharing one column is not drift. Reverse mapping runs only once drift is real and resolves an ambiguous label to the earliest workflow slot; an unmapped remote status is reported, never guessed.
- **A status map pointing at a column that does not exist fails loudly on every provider**, naming the columns that do exist. Larapilot never creates columns in someone else's tracker — Linear previously would have accepted the issue and filed it in the team's default state.
- **README + docs site** — new **Developer portal** / **Backstage portal** sections (catalog entity sample, identity env table, TechDocs, live snapshot, security boundary), a **Project trackers** deep-dive (provider matrix, direction, configuration, credential boundary), and a **Tracker sync** use-case walkthrough covering first-run status-map mismatch, push, drift report, and the DONE gate; skill and CLI tables updated; site version **v2.2.0**.
- **`illuminate/http`** added to `require` — the tracker drivers use Laravel's HTTP client.

## [2.1.2] - 2026-07-26

### Added

- **Context estimate (Zoey)** — every skill posts one-line rough loaded-context estimate at start and end (`chars/4`, nearest 0.5k); canonical rule in `shared-runtime` → **Output Economy → Context estimate**; pointed from Boost guidelines.

## [2.1.1] - 2026-07-26

### Changed

- **`larapilot-settings` AskQuestion copy** — prompts and option labels spell out trade-offs instead of cryptic one-liners (especially backlog: same FR coverage, different slicing — journey vs capability vs per-FR). Effort, git mode, testing, and auto-approve labels clarified the same way.

## [2.1.0] - 2026-07-26

### Added

- **`settings.backlog`** — `LEAN` | `STANDARD` | `GRANULAR` (default `STANDARD`): explicit control over spec/epic granularity in `larapilot-spec`, `larapilot-feature`, and `larapilot-bug`. Exposed on `config-show` as `data.settings.backlog`; persisted via `/larapilot-settings` or `larapilot:settings-set --backlog=…`.
- **Epic consolidation rule (shared runtime)** — reuse existing epics from `spec-list` before proposing a new `EP-XXX`; new epic only for a genuinely new product area (guideline: 5–8 epics per product); fix specs reuse the existing Maintenance epic.
- **`LARAPILOT_API_TOKEN`** — optional shared token for `/larapilot/api/*` (bearer or `X-Larapilot-Token`); when unset, API **writes** are refused outside local/development/testing environments. Strongly recommended on staging.
- **Workflow guards** — `larapilot:spec-review` blocks with incomplete plan tasks; `larapilot:spec-approve` blocks with open `[blocks-merge]` feedback or incomplete tasks. Both accept `--force`.
- **`larapilot:update --preserve-design-systems`** — keep local `.larapilot/design-systems/` customizations; the command now states when design systems are overwritten and warns about settings keys missing from `config.yaml` after an upgrade.
- **`larapilot:doctor`** — new checks (`task_templates`, `design_systems`, `settings_valid`), `settings_missing_keys` drift report, and `--human` table output (also on `larapilot:metrics`).
- **Runtime packs** — `shared-runtime.md` is now a slim always-on core; phase content moved to `runtime-discovery.md`, `runtime-delivery.md`, `runtime-ux.md`, `runtime-ship.md`, `runtime-ops.md` (copied on install/update; each skill loads only its packs, cutting per-skill prompt tokens sharply).

### Changed

- **Backlog granularity defaults** — specs are now **journey-level by default**: one spec per demonstrable user capability, with related FRs merged (each cited as `Traces to: FR-XXX`) and Laravel seams (models, controllers, policies, UI, API resources) planned as `TASK-NN` in `/larapilot-plan` instead of separate specs. The previous fine-grained behavior (one spec per FR, seam / Filament per-entity / i18n per-locale splits) remains available via `settings.backlog: GRANULAR`.
- **Full Product / Enterprise bootstrap** — still covers every FR, but spec count follows `settings.backlog` instead of the fixed "one spec per FR; multi-epic backlog expected" rule.
- **`larapilot-settings`** — new Backlog question (Mark) in Round 1; Testing and Auto-approve move to Round 2.
- **`larapilot:metrics`** now merges plan/task metrics (`total_tasks`, `done_tasks`, `task_completion_rate`, `specs_with_plans`) into the envelope.
- **API feedback summaries** (board and spec list) are counts-only; full entries stay on the spec detail endpoint. OpenAPI schema updated.
- **Diagnostics** honor `LARAPILOT_DIAGNOSTICS_ENABLED=false` on CLI and MCP too (previously HTTP only), and redaction also covers JWTs, cookie headers, `base64:` secrets, and PEM key material.
- **Config stub** now lists every configurable path (`review`, `security`, `launch`, `support`, `internal_feedback`).

### Fixed

- **CSRF exemption on the JSON API** did not match the `PreventRequestForgery` middleware registered by newer Laravel versions; scripted `POST /comments` requests failed with 419.
- **`spec-list` summary `titles`** collapsed to an empty map when any backlog entry lacked a `code`.
- **`spec-delete`** (service layer) now removes the spec's internal-feedback file as well.
- **Task commit auto-link** no longer falls back to a commit whose subject references a _different_ spec code.
- **Mockup assets route** now honors its own `mockup_assets_route` config instead of the `mockups_route` one.
- **Concurrency** — backlog, plan, and internal-feedback read-modify-write cycles now run under an advisory file lock, so parallel agents can't drop each other's updates.

## [2.0.0] - 2026-07-24

### Added

- **Frontend Topology (inception)** — John + Joe ask `Laravel-coupled` | `SPA-in-Laravel` | `API + external frontend` before the admin-panel route; recorded in the PRD.
- **`/larapilot-frontend-companion`** — skill for an external frontend repo to pull/mirror the shared PRD (and optional product OpenAPI) from Laravel.
- **`GET /larapilot/api/companion`** — companion artifact bundle (PRD, parsed topology, sync instructions); OpenAPI updated.
- **`larapilot:companion-export`** — CLI export of the same bundle (optional `--file=` / `--api-base=`); allowed via MCP `RunArtisanTool`.
- **`larapilot:diagnostics`** — read-only runtime snapshot (app status, health checks, redacted Laravel log tail) for bug triage.
- **MCP `diagnostics` tool** — same snapshot for editors; also allowed via `RunArtisanTool` as `larapilot:diagnostics`.
- **`GET /larapilot/api/diagnostics`** — read-only app status, health checks, and redacted log tail for bug triage; documented in README and docs site (API + CLI + MCP).
- **`/larapilot-bug` + shared-runtime** — optional diagnostics step during bug intake.

### Changed

- **Shared runtime, inception skill, Boost guidelines** — Frontend Topology policy, companion sync rules, and Vendor & Package Policy ordering (topology before panel route).
- **README + docs site** — document topology choices, companion skill, companion API/CLI, diagnostics (API + CLI + MCP), a **Frontend companion** deep dive, and a fifth walkthrough example; site version **v2.0.0**.

## [1.9.1] - 2026-07-21

### Changed

- **Quality bar for John / Alex / Robert** — Architecture and development personas **MUST** follow **SOLID**; architecture, development, and review **MUST** prevent and check **N+1** queries (eager loading, indexes, chunking). Also require fail-fast validation, policy-level auth, transactions on multi-writes, and idempotent jobs/webhooks. Documented in `shared-runtime.md`, plan/implement/review/inception skills, and Boost guidelines.
- **Docs site** — v1.9.1 release note; persona phase copy for John, Alex, and Robert reflects the SOLID / N+1 quality bar.

## [1.9.0] - 2026-07-17

### Added

- **`/larapilot-settings`** — AskQuestion skill to persist project settings in `.larapilot/config.yaml`.
- **`larapilot:settings-set`** — CLI to write `settings.effort`, `settings.git_mode`, and `settings.testing` (exposed on `config-show` as `data.settings`).
- **Project settings defaults** — `effort: STANDARD`, `git_mode: GITFLOW`, `testing: NORMAL`, `auto_approve: NO`.
- **`settings.auto_approve`** — `YES`/`NO` (default `NO`). When `YES`, `/larapilot-autopilot` may call `spec-approve` after implement without waiting for a human verdict.

### Changed

- **Git discipline** — automatic push + remote PR is no longer implied by Gitflow. Use `git_mode: GITFLOW_PUSH` for the previous push-after-each-task behavior; default `GITFLOW` keeps branches/commits/PR prep local.
- **Testing bar** — default is now `NORMAL` (standard Pest/feature/policy tests **without** Playwright/Dusk/E2E). Full browser/viewport/E2E suite requires `testing: BEST`.
- **Effort modes** — `ECO` reduces tokens (**never spawn sub-agents**; **defers documentation** except **OpenAPI** when APIs change; no README/PDF/diagram theater; skips deep reviews/E2E); `MAX` forces deep passes on every flow.
- **Shared runtime, task templates, plan/implement/review skills, Boost guidelines** — honor `data.settings` throughout.

## [1.8.2] - 2026-07-15

### Added

- **`POST /larapilot/api/specs/{code}/comments`** — append internal feedback via JSON (`author`, `message`, optional `blocks_merge`); returns updated feedback snapshot. OpenAPI updated.

### Changed

- **Dashboard board** — comment and blocking counts shown as pill badges with icons (alongside the mockup indicator).
- **Comment form** — footer stacks blocking checkbox, log path, and blocking count for a cleaner compact layout.
- **Workflow API GET responses** — board, spec list, and spec detail now include full `feedback.entries` and `mockups.screens` (absolute preview URLs when browsable) on each user story; spec detail also embeds both on the nested `spec` object.

## [1.8.1] - 2026-07-15

### Changed

- **Internal feedback dashboard** — comment list uses task-style accordions with author, date, status, and a closed-state preview; blocking comments show a prominent **Needs rework** badge.
- **Comment form** — Author and Comment are required (no pre-filled author); simple visual Markdown toolbar with live preview; log path, blocking checkbox, and submit control on one compact footer row.
- **Filament design system** — default primary palette is **slate** (not amber/orange) in `tokens.css` and packaged HTML mockups.

## [1.8.0] - 2026-07-15

### Added

- **Internal feedback on user stories** — PM and dev comments persist as append-only markdown in `.larapilot/internal-feedback/{code}.md`, visible on the workflow dashboard and JSON API until the spec reaches **DONE**.
- **`larapilot:spec-comment`** — append a comment from the CLI (`--author`, `--message`, optional `--blocks-merge`).
- **Dashboard comment form** — post comments from spec detail (dev/staging only); blocking comments flagged with `[blocks-merge]`.
- **`--include-feedback` on `spec-request-changes`** — promotes blocking internal comments into `## Rework Feedback` when sending a spec back to TODO.
- **`LARAPILOT_COMMENTS_ENABLED`** — env toggle (default `true`) to enable or disable comments globally via `config/larapilot.php`.

### Fixed

- **Mockup asset resolution** — `filament-tokens.css` (and other `{system}-tokens.css` aliases) now resolve to packaged design-system `tokens.css`; orphan requests like `/mockups/filament-tokens.css` work when the browser resolves parent-relative paths incorrectly.
- **Brand assets in mockups** — `logo.svg`, `favicon.svg`, and similar files are found in nested mockup folders; `srcset`, inline `style url()`, and CSS `url()` references are rewritten to working preview URLs.
- **Design-system paths** — references to `.larapilot/design-systems/{system}/…` in mockup HTML resolve to `/mockup-assets/design-systems/…`.
- **`spec-request-changes`** — now records `status_history` via `SpecService::requestChanges()`.

## [1.7.3] - 2026-07-15

### Added

- **Dashboard mockup linking** — when `/larapilot-design` produced HTML in `.larapilot/mockups/{spec}/`, the workflow dashboard and JSON API now surface it on the board (indicator) and spec detail (embedded preview iframe, screen links, artifact path). Served via the existing dev-only `/mockups/{spec}` route — no storage symlink required.
- **`MockupService`** — discovers HTML screens per spec code and builds preview URLs when the mockup route is browsable.

### Changed

- **Workflow API & OpenAPI** — `mockups` summary on board/spec list items; full `mockups` object (screens, entry URL) on spec detail.
- **Mockup asset serving** — HTML mockups rewrite relative `tokens.css` and sibling asset paths to working URLs; packaged design-system files are served at `/mockup-assets/design-systems/` (dev/staging only) so screens copied from `design-systems/*/html/` render with CSS in the dashboard iframe and `/mockups/{spec}` preview.
- **Docs site** — v1.7.3 release note and dashboard spec-detail copy for mockup preview.

## [1.7.2] - 2026-07-15

Website version update and minor fixies.

## [1.7.2] - 2026-07-15

### Added

- **Bootstrap 5 design reference** — packaged reference at `resources/larapilot/design-systems/bootstrap-5/` with `tokens.css`, `components.md`, `sources.md`, and **6 static HTML screens** (landing, dashboard, login, settings, components). Copied to `.larapilot/design-systems/` on install/update.
- **Tailwind CSS design reference** — packaged reference at `resources/larapilot/design-systems/tailwind/` with `tokens.css`, `components.md`, `sources.md`, and **6 static HTML screens** (landing, dashboard, login, settings, components). Copied on install/update.
- **AdminLTE design reference** — packaged reference at `resources/larapilot/design-systems/adminlte/` derived from [AdminLTE 4](https://adminlte.io/) (Bootstrap 5.3 admin template). Includes `tokens.css`, `components.md`, `sources.md`, and **6 static HTML screens** (dashboard, resource list, login, settings, components). Copied on install/update.

### Changed

- **Filament design system accuracy** — sidebar now matches Filament v3 default (light background, subtle primary active state, header strip) instead of the incorrect dark sidebar; updated `tokens.css`, `components.md`, and all packaged HTML shells.
- **Starter Kit tokens** — added missing `.sk-badge--destructive` variant.
- **`shared-runtime.md`**, **`larapilot-design`**, **`core.blade.php`**, **`InstallCommand`**, **`ConfigService`** — document all five packaged design systems (Filament, Starter Kit, Bootstrap 5, Tailwind, AdminLTE).
- **Persona profile refinements** — Joe (design system with Elise, design → implement → review), Albert (baseline technical docs always + extended scope per spec approval), Alex (FE/BE integration per Andrew/Joe, Jack when infra), Aurora (SaaS economics, storage/compute sizing, proactive cost optimization), Robert + Sabrine (refactoring/porting review gate), Emily + Marika (typo/translation consistency in review), Anne (device coverage + manual test handoff to humans).
- **Docs site** — v1.7.2 release highlights, expanded `/larapilot-design` copy, and persona phase text for review and design-system ownership.

## [1.7.1] - 2026-07-15

### Added

- **New personas — Albert, Ricky, Zoey; Joe scope narrowed to web frontend**
    - **📝 Albert** (Tech Writer) — technical docs, OpenAPI/Swagger, draw.io/Mermaid diagrams, runbooks, PDF client manuals (EN default; localized with Emily).
    - **📱 Ricky** (App Developer) — inherits mobile/native/hybrid scope from Joe: Flutter, React Native, Capacitor, device APIs (camera, mic, sensors, GPS, Bluetooth, NFC/RFID), store release.
    - **🤖 Zoey** (AI Guru) — cross-cutting prompt economy, sub-agent orchestration, session/credit risk; active in every skill.
    - **✨ Joe** (Frontend Expert) — web frontend only: visual impact, JS, Three.js animations, client performance (mobile scope → Ricky).
    - Updated `shared-runtime.md`, all affected skills, `core.blade.php`, `config/larapilot.php`, and docs (`team-grid` 3 columns for 27 personas).

## [1.7.0] - 2026-07-15

### Added

- **Workflow JSON API** — read-only REST endpoints under `/larapilot/api/` (same access rules as the dashboard): `GET /board` (full Kanban snapshot), `GET /specs` (optional `?status=` filter), `GET /specs/{code}` (spec + plan + tasks), `GET /prd`. OpenAPI 3.1 spec at `/larapilot/api/openapi.json` and Swagger UI at `/larapilot/api/docs`, linked from the dashboard nav. Documented in `docs/index.html` (`#api`, `#dashboard`).
- **`/larapilot-feature`** — mini-inception for one new enhancement on an existing project: interactive AskQuestion rounds (MoSCoW, FR traceability, mockup-first, legacy touch), optional PRD `FR-XXX` sync, spec via `spec-add`. Mark + Tom lead; Sabrine/John/Andrew join when relevant.
- **`/larapilot-bug`** — Sophia-led bug triage with interactive intake: severity, environment, security, routing to `spec-add` (fix spec) or `spec-request-changes` (rework); logs to `{paths.support}/intake.md`; Critical production → `hotfix/*` note.
- **Legacy folder — proactive refactor proposal in inception** — when `.larapilot/legacy/` has content, Mark (with Sabrine) asks via AskQuestion whether to pursue legacy rewrite/port before deep discovery.
- **Sabrine — expanded expertise** — content scraping/extraction, DB migration, and assets porting (legacy → new); updated across `shared-runtime.md`, inception/spec/plan skills, `core.blade.php`, and `legacy/README.md`.
- **Docs — feature & bug walkthroughs** — `docs/index.html#examples-incremental` with full interactive examples for `/larapilot-feature "Add PDF export for invoices"` and `/larapilot-bug "SSO login fails on Safari"`.
- **PRD Living Document** — selective PRD updates (features + requirement gaps only); `## PRD Revision History`; bugs/rework/hotfixes stay in specs + `support/intake.md`. Documented in `shared-runtime.md`, `larapilot-feature`, `larapilot-bug`, `larapilot-review`, `larapilot-spec`, inception template, `core.blade.php`, and docs.

- **New personas — Marika, Sabrine, Andrew, Joe**
    - **✍️ Marika** (Copywriter) — creates and reviews website & application copy in any tone; maps legacy content during porting.
    - **🔄 Sabrine** (Legacy Porting Specialist) — leads legacy analysis, **content scraping**, **DB & assets porting**, content/feature inventory, parity matrix, porting proposals, and review parity checks.
    - **� Andrew** (Laravel Expert) — Laravel & ecosystem best practices from laravel.com, Laracasts, Filament, Spatie, Laravel Daily, Filament Examples, Laravel.io, Laravel News, and other authoritative sources.
    - **✨ Joe** (Frontend Expert) — visual impact, JS frontend, Three.js animations, API integration, client-side performance.
    - Updated `shared-runtime.md`, all affected skills, `core.blade.php`, `legacy/README.md`, and docs.

## [1.6.1] - 2026-07-12

### Added

- **MoSCoW prioritization on Functional Requirements** — each `### FR-XXX` in the PRD now carries `**MoSCoW:** Must | Should | Could | Won't`. Mark assigns tags during inception; `larapilot-spec` uses them as the primary input for bootstrap/deferral (with default backlog priority mapping). Documented in `shared-runtime.md`, `larapilot-inception`, `larapilot-spec`, and `core.blade.php`.

## [1.6.0] - 2026-07-11

### Added

- **Filament design reference for admin mockups** — packaged reference at `resources/larapilot/design-systems/filament/` merged from two Figma community kits: [Design System](https://www.figma.com/community/file/1413822581847485668/filament-3-design-system) (Giovanni Zanin) and [UI Kit (Free)](https://www.figma.com/community/file/1417716904167561805/filament-3-free) (VhiWEB). Includes `figma-sources.md`, `tokens.css`, `components.md`, and **17 static HTML screens** in `html/`. Copied to `.larapilot/design-systems/` on install/update. New config path `paths.design_systems`.

- **Laravel Starter Kits design reference for authenticated app mockups** — packaged reference at `resources/larapilot/design-systems/starter-kit/` derived from the [official Laravel starter kits](https://laravel.com/starter-kits). Includes `sources.md`, `tokens.css` (shadcn oklch variables from react-starter-kit), `components.md`, and **7 static HTML screens** in `html/`. Copied to `.larapilot/design-systems/` on install/update.

- **Client materials intake** — new config path `paths.client_materials` (`.larapilot/client-materials/`): structured folder for pre-existing documentation, analysis, briefs, and client-provided materials. Created on install with README stub. **All skills** must read and honor client materials alongside the PRD; inception cross-checks them in the interview and asks clarifying questions when needed.

- **Legacy rewrite & porting** — new config path `paths.legacy` (`.larapilot/legacy/`): holds legacy codebase snapshots, schema dumps, and migration notes for rewrite/port projects. Skills enforce **zero feature and data loss** unless explicitly scoped out in the PRD; parity matrix in `{paths.research}/legacy-parity.md`; bootstrap backlog with migration specs first.

- **Reference products & Sebastian deepsearch** — new config path `paths.research` (`.larapilot/research/` with `reference-products/` subfolder). During inception, Sebastian asks for competitor/inspiration URLs when useful and runs **deepsearch** (WebSearch/WebFetch) — persisting feature, UX, and design findings per product. Reports feed PRD, spec, design, and plan skills.

- **`ConfigService::ensureIntakeReadmes()`** — writes README stubs into intake folders on install when missing (preserves user content on update).

- **`.gitkeep` in workspace directories** — `ensureGitkeeps()` writes an empty `.gitkeep` in every Larapilot scaffold folder (including `specs/`, `plans/`, `mockups/`, all `docs/*` subfolders, intake paths, `research/reference-products/`, and `brand/`) so empty directories are tracked by Git.

### Changed

- **`larapilot-inception`** — workflow step 0 scans client materials and legacy folders; Sebastian deepsearch + reference-product AskQuestion; PRD template adds **Project Origin**, **Reference Products**, and **Legacy parity** sections.

- **Downstream skills** (`spec`, `plan`, `implement`, `design`) — mandatory consultation of client materials, legacy, and research paths; legacy parity and migration verification in plan/implement; Elise reads reference-product research for design patterns.

- **`shared-runtime.md`**, **`core.blade.php`**, **`config/larapilot.php`**, **`config.yaml.stub`**, **`InstallCommand`**, **`larapilot-design`** — document Filament mockup design system and scaffold `paths.design_systems`.

- **Authenticated app UI route** — panel choice expanded from Filament vs custom to **Filament vs [Laravel Starter Kits](https://laravel.com/starter-kits) (Livewire/React/Vue/Svelte) vs custom** across `shared-runtime.md`, `core.blade.php`, and inception/spec/plan/design/implement skills. Packaged Starter Kit mockup design system (`starter-kit/`) with tokens and HTML screens; Elise must use it when the PRD chose a kit variant.

## [1.5.1] - 2026-07-10

### Changed

- **Dashboard — board header metrics** — removed the **Story points** and **Subtasks** summary cards (including `X% delivered` and `Y% complete` completion rates). The board header now shows only the primary backlog KPIs: total specs, done, completion %, and WIP. Per-spec story-point badges, subtask progress bars (`done/total`), and per-column SP totals on the Kanban are unchanged.

- **Dashboard — Kanban UX** — priority tags are color-coded (**CRITICAL/HIGH** red, **MEDIUM** orange, **LOW** green). Column headers show only spec count and total SP (blue pill badge, same style as spec cards); per-column `x/y tasks` removed. On viewports ≤768px the board scrolls horizontally as swipeable columns instead of squeezing into a five-column grid.

- **Dashboard — header copy** — removed “(dev only)” from the topbar subtitle; availability is still indicated in the footer note.

## [1.5.0] - 2026-07-10

### Added

- **`GitService`** — resolves git commits for workflow artifacts: auto-detects task commits from Conventional Commit subjects (`feat(US-XXX): TASK-NN …`), merge commits for spec approval (merge/PR messages referencing the spec code), and builds GitHub commit URLs from `origin` remotes. Registered in `LarapilotServiceProvider`; covered by `tests/Feature/GitServiceTest.php`.

- **Git-linked workflow CLI** — `larapilot:task-done` and `larapilot:spec-approve` accept optional `--commit=`; when omitted, the most recent matching commit is auto-detected from git history. Task plans persist a `commit` object on DONE tasks; approved specs persist `merge_commit` in `backlog.yaml`. JSON envelopes return `commit` / `merge_commit` metadata.

- **Dashboard — delivery metrics & traceability** — board shows **story points** (done/total, completion %) and **subtask progress** (done/total tasks, per-spec progress bars, per-column SP/task totals). Spec cards and detail pages show **merge commit** links when a spec is DONE; task accordions show linked commit SHA, subject, and remote URL. Spec detail tasks use exclusive `<details>` accordions with `@stack('scripts')` in the layout.

- **Story-point metrics in `SpecService` / `PlanService`** — `metrics()` now includes `total_points`, `done_points`, `points_completion_rate`, `total_tasks`, `done_tasks`, `task_completion_rate`, and `specs_with_plans`; `DashboardService` merges spec and plan metrics and enriches board cards with per-spec `tasks` progress.

- **Test helpers** — `initTestGitRepository()` in `tests/Pest.php` for feature tests that exercise git commit resolution.

### Changed

- **Local development environment** — Sail/Docker is no longer the assumed local stack. **Jack** now **asks the user** via AskQuestion (Sail, Herd, not defined yet, or other), recommending the best fit for team, OS, and required services. The choice is recorded in the PRD (`## Technical Architecture`); `larapilot-spec`/`larapilot-plan`/`larapilot-implement` honor it (and ask when missing) — Sail/Herd scaffold tasks are planned only when explicitly chosen. Updated `shared-runtime.md`, `larapilot-inception`, `larapilot-plan`, `larapilot-implement`, `larapilot-spec`, `task-templates.md`, and `core.blade.php`.

- **Infrastructure & deploy** — Cipi, Cloudflare, and AWS are no longer assumed defaults. **Jack** now **asks the user** via AskQuestion for **deploy platform**, **edge/CDN/WAF**, and **cloud/compute** (recommending Cloudflare for public edge and AWS for compute/data when feasible). Choices are recorded in the PRD; `larapilot-spec`/`larapilot-plan`/`larapilot-implement`/`larapilot-ship` honor them (and ask when missing) — platform-specific scaffold tasks run only for explicitly chosen targets. Updated `shared-runtime.md`, all affected skills, `core.blade.php`, and `larapilot-ship`.

- **`larapilot:spec-approve`** — approval logic moved to `SpecService::approve()` (checklist tick, status transition, rework reset, merge-commit link) instead of inline command handling.

## [1.4.0] - 2026-07-09

### Added

- **New personas — Matt, Oliver, Sophia, Emily**
    - **🔗 Matt** (Integration Manager) — hands-on API & third-party service delivery with Alex, John, Elise; Sebastian proposes, Matt wires.
    - **🎯 Oliver** (Ethical Hacker) — red-team assessments before ship; reports findings to Lars.
    - **🎧 Sophia** (Support Manager) — post-ship bug intake/triage, maintenance backlog, docs & software updates with Lars.
    - **🌍 Emily** (Translator) — multilingual UI, currency, timezones, country-target culture with Violet.
    - New `paths.support` (`.larapilot/docs/support/`); security folder holds Lars OWASP + Oliver red-team reports.
    - Updated `shared-runtime.md`, all skills, `config/larapilot.php`, `core.blade.php`, README.

- **Workflow dashboard** — dev-only read-only UI at `/larapilot` (board, PRD viewer, spec/task detail). Disabled in production; configure with `LARAPILOT_DASHBOARD_ROUTE`.

- **Task body templates** — new `.larapilot/task-templates.md` (published on install/update): TASK-00 Git bootstrap, entity/non-entity/test/fix templates with `## Git Deliverables` and `## Test Data` sections; `larapilot-plan` and `larapilot-implement` reference it; `SharedRuntime::refresh()` copies all packaged docs.

### Changed

- **Project Kind — inception interview branches** — Mark now opens discovery with **AskQuestion** for `Personal`, `Website`, or `Application`, switching persona depth and follow-up questions (website type, delivery target, multi-tenancy). Recorded in PRD `## MVP Scope`; downstream skills (`spec`, `design`, `ship`) read it. Updated `shared-runtime.md`, `larapilot-inception`, `larapilot-spec`, README, and docs.

- **Alex — factories, seeders & strict Gitflow** — Alex must create/update Eloquent factories (domain-meaningful Faker data, states, relationships) and keep seeders (`DatabaseSeeder` + dedicated seeders) producing a coherent demo dataset; updates ship in the same task as model/migration changes with `migrate:fresh --seed` verification. **Git discipline** is now non-negotiable: one atomic Conventional Commit per completed task or enhancement, push after each task, and open/update an internal PR toward `develop` (Robert blocks handoff on violation). Updated `shared-runtime.md`, `larapilot-plan`, `larapilot-implement`, `larapilot-review`, `core.blade.php`, and README.

- **Mobile First — Elise & Anne** — UI design and tests must follow **Mobile First**: smallest viewport first (320–375 px), progressive desktop enhancement without neglecting large screens; extremely navigable and simple on any device/resolution. Elise documents breakpoint/nav contract in mockup README; Anne plans and runs multi-viewport tests (375 / 768 / 1280 px minimum, mobile nav, axe at mobile). Updated `shared-runtime.md`, `larapilot-design`, `larapilot-plan`, `larapilot-implement`, `larapilot-inception`, `larapilot-review`, `core.blade.php`, and README.

- **Vendor & Package Policy (Filament)** — Filament is no longer the assumed "preferred route" for admin/control panels. The team now **explicitly asks the user** (Filament vs custom panel) via AskQuestion, recommending the best-fit technology for the specific case and, above all, the option closest to the project mockups. The choice is recorded in the PRD (`## Technical Architecture`); `larapilot-spec`/`larapilot-plan` honor it (and ask when missing), `larapilot-implement` never introduces Filament on its own, and `larapilot-design` mockups no longer presuppose Filament's look — updated across `shared-runtime.md`, `core.blade.php`, all affected skills, and the README.

## [1.3.0] - 2026-07-09

### Added

- **Output Economy** in `shared-runtime.md` — per-phase brevity rules for chat and status (drop filler, keep persona labels and AskQuestion intact; artifacts, compliance, and security NO-GO rationale stay complete).
- **Sub-agents (editor-agnostic)** in `shared-runtime.md` — optional readonly sub-agents on any editor with a sub-agent tool (Cursor Task, Claude Code Agent, …), with inline fallback when none exists: codebase explore during plan (large codebases); code review + security review in parallel during implement Phase 2; parent owns CLI and writes `{paths.review}/{code}.md` before handoff.
- **`paths.review` config path** (default `.larapilot/docs/review/`) — registered in `config/larapilot.php`, exposed by `config-show`, and created by `ensureDirectories()` like the other docs paths.
- **Checklist auto-tick** — `task-done` now marks the task's `- [ ]` completion criteria as `- [x]` in the plan body; `spec-approve` ticks the spec's acceptance criteria on human approval. Artifact checkboxes reflect real progress without manual YAML edits.

### Changed

- All **`/larapilot-*` skills** — each skill references the matching Output Economy level (`inception`: clarity first; `spec`/`design`: moderate; `plan`: split chat vs artifact; `implement`/`review`: high; `ship`: structured terse; `autopilot`: minimal progress lines).
- **`larapilot-plan`** — optional explore sub-agent in Stage 1 for codebase mapping before writing the plan (inline fallback without a sub-agent tool).
- **`larapilot-implement`** — Phase 2 launches Robert (code review) and Lars (security review) as parallel readonly sub-agents, or inline when the editor has none; parent merges findings, fixes Critical/High, persists `{paths.review}/{code}.md`; handoff before `spec-review` capped at ~10 lines unless blockers need detail.
- **`larapilot-review`** — checklist gate (criteria, evidence, risks, verdict); no diff narration; reads `{paths.review}/{code}.md` from implement when present.
- **`larapilot-autopilot`** — one-line progress report per spec; explicit ban on spawning sub-agents in batch mode.
- **`core.blade.php`** — Boost guidelines summarize output economy and sub-agent policy alongside existing Larapilot policies.
- **README** — sub-agents section under Larapilot + Boost; implement step documents parallel review sub-agents.

## [1.2.0] - 2026-07-09

### Added

- **Laravel Scaffolding Defaults** in `shared-runtime.md` and Boost guidelines — security baseline (Fortify 2FA, `Password::defaults()` with `uncompromised()`, UUID primary keys, Argon2id, Laravel Socialite + Socialite Providers for SSO), local dev (Laravel Sail preferred, Herd alternative, [127001.it](https://127001.it/) wildcard URLs), and an optional-integrations matrix (mainstream SaaS plus self-hosted: [Aikido](https://www.aikido.dev/), [checkpoint](https://github.com/andreapollastri/checkpoint), [newsletter](https://github.com/andreapollastri/newsletter), [indiestats](https://github.com/andreapollastri/indiestats), [boogle](https://github.com/andreapollastri/boogle), [johnny](https://github.com/andreapollastri/johnny)).
- **Architecture Standards** (John) — scalable product depth per delivery target; queues/jobs, structured logging, service/DTO boundaries, minimal technical debt, OpenAPI/Swagger and README kept current.
- **Multi-tenancy Architecture** (John) — mandatory pros/cons comparison across patterns: distributed monolith (one repo, N deploys, custom subdomains, optional central SSO), row-level `tenant_id`, database-per-tenant, schema-per-tenant, and package-driven (stancl/tenancy, Spatie multitenancy).
- **Development & Delivery Standards** (Jack, Robert, Anne, Lars) — Gitflow (`main`, `develop`, `feature/*`, `release/*`, `hotfix/*`), SemVer + `CHANGELOG.md` (Keep a Changelog), `public/.well-known/security.txt` + root `SECURITY.md`, minimum CI/CD gates (Pint, Pest, `composer audit`, checkpoint), and testing bars scaled to delivery target.
- **Security budget** (Aurora + Lars + Violet) — security spend is never the first cost cut; Lars and Violet review tooling and architecture against cybersecurity best practice and applicable regulations.
- **Infrastructure & Cloud** (Jack + Aurora) — **Cloudflare** preferred for DNS/CDN/WAF (alternatives: AWS WAF + CloudFront, Bunny, Akamai, Fastly); AWS compute step-by-step when budget allows; **DigitalOcean** alternative; **Hetzner** and **OVH** for EU residency; observability always proposed (Laravel Nightwatch, AWS CloudWatch, or alternatives).
- **Marketing & Growth** (Lauren + Emma + Elise + Aurora) — newsletter, campaigns, and SEM within budget; tasks baked into plan/implement, not deferred to ship only.
- **Privacy & Legal Compliance** (Violet) — expanded surface: cookie/ToS policies, anonymization, opt-out, log retention, subprocessors, data-subject rights, and digital accessibility regulations.
- **UX & Frontend Design** (Elise) — Laravel-aligned stack preference (Blade → Livewire → Tailwind → Bootstrap → Vue → Flux/Filament); default Nordic minimal aesthetic; **dark + light mode** unless explicitly opted out.
- **Accessibility** (Elise + Emma + Violet) — WCAG 2.2 Level AA from design through ship; Emma covers semantic SEO overlap and Lighthouse Accessibility ≥ 90; Violet covers EAA, EN 301 549, Legge Stanca, ADA, and accessibility statement pages when required.
- **SEO Structure & Discoverability** (Emma) — URL conventions, breadcrumbs with JSON-LD, and mandatory **`robots.txt`**, **`sitemap.xml`**, and **`llms.txt`** kept updated with every public route change.
- **Brand identity & assets** (Elise → Lauren) — when the client provides no artwork, Elise creates **`favicon.svg`**, logo (SVG), coordinated brand imagery, OG/social PNG (1200×630), and apple-touch-icon; Lauren applies them to distribution and meta tags.

### Changed

- Persona roles updated across `shared-runtime.md`, README, and skills — John (multi-tenancy, APIs), Jack (Gitflow, CI/CD, Cloudflare, observability), Lars (`security.txt`, pipeline gates), Anne (Pest/CI test gates), Robert (branch hygiene), Emma (structural SEO + a11y overlap), Elise (Laravel UI stack, WCAG, brand assets), Lauren (marketing + Elise social assets), Violet (EAA/accessibility law).
- **`larapilot-inception`** — PRD template extended with multi-tenancy, development/delivery, SEO/discoverability, UX/frontend, and marketing sections; workflow steps aligned to new policies.
- **`larapilot-plan`** — plans now include Gitflow branch names, semver/CHANGELOG, security files, CI scaffold, Cloudflare/observability, multi-tenancy, accessibility, brand assets, and structural SEO tasks.
- **`larapilot-implement`** — implementation contract covers scaffolding defaults, architecture standards, Gitflow, `security.txt`/`SECURITY.md`, frontend/a11y/SEO deliverables, and multi-tenancy patterns.
- **`larapilot-ship`** — OWASP gate expanded (WAF/CDN, observability live); Emma launch checks include `llms.txt`, breadcrumbs, Lighthouse a11y; Violet checks digital accessibility; Lauren verifies Elise brand/social assets and `favicon.svg`.
- **`larapilot-design`** — rewritten for Laravel stack alignment, WCAG mockup requirements, brand asset deliverables (`favicon.svg`, `logo.svg`, `og-default.png`), and Emma/Violet/Lauren collaboration notes.
- **`larapilot-review`** — Robert presents Gitflow branch hygiene, CHANGELOG/security-file updates, and testing evidence per delivery target.
- **`core.blade.php`** — Boost guidelines summarize scaffolding defaults, brand assets, and key policies for all Laravel work.
- **README** — Team policies section documents architecture standards, security budget, cloud/edge/observability, marketing, privacy/legal, UX/frontend, and brand assets.

## [1.1.0] - 2026-07-09

### Added

- **`larapilot:update` command** — one-step refresh after a package upgrade: rewrites `.larapilot/shared-runtime.md` from the packaged copy and re-runs `boost:update` to republish guidelines and the `/larapilot-*` skills, without ever touching `.larapilot/config.yaml`. `--skip-boost` refreshes the runtime only. Suitable for Composer `post-update-cmd` hooks (documented in README and site docs).
- **Budget Sensitivity** (`Tracked` | `Relaxed`): during inception Aurora asks whether budget should drive decisions; `Relaxed` excludes budget evaluation while keeping loosened business validation (short advisories on lock-in and hard-to-reverse costs, no cost-based vetoes). Persisted in the PRD under `## Technical Architecture` and honored by the plan and ship skills.
- **Vendor & Package Policy** in the shared runtime: Laravel built-ins/first-party → Spatie packages (preferred third-party source) → Filament and its plugins (preferred route for admin/control panels) → other vetted vendors, with a mandatory maintenance/compatibility/security check (`composer audit`) before any `composer require`. Referenced by the inception, spec, plan, design, and implement skills.

### Changed

- `larapilot:install` no longer refreshes the shared runtime on already-installed projects: it now fails fast with a hint pointing to `larapilot:update` (the dedicated refresh path) or `--force`. The 1.0.0 refresh-on-rerun behavior moved to `larapilot:update`, which exits `0` so it can run in scripts.
- Sebastian (Innovator) now **must propose competitor data porting** whenever comparable products exist: concrete import paths for users switching from rival products (CSV/API importers, onboarding flows) plus lock-in-free export — promoted to Functional Requirements and first-class backlog specs. Docs clarified accordingly (was previously an ambiguous "import/export opportunities").

## [1.0.0] - 2026-07-08

### Added

- Personas **Benjamin** (Business Consultant), **Sebastian** (Innovator), **Aurora** (FinOps), and **Violet** (Legal Expert).
- **Delivery target** selection in inception (`MVP`, `V1 Complete`, `Full Product`, `Enterprise`) — Mark asks early via AskQuestion; MVP is the default lens, not a hard ceiling.
- Plan skill: Emma and Lauren join for public-facing specs (SEO, Analytics, and OG/share tasks baked into plans, not deferred to ship).
- `larapilot:install` always refreshes `.larapilot/shared-runtime.md`, including on already-installed projects, without resetting `config.yaml`.

### Changed

- Emma expanded to **SEO & Web Performance Specialist** (Analytics, tracking events, Lighthouse targets).
- Inception, plan, implement, review, ship, autopilot, and design skills aligned to delivery target and the expanded persona roster.
- Shared runtime: delivery target policy, persona guidance, and public-site / GDPR notes.
- Install command writes shared runtime before the already-installed check and reports when only the runtime doc was refreshed.

## [0.3.0] - 2026-07-08

### Added

- `/larapilot-ship` skill — OWASP security gate, multi-platform deploy (Cipi preferred, Forge, Laravel Cloud, Ploi, Kubernetes, custom), and web launch checks for public sites.
- Personas **Lars** (Security), **Jack** (DevOps), **Emma** (SEO), and **Lauren** (Social Media).
- Config paths for `security` (`.larapilot/docs/security/`) and `launch` (`.larapilot/docs/launch/`).

### Changed

- Requirements Analyst persona renamed from Mark to **Tom** (fixes duplicate name with PM Mark).
- Workflow documented as discovery → backlog → plan → implement → review → **ship**.
- Eight `/larapilot-*` skills published via Boost (was seven).
- Expanded persona roles across discovery, implement, review, plan, and ship skills.
- README and docs site: install steps, MCP config example, workflow table, and ship phase documentation.

## [0.2.0] - 2026-07-08

### Changed

- Discovery interview and skills now require fixed-choice questions to use the editor **AskQuestion** tool instead of plain A/B/C lists in chat.
- Shared runtime documents AskQuestion usage (`allow_multiple`, persona framing in chat vs. options in the wizard).

## [0.1.0] - 2026-07-08

### Added

- Initial release: spec-driven product workflow for Laravel via Laravel Boost (skills, Artisan CLI, MCP server, `.larapilot/` artifacts).
- Seven `/larapilot-*` skills: inception, spec, design, plan, implement, review, autopilot.
- `larapilot:spec-delete` command to remove a spec together with its spec and plan files.
- Workflow transition guards: `spec-start` requires `PLANNED`, `spec-review` requires `IN PROGRESS`, `spec-approve` and `spec-request-changes` require `REVIEW`, and `spec-plan` refuses specs already in `REVIEW` or `DONE`.
- Spec codes are validated everywhere they are written to disk, preventing path traversal via crafted codes.
- Specs added without a status now default to the configured `TODO` status.
- Italian spec section names (`Storia Utente`, `Dimostra`, `Criteri di Accettazione`) are accepted by the validator.
- GitHub Actions CI (Pest across PHP 8.2–8.4 × Laravel 11/12, plus Pint and PHPStan).

### Changed

- Requires PHP `^8.3` and Laravel `^12.41.1|^13.0`; PHP 8.2 and Laravel 11 are no longer supported (the `laravel/boost`/`laravel/mcp` dependency chain cannot resolve on Laravel 11).
- Allows `laravel/boost` `^2.0` alongside `^1.0` — boost 2.x is required for Laravel 13.
- Validation commands (`validate-prd`, `validate-spec`, `validate-plan`) exit with code `2` when validation fails; `spec-add` and `spec-plan` return an error envelope with the findings instead of a success envelope.
- Spec body validation requires marked-up sections (`**User Story**` or `## User Story`) instead of matching plain substrings.
- All backlog, spec, plan, PRD, and project config writes are atomic (temp file + rename).
- Artisan commands and config publishing stay registered when `larapilot.enabled` is `false`, so `larapilot:doctor` can diagnose a disabled install; the MCP server and mockup route remain gated.
- Project config is memoized per process instead of re-parsing `.larapilot/config.yaml` on every access.

### Fixed

- All commands taking arguments (`spec-show`, `spec-plan`, `spec-start`, `spec-review`, `spec-approve`, `spec-request-changes`, `task-done`, `validate-plan`) crashed with a container resolution error because command arguments were type-hinted in `handle()`.
- The mockup controller no longer falls back to serving unresolved paths when `realpath()` fails.
