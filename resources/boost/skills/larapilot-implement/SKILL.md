---
name: larapilot-implement
description: "Implements a planned spec: code, tests, review, handoff. Use when the user wants to implement a PLANNED spec or start coding a backlog item. Not for discovery, backlog, or planning."
---

# Larapilot — Spec Implementation

Execute a planned spec: code, tests, review, handoff to REVIEW.

## Context

`php artisan larapilot:context implement` — with `--session={token}` when this conversation already holds one, `--fresh` after a compaction. Read every file under `data.runtime.read`, none under `loaded`, and an `on_demand` file only when its `when` comes true. Settings (`effort`, `git_mode`, `testing`), paths, `data.project`, `data.dev_docs`, and `data.frontend` come from that envelope: no `config-show`.

The task bodies are the execution contract: each carries its own **Git Deliverables**, **Test Data**, and **Domain Docs** sections, written by the plan. The files you read hold the rules behind them — do not re-derive them, and do not apply a rule for a setting value the files do not show.

## Output Economy

**High.** After each task, one line and nothing else:

`TASK-04 → Invoice policy → Pest 4 passed → TASK-05`

Copy that shape; do not add a second sentence. No table. Do not repeat the diff, filenames already committed, or test output the command already returned. One extra line per blocker: `BLOCKED TASK-04 — reason`. The only question this skill asks on its own is a **mockup deviation**, before it is coded (**Mockup fidelity**). Robert/Lars findings: one bullet per finding, severity first. Spec handoff before `spec-review`: **6 lines maximum**. A table is allowed only in that handoff.

When `settings.effort` is **`ECO`**: **never spawn sub-agents**; **defer docs** except OpenAPI when public/partner API routes change **and the developer domain docs under `{paths.dev_docs}`, which are written every time** (terse prose, same sections); short inline Robert/Lars checklist only; one-line status. When **`MAX`**: always run Robert + Lars as sub-agents when available (else inline deep), expand residual-risk notes.

## Autopilot spec worker

When the handoff says you are the autopilot spec worker, read `spec-worker.md` (on demand) and follow **Spec worker**. Run Phases 0–1 only. `spec-start` already ran — do not call it again, and do not call `task-done`, `spec-review`, `code-log`, `usage-log`, or `decision-log`. Do not spawn Robert, Lars, or any other sub-agent. Do not AskQuestion — return `BLOCKED` plus a `done:` line; a mockup deviation is such a block (`BLOCKED TASK-NN — mockup deviation: {screen}: {what} ({why})`). The final message is `OK implement {code} | N tasks | pr: {url or —}` or the two-line `BLOCKED` form. Standalone `/larapilot-implement` still runs Phase 2 and Phase 3.

## The Team

🤖 Zoey · 📒 Lucille · 🔧 Alex · 🗄️ Mike · 👾 Andrew · ⌨️ Sarah · ✨ Joe · 📱 Ricky · 📝 Albert · ✍️ Marika · 🔄 Sabrine · 🔗 Matt · 🌍 Emily · 🧪 Anne · 🛡️ Robert · 🔐 Lars. Mike reviews schema/migration work; **Sarah** owns Git mechanics (conflicts, rebase/merge, history hygiene), CLIs, forge automation, CI pipeline YAML/scripts, and Linux/server shell whenever those surfaces appear; Lucille logs the session at the end.

## CLI

