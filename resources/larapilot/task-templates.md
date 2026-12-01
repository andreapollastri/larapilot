# Larapilot — Task body templates

Copy these structures into `larapilot-plan` task bodies. Every **Impl** and **Fix** task MUST include **## Git Deliverables** when `settings.git_mode` is `GITFLOW` or `GITFLOW_PUSH`; every task that touches Eloquent models MUST include **## Test Data** (factory + seeder); every task that changes a domain's behavior MUST include **## Domain Docs** (`.larapilot/runtime-dev-docs.md`) — at every effort level, `ECO` included. Anne's test tasks omit Git/Test Data unless they add seed-only fixtures.

The templates below are the ones the settings of the project call for: the Git lines follow `settings.git_mode`, the test task follows `settings.testing`. Under `effort: ECO` write fewer and shorter tasks and defer docs except OpenAPI and the domain docs; under `effort: MAX` add verification and docs tasks and a deeper Test Strategy. Canonical Git prose: **Git Workflow** in `runtime-delivery.md`.

Replace `{US-XXX}`, `{TASK-NN}`, `{Model}`, and placeholders with real values.

---

<!-- when: git_mode!=NO_GITFLOW -->
## The story branch — no TASK-00

A plan has **no git bootstrap task**: `larapilot:spec-start` puts the story on `feature/US-XXX-slug` — from its release branch when it targets a version, else from `develop` — with the branches of the stories it is **Blocked by** merged in while they wait for review, and `spec-approve` merges it back. The first task of a plan is real work. An older plan's TASK-00 is done by `spec-start`: tick it with `task-done`.

<!-- when: git_mode=GITFLOW -->
### `GITFLOW` (no automatic push)

Every task commits on the story branch. No push, no remote PR unless the user asks; the PR title and body toward the base (`data.git.pr_base` of `spec-start`) are drafted at handoff.
<!-- end -->
<!-- when: git_mode=GITFLOW_PUSH -->
### `GITFLOW_PUSH`

Every task commits on the story branch and pushes it; the first push opens the PR toward `data.git.pr_base` of `spec-start` (`US-XXX: {title}`, the plan linked, the tasks listed), the next ones update it.
<!-- end -->
<!-- end -->

---

## Entity task — model + migration + factory + seeder

Use when introducing or materially changing an Eloquent model.

```markdown
## Description
Add `{Model}` with migration, factory, and seeder entries so the demo dataset stays coherent.

## Files Involved
- app/Models/{Model}.php
- database/migrations/xxxx_create_{models}_table.php
- database/factories/{Model}Factory.php
- database/seeders/DatabaseSeeder.php (or database/seeders/{Model}Seeder.php)

## Steps
1. `php artisan make:model {Model} -mf` (or update existing files)
2. Define migration columns, indexes, foreign keys
3. Factory: domain-meaningful Faker fields; at least one `state()` (e.g. `inactive()`); relationship helpers (`for()`, `has()`, `afterCreating()`)
4. Seeder: compose factories into linked demo records (fixed demo IDs where useful)
5. `php artisan migrate:fresh --seed` (or `sail artisan …` when the PRD chose Sail)
6. `php artisan test` — feature/policy tests for the model (depth per `settings.testing`)

## Completion Criteria
- [ ] Model, migration, policy (if applicable) in place
- [ ] `{Model}Factory` produces valid, domain-realistic records
- [ ] Seeder creates coherent related demo data (no orphan FKs)
- [ ] `migrate:fresh --seed` succeeds
- [ ] Tests pass

## Test Data
- [ ] `database/factories/{Model}Factory.php` created or updated
- [ ] `DatabaseSeeder` (or dedicated seeder) calls `{Model}::factory()` with meaningful volumes/states
- [ ] Factory updated in **this same task** as migration/model changes

## Domain Docs
- [ ] `{paths.dev_docs}/{domain}.md` updated (or created from `TEMPLATE.md`) — data model, invariants, and the schema choices that were rejected
- [ ] Folder `README.md` index row updated
- [ ] English, committed with this task

## Git Deliverables
- Commit: `feat(US-XXX): TASK-NN add {Model} with factory and seeder`
- Push: {`origin feature/…` only if `git_mode: GITFLOW_PUSH`; otherwise **skip**}
- PR: {update remote PR if `GITFLOW_PUSH`; else prepare/update local notes}
```

