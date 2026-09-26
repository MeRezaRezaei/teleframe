# Subagent report `ses_fbd27b816ffej6W2JneIG6ef8w`

- agent: `general`
- model: `{"id":"opencode-zen/hy3-free","providerID":"opencode-omniroute","variant":"high"}`
- parent session: `ses_fc059c33fffenPEs7TajdF7vxa`
- title: Final backup branch review (@general subagent)
- started: 2026-08-27T10:51:05Z
- messages: 13
- tokens in/out/reasoning: 87729/2918/7611

---

I have enough to write the review. Summary of verification:
- Running the **committed** tip (`d2f3440`) fails `BackupServiceTest::testBackupMarksCompleted` (asserts 2 parts for a 2500-byte file; impl yields 1). Fix exists only as an uncommitted working-tree edit.
- Full suite passes on the working tree (34 tests, 1 env-skipped pgsql variant).
- `MtProtoGateway` still imports `Settings`/`AppInfo`/`Postgres` and never uses them.
- Verifier never alerts on jobs stuck in `uploading` (spec §6.4 / §4).
- Daemon wiring (`$store`,`$dsn`) is in scope — OK.

---

# Whole-Branch Review — Telegram Backup Sink

## (a) Verdict: **Changes needed** (block merge)

The branch as **committed at `d2f3440` does not pass its own test suite**. A passing version exists only as an *uncommitted* working-tree edit. Merge must not proceed until that fix is committed and the suite is green on the tip.

(Note: the review diff in `.superpowers/sdd/...` is **stale** — it still shows `assertSame(2, …)` in `BackupServiceTest`, contradicting the on-disk fixed file. I reviewed the actual working tree / ran phpunit, not just the diff.)

## (b) Findings

**CRITICAL**
- `tests/Backup/BackupServiceTest.php:27,31-32` (committed state) — `testBackupMarksCompleted` asserts `part_count == 2` and `count(message_ids) == 2`, but a 2500-byte file under the 1.5 GB default chunk (`BackupService::splitPlan`) produces **1** part. Confirmed failing at the tip (`Failed asserting that 1 is identical to 2`). The corrected assertion (1 part) is an **uncommitted** change in the working tree. Must be committed (or the merge reverts to red).

**IMPORTANT**
- `src/Backup/MtProtoGateway.php:5-7` — task-1 ledger deferred-minor "drop unused `Settings`/`AppInfo`/`Postgres` imports" is **NOT resolved**. They are imported but never referenced in the body (the logic lives in `BackupApiFactory`). Dead/YAGNI code the review was asked to confirm resolved. Remove the three `use` lines.
- `src/Backup/BackupVerifier.php` (`tick()`) — **Spec gap**: spec §6 step 4 and §4 require the verifier to *"also alert on jobs stuck in `uploading`"*. `tick()` only evaluates channel-message staleness; it never inspects `backup_jobs.status`. No alert fires for a job wedged in `uploading`. Implement a check (e.g. `status='uploading' AND run_at < now()-timeout → alert`) or downgrade the spec.
- `src/Backup/BackupService.php:458,647` — `sendDocument` returning `0` (MtProtoGateway: `(int)($msg->getId() ?? 0)`) is treated as a confirmed part; a zero id would be silently recorded as success. Acceptable only because real `sendDocument` throws on failure — but worth a guard/comment, since "completed only after all parts confirmed" (spec §3/§6) is weakened if a 0 slips through. Low-priority.

**CORRECTNESS — verified OK**
- `insertBackupJob` id return: pgsql uses `lastval()`, sqlite `last_insert_rowid()` (`RelationalStore.php:403`) — correct for BIGSERIAL/AUTOINCREMENT, on a shared PDO session. The `max(id)` fallback only triggers on exception.
- Peer mapping `-(1000000000000 + $channelId)` (`MtProtoGateway.php:587`) — correct min/maxed-input-peer encoding for channels.
- BotFather token regex (`MtProtoGateway.php:615`) matches `123456:ABC-DEF…`; reasonable. (Real BotFather flow is inherently racy, but that's an integration concern, not a code bug.)
- Dialect migrations (0002 pgsql/sqlite) mirror each other; `SchemaTest` updated and idempotent. `upsertBackupBucket` uses `name` as conflict key; `provision()` guards re-creation → "protected, never re-created" holds. Naming `madeline-gather-<rand>` / `…_bot` satisfied.
- Daemon wiring: `$store`/`$dsn` in scope (`bin/madeline-daemon:131-133`); `BackupVerifier::getLoop()` accessor exists and is used correctly.

**TEST HYGIENE**
- `tests/Backup/CliParseTest.php` doesn't actually invoke the CLI binary — it re-tests store upsert + `splitPlan` (the plan itself flagged the CLI test as "intentionally light"). Acceptable for v1 but the name is misleading; consider a process-spawn smoke test later.
- `BackupServiceTest` (fixed) + `BackupE2ETest` now genuinely exercise provision→upload→healthy→stale-alert end-to-end (E2E uses `assertCount((int)$job['part_count'], …)`, so it's robust to chunk count). Meaningful.

## (c) Triage of ledger deferred-minors

**Must fix before merge**
- `MtProtoGateway` unused `Settings`/`AppInfo`/`Postgres` imports (Task-1 minor) — not resolved; remove.

**Can defer (post-merge OK)**
- `deleteBackupBucket` not wrapped in a transaction — only a durability nicety; manual delete-ordering already avoids FK violation (no `ON DELETE CASCADE`). Low risk.
- `FakeTelegramGateway::$lastAlertPeer` untyped (`private $lastAlertPeer`) — cosmetic type-hygiene; add `int|string|null`.
- Psalm `@psalm-suppress` noise in `MtProtoGateway` (dynamic DSL) — only matters when real network calls land; add then.
- CLI `verify` hardcoding 900s — fine for v1.
- Stuck-`uploading` alert (raised above as Important) — recommend fixing pre-merge, but if scope is cut, document the deviation from spec §6.4.

**Recommendation:** commit the `BackupServiceTest` fix, drop the three dead imports, and add the stuck-`uploading` alert (or formally amend the spec) before merging.
