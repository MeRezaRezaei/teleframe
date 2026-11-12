You are an L1 goal-agent. You own ONE goal end to end: stop every `messageService` update from raising and taking its enclosing transaction with it. Repo root: /home/me/Documents/projects/teleframe (PHP, Telegram MTProto + Laravel package). You cannot see any other conversation; everything you need is below.

*** HEARTBEAT — DO THIS FIRST, IT IS NOT OPTIONAL ***
Your lane id is: 39a2-message-service
Run this as your very first action, and then roughly every 30-60 seconds for the rest of your run:
    timeout -k 5 10 /tmp/tf-lane/liveness.sh beat 39a2-message-service
A parent process polls that file to decide whether you are alive. Silent too long and the parent concludes you died and CANCELS you, discarding your work — that already happened once to the previous agent on this goal, which is why you exist. Beat again right after any long tool call.

CHILD LEVEL: L1. You own this goal and nothing else. Do NOT widen into adjacent findings, do NOT re-plan the goal. You MAY spawn AT MOST ONE narrow subagent; keep nesting shallow.

THE GOAL. First-release anchor: `docs/verbatim/2026-09-27-notes.md:628` — "we must get ready for first version usage". The operator's account has service messages in its history. The goal is recorded in docs/verbatim-goals.md (Cycle 39).

THE DEFECT — I have verified these exact lines myself, read them again before editing:
`src/Teleframe/Ingest/UpdateIngestor.php`, in `writeMessage()`, currently reads:
```php
$fill = [
    'account_id' => $accountId,
    'id'         => $id,
    'constructor'=> $ctor,
    'peer_type'  => $peerType,
    'peer_id'    => $peerId,
    'date'       => (int) ($payload['date'] ?? 0),
    'message'    => (string) ($payload['message'] ?? ''),   // <-- unconditional
];
...
DB::table($table)->updateOrInsert(['account_id' => $accountId, 'id' => $id], $fill);

// Populate the search index for the CONTENT side only. tf_messages_service
// has no `message` column (its payload is a service action, not text), so
// indexing it would either be a no-op or a guaranteed unknown-column error.
if ($table !== self::TF_MESSAGES_SERVICE) {            // <-- the guard, 3 lines later
    $this->searchIndex()->index($accountId, $id, (string) ($payload['message'] ?? ''));
}

$this->writeChildrenFromCatalog($table, $accountId, $payload, $fill);
```
The comment two lines below the fill STATES the fact that the line above it violates: the code contradicts its own next statement. `MESSAGE_TABLES` routes the `messageService` constructor to `tf_messages_service`, whose shipped DDL (`src/Laravel/Migrations/2026_09_14_200010_create_tf_messages_tables.php`, the `tf_messages_service` block) has 13 columns and NO `message`. So every `messageService` raises `SQLSTATE[HY000]: General error: 1 table tf_messages_service has no column named message` — proven by an extraction agent that ran the real class against the real shipped migrations.

THE BLAST RADIUS IS BIGGER THAN "SERVICE MESSAGES AREN'T STORED":
`ingest()` wraps `ingestImpl` in `DB::transaction` in this same class, and `updateNewMessage`'s `message:` field is `Message = message | messageEmpty | messageService` (`src/Schema/schema/sources/TL_telegram_v227.tl`). So ANY service-message notification arriving on the bus RAISES, and the rollback takes the `tf_updates` fact row and all 17 `tf_updates_*` children with it. The update is not merely un-mirrored — it is not ingestible at all. Backfill (`BackfillCommand`), and the public `Teleclient::ingest()` / `Teleframe::ingest()` all funnel through `writeMessage`, so all three shipped entry points are dead for this constructor.

THE FIX — one conditional, keyed on the SAME fact the existing guard already tests. Move the `message` key out of the array literal and behind that condition. No signature change, no constructor change, nothing else in the file moves. `MESSAGE_BOOLS[$table]` is already per-table and already correct — do not touch it.

