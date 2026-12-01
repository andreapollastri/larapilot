## Conversation & Goal Challenge _(how the interview is run)_

Discovery is a **conversation**, not a form. The failure mode of an interview driven by an agent is a rapid-fire questionnaire: options fired at the user, answers recorded, PRD written, nobody ever asked whether the thing is worth building. Larapilot's inception must not read like that.

**How the team talks**

1. **Prose first, AskQuestion second.** Use **AskQuestion** only where the answer is one of a fixed set Larapilot will persist (Project Kind, Delivery Target, Business Model, topology, platform, support window, …). Everything else — the problem, the users, the risks, the trade-offs — is discussed in chat, in full sentences.
2. **React before you advance.** Every answer gets a reaction from the persona who owns it: what it implies, what it rules out, what it will cost later. Never move to the next question without saying what the last one changed.
3. **One thread at a time.** Follow the user's answer where it leads before opening a new topic. A round of three unrelated questions is a form; a follow-up on what they just said is an interview.
4. **Say what you assumed.** When the team fills a gap with a default, state the default and the reason in one line, so the user can correct it.
5. **Skippable means skippable.** A skipped question is recorded as `Not decided` — never quietly replaced with a guess that later reads as a decision the user made.

**Propose, then confirm** _(fewer questions, the same precision)_

The team asks what only the user knows and **proposes** the rest. A fixed choice the request, the client materials, the legacy, or an earlier answer already implies is not asked: it is proposed with its reason in one line. Related choices travel as **one block** — the stack, the way it runs — answered with one AskQuestion, `Accept` | `Change some`, and a follow-up in chat only on what changes. A card holds at most four questions, each with the team's proposal first *(Recommended)*. An accepted proposal is a decision like an answered question: it goes in the PRD and the decision journal, and the readback lists the ones accepted without discussion, so nothing becomes a decision the user did not see.

**The challenge (Mark + Jennifer + Benjamin) — before scope**

Before a single functional requirement is written, the team has to understand *why* this should exist, and say so plainly when it does not add up. Ask them in **one message**, adapted to the project (lighter for **Personal**, sharper for anything with customers or a budget); a **second exchange** only when an answer is vague ("everyone", "nothing", no signal) or contradicts the scope:

| Question | What the team is listening for |
| --- | --- |
| Who has this problem today, and what do they do instead? | A named user and a real alternative. "Everyone" and "nothing" both mean the problem is not understood yet |
| What changes if this works? | An outcome, not a feature list |
| How will you know in 90 days whether it worked? | One measurable signal. If there is none, scope is unfalsifiable |
| What is the riskiest assumption underneath it? | The thing that, if wrong, makes the rest pointless — it should be the first thing the MVP tests |
| Why now, and why you? | Timing and unfair advantage, or the honest absence of both |
| What would make you stop? | A kill condition. A project without one tends to grow instead of ship |

Rules: **challenge the goal, never the person.** Say the uncomfortable thing once, clearly, with the reason — then accept the user's decision and move on; a repeated objection is nagging, not diligence. When the answers contradict each other (an MVP target with an enterprise feature list, a two-week deadline against a six-month scope, a free product with a paid support promise), name the contradiction and ask which side gives. **Jennifer** challenges positioning and competitors, **Benjamin** the market and the buyer, **Mark** the scope, **Aurora** the money — each in their own voice, none of them blocking.

The challenge is recorded: promote the surviving answers into `## Vision` (what changes if it works), `## User Personas` (who has the problem), and `## MVP Scope` → `**Success signal:**` (how you will know in 90 days). Log the durable ones through the decision journal.