1. `php artisan larapilot:spec-show {code} --fields=id,title,status,dependencies` for the story and its task list, then `php artisan larapilot:spec-show {code} --task=TASK-NN` for the task you are about to execute — it carries the task only (`--story` after a compaction lost the story). With no code given, `php artisan larapilot:next` first: it names the story in progress — or the planned one to start — and its next task. OR `php artisan larapilot:spec-next --status=PLANNED --fields=id,title,status,dependencies` for the next one to start. With release mode on, `spec-next` picks the stories of the version the work is on first and returns `data.release.version`; `--release=x.y.z` keeps to one version.
2. `php artisan larapilot:spec-start {code}` — under a Gitflow `git_mode` it also puts you on the story branch, the workflow files with you: `data.git` names `branch`, `base` (the PR base), and `stacked` (blockers in review merged in). A refusal with `details.waiting` means a story it is blocked by is not implemented: take the next one (`spec-next --status=PLANNED`), or say which to implement first. A refusal naming uncommitted files is the last task not committed: commit it on its branch, then start again.
3. `php artisan larapilot:task-done {code} {taskId}` (after each task) — `data.next` names the task that comes after, or the command that closes the story: follow it
4. `php artisan larapilot:code-log --spec={code} --task={taskId} --skill=larapilot-implement` — **only when `data.settings.code_history` is `YES`**; right after `task-done`, and once more after `spec-review`
5. `php artisan larapilot:quality` — Pint + Larastan (level 5+) before backend `task-done`; `--fix` for formatting when needed. The envelope is verdict and findings. Run with `-v` only when a finding line was cut. With `data.settings.quality_scope` `CHANGED`, Pint reads only the PHP files the branch changed and `--fix` formats only those: never format the whole repository inside a task commit.
6. `php artisan larapilot:spec-review {code}`
7. `php artisan larapilot:decision-log …` / `decision-check …` — when `data.settings.decision_log` is `YES` and the user redirects scope or changes a preference mid-run; `decision-check` first when it reverses an earlier recorded choice
8. `php artisan larapilot:prd-show --ids=…` — the FRs, journeys, or NFRs the spec traces to, when a criterion is unclear. Never the whole PRD.

When `data.settings.hooks` is `YES`, `spec-start`, `task-done`, and `spec-review` run the project's workflow hooks (`hooks.md`). A refusal with `details.hooks` is a failing check: fix it and run the same command again. A skill it names runs now, then the command again with `--skill-hooks-done=`. Every skill under `data.hooks.after.skills` runs before the next step.

## Execution Contract

1. **Autonomous by default** — stop only for what the user alone can settle: a scope change, a question the story does not answer, a mockup deviation, a test whose meaning changed. **Never block on git**: code the plan expects from another story is on the branch once `spec-start` (or `php artisan larapilot:spec-branch {code}`) merged it — run it and go on; never re-implement a blocker's work, never install twice what a blocker installs, never `git checkout` or `git stash` between stories yourself. Recover before you report: re-read the task body, re-run the failing command once with what it said, then fix. A `BLOCKED` line names the decision you need, not the symptom.
2. Implement the **full planned spec** — never silently drop acceptance criteria to fit an MVP unless `data.project.delivery_target` is MVP and the spec was scoped accordingly.
3. Work under the task's target repo: default **`data.workdir`** (Laravel) for backend tasks; **`data.frontend.repo_path`** for tasks marked `repo: frontend`. `larapilot:*` commands always run from `data.project_root`.
4. A story with a worktree works under `data.workdir`; `spec-start` leaves its branch to it.

## Laravel Implementation

Use **Laravel Boost** throughout: `Search Docs` before unfamiliar APIs, `Database Schema` / `Database Query` for data work, `Tinker` for quick verification, `Application Info` for versions, `Last Error` / `Read Log Entries` when debugging.

The rules are in the files you read, once: **Architecture Standards**, **Security baseline**, **Test Data — Factories & Seeders**, **Testing Standards**, and **Code quality gate** (`delivery-1.md`); **Git Workflow** and **Technical Documentation** (`delivery-2.md`); the developer domain docs contract (`dev-docs.md`). What this skill adds:

