You are lane `LIVE-ORDER`, **child level L1** of the L0 orchestrator in `/home/me/Documents/projects/teleframe`. You own **ONE goal, and it is the central one**: prove — or disprove — that the ingest path can place a row for ANY update that arrives from a live Telegram server, **without losing it to a foreign-key violation**.

## WHY THIS IS THE CENTRAL QUESTION
The operator's acceptance criterion, in his words: *"whatever happens in telegram is ultimately one update that is going to database… it must be able to start ingesting new updates plus requesting for live missing things. **It can't ingest because of FK instead of NULL FK.** … whatever comes to the system can't be a surprise of relational data."*

The architecture currently **catches** FK violations and files them as `fkClues` instead of raising (`src/Schema/Mirror/MirrorFactWriter.php`, ~lines 15-42, 168-195; `src/Laravel/MirrorIngesterFactory.php`). So an insert does not blow up — but the row is **LOST**, and the batch reports `inserted: 0`. The operator named that exact condition as the failure signal: *"it can be used as a sign of failure."*

**So the question is not "does it throw?" — it is "how often does the catch fire on ORDINARY traffic?"** If the answer is "never", the design is sound. If it fires whenever a peer or parent has not been seen yet, then live ingest silently drops rows and the whole integrity effort is cosmetic.

## THE DECISIVE EXPERIMENT — THIS IS YOUR DELIVERABLE
**Feed updates in ADVERSARIAL ORDER and measure whether rows land.**

The parent's own docblock says the batch is ordered parent-first *"precisely so a child cannot land before its parent"*. **That guarantee is only as good as its assumption.** Test the assumption:

1. Find a real, decodable update whose fact has a CHILD (a decomposed child table — e.g. a message with a photo/document/entities child, or a `updateDialogFilter` with title children). The 175 fixtures in `tests/Ingest/Concerns/EndpointFixtures/` are your payload source — read `GroupB.php`/`GroupC.php`/`GroupMN.php` for the convention.
2. Ingest it with **NO parent row present** (peer/chat/channel never seen). Measure: `inserted`, and every clue bucket (`fkClues`, `unmappedClues`, `valueClues`).
3. Then ingest the parent, then the SAME child again. Measure whether the row now lands.
4. **That third step is the whole operator's criterion in one test**: a live server re-delivers, and the system must converge. If the child lands only after the parent exists, then **any update arriving before its parent is permanently lost** unless something retries — and that is the defect to report.
5. **Measure, for how many of the 175 classified endpoints this holds.** Do NOT extrapolate from one. A per-endpoint figure is the deliverable.

## THE HONEST ANSWER IS VALUABLE EITHER WAY
- If the catch fires on ordinary traffic → **that is the finding**, quantified per endpoint, and it names the missing ordering/retry mechanism.
- If it does not → you have proven the forward-integrity property the operator asked for, and you have done it against a LIVE-SERVER update stream rather than a synthetic insert.

**Do not manufacture a green result.** If ingest loses rows, say so with counts.

## ARTIFACT
`tests/Ingest/LiveUpdatesLandWithoutFkLossTest.php` (new; `tests/Ingest/` is already registered in `phpunit.xml.dist` — verify rather than assume).

**SQLite only.** A green SQLite result is a real finding about ordering and the catch; SQLite enforces FKs when the pragma is on, so it exercises the mechanism. **Do NOT run anything against MySQL and do NOT set `TELEFRAME_MYSQL=1`** — MySQL acceptance belongs to the `mysql-tests` GitLab CI job on ONE runner. Ten local lanes thrashing one shared MySQL server is exactly what got this wave stopped.

## RULES
- **NEVER poll a log waiting for a run.** Foreground, bounded `timeout`, read the output once. Exceeding the timeout is exit 124 — a NAMED failure you report, then move on.
- **TDD, and the RED step is not optional.** Confirm a test fails for the RIGHT reason before implementing.
- **Never weaken an assertion, never `markTestSkipped` to reach green, never delete a test to pass.** If a test encodes a defect, fix the FIXTURE and keep or raise the assertion, recording why in its docblock.
- **A gate must prove it can fail** — ship a control half.
- **Every published number is measured in the task that publishes it**, with the command, in the file's own docblock. Never transcribe a count from a plan or another test's constant; the fixture count, the child count and the affected count are all re-derived by you.
- **Zero regex in `src/`** outside `src/Laravel/`, `src/Schema/`, `src/Bot/`. `tests/` may use regex.
- Never `git add -A`, `git commit`, `git stash`, force-push, or rebase — lanes share this worktree. **Do not commit**; the integrator does.
- Never read `.env`, never print a session value or a real `access_hash` value. Never contact Telegram, never run `teleframe:backfill` / `migrate:fresh` / `teleframe:daemon` / `teleframe:regenerate`.
- An external error (429, quota, dropped stream, tool timeout) is NOT a stop — retry the same call about every 10 seconds, then report.

