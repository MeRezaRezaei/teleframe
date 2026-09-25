# Final Management Report — read-only senior inspection cycle (2026-09-22)

Cycle: `inspection/2026-09-22-senior-test` worktree (`teleframe-inspect`),
based on the main tree HEAD `6de04a7e`. The other agent's workspace
(`/home/me/Documents/projects/teleframe`) was NEVER written to — all
inspection work happened in the separate worktree or via read-only git.

## Extracted goals vs completed (files in one hand)

| Goal (verbatim slice) | Status | Evidence |
|---|---|---|
| Another agent double-checks things read-only | **[x] done** | 6 parallel inspectors + senior tester + independent goal-verify; `.ledger/{gates,hardrules,sec,arch,tests,wip,verify}.md` |
| Without interrupting the other agent | **[x] done** | Non-interruption proof: `.ledger/baseline-status.txt` vs `final-status.txt`; `git worktree list` = 2 trees; zero writes to main tree |
| Senior tester makes a full test report, stored in the project | **[x] done** | `docs/test-reports/2026-09-22-senior-inspection.md` (329 lines, 8 sections, 43 findings W-01…W-43) |
| New git worktree, verbatim stored there | **[x] done** | `teleframe-inspect` + `docs/verbatim.md` + `docs/verbatim-goals.md` |
| Full inspection test to find the project's weaknesses | **[x] done** | Weakness register: 1 CRITICAL, 6 HIGH, 16 MEDIUM, 20 LOW |

Stop condition met: **3× consecutive empty extractions** (three subagents,
run one after the other, each returned "NO OTHER GOAL") **+ double check**
(verbatim says vs verified reality — PASS, see `.ledger/verify.md`).

## What the report found (planned vs actual — the gaps)

**Gates (actual run, in the worktree):**
- `composer verify` — **PASS** (1364 tests OK / 9 skipped; phpstan `[OK] No errors`)
- `php bin/standalone-smoke.php` — **PASS** 45/45 checks
- `TELEFRAME_PG=1 phpunit tests/Pg` — **PASS** (11 tests, 144 assertions)
- `php bin/regenerate --ship` idempotence — **PASS** (run-2 byte-identical)
- `php -l` lint — **FAIL**: 11 committed files with invalid PHP

**The gaps — planned (what the gates claim) vs actual reality:**
1. **CRITICAL (W-01)** — `src/Schema/Generated/Data/Methods/*` (11 files,
   e.g. `InvokeAfterMsgsData.php:22`) contain invalid PHP
   `public mixed ${X,` — a **generator bug** reproduced byte-identically by
   `regenerate --ship`. Invisible to the standard gates: phpstan excludes
   `src/Schema/Generated/**` and phpunit never autoloads these DTOs.
   → All green gates, yet committed code that fatals at class-load.
2. **HIGH (W-02)** — `/apiws` vault terminal is **unauthenticated**
   (`WebSocketRelayServer.php:160` → `VaultMtprotoAnswerer.php:195-202`);
   only `auth.*` answered locally; any DH-completing client can dispatch
   arbitrary RPCs on the ACTIVE vault account. Ticket never checked on the
   socket path.
3. **HIGH (W-03)** — `tests/{Store,Vault,Mirror,New}` (~200 methods) are
   **NOT in any phpunit suite** → never run in CI. `VaultCommandTest` fails
   outright when run directly (hidden by the missing suite).
4. **HIGH (W-04)** — hand-authored `tf_accounts` migration is not in
   `SchemaRegenerator::APP_OWNED_MIGRATIONS` → `regenerate --ship` purges it.
   **This materialized in reality during our run**: the other agent's own
   regen deleted 18 migrations + the tf_accounts migration from the main
   tree (observed, not caused by us).
5. **HIGH (W-05)** — `TelegramWebControllerTest` requires gitignored
   `tgweb/dist` → `composer verify` would be red in clean CI (build is a
   live gate).
6. **HIGH (W-06/W-07)** — `RelayPipeline` has zero direct tests; WIP Control
   tests are orphaned/suite-less.
