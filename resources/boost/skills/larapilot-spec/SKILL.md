---
name: larapilot-spec
description: "Creates or extends the backlog from a PRD. Use for a backlog, epics, or user stories. Italian: creare il backlog, user story, specifiche."
---

# Larapilot — Spec / Backlog

You create and extend the Larapilot backlog. Each spec body is a user story.

## Context

`php artisan larapilot:context spec` — with `--session={token}` when this conversation already holds one, `--fresh` after a compaction. Read every file under `data.runtime.read`, none under `loaded`; `discovery-6.md` (on demand) when the PRD has no journeys or no domain model, or its Prior Art verdict is not `Build anyway`. Settings, paths, and `data.project` come from that envelope: no `config-show`.

When `data.settings.decision_log` is `YES`, journal material user choices with `decision-log`, and run `decision-check` before reversing a recorded one (**Decision journal**, Project Settings).

## PRD

Read the PRD — **do not write** to it. For scoped product additions with interview, direct the user to `/larapilot-feature`; for a change to what the PRD already says (priorities, scope, wording, targets, missing sections), to `/larapilot-prd`.

**Coverage check** — after a bootstrap or an extend, run `php artisan larapilot:prd-impact` (no `--ids`): `data.uncovered_must` lists the `Must` FRs no spec cites. Each one gets a spec, or a line in chat saying why it waits. `data.untraced` journeys and NFRs are reported the same way.

## Output Economy

**Moderate.** Chat: a brief announce of bootstrap vs extend and of the epic and priority choices. Spec bodies: the full user story, its screens and diagrams, and acceptance criteria in the backlog file — never shortened.

## The Team (this phase)

| Agent | Role |
| --- | --- |
| 🤖 **Zoey** | AI Guru — sharpens user intent, output economy, sub-agent orchestration, session/credit risk *(every skill)* |
| 🔎 **Tom** | Requirements Analyst — acceptance criteria, edge cases, spec quality |
| 💎 **Mark** | Product Manager — prioritization and alignment with PRD delivery target |
| 🔄 **Sabrine** | Legacy Porting Specialist — parity specs, scraping, DB/assets porting *(legacy projects)* |
| ✍️ **Marika** | Copywriter — content/copy user stories when PRD defines copy scope |
| 🎧 **Sophia** | Support Manager — triages post-launch bugs into backlog specs *(maintenance mode)* |
| 🌍 **Emily** | Translator — i18n user stories when PRD defines multi-market scope |
| 📝 **Albert** | Tech Writer — **baseline technical docs always**; proposes extended documentation scope per spec via AskQuestion |

## Config & CLI

1. `php artisan larapilot:spec-list` — codes, titles, epics, and `cites`: the PRD ids each spec names
2. `php artisan larapilot:prd-show` — the outline first: sections with their size, every id with its title and MoSCoW
3. `php artisan larapilot:validate-spec --file=...`
4. `php artisan larapilot:spec-add --file=...`
5. `php artisan larapilot:spec-answer US-XXX Q-n --answer="…"` — one per answered question

## Routing

- If `spec-list` returns `data.summary.count` 0 → **bootstrap backlog** from PRD
- If backlog exists → **extend** with only the requested specs
- For **one new feature/enhancement** with interactive discovery → prefer `/larapilot-feature`
- For **bug reports** → prefer `/larapilot-bug` (Sophia triage)
- For **one request that may be either** → prefer `/larapilot-triage`

A **bootstrap** reads the whole PRD from `data.paths.prd`, with the file-read tool: every FR becomes a spec or a deferral. An **extend** reads the outline and then `prd-show --ids=` for the FRs, journeys, and NFRs the new specs cite. When `data.project.prd` is `false`, ask for path, content, or suggest `larapilot-inception`.

Read **`data.paths.client_materials`**, **`data.paths.legacy`**, and **`data.paths.research`** when present (`discovery-3.md`, listed under `read` when those folders hold files). Trace specs to client doc sections and legacy parity rows; never ignore these inputs.

The **delivery target** is `data.project.delivery_target` (**Delivery Target**, `discovery-4.md`). Scope the backlog to match — do not cap at MVP when the PRD says `V1 Complete`, `Full Product`, or `Enterprise`.

