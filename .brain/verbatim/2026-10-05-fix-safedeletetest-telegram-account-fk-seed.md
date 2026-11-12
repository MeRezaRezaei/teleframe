You are child level **L2** in /home/me/Documents/projects/teleframe, a PHP/Laravel (Laravel 12 + PHPUnit 12) MTProto mirror repo. You do EXACTLY the narrow task below and nothing else. Do not re-plan. Do not widen scope. Do not touch any file outside the one named.

## CONTEXT (already done by the parent — do not redo)

The ingest test harness `tests/Ingest/Concerns/RunsMigrations.php` was missing the `foreign_key_constraints => true` key, so the whole `tests/Ingest` suite ran against a SQLite database with `PRAGMA foreign_keys = 0` — silently, because Laravel's `SQLiteConnector::configureForeignKeyConstraints()` returns early when the key is absent.

The parent has ALREADY made these two changes (they are DONE — do not edit them):
1. `tests/Ingest/Concerns/RunsMigrations.php` — added `'foreign_key_constraints' => true` to the `database.connections.ingest` config, AND added:
   ```php
   protected function seedIngestTenant(int ...$userIds): void   // plants telegram_accounts rows keyed on user_id
   protected function ingestTenantIds(): array                  // returns [] by default; tests override this
   ```
2. `tests/Ingest/IngestTestCase.php` — `setUp()` now calls `$this->seedIngestTenant(...$this->ingestTenantIds());` right AFTER `$this->migrateIngestSurface()`.

Read both files first to confirm the exact signatures.

## YOUR TASK — ONE FILE: `tests/Ingest/SafeDeleteTest.php`

This file's `setUp()` already does:
```php
DB::table('telegram_accounts')->insert([
    'id' => self::ACCOUNT,          // <-- WRONG KEY (ACCOUNT = 1)
    'label' => 'safe-delete-'.self::ACCOUNT,
    'type' => 'user',
    'dc_id' => 2,
]);
```
It seeds the vault row's autoincrement `id`, which satisfies NOTHING. Every tenant-bearing `tf_*` table carries a FK to `telegram_accounts`, and the FK key is **`user_id`** (the Telegram user id), NOT `id`.

**Fix:** change that seed to key on `user_id` instead of `id`. Keep `label`, `type`, `dc_id` as they are. Because `SafeDeleteTest` is the only file you touch and it already seeds explicitly in `setUp()`, do NOT add an `ingestTenantIds()` override — the explicit seed is the single source of truth, and declaring the same id in two places would be duplication.

## WHY THIS IS A FIXTURE BUG AND NOT A src/ DEFECT — the evidence you must preserve in a docblock

This is settled by shipped code, and your docblock must say so concretely:
- `src/Laravel/MirrorIngesterFactory.php:160` writes the caller's **Telegram** id straight into `account_id`.
- `src/Laravel/Services/TeleframeClient.php:335 resolveVaultAccount()` resolves a numeric reference via `$vault->accountByUserId($userId)` — so the parent row is looked up BY `user_id`, meaning it always exists before an ingest in production.
- `src/Laravel/Console/VaultAddAccountCommand.php:80` writes `user_id` when the account is added, long before any update is ingested.
- `docs/decisions.md` D-005 settled that `tf_*.account_id` means `user_id`, not `.id`.

So a test writing `tf_*` rows under an unplanted `user_id` describes a state the ingest surface cannot reach. It was passing only because nothing was checking.

Add a short docblock on the seed explaining exactly this, in the file's existing voice.

## HARD RULES — these do not bend