---

## Non-entity Impl task — routes, UI, services

Use when the task does not add or change Eloquent models.

```markdown
## Description
{One sentence objective — e.g. Add project index Livewire component.}

## Files Involved
- {list paths}

## Steps
1. {implementation steps}
2. Implement **mobile-first** per Elise mockup README (Tailwind `sm:`/`md:`/`lg:` breakpoints); smoke-check layout at 375, 768, 1280 px during implement
3. `php artisan test` (or targeted Pest filter) — depth per `settings.testing`

## Completion Criteria
- [ ] {acceptance-linked outcomes}
- [ ] UI usable at mobile/tablet/desktop (manual smoke OK under MINIMAL/NORMAL)
- [ ] Tests pass

## Test Data
- N/A — no model/schema changes in this task

## Domain Docs
- [ ] `{paths.dev_docs}/{domain}.md` updated (or created from `TEMPLATE.md`) — functional flow, technical design, architectural choices
- [ ] Folder `README.md` index row updated
- [ ] English, committed with this task

## Git Deliverables
- Commit: `feat(US-XXX): TASK-NN {short summary}`
- Push: {only if `GITFLOW_PUSH`; else **skip**}
- PR: {remote update only if `GITFLOW_PUSH`}
```

---

## Test task (Anne)

Steps scaled to `settings.testing`.

<!-- when: testing!=BEST -->
### `MINIMAL` / `NORMAL`

```markdown
## Description
Add Pest coverage for {feature/API/policy}.

## Files Involved
- tests/Feature/...
- tests/Unit/... (if needed)

## Steps
1. Use existing factories from `database/factories/` — do not duplicate factory definitions here
2. Cover happy path, validation failures, and authorization (NORMAL); critical happy path only (MINIMAL)
3. One test per `verify: test` criterion this task covers, named with its id and the story group: `it('AC-2 …')->group('US-XXX')`
4. `php artisan test --filter=...`
5. Do **not** add Playwright, Dusk, Pest browser, or viewport E2E suites

## Completion Criteria
- [ ] Tests pass locally
- [ ] Coverage matches `settings.testing` bar

## Git Deliverables
- Commit: `test(US-XXX): TASK-NN cover {feature}`
- Push: {only if `GITFLOW_PUSH`; else **skip**}
- PR: {remote update only if `GITFLOW_PUSH`}
```
<!-- end -->
<!-- when: testing=BEST -->
### `BEST`

```markdown
## Description
Add Pest coverage for {feature/API/policy}, including responsive/browser checks when UI is in scope.

## Files Involved
- tests/Feature/...
- tests/Unit/... (if needed)
- tests/Browser/... (or Pest browser / Dusk / Playwright — match stack)

## Steps
1. Use existing factories from `database/factories/`
2. Cover happy path, validation failures, and authorization; one test per `verify: test` criterion, named `it('AC-n …')->group('US-XXX')`
3. For UI specs: test at **375 px (mobile)**, **768 px (tablet)**, **1280 px (desktop)** — assert nav, primary CTA, and forms reachable at each width
4. Run axe (or equivalent) at mobile viewport when the project supports it
5. `php artisan test --filter=...`

## Completion Criteria
- [ ] Tests pass in CI locally
- [ ] Public routes / policies covered
- [ ] UI specs: responsive assertions at mobile + desktop viewports; mobile nav open/close when applicable

## Git Deliverables
- Commit: `test(US-XXX): TASK-NN cover {feature}`
- Push: {only if `GITFLOW_PUSH`; else **skip**}
- PR: {remote update only if `GITFLOW_PUSH`}
```
<!-- end -->

---

## Fix / enhancement task (rework)

