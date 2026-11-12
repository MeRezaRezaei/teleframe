L2 read-only lane in /home/me/Documents/projects/teleframe. ROLE: SEQUENCING INTEGRATOR. Seven option-briefs already exist. Your job is NOT to find bugs or price new options — it is to read the existing briefs and work out WHAT MUST SHIP TOGETHER, IN WHAT ORDER, AND WHY. The cross-lane interaction is the part nobody has done and it is where plans fail.

READ THESE (they are in the repo, already committed):
- `.brain/missions/2026-10-12-defect-hunt-options-8-lanes.md` — the ranked synthesis (read this FIRST)
- `.brain/evidence/2026-10-12-options-briefs/store.md`
- `.brain/evidence/2026-10-12-options-briefs/transaction.md`
- `.brain/evidence/2026-10-12-options-briefs/security.md`
- `.brain/evidence/2026-10-12-options-briefs/schema.md`
- `.brain/evidence/2026-10-12-options-briefs/eloquent.md`
- `.brain/evidence/2026-10-12-options-briefs/ci.md`
- `.brain/evidence/2026-10-12-options-briefs/index.md` and `index-full.md`

ABSOLUTE RULES: NEVER edit/create/stage/commit/revert/stash/checkout. NEVER run migrations or `php artisan teleframe:*`. NEVER write to a DB, never trigger a pipeline. READ-ONLY. Only read. Bound every command `timeout -k 5 <secs> <cmd>`; exit 124 is a named failure. Do NOT run the test suite.

DELIVERABLE — FOUR THINGS:

1. THE CRITICAL PATH. A dependency graph over the fixes named in those briefs. Identify: (a) which fixes are strictly independent and can ship in the same change set or in parallel branches; (b) which MUST ship together and why — the briefs already name several of these explicitly, for example: the store lane says the Store arity fix MUST NOT be over-applied to `TelegramVault.php:833/866`; the schema lane says `2026_10_10_000100`'s down() fix MUST land WITH the `000700` count-pin fix "in this order, because TenantAccountForeignKeyTest's arithmetic breaks either way round"; the store lane says prune `--force` and the backup lock refresh are ONE change because "a lost lock is only survivable once prune is gated"; the CI lane says `composer.lock` must land BEFORE the PHP matrix because a floating `phpstan ^1.10 || ^2.0` under a matrix turns "8.3 red, 8.4 green" into a coin; the schema lane says the migration `down()` predicate fix is only safe IF the catalog is reconciled at the same time. **FIND THE ONES NOBODY NAMED** — especially any interaction between the seven clusters, and anything where one cluster's fix changes another cluster's blast radius.

2. THE ORDERING THAT SURVIVES BEING WRONG. Some fixes are cheap and reversible; others are schema migrations or coordinated deploys. Propose a sequence in PHASES, where each phase is: internally atomic, independently revertible, and safe to stop after. For each phase state what it buys, what it risks if the NEXT phase never happens, and the rollback story. Then state which phase is the point of no return and why.

3. THE ONE-PHASE CHEAP FLOOR. From all seven briefs, extract the set of changes that are (a) small, (b) land independently, (c) require no migration and no coordinated deploy, and (d) each fix at least one HIGH-or-worse finding or one currently-red gate. Give the exact list with file:line, the finding each fixes, and the count. This is the "if we only do one thing" answer.

4. THE TRAPS IN SEQUENCING. Things that look independent but are not, and things that look safe but are not. At minimum, verify and report on these specific ones the briefs raised:
   - The CI lane's claim that CI is currently RED on all six workflows (`dubious ownership`), which means every change lands on a red pipeline and there is no green baseline. Is fixing that genuinely the first move, or could it mask a later regression?
   - The store lane's warning that fixing the arity bug makes the read path reachable for the first time, which UNBLOCKS a previously-invisible crash (`fetchChunkPlain` picking `$entries[0]` by newest rather than exact name match). So the arity fix is not just a fix — it reveals a second bug. What is the right order?
   - The schema lane's warning that fixing the migration `down()` predicate makes three more `tf_updates_*` tables come back to life on every rollback, which will surface Eloquent relations that have never executed against a live table.
   - The transaction lane's warning that moving `UpdateStored` after commit CONVERTS a lost-write bug into a duplicate-side-effect bug (rows committed AND the bus entry redelivered), and it must be paired with swallow-and-dead-letter.
   - Any fix that changes a PUBLIC CONTRACT (semver-major): the security lane says removing anonymous Passport login breaks a published config table; the schema lane says widening `VaultInterface` for prune retention breaks every implementor.

RETURN: the four deliverables, tightly written. Be decisive. Where two briefs disagree, SAY SO and adjudicate with evidence rather than splitting the difference. Where you could not verify a claim, mark it UNVERIFIED.

I'll start by reading the mission synthesis, then the briefs.

