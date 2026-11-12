You are an L2 agent in /home/me/Documents/projects/teleframe, branch `main`. You own ONE narrow slice: **repair two test fixtures that a just-landed foreign key legitimately broke.** Do not widen it. Do not spawn subagents (you may NOT).

# What just changed and why your slice exists

Commit `983e473b` retargeted six shipped tenant foreign keys from `telegram_accounts.**id**` to `telegram_accounts.**id**`'s sibling `telegram_accounts(user_id)`. The six are `tf_channel_participants`, `tf_channel_updates`, `tf_update_differences`, `tf_update_routing`, `tf_update_state`, `tf_updates`.

Those constraints were previously dormant because `ShippedStoreSchema` boots sqlite with `PRAGMA foreign_keys` OFF. They now bite, and two fixtures that inserted a child row with an `account_id` and never created the matching parent row fail:

```
1) Tests\Mirror\RelationIntegrityTest::test_channel_delete_is_restricted_while_participants_exist
   SQLSTATE[23000] … 19 FOREIGN KEY constraint failed
   insert into "tf_channel_participants" ("account_id","channel_id","user_id","constructor","date")
   values (41, -1002000111, 501558149, channelParticipant, 1726000000)

2) Tests\Mirror\StarsBusinessMirrorTest  (at tests/Mirror/StarsBusinessMirrorTest.php:258, a
   HasOneOrMany create on a stars/gift relation)
```

Full scope right now: `Tests: 689, Assertions: 24924, Errors: 2, Skipped: 2` on `tests/Schema tests/Mirror tests/Ingest`. Those 2 errors are your entire job. Everything else is green.

# The rule that decides your fix

**These are FIXTURE corrections, and assertion strength must not go down.** The constraints are CORRECT — the retarget was measured on real MySQL 8.4.11 (a real engine row is accepted, a fabricated tenant is refused with `ERROR 1452`, `ON DELETE CASCADE` works). The fixtures are wrong: they assert against a schema that could never have enforced this.

So: **create the parent row the FK now requires.** In `RelationIntegrityTest` there is already an `insertAccount()` helper (around line 687) that inserts into `telegram_accounts` with `'id' => self::ACCOUNT` — note it sets `id`, and it does NOT set `user_id`. After the retarget the constraint references **`user_id`**, so the helper must also set a `user_id`, and the child's `account_id` must equal THAT `user_id`, not the parent's `id`. Read the whole test class first and get the relationship right rather than guessing which value the child needs.

Whatever you change, these must remain true afterwards:
- Every assertion in both files stays, at full strength. Never weaken, never `markTestSkipped`, never delete a test.
- The tests must still FAIL if the retargeted constraint is removed. Prove that for at least one of them: drop the constraint (in a scratch copy, or by pointing at a modified migration in `/tmp` — **never edit a shipped migration**) and watch the test go red. A fixture that passes with or without the constraint guards nothing.

# Files you own
`tests/Mirror/RelationIntegrityTest.php` and `tests/Mirror/StarsBusinessMirrorTest.php` — fixtures and helpers ONLY.

**Do NOT edit** any migration, anything in `src/`, `docs/decisions.md`, `tests/Schema/**`, or the `TelegramAccountUserIdIsUnsignedAndUniqueTest` / `TenantForeignKeyTargetTest` / `RelationConstraint*` files.

## Scope discipline — this has bitten six lanes already
Six previous lanes on this plan drifted outside their slice; each drift had to be salvaged and re-verified by hand. Every one was a genuine finding, so: **REPORT a defect outside your slice, never fix it.** If you find one, report it in your final message. Two slices done properly beats four findings plus a mess.

## Uncommitted residue you will find in the worktree — DO NOT TOUCH, DO NOT COMMIT
Other lanes left uncommitted work in the shared tree. Leave every path below alone; stage only your two files:
- `M src/Laravel/Migrations/2026_09_14_200040_create_tf_stars_business_tables.php`
- `M src/Laravel/Migrations/2026_09_29_000100_create_tf_mirror_gap_tables.php`
- `M src/Schema/schema/mirror-catalog.json`
- `M tests/Schema/MirrorResolverKeyMatchesShippedDdlTest.php`
- `?? tests/Schema/Mirror/MessageActionPeerScopeBiteTest.php`
- `?? tests/Schema/Mirror/ScalarVectorChildColumnMatchesShippedDdlTest.php`

