You are child level **L2** in /home/me/Documents/projects/teleframe, a PHP/Laravel (Laravel 12 + PHPUnit 12) MTProto mirror repo. You do EXACTLY the narrow task below and nothing else. Do not re-plan. Do not widen scope. Do not touch any file outside the ones listed.

## CONTEXT (already done by the parent — do not redo)

The ingest test harness `tests/Ingest/Concerns/RunsMigrations.php` was missing the `foreign_key_constraints => true` key, so the whole `tests/Ingest` suite ran against a SQLite database with `PRAGMA foreign_keys = 0` — silently, because Laravel's `SQLiteConnector::configureForeignKeyConstraints()` returns early when the key is absent.

The parent has ALREADY made these two changes (they are DONE — do not edit them):
1. `tests/Ingest/Concerns/RunsMigrations.php` — added `'foreign_key_constraints' => true` to the `database.connections.ingest` config, AND added a new protected helper:
   ```php
   protected function seedIngestTenant(int ...$userIds): void   // plants telegram_accounts rows keyed on user_id
   protected function ingestTenantIds(): array                  // returns [] by default; tests override this
   ```
2. `tests/Ingest/IngestTestCase.php` — `setUp()` now calls `$this->seedIngestTenant(...$this->ingestTenantIds());` right AFTER `$this->migrateIngestSurface()`.

Read both files first to confirm the exact signatures.

## WHY THE FIXTURES ARE BROKEN (the measured fact)

Every tenant-bearing `tf_*` table carries a FK to `telegram_accounts`, and the FK key is **`user_id`** (the Telegram user id), NOT the vault row's own `id`. This is settled by `docs/decisions.md` D-005 and proven by shipped code: `src/Laravel/MirrorIngesterFactory.php:160` writes the caller's Telegram id straight into `account_id`, and `src/Laravel/Services/TeleframeClient.php:335 resolveVaultAccount()` resolves a numeric reference via `$vault->accountByUserId($userId)`. In production the parent row ALWAYS exists first (`src/Laravel/Console/VaultAddAccountCommand.php:80` writes `user_id` at account-add time, long before any update is ingested). So a test that writes `tf_*` rows under an account id with no planted parent is describing a state the ingest surface cannot reach — it was passing only because nothing was checking.

## YOUR TASK — for EACH file below, add a `ingestTenantIds()` override returning the listed ids