Found a major stale-claim already. Fanning out three read-only verification lanes while I continue on the schema lane myself.

Now collecting the three verification lanes.

The repo moved under me — two new commits. Checking what changed.

All verification complete. Here are the four deliverables.

---

# SEQUENCING INTEGRATOR — teleframe defect-hunt options

**Basis:** 11 briefs at `.brain/evidence/2026-10-12-options-briefs/` (7 named + 4 that landed mid-lane at `7414f03a`), the ranked synthesis, and independent read-only verification against `main`. **Repo moved twice under me** — `59134cc9` and `7414f03a` landed during this lane. Everything below is verified at `7414f03a` unless marked.

## ⚠️ FOUR CORRECTIONS BEFORE ANYTHING ELSE

| Brief claim | Reality at HEAD | Evidence |
|---|---|---|
| **CI lane:** "CI is RED right now on ALL SIX workflows (`dubious ownership`)… the first change is not optional, 0 CI min" | **REFUTED.** `safe.directory` is already at **all 9 sites** (commit `65790b01`, an ancestor of HEAD). CI is **partially green**: `security` ✅ `db-tracks` ✅ `host-install` ✅ `fidelity-audit` ✅. The whole ⛔ banner in the synthesis is **retracted by its own commit**. | `grep -rn safe.directory .github/workflows/` → 9 hits, each immediately before its `git rev-list --count`; `gh run list` → 4 success |
| **CI lane:** "there is no current green baseline" | **Materially true but for a different reason.** Two red jobs, two *unrelated* causes: `regen-gates` red on the `--ship` step (fixed by `59134cc9`); `verify (php 8.3/8.4)` red on **PHPStan 1000+ errors**, because no lock is committed and `^1.10 \|\| ^2.0` resolved **phpstan 2.3.1 + laravel v13.35.0**; shards red on **GitHub artifact-quota exhaustion**, not on tests (shard-6: `Tests: 240, Assertions: 9421` then `Failed to CreateArtifact`). | `gh api .../logs` — `Locking phpstan/phpstan (2.3.1)`, `[ERROR] Found 1000+ errors`; last green run `36072063207` locked `v13.33.0`/`2.2.15`; local lock is `v13.31.0`/`2.2.14` |
| **Schema lane:** "the down() predicate fix is only safe IF the catalog is reconciled at the same time" | **REFUTED as a blocker.** The nine columns are in `mirror-shape.json` (GENERATED, `bin/generate-mirror-shape.php:378`), but `mirror-catalog.json` is hand-maintained and contains **none** of them. Catalog and shipped migration are **already in agreement** — there is nothing to reconcile. | `grep` mirror-catalog → 0 hits for all nine; `mirror-shape.json:9177-9188, 13229-13246, 15412-15429, 17189-17194` |
| **Schema lane:** "M5 MUST land WITH the000700 count-pin fix (H4) — the test's arithmetic breaks either way round" | **REFUTED.** `TenantAccountForeignKeyTest:332-333` computes `$expected = 264 − $retired(8)`, where `$retired` is a regex scan for `Schema::drop…` of `tf_*` — **table DROPS, not foreign keys**; `tenantTables()` filters on an `account_id` **column** (`:210`), not an FK. M5 adds an FK to tables that already declare `account_id`. **M5 and H4 are independent** and may land in either order, or separately. | `tests/Schema/Mirror/TenantAccountForeignKeyTest.php:256-291, 332-333, 210` |

---

# 1 · THE CRITICAL PATH

## 1.1 Nodes and edges

```
 ┌──────────────────────────────────────────────┐
                    │ P0  MAKE THE SIGNAL READABLE (gate, not code) │
                    │  ├─ F3 baseline `git diff $BASE_SHA HEAD`    │  ← safe.directory
                    │  ├─ rollup `tests − skipped` + allowlist      │    already present
                    │  ├─ artifact-quota / retention (NON-CODE)     │
                    │  └─ phpstan 2.x floor — PIN, not chase │
                    └───────────────┬──────────────────────────────┘
                                    │ every phase below is measured against this
        ┌───────────────┬───────────┼───────────┬───────────────┐
        ▼               ▼           ▼           ▼               ▼
   ┌────────┐    ┌──────────┐ ┌────────┐ ┌──────────┐   ┌──────────┐
   │ ARITY  │───▶│ C2       │ │ Q3 a+c │ │ REDIS    │   │ TRANS- │
   │ store  │    │ select │ │ route  │ │ Q2 slot+ │ │ TIMEOUT  │
   │ :964   │    │ exact │ │ try/   │ │ argv     │   │ phpcent  │
   └───┬────┘    │ name     │ │ catch  │ │ +double  │   └────┬─────┘
       │         └────┬─────┘ └───┬────┘ └────┬─────┘        │
       │ (same │            │           │              │
       │  function,   │            │           │              │
       │  6 lines)    │            │           │              │
       ▼ │            ▼           ▼              ▼
   ┌────────┐         │        ┌─────────┐ ┌─────────┐  ┌──────────────┐
   │ M16 │    ┌────▼────┐   │ Q1      │ │ Q4      │  │ A'/B  emit │
   │exact │    │ M5      │   │ mono seq│ │ stable  │  │ AFTER commit │
   │entry   │    │+H4      │   │ +MIGRAT.│ │consumer │ └──────┬───────┘
   │(defer) │    │INDEP.   │   │ +COORD │ │ (later)│         │
   └────────┘    └─────────┘   └────┬────┘ └─────────┘         │
 │ PONR                      │
                                    ▼                           ▼
                             ╔═══════════════════════════════════════╗
                             ║ must land with: idempotence graft + ║
                             ║ dead-letter swallow, else EVERY ║
                             ║ post-commit redelivery mints a NEW row ║
                             ╚═══════════════════════════════════════╝
```

