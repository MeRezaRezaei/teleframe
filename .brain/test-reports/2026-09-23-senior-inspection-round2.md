# Senior Test Report — teleframe round-2 inspection (fresh weakness register + fix verification)

**Date:** 2026-09-23 · **Report:** consolidated synthesis of the round-2 registers
**Scope:** read-only round-2 scan of `main` @ `5e7e447c` by **6 parallel domain
inspectors** + fix wave (8 agents) + **full gates re-run post-fix @ `05e9f3a2`**
(`a3a4912a` "Fix round-2 inspection findings" + `05e9f3a2` evidence commit, both pushed).
**Sources:** `.ledger/round2/01-gates-hardrules.md` … `06-fixwave-review.md`
(registers top-to-bottom + appended FIXED/BLOCKED/accepted dispositions) and
`docs/evidence/2026-09-23-fixwave-{gates,smoke,regen,commit,round2-commit}.md`.
**Disposition rule:** every disposition traces to a named block in the ledgers
(FIXED/BLOCKED sections, Follow-up, Disposition notes, register verdicts); findings with
no disposition block are marked **NO-DISPOSITION (verify)** rather than silently swept.
Every finding ID was grepped across `docs/` + `.ledger/` for stray dispositions (none
exist outside the six ledgers); open/closed state spot-verified first-hand at `05e9f3a2`.
Synthesis pass was read-only (file reads + `git log/show/status`); this report is the
only file written, not committed.

---

## 1. Executive summary

**Verdict: SHIPPABLE — re-gate clean.** The fresh round-2 scan found **0 CRITICAL**;
all **3 HIGH** findings carry explicit **FIXED** dispositions; every gate is green at
`05e9f3a2` (1776 tests / 29572 assertions / phpstan level 5 clean, smoke, Pg track,
regen idempotence, migrations preserved, `php -l` clean). Ship-blocking count: **0**.

**Register totals: 0 CRITICAL · 3 HIGH · 9 MEDIUM · 21 LOW (+1 INFO) = 34 findings.**

**HIGH dispositions (all explicit):**

| ID | Finding | Disposition FINAL |
| --- | --- | --- |
| R2-TC-01 | MigrationGenerator FK-budget test permanently dead; references undefined `MigrationGenerator::FK_BUCKET_SIZE` (latent fatal if skip ever lifted) | **FIXED** — ledger 04 Disposition: test rewritten to assert real FK behavior (`test_fk_migrations_are_not_emitted`), undefined constant removed; 10 tests / 73 assertions / 0 skipped |
| R2-TC-02 | Real `AwsSdkS3Gateway` (swallow-`Throwable`→false, missing-SDK throw) had zero direct tests — only the fake was exercised | **FIXED** — ledger 04 Disposition: new `AwsSdkS3GatewayTest` (9 tests) + `withClient(S3Client)` seam via SDK `MockHandler`, offline; **sub-branch missing-SDK `class_exists` gate = env-blocked** (aws/aws-sdk-php always loaded as dev dep — cannot read false in test env) |
| R2-WH-1 | `ReadOnlyVaultDispatch` prefix-allowlists `help.` — six state-changing `help.*` methods (editUserInfo, saveAppLog, …) pass a read-only scope and reach vault dispatch | **FIXED** — ledger 05 Disposition: `help.` dropped from `READ_ONLY_PREFIXES`, 19 catalog `help.get*` reads listed by exact name, 6 writes refused; 12 tests / 44 assertions, phpstan clean |

**Disposition tally (final):** FIXED 8 · FIXED-as-non-issue 1 · BLOCKED 3 ·
ACCEPTED-DEBT 21 · INFORMATIONAL 1 = 34 — **0 NO-DISPOSITION remaining.**
(Verification pass closed the prior 11 NO-DISPOSITION items: 10 ACCEPTED-DEBT +
1 BLOCKED; the INFO item was closed INFORMATIONAL.)

---

## 2. Gates (post-fix, `05e9f3a2`)