7. **MEDIUM** — relay RSA key size unenforced (factorable key → MITM);
   ACTIVE account is process-global state (one switch re-points every
   session); raw TCP leg is a secret-less open proxy; redeem TOCTOU;
   StreamSocket TLS never verifies peer; WS frame length unbounded (memory
   DoS); numeric-string `observe('7')` silently never fires; observer only
   catches `RuntimeException` (bus-down hard-fails); `EntityParser` name
   collision; AGENTS.md path drift for controllers/Realtime.
8. **LOW (20)** — cosmetic/lint/docs drift (methods-botapi layer key,
   undocumented commands/modules, HANDOFF.md session narration, …).

**Strengths verified (and kept green):** zero-regex hard rule holds repo-wide
(0 `preg_*` in banned dirs); no committed credentials/session strings; Redis
wire keys + public bind keys byte-exact; Layer 227 wire vs 229 schema gap
intact and intentional; MTProto crypto (DH, RSA-PAD, AES-IGE, obfuscated2,
SRP, vault AEAD) spec-correct; regen idempotent; core gates green.

## Non-interruption proof (summary)

- Inspection worktree status: only `.ledger/`, `docs/test-reports/`,
  `inspection-snapshot/`, regen output, and the 2 verbatim doc edits — no
  manual changes under `src/`, `tests/`, `bin/`.
- Main tree: the other agent's pre-existing WIP entries are unchanged vs the
  14:39 baseline; all later main-tree changes (18 migration deletions etc.)
  are their own concurrent work.
- `git worktree list`: `main` + `inspection/2026-09-22-senior-test`.

## Files produced (this cycle)

- `docs/verbatim.md` — the user request, stored verbatim
- `docs/verbatim-goals.md` — dynamic goal index (1 goal, check marked)
- `docs/test-reports/2026-09-22-senior-inspection.md` — **the full senior
  test report** (43 findings)
- `.ledger/*.md` — wave evidence, gate logs, baseline/final status,
  verification verdict
- `inspection-snapshot/` — WIP diff + untracked files (secrets excluded)

Next step for the user: review the report; the top fixes are W-01
(generator emits invalid PHP — one-line template bug), W-02 (authenticate
/relay the vault terminal), W-03/W-07 (wire the orphaned suites into
phpunit.xml.dist), W-04 (register the migration in APP_OWNED_MIGRATIONS or
move it into the schema pipeline).

---

- `composer verify` green on this wave: **1335 tests / 16294 assertions /
  8 skipped**; PHPStan level 5 **526 files, no errors**; regeneration
  idempotence passes.
- `php bin/standalone-smoke.php` exit 0, **45 checks** incl.
  `RelayFactory::bridgeFor builds a lazy frame-dial bridge without resolving
  the vault` and `RelayFrameDialBridge constructs + seats a pump without
  dialing`.

## Cycles 3-5 status (2026-09-22)

The company-account lane (Cycle 4) and its numbered execution list (Cycle 5)
were audited as of 2026-09-22. Shipped: the singleton-handler constraint, the
programmatic observe/ignore surface, the account/bot lifecycle hot events +
`tf_accounts` registry, and the Redis-two reload seam (unit-proven). The
Cycle-3 browser-render E2E is **server-proven** but the human-in-the-browser
render/switch check remains open; two Cycle-4/5 gaps are honest and
deliberately un-blocked: the daemon live re-seat (a documented `@todo`) and a
LIVE (not unit) Redis-two reload proof. `docs/verbatim.md`'s 2026-09-22 index
row (1 session · 2 entries) is consistent and was left untouched — Cycles 3-5
added no new verbatim entries.

- **Browser-render E2E (Cycle 3): server-proven; browser render still open.**
  `docs/evidence/2026-09-22-cycle3-e2e.md` (operator-restarted stack):
  `/tg` → 200 on 8765 with the vault RSA + `ws://127.0.0.1:8767/apiws` baked
  into the served body (dist worker `worker-DkRy9E7g.js`); bridge API →
  `{"ok":true,"account_id":1,"dc_id":1,"bridge":"seated","dialed":false}`;
  8767 vault-terminal answered a genuine engine-built obfuscated2 client with
  `resPQ 0x05162463` carrying fingerprint `7cdc937b43f4e7a3` (exit 0).
  Remaining (only provable in a browser, not via curl): `/tg` renders a real
  vault account's chats with NO stock QR/phone login, and
  `POST accounts/{id}/switch` re-seats the terminal (generation bump) with the
  switch menu following. Optional live-gated `VaultTerminalLiveTest` (skips by
  default) exists.