## 1.2 Strictly independent — same change set or parallel branches

| # | Change | Why independent |
|---|---|---|
| I1 | **Store arity** `TelegramStoreChannel.php:964` + its arity test | Verified: P1 declares1 required arg, both real callers (`StoreService.php:1518`, `TelegramTier.php:273`) pass zero. P1 body reads `$scope`/`$message` only; `$fetchName` appears nowhere in it. |
| I2 | **`PinsDeclaredForeignKeyLegs.php:413`** — two parens | Verified by execution: `??` binds tighter than `===`, so the predicate never compares. **192 mirror models** use the buggy copy vs 2 that use the correct one. Different subsystem from everything else. |
| I3 | **`getKeyType()` on `TfMirrorModel`** + the cast-vs-keyType gate test | One method on the base class. Derives from the model's own `$casts`; survives regeneration by construction. Pairs with its gate test, nothing else. |
| I4 | **`TgController.php:237`** — carry `peer_type`/`peer_id` through `topIds`, key by composite | Verified: `$topIds` is a flat `list<int>`; `:198` indexes by `top_message` alone. Fixes a wrong-preview bug the repo's own measurement proves exists (136 dialogs hold `id=1`). Makes the query seek on the **existing PK** — no migration. |
| I5 | **`UpdateIngestor.php:922-924`** — atomic peer nulling | Removes the one-leg index gap *and* a latent cross-dialog over-delete. Same file as Q1's `writeUpdate` (`:830`) — **different methods, but see collision note4.7.** |
| I6 | **`HttpCentrifugoBridge.php:16-19`** — phpcent timeouts | Verified: `grep timeout src/Teleframe/Realtime/` → **exit 1, zero hits**. 4 lines, breaks0 tests, touches no other cluster's file. |
| I7 | **`IngestConsumer.php:433-503`** — move the routed branch inside the try + per-entry containment | One file, ~15 lines, every intermediate state is an improvement. |
| I8 | **`security.yml:393`** — baseline `git diff` | Verified still bare `git diff --quiet -- .credential-guard-baseline`; `safe.directory` now present so no exit-128 hazard. Self-contained. |
| I9 | **`bin/rollup-shard-reports.php:242`** — `tests − skipped` | Verified: `skipped` is used at `:202` (print) and nowhere in a verdict; 4 exit sites, none reads it. One expression. |
| I10 | **Docs A1 + A2** (from `docs.md`) | Verified: `grep --passphrase=` outside the doc files returns **zero** production hits; `docs/backup.md:199` already carries the correct text. Pure prose. |

## 1.3 MUST ship together — with the reason adjudicated

| Group | Members | The binding reason |
|---|---|---|
| **G1** | `pendingTotal()` slot fix (`IngestConsumer.php:593-604`) + the `'COUNT'` literal removal (`LaravelRedisAdapter.php:116-124`) + **`tests/Support/ArrayRedis.php:283-296` rewrite** | Verified: the double emits `['name'=>'total','pending'=>N]` — a shape **no driver produces**. Slot fix alone → *"a live xautoclaim that throws every cycle."* Argv fix alone → **unobservable**, the gate returns early. The double is the *reason* both were invisible. Order inside the change: **double first**, watch the three pinning tests go red, then the two fixes. |
| **G2** | Ingest Q3(a) + Q3(c) | (a) supplies accounting/cap/dead-letter/termination; (c) supplies containment for `matchIn()`/`xadd`/the DL write, which (a) cannot see. (a) alone leaves those as batch-killers; (c) alone converts a loud loop into a **silent redelivery loop with an ever-growing PEL.** Verified `IngestConsumer.php:450-464` sits outside any try, and `UpdateDispatcher.php:174` rethrows. |
| **G3** | Store prune `--dry-run/--force` (`BackupCommand.php:265`) + backup lock refresh (`BackupRunner.php:58/298/326`) | **The store lane's rule is correct and I endorse it**, but the direction matters: verified `Pruner` **already calls `acquireSetLock()` and skips when held** — so the lock exists and prune respects it. What is missing is (i) *prune destroying whole generations silently* and (ii) *the4 h TTL expiring mid-run* (`LOCK_TTL_SECONDS = 14400`, no `EXPIRE` anywhere in `src/Teleframe/Backup/`). B1 gates the operator, B2 keeps the lock honest. |
| **G4** | Restore hash verification (`Restorer.php:57-63`) **+ the pre-flight sweep** | Verified structurally sound: `Chunker` emits `sha256` per block, so the loop already holds plaintext and expected digest in one pair. But it is **gated, not blocked**: the lane's own honest verdict is that it *"converts an UNVERIFIED blast radius into a number."* Ships **with** the `verifyWithKey --sample=all` run, not before. |
| **G5** | `getKeyType()` override **+ the cast-vs-keyType gate test** | Lane's rule, confirmed: the override alone is unpinned; the gate alone is *"a test describing an unfixed bug."* |
| **G6** | Store arity `:964` + **M16 exact-name entry** — *adjacent, not blocking* | See4.2. Same function, 6 lines apart. Cheap to do together. |

