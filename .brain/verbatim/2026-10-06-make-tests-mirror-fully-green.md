You are lane `MIRROR-FIX`, **child level L1** in `/home/me/Documents/projects/teleframe`. You own **ONE goal: make `tests/Mirror` fully green locally.**

## THE DEFECT — already diagnosed, already half-fixed
Foreign-key enforcement is ON (19 constraints). Every mirror table carries `account_id -> telegram_accounts`. Any fixture writing under an account id with **no `telegram_accounts` parent row** is refused AT THE DATABASE:

```
SQLSTATE[23000]: Integrity constraint violation: 19 FOREIGN KEY constraint failed
SQL: insert into "tf_users" ("account_id","id","constructor") values (9, 501558149, user)
```

15 fixture classes across `tests/` had this. A scripted pass already added `ingestTenantIds()` to most. **Two classes were just fixed by hand and are UNVERIFIED — verify them first:**
- `tests/Mirror/IdentityMirrorTest.php` → `return [9, self::OTHER_ACCOUNT];`
- `tests/Mirror/RelationIntegrityTest.php` → `return [41, self::ACCOUNT_TENANT];`

## YOUR JOB
1. **Run `tests/Mirror` and get it green.** Command:
   `timeout -k 10 700 vendor/bin/phpunit --no-coverage tests/Mirror`
2. For each remaining failure, find the account id it writes under and add it to that class's `ingestTenantIds()`. Ids are often computed (`self::ACCOUNT + 1`, `self::ACCOUNT * 10`) — a previous scripted pass MISSED those two, so **grep for computed forms explicitly**: `grep -nE "ACCOUNT[A-Za-z_]* *[+*] -?[0-9]+|const [A-Z_]+ *= *[0-9]+" <file>`.
3. If a failure is NOT a missing tenant, it may be a **missing entity parent** — a composite FK like `(account_id, id) -> tf_users` or `(account_id, peer_type, peer_id, id) -> tf_messages` means the PARENT row must be planted before the child. There is a helper for the entity+access_hash case: `seedIngestPeer(int $accountId, int $id, string $kind = 'chat', int|string $accessHash = ...)` in `tests/Ingest/Concerns/RunsMigrations.php`. **Do not use it where the test needs a zero/absent hash** — read the assertion first.
4. Report the final numbers.

## HARD RULES
- **Never weaken an assertion, never `markTestSkipped`, never delete a test to pass.** If a test asserts the current broken behaviour, fix the fixture and KEEP or RAISE the assertion.
- **Declare tenants in the TEST, never by relaxing `seedIngestTenant()`** — that helper contracts that each test declares its tenants so an unplanted id fails loudly, and a blanket auto-seed would make the orphan-refusal tests unable to plant an orphan. Its docblock says this at length; read it.
- `ingestTenantIds()` is already declared in some classes — APPEND to the existing array, do not replace it.
- Every published number measured by you, with the command. Never transcribe from this brief.
- Every command carries a real timeout. Exit 124 is a NAMED failure you report. Never poll a log.
- **Do NOT run the full suite.** Do not `git commit` — the integrator commits. You MAY nest L2 subagents.
- **Do not touch** `src/**`, any migration, the dial pins, `docs/schema/mirror-relation-graph.md`, `.gitlab-ci.yml`, or `tests/MySql/**`.
- Ignore GitLab CI entirely — upstream rate limiting makes it unreliable right now. **Local test runs are the authority.**
- Never read `.env`, never print a credential. Never run `teleframe:backfill` / `migrate:fresh` / `teleframe:daemon` / `teleframe:regenerate`.
- Host is under pressure; keep scratch in `/tmp`, clean up.

## REPORT
1. Final `tests/Mirror` result with the command.
2. Every file you changed and which id you added, with the line.
3. Any failure you could NOT fix and precisely why.
4. Anything that contradicts the operator's criterion — reported, not fixed.

I'll start by verifying the two hand-fixed classes, then run the suite.

Now let me measure the actual FKs rather than guess. I'll use a temporary probe.

Now applying fixes. First `RelationIntegrityTest`:

Now the missing `tf_messages_reply_markup` parent in the cascade test:

Now `UpdatesMirrorTest` — the missing tenant `8` and the missing `tf_channels` parent:

Now re-run `tests/Mirror` (probe file removed first):

Now the `tf_messages` grandparent and the discrimination bite:

The decoy is cascade-deleted with its tenant — which proves the decoy arm is geometrically impossible. Let me restructure honestly:

`tests/Mirror` is green. Verifying exit code and scope:

## Report — lane `MIRROR-FIX`

### 1. Final result

```
timeout -k 10 900 vendor/bin/phpunit --no-coverage tests/Mirror
OK (92 tests, 4534 assertions)   EXIT=0
```

Was `Tests: 92, Assertions: 4471, Errors: 5, Failures: 1` at the start. Nothing was skipped, weakened, or deleted.

### 2. Files changed

**`tests/Mirror/UpdatesMirrorTest.php`**
- `ingestTenantIds()` → `return [self::ACCOUNT, 8];` — **added `8`**. `test_rows_are_tenant_scoped_by_composite_key` loops `foreach ([self::ACCOUNT, 8] …)`: a **bare literal**, which is why the scripted pass missed it. Its own `updateOrInsert(['id' => $account], …)` cannot plant the tenant — the tenant key is `telegram_accounts.USER_ID`, that upsert names `id`.
- Added a `tf_channels (7, 999)` parent before the participant fixture — `tf_channel_participants` carries `(account_id, channel_id) -> tf_channels(account_id, id)` RESTRICT. Deliberately **not** `seedIngestPeer()`: no access_hash fact is asserted here.

**`tests/Mirror/RelationIntegrityTest.php`**
- `ingestTenantIds()` → `return [self::ACCOUNT];` — the hand fix `[41, self::ACCOUNT_TENANT]` was **wrong**: `seedIngestTenant` plants `user_id`, and `user_id` is UNIQUE, so `insertAccount()` then died on `UNIQUE constraint failed: telegram_accounts.user_id`. `ACCOUNT_TENANT` is planted by `insertAccount()` itself, with `id ≠ user_id` preserved.
- Planted `tf_messages (41, …, 91)` and `tf_messages_reply_markup (41, …, 91)` before the keyboard
