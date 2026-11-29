# 2026-10-16 — docs/ audit of today's doc-affecting changes

**Scope.** `docs/` only. `bin/check-claim-drift.php` is owned by another lane and was
never edited. Nothing committed. Nothing under `src/` touched. No full suite run.

## 0. What was audited

`timeout -k 5 60 git diff --stat docs/` named **7** documents changed today (the brief
anticipated 2):

```
docs/backup.md              | 152 +++++++++++++++-----
docs/decisions.md           |  49 ++++++
docs/usage/README.md        |   2 +-
docs/usage/app-framework.md | 150 ++++++++++++++++++++++++--
docs/usage/integration.md   |  71 ++++++++++++-----
docs/usage/live.md          |  55 ++++++++++++--
docs/usage/store-backup.md  |  51 ++++++++++-
```

`docs/schema/fidelity-audit.md` was **not** modified today (read only) — confirmed by
`git diff --stat docs/`, which does not list it.

## 1. Claims CONFIRMED true (the named traps did not fire)

- **`teleframe.store.backup.schedule.package_schedule.enabled` is the exact path.**
  `src/Laravel/StoreBackupServiceProvider.php:100` merges `config/store-backup.php` at
  `teleframe.store.backup`; the key is read at `:795` and `:376`. `store-backup.md` and
  `D-046` both name it correctly. **No `teleframe.backup.…` dead prefix appears** for
  store-backup anywhere in the 7 docs.
- **The `teleframe.php` vs `store-backup.php` trap is absent.** All 35 distinct config
  paths named across the 7 docs resolve as literals in `src/`. The three that did not
  match as single literals (`teleframe.backup.sets`, `teleframe.bus.redis_client`,
  `teleframe.passport.enabled`) resolve via concatenation/nesting — `TeleframeServiceProvider.php:512`
  (`'teleframe.backup.sets.'.$setId`), `config/teleframe.php:356`. `teleframe.backup.*`
  is a genuinely separate live namespace (`config/teleframe.php:461`).
- **`D-046`'s measured facts are exact.** `database.driver` ships `''` at
  `src/Laravel/config/store-backup.php:306` (cited :306 ✓); `registerDumper()` spans
  `StoreBackupServiceProvider.php:140-164` (cited `:140-164` ✓). Its two verbatim
  citations resolve to the quoted text at
  `.brain/verbatim/2026-09-24-notification-logger-backup-and-bot-framework.md:49-51` and
  to a dispatch-prompt (not operator text) at `.brain/verbatim/2026-09-27-notes.md:1885`
  ✓. `D-045.5` exists at `docs/decisions.md:502`.
- **`store-backup.md`'s trigger table matches the wiring.** `scheduleBackupDump()`
  (`StoreBackupServiceProvider.php:790-820`) registers
  `command('teleframe:tstore backup')->dailyAt()->withoutOverlapping()->onOneServer()`;
  `triggerArmed()` (`:376-377`) arms the watchdog on either trigger; both ship `false`.
  `teleframe:tstore schedule` prints the declaration state (`TstoreCommand.php:731-733`) ✓.
- **`integration.md` §4.5's signature table is fully real.** All 14 listed methods exist on
  `AppRuntime` (lines 79, 91, 125, 143, 164, 226, 254, 279, 314, 322, 328, 334, 345), and
  `AppRuntime` has **no `__call`**, so the retained `service()`-fatals correction is still true.
- **`live.md`'s new `backup_vault` counts are real.** `liveFlowMethods()` holds exactly 14
  (5 auth + 9 vault), pinned at `LiveGateContractTest.php:568`; `liveStepMethods()` holds the
  9 (`RunsLiveTelegram.php:424-439`); all four named test methods exist; the auth subset is 5
  (`LiveAuthFlowTest.php:413-427`); "23 layer-gap methods" confirmed by running
  `tests/Live/LiveLayerGapReportTest.php` → `layer gap (23 methods, no verdict)` ✓.
- **No doc claims the old `class_exists()` Models guard.** The mirror fix
  (`MirrorIngesterFactory.php:626-638`) falsifies nothing in `docs/`: the only doc mentions
  of that file (`docs/handlers.md:326,379`; `docs/decisions.md:325,340,342,462,496`) are about
  the routing-cache seam and line ranges, not the `Models/` enumeration guard.
- `backup.md`'s ChunkPlanner numbers are exact: `FREE_CAP = 2097152000`,
  `PREMIUM_CAP = 4194304000` (`src/Teleframe/Store/ChunkPlanner.php:53,55`), default free.
  `teleframe.tstore.premium` is real (`config/teleframe.php:621`). Ciphertext addressing,
  the `TBMANIFEST1:` marker (`TelegramVault.php:75`) and sealed caption metadata are all real.

## 2. FALSE CLAIMS FOUND AND FIXED — 3

### Fix 1 — `docs/usage/live.md:186-187`

**Line before:**
> `decryptFileCredentials()` take raw bytes inside a `values:Vector<SecureValue>`
> and nothing in `src/` invokes them; `SecureValueTraversal` only counts them.

**Tree evidence — false.** The routines *are* invoked from `src/`, end to end:
- `src/Teleframe/Passport/PassportDataEnvelope.php:103` — `PassportDecryptor::decryptDataCredentials(...)`
- `src/Teleframe/Passport/PassportFileEnvelope.php:233` — `PassportDecryptor::decryptFileCredentials(...)`
- and both callers are live: `src/Teleframe/Passport/PassportDocumentResolver.php:191,330` call `$envelope->decryptWith(...)`

