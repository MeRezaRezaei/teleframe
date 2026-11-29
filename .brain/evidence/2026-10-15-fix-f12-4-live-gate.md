# F12-4 CLOSED — the vault's live gate is REGISTERED, and registration is proven reachable

**Lane:** `f12-4-live-gate-registration`
**Friction:** `2026-10-15-v1-2-audit.md:110-117` — *"F12-4 — EVIDENCE, MEDIUM. No registered live gate for the vault."*
**Closed:** 2026-10-16 · **Verdict:** REGISTERED, REACHABLE, and the reachability is machine-checked in both directions.
**Not done, by design:** no live run. No Telegram account was dialled and no `.env` value was read, per the fence.

---

## 1. THE FRICTION, AS MEASURED BY THE AUDIT (quoted, not paraphrased)

`.brain/evidence/2026-10-15-v1-2-audit.md:110-117`:

> `tests/Backup/LiveVaultSmokeTest.php` drives the **real** scopeApi map (find-or-create,
> `upload.saveFilePart`, `messages.sendMedia`, `messages.search`, `upload.getFile`) — but keyed on
> `TELECLIENT_LIVE`, not the `RunsLiveTelegram` registry: `grep -n 'backup\|vault'
> tests/Concerns/RunsLiveTelegram.php` returns **nothing**, and `tests/Live/` holds six files, none
> vault-related. All 184 counted fixtures are local. **Fix direction:** register a `backup_vault` known-
> step against `LiveEndpointPolicy` (never widen it) so the one provable capability has a declared home.

Cost: **−3** of the audit's 78/100 (`:136`).

The audit's own grep is what located the registration site, and it is worth stating plainly because the
fence handed to this lane pointed somewhere else: the site is **not** a service provider and **not**
under `src/Laravel/`.

```
$ timeout -k 5 30 grep -rn "live" src/Laravel | head -20
…21 hits, every one of them prose in a docblock ("delivered", "deliverer", "liveness")…
```

```
$ timeout -k 5 30 grep -rln "LiveEndpointPolicy\|RunsLiveTelegram" --include="*.php" . | grep -v vendor
src/Teleframe/Warm/LiveEndpointPolicy.php     ← the FENCE (must not widen)
src/Teleframe/Warm/WarmLedger.php
bin/rollup-shard-reports.php                  ← CI ROLLUP lane registration
bin/warm-live-host.php
tests/Concerns/RunsLiveTelegram.php           ← THE REGISTRATION SITE
tests/Live/*.php, tests/Teleframe/Warm/*.php  ← consumers
```

**Two** sites, and both are changed here:

| Site | What it registers | Changed |
| --- | --- | --- |
| `tests/Concerns/RunsLiveTelegram.php:390-405` `liveKnownSteps()` | which step names an operator may declare | **yes** |
| `tests/Concerns/RunsLiveTelegram.php:465` `liveFlowMethods()` | which methods a live test may dial | **yes** |
| `bin/rollup-shard-reports.php:237-242` `live-telegram` lane | which CI skips get attributed | **yes** (rename) |

---

## 2. WHAT WAS WRONG, PRECISELY — THREE SEPARATE DEFECTS, NOT ONE

The audit compressed them into one sentence. They are three, and fixing one would not have closed F12-4.

1. **The step did not exist.** `liveKnownSteps()` had nine names and none of them was a vault step, so
   `TELEFRAME_LIVE_STEPS=backup_vault` could never select anything. Verified before the change: the
   audit's own grep returned nothing.
2. **The gate was keyed on a private flag.** `TELECLIENT_LIVE` appears in exactly three places in the
   whole tree (`tests/Backup/LiveVaultSmokeTest.php:50`, its own docblock, and one audit ledger line). No
   shipped registry, no CI lane, no rollup and no document knew it. That is an unregistered gate: present
   as a class, unreachable as a route.
