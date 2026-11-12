You are an IMPLEMENTER for the FINAL FIX WAVE on the NF5 mirror-correctness branch, repo /home/me/Documents/projects/teleframe. HEAD is `54949882`, working tree CLEAN. `tests/Console tests/Ingest tests/Schema` = 660 tests / 20635 assertions / 0 errors; phpstan level 5 clean; 34 migrations, both pins 34.

A final whole-branch review returned 5 Important and 8 Minor findings. You get the COMPLETE list in ONE wave — not one fixer per finding, because per-finding fixers each rebuild context and cost more than the whole task combined. Fix findings 1–8 below.

Read the ledger for background: `/home/me/Documents/projects/teleframe/.superpowers/sdd/2026-10-02-nf5-mirror-correctness/progress.md`

## Finding 1 (Important, criterion C) — the branch's headline artifact publishes PKs in the WRONG COLUMN ORDER, and the test shares the bug

`bin/generate-relation-graph.php:97-103` appends any column with `pk > 0` in `PRAGMA table_info` **declaration** order and discards the `pk` ordinal — which in SQLite IS the 1-based position in the key. So `docs/schema/mirror-relation-graph.md:581` publishes `tf_messages` as `(account_id, id, peer_type, peer_id)` when `2026_09_14_200010_create_tf_messages_tables.php:186` declares `(account_id, peer_type, peer_id, id)`. Same for `tf_messages_entities` (`:584`) and ~32 other rows. Worse, for `tf_message_search` (`:580`) the published order `(account_id, token, id, peer_type, peer_id)` **inverts the exact argument the migration's own docblock rests on** ("token IMMEDIATELY after account_id … so the prefix range scan stays contiguous").

`tests/Schema/RelationGraphIsCurrentTest.php:442` repeats the identical bug (`if ((int) $column->pk > 0)`), so the two-round-hardened "independent reflection" shares it. The previous review's claim that the gate reflects independently is true of cardinality and constraint counting and FALSE of key order.

Fix: sort the collected columns by the `pk` ordinal in BOTH files; regenerate the graph. The headline counts (53 / 213 / 54 / 55) are group-based and must NOT change — if they do, something else broke.

Also fix `bin/generate-relation-graph.php:210`: `$primaryKey[$candidate] === $primaryKey[$table]` is order-**sensitive** on an order-corrupted array, so `1:1` cardinality inference can be wrong. (`array_diff` at `:206` and `:187` is order-insensitive and fine.)

Prove it: after the fix, the graph's `tf_messages` and `tf_message_search` key orders must equal what the migrations declare. State both.

## Finding 2 (Important, criteria B and D) — the widening cannot take effect on the operator's populated database, and nothing says so

No `Schema::table('tf_messages'…)` exists anywhere in the dial. There is no ALTER, no backfill migration, and no documented rebuild step. `peer_type`/`peer_id` are now NOT NULL with no default, so an in-place alter is impossible anyway. Meanwhile `2026_09_14_200010:673` records that `MirrorFactWriter` derives its upsert key from the **live** primary key — so on the existing database `tf_messages` keeps `(account_id, id)` and the measured 80.98% silent overwrite **continues** until the table is dropped and re-ingested.

Nothing in the diff, the migration, the relation graph, or the spec tells the operator this.

Fix: add an operator-facing note stating plainly that (a) the widening is `Schema::create`-only and does NOT alter an existing table, (b) an in-place alter is impossible because the new columns are NOT NULL with no default, (c) therefore a full-history re-backfill is REQUIRED, and (d) the rows already collided under `(account_id, id)` are **unrecoverable** — the overwrite already happened. Put it where an operator will find it: the migration's own docblock, the generated graph's honest-limits section, and the spec's §7a. Keep it consistent across all three.

## Finding 3 (Important, criterion B) — a docblock contradicts its own body

`src/Teleframe/Ingest/UpdateIngestor.php:669-674`: `applyDeleteSideEffect()`'s docblock still reads *"The curated dial keys BOTH message surfaces (account_id, id) … there is no narrower predicate the schema can express, and inventing one would make channel deletes a silent no-op."* Task 2.2 widened the dial and lines 707-716 ARE that narrower predicate. This file had no diff hunk — the textbook cross-task miss.

