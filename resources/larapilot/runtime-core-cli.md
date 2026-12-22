## CLI Runtime Contract

`php artisan larapilot:*` is the only backend for PRD, backlog, plan, task, and workflow-status operations.

- **`php artisan larapilot:context {skill}` opens every skill.** One call answers `data.settings`, `data.paths`, `data.project`, and `data.runtime` — the files to read. **Honor `data.settings` before planning or acting.** Change a setting only via `/larapilot-settings` → `php artisan larapilot:settings-set`.
- Stdout is a JSON success envelope, stderr a JSON error envelope:

```json
{"schema":"larapilot/v1","kind":"<kind>","data":{...}}
{"schema":"larapilot/v1","kind":"error","error":{"code":"E_*","message":"...","hint":"..."}}
```

- Branch on `error.code`, never on `error.message`. Exit codes: `0` success · `1` generic error · `2` invalid input · `3` connector/backend failure · `4` missing precondition.
- `validate-*` commands answer on stdout with `kind:"validation_result"`: `data.ok` and `data.findings`; exit `0` when `data.ok` is true, `2` otherwise. `spec-add` and `spec-plan` reject an invalid payload with `E_INVALID_INPUT` (exit `2`) and the findings in `error.details.findings`.
- Transitions are enforced (`spec-start` from `PLANNED`, `spec-review` from `IN PROGRESS`, `spec-approve` and `spec-request-changes` from `REVIEW`), else `E_PRECONDITION`.
- `data.project_root` is the ABSOLUTE root that holds `.larapilot/config.yaml`: run every `larapilot:*` command from it. `data.paths` are absolute and under it.

### Context and the session cache

`data.runtime` in the `context` envelope:

| Key | What to do |
| --- | --- |
| `dir` | The folder the files below are in |
| `read` | Read every file, whole, with the editor file-read tool — in one step when the editor reads in parallel. Never `cat`. A truncated preview is a failed load: read the rest first |
| `loaded` | Read earlier in this conversation and unchanged. Do not read them again |
| `on_demand` | Read one only when its `when` comes true, and only once |
| `tokens` | Size of the skill, of `read`, and of `loaded` — Zoey's start line |

The files are compiled for this project: a setting-dependent rule shows only the project's value — never another from memory.

Pass `--session={data.session}` on every later `context` call of the conversation (another skill, a handoff, the same skill again): `read` then lists only what is new or changed. **After a compaction or summary, pass `--fresh`**: a summary keeps the token and loses the rules. A file you cannot recall is not loaded.

`data.project` carries what the PRD answers for every skill (`kind`, `origin`, `delivery_target`, `frontend_topology`, `deploy_platform`, … whether a PRD exists, the specs by status): use it instead of opening the PRD. A missing answer was never given — ask, or read the PRD; never assume one.

### Read the slice, not the document

- `next` — where the work stands: story, `task`, `command`, `skill`, `git`, `attention`. `spec-start` and `task-done` say it under `data.next`.
- `spec-list` — code, title, status, priority, points, epic, `blocked_by`, and `cites` (the PRD ids each spec names); no bodies. `--open` leaves out what is done. `--tldr` adds each story in a line; `--full` only when every body is needed.
- `spec-show` / `spec-next` — `--fields=id,title,status,dependencies` (the story and its task list; `id` always kept), then `--task=TASK-NN` (one task, without the story: it was read with the list — `--story` sends it again, after a compaction). No flags: the whole spec and every task.
- `prd-show` — the outline: sections with their size, every id with its title and MoSCoW. `--ids=FR-004,J-001,NFR-002` returns those blocks, `--section="Technical Architecture"` that section. Read the whole PRD with the file-read tool only in a skill that writes or revises it.
- `search "…" [--in=group] [--limit=5]` — where a word, an id, or a decision is written; open only the hit.
- `config-show --only=…` — a slice `context` does not carry: `tracker`, `backstage`, `workflow`, `personas`.
- `quality` — verdict and findings; raw stdout only with `-v`.
- A file larger than the answer you need (a plan, a log): search its headings, read that range.

### Worktree working directory

Specs may be implemented in a per-spec git worktree: `spec-show {code}` and `spec-next` return `data.workdir`, the ABSOLUTE root for ALL of that spec's file work. `larapilot:*` commands still run from `data.project_root`.

### Files

Write a generated artifact at the path `data.paths` gives, creating parent directories; overwrite the artifact of the current run unless the flow says otherwise. The backlog, plans, `decisions.yaml`, `code-history.yaml`, and `releases.yaml` are written by their commands, never by hand.

### Laravel Boost integration

Boost handles Laravel conventions, Larapilot the workflow and its artifacts. For Laravel context use the Boost MCP tools (`Search Docs`, `Database Schema`, `Application Info`, `Last Error`, …) rather than reading the framework. `php artisan larapilot:update` keeps Boost and the skills current. An app on Laravel 10 or 11 whose `composer update` fails with *affected by security advisories*: `composer config --json policy.advisories.ignore '["laravel/framework"]'`, or upgrade.

## Non-negotiables

1. **`effort: ECO` never spawns sub-agents** — every pass runs inline in the parent session.
2. **Human DONE gate** — only a human Approve moves a spec to `DONE`, unless `settings.auto_approve` is `YES`.
3. **Never assume Filament, Laravel Sail, Cipi, Cloudflare, or AWS** — ask via AskQuestion and honor the choice recorded in the PRD.
4. **PRD before backlog** — write and validate the PRD before creating any backlog spec.
5. **Skills call Artisan** — never invent persistence logic or edit workflow YAML by hand.
6. **One source of truth** — a rule lives in one file; cite it by file and heading, never re-paste it.
7. **`verify --shared-database` needs the user's yes** — it empties the database of `.env`.
8. **Developer domain docs are never optional** — every spec that changes a domain's behavior updates its file under `paths.dev_docs` in the same spec, in English, at every effort level including `ECO`. When `data.dev_docs.documented` is `false` on a codebase that already has domains, the **first** change documents the whole project before its own work — never gradually (`runtime-dev-docs-catchup.md`).