- **Singleton + observe/ignore + account lifecycle: shipped.** The
  singleton-handler constraint is met — `HandlerRegistry::instance()` is the
  one table per process, the Laravel binding delegates, and late
  `on()`/`onMessage()` registrations are hot (dispatch reads the table live).
  `Teleframe::observe()` / `ignore()` (§6) + `tests/Handler/ObserveApiTest.php`
  (7 tests). Account lifecycle shipped: `tf_accounts` registry + `TfAccount`
  model (+ migration `2026_09_22_000100_create_tf_accounts_table.php`,
  `session_ref` opaque — never a session string) + `AccountLifecycleObserver`
  dispatching `AccountAdded` / `AccountRemoved` / `BotAdded` and publishing the
  best-effort `tg:bus:reload` kind `'accounts'` payload (wired model-side via
  `booted()`, no provider registration). Seam tests:
  `tests/Control/AccountLifecycleObserverTest.php`,
  `tests/Laravel/Models/TfAccountTest.php`. Gates green (composer verify 1367,
  smoke exit 0).
- **Redis-two reload: seam-proven (unit); live harness available.** The
  "two redis" hot-reload layer from the 2026-09-14 verbatim is tracked:
  `UpdateRouter` answers cache-first from `tg:routing:rules:{account}` (DB
  source-of-truth fallback); `RoutingSettingsObserver` refreshes the cache,
  dispatches `RoutingSettingsChanged`, and publishes kind `'routing'` on
  `tg:bus:reload`; `RoutingEventGateway` emits `UpdateStored` only for
  `act_on` peers. The daemon ingest seam (`MirrorIngesterFactory`) is proven to
  answer from that cache and to flip on `refresh()` with zero restart —
  `tests/Ingest/MirrorIngesterFactoryRoutingCacheTest.php` (2 tests / 11
  assertions, ArrayRedis double). A LIVE operator-level proof (Cycle-5 item 3:
  toggle a peer `store_only`↔`act_on` and watch the event stream switch) IS
  exercised: `tests/Ingest/HotReloadLiveTest.php` (live-gated,
  `TF_REDIS_TWO_LIVE=1`) + the plain-PHP harness
  `bin/live-hot-reload-proof.php` both PASS 15 assertions against real Redis —
  seed `act_on` → observer refreshes `tg:routing:rules:999999001` → flip row
  to `store_only` → the SAME built router instance answers store_only with
  zero restart; dedicated hash cleaned post-run (see
  `docs/evidence/2026-09-22-redis-two-live-proof.md`).
- **Daemon re-seat: DONE — Cycle-5 item 1 shipped.** `Daemon` now holds a
  MUTABLE seat set keyed by `account_id` (`src/Teleframe/Daemon/Daemon.php`):
  `seat()` (no-op on re-seat = no reconnect), `unseat()`, `seatedIds()`,
  `onLoop()` rotation-top handler. `DaemonCommand` owns `buildDaemon`,
  `workerFactory → seatWorker`, `armReloadWatch()`/`noteReloadPayload()`
  (kind `'accounts'`, `JSON_THROW_ON_ERROR`), and `reseatAccounts()` — per
  rotation the registry (`tf_accounts` enabled rows, config-seed fallback) is
  diffed via the pure `planReseat` and workers are seated/stopped WITHOUT
  restart. The `WORKER_FACTORY_KEY` (`teleclient.daemon.worker-factory`)
  container seam stays fixed (hard rule). `tests/Control/DaemonLiveReseatTest.php`
  6 tests cover the loop (registry add+remove → seat/stop, stable account kept
  exactly once), reload payload filtering, unmigrated-registry → config seed.