## 1.4 🆕 The interactions NOBODY named

**4.1 · Q1 (mono-seq) × after-commit redelivery — the one that will bite.**
Q1's recommendation (b) trades replay-idempotence for collision-freedom and grafts idempotence back via a `payload_hash` UNIQUE check. **But Q1 must not land after the transaction change**, because after A'/B a post-commit listener throw **redelivers an already-committed entry** — and under Q1 every redelivery mints a *fresh monotonic seq* and passes the payload-hash check as a genuinely new row. **Lost-write becomes silent row duplication instead.** The correct order is **A'/B → Q1-with-idempotence**, never the reverse. The brief never considers the transaction lane at all.

**4.2 · Arity fixes M16's cost by ~90%, so the sequencing constraint is softer than stated.**
The store lane insists *A1 before C2, "C2 first is a fix to dead code."* True. But I read `fetchChunkPlain` end-to-end (`StoreService.php:1498-1541`) and **`$entries[0]` cannot silently return wrong bytes**: the non-sealed branch verifies `sha256($wire) === $chunk['sha256']` at `:1521`, and the sealed branch verifies `wire_sha256` at `:1533` **and** the plaintext hash at `:1538`. And `findMessagesByName($docName, 1)` passes **limit 1**, while `chunkDocName()` returns a full 64-hex digest. **Adjudication: M16 is a wrong-document-read + `RuntimeException`, never wrong bytes.** That makes M16 *cheap and independent*, not a blocker. Ship A1 alone; M16 rides the next commit. It is NOT a "second crash" in the integrity sense.

**4.3 · The `--ship` gate was already fixed by `59134cc9` — and it fixed it the *opposite* way the schema lane wanted.**
The schema lane recommended deleting `--ship` **and both CI steps**. `59134cc9` instead kept the gate and rewrote it to assert a **stronger** invariant (shipped count == committed count of `GENERATED`-banner files), explicitly reasoning *"zero is the contract, not a failure."* **These are in direct conflict and the commit won.** Sequencing consequence: **the schema lane's Phase-3 item (3) is dead; do not re-open it.** The `--ship` deletion is now a code-hygiene item, not a red-gate fix, and it must be re-adjudicated against the operator's stated contract before anyone removes the two CI steps.

**4.4 · PHPStan 2.x is the *real* red gate, and the CI lane's own analysis points at it without naming it.**
The CI lane ranks `composer.lock` #4 for "floating tree, constant cache key, `phpstan ^1.10 \|\| ^2.0` major float." I ran the analyser locally against the committed lock: **1000+ errors, exit 1** — the same wall CI hits. This is *not* a CI-config problem; it is a **code-vs-phpstan-2 incompatibility**. Pinning the lock alone **freezes a red pipeline**. Adjudication: **pin first, or pin to phpstan 1.x deliberately** — `composer.lock` without a green resolver is a *worse* state than floating, because it makes red deterministic and hard to blame on a network blip.

**4.5 · Artifact quota is an infrastructure red that will mask every test-based fix in this plan.**
Shard-6's suite was **green** (`Tests: 240, Assertions: 9421`) and the job still failed on `Failed to CreateArtifact: Artifact storage quota has been hit`. **Six of eight shards failed this way.** Any fix whose proof is "the suite is green" currently has no CI witness. Sequencing consequence: **the cheap floor must be verifiable by `composer verify` locally** (it is — `composer.json:93` includes `@test`, verified), and CI greenness cannot be a phase exit criterion until retention is fixed. **This is a non-code dependency on the operator, not an engineering task.**