## L1 CONTRACT
You own `tests/Ingest/LiveUpdatesLandWithoutFkLossTest.php` only. Do NOT touch `src/Schema/Mirror/MirrorFactWriter.php`, `src/Laravel/MirrorIngesterFactory.php`, any migration, the dial pins, or the relation graph — **report defects in them, do not fix them.** You MAY nest L2 subagents (their level is one below yours).

## REPORT BACK — THE HEADLINE FIRST
1. **Does the catch fire on ordinary live traffic?** State it plainly, with the numbers.
2. Your per-endpoint measurement: of how many classified endpoints did you test, how many place cleanly with no parent present, and how many lose the row to a clue. With the command that produced it.
3. **The convergence test**: after the parent arrives, does a re-delivered child land? This is the single most important line in your report.
4. Whether the parent-first ordering assumption in `MirrorFactWriter`'s docblock **holds**, **fails**, or **holds only when the parent was already seen** — and what that means for a live server.
5. Whether there is any RETRY mechanism today for a row lost this way. Measure it; do not assume. If there is none, that is a finding with a name.
6. `php -l` on your file, and your GREEN/RED output.
7. Any defect you found in `src/`, named precisely (file:line, what is wrong, what it would cost) — **reported, not fixed.**
8. `git status --short` for your file.

I'll start by orienting myself in the repo and understanding the mechanism I'm measuring.

FK enforcement is OFF by default (`PRAGMA foreign_keys = 0`). That's the first finding. Now the decisive run with enforcement ON.

Zero FK clues across all 175 endpoints with enforcement ON. Now I need to explain *why* — is it `parentFirst` working, or is there no FK edge at all?

Key finding: `tf_updates_pts_count` → FK to `tf_updates_pts` **and** `tf_updates` (two levels). My previous probe accumulated rows across endpoints, so parents persisted. Now the real adversarial test: **fresh DB per endpoint**.

**0 FK clues across all 175 endpoints**, FK enforcement ON, empty database. Now the control half — proving the gate *can* fire — plus convergence.

The mechanism is fully characterized. Control D fires the FK catch; control E converges. Now I check for a retry mechanism and confirm the row-loss impact.

Now let me check the retry/DL artifacts so I can measure the retry claim rather than assume it.

Now I have the full picture. Writing the test with a real RED step first.

The RED step caught a real second-order parent: `tf_updates` → `telegram_apps`. Let me measure whether that FK is nullable — the operator's exact "FK instead of NULL FK" wording.

The failure is **my test's** bug: I treat the seeded tenant as a payload-emitted row. `telegram_accounts` itself has an FK to `telegram_apps` — the harness's own tenant, not a decomposed fact. Let me verify nullability, then fix the narrowing.

Confirmed — this is the operator's exact wording realized in DDL: `telegram_accounts.app_id` is **nullable** pointing at a never-seeded `telegram_apps`. Now fixing my test's narrowing (the tenant is harness-seeded, not payload-emitted) and pinning that NULL-FK property.

Green: 7 tests, 216 assertions. Now I verify the numbers I published in the docblock are re-derived by the test itself, not transcribed from my probes.

My published numbers had two errors. Correcting them to the measured values and making the test itself print them, so they can't drift.

Now the test that re-derives those eight numbers so they cannot drift.

All 8 green, including the re-derivation gate. Now I verify the RED step honestly — that each gate actually fails when it should.

RED 1 confirmed — the enforcement gate is real, not decorative. Now RED 2: break the sweep's invariant and prove it detects it.

RED 2 confirmed, and it names the offending endpoint. RED 3: the convergence and ordering gates.

All three RED steps confirmed for the right reasons. Restoring and running the full file plus the surrounding suite to confirm no regression.

A sibling lane is adding a `CluesCommand`. That bears directly on my retry finding — let me check whether it re-drives lost rows or only observes.

One citation is off by a line. Fixing it — the retry claim is the most consequential thing this file asserts.

Lane `LIVE-ORDER` report.

## 1. Does the catch fire on ordinary live traffic? **NO.**

**0 FK clues out of 175 endpoints**, each ingested into an empty database with FK enforcement ON. Not "rarely" — zero.

