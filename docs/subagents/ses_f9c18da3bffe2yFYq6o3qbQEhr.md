# Subagent report `ses_f9c18da3bffe2yFYq6o3qbQEhr`

- agent: `general`
- model: `{"id":"zai/glm-5.3","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f9c739df0ffelu6jJxgnXEJELG`
- title: Final whole-branch review SP1 (@general subagent)
- started: 2026-09-02T20:54:48Z
- messages: 14
- tokens in/out/reasoning: 34211/22318/0

---

Verdict

**Mergeable as-is** — the branch composes into exactly the intended end state, with zero application-code changes and a falsifiable, isolated test suite. All findings below are polish or forward-looking; none block merge.

Findings

Note first: the suite contains **6 test methods** (+ `setUp` + 2 private helpers), not 7 — the ledger's gate line "6/6 storage" matches the code; the task framing's "7" appears to be a miscount. No defect.

#### Critical (Must Fix before merge)
None.

#### Important (Should Fix)
None.

#### Minor (Defer — with target)

1. **Index-name case mismatch** — `database/migrations/2026_09_02_000400_drop_redundant_duplicate_indexes.php:10` drops `` `idx_RefNum` `` but the consolidated creator names it `idx_refnum` (`2024_01_01_000000_create_initial_pubg_schema.php:150`). Why it still works: MySQL index identifiers are case-insensitive for `DROP INDEX` and the `information_schema.statistics` comparison runs under a `_ci` collation — both the migration and the test pass. Fix: align the constant's spelling in SP2 so a future case-sensitive port or manual SQL copy-paste can't diverge. Target: **SP2**.
2. **Hardcoded stage DB name in the suite** — `tests/Feature/SchemaStorageFoundationTest.php:18` pins `admin_pubg_stage2a`. Correct for this stage's red line, but the suite silently depends on a machine-local DB. Fix: read the DB name from a test env var when the isolation regime changes. Target: **SP2**.
3. **logs id type assertion is looser than intended** — `tests/Feature/SchemaStorageFoundationTest.php:122`: `assertStringContainsString('int', ...)` would also pass for `bigint`, so an accidental widening of `gateway_transactions_logs.id` would go undetected. Fix: `assertStringStartsWith('int', ...)` (ledger already promises this). Target: **SP2**.
4. **users.id test doesn't assert NOT NULL / AUTO_INCREMENT** — `tests/Feature/SchemaStorageFoundationTest.php:163` checks type+unsigned only; a regression dropping auto_increment would slip through. Fix: also assert `EXTRA` contains `auto_increment` and `IS_NULLABLE = 'NO'`. Target: **SP2**.
5. **Ledder's buys redundancy note is stale** — progress.md line 44 claims "`buys.KEY numberical` is left-prefix of `idx_user_row`", but no standalone `numberical` index exists in either the consolidated migration or the snapshot end state (buys carries `idx_user_row(numberical,row_sell)` + `row_sell(row_sell)`, and `row_sell` is *not* a left-prefix, so it isn't redundant either). Only the `clashes.keyconvart` half of that note is real. Fix: correct the ledger before SP2 index work so nobody "drops" a nonexistent index. Target: **SP2** (ledger edit).
6. **Live-run locking** — `000100:21` (`ALTER TABLE ... ENGINE=InnoDB` ×19) and `000200` (`CONVERT TO ...` ×~52) are table-locking COPY ALTERs. At live sizes (users 122k rows, buys 28k) each is seconds, but the eventual live deployment should be a maintenance-window runbook item, not a `migrate` in traffic. Target: **SP3 runbook** (deployment procedure is explicitly out of this stage's scope).

Deferred-minor triage

| Ledger minor (progress.md) | Ruling |
|---|---|
| L28 `freshBuildConsolidatedOnly` leaves consolidated-only DB state | Defer — actually neutralized: every other test opens with its own `freshMigrate()`; no interference exists. Close in SP2 cleanup. |
| L29 conversion migration lacks `Schema::hasTable()` guard | Defer to SP2 — only relevant when the chain first runs against live; pair with a live-deployment hardening pass. |
| L30 Task 1 RED unprovable pre-Task-0 | Never — process note only, no artifact to fix. |
| L32 collation loop: views / unescaped table names | Defer to SP2 — views are already excluded by `table_collation IS NOT NULL` (views report NULL); escaping is trusted-source. Harden when new tables arrive. |
| L33 stale "PASS (2 tests)" text | Never — historical report text. |
| L35 `assertStringContainsString('int')` also matches bigint | Fix in SP2 (finding 3 above). |
| L36 MODIFY without restating attributes drops future COMMENTs | Defer to SP2/SP3 — no COMMENTs exist today; restate attributes the moment one is added. |
| L38 redundant-name test is schema-wide (no table_name filter) | Defer to SP2 — acceptable strictness now; add the filter if a same-named index ever appears elsewhere. |
| L39 `DROP INDEX` unguarded | Defer to SP2 with L29 — names verified against the live dump; `migrate:fresh` flow can't hit a missing index. |
| L41 down() INT narrowing is destructive above INT range | Defer to SP3 — rollback-only hazard; document in the runbook rather than complicating down(). |
| L42 users.id test missing NOT NULL/AUTO_INCREMENT asserts | Fix in SP2 (finding 4 above). |
| L44 buys.numberical / clashes.keyconvart leftover prefixes | Half-stale (finding 5): drop `clashes.keyconvart` (real prefix of `idx_key_id`) in SP2's index pass; the buys half is void. |
| L45 DB password hardcoded in plan/report command lines | Fix ASAP outside the repo — verified the password exists **only in untracked `.superpowers/` files** (git grep of tracked files shows nothing but `env()` placeholders); rotate the credential anyway since it sat on disk. Not merge-blocking. |

Strengths

- **Provably surgical consolidated-migration edit**: the stat arithmetic (2906−2574−167−145 = 20 insertions, 2 deletions = 19 engine pins + one brace pair) plus the hunk-by-hunk read confirm nothing but engine pins and Pint brace normalization touched Phase 1's fidelity artifact.
- **Coherent chain with no ordering hazards**: filenames sort correctly after `2024_01_01_000000`; each migration consumes exactly the prior state (19 pinned MyISAM → converted; mixed collations → unified; PK-less gateway tables → keyed; dup indexes → dropped after survivors verified; `users.id` → widened with zero FK dependents — the schema's only 4 FKs are `wc_*`→`wc_team`/`wc_match`). Verified end state: 103/103 InnoDB, 103/103 `utf8mb4_unicode_ci`, PRIMARY KEY on every table, `users.id bigint unsigned`, all six dropped index names absent, all six `unique_ref_num_uc` survivors present.
- **Live-safe operations only**: `ENGINE=` conversion and same-charset `CONVERT TO` (no index-length or column-type blowups), single-statement `MODIFY ... ADD PRIMARY KEY` against NOT NULL, duplicate-audited columns, purely additive index, and drop-only index removals — nothing that loses data when this eventually runs against the real DB.
- **Documentation you can trust**: `docs/database/stage2a_normalized_schema.sql` is a structure-only dump that matches the migration end state exactly (it predates the fixture import — no `AUTO_INCREMENT=` values, no data), making it a true diffable baseline for SP2.