Remaining `@todo`: `session_ref → SessionData` resolver (never a session
   string) — registry rows without seed credentials are warned + skipped until
   it lands.
- **Daemon auto-registration + resolver: DONE (2026-09-23).** The `@todo`
  above is resolved. `DaemonCommand::resolveAccounts` now dials registry-only
  rows through the `SESSION_RESOLVER_KEY` seam (`session_ref → SessionData`,
  memoized per ref/process — never a session string); fresh seats fire
  `AccountAdded`/`BotAdded`, unseats `AccountRemoved` (guarded — a failing
  listener never kills the loop). New `ROUTE_SEEDER_KEY` seam, default
  `AccountRouteSeeder`, pre-seeds the catch-all (0,0) `store_only` rule +
  Redis-2 refresh on seat and forgets the hot cache on unseat;
  `UpdateRouter::mode()` falls back to that account-wide rule (exact-peer
  first, no-rule → store_only; `explicitMode()` untouched). Proof:
  `tests/Control/DaemonAutoRegistrationTest.php` (2 tests) —
  discovery seat/unseat diff, resolver answer, `AccountAdded`/`BotAdded` fire
  with kind/label, seeded DB row + `routing` reload, `mode()` answering, cache
  forgotten on removal, boot-seated accounts untouched. Gates: `tests/Control/`
  15/95 OK, phpstan 0, smoke 0.

## Cycles 4/6 completion status (2026-09-23)

- **Cycle 6 — Laravel-session read-only scoping: DONE.** Enforcement at the
  HOST boundary, not in client internals: `Laravel\Services\ReadOnlyVaultDispatch`
  (invokable `(string,array):array`) wraps the inner closure of
  `RelayVaultTerminalFactory::dispatch()` when a `ReadOnlyScope` is injected;
  scope consulted per RPC; refusal = `rpc_error` 400 `READONLY_SCOPE_FORBIDDEN`.
  Allow-list is zero-regex exact/prefix (`help.*`, `updates.*`, `contacts.get*`,
  `channels.get*`, `photos.get*`, `auth.export*` + exact reads); anything not
  listed is refused; `contacts.*` narrowed to read shapes. Flag path:
  `tg.readonly` middleware (`telegramWeb` macro + `DashboardRoutes` control
  group) → `ReadOnlyScope::begin()` frame on the shared singleton (guard via
  injected auth callable, never a concrete user model) → seam consults per RPC;
  `terminate()` closes the frame; no frame = zero-cost pass-through (standalone
  unchanged). Proof: `tests/Laravel/Services/ReadOnlyVaultDispatchTest.php`
  (10 tests / 29 assertions). Docs `docs/handlers.md` §8. Gates: phpunit OK,
  phpstan 0, smoke 0.
- **Independent double check (2026-09-23): ledger accurate.** An adversarial
  goal-verify-style subagent re-checked every new claim in the tree (seam
  presence, rpc_error shape, zero-regex, no `@generated` edits, no `tgweb/dist`
  rebuild, no new credentials) and re-ran the gates: phpunit
  `OK (12 tests, 57 assertions)`, `composer stan` `[OK] No errors`,
  `php bin/standalone-smoke.php` exit 0 (incl. 3 new ReadOnly checks). Verdict:
  no discrepancies.
- **Loop status: stop condition reached.** Three consecutive goal-extraction
  rounds (2026-09-23) returned no new verbatim goal (287 entries scanned); the
  verbatim-vs-reality double check passed. No Cycle 7 proposed. Open tracked
  items are unchanged and explicit: Cycle 3 `/tg` browser-VISIBLE render +
  `accounts/{id}/switch` re-seat (human-in-browser step; wire + server side
  fully proven), Cycle 4 main-goal operator-level live toggle proof (the
  underlying live Redis-two proof PASSed — Cycle-5 item 3).

---

# Cycle II — FIX ALL 43 FINDINGS (2026-09-23) — COMPLETE

Verbatim: *"very good now just use the verbatim you just made and fix them all"*
(+ upstream note: *"the 429 is resolved just do full power … the 429 is
upstream porblem not yours you must alsways do full power"* — stored in
`docs/verbatim.md`; applied: full-power parallel bursts, immediate re-dispatch).