**NEVER `git add -A` or `git add .`** — an earlier orchestrator mistake swept unrelated files into a commit, and a lane has already been forced to salvage the result. Stage your two explicit paths only. Never `git reset`/`checkout`/`stash`/`clean`.

**`/tmp` was at 100% inode exhaustion minutes ago and deleted committed files from the worktree three times.** It is now at ~42%. Keep your scratch work small and inside `/tmp/codeg-acp/2052-eee7bf6a/opencode/`, never in the repo tree, and if you see a tracked file of yours vanish, restore it and say so.

# Hard constraints
- **Every command carries a real timeout**: `timeout -k 5 <secs> <cmd>`, seconds IMMEDIATELY after the flags.
- **Never print a session value, `access_hash` VALUE, API hash, or DB password.**
- **NEVER touch Telegram, never read `.env`, never run `artisan teleframe:backfill` / `migrate:fresh` / `teleframe:daemon` / `teleframe:regenerate`.** Operator-only.

# Registry gate — FIRST ACTION, before reading anything
Append to `docs/agent-registry.md`: agent id `open_code/FkFixtureRepair`, LEVEL L2, rung execute, parent L0 orchestrator, artifact your two test files, start time, timestamp of that first action.

# Verify before committing — quote REAL summary lines
`timeout -k 10 900 vendor/bin/phpunit tests/Schema tests/Mirror tests/Ingest` — must be **0 errors** and you must state the new Tests/Assertions counts · `timeout -k 5 500 vendor/bin/phpstan analyse -c phpstan.neon.dist --no-progress`

# Report back
Registry line · the RED you inherited (both errors, verbatim) · exactly what you changed in each fixture and WHY that is the correct parent/child relationship post-retarget · the bite proof (which test goes red when the constraint is removed, and how you removed it without editing a shipped migration) · confirmation that no assertion was weakened · the green summary line · phpstan · commit SHA · any defect found outside your slice, reported not fixed.

I'll start with the registry gate, then read both test files.

Registry gate first.

Registered. Now reproducing the RED I inherited.

State has moved since my brief: only **1** error remains live, plus a **failure outside my slice**. Let me read both files before touching anything.

Semantics are clear: `tf_*.account_id` holds the Telegram **user** id. Now let me verify the Stars side honestly — its in-tree residue was *not* written by me.

No tenant FK on stars tables, and the stars test never enables `PRAGMA foreign_keys`. So error #2 was the column rename, not the retarget. Verifying the in-tree Stars residue is genuinely correct:

Stars residue is correct (resolver, model cast, and DDL all agree on `value`) and is already committed. Now the real fix. Re-reading my target region:

Now the fix. First the constant and helper:

Now the main test — the parent/child relationship plus the bite probe:

Green. Now the bite proof. Let me see how the test builds its schema so I can perturb it without touching a shipped migration.

The FK is declared via the schema builder, so I need to see what sqlite actually ends up with before I perturb it.

Confirmed: `foreign key("account_id") references "telegram_accounts"("user_id")`. Now building the bite harness in /tmp — patched *copy* of the dial, real test body untouched.

Variant A — constraint removed outright, via a raw-DDL scratch migration in the copied dial:

Now generating the bite test from my repaired file, with only the migration source swapped:

Now the three-way bite measurement — unperturbed, FK removed, FK reverted:

Bite proven both ways. Now the required full verification:

0 errors. The one remaining failure pre-dates my work (it was in my baseline run) — confirming scope:

Stars fix is already committed (`c99af7e0`), so my commit is one file. Final assertion-strength check before staging:

`expectException 4→5` is my comment text, not a real call — `self::assert` unchanged at 66, `self::fail` 1→2 (the added probe). Committing my one file:

Done.

**Registry line**
```
| 2026-10-04T12:11:43+02:00 | `open_code/FkFixtureRepair` | L2 | execute | L0 orchestrator | `tests/Mirror/RelationIntegrityTest.php`, `tests/Mirror/StarsBusinessMirrorTest.php` (fixtures/helpers ONLY) | 2026-10-04T12:11:43+02:00 | 2026-10-04T12:11:43+02:00 |
```