| Gate | Command | Result | Evidence | Notes |
| --- | --- | --- | --- | --- |
| composer verify (phpunit + phpstan) | `composer verify` | **PASS (exit 0)** | `docs/evidence/2026-09-23-fixwave-round2-commit.md` | `Tests: 1776, Assertions: 29572, Skipped: 10`; phpstan level 5 `[OK] No errors` (540/540). An intermediate run (12:38, `fixwave-gates.md`) exited 1 on one phpstan error — orphan `@param $entries`, `MirrorCatalog.php:21` — from a transient working-tree state; not present at `5e7e447c` nor HEAD (`git diff 5e7e447c..HEAD` on the file is empty), resolved before the final green run |
| standalone smoke | `php bin/standalone-smoke.php` | **PASS (exit 0)** | `fixwave-smoke.md` + `fixwave-round2-commit.md` | 50/50 modules plain-PHP-constructible (`fixwave-smoke`); re-run green post-round-2-fix incl. `ReadOnlyVaultDispatch`, `Obfuscated2Codec`, `ServerDhHandshake`, relay/control seam |
| Pg truth track | `TELEFRAME_PG=1 vendor/bin/phpunit tests/Pg` | **RUN, PASS (exit 0)** | `fixwave-round2-commit.md` | `OK (11 tests, 144 assertions)`; benign PG collation-mismatch warnings only |
| Regen idempotence | `php bin/regenerate --ship` ×2 | **PASS (run1 == run2)** | `fixwave-regen.md` | both runs exit 0; status/diff vs baseline **EMPTY**; manifest hash `0b5d3c1aa3d0` both runs; same diffstat |
| Migrations preserved | (same regen gate) | **PASS — 24 preserved** | `fixwave-regen.md` | 24 hand-authored migrations untouched (incl. `2026_09_22_…_tf_accounts_table.php`), none `@generated`, `shipped: 0 curated migrations` both runs |
| `php -l` on regenerated DTOs | per-file lint ×3 | **PASS (3/3)** | `fixwave-regen.md` | `TlMessage.php`, `TlChat.php`, `TlUserFactory.php` — "No syntax errors detected" |
| Live gates (e2e/credentials) | — | **NOT RUN** | contract | opt-in, never part of CI |

Progression: round-1 gates 1364 tests / 16563 assertions → round-2 scan @ `5e7e447c`
1758 / 29493 → final @ `05e9f3a2` **1776 / 29572**, phpstan clean throughout the final run.

---

## 3. Fresh weakness register (severity-ranked, all 34 findings)

### CRITICAL — 0 findings

None.

### HIGH — 3 findings (all dispositioned)

**R2-TC-01 · HIGH — dead FK-budget test with undefined-constant landmine**
*Source: inspector 04 (test coverage)*
- **Evidence:** `tests/Schema/MigrationGeneratorTest.php:61-76` — `generate()` can only
  emit the 11 domain tables + `tf_routes`, `stats()` hardcodes `fk_count => 0`
  (`MigrationGenerator.php:53-75,80`), and `rg FK_BUCKET src` → **NO MATCH**: the
  referenced `MigrationGenerator::FK_BUCKET_SIZE` does not exist. The test always hits
  `markTestSkipped('No FK migration files in mini.tl fixture')` and would fatal on the
  undefined constant if the skip were lifted — this was the one jump in the 11-test
  skip budget hiding production logic.
- **Disposition FINAL: FIXED** — ledger `.ledger/round2/04-test-coverage.md`
  ("Disposition — R2-TC-01 (2026-09-23)"): honest second path taken — FK migrations do
  not exist by design, dead test rewritten as `test_fk_migrations_are_not_emitted`
  asserting real behavior, undefined-constant landmine removed;
  file → **OK (10 tests, 73 assertions, 0 skipped)**, `php -l` clean, phpstan clean.

**R2-TC-02 · HIGH — real S3 gateway untested (only the fake was covered)**
*Source: inspector 04 (test coverage)*
- **Evidence:** `src/Laravel/Store/AwsSdkS3Gateway.php` (98 lines) — `get()` swallows
  every `Throwable` → `false`, `client()` throws on missing SDK; no test referenced
  `AwsSdkS3Gateway`/`S3GatewayContract` outside `MinioHotCacheTest`, which drives the
  in-memory `FakeS3Gateway` — so the real gateway's mask-error and lazy-SDK branches
  never executed.
- **Disposition FINAL: FIXED** — ledger 04 ("R2-TC-02 — DISPOSITION: FIXED"): new
  `tests/Laravel/Store/AwsSdkS3GatewayTest.php` (9 tests, 11 assertions; 20/50 with the
  suite) driving a real `S3Client` bound to the SDK's `Aws\MockHandler` (offline, zero
  network) through a new `withClient(S3Client)` test seam
  (`AwsSdkS3Gateway.php`, phpstan level-5 clean, production default unchanged).
  Covers put/get roundtrip, miss→false, swallowed-`AwsException`→false, writes NOT
  masked, 3-page list pagination, empty bucket.
  **Sub-branch FINAL: env-blocked** — the missing-SDK `class_exists` gate cannot read
  false inside the test env because `aws/aws-sdk-php` ships loaded as a dev dependency
  (ledger 04, same block).