**4.6 · `mirror-shape.json` is GENERATED — so the untracked migration in the tree is a latent regen-gate trip-wire.**
`src/Schema/schema/mirror-shape.json` is written by `bin/generate-mirror-shape.php:378` and self-stamps `"_generated"`. The working tree holds an **untracked** migration (`2026_10_08_000200_widen_bytes_columns_to_unbounded_text.php`) that changes column *types* on three tables. It touches **no** tenant FK (`grep -c dropColumn\|dropForeign` → 0), so it will not move `EXPECTED_TENANT_TABLES`. But it **will** move the measured shape. Any lane that regenerates before that migration is committed and its shape regenerated produces a different committed tree. **Sequence: that migration must land (or be removed) before any regeneration work.**

**4.7 · Q1 and I5 are the same file, 100 lines apart — and Q1 also needs a migration.**
`UpdateIngestor.php:922-924` (peer nulling, I5) and `:830-835` (the `(account_id,0,0)` collision, Q1) are **different methods**, so they are logically independent — but they are **one file**, and Q1 additionally requires a new column + unique index, i.e. **the only migration in the entire floor-plus set that also demands a coordinated deploy.** Parallel-branch discipline: I5 and Q1 must not be two agents in the same branch.

**4.8 · The transaction lane's "swallow-and-dead-letter" is 1 line, not a mechanism.**
Verified `UpdateDispatcher.php:152-175`: the DL seam at `:171` **already fires, then `:174` rethrows**, and the comment at `:167-169` says *"Still rethrows — the seam is a tag, not a swallow."* **The dead-letter half already exists.** The missing half is **only the swallow** at the post-commit call site. That collapses G4/the transaction mitigation from "a new mechanism" to "do not rethrow here," and it means the duplicate-side-effect window in 4.1 has a **one-line** mitigation — which strengthens rather than weakens the case for doing it in the same change.

**4.9 · `/ops` is consumed by a live Blade view — which raises the security lane's UNVERIFIED #3 to CONFIRMED.**
`src/Laravel/resources/views/dashboard.blade.php:246` calls `api('ops')`. The security brief lists *"whether a shipped Blade view consumes /ops"* as unverified and gates scope-vs-gate on it. **It does.** Adjudication: the operator-role gate is the right first move anyway (20 lines, no Redis key migration), but the dead-letter scoping is now a **live-render change**, not a dormant read-model change.

**4.10 · Config-key coverage is a HARD count pin — it widens the Passport change set.**
`tests/Config/DeclaredKeyCoverageTest.php:157` is `assertCount(168, …)` with a bidirectional diff. Any new `teleframe.*` key breaks it. Confirms the security lane's "coordinated deploy" and adds a test that must move in the same commit.

**4.11 · `predis` is `require-dev` only — so on a production `--no-dev` install the phpredis branch is the only one that runs.**
Verified by the redis-adapter lane. Consequence for ordering: **any argv fix validated only against predis's `setArguments()` proves nothing about production.** The phpredis branch must be fixed and tested in the same change, and the "add a `redis:7` service" CI item becomes materially more important than the CI lane's "catches0/3 today" framing suggests.

**4.12 · Two clusters price the same file.** The index lane's `MirrorFactWriter` DDL-cache item **is** the eloquent lane's F4 (the index brief says so explicitly). One fix, two briefs. Do not double-spend a lane.

---

# 2 · THE ORDERING THAT SURVIVES BEING WRONG

## PHASE 0 — Make the signal readable *(gates, not fixes)*
**Members:** F3 baseline `$BASE_SHA` diff · rollup `tests − skipped` + named-owner allowlist · `--fail-on-skipped` scoped · artifact-retention ask *(operator, non-code)* · **phpstan resolver decision** · `--ship` gate — already done, skip.

- **Buys:** the ability to tell a real regression from noise. Today a green shard can mean "artifact lost."
- **Risk if the next phase never happens:** none to production. This phase ships **zero runtime behaviour change**.
- **Rollback:** pure revert; no data, no schema, no deploy.
- **⚠️ Do NOT start here with `safe.directory`** — it is already present at all 9 sites.

## PHASE 1 — The cheap floor *(everything reversible, in parallel)*
**Members:** I1 arity · I2 two parens · I3+I5 getKeyType+gate · I4 `keyBy` collision · I5 atomic peer nulling · I6 phpcent timeouts · I7 Q3(a)+(c) · I10 docs A1/A2 · plus G1 (Redis slot+argv+double) as its own change.

- **Buys:** 4 HIGH-or-worse findings closed, two of them crash loops (Q3), one total object-read outage (arity), one wrong-data-render (keyBy).
- **Risk if Phase 2 never happens:** G1 leaves crash-reclaim still dead on a *fixed* adapter — worse, because the double will no longer be masking it. **Acceptable: the code is no worse than today, and the truth is now visible.**
- **Rollback:** per-change revert; **I1 has one named trap** — do not over-apply to `TelegramVault.php:833/866`, which breaks `FakeVaultApi::entryOf` (verified: that body reads `$name`). **I7 changes behaviour** — the routed path now shares the strike counter and cap; say so in the changelog.
- **Gate:** `composer verify` locally (`composer.json:85-96` includes `@test` — verified). Do not use CI as the exit criterion (4.5).

