You are an L2 research/measurement agent in /home/me/Documents/projects/teleframe, branch `main`. Your job is to ANSWER A DESIGN QUESTION BY MEASUREMENT, then write the answer into the decisions record. You do NOT implement anything in `src/`.

# The question

The foreign-key plan wants every `tf_*.account_id` to carry a CASCADE FOREIGN KEY to `telegram_accounts(user_id)` — 266 tables, tenant isolation, one constraint each. A previous lane measured that this **cannot be declared as specified**, and stopped. Its two findings, which you must confirm or refute:

**BLOCKER 1 — MySQL error 3780, signed/unsigned mismatch.**
`tf_*.account_id` is `unsignedBigInteger` → `BIGINT UNSIGNED`. `telegram_accounts.user_id` is `bigInteger` → **signed** `BIGINT`. MySQL rejects the pair:
```
ERROR 3780 (HY000): Referencing column 'account_id' and referenced column 'user_id' in foreign key constraint 'account_tenant_fk' are incompatible.
```
The lane's control probe: byte-identical DDL with the parent made `BIGINT UNSIGNED` was accepted, a valid insert landed, and an orphan was refused with `ERROR 1452 (23000) ... ON DELETE CASCADE`.

**BLOCKER 2 — six shipped FKs already contradict the plan's premise.** These point `account_id` at `telegram_accounts.**id**` (the app row id) rather than `user_id`: `tf_channel_updates`, `tf_update_routing`, `tf_update_differences`, `tf_updates`, and two more. With `id=1, user_id=1724372757` and `PRAGMA foreign_keys = ON`, they REFUSE every real engine row. They are dormant only because sqlite ships the pragma OFF. `TeleframeClient.php:113` documents `accountId` as the **Telegram** user id, so the engine writes the Telegram id and those six constraints are the defect.

# What to determine

For each candidate design, MEASURE it on the real MySQL 8.4 available on this machine (`sudo -n mysql`, unix-socket auth works — the previous lane used it). Use a **scratch database you create and drop**, never the application's. Probe scripts live in `/tmp/codeg-acp/2052-eee7bf6a/opencode/`, NEVER in the repo tree.