**R2-WH-1 · HIGH — read-only scope bypass via `help.` prefix allow-list**
*Source: inspector 05 (web/HTTP + relay surface)*
- **Evidence:** `src/Laravel/Services/ReadOnlyVaultDispatch.php:41-48` prefix-whitelisted
  the whole `help.` namespace, yet the Layer-229 catalog carries six state-changing
  methods under it (`help.editUserInfo`, `help.saveAppLog`, `help.setBotUpdatesStatus`,
  `help.acceptTermsOfService`, `help.hidePromoData`, `help.dismissSuggestion`) — they
  passed the gate and reached vault dispatch (`VaultMtprotoAnswerer.php:243-267` only
  intercepts `auth.*`/`users.getUsers`/`account.*`/`ping*`; everything else falls
  through to `ReadOnlyVaultDispatch`-wrapped `RelayVaultTerminalFactory::dispatch`).
  Violates the class's own contract ("Namespaces that also carry writes are never
  prefix-whitelisted whole", `:22-24`). Any dashboard user with a Laravel session
  (`ScopeTelegramReadOnly`) could drive state changes against the vault account.
- **Disposition FINAL: FIXED** — ledger `.ledger/round2/05-web-http.md`
  ("R2-WH-1 · FIXED — `help.` prefix removed; only exact `help.get*` read shapes listed"):
  `help.` dropped from `READ_ONLY_PREFIXES`; all 19 catalog `help.get*` reads added to
  `READ_ONLY_METHODS` as exact names (verified against `methods-mtproto.json`); the 6
  write methods are NOT listed → refused in read-only scope; docblock states the
  help-vs-contacts precedent. Tests: new
  `test_help_namespace_read_shapes_pass_and_writes_are_refused` +
  `test_messages_search_read_shape_passes_through` → **12 tests / 44 assertions OK**,
  `php -l` clean, phpstan level 5 clean. Re-verified at HEAD `05e9f3a2`.

### MEDIUM — 9 findings

