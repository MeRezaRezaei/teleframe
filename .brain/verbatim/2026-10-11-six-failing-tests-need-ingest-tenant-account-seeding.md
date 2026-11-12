You are a CHILD AGENT at level L1. You OWN exactly ONE goal: make six long-red test classes pass by declaring the tenant accounts they actually ingest under. You may nest subagents (L2/L3) and are encouraged to fan out one per class. Do NOT commit or push.

WORKING DIRECTORY: /home/me/Documents/projects/teleframe

## Root cause — already diagnosed, verify it then fix it
Since `2026_10_04_000700_add_tenant_foreign_keys_to_mirror_tables.php`, every tenant-bearing `tf_*` table carries a foreign key to `telegram_accounts` (e.g. `tf_updates_tenant_fk`). A test that inserts a `tf_*` row therefore must have the parent `telegram_accounts` row planted, or the insert dies with:
```
SQLSTATE[23000]: Integrity constraint violation: 19 FOREIGN KEY constraint failed
  insert into "tf_updates" ("account_id","seq","position","constructor") values (7, 0, 0, updateNewMessage)
```
The repo already has the designed mechanism for this, in `tests/Ingest/Concerns/RunsMigrations.php`:
- `seedIngestTenant(int ...$userIds)` inserts `['user_id'=>…, 'label'=>'ingest-fixture-…', 'type'=>'user', 'dc_id'=>2]` into `telegram_accounts`.
- `ingestTenantIds(): array` returns `[]` by default, and a test declares the ids it uses by overriding it.
- `IngestTestCase::setUp()` calls `$this->seedIngestTenant(...$this->ingestTenantIds())` AFTER migrating, because the tenant table is itself migrated.

Its own docblock already says: *"Plant the parent row every tenant FK points at, for `$userId`"* and *"WHY A TEST THAT INGESTS MUST CALL THIS"*. **The fix is to make each failing test declare its accounts — exactly as `tests/Bus/IngestConsumerTest.php:56` already does.** That is a declaration, not a weakening: no assertion changes, no count changes, nothing skipped.

## The six classes (and a seventh that must be sequenced AFTER another lane)
```
1. tests/New/CrossAccountQueryTest.php                  (inserts account_id 7)
2. tests/Console/ValueClueReachesOperatorOutputTest.php
3. tests/Console/BackfillCommandCluePersistenceTest.php
4. tests/Schema/ChatAccessHashChildPlacesRowTest.php
5. tests/Schema/EndpointCoverageDocIsCurrentTest.php
6. tests/Schema/EveryUpdateEndpointIsClassifiedTest.php
```
**Do NOT touch `tests/Schema/RegenerationGoldenTest.php`** — it is the seventh red, but another lane is changing the catalog and regeneration inputs, so its fix depends on theirs. I will sequence it after.

## For EACH class
1. Read the test. Establish **every** account id it inserts under or filters by — grep the actual literals, and follow any helper it calls. Do not guess one id where there are several.
2. Add the `ingestTenantIds()` override (or, if the class does not extend `IngestTestCase`, whatever the correct equivalent is on ITS base class — say which and why). Several of these are `tests/Schema/` classes; check whether `Schema\TestCase` or a shared trait already offers a tenant-seeding hook, and **if none exists, say so and add the smallest one that does**, matching the existing convention rather than inventing a new pattern.
3. Run the class. Report the verbatim before/after.
4. **Prove the fix is real and not a blanket bypass**: the tenant FK must still be enforced. Show that a test inserting an account id that was NOT declared still fails the same way — i.e. you did not disable FK enforcement or wrap inserts in anything permissive. Use a scratch copy under `/tmp` for that proof if you must.

## Rules
- **Never** weaken, skip, or delete an assertion. **Never** disable `foreign_key_checks`, drop a constraint, or seed a wildcard/blanket account row that would satisfy any id.
- If a test genuinely needs an account id that is dynamic, declare the mechanism (a hook) rather than hardcoding — and say why.
- If a class reveals a genuine PRODUCT defect rather than a fixture gap, **report it** — do not paper over it.

