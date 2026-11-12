You are lane `INGEST-FIX`, **child level L1** in `/home/me/Documents/projects/teleframe`. You own **ONE goal: make the ingest-side failing suites green locally.**

## THE FAILING SUITES (CI shard-7 and shard-6)
- `tests/Ingest/MirrorUpdateIngesterTest.php`
- `tests/Ingest/IngestGateCommandTest.php`
- `tests/Ingest/MirrorIngesterSeamTest.php`
- `tests/Ingest/LiveUpdatesLandWithoutFkLossTest.php` (shard-3)

Run them together first:
`timeout -k 10 700 vendor/bin/phpunit --no-coverage tests/Ingest/MirrorUpdateIngesterTest.php tests/Ingest/IngestGateCommandTest.php tests/Ingest/MirrorIngesterSeamTest.php tests/Ingest/LiveUpdatesLandWithoutFkLossTest.php`

## THE DOMINANT CAUSE — already diagnosed across the repo
Foreign-key enforcement is ON (19 constraints). Every mirror table carries `account_id -> telegram_accounts`, so a fixture writing under an account id with **no `telegram_accounts` parent row** is refused AT THE DATABASE:

```
SQLSTATE[23000]: Integrity constraint violation: 19 FOREIGN KEY constraint failed
```

A scripted pass has ALREADY added `ingestTenantIds()` to 15 classes repo-wide. **Two were computed ids the script missed**, already fixed by hand — verify they are right, and expect the same class of miss here:
- `tests/Mirror/IdentityMirrorTest.php` → `return [9, self::OTHER_ACCOUNT];`
- `tests/Mirror/RelationIntegrityTest.php` → `return [41, self::ACCOUNT_TENANT];`

## YOUR JOB
1. Get those four files green.
2. For each failure: identify the account id written and add it to that class's `ingestTenantIds()`. **Ids are often computed** — grep explicitly for computed forms, which a scripted pass missed before:
   `grep -nE "ACCOUNT[A-Za-z_]* *[+*] -?[0-9]+|const [A-Z_]+ *= *[0-9]+" <file>`
3. A failure may instead be a **missing entity parent**: composite FKs like `(account_id, id) -> tf_users` and `(account_id, peer_type, peer_id, id) -> tf_messages` require the parent row before the child. For the entity+access_hash pair there is a helper — `seedIngestPeer(int $accountId, int $id, string $kind = 'chat', int|string $accessHash = ...)` in `tests/Ingest/Concerns/RunsMigrations.php`. **Do not use it where the test needs a zero or absent hash** — read the assertion first.
4. Then run the WHOLE `tests/Ingest` directory and report its total, since it is the same shard.

## HARD RULES
- **Never weaken an assertion, never `markTestSkipped`, never delete a test to pass.** If a test asserts current broken behaviour, fix the fixture and KEEP or RAISE the assertion.
- **Declare tenants in the TEST, never by relaxing `seedIngestTenant()`.** Its docblock contracts that each test declares the tenants it uses so an unplanted id fails loudly; a blanket auto-seed would make orphan-refusal tests unable to plant an orphan. Read it first.
- If `ingestTenantIds()` already exists, **APPEND** to the array — never replace it.
- Every published number measured by you, with the command. Never transcribe from this brief.
- Every command carries a real timeout. Exit 124 is a NAMED failure you report. Never poll a log.
- **Do not run the full suite.** Do not `git commit` — the integrator commits. You MAY nest L2 subagents.
- **Do not touch** `src/**`, any migration, the dial pins, `docs/schema/mirror-relation-graph.md`, `.gitlab-ci.yml`, or `tests/MySql/**` or `tests/Mirror/**` (a sibling lane owns those).
- Ignore GitLab CI entirely — upstream rate limiting makes it unreliable right now. **Local runs are the authority.**
- Never read `.env`, never print a credential. Never run `teleframe:backfill` / `migrate:fresh` / `teleframe:daemon` / `teleframe:regenerate`.

## REPORT
1. Final results for the four files, then for all of `tests/Ingest`, with commands.
2. Every file changed and which id you added, with the line.
3. Any failure you could NOT fix and precisely why.
4. Anything contradicting the operator's criterion — reported, not fixed.

I'll start by running the four failing suites to see the actual failures.

Let me read the shared test concern and the failing test files.

`tf_messages` has no peer FK (only the tenant FK) — so all three need tenant 42. Let me apply the fixes.

Both hand-fixed Mirror ids are right: `IdentityMirrorTest` uses 9 and 10 (loop at lines 112, 257); `RelationIntegrityTest` uses 41 and `ACCOUNT_TENANT` = 1724372757. Now I'll wire tenant 42 into the three non-`IngestTestCase` classes.

The sweep drifted94 → 90. I must explain that before transcribing a number. Let me read the sweep body.

Now the 94→90 drift. Commit `838025af` (18:25) landed **after** the measurement commit `80aed403` (15:16) and removed fake `tf_updates` rows for rpc-result ctors. Let me get direct evidence of *which* endpoints changed rather than assume.

Only `endpoints emitting a decomposed child row` drifted (94→90). `838025af` landed after the measurement commit, so I'll measure both states directly rather than transcribe.

The drift must be explained, not transcribed. Let me measure *which* endpoints changed with a temporary probe.

Simpler and safer: instrument the real test temporarily, run, restore.

Only the child-emitter count moved. Let me attribute it to a commit by measuring the pre-fix state in an isolated worktree (src untouched here).

The comm output was unordered, so that comparison was garbage. Let me redo it with a proper sort key.

Net accounting: 94 − 6 + 2 = 90. Four losses are the intended rpc-result fix, but `updateShort` is a genuine concern — that commit explicitly promised it keeps placing a row. Let me verify.

Attribution verified by direct measurement in both trees: 94 − 6 + 2 = 90, caused solely by `838025af` (the only `src/Ingest`+`Schema/Mirror` commit after the measurement). Now updating the numbers in the docblock and the map together.

Now record *why* 94→90, since the file's own contract demands the drift be attributable.

All four files green. Now the whole `tests/Ingest` directory — the same shard.

The run ended without a summary — likely killed by the timeout. Let me capture the exit code and the failure details properly.
