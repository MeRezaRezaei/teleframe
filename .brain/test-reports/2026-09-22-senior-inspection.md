# Senior Test Report — teleframe full read-only inspection

**Date:** 2026-09-22 · **Senior Tester:** SENIOR-TESTER (opencode)
**Target:** HEAD `6de04a7e` (worktree `/home/me/Documents/projects/teleframe-inspect`,
branch `inspection/2026-09-22-senior-test`) + WIP snapshot `inspection-snapshot/`
of the main tree `/home/me/Documents/projects/teleframe` (read-only throughout).
**Method:** synthesis of six Wave-1 inspectors (gates, hardrules, sec, arch,
tests, wip) + senior spot-verification (§1 checks a–f) before any finding was
admitted. Findings marked **[VERIFIED]** were re-confirmed first-hand by the
senior tester; **[INHERITED]** rest on inspector evidence reviewed but not
re-run.

---

## 1. Executive summary

**Verdict: NOT SHIPPABLE as-is — fix, then re-gate.** The core engine is
sound (crypto spec-correct, hard rules clean, 1364 tests + phpstan green, 45/45
smoke, Pg track green, regen idempotent), but the schema generator ships 11
committed files that are **syntactically invalid PHP**, invisible to every
gate; the control layer exposes an **unauthenticated /apiws RPC terminal**;
**~200 test methods sit outside every phpunit suite**; and the in-flight WIP
carries two merge-blocking HIGHs (migration purge, CI-red test).

**Ship-blocking count: 7** (1 CRITICAL + 6 HIGH). Register totals:
**1 CRITICAL · 6 HIGH · 16 MEDIUM · 20 LOW** (43 findings).

**Spot-verification results (senior, first-hand):**

| # | Check | Result |
| --- | --- | --- |
| a | `php -l` on 3 of 11 invalid generated files | **CONFIRMED FAIL** — identical parse error `syntax error, unexpected token "$", expecting variable … on line 22` in `InvokeAfterMsgsData.php`, `InvokeWithLayerData.php`, `InitConnectionData.php`; source line is `public mixed ${X,` (file:22) |
| b | phpstan excludes `src/Schema/Generated/**` | **CONFIRMED** — `phpstan.neon.dist:12` `- src/Schema/Generated/**` (plus `:13` `src/Laravel/Migrations/**`) |
| c | `tests/{Store,Vault,Mirror,New}` in any suite | **CONFIRMED ABSENT** — `phpunit.xml.dist` declares 20 suites; none references those dirs |
| d | `/apiws` socket path ticket/auth check | **CONFIRMED NONE** — `WebSocketRelayServer::serveOnce` (…:112→:160) hands any upgraded client to the answerer; `VaultMtprotoAnswerer::answerMethod` (:195-202) only local-answers `auth.*`, everything else dispatches to the vault; `RelayTicketController` is HTTP-only mint/redeem, never consulted by transport (`grep ticket src/Core/MTProto/Transport/` → docblock mentions only) |
| e | `tf_accounts` in `APP_OWNED_MIGRATIONS` | **CONFIRMED NOT LISTED** — `SchemaRegenerator.php:143` lists only the 4 legacy filenames; `shipMigrations()` does `removeTree($dir)` at `:162` and restores only allow-listed files |
| f | main-tree `git status --short` vs `.ledger/baseline-status.txt` | **MISMATCH** — see §8; delta is entirely the other agent's concurrent activity (3 extra modified files, 18 `D` migrations, tf_accounts file gone); this inspection issued only read-only commands |

---

## 2. Scope & method

- **Read first:** `AGENTS.md`, `.ledger/{gates,hardrules,sec,arch,tests,wip}.md`,
  `docs/verbatim.md`, `docs/verbatim-goals.md`, `.ledger/baseline-status.txt`,
  WIP snapshot (`inspection-snapshot/tracked-diff.patch` + `wip/`), gate logs.
- **Six parallel Wave-1 inspectors** each produced a ledger report; the senior
  tester spot-verified the top claim of each critical/high finding (a–f above)
  inside the sandbox before admitting it.
- **Gates** were executed by the gates inspector in this same worktree; the
  senior tester re-read the logs and re-ran only the lint sweep + config reads
  (read-only). Live gates (real credentials) are **not-run** by contract.
- **Non-interruption:** main tree never written, committed, checked out, or
  statted mutably; only `git status --short` + file reads. Proof in §8.

---

## 3. Gate results