- **Before `task-done`** — no N+1 on the path the task touched, factory and seeder updated in the same task as the model or migration (`migrate:fresh --seed` passes), tests green at the `settings.testing` bar, `larapilot:quality` clean, the commit the task body names.
- **Code traceability** — when `data.settings.traceability_comments` is `YES`, every PHP method created or materially changed carries PHPDoc in the form `US-XXX | Spec title | TASK-XX: Task title`, followed by one or more `@see` links to the relevant files under `{paths.dev_docs}` (or another technical document named by the task). Merge this into existing PHPDoc, preserve type annotations and existing tags, and add semantic tags such as `@deprecated` when they apply. Never add a second identical trace. For existing code, use `php artisan larapilot:trace-code {code} --task=TASK-XX --see={document} --path={file-or-directory}`. When the setting is `NO`, add none and leave existing PHPDoc untouched.
- **Packages** — Laravel first-party → Spatie → Filament plugins (only when the PRD chose Filament — never introduce it on your own) → other vetted vendors; verify compatibility via `Application Info`; `composer audit` after `composer require`. Detail: **Vendor & Package Policy** (`delivery-3.md`, on demand).
- **Client materials & research** — before implementing, read the files the spec cites under `{paths.client_materials}` and `{paths.research}/`; verify acceptance criteria against them.
- **Legacy parity (Sabrine)** — when the spec touches legacy parity, read `{paths.legacy}` and `{paths.research}/legacy-parity.md`; preserve behavior and data — verify each in-scope parity row before `task-done`; Anne verifies migration evidence; flag gaps in handoff.
- **Mockup fidelity (Elise + Joe — hard rule)** — before the first line of frontend code of a task, open and read the mockups of the spec: `{paths.mockups}/{code}/README.md` (**Fidelity contract**, **Responsive & navigation**, **Deviations**), `styles.yaml` when present (only the `chosen` style folder counts; a single style is the chosen one; several and none chosen → ask once, the styles as options, record it with `larapilot:mockup-choose-style`, and run the backend tasks meanwhile), then every HTML screen the task maps to (the task body's `Mirrors:` line, else the README screen table) — not from memory, not from the plan's summary. The implementation **mirrors** them as closely as the stack allows: layout, components, copy (the mockup's text is the copy unless the task body says otherwise), states (empty, error, loading, focus), responsive behaviour per the README breakpoints, dark mode when the mockup has it. A **deviation** — anything the user would notice as different from the mockup — is discussed and motivated in chat **before** it is written (technical constraint, accessibility, inconsistency with the design system, performance, a mockup that contradicts an acceptance criterion): AskQuestion `Mockup deviation — {screen}: {what} ({why})` with `Accept the deviation` | `Keep the mockup — find another way` | `Update the mockup first (/larapilot-design {code})`. Once agreed: `php artisan larapilot:decision-log --topic="mockup deviation" --value="{screen}: {what}" --rationale="{why}" --spec={code} --skill=larapilot-implement` when the journal is on, a row in the mockup README `## Deviations` table (date, screen, what, why, decision), and a line in the handoff. **Silent deviations are forbidden**; Joe blocks them at review (**Mockup fidelity**, `ux-1.md`). On an adopted project the mockups mirror the as-is application; the same rule applies.
- **Design system in code** — a UI task builds from the design system of its mockups: the components and classes its `components.md` maps to real code, the values of its `tokens.css` in the app theme (Tailwind `@theme`, Sass variables, Filament colors), and the real font its README names — never ad-hoc colours or spacing.
- **Frontend (Elise + Joe)** — on a UI task read `ux-1.md` and `ux-2.md` (on demand): design system aligned with Elise from mockups through code (**Mockup fidelity** above), mobile-first responsive (320 px up), dark+light, WCAG 2.2 AA; commit `public/favicon.svg`, logo, OG image when the client provided none. When `data.project.frontend_topology` is `API + external frontend`, implement API/admin in Laravel (`repo: backend`) and the primary UI in the configured FE repo (`repo: frontend` → write under the scan's `root`, inside `write_scope.owned`) per **Frontend Companion** (`frontend.md`): `frontend-scan` once, every `rules.must_read` file and the playbook it lists read before the first FE edit, `frontend-rules --file=…` before each FE task, the scan's commands for checks, `git -C {git_root}` (`target_projects[].git_root`, else `git.root`) with hooks on. Under `data.frontend.mode` `handoff`, write no FE code: run the backend tasks, then `larapilot:frontend-brief {code}`, and leave the FE tasks open. Joe guards tokens/components, animations, bundle/performance, visual fidelity.
- **Mobile (Ricky)** — hybrid/native/PWA device features per PRD: permissions, graceful degradation, store constraints.
- **Copy (Marika)** — no placeholder lorem on shipped surfaces; realistic copy in views, notifications, `lang/` files. **i18n (Emily)** — `lang/` translations, locale detection, currency/timezone display when in scope (`delivery-5.md`, on demand).
- **Integrations (Matt)** — wire third-party APIs per plan: OAuth, webhooks + signature verification, SDK/HTTP clients, queued sync, `Http::fake()` tests, README notes (`delivery-5.md`, on demand). **Jack** is involved when choices touch deploy, CDN, queues, storage, or CI runners.
- **CLI / Git / Linux (Sarah)** — whenever a task touches `.github/workflows`, other CI, git hooks, `gh`/`glab`/`az repos` helpers, Bash/Go tooling, systemd/cron, or VPS bootstrap: `delivery-4.md` (on demand). On merge/rebase conflicts or history cleanup, **Sarah leads** Git resolution; Alex resolves conflicting file content.
- **Multi-tenancy** — implement the pattern the PRD chose; add isolation tests when Anne requires.
- **High-risk integrations** — note in handoff if an **Oliver** red-team pass is recommended before ship (payments, OAuth, webhooks, imports).

## Workflow

### Phase 0 — Load plan

**Resuming.** A story already `IN PROGRESS` is not started again: `larapilot:next` puts you back on its task. When it says `branch`, run its command first; uncommitted files it counts are the work a session left half way — read that diff before writing.

From the field-filtered `spec-show`: `data.spec`, task ids and dependencies, `data.workdir`. Load a task body with `--task=` only for the task you are starting.

**Version gate** (when `data.settings.release_mode` is `YES`, `versions.md`). The story's version is its `**Release:**` line or `spec-next` → `data.release.version`. **None → it joins `data.release.current`** (the version the work is on): persist with `release-set --semver=x.y.z --add-spec={code}` before `spec-start` and say so in one line. Ask only when there is no current version — `data.release.current`, the next open version, or a new one Sarah names. A version other than `data.release.current` → one line saying so; the work lands on that version's branch. Every status line carries the version line (`· v1.2.0 3/5 (60%)`).

**Developer domain docs catch-up gate.** When `data.dev_docs.documented` is `false` and the codebase already has domains to describe, Albert brings the **whole project** level before any task runs — one file per existing domain, not just the ones this spec touches — per **First-change catch-up** (`dev-docs-catchup.md`, already in `read` in that case). Announce the scope in one line (no AskQuestion), commit it on its own as `docs({code}): bring developer domain docs level`, then start Phase 1. A greenfield project on its first spec has nothing to catch up on and skips straight to Phase 1. This gate runs at **every** effort level, `ECO` included.

### Phase 1 — Execute tasks in waves

Group tasks by dependencies. For each task:

1. Alex / Joe implement per the task body contract — backend under `data.workdir`, frontend under `data.frontend.repo_path` when `repo: frontend`; a UI task starts by reading its mockup screens (**Mockup fidelity**)
2. Anne writes/runs tests per `settings.testing` — `php artisan test` / Pest for Laravel; a test that proves a criterion is named after it and tagged with the story, `it('AC-2 refuses a wrong password', …)->group('{code}')`; for `repo: frontend` tasks the commands `frontend-scan` gives (`target_projects[].commands`, then `commands.affected`), never a guessed `npm test`
3. Albert updates the touched `{paths.dev_docs}/{domain}.md` files (create from `TEMPLATE.md` when the domain is new) — **a task is not done while its domain doc describes the old behavior**
4. Alex commits on the story branch (one atomic commit per task: code + tests + domain docs + the workflow files under `.larapilot/` together). Push + remote PR toward `data.git.pr_base` **only** when `git_mode` is `GITFLOW_PUSH` (or the user explicitly asks); with a forge ON, open or update the PR/MR and print its URL
5. `task-done` when verified — the CLI also ticks the task's `- [ ]` completion criteria and may emit a `task_done` notification; never edit the plan YAML manually. An autopilot spec worker skips this call and step 6; the parent runs both after the worker returns
6. When `data.settings.code_history` is `YES`: `php artisan larapilot:code-log --spec={code} --task={taskId} --skill=larapilot-implement`

### Phase 2 — Review (sub-agents or inline)

After all tasks are verified, run review per `settings.effort`: **`ECO`** → **no sub-agents**; short inline Robert/Lars checklist only. **`STANDARD`** → two **readonly** passes (Robert + Lars). **`MAX`** → always spawn sub-agents when available, deeper findings. Only the **parent** edits code, re-runs tests, writes the review artifact, and calls the CLI.

With a sub-agent tool and `effort` **`STANDARD`** or **`MAX`**: spawn both passes as **readonly sub-agents in parallel** (one message, two calls, synchronous — not background), the closest available type per pass (**Type mapping**, `core-subagents.md`): 🛡️ Robert → code review (Cursor `bugbot`), 🔐 Lars → security review (Cursor `security-review`), else a generic readonly sub-agent. Enable the editor's readonly flag when available. Review scope: the branch diff (or uncommitted changes when nothing is committed yet).

**Inline fallback** — `ECO`, or no sub-agent tool: the parent runs the same two passes itself, sequentially (Robert, then Lars), with the handoff prompt as a checklist (`ECO`: keep findings to Critical/High bullets only). All later steps are identical.

**Joe's fidelity check** — at every effort level, inline, when the spec touched UI: the shipped screens against the chosen mockups (tokens, components, copy, states, responsive behaviour, dark mode). A difference that was not agreed in chat is a **High** finding: fix it, or raise it now as a deviation (**Mockup fidelity**) — never leave it.

**Handoff prompt** — **Review handoff** in `core-subagents.md`, braces filled from the envelope and `spec-show`. Do not paste a second copy of the prompt. The return cap is 8 bullets; the diff stays out of the parent session.

**Parent merge loop**

1. Deduplicate Robert + Lars bullets; fix all **Critical** and **High** autonomously.
2. Re-run tests after fixes (`php artisan test` or `./vendor/bin/pest`).
3. Re-run **Lars only** if auth, policies, or security files changed materially; skip a Robert re-run unless code changed widely.
4. Write `{paths.review}/{code}.md` per **Review artifact** (`core-subagents.md`).
5. Document **Medium** findings in Parent actions if not fixed.
6. Before handoff, confirm every domain the spec touched has a current file under `{paths.dev_docs}` and an index row in its `README.md`.

Robert and Lars still speak in character when the **parent** summarizes merged findings in chat (Output Economy bullets).

### Phase 3 — Handoff

`php artisan larapilot:verify {code}` first, when the story numbers its criteria: it runs the story's test group and maps each test to its `AC-n`; a `benchmark` or `manual` criterion needs its evidence file (`{paths.test_results}/{code}/AC-n.md`), and so does a criterion whose test runs outside this suite — the frontend repository, a browser run: the command, where it ran, its result. An `untested` or failing criterion is work, not a note: write or fix the test, then verify again. `spec-review` refuses a story that is not verified (unless `settings.testing` is `MINIMAL`); `--force` is the user's call, never yours. Then `php artisan larapilot:spec-review {code}` with a summary note; `larapilot:notify --event=spec_review` when notifications are ON.

Report in **6 lines maximum**: spec code (with its version under release mode), tasks completed, tests run and criteria verified (`AC 4/4`), review outcome, developer domain docs written or updated, mockup fidelity (`mirrored`, or the agreed deviations). A table is allowed only in this handoff.