Add this method to the test class (place it near the other private helpers / after the class constants, matching the file's existing style):

```php
    /**
     * <explain which tenant ids this file writes under and why the parent row must exist>
     *
     * @return list<int>
     */
    protected function ingestTenantIds(): array
    {
        return [/* the ids */];
    }
```

The docblock must state the reason concretely — that `tf_*.account_id` is the Telegram user id, that the FK targets `telegram_accounts.user_id`, and that production always plants this parent first (citing `MirrorIngesterFactory.php:160` / `VaultAddAccountCommand.php:80`). Do not write a generic filler docblock; each file's ids differ.

### FILES AND THE EXACT IDS TO RETURN (measured by the parent — verify each against the file yourself and correct if the file disagrees)

1. `tests/Ingest/EntityAggregatorTest.php` → `[7, 8]`
2. `tests/Ingest/IngestResponseTest.php` → `[7, 8]`
3. `tests/Ingest/InjectableClockTest.php` → `[7]`
4. `tests/Ingest/MessageChildSetParityTest.php` → `[7]`
5. `tests/Ingest/MessagePeerHalfIsDerivedFromTheWireTest.php` → `[31]`
6. `tests/Ingest/MirrorBusLedgerSurvivesRollbackTest.php` → `[42]`
7. `tests/Ingest/NestedIngestTest.php` → `[8]`
8. `tests/Ingest/ServiceMessageHasNoTextColumnTest.php` → `[7]`
9. `tests/Ingest/TeleclientTest.php` → `[7]`
10. `tests/Ingest/TtlJanitorTest.php` → `[1]`
11. `tests/Ingest/UpdateIngestorContractTest.php` → `[42]`
12. `tests/Ingest/UpdateIngestorDispatchTest.php` → `[7]`
13. `tests/Ingest/UpdateIngestorTest.php` → `[7, 8]`
14. `tests/Ingest/UpdateIngestorWritesEveryEnvelopeMemberTest.php` → `[42]`
15. `tests/Ingest/Queries/MessageQueryTest.php` → `[1, 2]`
16. `tests/Ingest/Queries/MessageSearchPlanTest.php` → `[1]`
17. `tests/Ingest/Queries/MessageSearchQueryTest.php` → `[1, 2]`
18. `tests/Ingest/Queries/MessageSearchTokenBudgetTest.php` → `[1]`

### SPECIAL CASE — file 11, `UpdateIngestorContractTest.php`

This file ALREADY has a `setUp()` that does:
```php
DB::table('telegram_accounts')->insert([
    'id' => self::ACCOUNT,        // <-- WRONG KEY
    'label' => 'contract-'.self::ACCOUNT,
    'type' => 'user',
    'dc_id' => 2,
]);
```
It seeds the vault row's `id`, which satisfies NOTHING — the FK targets `user_id`. Change that seed to key on `user_id` instead of `id` (keep `label`/`type`/`dc_id`), and do NOT also add an `ingestTenantIds()` override for it — the explicit seed in `setUp()` already does the job and duplicating it would be two sources of truth. Make sure the label stays unique per account.

### SPECIAL CASE — file 18, `MessageSearchTokenBudgetTest.php`

Verify the ids by reading the file: its helper `ingest(int $accountId, ...)` is called with literal `1` in every test (lines ~89, 109, 110, 143, 180) and it also asserts on `where('account_id', 1)`. If you find any other literal tenant id, include it too.

### SPECIAL CASE — file 16, `MessageSearchPlanTest.php`

Its helper is `seedAccount(int $accountId, ...)` and is called once with `1` (line ~180). Return `[1]`. If the file also inserts under a second id, include it.

## HARD RULES — these do not bend

- **NEVER weaken, delete, or skip an assertion.** You are adding fixture setup only. If a test needs its assertion changed to pass, LEAVE IT and report it — do not edit the assertion.
- **NEVER `markTestSkipped`.** NEVER delete a test.
- **Do NOT edit `src/` at all.** If you find a genuine defect in `src/`, report it with file:line, do not fix it.
- **Do NOT edit** `tests/Ingest/Concerns/RunsMigrations.php`, `tests/Ingest/IngestTestCase.php`, `tests/Ingest/IngestFkEnforcementIsOnTest.php`, `tests/Ingest/EveryClassifiedEndpointIngestsTest.php`, any migration, `tests/MySql/**`, or any file not in your list.
- Zero regex in `src/` outside `src/Laravel/`, `src/Schema/`, `src/Bot/` (you are not editing src anyway).
- Never `git add`, `git commit`, `git stash`, or `git checkout`. Do not commit.
- Never read `.env`. Never print a session value or credential. Never set `TELEFRAME_MYSQL=1` and never touch MySQL. Never run `teleframe:backfill` / `migrate:fresh` / `teleframe:daemon` / `teleframe:regenerate`.
- Other agents are working in this SAME shared worktree. Touch ONLY your 18 files. Do not run `git checkout`/`stash`/`clean`.

## EVERY COMMAND CARRIES A REAL TIMEOUT

Use `timeout -k 5 <secs> <cmd>`. The suite is SLOW (~13s per test, migrations re-run per test) and the box is heavily loaded. `php -l` is the cheap check. For a real test run use `--filter` on ONE test method, e.g.:
```
timeout -k 5 400 vendor/bin/phpunit --do-not-cache-result --no-coverage --filter test_ingests_flat_message_into_domain_row tests/Ingest/UpdateIngestorTest.php
```
Exit 124 is a NAMED FAILURE you report — it is never a reason to give up. An external error (429, quota, dropped stream, timeout) is NOT a stop: retry the same command about every 10 seconds.

## VERIFY BEFORE YOU REPORT

For each of your 18 files run `php -l` (must be clean). Then run a REAL phpunit pass on a representative subset — at minimum these, with `--filter` to keep it bounded:
- `--filter test_ingests_flat_message_into_domain_row tests/Ingest/UpdateIngestorTest.php`
- `--filter test_for_account_scopes_by_account_id tests/Ingest/Queries/MessageQueryTest.php`
- `--filter test_delete_messages_removes_matching_rows tests/Ingest/SafeDeleteTest.php` — NOTE: `SafeDeleteTest` is NOT in your list; SKIP this one.
- `--filter test_a_value_fault_on_a_child_row_is_forwarded_and_not_dropped tests/Ingest/MirrorBusLedgerSurvivesRollbackTest.php`
- `--filter test_search_finds_matching_messages tests/Ingest/Queries/MessageSearchQueryTest.php`
Report the exact command and its exact output line (e.g. `OK (1 test, N assertions)`) for each. If a test still fails after your fixture fix, report it with its full failure message — do NOT weaken anything to make it pass.

## WHAT TO RETURN

1. A table: file → the ids you returned in `ingestTenantIds()` → `php -l` result.
2. The special cases (file 11 seed key change; files 16/18 id verification) with what you actually found.
3. The verification commands you ran and their EXACT output lines. Quote them; do not paraphrase.
4. Any test still red, with its full failure message.
5. `git status --short` limited to your 18 files.
Be honest — a red test you report is far better than a green one you obtained by weakening something.

I'll start by reading the harness files to confirm the exact signatures.

Signatures confirmed. Now let me survey all 18 files for the tenant ids they actually write under.

LSP errors at 91 are pre-existing noise in untouched code. Now verifying all 18 files.

All 18 clean (17 overrides + the file-11 seed key change). Now the real phpunit runs.

All four required verifications green. Let me verify the file-11 seed-key change and a couple more of my files.

The tenant is seeded (31), so this is a *different* FK on `tf_messages_service`. Let me identify it.

The failure is not a tenant issue — it's a *family* FK (`tf_messages_service → tf_messages`). Let me characterize it precisely.

A *family* FK is the cause, not the tenant. Let me attribute the errors per file.

Both red files share one root cause — a **family** FK, not the tenant. Let me finish the remaining verifications.

Exactly my 18 files, no stray probe file. Done.

## 1. Table

| # | File | `ingestTenantIds()` returns | `php -l` |
|---|---|---|---|
| 1 | `EntityAggregatorTest.php` | `[7, 8]` | No syntax errors |
| 2 | `IngestResponseTest.php` | `[7, 8]` | No syntax errors |
| 3 | `InjectableClockTest.php` | `[7]` | No syntax errors |
| 4 | `MessageChildSetParityTest.php` | `[7]` | No syntax errors |
| 5 | `MessagePeerHalfIsDerivedFromTheWireTest.php` | `[31]` | No syntax errors |
| 6 | `MirrorBusLedgerSurvivesRollbackTest.php` | `[42]` | No syntax errors |
| 7 | `NestedIngestTest.php` | **`[7, 8]`** (corrected, see below) | No syntax errors |
| 8 | `ServiceMessageHasNoTextColumnTest.php` | `[7]` | No syntax errors |
| 9 | `TeleclientTest.php` | `[7]` | No syntax errors |
| 10 | `TtlJanitorTest.php` | `[1]` | No syntax errors |
| 11 | `UpdateIngestorContractTest.php` | **no override** — seed key changed | No syntax errors |
| 12 | `UpdateIngestorDispatchTest.php` | `[7]` | No syntax errors |
| 13 | `UpdateIngestorTest.php` | `[7, 8]` | No syntax errors |
| 14 | `UpdateIngestorWritesEveryEnvelopeMemberTest.php` | `[42]` | No syntax errors |
| 15 | `Queries/MessageQueryTest.php` | `[1, 2]` | No syntax errors |
| 16 | `Queries/MessageSearchPlanTest.php` | `[1]` | No syntax errors |
| 17 | `Queries/MessageSearchQueryTest.php` | `[1, 2]` | No syntax errors |
| 18 | `Queries/MessageSearchTokenBudgetTest.php` | `[1]` | No syntax errors |

## 2. Special cases

**File 11 — seed key.** `'id' => self::ACCOUNT` → `'user_id' => self::ACCOUNT`. `label`/`type`/`dc_id` unchanged, so `label` stays `contract-42` and unique per account. No `ingestTenantIds()` added. While confirming, I found the DDL states the key directly, which I cited in the docblock: `src/Laravel/Migrations/2026_10_04_000700_add_tenant_foreign_keys_to_mirror_tables.php` defines `TENANT_KEY = 'user_id'` and `PARENT_UNIQUE = 'telegram_accounts_user_id_unique'`.

**File 18.** Verified: only tenant `1`. `ingest(1, …)` at lines 89, 109, 110, 143, 180; `search(1, …)` at 91, 93, 112, 136, 145, 182; bare `index(1, …)` at 208, 220; assertions `where('account_id', 1)` at 186 and context `account_id === 1` at 213. No other id appears.

**File 16.** Verified: `seedAccount(1, 0, 3000, 'needleword', 2999)` at line 180 is the only call that writes rows. `insertMessages()` is never called; the plan arms only run `EXPLAIN QUERY PLAN`. No second id.

**Correction to the brief — file 7.** The brief said `NestedIngestTest → [8]`; the file disagrees and the file is right. `ingestTree()` defaults to `ACCOUNT`, which is `HasNestedUpdateFixtures::FIXTURE_ACCOUNT = 7`, and the per-tenant arm then ingests three payloads under `OTHER_ACCOUNT = 8` and asserts each tenant kept its own row. Both ids are written, so I returned `[7, 8]` and documented the disagreement in the docblock.

## 3. Verification commands and exact output lines

```
$ timeout -k 5 500 vendor/bin/phpunit --do-not-cache-result --no-coverage --filter test_ingests_flat_message_into_domain_row tests/Ingest/UpdateIngestorTest.php
OK (1 test, 11 assertions)

$ timeout -k 5 500 vendor/bin/phpunit --do-not-cache-result --no-coverage --filter test_for_account_scopes_by_account_id tests/Ingest/Queries/MessageQueryTest.php
OK (1 test, 1 assertion)

$ timeout -k 5 500 vendor/bin/phpunit --do-not-cache-result --no-coverage --filter test_a_value_fault_on_a_child_row_is_forwarded_and_not_dropped tests/Ingest/MirrorBusLedgerSurvivesRollbackTest.php
OK (1 test, 7 assertions)

$ timeout -k 5 500 vendor/bin/phpunit --do-not-cache-result --no-coverage --filter test_search_finds_matching_messages tests/Ingest/Queries/MessageSearchQueryTest.php
OK (1 test, 1 assertion)
```

All four required runs green. I also ran whole files for the other 14:

```
$ ... tests/Ingest/MessageSearchPlanTest.php tests/Ingest/TtlJanitorTest.php
OK (9 tests, 24 assertions)

$ ... tests/Ingest/Queries/MessageSearchTokenBudgetTest.php tests/Ingest/EntityAggregatorTest.php tests/Ingest/TeleclientTest.php
OK (17 tests, 56 assertions)

$ ... tests/Ingest/InjectableClockTest.php tests/Ingest/UpdateIngestorDispatchTest.php tests/Ingest/UpdateIngestorWritesEveryEnvelopeMemberTest.php
OK (5 tests, 12 assertions)

$ ... tests/Ingest/NestedIngestTest.php tests/Ingest/IngestResponseTest.php
OK (11 tests, 63 assertions)

$ ... tests/Ingest/MessageChildSetParityTest.php
OK (2 tests, 8 assertions)

$ ... tests/Ingest/UpdateIngestorTest.php tests/Ingest/UpdateIngestorContractTest.php
OK (13 tests, 83 assertions)
```

## 4. Still red — 7 tests, one root cause, and it is NOT the tenant

`MessagePeerHalfIsDerivedFromTheWireTest` (3 errors) and `ServiceMessageHasNoTextColumnTest` (4 errors). Every failure is an insert into `tf_messages_service` refused by a **family** FK, and the tenant is correctly planted in both cases (31 and 7 respectively) — this is a second, distinct FK that the brief did not account for.

I probed the live schema rather than guessing:

```
FK: account_id,peer_type,peer_id,id -> tf_messages (account_id,peer_type,peer_id,id)
FK: account_id -> telegram_accounts (user_id)
```

Representative failure, `ServiceMessageHasNoTextColumnTest::test_a_service_message_ingests_and_reaches_its_catalog_children`:

```
Illuminate\Database\QueryException: SQLSTATE[23000]: Integrity constraint violation: 19 FOREIGN KEY constraint failed
(Connection: ingest, Database: :memory:, SQL: insert into "tf_messages_service"
("account_id", "peer_type", "peer_id", "id", "constructor", "date", "out", "mentioned",
"media_unread", "reactions_are_possible", "silent", "post", "legacy")
values (7, 3, 1737473577, 4243, messageService, 1726002400, 1, 0, 0, 0, 0, 0, 0))
```

and `MessagePeerHalfIsDerivedFromTheWireTest::test_a_service_message_derives_its_peer_halves_the_same_way@peerUser`:

```
SQL: insert into "tf_messages_service" (...) values (31, 1, 501558149, 77, messageService, 1726000000, 0, 0, 0, 0, 0, 0, 0)
```

**The defect is in `src/`, not in the fixtures, and I did not touch `src/`.** `UpdateIngestor::writeMessage()` routes `messageService` to `tf_messages_service` and writes only that table (`src/Teleframe/Ingest/UpdateIngestor.php:548-549`, `$table = self::MESSAGE_TABLES[$ctor] ?? 'tf_messages'`). It never writes the matching `tf_messages` row. But the shipped DDL constrains `tf_messages_service (account_id,peer_type,peer_id,id) → tf_messages (account_id,peer_type,peer_id,id)` — added by `src/Laravel/Migrations/2026_10_04_000800_add_tf_messages_family_foreign_keys.php:280` via `familyRelations()`, whose membership test is a name-prefix match, so `tf_messages_service` was swept into the family as a child of the root.

So the schema asserts every `messageService` row has a `tf_messages` parent, and the shipped writer never creates one. That contradiction was invisible while `PRAGMA foreign_keys = 0`. It is a real production-path bug: a `messageService` arriving on the bus would raise 1452/3734 and, because `ingest()` wraps the write in `DB::transaction` (`UpdateIngestor.php:435`), take the enclosing `tf_updates` fact row down with it — the exact failure mode `ServiceMessageHasNoTextColumnTest`'s own docblock says was the whole point of that file.

Two candidate fixes, for whoever owns `src/`: either the family FK is wrong and `tf_messages_service` should not be constrained to `tf_messages`, or `writeMessage()` must also write the `tf_messages` anchor row. I did not choose between them — it changes the DDL contract versus the writer contract, and that is a design call. Note the REFUSED list in `2026_10_04_000800` (line 185) shows this migration already declines exactly this class of derivation for a sibling table, with a comment calling the derivation "a DEFECT in `MirrorRelationPlan`'s leg derivation", which suggests the name-prefix family membership is over-collecting here.

## 5. `git status --short` (my 18 files)

```
 M tests/Ingest/EntityAggregatorTest.php
 M tests/Ingest/IngestResponseTest.php
 M tests/Ingest/InjectableClockTest.php
 M tests/Ingest/MessageChildSetParityTest.php
 M tests/Ingest/MessagePeerHalfIsDerivedFromTheWireTest.php
 M tests/Ingest/MirrorBusLedgerSurvivesRollbackTest.php
 M tests/Ingest/NestedIngestTest.php
 M tests/Ingest/Queries/MessageQueryTest.php
 M tests/Ingest/Queries/MessageSearchPlanTest.php
 M tests/Ingest/Queries/MessageSearchQueryTest.php
 M tests/Ingest/Queries/MessageSearchTokenBudgetTest.php
 M tests/Ingest/ServiceMessageHasNoTextColumnTest.php
 M tests/Ingest/TeleclientTest.php
 M tests/Ingest/TtlJanitorTest.php
 M tests/Ingest/UpdateIngestorContractTest.php
 M tests/Ingest/UpdateIngestorDispatchTest.php
 M tests/Ingest/UpdateIngestorTest.php
 M tests/Ingest/UpdateIngestorWritesEveryEnvelopeMemberTest.php
```

Nothing committed, nothing staged. One temporary `tests/Ingest/FkProbeTest.php` was created to read the live FK list and deleted immediately — it is absent from the status above. No assertion was weakened, deleted, or skipped, and no test was removed.