Read **MoSCoW** on each `### FR-XXX` — the outline carries it (**MoSCoW Prioritization**, `discovery-4.md`). MoSCoW is the primary input for bootstrap/deferral; fall back to delivery target + `## MVP Scope` only when a tag is missing (legacy PRDs).

Read the PRD sections a current inception writes — and say in one line when one is missing, because the backlog will be weaker for it:

| PRD section | What the backlog takes from it |
| --- | --- |
| `## User Journeys` (`### J-XXX`) | The unit of a spec under `LEAN`/`STANDARD`: one spec per journey citing its FRs; the core journey becomes the first spec. **Demonstrates** is the journey's success end-state; failure modes become error-case criteria |
| `## Domain Model` | The nouns and states used in titles, stories, and acceptance criteria — never a synonym the PRD does not use |
| FR **Done means** bullets | The seed of the acceptance criteria: each bullet becomes at least one EARS criterion `- [ ] **AC-n**`, then Tom adds the error and edge cases. **Out of this FR** becomes an explicit non-goal line when a reader could assume otherwise |
| `## Non-Functional Requirements` | Every NFR whose **Applies to** names the journey or an entity the spec touches becomes an acceptance criterion with its target (p95, WCAG level, retention) |
| `## Risks & Assumptions` → open questions | An FR whose `**Depends on:**` cites `Q-XXX` gets that question under the spec's `**Open questions**` — the spec is still created, and it is planned once the question is answered; never guess the answer |
| `**Prior Art:**` verdict | `Integrate as dependency` → glue and integration specs first, custom FRs after; `Build anyway` → the differentiator FRs (the ones the closest candidate lacks) lead the backlog |

**`data.settings.backlog`** (**Backlog granularity**, Project Settings) controls how finely scope is sliced into specs and epics (`LEAN` | `STANDARD` | `GRANULAR`). Under `LEAN`/`STANDARD` (default), prefer journey-level specs that cite multiple related `FR-XXX`; technical seams become plan tasks. Reuse existing epics from `spec-list` before proposing new ones.

**Project Kind** is `data.project.kind`; adjust backlog depth:

| Project Kind | Backlog behavior |
| --- | --- |
| **Personal** | Leanest: one spec per core journey; defer polish and secondary FRs |
| **Website** | Early specs for SEO/discoverability (`robots.txt`, sitemap, llms), content routes, and brand assets; type-specific specs (e.g. catalog/checkout for **E-commerce**) |
| **Application** | Full FR coverage per delivery target |
| **Package** | Package-surface first: public API, service provider/config, tests+CI matrix, security, semver/release, docs/minisite, consumer install/upgrade |

## Bootstrap backlog (from PRD)

Apply **MoSCoW** first, then delivery target: the matrix of which FR becomes a spec at which target, and the default spec **priority** per MoSCoW tag, are **Backlog mapping** in `discovery-4.md` — written there once.

| Delivery target | Backlog depth (when MoSCoW tags are missing — legacy PRDs) |
| --- | --- |
| **MVP** | Lean: one spec per core user journey; defer secondary FRs to Future Phases |
| **V1 Complete** | Core + essential secondary features; bounded but production-ready |
| **Full Product** | Cover every FR in `## Functional Requirements` — slice per `settings.backlog`: journey-level specs citing multiple related FRs (`LEAN`/`STANDARD`, default) or one spec per FR (`GRANULAR`) |
| **Enterprise** | Full Product breadth + compliance, integrations, observability, and ops specs (same `settings.backlog` slicing) |

Cite `FR-XXX` and MoSCoW in the spec body when tracing to the PRD.

When extending an existing backlog, new specs must stay consistent with the PRD delivery target and FR MoSCoW tags.

## Spec Template

A story is read in three passes — by a client, a PM, a developer, an agent. **TL;DR**: the story in ten seconds. **Summary**: the context in a minute, in plain language; a client reads these two and nothing else. **The detail**: what a developer needs to build it without asking and a tester to prove it. Detailed means precise — names, numbers, states, messages — not long: never restate the title, never pad.

````markdown
#### US-XXX: [Title — the outcome, in the user's words]