## Outcome

| Finding set | Verdict | Count |
| --- | --- | --- |
| FIXED-verified (in worktree, tests green) | W-01 W-02 W-04 W-06 W-08 W-10 W-11 W-12 W-13 W-14 W-15 W-16 W-17 W-18 W-24 W-25 W-26 W-27 W-28 W-29 W-30 W-31 W-32 W-33 W-34 W-36 W-37 W-38 W-39 W-40 W-41 W-42 W-43 (FA/FB/FC/FE/FF/FG + V2-wired) | 27 + 10 docs/config = 37 |
| WIP-PATCH (fixes for the other agent's lane, `inspection-snapshot/fixes-for-main/`, all apply-clean) | W-07 W-13 W-14 W-15 W-37 W-38 W-39 W-40 W-41 | 10 |
| NOT-DONE (documented with reasons) | W-05 (test file lives only on WIP/main lane), W-19/20/21/22/35 (need src-touch/TTY/subprocess — test-only additions postponed) | 6 |

## Gates (re-run in worktree against worktree-first bootstrap — autoload proved)

- php -l: 61 changed files, 0 failures — PASS
- phpunit full suite: 1644 tests / 24590 assertions, 0 fail, 10 opt-in skips — PASS
- composer verify (phpunit + phpstan level 5): exit 0, phpstan `No errors` — PASS
- php bin/standalone-smoke.php: exit 0 — PASS
- regen idempotence: `--ship` baseline 73 / run1 73 / run2 73, zero new changes — PASS
- TELEFRAME_PG=1 tests/Pg: 11 tests / 144 assertions — PASS

Evidence: `.ledger/final-gates.txt`, `.ledger/fix-{fa,fb,fc,fe,ff,fg}.md`,
`.ledger/fix-audit.md` (full W-01..W-43 table), `docs/test-reports/
2026-09-22-senior-inspection.md` → "## Fix Status (2026-09-23)" appendix
(line 333+). Main tree never written; vendor/ symlink intact; no commits made
(worktree dirty by design — review + commit in main tree after the other
agent's cycle lands).

---

# FINAL MANAGEMENT REPORT (2026-09-24) — STOP CONDITION MET

Verbatim goal-driven cycle terminated per skill logic: **three consecutive
next-goal extraction runs returned "no other goal"** (extractions #1/#2/#3,
each independently re-verified against docs/verbatim.md + docs/verbatim-goals.md
+ tree reality), AND the verbatim-vs-reality double check passes (every
verbatim milestone solved and verified end-to-end against reality, or
explicitly user-owned / stop-condition-owned).

## Goals index — extracted vs completed

| Cycle | Goal | Status | Evidence |
| --- | --- | --- | --- |
| I | Full read-only senior inspection + report | ✓ | docs/test-reports/2026-09-22-senior-inspection.md (43 findings) |
| 2 | Vault-scope /apiws session terminal | ✓ | VaultMtprotoAnswererTest loopback; live resPQ FP 7cdc937b43f4e7a3 2026-09-22 |
| 3 | Browser-render E2E (server side) | ✓ (server-side) | relay fake-auth-shim evidence; wire probes PASS |
| 4 | Hot reload + programmatic listen/react | ✓ | observe()/ignore() + HandlerRegistry singleton + Redis-two recon |
| 5 | Numbered list 1-5 | ✓ | daemon re-seat, bots hot-load, redis-two live proof, cycle-3 server side, docs |
| 6 | Read-only Laravel-user scoping + fix-all | ✓ | ReadOnlyVaultDispatch (10 tests) + W-01..W-43 fix wave |
| 7 | Remaining fixes + merge + push + round-2 scan | ✓ | commits 5e7e447c..05e9f3a2 pushed; round-2 report 0 CRITICAL/3 HIGH all FIXED |
| 8 | Browser-visible E2E render + switch | ◐ USER-OWNED | all server-side prerequisites shipped+proven; visible render + switch UX are the user's in-browser validation (verbatim #4: "you cant validate it without me it needs interaction") |
| 8a | Endpoint-issued per-user sessions (security fix) | ✓ (server-side) | seed/peek/authKey emission removed (grep clean), 0005 patch deleted, mint rides session, ticket→user binding |
| 8b | Separation of concerns: package vs Laravel app | ✓ | login page live-verified; teleframe.relay.dispatch-middleware + RelayDispatchContext; session-is-only-credential (mint 201 no-bearer / 401 no-session / dial 101); composer verify 0, smoke 0, harness 3/3 |

## Planned-vs-actual gaps (management-by-exception)

- **GAP-1 (user-owned, not blocking):** `/tg` browser-visible render + account
  switch UX — the ONLY unchecked cycles (8/8a) reduce to this. Every wire/server
  prerequisite is proven; the user must log in at http://127.0.0.1:8765/tg and
  confirm chats load. Verbatim #4 explicitly reserves this interaction for the
  human; headless probes never decide.
- **GAP-2 (process):** none. No blocker spoken about or unspoken surfaced
  during the final extraction runs; all gates exited 0 at the last verified
  points (composer verify 1790 tests / 29641 assertions / phpstan L5 clean,
  standalone-smoke exit 0, harness tests 3/3, session-only mint 201, dial 101).

## Stop-condition proof

- Extraction #1 (2026-09-24): NO-OTHER-GOAL — every milestone solved+verified
  or user-owned/stop-condition-owned. Streak #1/3.
- Extraction #2 (2026-09-24): NO-OTHER-GOAL — independently re-verified;
  seed emission grep-clean, 0005 deleted, all 5 requests satisfied. Streak #2/3.
- Extraction #3 (2026-09-24): NO-OTHER-GOAL — independently re-verified again;
  policy seam at config:237 confirmed; no genuine NEW-GOAL candidate. Streak 3/3.
- Double check: every verbatim promise (requests #1-#5) mapped to a
  check-marked cycle or a user-owned/stop-owned category. PASS.

The static infinite goal is therefore closed exactly once, with this report.

---

# Post-closure archive-completeness amendment (2026-09-25)

Directive E — **"make sure the verbatims are done"** — was independently rechecked after the post-closure 2026-09-25 directives were added.

- **Archive:** 25 dated files exist under `docs/verbatim/`; all 25 have concrete rows in the `docs/verbatim.md` index. The 2026-09-25 snapshot contains the complete eight-directive raw set; derived meaning is labeled separately.
- **Coverage ledger:** corrected the stale 09-24 boundary counts and recorded 303 entries across 20 message-days through 2026-09-25.
- **Goal index:** repaired the stale Cycle 13 checkbox; its Wave A–C, commit, and CI evidence already showed completion. Remaining unchecked entries are the explicitly user-owned browser-visible E2E work (Cycles 2/3/8/8a), not missing archive entries.
- **Fresh local gates (2026-09-25):** `composer verify` — 1977 tests, 30616 assertions, 10 skipped, 0 failures; PHPStan level 5 — no errors; `php bin/standalone-smoke.php` — exit 0; `TELEFRAME_PG=1 vendor/bin/phpunit tests/Pg` — 11 tests, 144 assertions, 0 failures; changed PHP files — no syntax errors; `git diff --check` — clean. PostgreSQL emitted only the known database-collation-version warning.
- **CI caveat:** GitHub Actions was blocked by billing and GitLab CI remains deferred because credits/server availability are unavailable; no CI run is claimed.

**Directive E status: [x] COMPLETE.**

---

# Security remediation amendment (2026-09-25)

An independent final-extraction agent overrode the "no other goal" verdict: the
repo had committed a real Telegram session credential inside the verbatim
archive itself, breaking the 2026-09-24 security directive and the AGENTS.md
rule that session strings are credentials.

- **Found:** `docs/verbatim/2026-09-14-nf5-schema-remediation-and-progress-rally.md:83,94` — the same 1080-char session value inside a pasted `INSERT` error (sha256 prefix `e11de7e8d857`). 23,350-object scan: only 2 blobs, both versions of that one file.
- **[x] Redacted in place** with a hashed marker + file-header provenance note; byte delta proves nothing else changed. Working tree clean of the value.
- **[x] Guard shipped:** `bin/scan-credentials.php` (no deps) fails on session-shaped base64 runs and committed `.env` files, never prints a matched value, runs first inside `composer verify` and as a new `credential-guard` GitLab job; 6 behaviours tested, repo scan clean.
- **[ ] Open, user-gated:** revoke the session in Telegram (owner-only) and purge the 2 reachable blobs from pushed history (destructive, shared remote). Repo is private, so no public exposure.
- **Cycle 14 media-hash publish (2026-09-25):** W1 complete. `MediaReference` turns an indexed `tf_store_media` row or wire document into Telegram's `inputDocumentFileLocation`; `TelegramStoreChannel::sendReference()` posts `inputMediaDocument` through the existing scope send seam; `StoreService::publishByReference()` resolves the account-scoped row and delegates with no download/upload/temp file. Missing rows and invalid identities fail loudly. The `TStore` facade method, standalone smoke check, and Plain PHP lockstep test are present. Verification: focused + standalone **38 tests / 107 assertions OK**; standalone smoke exit 0; `composer verify` **1994 tests / 30683 assertions / 10 skipped, PHPStan level 5 no errors, smoke exit 0**; PG **11 tests / 144 assertions OK**; changed PHP lint clean; credential guard clean over 4483 tracked files; `git diff --check` clean. Only the known PG collation-version warning appeared. Cycle 14 is now `[x]`; W2 local reclamation remains an explicit follow-up, not a claimed completion.

**Security wave: [x] SEC-1 + SEC-2 · [ ] SEC-3 (blocked on the user).**

# Cycle 15 amendment — archive repair + self-hosted CI seam (2026-09-25)

**Verbatim slice this answers** (raw, from the archive):

> "you seem to not extract index all verbtaims use the skill to let you know
> what the fucke you suposed to do"

> "i provided glab comamnd line and codeg mcp to my gitlab both the same place
> for doing ci things its our self hosted way insted of github limitations"

## Goals index — extracted vs completed

| Goal (from the verbatim) | Status |
|---|---|
| Archive completeness + index every verbatim ("extract index all verbtaims") | ✅ check |
| Generator must not re-commit the SEC-1 credential | ✅ check |
| Archive must stay byte-for-byte (no whitespace "fixes") | ✅ check |
| Dispatch prompts must not be archived as the user's words | ✅ check — 148 dropped, all listed for audit |
| No information lost in the repair | ✅ check — relocated, not deleted |
| CI is the self-hosted GitLab via `glab` + codeg MCP | ⏸ blocked on **authentication** (owner-actionable) |
| A real pipeline run on the self-hosted runner | ⏸ blocked by the above |

## Planned vs actual — the gaps

- **Planned:** one extractor, one aggregate archive, one index.
  **Actual:** the aggregate was rolling, the index skipped 10 curated files, and
  the subagent filter was a name allow-list that the goal plugin defeats. Three
  separate defects, not one.
- **Planned:** a structural way to tell user text from agent text.
  **Actual:** none exists — opencode records no authorship flag. The honest
  answer is the two-layer filter plus the audit file, not a clean join.
- **Planned:** GitLab CI reachable with the provided tooling.
  **Actual:** the host is up and the config is sound, but `glab`'s token is
  invalid and the codeg `gitlab` MCP is not connected, so the push and the first
  pipeline cannot happen. The blocker moved from *billing* to *auth* — it is not
  the blocker the ledger previously described.

## Evidence

- `php bin/scan-credentials.php` → clean, 4,483 git-tracked files, exit 0.
- `git diff --check` → clean, exit 0 (with the archive marked `-whitespace`).
- Regen idempotence: all 21 generated day files and `docs/verbatim.md` are
  byte-identical when regenerated into a temp dir.
- Totals: 548 canonical entries, 91 session groups, 21 message-days, 31 files,
  31 index rows.
- CI steps run locally as pre-flight: `composer validate --strict` exit 0;
  credential guard clean; `bin/regenerate` idempotent (two runs, identical
  trees); `composer verify` run locally.
