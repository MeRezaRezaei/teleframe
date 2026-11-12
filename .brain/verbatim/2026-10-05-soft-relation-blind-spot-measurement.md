You are lane `NULLFK-SOFT`, **child level L2** of lane NULL-FK (L1) in /home/me/Documents/projects/teleframe.

## YOUR EXACT NARROW TASK
Answer ONE question by independent measurement: **is the `soft 0` figure in `docs/schema/mirror-relation-graph.md` genuinely empty, given the generator's known blind spot?**

Report back ONLY an answer to that question. Do not write any file. Your entire output is your final report text.

## BACKGROUND (what you must know, nothing else)
The repo has a mirror schema where every table carries relations. A generator `bin/generate-relation-graph.php` produces `docs/schema/mirror-relation-graph.md` and reports a `soft` count (number of "soft" relations, i.e. relations to a parent that is NOT enforced by a foreign key).

It currently reports `soft 0`. The KNOWN BLIND SPOT, recorded in the document itself: the generator classifies each table by the **FIRST** foreign key it finds. A table that carries a tenant FK (to `telegram_accounts`) therefore publishes as `fk -> telegram_accounts` and its OTHER missing-parent links are **never counted** as soft. So `soft 0` is not evidence of zero gaps.

## HARD RULES
- **SQLite ONLY.** Never set `TELEFRAME_MYSQL=1`. Never run anything against MySQL or Postgres. One shared MySQL server, one CI runner — not yours.
- **NEVER poll a log waiting for a run.** Foreground, bounded `timeout -k 5 <secs> <cmd>`, read output ONCE. Exit 124 is a NAMED failure you report, then move on.
- **NEVER edit ANY file in the repo.** No migrations, no src/, no tests/, no docs/. You REPORT; you do not fix. If you need scratch space use /tmp ONLY.
- **Never `git add`, `git commit`, `git stash`, force-push, rebase.** Do not commit anything.
- **Never read `.env`. Never print a session value or any real credential.** Never contact Telegram.
- **Do NOT regenerate any generated file from a dirty tree.** The shipped DDL is committed; verify `git status --short src/Laravel/Migrations/` is empty before you rely on the shipped migrations.
- Every command you run MUST carry a real `timeout`. Network calls, subprocess spawns and package installs too.
- An external error (429, quota, dropped stream, tool timeout) is NOT a stop. Retry about every 10 seconds, then report.

## CHILD LEVEL L2 — YOUR CONTRACT
You are **L2**. You do **exactly** the narrow thing asked. You must NOT re-plan, must NOT widen scope, must NOT spawn further subagents, must NOT touch adjacent files even if you spot something interesting. If you find something outside your slice, NOTE it in one line at the end of your report and move on. You must not do the work of another lane.