1. **Candidate A — make the parent unsigned.** `telegram_accounts.user_id` → `unsignedBigInteger`. Determine EVERY file that must change and every hazard: the create migration, any drift-fix/alter migration that also declares it, the Eloquent model cast, and what happens to EXISTING INSTALLS (an `ALTER` is required; does the repo's migration style support adding one, or does it edit in place?). Establish whether Telegram ids are provably non-negative (cite the source — the TL, or the schema — not your intuition).

2. **Candidate B — make the child signed.** `tf_*.account_id` → signed, across 266 tables. Measure whether this is even expressible as one migration, and what it costs.

3. **Candidate C — a separate unsigned carrier column on `telegram_accounts`.** e.g. an added `user_id_key BIGINT UNSIGNED` maintained alongside `user_id`, or a MySQL **STORED generated column**. MEASURE whether MySQL permits a FK to reference a STORED generated column, and specifically whether `ON DELETE CASCADE` is permitted on such a reference (MySQL restricts `ON UPDATE CASCADE` / `ON DELETE SET NULL` on generated columns — verify what it does with `ON DELETE CASCADE`, do not assume). If C is viable it avoids editing the parent column type at all.

4. **Candidate D — drop the constraint idea for the tenant and enforce it in the writer instead.** Assess honestly whether the existing per-row clue mechanism plus a `MirrorFactWriter` assertion is a real substitute or a decoration. Note that a dead lane already found `MirrorFactWriter fkClues` / `PeerShapeTool` are UNVERIFIED in this repo.

5. **For Blocker 2 specifically:** determine the correct disposition of the six `account_id -> telegram_accounts.id` FKs. Options: retarget them to `user_id`, drop them, or leave them. MEASURE what each does to a real row on a real engine. This is arguably the more urgent defect than the missing 266 — say so if you find it is.

For every candidate, report: what you ran, the verbatim output, whether it works, and what it costs. **A candidate you did not execute is not a candidate.**

# Then write it down

Append a decision entry to **`docs/decisions.md`** in the existing style (see D-001/D-002/D-004 for the format: what was decided, alternatives considered, the why, what evidence would make it wrong). Follow the renumbering convention already established there — read the tail first and take the next free `D-0NN`; if `D-003` already exists (it does), do not reuse it. The entry must record the RECOMMENDED design, the measured basis for it, and the evidence that would falsify it.

Also append a registry line to `docs/agent-registry.md`: agent id `open_code/TenantFkDecision`, LEVEL L2, rung `plan`, parent L0 orchestrator, artifact `docs/decisions.md` + scratch probes in `/tmp`, start time, timestamp of that first action. **Registry line FIRST, before any other work.**

# Hard constraints
- **Every command carries a real timeout**: `timeout -k 5 <secs> <cmd>`, seconds IMMEDIATELY after the flags.
- **Never print a session value, `access_hash` VALUE, API hash, or DB password.**
- **NEVER touch Telegram, never read `.env`, never run `artisan teleframe:backfill` / `migrate:fresh` / `teleframe:daemon` / `teleframe:regenerate`.**
- **Do NOT edit anything in `src/`.** Do not edit migrations, do not move the dial pins, do not touch tests. Your ONLY repo writes are `docs/decisions.md` and your own registry line. You are deciding, not building — a later lane implements whatever you recommend.
- You MAY create and drop a scratch MySQL database.
- A comment carrying a wrong number is a defect — only publish numbers you measured, with the command.

# Report back
1. Registry line.
2. Confirm or refute Blocker 1 and Blocker 2, with verbatim evidence.
3. Per candidate A–D: the command, the output, verdict, cost. Explicitly mark any you did NOT execute.
4. Your recommended design and why it beats the others.
5. The urgency call on Blocker 2 versus the missing 266 constraints.
6. The decision entry you wrote (quote it).
7. Your commit SHA.
8. Anything in the plan that is false, plainly.

I'll start with the registry line, before any other work.

Registry line first, before any other work.

Registry line written. Now let me measure the environment and the current repo state in parallel.

MySQL 8.4.11 confirmed. D-003 exists, so next free is D-005. Now let me investigate the repo facts in parallel.

Now let me read the key source-of-truth files in parallel.

Six FK sites confirmed at the DDL level. Let me identify their exact table names and check the model casts.

Key structural finding already: **no shipped migration uses `->change()`** — the curated dial has no precedent for altering an existing column type. Now let me build the scratch database and start measuring.

Now the core measurement work. Probe 1 — confirm or refute **Blocker 1** (error 3780).

Probe bug — duplicate primary key in my DDL. Fixing:

**Blocker 1 CONFIRMED verbatim.** Now the control probe, plus the type-compatibility of the six shipped FKs.

MySQL requires the `UNIQUE(user_id)` the plan mentions. Adding it:

Control confirmed. Now the cascade check (script halted at the expected 1452):

**Blocker 1 fully confirmed with a complete control.** Now Probe 2 — **Blocker 2**, the six shipped FKs. Measuring all three dispositions on a real engine, while I check what the writer actually writes.

**Blocker 2 CONFIRMED** — a real engine row is refused. Now the remaining two dispositions and tracing where `account_id` actually comes from.

Decisive: line 160 writes `$accountId` straight into every mirror row. Let me trace where it originates.

**Blocker 2 confirmed** — four independent sources, including `TelegramAccount.php:147`: *"the only identity a session carries … **not the vault row id**"*. Now the remaining dispositions.

All three dispositions measured. Now establishing whether Telegram ids are **provably** non-negative — from the TL/schema, not intuition.

Important — the repo already made a deliberate signed-vs-unsigned decision with a stated reason. Let me read it in full.

Decisive measured basis found. Now **Candidate A** — make the parent unsigned.

Candidate A works. Now its **hazards** — ordering, negative values, and the `UNIQUE` index.

H1 revealed something stronger: the FK can't even be **created** while the parent is signed. Let me restructure to measure the forced ordering.

H0 is the finding I already measured — removing it so the script continues past it.

Forced, one-way ordering confirmed. Now H2–H5 (negative values, `UNIQUE` with duplicates, NULL tenants):

Two real hazards found. Let me redo H5 cleanly (it only failed as fallout of H3) and check non-strict behaviour:

Candidate A measured. Now **Candidate B** — make the 266 child columns signed. The decisive question is what it does to the 54 existing mirror FKs.

My DDL bug — `peer_id` can't be NULL in a PK. Fixing:

**Candidate B REFUTED decisively** — `ERROR 3780` on the very first table. Let me quantify the real blast radius and cost.

Note: **211** direct declarations, not 266 — the 266 is a table count. Let me measure the true column population the way D-004 did, by booting the real migrations.

My FK enumeration found only 6, but D-004 measured 54 mirror constraints — my grouping is wrong. Let me verify directly.

Corrected — my grouping was buggy. Let me get the final precise numbers.

Let me verify where the non-direct `account_id` columns come from, so my numbers are exact.

One `tf_*` table has no `account_id` at all. Let me identify it — that's a concrete plan defect.

**Major finding.** `tf_accounts` already exists with `unsignedBigInteger('id')->primary()` and the comment *"ids come from Telegram"* — an unsigned Telegram-id registry already in the repo. Let me check whether it is actually populated.

`tf_accounts` is an unsigned Telegram-id registry already maintained by the account lifecycle observer. Let me verify the decisive precondition: is it populated for every account that writes mirror rows?

The observer hooks `TfAccount`'s own lifecycle — it does **not** auto-populate from the vault. Let me verify what actually creates `tf_accounts` rows.

Confirmed: **nothing in `src/` creates `TfAccount` rows** — every reference is a read or a constant. Now **Candidate C**, the generated column. The specific question is whether `ON DELETE CASCADE` is permitted.

`ON DELETE CASCADE` to a STORED generated column was **accepted**. Let me verify the constraints actually exist and cascade functionally.

**Candidate C2 is fully viable.** Two hazards left to measure: C1's drift, and what a negative `user_id` does to a generated unsigned column.

C1 drift and C2's negative-value refusal both measured. Fixing my probe bug on the CAST form:

**Critical C2 finding:** the bare form refuses negatives (ERROR 1264); the explicit `CAST` form **silently wraps** to `18446743072474983726` even in strict mode. Now **Candidate D** — is the writer a real substitute or decoration?

Correction found: `PeerShapeTool` **is** a real class with a real test. Let me read how `fkClues` is actually built — this decides Candidate D.

**Candidate D refuted** — `fkClues` is built *only* by string-matching a database FK violation (`MirrorFactWriter.php:606-613`), so it is downstream of enforcement and can never replace it. Let me check whether the writer is even tenant-aware.

**Decisive:** `write(ConnectionInterface $db, array $rows)` has **no tenant parameter** — the writer is never told which account a batch belongs to. Let me check line 1054's `?? 0` default.

Now the last open question for A: does the repo's migration style support an `ALTER`? And let me measure the real cost difference between A (1 small table) and B (266 tables).

Now the cost measurement — A touches one table, B touches 265. Let me measure both.

Cost measured: **A = 0.149 s** on one table; **B = 23.35 s** for 265 empty-table ALTERs (floor, zero rows). Final end-to-end proof of the recommended design:

Recommended design proven end-to-end. Cleaning up the scratch databases:

All scratch DBs dropped; the `teleframe` app DB was never touched. Let me confirm the decisions file format and write the entry.

Now writing the decision entry.

Only my two permitted docs changed. Committing:

Complete. Report:

## 1. Registry line (written FIRST, before any other work)

```
| 2026-10-04T10:27:44+02:00 | `open_code/TenantFkDecision` | L2 | plan | L0 orchestrator |
  `docs/decisions.md` (D-005 tenant-FK design decision), scratch MySQL probes in
  `/tmp/codeg-acp/2052-eee7bf6a/opencode/` | 2026-10-04T10:27:37+02:00 | 2026-10-04T10:27:44+02:00 |
```

## 2. Blocker 1 — CONFIRMED (and stronger than reported)

`ERROR 3780 (HY000): Referencing column 'account_id' and referenced column 'user_id' in foreign key constraint 'account_tenant_fk' are incompatible.`

Stronger than the prior lane recorded: the constraint cannot be **created** while the parent is signed, so the ordering is **forced and one-way** — reverting the parent afterwards gives the same 3780. Control passed: unsigned parent → FK accepted, real row in, orphan refused `ERROR 1452`, cascade 1 row → 0.

## 3. Blocker 2 — CONFIRMED

The six are exactly `tf_updates`, `tf_update_state`, `tf_update_routing`, `tf_channel_participants`, `tf_channel_updates`, `tf_update_differences` — all resolving to `telegram_accounts.**id**`. A real engine row: `ERROR 1452 … REFERENCES telegram_accounts (id)`. The only value they admit is the app row id `1`.

## 4. Candidates — all executed

| | verdict | cost |
|---|---|---|
| **A** parent unsigned | **WORKS** | **0.149 s**, one small table |
| **B** 265 children signed | **REFUTED** — `ERROR 3780` vs the 48 shipped mirror FKs | 23.35 s floor, 265 non-atomic ALTERs |
| **C1** real carrier | works, **drifts** (`user_id=300` beside `key=100`) | silent corruption |
| **C2** STORED generated | **WORKS** incl. `ON DELETE CASCADE` | bare form refuses negatives; `CAST` form wraps to 2^64−x **even in strict mode** |
| **D** writer | **REFUTED** — `fkClues` is built *only* by string-matching a DB FK violation | downstream of enforcement; `write()` has no tenant param |

None skipped. Probes: `p1…p10`, `cost_b.sql`, `p5–p9`.

## 5. Recommendation

**A**, as a new additive migration, with **C2 as the recorded fallback**. Order: retarget the six → A → the remaining 259.

Two findings worth your attention: A's real gate is **duplicate `user_id`** (no `UNIQUE` exists today — `ERROR 1062` mid-`ALTER`), and non-strict mode would **silently clamp a negative to 0**. Also `tf_accounts.id` is *already* the unsigned Telegram-id PK ("ids come from Telegram") — but **nothing in `src/` creates a `TfAccount` row**, so it is not a usable target yet.

## 6. Urgency

**Blocker 2 outranks the missing 265 — the plan has this backwards.** An absent constraint is a missing net; a *wrong* one is an active hazard. Any host adopting the plan's own pragma recommendation (`:104`) refuses every real engine row on those six tables — the ingest path fails at the first write, and Phase 1 would add 259 constraints to a schema holding six booby-traps.

## 7. Decision entry

`docs/decisions.md:386` — **D-005**,338 lines, both blockers, all five candidates with verbatim output, the `tf_accounts` finding, urgency call, falsifiers, and three plan-figure corrections (265 not 266 tables carry `account_id`; only 211 declared directly; `user_id` has no `UNIQUE`).

## 8. Commit

**`00ada55743d10fc830904cea6387be0c53ae0e6d`** — docs only, working tree clean, no `src/` edit.

## 9. Plainly false in the plan

- Phase 0's constraint **cannot be declared as specified** — it fails at DDL, not at runtime.
- Phase 0 never states Telegram ids are non-negative, which Candidate A depends on; the TL proves nothing (`long` is signed). It rests on the repo's own comments.
- "266 tables" is **265** — `tf_accounts` has no `account_id`.
- The plan mandates `PRAGMA foreign_keys = ON` at `:104` while six shipped constraints contradict the value the engine writes. Turning the pragma on is what arms them.
- Phase 0 claims the "already the value every mirror row carries" premise without noticing six constraints disagree with it.

Not pushed — say the word and I will.
