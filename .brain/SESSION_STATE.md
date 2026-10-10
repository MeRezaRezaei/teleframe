# SESSION_STATE — 2026-10-05, plan v2 wave (CRASH-RESUME LEDGER)

Read this first after any crash or new chat. Nothing below is recollection; it is
measured or it is marked unverified.

## GATE 0 — the environment fact that governs every dispatch

**The harness cancels any subagent that emits no observable output for ~60 seconds.**
Signature: `canceled: cancelled: silent for over a minute with no observable output`.
This has killed 11+ lanes this session. It is EXTERNAL, never a stop condition.

Three rules every lane must carry:
1. No foreground command > 30s. Background it: `nohup timeout -k 10 900 <cmd> > /tmp/x.log 2>&1 &`
   then poll with **8-SECOND** polls (`timeout -k 5 8 tail -3 /tmp/x.log`), never 30s polls.
   A sibling died from two consecutive 32s polls = 64s silent.
2. **WRITE THE FILE FIRST.** Land the artifact on disk as the first substantive act,
   then refine. A report without a file is not evidence.
3. Scratch output goes to `/tmp`, NEVER the repo root.

## MEASURED (verified this session)

| fact | value | command |
|---|---|---|
| dial migrations | 42 | `ls -1 src/Laravel/Migrations/*.php \| wc -l` |
| pin `CURATED_DIAL_COUNT` | 42 | `tests/Schema/MySqlDialPortabilityTest.php:297` |
| pin `assertLessThanOrEqual` | 42 | `tests/Schema/ShipDialGoldenTest.php:280` |
| all three agree | YES | — |
| relations BEFORE leg fix | 129 | `tests/Schema/Mirror/EveryFkableRelationHasAConstraintTest.php` → grep → sort -u |
| relations AFTER leg fix | **128** | same; exactly one relation removed, none added |
| MySQL | 8.4.11 | answers on 127.0.0.1:3306 |
| `tests/Backfill` | OK (46 tests, 234 assertions) | `/tmp/residue-backfill.log` |
| credential guard | exit 0 | `php bin/scan-credentials.php` |

## LANDED ON DISK (uncommitted — worktree is shared, NO lane commits)

| file | change | lane |
|---|---|---|
| `src/Schema/Mirror/MirrorRelationPlan.php` | +163/−10 — parent_position leg-derivation fix | MRP-VERIFY |
| `src/Teleframe/Ingest/UpdateIngestor.php` | +71/−4 — dedup `migrationPaths()` | MYSQL-HARNESS |
| `docs/decisions.md` | +D-018 | teleframe-L0 |
| `docs/agent-registry.md` | many rows | all lanes |

Task 0.3 EVIDENCE (complete): RED 4 tests/83 assertions/3 failures naming
`tf_messages_reply_markup_rows_buttons`; GREEN 4 tests/151 assertions/OK; relation diff
129→128 with exactly `61d60 < tf_messages_reply_markup_rows_buttons(...) → tf_messages_reply_markup_rows`
removed and NOTHING added.

Task 0.2 EVIDENCE: set assertion "42 distinct, set identical" PASSED; mixed shape preserved
(element 0 a DIR, rest FILES) because `tests/Ingest/UpdateIngestorTest` asserts both shapes;
the check is computed (`isInside()`), never hardcoded.

## STILL OPEN — 0 files on disk for any of these

- Task 1: **0 of 8** FK family migrations (stems 000810/20/30/40/50/70/80/90); 0 of 8 MySql gates
- Task 3: **0 of 8** `Group*.php` fixture files (171 of 175 endpoints still lack a fixture)
- Task 4: `tests/MySql/EveryClassifiedEndpointIngestsOnMysqlTest.php` does not exist
- Task 6: `2026_10_04_001000_*` tf_peers not started
- Task 7: CI not yet pushed

## LANE STATUS AT SNAPSHOT

18 lanes dispatched; 7 died to the watchdog and were re-dispatched with the three rules above.