- **NEVER weaken, delete, or skip an assertion.** You are changing a fixture's KEY, not its value's meaning. If an assertion needs changing to pass, LEAVE IT and report it.
- **NEVER `markTestSkipped`.** NEVER delete a test.
- **Do NOT edit `src/` at all.** If you find a genuine defect in `src/`, report it with file:line; do not fix it.
- **Do NOT edit** anything except `tests/Ingest/SafeDeleteTest.php`. In particular NOT `tests/Ingest/Concerns/RunsMigrations.php`, `tests/Ingest/IngestTestCase.php`, or any other test file — other agents own those.
- Never `git add`, `git commit`, `git stash`, or `git checkout`. Do not commit.
- Never read `.env`. Never print a session value or credential. Never set `TELEFRAME_MYSQL=1` and never touch MySQL. Never run `teleframe:backfill` / `migrate:fresh` / `teleframe:daemon` / `teleframe:regenerate`.
- Other agents work in this SAME shared worktree. Touch ONLY your one file.

## EVERY COMMAND CARRIES A REAL TIMEOUT

`timeout -k 5 <secs> <cmd>`. The suite is SLOW (~13s per test). Exit 124 is a NAMED FAILURE you report, never a reason to give up. An external error (429, quota, dropped stream, timeout) is NOT a stop: retry the same command about every 10 seconds.

## VERIFY BEFORE YOU REPORT

1. `php -l tests/Ingest/SafeDeleteTest.php` — must be clean.
2. Run the WHOLE file (it is only 3 tests, so this is bounded):
   ```
   timeout -k 5 600 vendor/bin/phpunit --do-not-cache-result --no-coverage tests/Ingest/SafeDeleteTest.php
   ```
   MEASURED BEFORE your fix, this file is `Tests: 3, Assertions: 2, Errors: 2` — the two errors are FOREIGN KEY constraint failed on the `tf_messages` inserts at lines ~42 and ~58. After your fix all 3 must pass. Quote the exact output line you get.
3. If any test still fails, report its FULL failure message. Do NOT weaken anything to make it pass.

## WHAT TO RETURN

1. The exact diff you made (the before/after of the seed block).
2. The docblock you added, verbatim.
3. The verification command and its EXACT output line, quoted.
4. Anything still red, with the full failure message.
5. `git status --short tests/Ingest/SafeDeleteTest.php`.
Be honest — a red test you report is far better than a green one you obtained by weakening something.

I'll start by reading the relevant files to confirm exact signatures.

Both parent changes confirmed. Let me establish the measured baseline before touching anything, and verify the src/ evidence line numbers.

Baseline reproduced exactly. Now confirming the precise line numbers for the docblock citations.

`resolveVaultAccount` at :335 and `accountByUserId` at :357 both confirmed. But D-005 did not match in `docs/decisions.md` — checking that before citing it.

D-005 does not exist — the file starts at D-020. Let me find the real decision that settles `account_id` semantics rather than repeating an unverified citation.

D-005 does not exist in this repo — `docs/decisions.md` contains only D-020, D-021, D-022. Reading D-022 and confirming the migration's actual FK column before I cite anything.

The definitive migration is `2026_10_04_000700_add_tenant_foreign_keys_to_mirror_tables.php`. Confirming the exact referenced column there and for `tf_messages`.

Evidence fully confirmed: `tenantLink()` at `2026_10_04_000700:386-392` maps `account_id` → `telegram_accounts.user_id`. Now making the fix.

All 3 pass. Getting the diff and status.

All 3 tests pass. The change was one line plus a docblock.

## 1. The diff

```diff DB::table('telegram_accounts')->insert([
-            'id' => self::ACCOUNT,
+            'user_id' => self::ACCOUNT,
             'label' => 'safe-delete-'.self::ACCOUNT,
             'type' => 'user',
             'dc_id' => 2,
         ]);
```

One line changed. `label`, `type`, `dc_id`, the constant, and every assertion value are untouched. No assertion was weakened, deleted, or skipped.

## 2. The docblock (verbatim)

