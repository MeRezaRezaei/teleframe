Autonomous slice in the PHP repo /home/me/Documents/projects/teleframe (branch `main`). You have the worktree to yourself. Read AGENTS.md first and obey it: `docs/verbatim*` is a BYTE-FROZEN archive — you may READ it, never write it.

## GATE DISCIPLINE — the project's standing rule, do not break it
**The long test runs go to GitLab CI. NEVER run the full `vendor/bin/phpunit` or `composer verify` locally.** Push with `git push gitlab main`; a red pipeline is a later-cycle to-do, not a stop. Locally: `php -l`, phpstan, `php bin/standalone-smoke.php`, and SHORT focused suites. **Do NOT commit and do NOT push** — the orchestrator batches commits. Leave the work in the tree and report.

## YOUR SLICE: the Version One capability table in the goals ledger is no longer honest
You own EXACTLY: `docs/verbatim-goals.md`, and inside it only the `## Version One` section (the six-row capability table, the `V1.1`–`V1.6` score cells, and the `V1.5` re-derivation block). You may ADD a `## Cycle 25` section at the end of the file.
DO NOT touch any other file.

## Why
The table scores V1.1–V1.6 out of 100 with each one's remaining blocker. An independent adversarial pass concluded it was **not honest**: four of six blocker cells describe a codebase that no longer exists, one cell carries a superseded number (V1.5's `70`) with no replacement beside it, and V1.4 attached the right family composition to the wrong predicate. Then roughly twenty-five commits landed against exactly those deductions.

**Proposed scores from that pass, which you must treat as claims and not as facts:** V1.1 93→96, V1.2 84→88, V1.3 91→90, V1.4 90→89, V1.5 70→82 (must be REPLACED, not carried), V1.6 90→88. Two of those went **down** because the recorded blocker was wrong. A trusted number has already been wrong once in this project's history, so re-derive rather than adopt.

## The commits to weigh — verify each against the code, not against this list
`729452d1` Temporal client · `ee21e334`/`97413884` its test fixes · `164883cb`/`d8afe6cd`/`d9c06226` credential-guard coverage · `a8b63957` schedule-id collision · `5509458c` amqp tests · `237198e9` notify user-scope sender + rate limits · `f5628079` cold copy · `068a8829`+`2aecbc80` Passport MTProto claims + sender + agreement · `bf5db48c` dead config + 355 unregistered tests · `ab1961bc` config wiring · `dc5424d9`/`7312eda7`/`8e2d1379` docs corrections · `791d6bcd` the 36/34 boundary split + drift guard · `8e6b8c9e` three schedule seams now ARM · `2350ff61` the worker + per-schedule honesty verdict · `9c44f927` tstore maintenance workflows served · `eb623778` reclaim's five fail-opens · `4190089a` notify user-scope reachable from config · `cab000e9` the backup `file_total_parts` wire bug · `442be577` two store-channel wire bugs · `d88e970c` the SILENT forum-topic misdelivery · `c536d77b` a worker tick reaches the real service method · `a94f90c7` two unclassified config keys.

## The blockers that were recorded, and what the commits did about them
- **V1.1** — the MTProto user-scope sender and rate-limit enforcement were deferred. Shipped, but then found **unreachable in any shipped install** (one grep hit, no config key, no production peer/uploader seams); `4190089a` made it reachable from a config value. Verify.
- **V1.2** — a cold copy depended on the local index and file until the policy was switched. `f5628079` shipped the posture, `ab1961bc` made it switchable from config, `eb623778` found and closed four fail-opens in its reclaim proof. Verify, and confirm the `retain-local` default's honest cost is still stated.
- **V1.3 / V1.6** — the recurring schedule was not armed / an app call could not recur without a host-bound client. Then the real blocker turned out to be larger: **there was no Temporal worker, workflow or activity anywhere**, so an armed schedule fired a workflow type nothing implemented — a loud refusal had become a silent green. `2350ff61`+`9c44f927`+`c536d77b` address it. Verify, and check the residual limits are stated where an operator reads them.
- **V1.4** — TWO honest counts: **36** methods a host cannot DIAL BY NAME, **34** that cannot be SERIALISED at all, differing by exactly `initConnection` and `invokeWithLayer`. The table attached 36 to the serialise predicate. `791d6bcd` fixed it and added a drift guard. Re-derive both numbers yourself.
- **V1.5** — the MTProto claim channel. `068a8829` shipped it, then `2aecbc80` found it was **unreachable** (a real `Message` has `from_id` and no `from` field, so the test's fixture was a shape Telegram never sends) and that its agreement check was **denial-enabling**. Verify both.

## What the rewrite must do
1. **Re-derive every score from the code** with file:line evidence, saying whether it goes up, stays or goes **down**. A table that only rises is the false record this project keeps paying to remove — if a score should fall, say so.
2. **State each remaining blocker as it is NOW**, with an honest blocker type (CODE / WORDING / DECISION). Where a blocker is a decision for the owner, name the decision and what each option costs.
3. **Record the limits no commit closes**, plainly: no live Telegram run and no live Temporal server exist in this repo; every fixture is spec-derived, which defends against our own misreading of the schema and not against Telegram's; a green suite proves a request is well-formed, not that it lands; the TOCTOU inside an injected deleter is narrowed, not closed; the credential guard's partial-clone count is a lower bound; `DatabaseDumper` does not fork `pg_dump`.
4. **Add `## Cycle 25`** recording what this cycle established as RULES, not just fixes: (a) a green local suite is evidence about the machine, not the code; (b) a test that never runs is not a test; (c) a documented capability can be stated by the code that owns it and still be false; (d) a silent wire defect is worse than a loud one, because the encoder drops an undeclared key without complaint; (e) the honest finding is sometimes "the recorded blocker was wrong" — two scores went down this cycle; (f) a duplicated expectation is only compared to reality by a gate.
5. **Do not overstate completion.** This is an ongoing goal-driven loop, not a finished milestone, and the entry must read that way.

## Definition of done
1. `git diff --check` clean (exit 0).
2. `git diff --name-only` lists ONLY `docs/verbatim-goals.md`.
3. Every score you write has file:line behind it, and you state explicitly which of the proposed scores you disagreed with and why.
4. Report the before/after of every score cell and every blocker cell.

Report concisely: the six before→after scores with reasoning, the blocker rewrites, what you disagreed with, and anything you could not verify.

I'll start by reading the governing docs and the current ledger.

I own the ledger write; verification is parallel-shaped, so six independent read-only probes go out as siblings now.

Six verification probes in flight. Collecting results.