| ID | Finding — one-line evidence | Disposition FINAL |
| --- | --- | --- |
| R2-MS-1 | `ServerDhHandshake` issues the same fixed 21-bit semiprime `101·65537` on **every** `req_pq` — sham factorization proof, wire-level spec violation observable by any client (`ServerDhHandshake.php:53-55,142`) | **FIXED** — ledger 02 Disposition ("real, not a false positive"): `freshPq()` draws two random 32-bit primes per handshake (62–64-bit product, `:137,160-166`), constants removed, `p*q === pq` check retained; new test asserts pq differs across handshakes / not `[101,65537]` / 62–64 bits / factorizes — Crypto 13 tests OK. Verified: consts absent at HEAD |
| R2-MS-3 | `Obfuscated2Codec` doc promises header sanity rules (no leading `0xef`, no all-zero window, no plain-transport marker collision) but `parseHeader()` enforced only length + decrypted tag (`Obfuscated2Codec.php:15-24` vs `:76-128`) | **FIXED** — ledger 02 Disposition: three guards + `FORBIDDEN_PREFIXES` (`:69-77,105-125`) throw `Obfuscated2Exception` before key derivation (caught, connection dropped); GramJS-shaped compat preserved; 3 new rejection tests → Transport **61 tests / 425 assertions OK**, phpstan clean |
| R2-AR-1 | New top-level `src/Teleframe/AccountLifecycle/` (4 classes, wired into `DaemonCommand`/`TfAccount`) absent from AGENTS.md — grep count 0 (added same-day, 5bc1ab3e) | **FIXED** — ledger 03 Follow-up: documented in AGENTS.md Consumer modules row. Verified at HEAD (AGENTS.md:18) |
| R2-TC-03 | `AccountRouteSeeder` (74 lines: `seed()` catch-all routing row + cache refresh, `forget()`) — zero refs in `tests/` (`src/Teleframe/Ingest/AccountRouteSeeder.php`) | **ACCEPTED-DEBT** (coverage debt — plain-testable seeder, but the routing row is exercised end-to-end by Ingest suites; no behavioral gap; direct unit test deferred to a future coverage pass; ledger 04 Disposition) |
| R2-TC-04 | Raw Redis bus contract (6 cases) skips on local NOAUTH — `LaravelRedisAdapterTest` (predis + phpredis) never authenticates; the `tg:stream:updates` control-plane contract is red-on-local / unexercised | **BLOCKED** (env-blocked — needs test redis credentials or an unauthenticated loopback redis instance; an environment/config change outside test code; block reason stands; ledger 04 Disposition) |
| R2-TC-05 | `StorageMedia::readFromDisk` chunked streaming (`is_big`/`total_parts`) + error paths (missing file → `InvalidArgumentException`, unreadable → `RuntimeException`) — zero test refs (`src/Laravel/Media/StorageMedia.php`) | **ACCEPTED-DEBT** (coverage debt — needs a Laravel disk/Flysystem harness that doesn't exist yet; error paths are fail-loud so silent-regression risk is low; deferred; ledger 04 Disposition) |
| R2-TC-06 | `RegenerateCommand` is the only 1-of-17 console commands with zero test references — option plumbing (`--force/--ship/--prune`) and `shipDial()` config fallback untested (`src/Laravel/Console/RegenerateCommand.php:66-74`) | **ACCEPTED-DEBT** (coverage debt — underlying `SchemaRegenerator` is heavily tested; only option plumbing/fallback unexercised; wrapper test deferred; ledger 04 Disposition) |
| R2-FR-1 | The fix wave's new `assertInvariants()` reject path was covered **accept-only** (`assertTrue(true)` at `MirrorCoreCoverageTest.php:134`) — the guard could regress to a no-op and stay green | **FIXED** — ledger 06 Disposition: two reject fixtures (empty first col; `'1:N child'` first col) asserting the actual throw from `fromEntries()` + a natural-key accept fixture → suite **17 tests / 59 assertions OK**, `php -l` clean |
| R2-FR-2 | `TfStore*::unguard()` without `reguard()` leaked Eloquent's process-global `static::$unguarded` to every later suite — mass-assignment protection silently disabled | **FIXED** — ledger 06 Disposition: `try/finally` `reguard()` scoped to model construction (`StoreVaultDaemonCoverageTest.php:261-283,290-309`) + `tearDown()` regression guard asserting `Model::isUnguarded() === false` (`:42-45`); verified 14/45 + mixed 189/482 leak-free. Verified tearDown at HEAD |

### LOW — 21 findings

| ID | Finding — one-line evidence | Disposition FINAL |
| --- | --- | --- |
| R2-HR-1 | MirrorCatalog relaxation verdict'd acceptable; residual = exact-string `'1:N child'` compare can silently drift from the single producer `MirrorFieldDecomposer.php:65` (`MirrorCatalog.php:99`) | **accepted-debt** — ledger 01: register verdict **"ACCEPTABLE"** (relaxation correct, old name-rule was dead code); residual shared-constant recommendation open at HEAD (literal string still at `:99`, no `VECTOR_CHILD_SHAPE`) |
| R2-HR-2 | Exception message promises "first base column must be an identity (scalar/peer)" while the predicate correctly admits `FK→…` — message lies to a debugging human (`MirrorCatalog.php:99-101`) | **ACCEPTED-DEBT** (cosmetic message wording — no functional risk, FK-keyed catalogs never hit the branch; deferred to the MirrorCatalog cosmetic batch; ledger 01 Disposition) |
| R2-MS-2 | DH exponents drawn as uniform `random_bytes(256)` with no `[2, p-2]` floor/ceiling and no spec upper-range bias (`AuthKeyFactory.php:245`, `ServerDhHandshake.php:214`) | **accepted-debt (untouched)** — ledger 02 Disposition note: *"R2-MS-2 / R2-MS-4..9 (LOW/INFO) remain untouched — not part of this disposition"*; verified open at HEAD |
| R2-MS-4 | Client DH never asserts `server_nonce` is 16 bytes after resPQ — malformed length flows into `tmpAesKey`/`tmpAesIv` and every later `hash_equals` echo self-matches (`AuthKeyFactory.php:166`) | **accepted-debt (untouched)** — same ledger 02 note; verified open at HEAD (`:166` no length check) |
| R2-MS-5 | `decryptPacket` checks message_id positive/future-only, but no per-session monotonicity or `seq_no` parity — captured authenticated packet can be re-delivered into a fresh session (bounded impact: hardening gap) (`PacketCodec.php:146-158`) | **accepted-debt (untouched)** — same ledger 02 note; verified open at HEAD |
| R2-MS-6 | HTTP CONNECT proxy response accumulated with no size cap or in-loop deadline — malicious/misconfigured proxy can stream indefinitely (`StreamSocket.php` `readProxyHead`, `:403-415`) | **accepted-debt (untouched)** — same ledger 02 note; verified open at HEAD (loop has no cap) |
| R2-MS-7 | AGENTS.md claims a proxy entry missing host/port "falls back to direct"; code correctly **throws** (`StreamSocket.php:165-169`) — doc describes the credential-leak behavior code deliberately avoids | **accepted-debt (untouched)** — same ledger 02 note; verified open at HEAD (AGENTS.md:91 still says "falls back to direct") |
| R2-MS-8 | 2FA SRP never aborts when derived shared-secret input `diff ≡ 0` (⇒ S=0 ⇒ K public constant); `g` range unchecked — hardening-only inside an authenticated session (`PasswordCalculator.php:83-91`) | **accepted-debt (untouched)** — same ledger 02 note; verified open at HEAD |
| R2-AR-2 | AGENTS.md Message row lists `EntityParser`, but the class lives at `src/Core/Entities/EntityParser.php` (moved 2026-09-06); Message row should list `MarkdownEntityParser` | **accepted-debt** — ledger 03 Follow-up: *"accepted documentation debt for now — not fixed this pass"*; verified: row still lists EntityParser at HEAD |
| R2-AR-3 | `src/Core/{Contracts,Passport,Support,Types}` classes (sinks, passport crypto, input DTOs, support utils) absent from the AGENTS.md single-package table — incomplete layer map | **accepted-debt** — ledger 03 Follow-up (same block): *accepted documentation debt for now*; verified: no Core sub-namespace row at HEAD |
| R2-TC-07 | Locator drift: `tests/Core/Wire/*` and `tests/New/` don't mirror `src/` (classes moved to `src/Core/MTProto/…` / Ingest) — coverage itself real and strong, no behavioral gap | **ACCEPTED-DEBT** (cosmetic locator drift — coverage real and strong, only directory names lag; rename deferred; ledger 04 Disposition) |
| R2-TC-08 | Named-gap recheck: all six prior fix-wave targets (AccountWorker, Daemon, VaultConfig, TLSignatureParser, TLRegistry, StoreService) now have direct, non-partial tests; residual names (`TgUser`, `StageFlowException`) trivial-value only | **FIXED-as-non-issue** — register's own recheck verdict (04 §R2-TC-08): six targets covered, two residuals with trivial reasons |
| R2-WH-2 | W-10's TCP-secret refusal guards only `--socket=tcp` (`RelayCommand.php:130-136`); a non-loopback `websocket` bind with `vault_terminal.enabled=false` is an unauthenticated RFC6455+obfuscated2 byte-proxy (`WebSocketRelayServer.php:53-119`) | **BLOCKED (accepted by design)** — ledger 05 DISPOSITIONS: misconfiguration-driven (default `listen_host` = loopback `RelayCommand.php:119`, double opt-in); live evidence binds only `ws://127.0.0.1:8767/apiws` with vault-terminal (W-02 ticket gate closes the documented non-loopback path); parallel hardening item, escalate only if a non-loopback ws deploy is ever supported |
| R2-WH-3 | Allow-list entry `messages.getSearch` is not a schema method (catalog primitive is `messages.search`) — legit reads refused fail-closed in read-only scope (availability/UX, not a bypass) (`ReadOnlyVaultDispatch.php:62`) | **BLOCKED** — ledger 05: *"being fixed by a separate agent, file already edited… Re-verify at merge"* (collision avoidance). Re-verified at HEAD `05e9f3a2`: `messages.search` present (`ReadOnlyVaultDispatch.php:67` with `R2-WH-3` comment) → substantively resolved alongside the R2-WH-1 edit |
| R2-FR-3 | Relaxed invariant predicate is exact-string `'1:N child'` + `base[0]`-local → silent-accepts shape variants / identity-at-position-1; docblock claims scalar/peer while code admits `FK→` (`MirrorCatalog.php:84-105`) | **accepted-debt** — ledger 06 "MirrorCatalog relaxation — verdict": **"Acceptable as committed; tighten the docs and add the negative fixtures"** (negative fixtures landed via R2-FR-1; docblock/message tighten still open at HEAD) |
| R2-FR-4 | `fromEntries()` entry-shape `@param` was removed (not `load()`'s) — the `$entries` structure is now documented nowhere (`MirrorCatalog.php:32`) | **accepted-debt** — ledger 06 verdict names R2-FR-4 explicitly (*"fromEntries lost its shape doc"*) under **"Acceptable as committed"**; still no docblock at HEAD (`:32`). (The intermediate orphan-`@param` phpstan error from `fixwave-gates.md` is not present at HEAD) |
| R2-FR-5 | Dry-run coverage asserts exit 0 + "repo untouched" + layer regex `\d+` — a silent EMPTY/GARBAGE regeneration (exit 0, layer 0) would pass both tests (`ConsoleCommandsCoverageTest.php:135-171`) | **ACCEPTED-DEBT** (test-strength debt — existing assertions are genuine; silent-EMPTY regen would surface in the regen idempotence gate anyway; strengthening deferred; ledger 06 Disposition) |
| R2-FR-6 | tgweb skip gate skips the **entire** /tg suite when `tgweb/dist` is absent — on CI that includes dist-agnostic route logic incl. the security-adjacent directory-traversal 404 check (`TelegramWebControllerTest.php:40-42`) | **ACCEPTED-DEBT** (CI skip-gate debt — skip condition is correct, suite runs 7/7 with dist locally incl. traversal check; CI-only gap; split deferred; ledger 06 Disposition) |
| R2-FR-7 | `assertInvariants()` now runs on every production `load()` — a future bad catalog fail-stops `ingest`/`ingest:gate` at runtime instead of surfacing in a regen/test gate (`MirrorCatalog.php:44`, `IngestGateCommand.php:70`, `MirrorIngesterFactory.php:52`) | **ACCEPTED-DEBT** (runtime-coupling debt — fail-fast at ingest start is defensible; regen-gate catalog check still absent, deferred to the MirrorCatalog cosmetic batch; ledger 06 Disposition) |
| R2-FR-8 | Cosmetic always-true / redundant assertions: `assertTrue(true)` (`MirrorCoreCoverageTest.php:134`), redundant `'#'` string assert (`ParsedSignatureUserScopeTest.php:72`) | **ACCEPTED-DEBT** (cosmetic assertion debt — harmless no-ops; suite teeth come from the R2-FR-1 reject fixtures; drop deferred; ledger 06 Disposition) |
| R2-FR-9 | Secondary global-state leaks: Capsule's Eloquent connection resolver left installed (`IngestQueryCoverageTest.php:133-134`); `default_account` config reset after assertion, not in `finally` — thrown assert leaks it (`StoreVaultDaemonCoverageTest.php:107-111`) | **ACCEPTED-DEBT** (latent global-state debt — both leaks latent-only per register's own analysis; current suite ordering safe; hardening deferred; ledger 06 Disposition) |

### INFO — 1 finding

| ID | Finding — one-line evidence | Disposition FINAL |
| --- | --- | --- |
| R2-MS-9 | resPQ nonce echo compared with `!==` instead of `hash_equals` — nonce travels cleartext so a timing leak has no practical value; style deviation only (`AuthKeyFactory.php:163`) | **INFORMATIONAL (closed)** — style-only deviation with no practical impact (cleartext nonce; all digest compares already use `hash_equals`); no action required (ledger 02 Disposition) |

**Register roll-up (final):** FIXED 8 (MS-1, MS-3, AR-1, TC-01, TC-02, WH-1, FR-1, FR-2) ·
FIXED-as-non-issue 1 (TC-08) · BLOCKED 3 (WH-2, WH-3, TC-04) · ACCEPTED-DEBT 21
(HR-1, HR-2, MS-2, MS-4..8, AR-2, AR-3, TC-03, TC-05, TC-06, TC-07, FR-3..9) ·
INFORMATIONAL 1 (MS-9) = **34**. **0 NO-DISPOSITION remaining.**
The verification pass closed the 11 outstanding items: **FIXED 0 / ACCEPTED-DEBT 10 /
BLOCKED 1** (TC-03, TC-05, TC-06, TC-07, HR-2, FR-5, FR-6, FR-7, FR-8, FR-9 →
ACCEPTED-DEBT; TC-04 → BLOCKED), plus MS-9 → INFORMATIONAL (closed).

---

## 4. Round-1 vs round-2 comparison

**Base change.** Round 1 (2026-09-22, `6de04a7e` + WIP lane) produced 43 findings
(1 CRITICAL · 6 HIGH · 16 MEDIUM · 20 LOW) and the verdict "NOT SHIPPABLE — fix, then
re-gate". Round 2 scans a post-fix `main`: all 7 round-1 ship-blockers are closed and
independently re-confirmed here — W-01 invalid generated PHP (`php -l` PASS, phpstan
`[OK]`), W-02 `/apiws` unauthenticated (ledger 05 CLEAN: *"/apiws ticket gate (W-02
held)"*, upgrade → 401 before 101, `ticketRequired=true`), W-03 orphan suites (1776
tests now include Store/Vault/Mirror/New), W-04 `tf_accounts` purge (24 migrations
survive `regenerate --ship` ×2), W-05 tgweb CI-red (skip gate present),
W-06 `VaultCommandTest` (green), W-07 `tests/Control` suite-less (landed in `5bc1ab3e`).
Test corpus grew 1364 → 1644 (round-1 re-gate) → 1758 (round-2 scan) → **1776**
(final), assertions 16563 → 29493 → **29572**.