3. **It read credentials out of a sibling clone's `.env`.**
   `tests/Backup/LiveVaultSmokeTest.php:39` (at HEAD) — `EnvFile::read(dirname(__DIR__, 3).'/teleframe/.env')` —
   against `AGENTS.md`'s hard rule ("`.env` … must never be committed") and against the live lane's own
   contract (`tests/Concerns/RunsLiveTelegram.php:103-104`: *"This trait never reads `.env` … an unset
   variable means unset, not whatever the app last wrote to disk"*). It also reached the skip API from
   outside the one sanctioned helper, which is exactly what
   `LiveGateContractTest::the_skip_call_appears_only_in_the_sanctioned_helper()` exists to catch — the
   rule simply never scanned `tests/Backup/`.

**So "registered, not merely present" is the whole of F12-4.** The proof had to be about the registry,
not about the vault.

---

## 3. THE CHANGE — FIVE FILES

### 3.1 `tests/Concerns/RunsLiveTelegram.php` — the registration site (+182)

- `liveKnownSteps()` gains **`backup_vault`** (`:403`).
- **NEW `liveStepMethods()`** (`:424`) — a named step may declare the **method surface** it may dial,
  and `requireLiveStep()` now refuses the step while any method in that surface sits on neither allowlist
  (`:381-387`). This is the piece that makes the registration *mean* something: the surface belongs to the
  **registry**, not to the test, so a test cannot widen the live lane by editing itself. Previously
  "declared" was the only word the gate knew.
- `liveFlowMethods()` (`:465`) gains **nine** vault methods, each with a `why` and `risk: 'quota'`.
- **NEW `liveUserScope()`** (`:700`) — a live `UserAccountScope` built from the already shape-checked
  `liveUserClient()`, which is what `TelegramVault::forScope()` takes.
- **NEW `liveVaultSetId()`** (`:731`) — `TELEFRAME_LIVE_VAULT_SET`, defaulting to
  `teleframe-smoke-<UTC date>`. Read through `liveEnv()`, never `getenv()`, so the redaction that trait
  exists to enforce still applies.

**`LiveEndpointPolicy` was NOT widened — one line of it is not in this diff.** All nine methods are
*denied* by it, which is the point: they are safe for this lane only because `backup_vault` addresses a
dated channel it owns, and the warm lane re-runs blind against no such thing. Every new entry is denied by
`DESTRUCTIVE_VERBS` (`upload*`, `send*`, `create*`, `delete*`) or is a plain read.

`messages.deleteMessages` is deliberately **absent**: the prune GC would want it, the step does not prune,
and a carve-out entry nothing dials is a permission with no user.

### 3.2 `tests/Live/LiveBackupVaultTest.php` — NEW, the declared home

`requireLiveStep('backup_vault')` → `liveUserScope()` → `TelegramVault::forScope()` →
`putChunk` → `getChunk` byte-for-byte → `putManifest` → `getLatestManifest` with an index-lag retry.
Reads nothing from the environment except through the trait, and calls no skip API.

### 3.3 `tests/Backup/LiveVaultSmokeTest.php` — DELETED (109 lines)

It is the unregistered gate F12-4 names. Leaving it would have left the gap open in substance: a host
operator could still run the vault live proof through a private flag, a sibling `.env`, and an
ungated policy. Its behaviour now lives in `tests/Live/LiveBackupVaultTest.php` and nowhere else.

### 3.4 `tests/Live/LiveGateContractTest.php` — the registration proof (+223)

- **NEW `every_registered_step_is_reachable_from_a_test_that_declares_it()`** — bidirectional, over real
  files, on TOKENS. Every known step must be declared by a test that calls `requireLiveStep()`, and every
  step a test declares must be known. A registered step with no test is a name an operator can put in
  `TELEFRAME_LIVE_STEPS` and get a green no-op from; that is F12-4 wearing the opposite hat.
- **NEW `every_declared_step_surface_is_permitted_and_keeps_the_warm_fence_closed()`** — every surface
  method resolves in the catalogue, is permitted by one of the two lists, **and is still refused by
  `LiveEndpointPolicy`**. The last is what keeps §3.1 honest: if a vault method ever appeared on
  `LIVE_SAFE`, the warm fence would be widened by the back door.
- `assertCount(5, $flow)` → `assertCount(14, $flow)`, message rewritten to say the number is a deliberate
  change.
- `LIVE_VARIABLES` gains `TELEFRAME_LIVE_VAULT_SET`.
- **`a_method_on_neither_list_is_refused_at_the_gate()`** — its exemplar was `messages.sendMessage`,
  which is no longer on neither list (it posts the vault manifest). Exemplar swapped to
  `messages.deleteHistory`, with a comment recording **why**, so the method the gate stopped refusing is
  visible in the diff that widened the carve-out rather than quietly becoming untestable.

### 3.5 `tests/Live/LiveAuthFlowTest.php`, `LiveWireGateTest.php` — the two tests the carve-out moved

Both asserted `messages.sendMessage` was refused. It is now permitted with a reason, so both would have
gone red. `LiveAuthFlowTest` now compares the carve-out's **`auth.` subset** against its auth-only sweep
(its actual claim, still closed both ways, with an `assertCount(5)` pin added). `LiveWireGateTest` swaps
to `messages.forwardMessages` — same shape, a send verb, still on neither list.

### 3.6 `bin/rollup-shard-reports.php:239` — the CI lane follows the rename

`…\Tests\Backup\LiveVaultSmokeTest` → `…\Tests\Live\LiveBackupVaultTest`. Left stale it would have
silently attributed nothing (`readReports()` inverts the list into a FQCN→suite map, so a dead name never
matches and the skip lands in `unattributed`).

### 3.7 `docs/usage/live.md` — the shipped doc now matches the registry

New `backup_vault` row in §6 with its write cost stated, `TELEFRAME_LIVE_VAULT_SET` in §5, §8 rewritten
(fourteen, step surfaces, both reachability checks), §3's machine-checked list extended, and §7 gained the
honest limits: **one 1 KB chunk and one manifest** — the `saveBigFilePart` path, the prune GC,
`Restorer` and `Verifier` stay local-only.

---

## 4. BEFORE AND AFTER — the nearest existing live-gate test

`tests/Live/LiveGateContractTest.php` is the gate that gates the gate: it is the only file in `tests/Live`
that runs unconditionally. **BEFORE**, on the untouched tree:

```
$ timeout -k 5 180 vendor/bin/phpunit tests/Live/LiveGateContractTest.php
PHPUnit 12.5.35 by Sebastian Bergmann and contributors.
Runtime:       PHP 8.3.33
Configuration: /home/codeh/Documents/projects/teleframe/phpunit.xml.dist

.....................                                             21 / 21 (100%)

Time: 00:00.062, Memory: 42.50 MB

OK (21 tests, 141 assertions)
EXIT=0
```

**AFTER**, same command:

```
$ timeout -k 5 180 vendor/bin/phpunit tests/Live/LiveGateContractTest.php
PHPUnit 12.5.35 by Sebastian Bergmann and contributors.
Runtime:       PHP 8.3.33
Configuration: /home/codeh/Documents/projects/teleframe/phpunit.xml.dist

.......................                                           23 / 23 (100%)

Time: 00:00.060, Memory: 50.00 MB

OK (23 tests, 268 assertions)
EXIT=0
```

And the whole live lane, which is what a host actually runs:

```
$ timeout -k 5 180 vendor/bin/phpunit tests/Live
..............................................................S S S S S   (13 skips)
[live-gate] report section "layer gap (23 methods, no verdict)" appended to /tmp/teleframe-live-report-3755258.md
.........................................................                    59 / 59 (100%)

OK, but some tests were skipped!
Tests: 59, Assertions: 454, Skipped: 13.
EXIT=0
```

13 skips and 13 before: the new file adds one **honest** skip ("lane not armed") and no green-looking
substitute for one.

---

## 5. A GATE NEVER OBSERVED FAILING IS NOT A GATE — BOTH DIRECTIONS, RED THEN GREEN

### 5.1 Break the REGISTRATION (the F12-4 shape: a test with no step)

`backup_vault` removed from `liveKnownSteps()`:

```
$ timeout -k 5 180 vendor/bin/phpunit tests/Live/LiveGateContractTest.php --filter every_registered_step_is_reachable
1) …LiveGateContractTest::every_registered_step_is_reachable_from_a_test_that_declares_it
these tests declare steps the registry does not know, so an armed run fails with "not declared" naming a
step the lane has never heard of: backup_vault (in LiveBackupVaultTest.php)
Failed asserting that two arrays are identical.
-Array &0 []
+Array &0 [ 0 => 'backup_vault (in LiveBackupVaultTest.php)' ]
EXIT=1
```

### 5.2 Break the REACHABILITY (the opposite hat: a step with no test)

`requireLiveStep('backup_vault')` removed from the new test, registration left in place:

```
$ timeout -k 5 180 vendor/bin/phpunit tests/Live/LiveGateContractTest.php --filter every_registered_step_is_reachable
1) …LiveGateContractTest::every_registered_step_is_reachable_from_a_test_that_declares_it
these steps are registered but NO test declares them with requireLiveStep(), so an operator can name
them in TELEFRAME_LIVE_STEPS and get a green no-op: backup_vault. A step is a route to a test; with no
test it is a word in a list.
Failed asserting that two arrays are identical.
-Array &0 []
+Array &0 [ 0 => 'backup_vault' ]
EXIT=1
```

Both restored. Note what §5.2 proves about the scanner: the file's **docblock** still says
``requireLiveStep('backup_vault')`` at line 40 and was correctly **not** counted as a declaration.

### 5.3 The end-to-end claim, with no account and no socket

Forced run, step declared, **no credential exported** — the gate must FAIL BY NAME, not skip:

```
$ TELEFRAME_LIVE_TESTS=1 TELEFRAME_LIVE_STEPS=backup_vault \
  timeout -k 5 120 vendor/bin/phpunit tests/Live/LiveBackupVaultTest.php
RuntimeException: live gate: environment variable TELEGRAM_API_ID is required — the api_id every MTProto
connection is keyed on. Export it in the shell that runs this test. The gate never reads .env, never
guesses a default, and never prints a value…
  tests/Concerns/RunsLiveTelegram.php:191 → :609 → :702 → tests/Live/LiveBackupVaultTest.php:85
Tests: 1, Assertions: 0, Errors: 1.
EXIT=2
```

Forced run, step **not** declared — the refusal must name the step and list `backup_vault` as known:

```
$ TELEFRAME_LIVE_TESTS=1 TELEFRAME_LIVE_STEPS=wire_read \
  timeout -k 5 120 vendor/bin/phpunit tests/Live/LiveBackupVaultTest.php
RuntimeException: live gate is FORCED (TELEFRAME_LIVE_TESTS=1) but step "backup_vault" is not declared in
TELEFRAME_LIVE_STEPS. … Declare it: TELEFRAME_LIVE_STEPS=loopback_dial,wire_read,dc_dial,auth_send_code,
auth_sign_in,auth_export_login_token,auth_import_login_token,auth_import_bot_authorization,
passport_decrypt,backup_vault (currently declared: wire_read).
Tests: 1, Assertions: 0, Errors: 1.
EXIT=2
```

**That is F12-4 closed in one sentence:** the vault's live gate is now reachable by the same declaration
every other shipped gate is reachable by, it refuses loudly when half-configured, and it dials nothing
until a human supplies a funded account.

---

## 6. THE GATES

```
$ timeout -k 5 180 vendor/bin/phpstan analyse --level=5 --no-progress \
    src/Teleframe/Warm tests/Concerns/RunsLiveTelegram.php \
    tests/Live/LiveBackupVaultTest.php tests/Live/LiveAuthFlowTest.php
Note: Using configuration file phpstan.neon.dist.
 [OK] No errors
EXIT=0
```

`src/Teleframe/Warm` is named because it is the fence the registration sits against and is the one
package whose widening this change had to avoid. The repo's phpstan gate is **src-only**
(`AGENTS.md`), so no `src/` package is in this diff; the four test files above are everything touched
except `LiveGateContractTest.php`, `LiveWireGateTest.php` and `bin/`, which carry **pre-existing**
findings only — `git show HEAD` confirms `LiveGateContractTest.php:237` and `LiveWireGateTest.php:113,184`
are byte-identical to HEAD, and this lane's diffs in those files start at lines 234+ and 206+.

```
$ timeout -k 5 300 php bin/standalone-smoke.php
  ✓ Realtime\HttpCentrifugoBridge constructs
  … 13 assertions …
  ✓ RequireTelegramUserSession constructs plain-PHP + refuses a session-less call
EXIT=0
```

```
$ timeout -k 5 300 php bin/scan-credentials.php
credential-guard: PASS with 3 receipted exposure(s) still reachable (pre-existing, receipted in
  .credential-guard-baseline)
credential-guard: clean (5735 files scanned …, history scanned (931 of 931 commits present, object set
  COMPLETE — not shallow, no object absent)
EXIT=0
```

Run because the change deletes the only test in the tree that resolved credentials out of a **path**, not
out of the environment.

---

## 7. LIMITS AND NAMED FOLLOW-UPS

Stated because a friction closed without a residue list is a friction re-opened later.

1. **No live run happened.** A green `backup_vault` needs a funded account; `AGENTS.md` §10 puts that
   under owner-gating. Everything above is registration evidence, not wire evidence — precisely the
   distinction the audit drew at `:148` (*"`tests/Backup/LiveVaultSmokeTest.php` was **read and never
   run"*").
2. **The step WRITES.** `channels.createChannel` mints a real broadcast channel: one per day, titled
   `teleframe-smoke-YYYY-MM-DD`, on the first run of that day. That is the honest cost of proving
   `upload.saveFilePart` → `upload.getFile` end to end. `messages.deleteMessages` was deliberately left
   out so the step cannot revoke anything, which means a run's artifacts are removed by the account
   owner, not by the gate.
3. **`VaultTerminalLiveTest` is the same species and is NOT fixed here.**
   `tests/Laravel/Console/VaultTerminalLiveTest.php:31` still documents "the same opt-in convention as
   `tests/Backup/LiveVaultSmokeTest`" — a comment that now names a deleted file, and a second live gate
   keyed on `TELEFRAME_VALIDATE_VAULT_TERMINAL` that no shipped registry knows. Outside this lane's
   fence; **named here so it is a decision rather than an oversight.** The fix, when owned, is the same
   shape: a step, a surface, a contract assertion.
4. **`.ledger/tests.md:197-198`** still documents `tests/Backup/LiveVaultSmokeTest — skips unless
   TELECLIENT_LIVE=1`. Left alone on purpose: it is a dated audit artifact describing a state, and
   rewriting a record is not the same as fixing a record.
5. **`docs/backup.md`** carries no live-gate instruction, so it needed no change; the live lane is
   documented in one place and that place is `docs/usage/live.md`.

## 8. FILES

| File | Δ | Why |
| --- | --- | --- |
| `tests/Concerns/RunsLiveTelegram.php` | +182 | **the registration site** — step, surface, nine carve-out entries, two helpers |
| `tests/Live/LiveBackupVaultTest.php` | +170 (new) | the declared home |
| `tests/Live/LiveGateContractTest.php` | +223 | the registration proof, both directions |
| `docs/usage/live.md` | +55 | the shipped doc follows the registry |
| `tests/Live/LiveAuthFlowTest.php` | +19 | carve-out is shared; scope its claim to `auth.` |
| `tests/Live/LiveWireGateTest.php` | +13 | its refusal exemplar is now permitted |
| `bin/rollup-shard-reports.php` | +1/−1 | the CI lane follows the class rename |
| `tests/Backup/LiveVaultSmokeTest.php` | −109 | the unregistered gate F12-4 names |

**Not committed.** `src/Teleframe/Backup/**`, `src/Teleframe/Bus/**`, `src/Teleframe/Ingest/**`,
`tests/Backup/**` (other than the one deleted file), `tests/Bus/**`, `tests/Ingest/**` and
`src/Laravel/config/teleframe.php` were not touched — other lanes are live in all of them.