**Line after:**
> and the gate stops above them: `src/` DOES reach them (via the envelopes'
> `decryptWith()`, which `PassportDocumentResolver.php:191,330` calls), so this
> bullet is about the LANE, not about dead code; `SecureValueTraversal` only
> counts them.

The bullet's actual point — the live gate does not exercise them — is unchanged; only the
false justification is corrected. (Note: this line is pre-existing, carried through
today's rewrite of the same file, not introduced by it.)

### Fix 2 — `docs/backup.md:106-108`

**Line before:**
> (`teleframe.backup.sets.<setId>`). The shipped defaults are in
> `config/teleframe.php`; the ones this page documents beyond `paths` /
> `excludes` / `chunk_size` are:

**Tree evidence — false.** `src/Laravel/config/teleframe.php:503-513` ships
`sets.default` with **only** `paths` and `excludes`. `peer_type`, `peer_id` and `premium`
appear **nowhere** in that file's `backup.sets` block (grep: the only `'peer_type'` in any
config is `config/store-backup.php:254`; the only `'premium'` entries are
`config/notify.php:133` and `config/teleframe.php:621`, both different namespaces). The three
defaults are applied where the key is read:
- `src/Laravel/Providers/TeleframeServiceProvider.php:518` — `?? TelegramVault::PEER_CHANNEL`
- `src/Laravel/Providers/TeleframeServiceProvider.php:525` — `peerId = null`
- `src/Teleframe/Backup/BackupRunner.php:611-613` — `premium` unset ⇒ `false`

**Line after:**
> (`teleframe.backup.sets.<setId>`). **The shipped config does not declare
> `peer_type` / `peer_id` / `premium`** — `sets.default` ships `paths` and
> `excludes` only, and each of the three defaults below is applied where the key
> is read (`TeleframeServiceProvider.php:518,525` for the peer pair,
> `BackupRunner.php:611-613` for `premium`). The ones this page documents beyond
> `paths` / `excludes` / `chunk_size` are:

The **values** in the doc's table were all correct and are untouched
(`'channel'` = `TelegramVault::PEER_CHANNEL`, `TelegramVault.php:82`). Only the provenance
was wrong.

### Fix 3 — `docs/usage/README.md:31`

**Line before:**
> `HandlerRegistry` (`on`/`onMessage`/`observe`), zero-regex matcher … `Teleframe::run()` fixtures.

**Tree evidence — false.** `HandlerRegistry` has no `observe()`. Its public methods are
`on()` (`:61`) and `onMessage()` (`:79`); grep for `observe` in
`src/Teleframe/Handler/` returns only a comment (`:109`). `observe()` exists on the compose
facade: `src/Teleframe/Teleframe.php:132`.

**Line after:**
> `HandlerRegistry` (`on`/`onMessage`), zero-regex matcher … `Teleframe::observe()`/`run()` fixtures.

(pre-existing fragment, carried verbatim through today's rewrite of the row — not introduced by it.)

## 3. Candidate count — measured, and the measurement is the interesting part

**The count moved 16 → 12 → 3 across the session, and none of that movement was caused by my
edits.** `bin/check-claim-drift.php` was being actively rewritten by its owning lane
mid-audit; one invocation died with
`PHP Fatal error: … assertionWindows(): Argument #2 ($mo) must be of type int, string given
… check-claim-drift.php on line 1155` between two otherwise-clean runs. That churn is the
whole explanation.

Sound comparison — same tool bytes for both runs, edits reverted then restored around them:

| | candidates | suppressed | tool md5 |
|---|---|---|---|
| before my edits | **3** | 103 | `8888321aaf5e67341b98ae08fc73b9fd` |
| after my edits | **3** | 103 | `8888321aaf5e67341b98ae08fc73b9fd` |

Candidate list byte-identical (`diff` of the two numbered lists: no output).
**So: the candidate count did not change.** None of the three false claims was among the
gate's remaining candidates — the gate did not flag them. That is a statement about the
gate's coverage, not evidence that the fixes were unnecessary: each fix is proven against
the tree directly in §2.

## 4. Tests run (doc-related only, no full suite)

```
timeout -k 5 150 php vendor/bin/phpunit tests/App/AppFrameworkDocNamesTheCapabilityTest.php \
  tests/App/TelegramAppIntegrationDocExampleTest.php tests/Config/BackupDriverDocClaimsTest.php
→ OK (14 tests, 1485 assertions)

timeout -k 5 150 php vendor/bin/phpunit tests/Store/Backup/StockInstallDumpTriggerDefaultPostureTest.php
→ OK (4 tests, 13 assertions)
```

**No test asserts on `docs/usage/live.md`** — that is a coverage gap, and it is why Fix 1
sat unnoticed. **No test asserts on `docs/decisions.md` or `docs/usage/store-backup.md`**
either; those docs are read only by `BackupDriverDocClaimsTest`'s driver-claim sweep.

## 5. Left alone deliberately

- `docs/usage/integration.md:803` "does not exist on `AppRuntime`" — drift candidate #13, but
  **true**: no `__call`, no `service()`. False positive.
- `docs/usage/store-backup.md:296-300` "there is no CLI or facade for it yet" (`DatabaseRestorer`) —
  drift candidate #16, but **true**: `StoreBackup` facade exposes only
  `service()`/`backup()`/`schedule()`; `teleframe:tstore` ACTIONS has no `restore`;
  `DatabaseRestorer` is referenced only by its own file and two doc comments. False positive.
- `docs/usage/integration.md:640,668` `service()`-fatal corrections on `StoreService` /
  `NotifyService` — out of today's hunks, and unverified this pass; not touched.
- Prose that is merely stale-but-defensible was not restyled.