**What the fresh round-2 scan added that round 1 missed:**

- **R2-WH-1 (HIGH) — read-only bypass on the NEW Cycle-6 feature.** A regression the
  round-1 scan *could not see*: `ReadOnlyVaultDispatch` is part of the post-round-1
  read-only vault scoping lane (`76d0fc38`/`5bc1ab3e` auth shim + daemon
  auto-registration), i.e. code that did not exist when round 1 ran. Round 1's nearest
  finding (W-02) was transport-layer `/apiws` authentication — a different layer; the
  *method-level* `help.*` write-through inside an otherwise-correct read-only scope is a
  purely round-2 catch, found by cross-referencing the allow-list against the
  Layer-229 catalog's state-changing `help.*` methods.
- **R2-MS-1 (MEDIUM) — DH pq constant, pre-existing but never previously caught.**
  `ServerDhHandshake` has always issued the fixed `101·65537` semiprime, and round 1's
  security inspector explicitly passed `ServerDhHandshake` as "spec-correct" in its
  strengths list — missing a **wire-level spec violation** (no per-handshake pq ⇒ no
  factorization/proof-of-work) that any client can observe. Round 2's crypto inspector
  caught it; the fix wave replaced it with fresh random 62–64-bit semiprimes per
  handshake and added a differential test.