## Hard constraints
- You may edit those six test files and, if genuinely necessary, add a small shared helper on an existing test base class. Do NOT edit `src/` product code, migrations, or `src/Schema/schema/mirror-catalog.json` — another lane owns the catalog and the resolver right now.
- Do NOT touch the concurrent swarm's files: `composer.json`, `TeleframeServiceProvider.php`, `MessageSearchIndexer.php`, `ReindexSearchCommand.php`, `2026_10_08_000200_widen_bytes…`, `TfBytesColumnsAreUnboundedOnMysqlTest.php`, `MessageSearchNfcNormalisationTest.php`, `docs/schema/decomposition-footprint.md`, `docs/agent-registry.md`, `a.txt`, `f.txt`.
- Never `git add`, `git commit`, `git push`, `git checkout`, `git stash`, `git reset`; NEVER `git add -A`.
- NEVER read `.env` or any credential file; never print a secret. Never contact Telegram. Never run `teleframe:backfill`, `migrate:fresh`, `teleframe:daemon`, `teleframe:regenerate`, or any `php artisan migrate`.
- Bound EVERY command with `timeout -k 5 <secs>`. Background long runs to `/tmp/*.log` and poll; exit 124 is a NAMED failure, never a pass. On provider/network/429/AI-lost errors: RETRY THE SAME CALL every ~10s indefinitely.

## Return
1. Per class: the account ids it actually uses (with file:line), the mechanism you used, and the verbatim before/after result.
2. The proof that the tenant FK is still enforced — an undeclared id still fails.
3. Anything you could not honestly close, with the reason.

I'll start by reading the key mechanism file and verifying the root cause, then fan out per class.

Now let me get the baseline "before" for all six classes.

Baseline differs from the brief. Let me see the full picture.

Classes 2 and 3 are already green. Let me verify whether they already declare their tenants, and whether4/5/6 touch `tf_*` at all.

Now let me establish attribution for classes 4/5/6 — checking whether the concurrent lane's in-flight edits cause them.

Baseline established — and it contradicts the brief in a way that matters. Dispatching three L2 children now.

Three L2 children dispatched. Waiting (1–2 ids per call per the MCP batch limit).

This delegated task was interrupted before completion and is now being resumed. Re-read the original task from the earlier messages in this session, assess what has already been done (partial work may exist on disk), continue from where it stopped, and finish the ORIGINAL task. Do not take on any new work beyond that original scope.
Context on why the run was interrupted / resumed: Interrupted by the upstream provider failure, not by anything in your work. Your residue survived on disk: tests/New/CrossAccountQueryTest.php is modified. Your ORIGINAL task is unchanged and still in force: make the six long-red classes pass by declaring, per test, the tenant account ids they actually ingest under via ingestTenantIds() (the mechanism RunsMigrations::seedIngestTenant was built for), with proof that the tenant FK is still enforced for an undeclared id. Pick up where you stopped.

Resuming. First, assessing residue and re-collecting all three children.

All three children were killed by the upstream provider failure, not by their own fault. Child 1's residue is on disk. Resuming each on its **same** task_id (per the resume-in-place rule) — never re-dispatching fresh.

Child 3 died at first response (`child_rejected`) — the dead-silent case. Trying resume on the same id first.

All three resumed in place. Waiting.

Child 1 done. Verifying its claims myself while collecting the others.

Child 2 edited nothing — with evidence that classes 4/5/6 are **not** tenant gaps. Verifying child 1's green claim myself and collecting child 3.

Child 1 verified green independently. Waiting on child 3.

While child 3 runs, let me independently verify the FK-enforcement claim myself rather than take it on trust.

My own independent proof confirms it. Now collecting child 3.

All three children are terminal. Cleaning up my scratch and taking a final reading.

Memory backend is down (`127.0.0.1:14242` refused) — reporting here instead. Nothing committed or pushed, per instructions.

## The brief's premise was wrong for 5 of the 6 classes

Measured before/after on all six, same command:

| | before | after |
|---|---|---|
| Tests | 19, **3 errors**, 5 failures | 19, **0 errors**, 5 failures |
| CrossAccountQueryTest | 3 × `FOREIGN KEY constraint failed` (constraint 19) | `OK (3 tests, 6 assertions)` |

**One class was a genuine FK fixture gap. Two were already green. Three fail for reasons unrelated to tenancy and are not mine to fix.**