## PHASE 2 — Transaction boundary *(the sequencing-critical phase)*
**Members:** I6 → **A' `ShouldDispatchAfterCommit` on the event** *(one file, one interface — prefer over per-listener; three files, drift risk)* → **B move `emit()` out of the closure** → **swallow-and-dead-letter** (4.8: the DL tag already fires; add the missing swallow).

- **Buys:** closes the measured divergence — a listener observed `transactionLevel()==1` and `rowsVisible=1`, the row rolled back, **the publish did not**. B has in-repo precedent: `UpdateIngestor.php:443-446` is already exactly this shape, and the *same lane* proved the bus path disagrees with the live path.
- **Risk if Phase 3 never happens:** the duplicate-side-effect window. **This is why the swallow ships in Phase 2, not Phase 3.**
- **Rollback:** revertible in principle, but **each cycle in the window mints rows.** Rollback is not free once deployed.
- **⚠️ Trap:** rewrite `MirrorUpdateIngesterTest.php:191` in the same change — `emitted` stops being a meaningful return.
- **Before it:** fix G1. Crash-reclaim must be live before post-commit redelivery becomes a routine event.

## PHASE 3 — Migration truth *(needs a plan for the un-runnable direction)*
**Members:** the three **rollback tests** first *(nothing in this repo can catch any rollback defect — verified `grep "migrate:rollback" tests/` → exit 1)* → C2 predicate, direction-parameterised with a throwing `match` → **M5 and H4 as two separate changes** *(4.4/§0 refutes the coupling)* → `2026_09_14_000000` down→one-way → `299999` gets the `000700` pattern.

- **Buys:** nine columns become droppable; three tables stop being restored without a tenant FK; the parent key stops being destroyable.
- **Risk:** **this is the phase that can destroy data on a live install.** C2's fixed `down()` starts dropping columns where it previously no-opped.
- **Rollback:** reverting the migration file **does not restore dropped columns.** Rollback of the *code* is trivial; rollback of the *effect* is impossible.
- **⚠️ Trap:** `2026_09_14_299999`'s `down()` — the brief's premise is **inverted**. It is 1 array form (`:125`) and 3 string forms; the *array* form is the SQLite-safe one. Copy `:125` and `000700:409-420`, not the string form.

## PHASE 4 — Storage, keys, and contracts *(coordinated; last)*
**Members:** G3 prune-gate + lock refresh · G4 restore-hash **after** the pre-flight sweep · D1 cache/durable namespacing *(after G3)* · `VaultInterface` retention — **8 implementors, 3 in `src/` across two packages, 5 in `tests/` incl. one anonymous class** · Passport hasher *(gated on re-deriving the element hash)* · prune-retention.

- **Buys:** backup-set integrity and the one semver-major pair.
- **Risk:** every one of these is a **partial-apply break**, not a rollback.
- **Rollback:** effectively none mid-deploy. **This phase must not be parallelised across the interface.**

## 🔒 POINT OF NO RETURN: **Phase 3, step 1 — the first committed `down()` fix.**

Not Phase 2, and not Phase 4. Here is why, precisely:

- **Phase 2 is reversible in substance.** Reverting after-commit restores a lost-write bug. Bad, but bounded and recoverable.
- **Phase 4's semver-major breaks are loud** — every implementor fails to compile. Recoverable by pinning the previous release.
- **Phase 3 is neither.** A fixed `down()` runs on `migrate:rollback`, in a direction **this repository has never exercised in any test** (verified: zero `migrate:rollback` hits; the three existing `->down()` calls are on *other* migrations). The moment it lands, `down()` **starts dropping columns it has never dropped.** On an install where those columns exist, that is unrecoverable by any means short of a backup — and the whole reason the bug was survivable is that it was a *guaranteed silent no-op*.
- **The compounding factor:** the exclusive-creator question is **a property of the tree, not the code** — and `mirror-shape.json` is **generated**, so a future regeneration can add the columns to a create migration, at which point the *fixed* `down()` drops **another migration's** column. Verified by hand: the same class of drift already happened at `2026_09_24_000101`.
- **Therefore: the point of no return is not the fix. It is the fix plus the three rollback tests plus the exclusive-creator assertion, landing together.** Ship the tests in the same commit as the first predicate fix, or do not ship the predicate fix at all.

---

# 3 · THE ONE-PHASE CHEAP FLOOR

**Criteria applied:** small · lands independently · **no migration, no coordinated deploy** · fixes ≥1 HIGH-or-worse finding or a currently-red gate.