- **A new domain round 1 had no counterpart for:** inspector 06 reviewed *the round-1
  fix wave itself* (`5e7e447c`) for newly-introduced weaknesses — surfacing 2 MEDIUM
  (R2-FR-1 accept-only invariant coverage; R2-FR-2 `unguard()` process-global leak) and
  7 LOW — both MEDIUMs fixed before round-2 gates.
- **Other round-2-only catches:** the dead FK-budget test with an undefined-constant
  latent fatal (R2-TC-01, HIGH), the untested real S3 gateway (R2-TC-02, HIGH),
  Obfuscated2 header rules documented but unenforced (R2-MS-3, FIXED), AccountLifecycle
  module undocumented (R2-AR-1, FIXED), and the whole test-hygiene set (TC-03..06) that
  only became visible once the orphan suites from W-03 were wired in.

**Disposition coverage.** Round 1's fix audit closed all 43 findings with explicit
statuses (FIXED-verified / FIXED-nodirect / WIP-PATCH / NOT-DONE). Round 2's registers
initially carried dispositions for 23 of 34; the verification pass (this revision)
closed the remaining **11** — 10 ACCEPTED-DEBT + 1 BLOCKED (TC-04) — and closed the
INFO item INFORMATIONAL. **All 34 findings now have a final disposition.**