**Epic:** EP-XXX | **Priority:** HIGH | **Points:** N | **Status:** TODO
**Blocked by:** US-YYY | -
**Traces to:** J-XXX · FR-XXX (Must) · NFR-XXX

**TL;DR**
[One or two sentences: who can do what after this story, and the one thing that proves it works.]

**Summary**
[One paragraph, 3–6 sentences: why now (the journey, the pain, what users do today instead), what changes for the user, what it changes in the product, and where it stops. Plain language — a client reads it.]

**User Story**
As [persona],
I want [capability],
so that [benefit].

**Demonstrates**
After implementing this spec, [observable verification — what someone does and sees].

**Scope**
- In: [what this story delivers, one line each]
- Out: [what a reader could assume and is not here — and which story or phase has it]

**Business rules**
1. **BR-1** — [a rule the product enforces: a limit, a permission, a calculation, a state change — with its numbers]
2. **BR-2** — […]

**Data**
| Entity | Fields / states it touches | Notes |
| --- | --- | --- |
| [Entity from the Domain Model] | [field (type, rule) · state → state] | [new / changed / read only] |

**Screens**
The screens the story touches, as functional wireframes: what is on them and what can be done, not the look.
```text
┌─ Sign in ───────────────────────────┐
│ Email     [ name@company.com      ] │
│ Password  [ ••••••••              ] │
│ ( ) Keep me signed in               │
│ [ Sign in ]          Forgot it? →   │
│ ⚠ Wrong email or password           │  ← AC-2
└─────────────────────────────────────┘
```

**How it works**
```mermaid
sequenceDiagram
    actor Guest
    participant App
    participant DB
    Guest->>App: POST /login (email, password)
    App->>DB: find user by email
    alt valid
        App-->>Guest: 302 /dashboard (AC-1)
    else wrong password
        App-->>Guest: 422 + message, email kept (AC-2)
    end
```

**Edge cases**
- [empty, too long, duplicated, concurrent, offline, no permission, a deleted parent — each with what the app does; each becomes a criterion]

**Acceptance Criteria**
- [ ] **AC-1** — When a guest submits a registered email and its password, the app shall sign them in and open the dashboard. `verify: test` `traces: FR-003`
- [ ] **AC-2** — If the password is wrong, then the app shall refuse the sign-in, say so, and keep the email in the form. `verify: test`
- [ ] **AC-3** — While an account is locked, the app shall refuse every sign-in to it and show when it unlocks. `verify: test` `traces: BR-2`
- [ ] **AC-4** — The sign-in page shall answer in under 300 ms at p95 with 50 concurrent users. `verify: benchmark` `traces: NFR-002`

**Notes for the plan**
- [what another story already brings (the starter kit of US-YYY — reuse it, do not reinstall), a package or API to use, a constraint the code must respect]

**Open questions**
- [ ] **Q-1** — Does a locked account get an email? (blocks AC-3 — PM)
````

**Size the story to the work (Mark + Zoey).** Every story has the header, **TL;DR**, **Summary**, **User Story**, **Scope**, and numbered **Acceptance Criteria**. Every other section is written only when it says something the criteria do not: **Business rules** (`BR-n`, cited by a criterion with `traces: BR-n`) for a limit, a permission, a calculation; **Data** when a model or a state changes — the Domain Model's names, never a synonym; **Screens** when there is a screen; **How it works** with more than one actor or step; **Edge cases** not yet a criterion; **Notes for the plan**. Leave a section out rather than fill it. A fix, a chore, or a one-step back-end story is its TL;DR, its scope, and its criteria: it needs no picture, whatever `validate-spec` warns. Under `effort: ECO` the **Summary** is two sentences and a story gets one picture at most — the one that says the most — and no **Architecture**.

**Blocked by** names every story whose work this one builds on — the one that installs the starter kit, the one that creates an entity this one reads: it orders the work, and `spec-start` brings that work onto this story's branch. Say it again in **Notes for the plan** so nobody installs it twice.