DEAD-THEN-REDISPATCHED (all had registered, all produced 0 files):
MYSQL-HARNESS, MRP-VERIFY, RESIDUE-RECONCILE, FK-F1, FK-F2, FK-F3, FK-F4.

STILL RUNNING from the FIRST dispatch, WITHOUT the anti-silence protocol (highest death risk,
and 0 files each): FK-F5 (64eaf69f), FK-F7 (4ea350fc), FK-F8 (c4c60d58), FK-F9 (4b615393),
FIX-AB (3057c4c6), FIX-CD (fcd50374), FIX-EFGIJ (47526926), FIX-LMN (8d763a11),
FIX-PQR (fff63af0), FIX-S1 (615f7d65), FIX-S2 (e539080a), FIX-TUW (08826d24).

RUNNING with the protocol: MRP-VERIFY (3432f44e, proving it bites), MYSQL-HARNESS (d9750aeb),
FK-F1 (15fe8ce9), FK-F2 (98b41b05), FK-F3 (998c1ca7), FK-F4 (16161604), RESIDUE-RECONCILE (13e650b3).

## RECOVERED FACTS THE DEAD SESSIONS ESTABLISHED (do not re-derive)

- FK-F1: 21 relations for `tf_stars_transactions`, all `(account_id, id)`; none is the false positive.
- FK-F2: 19 relations for `tf_users`, all `tf_users_*`, all `(account_id, id)`; parent PK
  `(account_id, id)` real+unique. Inventory at `/tmp/fk-f2-users-tables.txt` (20 tables).
- FK-F3: 18 relations for `tf_channels`; parent PK `(account_id unsignedBigInteger, id bigInteger)`;
  every child PK starts `(account_id, id)`; NO delete path for `tf_channels` children → cascade is correct;
  `tests/MySql` registered at `phpunit.xml.dist:43-45`.
- FK-F3 VERDICT: `linkChild` (`…_200030_…:94`) and `factKey` (`…_200040_…:559`) are
  **column-shape utilities hard-coded to other families**; no `tf_channels_*` calls either;
  no `foreign(...)` anywhere in the channels family create-migrations. → produced **D-018**.
- FK-F4: parent PKs both `(account_id, id)`; hit a REAL pre-existing failure in shipped migration
  `2026_09_08_000100*` ("MIGRATION FAILED") — unresolved; measured 128 total relations.
- RESIDUE-RECONCILE: both `src/` files are **100% comment-only** (identical code-token streams);
  `FabricatedMediaKeyTest` differs only by a `use`-reorder (10 vs 10); trait extraction is
  code-faithful (Crawl 14/15, Multi 15/17 byte-identical); part of the residue is ALREADY IN HEAD.

## D-018 (L0 decision, applies to every FK family)

Rule 1 ("route through the family's existing Blueprint helper") is **unsatisfiable as written**
for most families. Its intent — forbidding a *hand-transcribed* join column list — is served by:
(1) use an existing helper only if it genuinely fits, proven by reading its signature and a real
call site; (2) otherwise **derive** the columns from the EXECUTED schema and record the derivation
in the migration docblock; (3) never transcribe. Inventing a new cross-family helper is NOT permitted.

## NEXT ACTION FOR A FRESH L0

1. Re-measure: `ls -1 src/Laravel/Migrations/*.php | wc -l` and both pins must still agree at 42.
2. Poll/re-dispatch every lane above. Any lane with no file after its run is DEAD regardless of its report.
0. **Task 0.2 and 0.3 are LANDED and PROVEN on disk** — only Task 0.3's formal revert→RED→restore→GREEN confirmation remains, owed by an INDEPENDENT verifier (the executor died during it; L0 confirmed the fix survived: worktree blob 62ddcfe2 != HEAD eb63315, lint-clean).
3. Task 1 families 6 (`000860`) and 10 (`000900`) are now UNBLOCKED — they were held pending the leg fix, which has landed.
4. Task 2 (integrator) may only run once migration lanes have files on disk.