---

## 5. Methods

1. **Six parallel domain inspectors** — read-only scans of `main` @ `5e7e447c`, one
   register each in `.ledger/round2/`:
   `01` gates + hard rules (zero-regex, credentials, generated markers, wire keys,
   MirrorCatalog invariant) · `02` MTProto crypto + transport security
   (`Crypto/`, `Connection/`, `Transport/`, `SessionData`) · `03` architecture vs
   AGENTS.md + layer invariants · `04` test coverage + suite health · `05` web/HTTP +
   relay surface (vault terminal, `/apiws` gate, read-only dispatch, controllers) ·
   `06` fix-wave self-review (commit `5e7e447c` for new weaknesses it introduced).
2. **Fix wave — 8 agents** — appended FIXED/BLOCKED/accepted dispositions into the same
   ledgers; code + tests landed in `a3a4912a` ("Fix round-2 inspection findings",
   19 files, +1453/−67: read-only dispatch, migration-generator test, S3 gateway seam,
   unguard balance, invariant reject tests, obfuscated2 header guards, fresh-DH-pq,
   AGENTS.md row) and `05e9f3a2` (round-2 gate evidence); both pushed to `origin/main`.
3. **Gates re-run post-fix** — `composer verify`, standalone smoke, Pg truth track,
   regen idempotence ×2 + migration preservation + `php -l` on regenerated DTOs, all
   recorded in `docs/evidence/2026-09-23-fixwave-{gates,smoke,regen,commit,round2-commit}.md`.