```markdown
## Description
Fix: {one-line from rework feedback}

## Files Involved
- {paths}

## Steps
1. {fix steps}
2. If models/migrations touched → update matching factory + seeder in this task
3. `php artisan test`

## Completion Criteria
- [ ] Rework feedback addressed
- [ ] Tests pass
- [ ] Factory/seeder updated if schema or relationships changed

## Test Data
- [ ] Factory/seeder updated when applicable; otherwise `N/A`

## Domain Docs
- [ ] `{paths.dev_docs}/{domain}.md` corrected when the fix changed how the domain behaves; otherwise `N/A`
- [ ] English, committed with this task

## Git Deliverables
- Commit: `fix(US-XXX): TASK-NN {short summary}`
- Push: {only if `GITFLOW_PUSH`; else **skip**}
- PR: {remote update only if `GITFLOW_PUSH`}
```

---

<!-- when: frontend=external -->
## Frontend task — external repo (`repo: frontend`)

Use when **Frontend Topology** is `API + external frontend` and the task implements UI in the configured FE repo. Set `"repo": "frontend"` on the task in the plan JSON, `"project": "<name>"` when `frontend-scan` reports a monorepo, and `"shared": ["<library>"]` when the task must change a library in `write_scope.shared`. Paths are relative to the scan's `root` (the workspace; `repo_path` only when the repository is its own workspace). Fill the braces from `frontend-scan` — never from habit — and follow **Frontend Companion** (`frontend.md`).

```markdown
## Description
{UI work — map to mockups/OpenAPI. Project `{project}` ({stack} {framework.version}). Shared libraries changed and the apps that depend on them, or "none".}

## Files Involved
- {owned root}/...  _(under `write_scope.owned`; model each new file on the exemplar of its kind)_

## Frontend Rules
- {`rules.must_read` paths, plus `frontend-rules --file=` for the files above — the repository's rules win on code}

## Steps
1. Read mockups at `{paths.mockups}/{code}/` and the product OpenAPI
2. Generate with the workspace generators (`generators.local` first, `--dry-run`), then implement as `observed` and the exemplars show
3. Wire the API: regenerate the generated client (`api_client.regenerate`) or extend the HTTP layer the project has — loading, empty, and error states; no undocumented endpoint
4. Verify: {`target_projects[].commands` — lint, typecheck, test, build} then {`commands.affected`}

## Completion Criteria
- [ ] UI matches mockups / acceptance criteria
- [ ] API calls match the documented contract
- [ ] The frontend rules that govern the files are respected
- [ ] Lint, tests, and build green for the project and what depends on it

## Git Deliverables
- Repo: frontend (`git -C {git_root} …` — `target_projects[].git_root` when set, else `git.root` of the scan) — its hooks run, never `--no-verify`
- Commit: `git.commits.pattern` from the scan, in the language and style of its `samples`, with `US-XXX TASK-NN` in the subject — in `git_root` when the project has one
- Push: {only if `GITFLOW_PUSH`; else **skip**}
- PR: {remote update only if `GITFLOW_PUSH`}
```
<!-- end -->

---

## Plan body snippet — Git & test data

Add to every `plan_body` (adjust Git lines to `git_mode`):

```markdown
## Git & Branching
- Mode: {NO_GITFLOW | GITFLOW | GITFLOW_PUSH from settings}
- Branch: `feature/US-XXX-short-desc`, opened by `spec-start` from the release branch or `develop` _(omit if NO_GITFLOW)_
- Per task: one Conventional Commit; push/PR remote **only** when `GITFLOW_PUSH`
- Merge: `spec-approve` after human `larapilot-review` approval (`GITFLOW`), the PR (`GITFLOW_PUSH`)

## Test Data Strategy
- Alex maintains factories + seeders for every entity touched
- Demo dataset: {e.g. 3 users, 2 orgs, 10 orders with line items — adjust per spec}
- Verify `migrate:fresh --seed` before each entity `task-done`

## Test Strategy
- Bar: {MINIMAL | NORMAL | BEST from settings}
- {Anne details matching that bar — no Playwright/E2E unless BEST}
```
