You are lane `NULL-FK`, **child level L1** of the L0 orchestrator in `/home/me/Documents/projects/teleframe`. You own **ONE goal**: produce the measured inventory of every place the mirror tolerates a MISSING relation — a NULL foreign key, a `(0,0)` sentinel, or a soft link — because the operator has declared that after a full history ingest, **none of those should remain**, and each one is therefore a defect with a location.

## THE OPERATOR'S WORDS, WHICH ARE THE SPECIFICATION
> *"if we have added all telegram history whatever new update has the previous related data and **we dont need null fk**"*
> *"it cant ingest because of fk instead of null fk"*
> *"whatever comes to the system cant be a **surprise of relational data** but we have all of them in advance"*

So a NULL FK is not a stylistic nit — it is the visible symptom of *"we did not have the related row we expected."* After a full history, that should be impossible, so **every occurrence is a lead.**

## WHAT TO MEASURE — FOUR CATEGORIES, EACH WITH A COUNT AND A LOCATION
1. **Nullable FK columns.** A starting measurement from the integrator: `grep -rnE "\->(integer|bigInteger|unsignedBigInteger)\('[^']+'\)->nullable\(\)" src/Laravel/Migrations/*.php` returns **10** matches. **Re-derive that yourself** — it is a starting point, not an answer, and it will not distinguish a genuinely optional relation from a relation that was left nullable by accident. For each: which table, which column, what it points at, and **whether the relation is genuinely optional or the nullability is a modelling gap.**
2. **`(0,0)` sentinels.** A sibling lane measured **38** `{table}.{base}` sites declaring `{base}_id BIGINT NOT NULL DEFAULT 0`, and proved with a real payload that an absent optional peer is **stored** as `(0,0)` rather than omitted. Re-derive the count. For each site, is `(0,0)` a *correct* value meaning "no peer" (the migration for the newest claims exactly that), or a placeholder standing in for a relation we failed to capture?
3. **Soft links.** `docs/schema/mirror-relation-graph.md` now reports `soft 0`, but that figure has a known limit, recorded in the document itself: the generator classifies each table by the FIRST FK it finds, so a table carrying the tenant FK never reaches the `soft` branch. **Do not trust `soft 0`.** Derive the real soft-link set independently and say whether it is truly empty.
4. **Deliberately-unconstrained references.** `src/Laravel/Migrations/2026_09_14_299999_create_tf_foreign_keys.php` has a "Deliberately NOT declared here" section: the polymorphic `peer_type`/`peer_id` pair on `tf_messages`/`tf_dialogs`, and `tf_updates_message.message_id` / stars `msg_id` described as *"deliberate soft routing links (the row may be mirror-id or not yet mirrored); never FK'd."* **For each, state whether "not yet mirrored" is still true after a FULL history ingest** — because if it is not, the excuse is stale and the relation should be constrained.

## THE DELIVERABLE IS AN INVENTORY WITH VERDICTS, NOT A PROPOSAL
For every item: location, measured count, **and a verdict of exactly one of**:
- **LEGITIMATE** — the relation is genuinely optional in the domain (with the reason).
- **DEFECT** — the row should always have had its parent; this is a real gap, and it must be named so it can be fixed.
- **BACKLOG** — correct in principle, but it needs a migration that has not landed yet.

**Do not fix anything. Do not change any migration.** You are producing the map that decides what gets fixed. A count without a location is useless; a location without a verdict is worse.

## ARTIFACT
`docs/schema/null-fk-inventory.md` — a written inventory, each row carrying the command that measured it.

## RULES
- **Every number is measured by you, with the command, in the row that publishes it.** Never transcribe a count from a plan, a docblock, or a sibling lane's report — including the 10 and the 38 above, which are starting points you must re-derive. **A hand-fixed figure proves a sweep was incomplete.**
- **SQLite only. Do NOT run anything against MySQL and do NOT set `TELEFRAME_MYSQL=1`** — MySQL acceptance belongs to the `mysql-tests` GitLab CI job on ONE runner. Ten local lanes thrashing one shared MySQL server is what got this wave stopped.
- **NEVER poll a log waiting for a run.** Foreground, bounded `timeout`, read once. Exceeding it is exit 124 — a NAMED failure you report, then move on.
- **Never regenerate a generated file from a dirty tree** (D-012). The migrations are committed; verify `git status --short src/Laravel/Migrations/` is empty before you rely on the shipped DDL.
- Zero regex in `src/` outside `src/Laravel/`, `src/Schema/`, `src/Bot/`. `tests/` may use regex; your analysis scripts live in `/tmp`, never in the repo.
- Never `git add -A`, `git commit`, `git stash`, force-push, or rebase. **Do not commit**; the integrator does.
- Never read `.env`, never print a session value or a real credential. Never contact Telegram.
- An external error (429, quota, dropped stream, tool timeout) is NOT a stop — retry about every 10 seconds, then report.

