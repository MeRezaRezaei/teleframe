Autonomous slice in the PHP repo /home/me/Documents/projects/teleframe (branch `main`; you have the worktree to yourself now, but treat it as shared). Read AGENTS.md first and obey it: zero `preg_*` in `src/`, never hand-edit GENERATED artifacts, modules stay plain-PHP constructible, one test class per file.

## GATE DISCIPLINE — the user's standing rule, do not break it
**The long test runs go to GitLab CI. NEVER run the full `vendor/bin/phpunit` or `composer verify` locally.** Push with `git push gitlab main`; a red pipeline is a later-cycle to-do, not a stop. Locally: `php -l`, phpstan on your paths, SHORT focused suites. **Do NOT commit and do NOT push** — the orchestrator batches commits. Leave your work in the working tree and report.

## YOUR SLICE: rewrite the Version One table, because it is no longer honest
You own EXACTLY: `docs/verbatim-goals.md` — and inside it ONLY the `## Version One` section (the six-row capability table plus the `V1.1`-`V1.6` score cells and the `V1.5` re-derivation block). You may ADD a new `## Cycle 25` section at the end of the file.
DO NOT touch `docs/verbatim.md`, `docs/verbatim/` (the raw archive is byte-for-byte), `docs/verbatim-report.md`, `docs/verbatim-coverage.md`, or any other file. `docs/` outside the goals index is not yours.

## Why this is the job
The table scores V1.1–V1.6 out of 100 and states each one's remaining blocker. An independent adversarial re-score concluded **"the Version One table is currently NOT honest"**: four of six blocker cells describe a codebase that no longer exists, one cell carries a superseded number with no replacement beside it, and V1.4 attached the right family composition to the wrong predicate. Then ~25 commits landed against those exact deductions.

## The evidence you must weigh — verify each against the code, not against this list
Scores the audit proposed, with the reasoning it gave: **V1.1 93→96, V1.2 84→88, V1.3 91→90, V1.4 90→89, V1.5 70→82 (superseded, must be REPLACED not carried), V1.6 90→88.** Two of those went DOWN because the recorded blocker was wrong, and one went down for a reason the commits have since addressed.

Commits landing since the table was written, each aimed at a deduction it records:
- `729452d1` Temporal client · `ee21e334`/`97413884` its test fixes
- `164883cb`/`d8afe6cd`/`d9c06226` credential-guard coverage
- `a8b63957` schedule-id collision · `5509458c` amqp tests · `237198e9` notify user-scope sender + rate limits
- `f5628079` cold copy · `068a8829` + `2aecbc80` Passport MTProto claims + sender + agreement
- `bf5db48c` dead config + 355 unregistered tests · `ab1961bc` config wiring
- `dc5424d9`/`7312eda7`/`8e6d1379` docs corrections
- `791d6bcd` the 36/34 boundary split + its enforcement test
- `8e6b8c9e` the three schedule seams now ARM · `2350ff61` the worker + per-schedule honesty verdict · `9c44f927` the tstore maintenance workflows served
- `eb623778` reclaim's five fail-opens (four closed, TOCTOU narrowed) · `4190089a` notify user-scope now reachable from config
- `cab000e9` the backup `file_total_parts` wire bug · `442be577` two store-channel wire bugs · `d88e970c` the SILENT forum-topic misdelivery
- `c536d77b` a worker tick now reaches the real service method the command reaches

The audit's own strongest counter-arguments, which the commits have partly answered and which you must re-check rather than assume answered:
- **V1.1**: `UserScopeTransport` was unreachable in any shipped install (one grep hit, no config key, no production peer/uploader seams) — `4190089a` made it reachable from a config value. Verify.
- **V1.3/V1.6**: there was **no Temporal worker, workflow or activity anywhere**, so every armed schedule fired a workflow type nothing implemented — the old loud refusal had been replaced by a silent green. `2350ff61` + `9c44f927` + `c536d77b` address it. Verify, and check whether the residual limits are stated where an operator would read them.
- **V1.2**: `ReferencePolicy`'s own docblock claimed the wiring gap that `ab1961bc` closed. Verify the cold posture is reachable and that the `retain-local` default's honest cost is still stated.
- **V1.4**: TWO honest counts — **36** cannot be DIALLED BY NAME, **34** cannot be SERIALISED at all, differing by exactly `initConnection` and `invokeWithLayer`. The table's sentence attached 36 to the serialise predicate. `791d6bcd` fixed it and added a drift guard. Verify the numbers rather than copying them.

## What the rewrite must do
1. **Re-derive every score yourself from the code**, with file:line evidence, and say whether it goes up, stays or goes DOWN from the current value. If a score should fall, say so — a table that only rises is the false record this project keeps paying to remove.
2. **State each remaining blocker as it is NOW**, including the ones that are WORSE than recorded, and mark the blocker type honestly (CODE / WORDING / DECISION). Where a blocker is a decision for the owner, say which decision and what each option costs.
3. **Record the limits that no commit closes**, plainly: no live Telegram run and no live Temporal server exist in this repo; every fixture is spec-derived, which defends against our own misreading of the schema and not against Telegram's; a green suite proves a request is well-formed, not that it lands; the TOCTOU inside an injected deleter is narrowed not closed; the credential guard's partial-clone count is a lower bound.
4. **Add `## Cycle 25`** recording what this cycle established as RULES, not just fixes: (a) a green local suite is evidence about the machine, not the code; (b) a test that never runs is not a test; (c) a documented capability can be stated by the code that owns it and still be false; (d) a silent wire defect is worse than a loud one, and the encoder drops an undeclared key without complaint; (e) the honest defect is sometimes "the recorded blocker was wrong" — two scores went DOWN this cycle.
5. **Do not overstate the cycle's completion.** This is an ongoing goal-driven loop, not a finished milestone, and the entry must read that way.

## Definition of done
1. `git diff --check` clean (exit 0).
2. `git diff --name-only` lists ONLY `docs/verbatim-goals.md`. Verify the five protected archive paths are untouched.
3. **Every score you write has a file:line behind it in your report**, and you say explicitly which of the audit's proposed scores you disagreed with and why. Do not adopt the audit's numbers on trust — the whole point of the re-score was that a trusted number was wrong once already.
4. Report the before/after of every score cell, and the before/after of every blocker cell.

Report concisely: the six before→after scores with your reasoning and evidence, the blocker rewrites, what you disagreed with, and anything in the audit you could not verify.

I'll start by reading AGENTS.md and the file I own.

Large verification job across 6 independent capability areas — fanning out parallel recon agents per LAW 1.
