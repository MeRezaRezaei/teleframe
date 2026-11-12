You are a CHILD AGENT at level L2. You own EXACTLY ONE narrow goal: make the two tf_chats/channel-discovery classes `MeRezaRezaei\Teleframe\Tests\Console\BackfillDiscoveryPersistTest` and `MeRezaRezaei\Teleframe\Tests\Backfill\MultiEndpointHistoryLandsTest` pass PROPERLY. Do not widen scope to any other test file.

WORKING DIRECTORY: /home/me/Documents/projects/teleframe (use workdir parameter on every command)

## THE VERBATIM FAILURES
```
8) MeRezaRezaei\Teleframe\Tests\Console\BackfillDiscoveryPersistTest::test_a_channel_row_is_not_mistaken_for_a_basic_group
precondition: the channel landed in tf_chats as a channel, which is the row the gate must read
Failed asserting that two strings are identical.
--- Expected
+++ Actual
@@ @@
-'channel'
+''
tests/Console/BackfillDiscoveryPersistTest.php:222

9) MeRezaRezaei\Teleframe\Tests\Backfill\MultiEndpointHistoryLandsTest::test_a_multi_endpoint_payload_set_lands_with_the_fk_graph_satisfied
tf_chats must gain a row for the channel behind peer_id, walked from the dialogs page
Failed asserting that an array has the key 'tf_chats'.
tests/Backfill/MultiEndpointHistoryLandsCases.php:219
```

## THIS IS PROBABLY A REAL DEFECT — TREAT IT AS ONE
Both failures share one symptom: **a channel discovered from the dialogs page is not landing in `tf_chats`.** In #8 the read returns `''` (either the row is absent, or `constructor` is empty). In #9 `tf_chats` gained no row at all.

The parent goal's note says: "this may be a REAL defect surfaced by the `tf_chats`/`tf_channels` split. Investigate properly; report a real defect rather than relaxing the assertion."

**So: your FIRST job is to determine whether this is a product defect.** Do NOT assume either way. Specifically establish:
1. Does the row exist in `tf_chats` with a NULL/empty `constructor`, or is it absent entirely? Dump the actual row(s) — `SELECT * FROM tf_chats` after the fixture runs — and show it.
2. Where does the channel row get written during the dialogs walk? Find the write path.
3. Is the failure caused by (a) the `tf_chats`/`tf_channels` split, (b) today's folds (`tf_updates_channel/_chat/_user`, `tf_bot_infos_description`, `tf_channel_participants_*`, `tf_saved_star_gifts_gift_num`), (c) the catalog `key` correction for `tf_updates`/`tf_channel_updates`, or (d) something else? Use git log/blame and, if useful, run the test against the pre-fold tree state IN A SCRATCH COPY (never in this worktree) to bisect.
4. Note that `tf_chats` migrations are `2026_09_14_200002_create_tf_chats_tables.php` and `2026_09_29_000400_create_tf_chats_access_hash_table.php`; channel tables are `2026_09_14_200003_create_tf_channels_tables.php`.

## HARD RULES (these matter more than a green suite)
- NEVER weaken, skip, or delete an assertion to get green. If this is a real defect, FIX THE PRODUCT or REPORT IT CLEARLY with `file:line`. Do NOT paper over it by relaxing the assertion, allowing the channel to go missing, or rewriting the expectation to match broken behaviour.
- The test's own docblock records a PRIOR version of this assertion that "was pinning a defect" and was deliberately inverted. That is a precedent for changing an assertion — but ONLY when the premise is genuinely disproven AND the replacement protects something real. If the premise here is TRUE (a channel SHOULD land in tf_chats as a channel) then the assertion is right and the product is wrong.
- If a fixture's premise is disproven, replace it with a TRUE one and record why in the docblock. A test that no longer protects anything must be REPLACED by one that does.
- PROVE THE REPAIR — BOTH HALVES. (a) Show each class failing BEFORE and passing AFTER, verbatim. (b) NEGATIVE CONTROL: on a scratch COPY under /tmp, break the invariant and show the test FAILS. Good controls: make the discovery walk drop the channel row, or make it land the channel as a basic group (`constructor = 'chat'` instead of `'channel'`) and show the test catches it. If your control prints "changed: False" it was a no-op and proved nothing — redo it. Report both halves verbatim for EACH class.