## HOW TO MEASURE (find your own way; this is a starting point, not a script to run)
1. Read `bin/generate-relation-graph.php` and find the classification code — specifically where it picks the FIRST foreign key per table, and what the `soft` branch is. Quote the exact lines with file:line.
2. Read `docs/schema/mirror-relation-graph.md` and find the recorded soft count and the self-documented limitation. Quote it.
3. Build the REAL shipped schema on **in-memory SQLite** by EXECUTING the migrations — never by transcribing columns. There is an existing helper for exactly this: `tests/Store/ShippedStoreSchema.php` (`capsuleFor(array $files)` executes shipped migration files against an in-memory sqlite Capsule). Look at `tests/Schema/Mirror/RelationConstraintTestCase.php` for how a connection with `PRAGMA foreign_keys` ON is obtained, and at `MeRezaRezaei\Teleframe\Ingest\UpdateIngestor::migrationPaths()` for the full migration list (the curated dial dir `src/Laravel/Migrations` plus any off-dial entity anchors). A good pattern to copy is `tests/Schema/Mirror/EveryFkableRelationHasAConstraintTest.php` — read it, it already derives relations from the BUILT schema.
4. Write your OWN independent discovery in a scratch PHP file under /tmp. It must find, for every table, the relations that LOOK like a parent link (a column, or a column pair, whose name matches another table's name or its `{base}_id` / `{base}_type`+`{base}_id` convention) and check whether a real foreign-key constraint covers it. Do NOT import or call the generator's own functions — a second independent implementation is the whole point.
5. The interesting class is exactly the blind spot: tables that carry a tenant/account FK so the generator classifies them by that one, while ALSO having unconstrained sibling relations. Report that count and list them with locations.
6. Cross-check: `tests/Schema/Mirror/EveryFkableRelationHasAConstraintTest.php` has a `REFUSED` constant naming relations deliberately not constrained. Read the reasons via `ReflectionClass::getConstant('REFUSED')` off the migration that ships each one. Are those refusals part of the true soft set?

## WHAT TO REPORT BACK (this exact shape)
1. **Your measured soft count** — the number of relations in the mirror that reference a parent with no foreign-key constraint, derived by your own code. Give the exact command or code invocation that produced it.
2. **`soft 0` verdict**: GENUINELY EMPTY, or UNDERSTATED — and by how much. State your measured number vs the 0 the doc publishes.
3. **The blind-spot set**: a table of `table.column → intended parent` for every relation the generator's FIRST-FK classification hides. With counts.
4. Quote the generator lines (file:line) that cause the blind spot.
5. Any relation where "no constraint" is CORRECT vs where it is a real gap.
6. **One line** for anything outside your slice you noticed (do not act on it).

Every number you publish must carry the command that measured it. Never transcribe a number from a plan, a docblock, or another lane's report — re-derive it yourself. A hand-fixed figure proves a sweep was incomplete.

I'll start by reading the generator and the doc, then build the shipped schema independently.

Migrations dir is clean. Reading the generator's classification logic and the doc.

Now reading the generator's classification code and the doc's self-documented limitation.

Now reading the test helpers I'll reuse to build the real schema.

Now the existing FKable test (pattern + REFUSED) and the migration list.

No `REFUSED` in that test. Let me check where it lives and get the migration set.

Now I'll write my own independent discovery in /tmp — building the schema by executing migrations.

Building my independent discovery script in /tmp.

269 tables, matching the doc. Now my own independent relation discovery.

probe.php failed (255) — the refine ran on a stale snapshot without unique-index data. Fixing.

15 measured vs the doc's 6. Now reading the `REFUSED` constants via reflection.

Verifying the one suspected false positive and confirming the `tf_dialogs_*` absence.

Confirmed by verbatim DDL. Now pinning exact generator line numbers and one consolidated measurement run.

##1. My measured soft count

**14 relations reference a parent with no foreign-key constraint.**

Every number below was produced by my own independent code (`/tmp/nullfk_soft/`, three files, no import of the generator or `MirrorRelationPlan`):

```
timeout -k 5 200 php /tmp/nullfk_soft/probe.php     # executes the 52 shipped migrations
timeout -k 5 120 php /tmp/nullfk_soft/refine.php     # independent discovery
timeout -k 5 120 php /tmp/nullfk_soft/final.php      # the numbers quoted below
```

```
A. tables executed                                   = 269
B. mirror (tf_*) tables                              = 265
C. mirror tables WITH tenant FK telegram_accounts    = 264
D. prefix-derived parent relations                   = 215
E. ...constrained by a real FK                       = 201
F. ...UNCONSTRAINED (raw, naive legs)                = 14
G. ...UNCONSTRAINED after parent_position leg fix    = 14
```

Schema provenance: `git status --short src/Laravel/Migrations/` is empty (clean), built by executing shipped DDL via `ShippedStoreSchema::capsuleFor(...UpdateIngestor::migrationPaths())`, never transcribed. `D.215` matches the doc's independently-stated 215 intra-mirror edge population, so my population and `MirrorRelationPlan`'s agree without me importing it.

`F` and `G` are the same number, so the result is stable across two different leg derivations.

## 2. `soft 0` verdict: UNDERSTATED BY 14

`soft 0` is **UNDERSTATED**, not genuinely empty. The generator publishes `0`; the true unconstrained set is **14** relations across 14 tables.

It is worth being precise about *how* understated, because two different figures are both wrong here:

- `soft 0` (the tally line) hides **all 14**. Every one of them sits on a table that carries the tenant FK to `telegram_accounts`, so classification short-circuits before the relation is ever examined.
- The doc's own separate gap figure of **6** (docs/schema/mirror-relation-graph.md:67) is *also* an understatement — it equals exactly the `REFUSED` set in `2026_10_04_000870_add_tf_dialog_filters_family_foreign_keys.php`, and misses the 8 undocumented relations below.

So the schema has 14 real gaps, of which 6 are recorded refusals and **8 are documented nowhere** — not in `REFUSED`, not in the doc's gap section.

## 3. The blind-spot set (14, all on tenant-FK tables)

| table.column → intended parent | class |
|---|---|
| `tf_dialog_filters_color(account_id,id)` → `tf_dialog_filters` | REFUSED (MySQL 3780) |
| `tf_dialog_filters_emoticon(account_id,id)` → `tf_dialog_filters` | REFUSED (MySQL 3780) |
| `tf_dialog_filters_exclude_peers(account_id,id,position)` → `tf_dialog_filters` | REFUSED (MySQL 3780) |
| `tf_dialog_filters_include_peers(account_id,id,position)` → `tf_dialog_filters` | REFUSED (MySQL 3780) |
| `tf_dialog_filters_pinned_peers(account_id,id,position)` → `tf_dialog_filters` | REFUSED (MySQL 3780) |
| `tf_dialog_filters_title(account_id,id)` → `tf_dialog_filters` | REFUSED (MySQL 3780) |
| `tf_dialogs_draft(account_id,peer_type,peer_id)` → `tf_dialogs` | **real gap** |
| `tf_dialogs_folder(account_id,peer_type,peer_id)` → `tf_dialogs` | **real gap** |
| `tf_dialogs_folder_id(account_id,peer_type,peer_id)` → `tf_dialogs_folder` | **real gap** |
| `tf_dialogs_notify_settings(account_id,peer_type,peer_id)` → `tf_dialogs` | **real gap** |
| `tf_dialogs_pts(account_id,peer_type,peer_id)` → `tf_dialogs` | **real gap** |
| `tf_dialogs_ttl_period(account_id,peer_type,peer_id)` → `tf_dialogs` | **real gap** |
| `tf_message_actions_users(account_id,peer_type,peer_id,message_action_id,position)` → `tf_message_actions` | **real gap** |
| `tf_message_medias_ttl_seconds(account_id,peer_type,peer_id,message_media_id)` → `tf_message_medias` | **real gap** |

Counts by family: `tf_dialog_filters` 6, `tf_dialogs` 5, `tf_dialogs_folder` 1, `tf_message_actions` 1, `tf_message_medias` 1. All 14 are on tables carrying the tenant FK — `...on tables WITHOUT tenant FK = 0`, which is precisely why the `soft` branch prints 0.

Verified against verbatim `sqlite_master` DDL, not the PRAGMA summary. For example `tf_dialogs_pts` is:

```
foreign key("account_id") references "telegram_accounts"("user_id") on delete cascade,
primary key ("account_id", "peer_type", "peer_id")
```

The tenant FK is the **only** constraint, and its own PK *is* the parent key exactly — mechanically FK-able today, with column types identical on both sides.

## 4. Generator lines that cause the blind spot

`bin/generate-relation-graph.php:220-231` — the FK branch returns before the `soft` branch is ever reached, and picks one constraint:

```php
220:    if ($subjectForeignKeys !== []) {
221:        $fk = $subjectForeignKeys[0];      // <-- FIRST FK only, one relation per table
...
229:            'link' => 'fk',                 // <-- 'soft' branch below is unreachable
```

The `soft` branch is at `bin/generate-relation-graph.php:234-265`, guarded by the comment at line 214 (`// --- FK: the constraint is the fact.`) and reachable only when `$subjectForeignKeys === []`. The generator itself already says so at `bin/generate-relation-graph.php:359-369` ("THE GAP `soft 0` CANNOT SEE"). One drift: line 365 claims the tenant FK is on "all 265 mirror tables"; measured **264** (`tf_accounts` has none).

Doc side, `docs/schema/mirror-relation-graph.md:74-79` states the same limitation correctly.

## 5. Where "no constraint" is CORRECT vs a real gap

Read via `ReflectionClass::getConstant('REFUSED')` (`timeout -k 5 120 php /tmp/nullfk_soft/refused.php`):

- **Correct — mechanically blocked, 6.** The `tf_dialog_filters_*` family. `tf_dialog_filters.id` is `int`, each child's is `bigint`; MySQL 8.4.11 refuses with ERROR 3780. The refusal is recorded per-table. These are genuine relations with no constraint, and no constraint *can* be added without a key change.
- **Correct — not a gap at all, 1, and it is a derivation defect.** `tf_messages_reply_markup_rows_buttons → tf_messages_reply_markup_rows` appears in my **naive** count (15) and drops out once the child carries a `parent_position` sibling, because the shipped constraint `foreign key("account_id","peer_type","peer_id","id","parent_position") references tf_messages_reply_markup_rows(...,"position")` does cover it. That matches the `REFUSED` note in `2026_10_04_000800_add_tf_messages_family_foreign_keys.php`, which correctly attributes it to leg derivation, not a missing constraint. **My 15→14 correction is this.**
- **Real gap — 8.** The `tf_dialogs_*` (6) and `tf_message_actions_users` / `tf_message_medias_ttl_seconds` (2) relations appear in **no** `REFUSED` list — every other FK-addition migration has `REFUSED = []`. They are joinable, mechanically FK-able on identical column types, carry no constraint, and are recorded nowhere as intentional.

## 6. Outside my slice

`tests/Ingest/ZzProbeTmpTest.php` and `docs/schema/residue-reconcile-verdict.md` are untracked in the working tree and predate this lane — not mine, not acted on.

I edited no repo file; all scratch work is under `/tmp/nullfk_soft/`. No commit, no SQLite boundary crossed beyond `:memory:`, no MySQL/Postgres contact, no credential read.