| # | File:line | Fix | Finding | Sev |
|---|---|---|---|---|
| 1 | `src/Teleframe/Store/TelegramStoreChannel.php:964` | drop `string $fetchName` | Object read 100% broken; `ArgumentCountError` escapes every `catch(RuntimeException)` | **CRIT** |
| 2 | `src/Teleframe/Bus/IngestConsumer.php:593-604` + `LaravelRedisAdapter.php:116-124` + `tests/Support/ArrayRedis.php:283-296` | G1, together | `pendingTotal()` reads the wrong XPENDING slot → `xautoclaim()` never runs; malformed argv | **CRIT** |
| 3 | `src/Teleframe/Bus/IngestConsumer.php:433-503` | G3(a)+(c) | routed branch outside the try → hot crash-restart loop, unbounded PEL, duplicate forwarding | **HIGH** |
| 4 | `src/Teleframe/Mirror/Models/PinsDeclaredForeignKeyLegs.php:413` | two parens | `??`/`===` precedence; tenant-FK leg misidentified on **192** models | **HIGH** |
| 5 | `src/Teleframe/Realtime/HttpCentrifugoBridge.php:16-19` | phpcent timeouts | a **hang is not a `Throwable`** → not even a strike; one unreachable Centrifugo stalls the whole consumer | **HIGH** |
| 6 | `src/Teleframe/Mirror/Models/TfMirrorModel.php` + gate test | G5, together | `keyType='int'` on varchar(255) PKs across38 models; first `->with()`/`->find()` silently wrong | **HIGH** |
| 7 | `src/Laravel/Http/Controllers/Dashboard/TgController.php:237` + `:189-198` | key by composite | `keyBy('id')` collapses dialogs sharing `id`; **136 dialogs hold `id=1`** → two dialogs render each other's text | **HIGH** |
| 8 | `src/Teleframe/Ingest/UpdateIngestor.php:922-924` | atomic peer nulling | half-resolved peer ⇒ unindexed query **and** cross-dialog over-delete | **HIGH** |
| 9 | `src/Teleframe/Store/StoreService.php:1766-1776` (`messageIdsFor`) | local exact-name filter | `delete()` over-deletes via server-side substring match; **zero extra I/O** | **HIGH** |
| 10 | `src/Teleframe/Mirror/Models/TfUpdate.php:71,76,81` + 3 classes | delete dead relations/classes | dead code on a dropped table; **structurally invisible** to every gate | MED (brief-corrected) |
| 11 | `.github/workflows/security.yml:393` | `git diff "$BASE_SHA" HEAD` | baseline self-check **cannot detect the edit it exists to prevent** | **HIGH** |
| 12 | `bin/rollup-shard-reports.php:242` | `tests − skipped` + allowlist | rollup certifies **16 skipped tests as ran** | **HIGH** |

**Count: 12 changes.** All are code-and-test only. **None** requires a migration, a coordinated deploy, a config key, or an interface change.

**Three conditions, non-negotiable:**
1. **#1 is scoped to `:964` alone.** Do not touch `TelegramVault.php:833/866` — verified those two read `$name` in a real way and dropping it breaks `FakeVaultApi::entryOf`.
2. **#2 and #6 ship as pairs** with their double/gate. Alone they are worse than nothing.
3. **#12 ships with the named-owner allowlist**, never alone — the CI lane's own reasoning: *"a permanently red pipeline teaches people to ignore red."*

**Not in the floor, and why:** the restore-hash check (gated on a sweep needing operator credentials) · prune/lock (coupled pair) · `2026_09_14_000000` (needs the rollback tests first) · Passport (needs the hash re-derived) · `--ship` deletion (already superseded by `59134cc9`).

---

# 4 · THE TRAPS

### 4.1 Is fixing the red CI first move — **or a mask?** → **It is a mask, and worse: the premise is false.**
The CI lane's banner does not survive contact with HEAD. `safe.directory` landed in `65790b01`, an **ancestor** of HEAD. CI is **four-of-six green today**. Planning "Phase 0: restore the baseline" would **spend a phase re-fixing a fixed bug** while the real reds — PHPStan 2.x, artifact quota — sit untouched. **The mask is worse than the illness it warns about:** a team that "restores the baseline" concludes CI is trustworthy and then reads six red shards as a code problem.

**But the brief's deeper instinct is right, inverted:** yes, a red pipeline masks regressions — and it is masking *right now*. The proof is not hypothetical: **shard-6 ran 240 tests, 9421 assertions, all green, and the job failed on `Failed to CreateArtifact`.** Six of eight shards are in exactly that state. **Adjudication: the first move is not a code change at all — it is artifact retention, and it is the operator's, not an agent's.** An agent cannot fix it. Escalate it.