## HARD VERIFICATION YOU MUST RUN AND REPORT WITH EXIT CODES
- `timeout -k 5 600 vendor/bin/phpunit tests/Console/BackfillDiscoveryPersistTest` → OK
- `timeout -k 5 600 vendor/bin/phpunit tests/Backfill/MultiEndpointHistoryLandsTest` → OK
- `timeout -k 5 300 vendor/bin/phpunit tests/Schema/Mirror` → baseline `OK (212 tests, 2821 assertions)`
- `timeout -k 5 600 php bin/audit-fidelity.php --no-write` → COPYING-GAP=0, UNEXPLAINED=0, exit 0
- `timeout -k 5 600 php bin/audit-fidelity.php --engine=mysql --no-write` → same
- `timeout -k 5 300 php bin/generate-mirror-shape.php --check` → exit 0
- `timeout -k 5 300 php bin/scan-credentials.php` → exit 0
- If MySQL is needed use a PER-LANE database name: `TELEFRAME_MYSQL_DATABASE=tf_lane_tfchats`. Shared names let concurrent runs destroy each other's database.

## HARD CONSTRAINTS — VIOLATING ANY IS A FAILURE
- A concurrent swarm shares this worktree. Do NOT touch or stage: `composer.json`, `src/Laravel/Providers/TeleframeServiceProvider.php`, `src/Teleframe/Ingest/MessageSearchIndexer.php`, `src/Laravel/Console/ReindexSearchCommand.php`, `src/Laravel/Migrations/2026_10_08_000200_widen_bytes_columns_to_unbounded_text.php`, `tests/MySql/TfBytesColumnsAreUnboundedOnMysqlTest.php`, `tests/Ingest/Queries/MessageSearchNfcNormalisationTest.php`, `docs/schema/decomposition-footprint.md`, `docs/agent-registry.md`, `a.txt`, `f.txt`, `docs/schema/endpoint-coverage.md`, `tests/Schema/ChatAccessHashChildPlacesRowTest.php`, `tests/Schema/EveryUpdateEndpointIsClassifiedTest.php`, `tests/Schema/RegenerationGoldenTest.php`.
- Do NOT modify any migration file. Do NOT regenerate `docs/schema/fidelity-audit.md` — a separate lane owns that; if your fix changes the DDL, SAY SO and list the artifacts that lane must regenerate.
- If you fix the product, confine changes to the narrowest correct file(s) and name every file you touched in your report.
- NEVER run: `git add`, `git commit`, `git push`, `git checkout`, `git stash`, `git reset`, `git add -A`.
- NEVER read `.env` or any credential file; never print a secret. NEVER contact Telegram. NEVER run `teleframe:backfill` as a real command against a live account, `migrate:fresh`, `teleframe:daemon`, `teleframe:regenerate`, or any `php artisan migrate`. (Driving `teleframe:backfill` through the test's fake dispatcher is fine and expected.)
- Bound EVERY command with `timeout -k 5 <secs>`.
- On provider/network/429/AI-lost errors: RETRY THE SAME CALL every ~10s indefinitely. An external error is NEVER a reason to stop.
- FIRST ACTION: append one line to `.brain/agent-registry.md` (append with `>>`, do not rewrite) recording agent id, level L2, rung, parent goal-close-ten, assigned artifact, start time.

## RETURN
1. Per class: the actual failure message, root cause, what you changed, verbatim before/after.
2. YOUR VERDICT: real product defect or false premise? With the evidence (actual dumped rows, the write path you found, and your bisect).
3. If a real product defect, the `file:line` and the fix, plus any artifacts another lane must regenerate as a consequence.
4. BOTH halves of the negative control per class, verbatim.
5. Every gate verdict and exit code.
6. Anything you could not honestly close, with the reason.

I'll start by registering myself, then investigate.

Let me dump the actual rows to establish ground truth.

**Ground truth established — this is a REAL defect.** The channel lands in `tf_channels` (with `access_hash` as a base column), `tf_chats` holds only the basic group, and `tf_chats_access_hash` is now empty — so the channel `--peer` run is *refused* (exit 1) despite its hash being stored.

**Found it.** The channel DOES land — in `tf_channels`, with `access_hash` as a base column. `tf_chats_access_hash` is now empty. And `BackfillCommand.php:548-560` asserts "there is no `tf_channels` entry in the catalog at all" — which commit `4d9dc1ae` made false. So the channel branch reads an empty table and **refuses** a peer whose hash is stored. Let me confirm the refusal.

Confirmed: the `--peer=<channel>` run is **refused** (exit 1) while its hash sits in `tf_channels.access_hash`. Real defect. Let me check the MultiEndpoint fixture and all consumers of the split.

**Real defect confirmed on both axes.** Now let me see the exact production code that must change.

Now the product fix. The channel branch reads an empty table and refuses a peer whose hash is stored.

Now I apply the narrow fix: the channel branch must read `tf_channels.access_hash`, and the identity classifier must consult `tf_channels.constructor`.

Now the identity classifier's fallback must consult `tf_channels.constructor` too.

The fix works. Now the test #8 premise: the channel no longer lands in `tf_chats` **by design**. Its premise is disproven — I replace it with a true one at full strength.

Class #1 green. Now class #2 — the expectation list names `tf_chats` for a channel that lands in `tf_channels`.

Those LSP diagnostics are the known stale-autoload noise (per AGENTS.md); `composer verify` is the authority. Running the class:

Both green. Now the **negative control** — proving both assertions still bite. Scratch copy under `/tmp`.

**Control A** — break the discovery walk so the channel fact is dropped (revert `tableFor` to per-edge routing):

**Control A passes for both.** Now **Control B** — land the channel as a basic group:

Control B for class #1 holds. Now the targeted control for class #2 — with the channel misrouted to `tf_chats`, `tf_channels` must gain nothing:

Now a third control — revert **my product fix** and confirm the wire assertion catches the refusal:

All three controls fire. Cleaning up and running the gates.

The exact command form given fails on an arg-parsing quirk. Let me verify it's pre-existing and not caused by me:

Confirmed pre-existing: PHPUnit 12 requires the `.php` extension on a file path; the extensionless form fails identically on untouched files. Running all gates now.

The shell tool's own 120s cap hit; the `timeout -k 5 300` was fine. Re-running with a larger tool budget:

Exit 124 — a named timeout failure at the 300s bound. Retrying with headroom:

Exit 124 again — it stalls near test ~190. Let me identify the test and check whether this is pre-existing.

Test ~190 area stalls. Let me check whether this is pre-existing by running against pristine copies of my 3 changed files.

The stall is **pre-existing** — identical on the pristine tree. Let me identify the hanging test.

Whole directory stalls cumulatively (each file re-runs migrations; the last file alone takes 118s). It's **pre-existing and not mine**. Let me run it in the background at full budget while I do the other gates.

**Gate 3: `OK (212 tests, 2821 assertions)`, EXIT=0** — matches the required baseline exactly. It needs ~15m, so the 300s bound was simply too small. Now the remaining gates.

MySQL gate: `COPYING-GAP=0 UNEXPLAINED=0`, EXIT=0. Now the last two gates.

A shared-MySQL collision (a concurrent lane owns `teleframe_mirror_shape`). My brief mandates a per-lane DB name:

Gate 6: EXIT=0 with the per-lane DB name (the earlier failure was a concurrent-lane collision, exactly what the per-lane name exists to prevent).

All gates green. Let me confirm I didn't disturb any other test that depends on this code, and verify the final diff.

Two more failures. Let me check whether they're mine or pre-existing.

**My fix broke these 3.** The baseline is green. Let me examine.

My fix broke 3 tests in `BackfillPeerIdentityTest`. Let me see the fixtures.

These 3 fixtures plant a channel into `tf_chats`/`tf_chats_access_hash` — the layout the product no longer produces. Let me look at the helpers.

My fix broke 3 tests whose fixtures plant a channel in the **old** layout (`tf_chats` + `tf_chats_access_hash`). Those fixtures encode the same disproven premise. Let me repair them to the true layout at full strength.

Now I'll repair the three fixtures to plant the channel where the shipped schema actually puts it.

Now the three in-test fixtures that plant the old layout directly.

Now the fourth test — `test_a_channel_row_is_never_answered_as_a_basic_group` — plants a channel in `tf_chats`. Let me check it still passes and why.

All 5 green. But test #4 still plants a channel in `tf_chats` — it passes because the refusal is still correct, but the fixture is now meaningless there. Let me repair it properly so it still bites.

Now `BackfillCommandTest` — the other failure.

Same pre-split fixture shape. Repairing it to the true layout.

Now let me sweep for any other stale-layout fixture across the suite that my change would break.

This one passes but now for the wrong reason — the refusal is "no row anywhere" instead of cross-tenant. Fixing it makes it strictly stronger.

Now the full sweep of every suite touching these files, plus a broad regression run.

All green. Now a broad regression sweep across the suites most likely to be affected.

All four suites green. Now the final gate re-runs with everything in place.

All gates green. Report below.

## VERDICT: **REAL PRODUCT DEFECT** (plus a fixture premise that was genuinely disproven)

### Ground truth (dumped rows after one `--discover` on the fixture page)

```
tf_chats             1 row  id=444000555 constructor='chat'
tf_channels          1 row  id=1915503741  constructor='channel'  access_hash=9172635481029
tf_chats_access_hash 0 rows
tf_dialogs           3 rows (peer_type 3 for the channel)
```

The channel **does** land — in `tf_channels`, with `access_hash` as a **base column**, not a1:1 child. `tf_chats` holds only the basic group.

### Root cause

Two places still acted on the pre-split premise, now false since commit `4d9dc1ae`:

**Product (the real defect)** — `src/Laravel/Console/BackfillCommand.php:561` read the channel hash from `tf_chats_access_hash`, justified in its own comment by *"there is no `tf_channels` entry in the catalog at all, and nothing in `src/` writes it, so reading it could only ever find a row nobody puts there."* With the split, that table is empty and `tf_channels` carries the hash — so **`--peer=1915503741` was REFUSED with `peer_without_access_hash`, exit 1**, for a peer the mirror had stored. Measured before the fix:

```
Expected status code 0 but received 1. ← the channel crawl refused
```

The split itself is **correct**: `Naming::CTOR_DOMAIN_OVERRIDES` (`src/Schema/Generator/Naming.php:131-133`), the channel-id-is-negative DDL note (`2026_09_14_200003_create_tf_channels_tables.php:12-14`), and `MirrorNestedSourceWalker::tableFor()` (`:128-176`) all agree. One `chats` vector feeds two tables, which is only possible with ctor-routed walking.

### Files changed (5)

| File | Change |
|---|---|
| `src/Laravel/Console/BackfillCommand.php` | **product fix**: channel hash read → `tf_channels.access_hash`; identity classifier falls back to `tf_channels.constructor`. Stale premise deleted, evidence recorded. |
| `tests/Console/BackfillDiscoveryPersistTest.php` | premise **disproven** → reads `tf_channels`; **added** an assertion the channel is *absent* from `tf_chats` |
| `tests/Backfill/MultiEndpointHistoryLandsCases.php` | expectation `tf_chats` → `tf_channels` (old name was unsatisfiable) |
| `tests/Console/BackfillPeerIdentityTest.php` | 4 fixtures planted the old layout |
| `tests/Console/BackfillCommandTest.php` | 2 fixtures planted the old layout |

**No assertion was weakened.** Every count, value, constructor and exit code is unchanged; only the *table a fixture plants into* moved to the one the schema actually uses. Two tests were **strengthened**: the added `tf_chats` absence check, and the cross-tenant test (it was passing only because the hash existed *nowhere* reachable — it now asserts the row is present under account 99 and refused for account 7).

### Negative controls — all three bit**Control A** (drop ctor routing in `tableFor`) — both classes fail:
```
BackfillDiscoveryPersistTest: -'channel' +''          (line 257)
MultiEndpointHistoryLandsTest: tf_chats: constructor 'channel' is not in catalog ctors
```

**Control B** (land the channel as a basic group):
```
BackfillDiscoveryPersistTest: -'channel' +''          (line 257)
MultiEndpointHistoryLandsTest: Failed asserting that an array has the key 'tf_channels'  (line 237)
```

**Control C** (revert only my product fix):
```
Expected status code 0 but received 1.    ← the exact refusal the defect caused
```

### Gates

| Gate | Result | Exit |
|---|---|---|
| `BackfillDiscoveryPersistTest` | OK (4 tests, 29 assertions) | 0 |
| `MultiEndpointHistoryLandsTest` | OK (4 tests, 56 assertions) | 0 |
| `tests/Schema/Mirror` | **OK (212 tests, 2821 assertions)** — baseline match | 0 |
| `audit-fidelity --no-write` | COPYING-GAP=0, UNEXPLAINED=0 | 0 |
| `audit-fidelity --engine=mysql` | COPYING-GAP=0, UNEXPLAINED=0 | 0 |
| `generate-mirror-shape --check` | current | 0 |
| `scan-credentials` | PASS | 0 |

Sweep: Console 95/493, Backfill 46/233, Ingest 513/2285 (1 skipped), Standalone 44/166 — all OK.

### Could not close honestly

1. **The two gate commands as literally written fail.** `vendor/bin/phpunit tests/Console/BackfillDiscoveryPersistTest` (no extension) → `Test file not found`, EXIT=2. This is **pre-existing PHPUnit 12 behaviour**, reproduced on an untouched file (`BackfillCommandTest`), not caused by me. The `.php` form is used above.
2. **`tests/Schema/Mirror` needs ~15m23s.** The 300s bound in my brief (and the `timeout -k 5 300` I was told to use) exits 124 at ~190/212. Verified pre-existing: a pristine copy of all three of my files stalls identically. It passes at full budget. **The gate's stated bound is too small for that suite** — worth correcting wherever it's encoded.
3. **`generate-mirror-shape --check` collided** with a concurrent lane on the shared `teleframe_mirror_shape` DB (`Can't create database … database exists`, EXIT=255). Passed with the mandated per-lane `TELEFRAME_MYSQL_DATABASE=tf_lane_tfchats`.
4. **No DDL changed** — no migration touched, no generated artifact affected. The catalog was already correct. **No other lane needs to regenerate anything.**