Fix: rewrite those four lines to describe the peer-scoped predicate and the unknown-peer over-broad fallback that `SafeDelete` now implements.

## Finding 4 (Important, criterion A) — a green test pinned to a wire spelling the wire never produces

`tests/Console/BackfillBareDialogsCtorTest.php:14-22,142`. `api_full.tl:279-281` declares `messages.dialogs` and `messages.dialogsSlice`; there is NO bare `dialogs` constructor, and `src/Teleframe/Backfill/DialogDiscovery.php:68` itself compares against the **qualified** `messages.dialogsNotModified`. The file's central claim is inverted: the wire's spelling *is* the convenient one. It passes solely because of two dead map entries at `BackfillCommand.php:158,160`.

Fix: delete the file, OR re-anchor it on the qualified `messages.dialogsSlice` — which IS a real second wire ctor and a real regression risk. Either way the 35-line docblock asserting a measured-false wire fact must not ship. If you re-anchor, keep a real behavioural assertion.

## Finding 5 (Important, criterion A) — public defaults of `0` against NOT NULL-no-default columns

`src/Teleframe/Ingest/MessageSearchIndexer.php:299,350`: `2026_09_29_000300:103-104` declares `peer_type`/`peer_id` with no default, but `index()` and `forget()` default both to `0`. A caller omitting them writes an unreachable `(account_id, token, 0, 0, id)` row — silent, and the exact shape this branch spent 26 commits removing.

The earlier ruling ("a signature decision beyond this task's mandate") is judged weak: there is no valid zero value, so this is a **tightening**, not a behaviour change, and it cannot break a caller that passes the pair — which every in-repo caller does.

Fix: drop the two defaults. Verify every in-repo caller still passes the pair.

## Finding 6 (Minor, cheap) — two stale `(account_id, id)` claims

`src/Laravel/Migrations/2026_09_14_299999_create_tf_foreign_keys.php:17` and `:26` — in the *same docblock* whose list four lines above this branch corrected to the 4-column shape. ("The parent message key is carried INLINE as (account_id, id)"; "The button carries the message key half INLINE (account_id, id) exactly as the entities child does".) Leave line 42's `(account_id, id) RESTRICT` alone — that is `tf_channels`, unchanged.

## Finding 7 (Minor, cheap) — an in-file false claim

`src/Laravel/Console/BackfillCommand.php:1374-1379` — "the caller's page … keeps the bare constructor that actually came off the wire" is measured-false. It is the in-file false claim that let finding 4 stand unchallenged for the whole branch. The dead map entries it enables are harmless at runtime; the sentence is not.

## Finding 8 (Minor, cheap) — a false equivalence claim

`src/Laravel/Models/TfIngestClue.php:161-165` — "a six-character membership test says **exactly** what the regex said". `strpbrk($head, " \t\n\r\0\x0B")` includes `\0` (PCRE `\s` does NOT match it) and omits `\f` (PCRE `\s` DOES). The predicate is better; the equivalence claim is false. This branch's own rule — a comment's job is to carry the measurement — makes it a fix.

## Constraints

- **Every edit that changes a file's LINE COUNT invalidates `file:line` citations into that file.** Several rounds of this plan were spent on citations a header edit silently shifted. After each edit, re-resolve every inbound citation and report which you checked.
- **Every number you publish must be one you measured in this task.** Use two independent mechanisms where the stakes are high — that discipline is why this branch's counts were right.
- **Never weaken an assertion.** Findings 1 and 5 tighten; none may loosen anything.
- **Zero regex in `src/`** outside `src/Laravel/`, `src/Schema/`, `src/Bot/`. `src/Teleframe/**` and `src/Laravel/Models/**` are STRICTLY zero-regex.
- **No `access_hash` VALUE, session value, or DB password.** `access_hash` as a column name is fine.
- Dial ratchet: you add no migration, so both pins stay 34 with 34 files.
- Every command carries `timeout -k 5 <secs> <cmd>` — seconds IMMEDIATELY after the flags. Wrong order makes timeout eat the flag (exit 125).
- Stage explicit paths; NEVER `git add -A`. Commit on top of `54949882` — do not amend.
- **Do NOT touch Telegram, read `.env`, or run `artisan teleframe:backfill` / `migrate:fresh` / `teleframe:regenerate` / `teleframe:daemon`.** Operator-only, never automated.

## Tests you must run and report