**The RED I inherited** (verbatim, baseline run before I touched anything)
```
1) …RelationIntegrityTest::test_channel_delete_is_restricted_while_participants_exist
Illuminate\Database\QueryException: SQLSTATE[23000]: Integrity constraint violation: 19 FOREIGN KEY constraint failed
(Connection: ingest, Database: :memory:, SQL: insert into "tf_channel_participants" ("account_id","channel_id","user_id","constructor","date")
 values (41, -1002000111, 501558149, channelParticipant, 1726000000))
at tests/Mirror/RelationIntegrityTest.php:649
Tests: 689, Assertions: 24931, Errors: 1, Failures: 1, Skipped: 2
```

**My brief was stale on error #2 — and it matters.** `StarsBusinessMirrorTest` was *not* an FK casualty and needed no fixture repair. Proof: the stars migration declares no `foreign(` and no `telegram_accounts` reference, none of the six retargeted tables are stars tables, and that test never sets `PRAGMA foreign_keys`. Its real failure was the `collection_id` → `value` column rename, and it was **already repaired and committed by another lane** (`c99af7e0`) before my first run. I verified that fix is correct against `MirrorTableResolver::scalarValueColumn()` and left the file byte-identical to HEAD. I did not commit it — it was not mine.

**What I changed and why** (`RelationIntegrityTest.php` only)
- `insertAccount()` now sets `'user_id' => self::ACCOUNT_TENANT`. The post-retarget parent column is `user_id`; a row without one is a parent of nothing.
- `ACCOUNT_TENANT = 1724372757`, deliberately **≠** `ACCOUNT = 41`. `tf_*.account_id` holds the *Telegram user* id, not the vault row id. Giving both columns the same number would satisfy either target and pin nothing.
- The channel row carries the tenant key too: the channel leg is `(account_id, channel_id)`, so parent and child only name each other when their `account_id` agrees.
- `test_participant_orphan_without_channel_is_rejected` was **passing for the wrong reason** — on the vault id it was refused by the *tenant* FK, so `expectException` could not distinguish it from a working channel leg. It now uses the tenant key and exercises the channel constraint it names.

**Bite proof** — `test_channel_delete_is_restricted_while_participants_exist`, against `/tmp/codeg-acp/2052-eee7bf6a/opencode/fkbite/` copies of the dial (`--path` override in a generated copy of the test; **no shipped migration edited**, verified clean via `git status`):
```
CONTROL — pristine dial copy                        OK (1 test, 2 assertions)
VARIANT A — tenant FK REMOVED (raw-DDL rebuild)    FAILURES! Failures: 1
VARIANT B — tenant FK REVERTED to telegram_accounts.id   FAILURES! Failures: 1
   both: "tf_channel_participants.account_id must be refused when it names telegram_accounts.id instead of .user_id"
```
The new probe gives the refused row a *matching* channel row on purpose, so the tenant FK is the only constraint it can violate — without that, both FKs fail and the refusal is ambiguous.

**No assertion weakened** — `self::assert` 66 → 66, `self::fail` 1 → 2 (the added probe), identical set of 14 test methods, nothing skipped or deleted. (The `expectException 4→5` count is my comment text, not a call.)

**Green**
```
Tests: 690, Assertions: 24934, Failures: 1, Skipped: 2
```
`Errors: 0`. 690 vs the briefed 689 because another lane added a test file mid-run. phpstan: `[OK] No errors`.

**Commit** `73e56eff` — `1 file changed, 64 insertions(+), 5 deletions(-)`, one path staged explicitly, never `git add -A`. The other 10 dirty paths (other lanes' `MirrorFactWriter.php`, `IngestGateCommand.php`, etc.) are untouched; my registry line is appended and left uncommitted, as the ledger is shared.

**Defects outside my slice — reported, not fixed**
1. **`Tests\Schema\RelationGraphIsCurrentTest` is RED**: `docs/schema/mirror-relation-graph.md does not match the executed schema`. It failed in my baseline run too, so it pre-dates me; the only `src/Schema` change in the tree is another lane's `MirrorFactWriter.php`. Owner: whoever owns the relation-graph regeneration pin.
2. `test_participant_orphan_without_channel_is_rejected` accepts **any** `QueryException` — it cannot tell which constraint refused the row. I made it correct for the right reason, but pinning the specific constraint needs a stronger assertion than the slice allowed.