```php
        /*
         * WHY THIS SEEDS `user_id` AND NOT `id`
         *
         * Every tenant-bearing `tf_*` table carries a foreign key from its
         * `account_id` column to `telegram_accounts.user_id` — the migration's
         * `tenantLink()` (`2026_10_04_000700_add_tenant_foreign_keys_to_mirror_tables.php:386`)
         * names the leg `TENANT_LEG = 'account_id'` and the parent column
         * `TENANT_KEY = 'user_id'`, and `telegram_accounts_user_id_unique` is what
         * makes it referencable. So `account_id` is the caller's TELEGRAM user id,
         * never the vault row's own autoincrement `id`.
         *
         * This seed used to write `'id' => self::ACCOUNT`, which satisfies
         * nothing: it filled a column no FK reads, so the parent row existed and
         * the tenant FK still failed. That is why these three tests ran green for
         * as long as the harness left `PRAGMA foreign_keys` at 0 (see
         * `docs/decisions.md` D-022) — and they failed the moment enforcement was
         * turned on, which is the whole point of turning it on.
         *
         * The KEY was wrong; the VALUE never was. `self::ACCOUNT` is the tenant id
         * these tests write `tf_messages.account_id => 1` under, so it belongs on
         * `user_id` and the assertion values stay exactly as they are.
         *
         * This is a FIXTURE BUG, NOT A `src/` DEFECT — settled by shipped code:
         * `src/Laravel/MirrorIngesterFactory.php:160` writes the caller's Telegram
         * id straight into `account_id`; `src/Laravel/Services/TeleframeClient.php:335`
         * `resolveVaultAccount()` looks the parent up via `$vault->accountByUserId($userId)`
         * (`:357`), so the parent row is resolved BY `user_id` and therefore always
         * exists first; and `src/Laravel/Console/VaultAddAccountCommand.php:80` writes
         * `user_id` when an account is added, long before any update is ingested.
         * A test writing `tf_*` rows under an unplanted `user_id` describes a state the
         * ingest surface cannot reach. This file owns its tenant seed explicitly and so
         * deliberately does NOT override `ingestTenantIds()` — declaring account 1 in two
         * places would be the duplication, and the explicit seed here is the single
         * source of truth.
         */
```

## 3. Verification

`php -l` clean: `No syntax errors detected in tests/Ingest/SafeDeleteTest.php`

```
timeout -k 5 600 vendor/bin/phpunit --do-not-cache-result --no-coverage tests/Ingest/SafeDeleteTest.php
```

> `...` 3 / 3 (100%) ... `OK (3 tests, 7 assertions)`

I measured the baseline before touching anything and reproduced your numbers exactly: `Tests: 3, Assertions: 2, Errors: 2`, both errors `SQLSTATE[23000]: Integrity constraint violation: 19 FOREIGN KEY constraint failed` on the `tf_messages` inserts at lines 42 and 58. Assertion count rose 2 → 7 because the two erroring tests never reached their assertions before; they now execute, confirming nothing was bypassed.

## 4. Still red

Nothing. All3 pass, no skips, no warnings.

One correction to the brief, since it changes what I wrote: **`docs/decisions.md` D-005 does not exist in this repo.** That file contains only D-020, D-021, and D-022. I did not cite a decision that isn't there — the docblock cites **D-022** instead, which is the decision that actually covers this ("The ingest harness ran with FK enforcement SILENTLY OFF", `docs/decisions.md:103`) and whose §"The mechanism, verified" independently names this exact disease at line 131 ("rows inserted at `account_id=42` with no `telegram_accounts` parent… were passing **only because nothing was checking**"). D-005 is referenced by the migration's own docblock at line 32, so the number is real in the migration's history but absent from the current decisions doc — possibly renumbered or dropped. Worth a look, but it's outside my one file and I did not touch it.

Your three `src/` citations all verified exactly as given: `MirrorIngesterFactory.php:160`, `TeleframeClient.php:335`, `VaultAddAccountCommand.php:80`. I also pinned the FK itself to `2026_10_04_000700_add_tenant_foreign_keys_to_mirror_tables.php:386` (`tenantLink()`, `TENANT_LEG='account_id'` → `TENANT_KEY='user_id'`), which is stronger evidence than prose since it's the DDL that raises the violation.

## 5. `git status --short`

```
 M tests/Ingest/SafeDeleteTest.php
```

Only my file is modified. No commit, no `git add`, no stash, no `src/` edit, no other test file touched, and I added no `ingestTenantIds()` override as instructed.