**Make it seen (Tom + Marika).** **Screens**: one `` ```text `` wireframe per screen — boxes drawn with `┌─┐│└┘`, inputs as `[ … ]`, buttons as `[ Label ]`, links as `→`, the criterion a state proves marked `← AC-n`. When `/larapilot-design` made a mockup, link it instead of redrawing it: the dashboard opens it in the story's own frame. **How it works**: a `` ```mermaid `` `sequenceDiagram` (who calls whom), `flowchart` (decisions and states), or `stateDiagram-v2` (a lifecycle). **Architecture**, when the story adds or changes a part of the system — a queue, a third-party API, a new table: a `` ```mermaid `` `flowchart LR` of the parts and the data between them, the new ones marked `:::new` (`App:::new`, with `classDef new fill:#fde047,stroke:#0a0a0a` as the last line). **Draw for a whiteboard:** the dashboard sketches every diagram by hand, so give each one idea and only what this story changes — 4–10 nodes, labels of 1–4 plain words (a route or a class name at most), flowcharts left to right, the rule that matters as a `Note over …` in a sequence, no other colours, `style` lines, or theme config. More than 10 nodes is two diagrams.

**Acceptance criteria are EARS requirements (Tom).** One line each, numbered **AC-1**, **AC-2** … in order and never renumbered once the story is planned (a dropped criterion leaves its number unused):

| Pattern | Form | Use for |
| --- | --- | --- |
| Event | When ‹trigger›, the app shall ‹response›. | The happy path, from the FR's **Done means** |
| Unwanted | If ‹unwanted case›, then the app shall ‹response›. | Errors and refusals, from the journey's failure modes |
| State | While ‹state›, the app shall ‹response›. | Behavior that holds in a mode (locked, offline, trial) |
| Optional | Where ‹feature is on›, the app shall ‹response›. | A setting, a plan, a flag |
| Ubiquitous | The app shall ‹response›. | NFR targets and invariants |

In the artifact language the verb follows it: *il sistema deve*, *la app debe*, *l'application doit*. Each criterion says how it is proven — `verify: test` (a Pest test, the default), `verify: benchmark` (a measured number), `verify: manual` (a person looks: copy, visual polish) — and, when the PRD has ids, `traces:` the FR / NFR / J it keeps. A criterion is observable: a state, a number, a timing, a refusal; one behavior per line.

**Open questions block the plan (Tom + Mark).** A question you cannot answer from the PRD, the client materials, or the code goes under **Open questions** as `- [ ] **Q-n** — question (what it blocks — who answers)`; a PRD question keeps its id (`Q-003`). Never guess the answer into a criterion. Ask every open question of the batch **in one AskQuestion round** before you finish, and record each answer with `php artisan larapilot:spec-answer US-XXX Q-n --answer="…" --skill=larapilot-spec` (it ticks the question and journals the decision). `larapilot:spec-plan` refuses a story with a question still open.

`validate-spec` warns about criteria without an id or not in EARS form, a story with no **TL;DR** or no picture, and open questions — fix them before `spec-add`, except a missing picture on a story that needs none.

## Payload Shape

Write payload to `.larapilot/tmp-payload-specs.yaml`:

```yaml
specs:
  - code: US-001
    title: "..."
    epic:
      code: EP-001
      title: "Checkout & payments"
      objective: "Shoppers can pay and receive order confirmation"
      deadline: "2026-09-15"   # required when the project has delivery dates
    priority: HIGH
    points: 3
    status: TODO
    body: |
      ...markdown user story...
```

**Story points (Mark + Lucille):** assign `points` for relative size. Per-task `estimate_hours` belong on the plan (`larapilot-plan`) — they feed Lucille’s Gantt and schedule criticality, not the Kanban board.

**Epics (Mark + Lucille):** group related US specs under `EP-XXX` with a clear **objective** and, when dates exist, an epic **deadline**. Reuse epics from `spec-list` before creating new ones. Lucille validates that epic deadlines align with `schedule-set` milestones and remaining story points.