## 2. Per-endpoint measurement

`vendor/bin/phpunit --no-coverage tests/Ingest/LiveUpdatesLandWithoutFkLossTest.php`

| measurement | value |
|---|---|
| endpoints swept | 175 |
| fired `fkClues` | **0** |
| fired `NOT NULL` (same bucket) | **0** |
| raised | **0** |
| emitted ≥1 decomposed child row | 94 |
| distinct fact tables touched | 23 |
| distinct (child→parent) FK pairs | 44 |

**A prior finding that changes everything:** `RunsMigrations::defineIngestDatabase()` omits `foreign_key_constraints`, so `PRAGMA foreign_keys = 0` on the inherited connection. **Every existing ingest test in this repo measures a database that is not checking.** My file turns enforcement on and asserts it's on. Any "no FK clue" reading elsewhere in this suite is vacuous.

## 3. The convergence test — IT CONVERGES

| step | `inserted` | `fkClues` | rows held |
|---|---|---|---|
| child alone, parent in no batch | 0 | 1 | **0** |
| parent arrives | — | — | 1 |
| **same child redelivered** | **1** | **0** | **1** |

First attempt, empty clues. Re-delivery alone heals it — no backfill, no operator action.

## 4. The parent-first assumption: **holds — and holds structurally, not by luck**

The invariant: *every decomposed child row's FK parents are either the tenant or a table the same payload emits.* **0 violations across 175 endpoints**, against FK edges read live from the schema.

The deepest edge is `tf_updates_pts_count` → `tf_updates_pts` — a **two-level** grandchild, the shape the Kahn sort exists for. **17 endpoints emit it; all 17 also emit its parent. Zero orphans.** Not enforced by a check: both rows come from two fields of the same TL payload node, so they are present or absent *together* by wire construction. The relational shape follows the wire shape.

## 5. Retry mechanism: **none — named `lostToFkClue`**

Measured, not assumed. `IngestConsumer.php:479` strikes `attempt` only in `catch (\Throwable $e)`; past cap, dead-letter (`:494`). The FK catch **returns a clue string — it does not throw** — so `ingest()` returns normally and the consumer ACKs. Retry and dead-letter are both unreachable from a caught FK violation. Only `teleframe:backfill` repairs it, by re-reading a pts *range*, operator-triggered.

**This costs nothing today because the count is zero.** It is a latent exposure: the day the catalog grows a child whose parent a payload doesn't carry, that row is lost permanently and silently.

A sibling lane's new `CluesCommand` makes the loss *reported* (exit 1). By grep, it re-drives nothing — observability delivered, repair not.

## 6. `php -l` + GREEN

```
No syntax errors detected
OK (8 tests, 219 assertions)   Time: 01:41
```

Three RED steps verified for the right reason: enforcement gate off → fails; injected FK clue on `updateNewMessage` → fails naming it; convergence assertion inverted → fails with the real report.

## 7. Defects in `src/` — reported, not fixed

1. **`tests/Ingest/Concerns/RunsMigrations.php:31-38`** — sqlite config omits `foreign_key_constraints`. Not `src/`, but it is why the defect below was invisible.
2. **`src/Schema/Mirror/MirrorFactWriter.php:723-724`** — the catch converts the FK failure into a clue and the row is lost. Sound *today* (measured 0/175); unsafe the moment an orphan is reachable. **Named: `lostToFkClue`** — lost row, `inserted` uncounted, entry ACKed, no retry, no re-drive.
3. **`src/Schema/Mirror/MirrorFactWriter.php:723`** — the arm matches on message substring `'FOREIGN KEY'`/`'foreign key'`, while every other arm reads driver codes. SQLite raises `SQLSTATE[23000]/19` where SQLSTATE names every constraint; the phrase is what disambiguates. Consistent with the file's own stated position, so **not a defect** — flagged only because it is the one load-bearing text match.

One thing I got wrong and corrected: my first draft of the invariant test swept in the harness-seeded `telegram_accounts` (which has its own FK to `telegram_apps`), reporting 175 false orphans. Fixed to measure the *delta*. Assertion unchanged.

Incidentally, the operator's exact wording is realized in DDL: `telegram_accounts.app_id` is **nullable** pointing at a never-seeded `telegram_apps` — the schema already prefers NULL FK, which is why the sweep is clean.

## 8. `git status --short`

```
?? tests/Ingest/LiveUpdatesLandWithoutFkLossTest.php
```

My file only. Not committed (integrator's job). No `src/` change. No MySQL touched; `TELEFRAME_MYSQL` never set.