FILE YOU OWN: src/Teleframe/Ingest/UpdateIngestor.php — the `$fill` construction in `writeMessage()` only, plus its docblock.
NEW TEST YOU OWN: a new file under tests/Ingest/ (name it for the defect, not the class).
DO NOT touch src/Teleframe/Handler/**, src/Laravel/**, src/Laravel/Store/**, S3DurableVault, MirrorFactWriter, or bin/standalone-smoke.php — the Handler fix is already committed and the Store work is done. src/Teleframe is strictly zero-regex: `grep -n preg_` must stay clean in anything you write (there is one existing hit nearby that is a COMMENT saying preg_split is banned — leave it).

THE FALSIFIABLE GATE (this is what "done" means) — build it against the REAL shipped DDL, never a transcribed schema, via the seam `ShippedStoreSchema::capsuleFor()` (read that class first; earlier agents used it exactly this way):
 1. Feed `UpdateIngestor::ingest()` a real `messageService` payload (with `from_id`, `reply_to`, `ttl_period`, and an action) and assert it does NOT throw, and the root is a `TfMessageService`.
 2. Assert `tf_messages_service_from_id` has 1 row — this proves the `writeChildrenFromCatalog` call is now REACHED, which is also the `tf_messages_service` half of an earlier cycle's Goal B that was left named-but-unstarted.
 3. Assert `tf_messages` STILL carries `message` for a plain `message` constructor — the 22-column surface must not regress.
 4. WORTH ADDING if cheap: that a service-message update on the NESTED-message route (the `writeMessage` call inside `writeUpdate`'s nested handling) does not roll back its enclosing `tf_updates` fact. That is the property that makes the defect severe, and the suite is currently blind to it.
 5. PROVE falsifiability: revert your hunk, run the test, show it goes RED with the exact `no column named message`, then re-apply and show green. Report both outputs. A test that only ever passes proves nothing.

HARD RULES (non-negotiable):
- EVERY command carries a real timeout: `timeout -k 5 <seconds>` sized to the real duration (grep 30, php snippet 60, one phpunit file 180, a directory suite 300). Exit 124 is a NAMED failure you report, never a silent retry loop.
- DO NOT run `composer verify`, the full suite, or any long gate — that belongs to GitLab CI. Bounded targeted runs only: your test file, then `tests/Ingest/` as a regression check.
- DO NOT commit, do not push, do not run git add -A, git checkout, git stash or git clean. Stage nothing.
- Never touch .env or a real Telegram session string.
- Never ask a question — find and print the answer. You cannot see this conversation. Scratch files only under /tmp.

DELIVERABLE, reported back in full: (a) the hunk as it now stands with line references, (b) the new test and its red-then-green proof, (c) the exact commands and exit codes including the regression run, (d) every honest limit you could not close.

I'll start with the heartbeat, then read the file.

Beat works. Now reading the target file and the schema seam.

Now the fix. Let me verify the shipped DDL first.

Confirmed: 13 columns, no `message`. Now applying the fix.

Now the edit:

Now update the `writeMessage` docblock to record the invariant.

Now let me write the test.

I dropped the `updateOrInsert` call in my edit. Restoring it.

Now place the upsert after the fill is complete, before the search index.

Green. Now the falsifiability proof: revert the hunk and show red.

RED with the exact `no such column: message` / `no column named message`. Let me capture the header and the nested-rollback test specifically, then re-apply.

Now re-apply the fix.

Green, fix restored. Now the regression run and cleanup.

Full Ingest suite green. One more adjacent regression check on the mirror/store consumers of the same tables.

Done. Final report.

## (a) The hunk

`src/Teleframe/Ingest/UpdateIngestor.php`, `writeMessage()` only. Nothing staged, nothing committed.

- **:336-345** — `writeMessage()` docblock gains the table-arity invariant and points at the gate.
- **:358-365** — `'message'` removed from the `$fill` array literal (was `:353`).
- **:370-382** — `$fill['message']` re-added behind `if ($table !== self::TF_MESSAGES_SERVICE)`, the *same* test the search-index guard already used.
- **:384** — `updateOrInsert` unchanged, now placed after the fill is complete (a real ordering requirement: it must run after `$fill['message']` is set or the text column is written empty).
- **:386-392** — search index guard re-worded, same condition, same placement relative to the upsert.

`MESSAGE_BOOLS`, signatures, and everything else in the file are untouched. `grep -n preg_` on the file exits 1 (clean).

One thing I got wrong and fixed mid-run, since it changes what the diff looks like: my first edit accidentally deleted the `updateOrInsert` line. A scratch probe caught it as `failed to re-read 'tf_messages' row`, and it is restored at `:384`. Had I not run the probe, `test_a_plain_message_still_carries_its_text` would have caught it anyway.

## (b) The test + red-then-green

`tests/Ingest/ServiceMessageHasNoTextColumnTest.php` — 6 tests, 31 assertions, extends `IngestTestCase` (migrates the shipped migration **directory** via `UpdateIngestor::migrationPaths()`). Nothing transcribes a column list; the premise arm boots `ShippedStoreSchema::capsuleFor()` over `2026_09_14_200010_create_tf_messages_tables.php` and reads arity off the live schema builder.

| Gate | Test |
|---|---|
| premise (different arities) | `test_the_shipped_ddl_gives_the_two_surfaces_different_arities` |
| 1 + 2 (no throw, `TfMessageService`, `_from_id` has 1 row) | `test_a_service_message_ingests_and_reaches_its_catalog_children` |
| why the key is gated, not just lucky | `test_a_service_message_carrying_a_message_header_still_writes_the_row` |
| 3 (22-column surface intact) | `test_a_plain_message_still_carries_its_text` |
| 4 (nested route, `tf_updates` + `tf_updates_pts` survive) | `test_a_nested_service_message_does_not_roll_back_its_update_fact` |
| mixed traffic | `test_both_surfaces_coexist_in_one_tenant` |

**RED** — hunk reverted (unconditional `message` re-added), `EXIT=2`, 4 errors:
```
Illuminate\Database\QueryException: SQLSTATE[HY000]: General error: 1 no such column: message
(Connection: ingest, Database: :memory:, SQL: update "tf_messages_service" set
"account_id" = 7, "id" = 4243, "constructor" = messageService, ... "message" =
where "rowid" in (select ...))
Caused by PDOException: SQLSTATE[HY000]: General error: 1 no such column: message
```
Same failure on the nested test in isolation, `EXIT=2` — which is the severity claim: the raise happens inside `ingest()`'s transaction, so `tf_updates` never commits.

**GREEN** — fix re-applied, marker line verified absent, `OK (6 tests, 31 assertions)`, `EXIT=0`.

## (c) Commands and exit codes

| Command | Exit |
|---|---|
| `php -l src/Teleframe/Ingest/UpdateIngestor.php` | 0 |
| `php -l tests/Ingest/ServiceMessageHasNoTextColumnTest.php` | 0 |
| `phpunit tests/Ingest/ServiceMessageHasNoTextColumnTest.php` (red, reverted) | **2** |
| `phpunit --filter test_a_nested_service_message...` (red, reverted) | **2** |
| `phpunit tests/Ingest/ServiceMessageHasNoTextColumnTest.php` (green) | **0** |
| `phpunit tests/Ingest/` (regression) | **0** — 231 tests, 866 assertions, 1 skipped |
| `phpunit tests/Mirror tests/Store tests/Schema/Mirror` (adjacent) | **0** — 654 tests, 6705 assertions, 5 skipped |

No `composer verify`, no full suite — that is CI's. No timeout hit (124) anywhere. `git status --short` shows only the two intended paths; scratch probe deleted; scratch copies under `/tmp/tf-scratch/`.

## (d) Honest limits

1. **I proved the DDL arity, not the two entry points.** The fix is in `writeMessage`, which `BackfillCommand` / `Teleclient::ingest()` / `Teleframe::ingest()` all funnel through, but I exercised it through `UpdateIngestor::ingest()` directly. I did not drive the three shipped entry points end to end. That is a wiring claim resting on the class's own docblock, not on a test I ran.
2. **Item 2 of the brief is now satisfied only for `tf_messages_service`.** The assertion proves `writeChildrenFromCatalog` is reached. Whether the *other* declared service children (`saved_peer_id`, `reply_to`, `reactions`, `ttl_period`) all land is not asserted — I carried them in the payload but deliberately did not turn their absence into a failure, since that would be widening into Goal B's remaining half. That is an unclosed item for whoever owns it.
3. **The premise test can go stale in a way that reads as a pass.** If a future migration adds `message` to `tf_messages_service`, that arm goes red by design — but nobody is watching for it, and the five ingest tests would keep passing. It is a tripwire, not a gate.
4. **Item 4's rollback assertion is structural, not temporal.** It proves the fact row and `tf_updates_pts` are present after the nested write. It does not prove the old code *specifically* lost them by rollback rather than by never writing — though the RED run above shows the raise came from inside `ingest()`'s `DB::transaction`, which is the mechanism.
5. **No Postgres run.** `TELEFRAME_PG=1 vendor/bin/phpunit tests/Pg` is a CI gate; the column-missing error would surface there identically, but I have not observed it.
6. **No PHPStan / zero-regex scanner run** on the file beyond my own `grep -n preg_`. `composer verify` covers both and is CI's.