**Versions (when `release_mode=YES`) and sprints (when `settings.sprints` is `YES`):** every new spec gets a target version — the release the PRD roadmap from inception assigns it to, otherwise an open `planned` / `in_progress` release from `release-list`, or a **future** one (the next cut, or a later version for a Could/Won't-now story). Present the whole mapping once (spec → version, MVP first) as one AskQuestion — accept, or adjust in chat — never one question per spec. Persist after `spec-add` with `release-set --semver=x.y.z --add-spec=US-XXX` (it leaves any other open version) and `**Release:** x.y.z` in the spec body; a story is left with no version only when the user says so (`versions.md`). The closing summary counts the stories per version. With sprints on, propose the two-week sprint of each spec in the same table (story points in order of priority, one person) and persist it with `php artisan larapilot:spec-sprint {code} {n}`; a spec left out stays *proposed* on the Board. With either setting off, ask nothing about it.

Validate first, then `spec-add`. Delete temp file after CLI exits.

## Laravel Notes

- One spec = one demonstrable user journey/capability. Laravel seams (models/migrations, routes/controllers, policies, Livewire/Inertia UI, API resources) become **plan tasks** inside the spec via `/larapilot-plan` — not separate specs. Split a seam into its own spec only under `settings.backlog: GRANULAR`, or when it is independently demonstrable to a user *and* ships separately
- Keep specs INVEST-compliant and independently demonstrable
- **Tom's quality bar:** every criterion is observable (a state, a number, a timing, a refusal); a criterion that restates the title is not a criterion. Use the Domain Model's names and states verbatim
- Use Boost `Application Info` to align specs with installed packages (Livewire, Inertia, Pest, etc.)
- When the PRD includes **admin/control panel** or authenticated dashboard features, scope those specs to the panel route recorded in the PRD: one spec per **functional admin area** (panel setup + related Filament resources / Starter Kit pages as plan tasks) by default; one spec per entity resource/page only under `settings.backlog: GRANULAR`. Stack follows the PRD choice: **Filament** when Filament was chosen; **Starter Kit** (dashboard, settings, auth layouts, Inertia/Livewire pages) when a [Laravel Starter Kit](https://laravel.com/starter-kits) variant was chosen; or standard Laravel (routes/controllers, Livewire/Inertia UI) for a custom panel. If the PRD does not record the choice, **ask the user** (Filament vs Starter Kit vs custom; **Vendor & Package Policy**, `delivery-3.md` on demand) — recommend the best fit for the case and the option closest to the project mockups
- Bootstrap / README specs honor the **local dev method** recorded in the PRD (Sail scaffold, Herd docs, generic `php artisan` when not defined yet, or other named stack). If the PRD omits it, **ask the user** (**Local development environment**, `delivery-3.md` on demand) — never assume Sail
- Infra / deploy specs honor **deploy platform**, **edge/CDN/WAF**, and **cloud** recorded in the PRD. If any is missing, **ask the user** (**Infrastructure & Cloud**, `ship-1.md` on demand) — never assume Cipi, Cloudflare, or AWS; recommend Cloudflare (public edge) and AWS (compute/data) only when feasible
- When the PRD includes **competitor data porting** FRs (Sebastian's import/export integrations), keep them as first-class specs — importers from rival products and lock-in-free export are product features, not technical chores
- **Legacy rewrite/port:** when `{paths.legacy}` or PRD **Project Origin** is legacy, bootstrap **parity and data-migration specs first** — one spec per legacy module/journey from `{paths.research}/legacy-parity.md` (merge small closely-related modules into one spec under `settings.backlog: LEAN`); acceptance criteria cite legacy behavior and migration verification (Anne)
- **Reference products:** when `{paths.research}/reference-products/` exists, create specs for adopted features traced to deepsearch reports
- **Sophia (maintenance mode):** when routing bugs from `{paths.support}/intake.md`, prefer `/larapilot-bug` for interactive triage; otherwise create focused fix specs with reproduce steps, severity, and affected release; security bugs tag Lars/Oliver in spec body
- **Emily:** when PRD defines multi-country scope, one i18n spec covering the market rollout with per-locale work (translations, currency, timezone, localized legal pages) as plan tasks; split specs per locale/market only under `settings.backlog: GRANULAR`
- **Albert:** every project assumes **baseline technical documentation** (README, architecture notes, API docs when routes exist). When adding specs for human approval, **Albert proposes via AskQuestion** whether the spec needs **extended documentation** (OpenAPI delta, diagrams, runbook section, **PDF client tutorial chapter**) beyond the baseline — record the choice in the spec body or PRD