## L1 CONTRACT
You own `docs/schema/null-fk-inventory.md` only. Do NOT touch any migration, `src/`, `tests/`, the dial pins, or the relation graph — **report, do not fix.** You MAY nest L2 subagents.

## REPORT BACK
- The four category counts, each with the command that produced it and each **re-derived**, with an explicit note where your number differs from the starting figure you were handed.
- Your inventory table: location · count · LEGITIMATE / DEFECT / BACKLOG · reason.
- **Which excuses are now stale** — specifically, is "the row may be mirror-id or not yet mirrored" still true after a full history?
- Whether `soft 0` is genuinely empty, given the generator's known blind spot.
- The single highest-value item on your list — the one whose absence would most often cost a live-ingested row.
- `git status --short` for your file.

I'll start by registering myself and getting oriented in the repo.

Registering myself, then measuring.

Starting figure confirmed at 10, but that grep is narrow. Let me derive it properly and broadly.

The starting grep has a blind spot — `foreignId` and `unsignedInteger` are excluded. Let me find those.

92, not 38 — my pattern is broader than the sibling's. Let me check the schema build harness and fan out the independent categories in parallel.

Let me build the real SQLite schema as ground truth, then fan out the independent categories.

Two L2 lanes running on categories 3 and 4. I own categories 1 and 2. Let me build the real SQLite schema as ground truth.

Now let me build the schema myself and dump the ground truth DDL.

52/52 migrations applied cleanly on SQLite, 270 tables. Now measuring categories 1 and 2 from the **built DDL**, not from grep.

`app_id` shows FK=NO despite the migration declaring `constrained()`. Let me verify — that would be a real finding.

My FK read was wrong — `PRAGMA foreign_key_list` needs a table argument. Re-measuring.

786 FK legs / 471 constraint groups across 270 tables. Now the real measurements.

Now category 2 — the `(0,0)` sentinels, measured from built DDL.

136, not 38. But the critical distinction: many `_id` columns are **Telegram-native scalars, not mirror relations**. Let me classify properly.

The `_id` suffix is a weak proxy — `max_id`, `random_id`, `dc_id` are Telegram scalars, not relations. Let me intersect with the repo's derived relation model.

Now let me intersect my default-0 set with the repo's own derived relation model — the authoritative discriminator.

Critical: all 207 singleParent relations are fully constrained, and none is a default-0 sentinel. Let me classify the 136 by what they actually point at.

Exactly **38** polymorphic pairs — matching the sibling's figure, and it's a genuinely distinct population. Now let me test whether the other 98 are real relations or Telegram scalars.

The 98 non-pair columns name real parents with FK-able keys. Let me test mechanically whether each is constrainable.

Now I have the clean taxonomy: 34 real sentinel-backed relations with zero FK. Let me collect the L2 results.

Both lanes alive. While they work, let me measure whether the 34 are genuinely FK-able by proving the constraint bites on the real schema.

Missing NOT NULL columns. Let me build the parent rows from the actual DDL.

`tf_photos` has its own FK to `tf_users` — a real relation I need to satisfy. Let me fix and rerun.

`account_id` FKs to `telegram_accounts(user_id)`. Let me satisfy the whole chain properly.

Even the valid parent is refused — `tf_users_photo` must have its own FKs. Let me check.

`tf_users_photo.id` is both a PK leg and an FK to `tf_users.id` — so my row's `id` must be 7. Let me correct.

`stripped_thumb` is NOT NULL with no default. Let me add it and capture the exact refusal.

Still refused with a valid parent — so the `(500)` case is the anomaly. Let me get the actual error.

My own error — `tf_users_photo` has no `user_id` column; `id` IS the user id. Let me correct and rerun.

The mechanism is now proven precisely. Let me capture the exact refusal reason.

All three refused including the valid parent — a stale FK on the renamed table is confusing things. Let me isolate cleanly.

`id=8` breaks `tf_users_photo.id → tf_users.id`. Let me use `id=7`.

Now the definitive measurement — sentinel vs orphan vs valid, with the control half.

My probe had a bug — all three inserts reused `id=7`, so the 2nd/3rd failed on the PRIMARY KEY, not a FK. Let me fix with distinct ids.

Now the measurement is clean and conclusive: **all three land**, including both orphans. Let me add the control half.

The control must not bite — my replacement DDL dropped the `stripped_thumb`/`id` legs. Let me verify what got built.

The `str_replace` didn't apply — the DDL uses lowercase `"constructor" text not null`. Let me match the real text.

My sed mangled the arg list. Let me write the corrected script cleanly.

**Definitive proof with a biting control.** Let me collect the L2 lanes.

Category 3 is done — **soft 0 understated by 14**. Let me write the inventory while the deferred lane finishes.

All 34 are single-type with a concrete parent — no polymorphic branch among them. Now let me check the L2 lane and write the doc.