| Gate | Command | Result | Evidence | Notes |
| --- | --- | --- | --- | --- |
| composer verify (phpunit + phpstan) | `composer verify` | **PASS** (exit 0) | `.ledger/gates-composer-verify.log` | `Tests: 1364, Assertions: 16563, Skipped: 9`; phpstan `[OK] No errors`. **Blind spot:** excludePaths hides the 11 invalid generated files **[b VERIFIED]**; PHPUnit never loads them |
| standalone smoke | `php bin/standalone-smoke.php` | **PASS** (exit 0) | `.ledger/gates-standalone-smoke.log` | 45/45 `✓` (tail: WebSocketRelayServer, RelayTerminal, RelayFrameDialBridge, RelayFactory::bridgeFor all green) |
| Pg truth track | `TELEFRAME_PG=1 vendor/bin/phpunit tests/Pg` | **PASS** (exit 0) | `.ledger/gates-pg.log` | `OK (11 tests, 144 assertions)`; benign PG collation-mismatch warnings only |
| Regen idempotence | `php bin/regenerate --ship` ×2 | **PASS** | `.ledger/gates-regen-run{1,2}.{log,status,diff}.txt` | run1↔run2 status **IDENTICAL**, diffstat **IDENTICAL**, manifest hash `0b5d3c1aa3d0` both runs. Note: idempotence ≠ correctness — it reproduces the broken files byte-identically |
| PHP lint (`php -l` sweep) | per-file loop over `src tests bin` | **FAIL** | senior re-run **[a VERIFIED]** | **11 files** parse-error, all `src/Schema/Generated/Data/Methods/*`, line 22: `syntax error, unexpected token "$", expecting variable` ← source `public mixed ${X,` |
| Live gates (e2e/credentials) | — | **NOT RUN** | contract | opt-in, never part of CI |

---

## 4. Weakness register (severity-ranked)

### CRITICAL

**W-01 — Schema generator emits invalid PHP in 11 committed files [VERIFIED a,b]**
*Source: INSPECTOR-GATES*
- **Where:** `src/Schema/Generated/Data/Methods/` — `InvokeAfterMsgsData.php`,
  `InvokeAfterMsgsData.php`, `InvokeWithLayerData.php`,
  `InvokeWithoutUpdatesData.php`, `InitConnectionData.php`,
  `InvokeWithBusinessConnectionData.php`, `InvokeWithGooglePlayIntegrityData.php`,
  `InvokeWithReCaptchaData.php`, `InvokeWithApnsSecret.php`,
  `InvokeWithMessagesRangeData.php`, `InvokeWithTakeoutData.php` (error at :22 each).
- **What:** generator interpolates the TL result type `X` into a property
  placeholder, emitting `public mixed ${X,` — not valid PHP.
- **Quoted evidence (senior re-run):**
  `PHP Parse error: syntax error, unexpected token "$", expecting variable in src/Schema/Generated/Data/Methods/InvokeAfterMsgsData.php on line 22`
  (identical for `InvokeWithLayerData.php`, `InitConnectionData.php`).
  Source `InvokeAfterMsgsData.php:21-26`: `public function __construct(\n public mixed ${X,\n public array $msgIds, …`.
- **Why invisible:** phpstan `excludePaths: src/Schema/Generated/**`
  (`phpstan.neon.dist:12` **[b VERIFIED]**); no test autoloads these DTOs;
  smoke doesn't load them; `bin/regenerate` reproduces them byte-identically so
  the idempotence gate stays green.
- **Impact:** any runtime path resolving the layered-invoke / `initConnection`
  family request DTOs fatals at class load.
- **Fix:** fix the generator's result-type → property-name interpolation (strip
  bare `X` / emit a legal param), regenerate, add a `php -l` sweep over
  `src/Schema/Generated/**` to `composer verify`, and stop blanket-excluding
  Generated from phpstan (or lint it separately).
- **Ship-blocking: YES.**

### HIGH

**W-02 — /apiws vault terminal authenticates nobody [VERIFIED d]**
*Source: INSPECTOR-SEC (H1)*
- **Where:** `src/Core/MTProto/Transport/WebSocketRelayServer.php:112,160`;
  `src/Core/MTProto/Transport/VaultMtprotoAnswerer.php:195-202`;
  `src/Laravel/Http/Controllers/Dashboard/RelayTicketController.php` (HTTP-only).