### 4.2 Arity fix reveals a second bug — **verified, but reclassified.** → **A1 alone; M16 is independent.**
Verified: both `ArgumentCountError` sites throw (`:1518`, `:273`), and `verify()`'s `catch (RuntimeException)` provably cannot contain it. But I read `fetchChunkPlain` to its end: the non-sealed branch verifies `sha256($wire)` at `:1521`, the sealed branch verifies `wire_sha256` at `:1533` **and** plaintext at `:1538`. **M16's worst case is a `RuntimeException`, never wrong bytes** — and `chunkDocName()` is a 64-hex digest with `limit1`. **The store lane's "A1 before C2" is correct as ordering but wrong as urgency.** Ship A1 alone; M16 is a 6-line follow-up in the same function. Do **not** hold the arity fix hostage to it — that would be the actual mistake.

### 4.3 Migration `down()` fix resurrects three tables — **verified, and the severity is lower than the warning.**
Confirmed: `2026_10_10_000100` restores `tf_updates_channel/chat/user` **without** the tenant FK (`:359-371`), while its sibling `2026_10_08_000100:367-385` restores **both** legs. Once M5 lands, `TfUpdate.php:71,76,81` relations execute against a live table for the first time. **Adjudication: sequence the Eloquent dead-code deletion (floor #10) *first*, not after.** Delete dead code → then the tables come back with nothing pointing at them. The other order means shipping relations that have never run. The lane's phrasing ("M5 after the Eloquent sweep") agrees; I am making it floor item #10 rather than a Phase-3 dependency, because it is cheap, independent, and strictly reduces what Phase 3 can surface.

### 4.4 Post-commit converts lost-write into duplicate-side-effect — **verified, and the mitigation is 1 line.**
Verified in `vendor/laravel/framework v13.31.0`: `ShouldDispatchAfterCommit` exists, works for a manually-dispatched event (`Dispatcher.php:526-545` resolves the listener *before* the `instanceof`), and with **no open transaction dispatches immediately rather than dropping**. Registration order at HEAD is `989/995/1003` (handler first) — identical in the working tree. **The dead-letter tag already fires at `UpdateDispatcher.php:171`; only the rethrow at `:174` is the problem.** So the pairing is: **do not rethrow on the post-commit path** — one line, existing seam. **And pair it with A'/B, or the window is open on day one.**

### 4.5 Public-contract breaks — **verified, magnitudes corrected.**
- **Passport anonymous removal:** the only option that breaks a documented contract — `docs/usage/passport.md:277` and `docs/telegram-passport.md:157-175` publish it in a user-facing config table. Verified: both flags default **false** (config `:27`/`:183` and engine `:394`/`:418`), and **no `bot_id != 0` check exists at the gate** — so a host with an RSA key and no bot serves a live endpoint. **Adjudication: the 5-line `bot_id != 0` gate is the cheap floor here, not the hasher.** It keeps the route anonymous, breaks no contract, and closes the "useless but running" configuration. The hasher stays gated on re-deriving the byte layout.
- **`VaultInterface` widening:** **8 implementors — 3 in `src/` (`S3DurableVault`, `TelegramVault`, `InMemoryVault`) across two packages, 5 test fakes including one anonymous class.** The brief said "6+"; the real number is 8 and the anonymous class is the one that breaks a mechanical sweep.
- **Bonus, from the docs brief:** removing README §4's "routes are yours to write" claim is **not documentation hygiene** — it removes a **per-IP 10/min rate limit and the session binding** from a signed-credential endpoint. That is a security finding filed in a docs brief, and it is cheap. **Take it in the floor.**

---

## UNVERIFIED (flagged, not asserted)
- The **minimum green (laravel, phpstan) pair.** The last known-good resolution was `v13.33.0` + `2.2.15`; the current `v13.31.0` local lock and `v13.35.0` in CI are **both red at 1000+ errors**. Whether the break is the framework minor or the analyser minor is **not established**. Pinning is safe either way; the *direction* needs one bisect.
- **artifact-quota retention** — a repository/billing setting, outside code.
- The **untracked migration** `2026_10_08_000200_widen_bytes_columns…` and the working-tree edits (`composer.json` ext-intl, `MessageSearchIndexer` +119 lines, `ReindexSearchCommand`) are **another lane's in-flight work**. I verified they touch no tenant FK, so `EXPECTED_TENANT_TABLES = 264` is unaffected — but they must land or be cleared before any regeneration (4.6).
- The **7th Ingest/Bus brief** cited by the synthesis as "still being written" **has landed** (`ingest-bus.md`), plus three more. The synthesis's "Known limits" section is stale.
- The `2026_09_14_200031` MySQL 67-char FK ambiguity — **still UNVERIFIED**, correctly deferred; do not guess.
- **No test suite, no migration, no DB, no pipeline was run by me or my lanes.** One bounded local PHPStan analysis was executed (read-only, result cache to `/tmp`, exit 1) because the phpstan red gate was load-bearing for Phase 0.