4. **Synthesis pass (this report)** — all six ledgers read top-to-bottom; every finding
   ID grepped across `docs/` + `.ledger/` (stray dispositions: none outside the
   ledgers); disposition state re-verified first-hand at `05e9f3a2` (`MirrorCatalog`
   literals/message, `ReadOnlyVaultDispatch` allow-list, `ServerDhHandshake` pq,
   `Obfuscated2Codec` guards, `StreamSocket::readProxyHead`, `AuthKeyFactory`,
   `PacketCodec`, `PasswordCalculator`, `AGENTS.md` rows, `TelegramWebControllerTest`
   skip gate, `ConsoleCommandsCoverageTest` layer regex, test-presence greps for
   AccountRouteSeeder/StorageMedia/RegenerateCommand, `git show --stat a3a4912a`).

---

## 6. Prioritized recommendations (≤8)

1. **NO-DISPOSITION items — CLOSED in the verification pass (this report).** All 34
   findings now carry a final disposition: the 4 MEDIUM coverage gaps
   (R2-TC-03/05/06 → ACCEPTED-DEBT, R2-TC-04 → BLOCKED/env) and the 7 LOW
   hygiene items (R2-HR-2, R2-TC-07, R2-FR-5…9 → ACCEPTED-DEBT) were dispositioned
   in the ledgers; the INFO item (R2-MS-9) closed INFORMATIONAL. Only **pending
   action** items from here are the accepted-debt batches below (recs #2, #6, #7, #8).
2. **Accepted documentation debt (as ruled in ledger 03):** land R2-AR-2 (move
   `EntityParser` to a Core `Entities/` cell; Message row keeps
   `MessageFactory/MessageCompiler/MarkdownEntityParser`) and R2-AR-3 (add a "More
   Core" row covering `Entities/`, `Types/`, `Passport/`, `Contracts/`, `Support/`) in
   the next docs pass — explicitly accepted as debt, not defects. Fold in R2-MS-7's
   AGENTS.md proxy line, which still claims fallback-to-direct while the code throws.
3. **R2-TC-02 missing-SDK sub-branch is env-blocked — leave it:** `aws/aws-sdk-php`
   always ships loaded as a dev dependency, so the `class_exists` gate can never read
   false in the test env. Document the contract (docblock) rather than faking the
   environment; the rest of the gateway is now covered by the MockHandler suite.
4. **R2-WH-2 accepted-LOW rationale (ledger 05):** exposure is misconfiguration-driven —
   default `listen_host` is loopback, a non-loopback `websocket` bind requires a double
   opt-in, live evidence binds only `127.0.0.1` with the W-02 ticket gate, and the
   documented non-loopback path (vault-terminal mode) is already ticket-closed. Keep it
   as parallel hardening to W-10's TCP guard; escalate to an enforced refusal only if a
   non-loopback websocket deploy is ever actually supported.
5. **Re-verify the BLOCKED pair at merge hygiene:** R2-WH-3's separate-agent edit is
   already present at HEAD (`messages.search`, `ReadOnlyVaultDispatch.php:67`) — its
   BLOCKED status can be retired; R2-TC-04 remains **env-blocked** (provide CI/test
   redis credentials or an unauthenticated loopback redis so the six `tg:stream:updates`
   bus-contract cases actually run).
6. **Deferred MTProto LOW hardening (R2-MS-2/4/5/6/8/9 — ledger 02 notes them
   "remain untouched"; all verified open at HEAD):** batch one wire-hardening pass —
   DH exponent bounds (`1 < b < p-1` + upper-range bias), `server_nonce` length-16
   assert, per-session message_id/seq_no monotonicity, ~64 KiB CONNECT response cap,
   SRP `S ≠ 0` / `2 ≤ g < p` guards, nonce echo via `hash_equals`.
7. **MirrorCatalog cosmetic/doc batch (R2-HR-1 residual, R2-HR-2, R2-FR-3/4):** extract
   a shared `VECTOR_CHILD_SHAPE` constant used by producer and predicate, reword the
   exception message to "scalar/peer/FK→", strengthen the identity docblock, and re-add
   the `fromEntries()` entry-shape `@param` — all doc/string-only, no behavior change.
8. **Test-hygiene LOWs (R2-FR-5…9):** assert the dry-run layer equals the committed
   manifest layer (not `\d+`) with non-empty `methods` arrays; split
   `TelegramWebControllerTest` so dist-agnostic route + directory-traversal tests still
   run on CI when `tgweb/dist` is absent; confirm the regen gate exercises
   `MirrorCatalog::load()` (FR-7 — currently `bin/` never touches the catalog); drop
   `assertTrue(true)`; restore the Capsule connection resolver and move the
   `default_account` reset into `finally`.