### 1. `tests/New/CrossAccountQueryTest.php` — FIXED

Two account ids, not one:

- **7** — `self::ACCOUNT` → `HasNestedUpdateFixtures::FIXTURE_ACCOUNT` (`tests/Ingest/Concerns/HasNestedUpdateFixtures.php:16`), used at `CrossAccountQueryTest.php:91,107,125` and filtered via `AccountContext::for()` at `:111,129`
- **8** — literal, at `:93,103,109,119,130` (now `self::SECOND_ACCOUNT`)

The error message names id 7 only, which is the trap: 7 is `ingestTree()`'s *default parameter*, so declaring just 8 would have moved the failure one line and hidden it. Both are now in one `ingestTenantIds()` override (`:26-63`).

### 2–3. The two `tests/Console/` classes — ALREADY GREEN, no action

Both already override `ingestTenantIds()` returning `[self::ACCOUNT]` = `[7]`. `OK (4 tests, 25 assertions)` before any edit. A child verified the declarations are *complete and not over-broad* by dumping every `account_id` actually landed — all 7, across all 8 tables. `FakeUserScope`'s `userId=42` never reaches `account_id`; the large fixture ids are peer ids, not tenants.

### 4–6. The three `tests/Schema/` classes — NOT tenancy failures

Two of them contain **zero** database access (no `DB::table`, `->insert`, `telegram_accounts`, `Capsule`). The third builds its own capsule from two named migration files, one of which declares no FK at all. Their real causes:

- **`ChatAccessHashChildPlacesRowTest`** — `tf_chats.ctors` is `[chatEmpty, chat, chatForbidden]`; `channel`/`channelForbidden` live on `tf_channels`. Decomposing a channel payload against `tf_chats` yields 0 rows. `tf_chats` children/ctors are byte-identical at HEAD and in the worktree, so this is **not** the concurrent lane's doing.
- **`EndpointCoverageDocIsCurrentTest`** — a stale *generated doc*: it says `root-fact | 0`, fresh classification says 11. Pre-existing committed drift; regenerating fixes it with no test change.
- **`EveryUpdateEndpointIsClassifiedTest`** — `EndpointCoverage.php:273-302` assigns `rpc-result`/`update-carrier` *before* the root-fact branch; 7 catalog-declared `update*` ctors are names, not `Update` results. A deliberate product decision (2026-10-05) colliding with an assertion that predates it.

Every candidate fix was a catalog change, a doc regeneration I was told not to touch, or an assertion weakening. None is self-contained. **These need the catalog lane, sequenced the same way you planned for `RegenerationGoldenTest`.**

## FK enforcement proof — my own, independent of the children's

I wrote a scratch test in `/tmp` (never in the repo, now deleted) declaring the same pair `[7,8]` and writing under undeclared id9:

```
[FK-PROOF] undeclared id refused: SQLSTATE[23000]: Integrity constraint violation: 19 FOREIGN KEY constraint failed
  (SQL: insert into "tf_updates" (...) values (9, 0, 0, updateNewMessage))
[FK-PROOF] declared ids 7 and 8 both inserted; count=2
OK (3 tests, 4 assertions)
```

Exactly two tenant rows planted (`assertSame([7,8], …)` — no blanket row), the undeclared id dies with the identical constraint 19, and both declared ids write. Nothing disabled: no `foreign_key_checks`, no dropped constraint, no permissive wrapper, no assertion weakened or skipped.

## Two things worth knowing

1. **The brief's migration name was off.** The FKs ship via **two** migrations — `2026_10_04_000200_retarget_tenant_foreign_keys.php` *and* `2026_10_04_000700_add_tenant_foreign_keys_to_mirror_tables.php`. Anything grepping for one name alone will half-describe the constraint set.
2. **`tests/Console/BackfillCommandTest.php:50-52` has a factually wrong docblock** (outside my scope, reported not patched): it claims the tenant FK is `account_id → telegram_accounts.id`. The shipped DDL retargets it to **`user_id`**; the planted row is `(id=1, user_id=7)`. Its declaration `[7, 99]` is correct regardless — only the stated reason is wrong.

Net: 3 errors → 0, no assertion touched, one file changed (`tests/New/CrossAccountQueryTest.php`, +47/-5), nothing committed.