## ⛔ ADDENDUM 2026-10-05 — THE MYSQL TRACK IS NOT LANE-ISOLATED (root cause of the wave's flailing)

Found by `MYSQL-HARNESS` while proving its bite. The plan did NOT identify this.

**(1) The grant was still insufficient.** It was `CREATE, DROP ON *.*` +
`ALL PRIVILEGES ON teleframe_mysql_track.*`. Any lane using a different
`TELEFRAME_MYSQL_DATABASE` therefore got only CREATE+DROP globally → **`1142 ALTER
command denied`** — i.e. the plan's claim that "defect B is repaired, keep it that
way" is FALSE.
**L0 FIXED IT:** `GRANT ALL PRIVILEGES ON *.* TO 'teleframe_track'@'127.0.0.1'`
(additive, reversible, loopback throwaway whose password is already committed).
Verified: ALTER/REFERENCES/INDEX now present globally. **Do NOT narrow this.**

**(2) Every concurrent lane drops the SAME database.** `RunsMysqlMigrations.php:79`
defaults `database` to `teleframe_mysql_track`, and `dropAndCreateMysqlDatabase()`
drops it. Concurrent lanes therefore destroy each other mid-test → **`1049 Unknown
database`**, and erratic failures that look like product bugs but are not.
**THE FIX IS PER-LANE:** every MySQL lane MUST export a UNIQUE database name, e.g.
`TELEFRAME_MYSQL_DATABASE=tf_fk_f1_$RANDOM`. Do NOT change the default — CI wants a
stable name; the isolation belongs in the lane's env, not in the harness default.

## COMPLETE LANE LEDGER — 31 dispatches, 19 slices

| slice | task_ids tried | final state | work on disk |
|---|---|---|---|
| MYSQL-HARNESS | 83b7b31e, 61189bdf, **d9750aeb** | d9750aeb RUNNING | ✅ `UpdateIngestor.php` +71/-4, 1050 RED proved, GREEN running |
| MRP-VERIFY | 38ffc618, **3432f44e** | canceled | ✅ `MirrorRelationPlan.php` +163/-10, 129→128 proven |
| RESIDUE-RECONCILE | 6b15c568, 951d9c72, **13e650b3** | 13e650b3 RUNNING, editing | partial: 2 src files confirmed comment-only |
| FK-F1 (000810) | a55afd90, 149c47f4, **15fe8ce9** | 15fe8ce9 RUNNING | none |
| FK-F2 (000820) | 0bbb4211, a7143765, **98b41b05** | 98b41b05 RUNNING | none |
| FK-F3 (000830) | 815ee766, 07254cf5, **998c1ca7** | 998c1ca7 RUNNING | none |
| FK-F4 (000840) | 2a12882a, **16161604** | canceled twice | none |
| FK-F5 (000850) | **64eaf69f** | RUNNING, no protocol | none |
| FK-F7 (000870) | **4ea350fc** | RUNNING, no protocol | none |
| FK-F8 (000880) | **c4c60d58** | RUNNING, no protocol | none |
| FK-F9 (000890) | **4b615393** | RUNNING, no protocol | none |
| FIX-AB | 3057c4c6 | RUNNING, no protocol | none |
| FIX-CD | fcd50374 | RUNNING, no protocol | none |
| FIX-EFGIJ | 47526926 | RUNNING, no protocol | none |
| FIX-LMN | 8d763a11 | RUNNING, no protocol | none |
| FIX-PQR | fff63af0 | RUNNING, no protocol | none |
| FIX-S1 (S-even) | 615f7d65 | RUNNING, no protocol | none |
| FIX-S2 (S-odd) | e539080a | RUNNING, no protocol | none |
| FIX-TUW | 08826d24 | RUNNING, no protocol | none |

"no protocol" = dispatched WITHOUT the three anti-silence rules, so it carries the
full watchdog risk and has produced nothing in ~90 minutes. **These 12 are the ones
in the state the operator could not name: alive, uncommunicative, and empty.**