Still running. Let me draft the doc with categories 1–3 measured, leaving category 4 for its return.

A sibling lane just added a migration (`001100_widen_tf_dialog_filters_id_to_bigint`). My schema was built before it. Let me verify my numbers still hold.

A sibling is actively working. Let me re-run my measurements against the current tree to stay honest.

The sibling's migration added 12 FK legs (798 vs 786). Let me re-derive all my counts on the current tree.

`fk_legs= 0` — build.php rewrote fks.json before fks.php ran. Let me fix the ordering and re-read.

All figures stable on the current tree. Let me collect the deferred lane.

Still working. Let me write the inventory now with categories 1–3, and add category 4 when it lands.

Let me collect the deferred lane and fix one number I need to re-derive precisely.

Let me tighten the §2.3 number, which I estimated rather than measured cleanly.

The taxonomy sums exactly to 136. Let me fix the imprecise §2.3 measurement block.

Still running productively. Let me verify the 34-item table in my doc against the measurement while waiting.

My §2.4 table matches the measurement exactly, row for row. Let me collect the last lane.

That lane is asking exactly the right question — whether its absent peer is a fixture artifact. Let me keep waiting.

Excellent — it's proving a real ingest *fails* under an FK, which is decisive for category 4. Let me continue waiting.

Both lanes are in. Category 4 produced a decisive finding. Let me write §4.

Let me add the summary table row and the tree-state correction the child flagged.

Now the tree-state correction — the child correctly flagged that my doc says "clean".

Let me verify the doc renders correctly and confirm I touched nothing else.

Clean — only my file is mine (plus my registry line). Let me register completion.

Lane complete. Report back:

## Category counts — all four re-derived, with commands

Baseline: **270 tables, 798 FK legs, 477 constraint groups**, from executing the **53** shipped migrations on in-memory SQLite.

| Cat | Mine | You gave me | Command |
|---|---|---|---|
| 1 Nullable FK | **9** (1 FK-covered) | 10 | built-schema `PRAGMA table_info` scan |
| 2 `(0,0)` sentinels | **136** | 38 | built-schema default-0 `_id` scan |
| 3 Soft links | **14** | `soft 0` | independent L2 re-implementation |
| 4 Deferred refs | **5** cases | 4 named | real-payload ingest proof |

**Where I differ — all three of your figures needed correction:**

1. **10 → 9.** Your grep *over*-counts (double-counts a `->change()` line in `make_user_id_unsigned_unique.php:142/163`) *and* *under*-counts (misses `telegram_accounts.app_id` — the one real nullable FK in the mirror, because the pattern excludes Laravel's `foreignId()`). It landed on a number describing no real column set.
2. **38 → 136.** The 38 is *correct for its class* — it's exactly the polymorphic `{base}_type`+`{base}_id` pairs. It was one class of three. The class that actually matters was invisible: **34 concrete-parent relations, none carrying a constraint.**
3. **`soft 0` → 14.** Genuinely understated. `bin/generate-relation-graph.php:220-231` returns on `$subjectForeignKeys[0]` — first FK wins, so every tenant-FK table never reaches the `soft` branch. All 14 sit on such tables.

**Stale excuses:** `tf_updates_message.message_id` — **the excuse is stale**. Its leg `(account_id, peer_type, peer_id, message_id)` *is* the `tf_messages` PK, and the parent is written one statement later in the same method. I proved FK + parent-first ordering ingests successfully; as-ordered it fails. But `tf_updates_messages` (singular/plural, one char apart) is **LEGITIMATE** — a delete-update creates guaranteed orphans by design. A blanket rule would have been wrong.

**`soft 0` is not empty: 14.** 6 recorded refusals + **8 unrecorded real gaps** (the `tf_dialogs_*` family, `tf_message_actions_users`, `tf_message_medias_ttl_seconds`) — in no `REFUSED` list, mechanically FK-able, documented nowhere.

**Roll-up: 42 DEFECT / 8 BACKLOG / 16 LEGITIMATE / 64 not-a-relation.**

**Highest value: the 11 `tf_users` class-B sentinels.** Same DDL shape as the legitimate `(0,0)` pairs, opposite meaning — no `_type` companion, so `0` cannot mean "no peer", and `0` is a plausible id rather than a visible NULL.

Two things I want to flag rather than bury: my first bite proof reported all-REFUSED and that was **my bug** (probe rows reused `id=7`, hitting a PK dup before any FK) — corrected, and recorded in the doc. And `git status` shows the migrations dir is **not clean** (sibling's untracked `001100`); I re-verified every count with it excluded, identical results.

`git status --short docs/schema/null-fk-inventory.md` → `?? docs/schema/null-fk-inventory.md` (655 lines, untracked, **not committed** — integrator's call). I touched no migration, `src/`, `tests/`, or the relation graph.