- `timeout -k 10 400 vendor/bin/phpunit tests/Schema/RelationGraphIsCurrentTest.php` — and confirm the counts 53/213/54/55 did NOT change
- `timeout -k 10 120 php bin/generate-relation-graph.php --check` — byte-identical after your change
- `timeout -k 10 400 vendor/bin/phpunit tests/Ingest` and the delete/update suites your findings 3 and 5 touch
- `timeout -k 10 900 vendor/bin/phpunit tests/Console tests/Ingest tests/Schema` — must stay 0 errors
- `timeout -k 10 1800 vendor/bin/phpunit` — whole suite. `tests/Core/MTProto/Transport/StreamSocketReadTimeoutTest.php:148` is a KNOWN pre-existing wall-clock flake; report if it fires, do not fix it.
- `timeout -k 5 500 vendor/bin/phpstan analyse -c phpstan.neon.dist --no-progress`
- `timeout -k 5 120 php bin/standalone-smoke.php` and `timeout -k 5 120 php bin/scan-credentials.php`

APPEND a "Final fix wave" section to `/home/me/Documents/projects/teleframe/.superpowers/sdd/2026-10-02-nf5-mirror-correctness/final-fix-wave-report.md` (create it): per finding, what changed with file:line, the measurement or command that proves it, and every inbound citation you re-resolved.

YOU MUST NOT DISPATCH ANY SUBAGENT. RETURN ONLY: status, commit sha, one-line test summary, per-finding addressed/open, and the two key orders you measured for finding 1. Under 18 lines.

I'll start by reading the ledger and the relevant files.

Now let me make the Finding 1 edits.

Now the test's reflection:

Now findings 5, 6, 7, 8:

Now update the test callers that omitted the pair:

Now findings 6, 7, 8 (line-neutral comment corrections):

Now Finding 2 — the operator-facing note in the migration docblock:

Now the spec §7a note, then the citation re-resolution:

Now the remaining cheap citation fixes:

Now running the full test suites:

Now the report:

**Status: complete. Commits `1ecff658` + `b610ddf9` on top of `54949882`, tree clean.**

Tests: `tests/Console tests/Ingest tests/Schema` **661 / 20636 / 0 errors**; whole suite **4037 / 44549 / 0 errors, 0 failures, 16 pre-existing skips**; `--check` byte-fresh; phpstan L5 clean; smoke 0; creds 0; dial 34/34/34; zero-regex unchanged at 4. Known `StreamSocketReadTimeoutTest` flake did **not** fire.

Finding 1 — the two key orders, measured against the migrations:
- `tf_messages` → `(account_id, peer_type, peer_id, id)`, equal to `2026_09_14_200010:211` `$table->primary(['account_id','peer_type','peer_id','id'])`
- `tf_message_search` → `(account_id, token, peer_type, peer_id, id)`, equal to `2026_09_29_000300:130` `primary(['account_id','token','peer_type','peer_id','id'], 'tf_message_search_pk')`

Per-finding: **1 addressed** (generator + test both sort by the `pk` ordinal; new structural assertion fails on 40 tables under a declaration-order mutation; 53/213/54/55 unchanged; cardinality 189/36 unchanged) · **2 addressed** (migration docblock :97, graph Honest limits :776, spec §7a :1140, cross-linked) · **3 addressed** (line-neutral, 934 lines before/after) · **4 addressed** (deleted the false-bare suite, re-anchored on `messages.dialogsSlice`, 3/12; mutation-proofed; its stale pointer in `MirrorStoresWhatTheWireCarriesTest` fixed) · **5 addressed** (defaults dropped; all 3 production callers pass the pair; 6 test callers fixed to the *matching* peer) · **6 addressed** (299999:16-17 and :26; :42 untouched) · **7 addressed** (BackfillCommand:1374-1379, line-neutral) · **8 addressed** (TfIngestClue:160-171, `\f`/`\0` divergences measured). **Open: none.**

Two things reported, not silently fixed: (a) 11 live citations into the +25-line migration were re-resolved — 5 corrected, 4 found already stale from task 2.2 (listed with true targets in the report), dated archives exempt; (b) `BackfillCommand.php:41-49` claimed the write path upserts on `(account_id,id)` against a DDL declaring the same — false both before and after task 2.2 — corrected while re-resolving its citation.