- **What:** RFC6455 upgrade validates method/upgrade/key only (no Origin, no
  bearer, no ticket); the answerer runs a transparent DH that authenticates the
  client to nothing, then dispatches **every** non-`auth.*` RPC against the
  ACTIVE vault account. The ticket broker is never consulted on the socket path
  **[d VERIFIED — transport grep shows tickets only in RelayFrameDialBridge docblocks]**,
  contradicting `RelayCommand.php:24-26` ("listeners only serve obfuscated2
  clients that can mint a relay ticket").
- **Quoted evidence:** `VaultMtprotoAnswerer.php:195-202`: `if (str_starts_with($method, 'auth.')) { … return ['_' => 'boolTrue']; } … $result = ($this->dispatch)($method, $params);` — only gate; `WebSocketRelayServer.php:160`: `($this->answerer)($client, $cipher, $lead, $dcId, $parsed['protocol']);` — unconditional.
- **Impact:** any peer reaching the port gets read/write/control (incl.
  `account.deleteAccount`, `account.updateProfile`) over the ACTIVE account —
  account takeover; only mitigations today are loopback default bind
  (`config/teleframe.php:222`) + `auth.*` local answers.
- **Fix:** ticket in `Authorization`/query/subprotocol checked before DH; RPC
  method allowlist; per-peer account pin (not global ACTIVE); fix RelayCommand
  docblock. **Ship-blocking: YES.**

**W-03 — ~200 test methods outside every phpunit suite [VERIFIED c]**
*Source: INSPECTOR-TESTS (S1)*
- **Where:** `phpunit.xml.dist` (20 suites) — `tests/Store` (14 files/~135
  methods), `tests/Vault` (7), `tests/Mirror` (6/~59), `tests/New` (1) absent
  **[c VERIFIED — no suite references those dirs]**.
- **Impact:** Store stream-sealing, vault client, mirror integrity tests never
  run in `composer verify` or CI; gates green while modules ship untested.
- **Fix:** add `<testsuite>` entries for Store/Vault/Mirror/New.
  **Ship-blocking: YES.**

**W-04 — `regenerate --ship` purges hand-authored `tf_accounts` migration [VERIFIED e + observed]**
*Source: INSPECTOR-WIP (HIGH-1)*
- **Where:** `src/Schema/Generator/SchemaRegenerator.php:143,162`.
- **What:** `APP_OWNED_MIGRATIONS` (const, :143) lists only
  `2026_09_08_000100_create_tl_user_bindings…`, `2026_09_09_000200_create_telegram_apps…`,
  `2026_09_09_000201_create_telegram_accounts…`, `2026_09_14_000000_add_user_id_to_telegram_accounts…`
  — **`2026_09_22_000100_create_tf_accounts_table.php` is NOT listed [e VERIFIED]**.
  `shipMigrations()` does `self::removeTree($dir)` (:162) then restores only
  allow-listed + freshly generated files.
- **Observed:** main-tree spot-check shows exactly those 4 files remain, the 18
  tracked generated migrations are `D`-deleted, and the untracked tf_accounts
  file is **gone** — the purge risk has already materialized in the main tree
  (cause: other agent's concurrent activity, §8; consistent with WIP-01).
- **Fix:** register the filename in `APP_OWNED_MIGRATIONS` before merge;
  consider a golden test asserting curated-dir membership.
  **Ship-blocking: YES (for the WIP merge).**

**W-05 — `TelegramWebControllerTest` hard-fails without gitignored `tgweb/dist` (CI red) [INHERITED]**
*Source: INSPECTOR-WIP (HIGH-2), INSPECTOR-TESTS (S6)*
- **Where:** `tests/Laravel/Http/TelegramWebControllerTest.php` (Laravel suite ⇒
  inside `composer verify`); `.gitignore:23` `/tgweb/`; `git ls-files tgweb/dist` = 0.
- **What:** `setUp()` asserts `realpath(...tgweb/dist)` non-empty → fresh CI
  checkout errors (fails, not skips). Local passes only because dist exists
  from a prior credential-gated build.
- **Fix:** `markTestSkipped` when dist absent (pattern: `HotReloadLiveTest`).
  **Ship-blocking: YES (for the WIP merge).**

**W-06 — `VaultCommandTest` already failing, hidden by the missing suite [INHERITED]**
*Source: INSPECTOR-TESTS (S2)*
- **Where:** `tests/Vault/VaultCommandTest.php` — run directly →
  FAILURES "did not remove its own error/exception handlers" (Tests 1,
  Failures 1, Risky 1). Invisible because of W-03.
- **Fix:** fix handler-leak, then wire the suite. **Ship-blocking: YES.**

**W-07 — WIP `tests/Control/` lands suite-less (lifecycle tests would never run) [INHERITED]**
*Source: INSPECTOR-TESTS (S5)*
- **Where:** WIP adds `tests/Control/{AccountLifecycleObserverTest,DaemonLiveReseatTest}.php`
  (namespace `Tests\Control`); repo convention + existing suite is
  `tests/Teleframe/Control` (`<testsuite name="Teleframe">`). No suite covers
  `tests/Control/`.
- **Fix:** move to `tests/Teleframe/Control/` or add a `Control` suite before merge.
  **Ship-blocking: YES (for the WIP merge).**

### MEDIUM

| ID | Title | file:line / evidence | Fix | Source |
| --- | --- | --- | --- | --- |
| W-08 | Relay RSA key size never enforced (512-bit forgeable → terminal DH MITM) | `RelayCommand.php:129-137`; `ServerDhHandshake.php:300-325` | enforce ≥2048 bits | sec [INHERITED] |
| W-09 | ACTIVE account = one global switch; tenant A re-points tenant B | `RelayActiveAccount.php:34-36`; `RelaySwitchController.php:44`; `RelayVaultTerminalFactory.php:72-75` | tenant-namespace the context / pin per peer | sec [INHERITED] |
| W-10 | Raw TCP relay leg = secret-less open proxy to Telegram DCs | `RelayServer.php:88-127`; `Obfuscated2Codec.php:12-14`; `RelayCommand.php:217-234` | secret/HMAC on accept mode; keep loopback default | sec [INHERITED] |
| W-11 | `RelayTicketBroker::redeem` get-then-delete TOCTOU | `RelayTicketBroker.php:63-87` vs docblock `:13-23` | atomic GETDEL/Lua | sec [INHERITED] |
| W-12 | `Teleframe::observe(int\|string)` numeric-string scope never fires (`7 !== '7'`, silent under NullLogger) | `Teleframe.php` `accountScoped()`; `Update.php:22` (`readonly int`) | collapse to `(int)` for non-`'*'` | wip [INHERITED] |
| W-13 | `AccountLifecycleObserver::publish()` catches only `RuntimeException`; predis/phpredis exceptions propagate → account writes hard-fail (contract: never fatal) | `AccountLifecycleObserver.php:95`; test encodes same narrow catch | `catch (\Throwable)` | wip [INHERITED] |
| W-14 | `replayModelBoot()` mutates process-wide Eloquent statics (`Model::$booted`, dispatcher) | `tests/Control/AccountLifecycleObserverTest.php:412-420` | scope reset to `TfAccount` / isolate process | wip [INHERITED] |
| W-15 | `bin/live-hot-reload-proof.php` echoes Redis password in DSN | line 85 `printf("… redis %s\n", $dsn)` | strip pass component | wip [INHERITED] |
| W-16 | AGENTS.md path drift: presence/switch controllers live in `Http/Controllers/Dashboard/`, not `Laravel/Services/` | `RelayPresenceController.php`, `RelaySwitchController.php`; routes `DashboardRoutes.php:71-77` OK | update AGENTS.md | arch [INHERITED] |
| W-17 | `EntityParser` name collision across namespaces (Core DOM vs Message MarkdownV2) | `src/Core/Entities/EntityParser.php` vs `src/Teleframe/Message/EntityParser.php` | rename or shared interface | arch [INHERITED] |
| W-18 | `RelayPipeline` (control onion) has zero direct tests | 0 refs in `tests/` (verified by tests inspector) | add `RelayPipelineTest` | tests [INHERITED] |
| W-19 | 3 of 16 console commands untested: `PollCommand`, `LoginCommand`, `SchemaUpdateCommand` | 0 refs in `tests/` | faked-scope unit tests | tests [INHERITED] |
| W-20 | `Schema/Mirror/*` (7 classes) + `CodeWriter`/`TfMirrorModel` parse invariants untested | 0 refs | targeted decomposer/splitter tests | tests [INHERITED] |
| W-21 | `MtprotoChunkFetcher` + Ingest `Queries/{UserQuery,DialogQuery}` untested | 0 refs | focused units | tests [INHERITED] |
| W-22 | `AccountPoller`, `SchedulePublisher`, `UploadQueueContract`, `TfStore*` models, `VaultConfig` untested (fold into W-03 fix) | 0 refs | wire suites + add tests | tests [INHERITED] |
| W-23 | No coverage config: `phpunit.xml.dist` has no `<coverage>`/`<source>`; `composer verify` yields no number | phpunit.xml.dist | add source `src/` + report target | tests [INHERITED] |

### LOW

| ID | Title | Evidence | Source |
| --- | --- | --- | --- |
| W-24 | StreamSocket TLS `verify_peer=false` hard-coded | `StreamSocket.php:52-56`, `:152-160` | sec |
| W-25 | RFC6455 frame length unconstrained → slow-stream memory DoS | `WebSocketFrameCodec.php:211-229`; no cap vs answerer's 2 MiB `VaultMtprotoAnswerer.php:53` | sec |
| W-26 | Backup manifest/chunk names leak plaintext paths/salts; restore `mkdir 0777` + symlink write-through | `TelegramVault.php:186-192,:161-171`; `Restorer.php:65-72` (traversal itself rejected `:85-97`) | sec |
| W-27 | Config hygiene notes: AMQP `guest/guest` default; no per-field key rotation; `SessionData::exportString` by-design credential | `teleframe.php:338-339`; `TelegramAccount.php:69-76` | sec |
| W-28 | `Realtime\PresenceFeed` under `Teleframe/Realtime/`, contract says `Laravel\` | `PresenceFeed.php:31` | arch |
| W-29 | `SessionData` is a file; contract path implies directory | `SessionData.php` | arch |
| W-30 | 7 undocumented `teleframe:*` commands (daemon, ingest:gate, tstore, vault-×4) | `src/Laravel/Console/*` | arch |
| W-31 | 13 modules absent from AGENTS.md contract rows | `Teleframe/{BotMap,Identity,Message,Mirror,…}`, `Laravel/{Events,Media,…}` | arch |
| W-32 | `tests/` mirror is coverage-based, not literal tree | `tests/` layout | arch |
| W-33 | `standalone-smoke` not in `composer verify` nor CI | `.github/workflows/run-tests.yml` | tests |
| W-34 | Zero-regex allow-list unpinned by any test (phpstan-only) | `phpstan.neon.dist:14-21` | tests |
| W-35 | Thin classes untested: `ParsedSignature`, `UserScopeSchema`, `TelegramMethod`, RPC exception subclasses | 0 refs | tests |
| W-36 | `LiveSessionAdapterTest` does real 3s fsockopen to Telegram DC (skip-on-fail; bounded hang risk) | `LiveSessionAdapterTest` | tests |
| W-37 | docs drift: `docs/verbatim.md` "full copy" promise now false; test stub-name count repetition | `docs/verbatim.md` | wip |
| W-38 | `bin/build-tgweb.sh` sed-injects on exact literal — silent no-op if tgweb changes; unescaped single-quote bake | `build-tgweb.sh` | wip |
| W-39 | `RelayAwareServerKeys::has()`/iteration miss lazy key (safe: strict `get()`) | tgweb patch 0003 | wip |
| W-40 | `collectRelayConfig()` timing vs `<head>` script order unenforced | patch 0003 | wip |
| W-41 | SPA 301 permanently cached by browsers | `TelegramWebController` | wip |
| W-42 | `Daemon::allFailed([])` semantics unspecified; untested | `Daemon.php` | wip |
| W-43 | `methods-botapi.json` lacks top-level `layer` key (cosmetic asymmetry) | `methods-botapi.json` | hardrules |

---

## 5. Strengths / passed

- **composer verify green:** 1364/1364 tests (16563 assertions, 9 legitimate
  live-gate skips), phpstan level 5 `[OK] No errors` — with the documented
  Generated blind spot.
- **Standalone smoke 45/45** — every module plain-PHP-constructible.
- **Pg truth track green** — 11 tests / 144 assertions, unix-socket peer auth.
- **Regen idempotence** — run1/run2 status + diffstat byte-identical, manifest
  hash `0b5d3c1aa3d0`.
- **Hard rules CLEAN:** zero-regex 0 hits (src + WIP + patch); no committed
  credentials/`.env`; Redis wire keys byte-exact (`StreamSchema.php:20-30`);
  the 3 public bind keys byte-exact; 227-wire/229-schema gap intact and
  intentional; generated artifacts stamped `@generated`/layer 229.
- **Crypto is spec-correct** (sec review): AesIge, PacketCodec (MTProto 2.0
  msg_key), Obfuscated2, AuthKeyFactory (prime pinning, RSA-PAD, nonce hashes),
  ServerDhHandshake, SRP `PasswordCalculator`, VaultCrypto (Argon2id +
  XChaCha20-Poly1305 with mandatory FINAL), frame caps 2 MiB, 288-bit tickets,
  session strings only in encrypted vault/.env.
- **Architecture matches contract:** 0 missing pieces, 0 stubs, 0 PSR-4
  mismatches (3694-file tokenizer sweep), 0 confirmed dead non-generated classes;
  all 10 contracted console commands registered; `Teleframe` facade is a real
  compose-not-own seam.
- **Wired test quality is real:** byte-exact TL sample vectors, behavior-first
  handler/relay tests, fork-based relay integration, opt-in live gates skip
  cleanly in CI; regen golden + ship-dial tests wired (3177 assertions).
- **WIP patch applies cleanly** (`git apply --check` exit 0), symbols verified,
  zero-regex + session hygiene hold, WIP tests are behavior-grade.

---

## 6. WIP review summary

Snapshot = `tracked-diff.patch` (2368 lines, 21 files) + untracked `wip/`:
the company-account **hot-reload listen/react lane** (Cycle 4/5) —
`AccountLifecycle` observers, `TfAccount` model + migration, daemon
seat/unseat reseat, handler `observe()` API, routing-cache threading,
tgweb patch 0003 (relay config channel), live proof harness.

**Verdict: plausible and well-tested — but merge-blocked.**
- **2 HIGH:** tf_accounts migration absent from `APP_OWNED_MIGRATIONS`
  (W-04, purge on first `regenerate --ship` — already observed in main tree);
  `TelegramWebControllerTest` CI-red without gitignored `tgweb/dist` (W-05).
- **1 HIGH (test wiring):** new top-level `tests/Control/` is suite-less (W-07).
- **4 MEDIUM:** numeric-string observe scope (W-12), too-narrow publish catch
  (W-13), Eloquent static mutation (W-14), Redis password echo (W-15).
- **7 LOW** (docs drift, sed-inject fragility, `has()` gap, script-order
  timing, 301 caching, `allFailed([])`, public RSA material — the last fine).
- Claims in `docs/verbatim-report.md` ("gates green 1367 / smoke 0") are
  evidence-only from this sandbox but consistent with statically verifiable
  code+tests.

---

## 7. Prioritized recommendations

1. **P0 — fix the generator (W-01):** correct the `${X` interpolation,
   regenerate all 11 files, add a `php -l` sweep over
   `src/Schema/Generated/**` to `composer verify` (and/or narrow the phpstan
   exclude). Nothing else matters while committed code doesn't parse.
2. **P0 — authenticate /apiws (W-02):** ticket check at upgrade, RPC
   allowlist, per-peer account pin; correct the `RelayCommand` docblock.
3. **P0 — wire the orphaned suites (W-03/W-06):** add Store/Vault/Mirror/New
   testsuites; fix `VaultCommandTest` handler leak in the same pass.
4. **P1 — unblock the WIP merge (W-04/W-05/W-07):** add tf_accounts to
   `APP_OWNED_MIGRATIONS`; skip-if-no-dist in `TelegramWebControllerTest`;
   relocate `tests/Control/` under the Teleframe suite.
5. **P1 — security mediums:** RSA ≥2048 enforcement, tenant-scoped ACTIVE
   context, secret on raw TCP accept, atomic ticket redeem, WS max-frame cap.
6. **P2 — coverage debt:** `RelayPipeline` + Poll/Login/SchemaUpdate tests;
   coverage `<source>` config; fold AccountPoller/Queries/etc. into the new
   suites; add standalone-smoke to CI.
7. **P3 — doc contract refresh:** AGENTS.md paths/commands/modules (W-16,
   W-28–W-32); EntityParser rename (W-17); LOW hygiene items.

---

## 8. Non-interruption proof

- **Baseline:** `.ledger/baseline-status.txt` (captured 14:39, first command of
  the cycle, read-only) + `baseline-diff.txt`.
- **Re-capture (senior, end of Wave 2):** `git status --short` in
  `/home/me/Documents/projects/teleframe` → **MISMATCH vs baseline.** Delta:
  - **+3 modified not in baseline:** `src/Core/MTProto/Connection/MtprotoServerSession.php`,
    `src/Core/MTProto/Transport/VaultMtprotoAnswerer.php`,
    `tests/Core/MTProto/Transport/VaultMtprotoAnswererTest.php`.
  - **+18 ` D` deleted:** every tracked generated migration under
    `src/Laravel/Migrations/` (2026_09_14_* ×17 + 2026_09_20_000100_store);
    directory now holds only the 4 `APP_OWNED_MIGRATIONS` files.
  - **−1 untracked:** `src/Laravel/Migrations/2026_09_22_000100_create_tf_accounts_table.php`
    (present at baseline, now gone from disk).
- **Attribution:** every command this inspection issued against the main tree
  was read-only (`git status --short`, `git log`, `ls`, `diff` against the
  baseline file). No checkout, no write, no delete, no commit. The delta is
  the **other agent's concurrent work** — and its shape (Migrations dir wiped
  to the 4 allow-listed files, tf_accounts gone) is exactly the W-04
  `shipMigrations()` purge signature, i.e. live corroboration of the WIP
  HIGH-1 finding rather than any action by this inspection.
- **Sandbox discipline:** all writes confined to
  `/home/me/Documents/projects/teleframe-inspect` (this report,
  `.ledger/wave2-status.txt`); `vendor/` symlink untouched; worktree HEAD
  unchanged at `6de04a7e` on `inspection/2026-09-22-senior-test`.

---

*Findings legend: **[VERIFIED]** = senior first-hand spot-check (§1 a–f);
**[INHERITED]** = Wave-1 inspector evidence, reviewed and admitted.*

---

## Fix Status (2026-09-23)

**Audited by:** VERIFIER-V2 (opencode), worktree `teleframe-inspect` @ HEAD `6de04a7e`
post-Wave-2. Evidence lane: `.ledger/fix-fa.md` … `fix-fg.md` (gaps in the `fd`
lane reconstructed from the tree), `.ledger/fix-audit.md`, and the WIP-only
patch bundle `inspection-snapshot/fixes-for-main/` (10 patches + README).

Status legend: **FIXED-verified** = fix in this worktree's `src/` files + a
test file exists and passes (ran individually); **FIXED-nodirect** = fix is a
docs/config change, verified by read at the cited location (no test applies);
**WIP-PATCH** = the target file is WIP-only (absent from worktree HEAD), fix
delivered as a git patch in `inspection-snapshot/fixes-for-main/` against the
snapshot (= main tree today); **NOT-DONE** = not addressed (reason recorded).

| ID | Severity | Status | Evidence (test) | Agent |
| --- | --- | --- | --- | --- |
| W-01 | CRITICAL | FIXED-verified | `SchemaFixesW01Test` (4/3168 OK); 0 `${X` hits in 3140 generated files; `isIdentifier` guard `DtoGenerator.php:137,188,276` | fa |
| W-02 | HIGH | FIXED-verified | `RelayAuthW02Test` (4/16 OK); `WebSocketRelayServer` ticketValidator + `VaultMtprotoAnswerer` 6th arg | fb |
| W-03 | HIGH | FIXED-verified | suites `Store`/`Vault`/`Mirror`/`New` in `phpunit.xml.dist`; Store 135/324/1skip, Vault 8/32, Mirror 59/4228, New 3/6 — all OK | fd |
| W-04 | HIGH | FIXED-verified | `SchemaFixesW04Test` (4/9 OK) + `schemaRegenerator_test_regenerate_wipes_stale_outputs`; no `removeTree`; allow-list +6 incl. tf_accounts | fa |
| W-05 | HIGH | NOT-DONE | test file lives on the WIP/main-tree lane (`tests/Laravel/Http/TelegramWebControllerTest.php`, not in this worktree); main tree + `inspection-snapshot/` read-only here → cannot land `markTestSkipped` when `tgweb/dist` absent | fd (blocked) |
| W-06 | HIGH | FIXED-verified | `VaultCommandTest` (1/16 OK; full suite green — handler leak + stale `expectsTable` fixed, `tests.md` §2.9) | fd |
| W-07 | HIGH | WIP-PATCH | `fixes-fg-W07-phpunit-control-suite.patch` (+README) — dedicated `Control` suite; applies clean to snapshot | fg |
| W-08 | MED | FIXED-verified | `RelayRsaKeyW08Test` (3/5 OK); `ServerDhHandshake::MIN_RELAY_RSA_BITS=2048` + RelayCommand pre-bind check | fb |
| W-09 | MED | FIXED-verified | `AccountStateW09Test` (3/24 OK) + `RelaySwitchTest`; `scopeId()`/`switchFor()` + factory `?string $scope` (5th arg) | fe |
| W-10 | MED | FIXED-verified | `RelayTcpGuardW10Test` (6/19 OK); `RelayServer` AcceptToken/HMAC + loopback bind gate | fb |
| W-11 | MED | FIXED-verified | `RelayTicketBrokerW11Test` (3/8 OK); atomic Redis Lua GET+DEL `REDEEM_SCRIPT` | fb |
| W-12 | MED | WIP-PATCH | `W12-observe-int-scope.patch` (observe()) + `tests/Handler/ObserveApiTest.php` 2 new cases (README FIX-FE) | fe |
| W-13 | MED | WIP-PATCH | `fixes-fg-W13-observer-throwable-catch.patch` (catch `\Throwable`) | fg |
| W-14 | MED | WIP-PATCH | `fixes-fg-W14-scoped-boot-reset.patch` (`replayModelBoot` scoped to TfAccount) | fg |
| W-15 | MED | WIP-PATCH | `fixes-fg-W15-redact-redis-dsn.patch` (`redactDsn()` at both printf sites) | fg |
| W-16 | LOW | FIXED-nodirect | AGENTS.md Consumer row → `Http/Controllers/Dashboard/`, `Teleframe/Realtime/`, `DashboardRoutes.php:71-77` (read-verified) | ff |
| W-17 | LOW | FIXED-verified | `EntityParserW17Test` (7/32 OK); rename `EntityParser`→`MarkdownEntityParser` (staged) + shared CONTRACT docblock | fe |
| W-18 | LOW | FIXED-verified | **NEW `RelayPipelineTest`** (5/13 OK, added this audit) — onion order, rewrite, short-circuit | v2-audit |
| W-19 | LOW | NOT-DONE | Poll/LoginCommand need container + interactive `Laravel\Prompts` TTY (blocking loop); SchemaUpdateCommand dry-run spawns a subprocess regen that resolves through the vendor symlink to the pre-fix main tree (would re-emit W-01 `${X`) — testable only post-integration; `SchemaPipelineTest` already covers the shared audit machinery | fd→v2 (src-touch/TTY needed) |
| W-20 | LOW | NOT-DONE | `Schema/Mirror/*` (7) + `CodeWriter`/`TfMirrorModel` — zero refs in `tests/`; would need a new parse-invariant suite | fd |
| W-21 | LOW | NOT-DONE | `MtprotoChunkFetcher`, `Queries/UserQuery`, `Queries/DialogQuery` — zero refs | fd |
| W-22 | LOW | NOT-DONE | named classes (`AccountPoller`, `SchedulePublisher`, `UploadQueueContract`, `TfStore*`, `VaultConfig`) still lack direct tests; the W-03 suite wiring (the "fold in" part of the finding) IS done and passes | fd |
| W-23 | LOW | FIXED-nodirect | `<source><include>src</include></source>` in `phpunit.xml.dist` (coverage gate wired; report on demand) | fd |
| W-24 | LOW | FIXED-verified | `TransportW24Test` (7/31 OK); `StreamSocket` verify_peer+verify_peer_name default true, `TF_INSECURE_TLS` opt-out | fc |
| W-25 | LOW | FIXED-verified | `TransportW25Test` (8/26 OK); `WebSocketFrameCodec::MAX_FRAME_LENGTH` 16 MiB → close 1009 pre-buffer | fc |
| W-26 | LOW | FIXED-verified | `BackupW26Test` (10/37 OK) + updated `TelegramVaultTest`; sealed `TBMANIFEST1:` manifest, 0700 restore, symlink-proof writes | fc |
| W-27 | LOW | FIXED-nodirect | `teleframe.php:334-341` fail-fast note; `TelegramAccount.php:69-80` credential-cast docblock (read-verified) | ff |
| W-28 | LOW | FIXED-nodirect | AGENTS.md `More Teleframe` row → `src/Teleframe/Realtime/` (read-verified) | ff |
| W-29 | LOW | FIXED-nodirect | AGENTS.md `SessionData.php` single-file cell (read-verified) | ff |
| W-30 | LOW | FIXED-nodirect | AGENTS.md 17 commands listed (read-verified) | ff |
| W-31 | LOW | FIXED-nodirect | AGENTS.md `More Teleframe` + `More Laravel` rows (read-verified) | ff |
| W-32 | LOW | FIXED-nodirect | AGENTS.md tests/ coverage-based-mirror note (read-verified) | ff |
| W-33 | LOW | FIXED-nodirect | `composer.json` `scripts.verify` += `@smoke`; CI `run-tests.yml` standalone-smoke step; `php bin/standalone-smoke.php` exit 0 | fd |
| W-34 | LOW | FIXED-verified | **NEW `ZeroRegexW34Test`** (2/6 OK, added this audit) — scans `src/Core` + `src/Teleframe/Handler` (0 `preg_` hits) + pins phpstan allow-list | v2-audit |
| W-35 | LOW | NOT-DONE | `ParsedSignature`, `TelegramMethod` zero refs; RPC subclasses only indirect via `RpcExceptionResolverTest`; `UserScopeSchema` indirect via `TLRegistryTest` — no direct units | fd |
| W-36 | LOW | FIXED-verified | `LiveSessionAdapterTest` fsockopen timeout 3.0→1.0 (3/12 OK, skip-on-fail kept) — edited this audit | v2-audit |
| W-37 | LOW | WIP-PATCH | `fixes-fg-W37-verbatim-fullcopy-and-stub-name.patch` | fg |
| W-38 | LOW | WIP-PATCH | `fixes-fg-W38-build-tgweb-robust-inject.patch` (`relay_js_quote()` + anchor-grep exit 1) | fg |
| W-39 | LOW | WIP-PATCH | `fixes-fg-W39-0003-lazy-server-keys.patch` (every access point → `ensureRelayKey()`) | fg |
| W-40 | LOW | WIP-PATCH | `fixes-fg-W40-0003-collect-timing-guard.patch` (ordering docblock + `console.warn`) | fg |
| W-41 | LOW | WIP-PATCH | `fixes-fg-W41-301-cache-headers.patch` (`Cache-Control: no-store…` on 301) | fg |
| W-42 | MED | FIXED-verified | `DaemonAllFailedW42Test` (4/4 OK); `allFailed` docblocked + empty-roster guard `Daemon.php:192` | ff |
| W-43 | LOW | FIXED-verified | `SchemaFixesW43Test` (3/15 OK); `methods-botapi.json` `"layer": 229` stamped after `api` | fa |

**Counts:** FIXED-verified 27 · FIXED-nodirect 10 · WIP-PATCH 10 · NOT-DONE 6.

**Not-done (6) summary.** W-19, W-20, W-21, W-22, W-35 are test-debt
findings that would each need either src-touch (dependency injection into
Poll/Login/SchemaUpdate commands; the subprocess regen chain resolving through
the vendor symlink to the pre-fix main tree makes a SchemaUpdateCommand
dry-run test environment-unsafe here), or substantial new harnesses
(Mirror/CodeWriter decomposer invariants, MtprotoChunkFetcher + Ingest
Queries, thin value classes / RPC subclasses) — recorded honestly rather than
forced. W-22's suite-wiring half is live via W-03. W-05 is blocked by lane
ownership: the failing `TelegramWebControllerTest` exists only on the
WIP/main-tree lane and both that tree and `inspection-snapshot/` are
read-only to this audit; the one-line merge-time fix is
`markTestSkipped('tgweb bundle not built')` when `realpath(tgweb/dist) === false`
(pattern: `HotReloadLiveTest`).

**WIP-patch-bundle pointer:** `inspection-snapshot/fixes-for-main/` —
README.md (apply order, `git apply --3way`, prerequisites) + 10 patches
(W-07, W-12, W-13, W-14, W-15, W-37, W-38, W-39, W-40, W-41). All verified
present and documented; `git apply --check` was re-run by the lanes that
produced them against the reconstructed snapshot.

**Full-suite re-gate (this audit, worktree bootstrap `tests/bootstrap.php`):**
`phpunit` → **1644 tests / 24590 assertions / 10 skipped, OK** (was 1364
pre-fix); `phpstan` level 5 (src only) → **[OK] No errors**; `php
bin/standalone-smoke.php` → exit 0.
