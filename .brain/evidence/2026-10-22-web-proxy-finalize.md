# WEB proxy support finalize — evidence (2026-10-22)

**Goal:** finalize Cycle 29 (WEB proxy support, verbatim
`.brain/verbatim/2026-10-21-proxy-support.md`): re-measure targeted gates against the
pinned commit, land the branch on main, push to GitLab origin, follow the
`publish-public` mirror and GitHub CI.

## Pins

| what | value | measured |
|---|---|---|
| branch tip (feature/proxy-support) | `3c372175dcb3af85396ca93f50bb37683a30ab6a` | `git rev-parse HEAD` |
| merge commit landed on main | `5f90890f` "Merge WEB proxy support (Cycle 29, tdesktop-web-proxy-bridge-v1) into main" | `git log --oneline -1` |
| main worktree at merge | `/home/codeh/Documents/projects/teleframe` | `git worktree list` |
| merge conflicts | exactly 2: `.brain/verbatim-goals.md`, `.brain/verbatim.md` — union-merged (both lineages' appends kept in date order), marker grep count 0 after resolution | `git merge-tree --write-tree main HEAD` exit 1 → resolved, `grep -c` both files → 0 |
| `.brain/verbatim-coverage.md` | auto-merged cleanly (1 row added) | merge output |

## Gates, measured on pinned merged tree (`5f90890f`, clean tree)

```
vendor/bin/phpunit tests/Core/MTProto/Transport
  → OK, but some tests were skipped!
  → Tests: 144, Assertions: 689, Skipped: 1
  (the 1 skip is RelayAuthW02Test: pcntl_fork/grant-log environment, pre-existing,
   unrelated to proxy work)

vendor/bin/phpunit tests/Core/MTProto/ClientOfflineContractTest.php
  → OK (30 tests, 101 assertions)

vendor/bin/phpstan analyse --level=5 --no-progress src/Core/MTProto src/Laravel
  → [OK] No errors

php bin/standalone-smoke.php
  → EXIT=0 (45+ checks, ✓ tail incl. RelayFrameDialBridge seats)

php bin/scan-credentials.php
  → EXIT=0 (clean)
  NOTE: 2 pre-existing receipted history exposures remain reachable via
  .credential-guard-baseline (tests/MySql/EveryClassifiedEndpointIngestsOnMysqlTest.php:1230
  blob 1336458399af; docs/verbatim/2026-09-14-nf5-schema-remediation-and-progress-rally.md:83
  blob 2d807c497cb3; values withheld). Not from this change; flagged for the SEC-3 purge
  already requested by the tool's own summary line.
```

Same five gates were also run first on the bare branch tip (`3c372175`, clean tree):
Transport 144/689 OK, ClientOfflineContract 30/101 OK, PHPStan 0 errors, smoke ✓,
credentials exit 0 — before the merge, so both the branch and the merged tree carry
green measurements.

## What shipped (per `git show --stat 3c372175`, 25 files, +3497/−16)

- Outbound client: `WebProxyBridge` (HMAC-SHA256 bridge derivation, 2 official
  test vectors), `WebProxyStream` (OPEN/DATA/CLOSE/WINDOW/PING/PONG/BYE
  multiplexing), `WebSocketFrame` (RFC 6455), `WebProxyConnection` (MTProto over
  WEB proxy), `Client` routing + validation, `StreamSocket::webProxyConnect` /
  `webProxyHello` (HTTPS carrier HELLO/WELCOME + WebSocket carriers).
- Inbound server: `WebProxyServer` (server frame loop, carrier selection,
  sponsor channel in WELCOME), artisan `teleframe:web-proxy-server`
  (`WebProxyServerCommand`), `teleframe.php` `web_proxy_server` config section.
- Sponsor channel additionally wired onto `RelayServer` (obfuscated2) and
  `WebSocketRelayServer`; `TF_RELAY_SPONSOR_CHANNEL` via `RelayCommand`.
- Factory integration: `TeleframeClient::user()` / `botMtproto()` pass proxy
  config.
- Docs: `docs/proxy-sources/{OFFICIAL,TELE}_…` (3 docs).
- Ledger: Cycle 29 + Cycle 17/18 hybrid union in `.brain/verbatim-goals.md`;
  2026-10-21 verbatim entry hybrid union in `.brain/verbatim.md`;
  `.brain/verbatim-coverage.md` day row 2026-10-21.

## Finalize chain (this session)

main = origin/main + 14 unpushed commits + this merge → single push to
`origin` (GitLab, `gitlab.pubg-sell.ir/MeRezaRezaei/teleframe`),
**never to a GitHub remote directly** (the public remote push URL stays
`DISABLED://no-direct-push-to-public`). GitLab runs exactly one job
(`publish-public`: produce → compare → push). After it succeeds, CI-duty moves to
GitHub Actions on `main` (watched with `gh`, NOT before the mirror finishes).

## Closure audit — APPROVED (2026-10-22, pinned HEAD `3c372175`)

The goal ("Repair the public-repo history leak … and land the instrumentation
that missed it; then finalize Cycle 29 WEB proxy support push/CI") was closed by
an INDEPENDENT verifier (not the executor) against the two verdicts of
`brain-verify`. Verdict: **done-as-intended**, marker `[audit:approved]`.
Goal state: `achieved` (archived). Auditor timeout 600000 ms with
`failurePolicy=reject` (patched plugin, `.opencode/goals/state.json.sessions/…`).

### Pins and cleanliness

- WEB proxy tip: `3c372175dcb3af85396ca93f50bb37683a30ab6a`
  (`feature/proxy-support`; `git ls-remote origin refs/heads/feature/proxy-support`
  = same sha).
- Leak-repair worktree HEAD: `ac0b174a78bd9bbb17ea2a6e34ff0c928a14c741`
  (= `origin/main`); `git status --porcelain` EMPTY after the tracked `vendor`
  symlink was restored to `/tmp/tfdist/vendor`.

### ENGINE NAMED (the environment that produced the measurements)

The committed vendor target `/tmp/tfdist/vendor` had been gutted by a concurrent
lane (composer/ClassLoader.php + the phpunit package root deleted, every package
directory emptied, 32 files left). The gates therefore ran against a PRIVATE
verification vendor tree — `/home/codeh/.cache/teleframe-verify/vendor` — whose
autoloader resolves `MeRezaRezaei\Teleframe\*` to THIS worktree's `src/`
(verified: `ReflectionClass('MeRezaRezaei\Teleframe\Core\MTProto\Client')
->getFileName()` = `/home/codeh/Documents/projects/teleframe-web-proxy/src/Core/MTProto/Client.php`).
The tracked symlink was restored afterwards and cleanliness re-verified.

### Raw gate output

```
$ php vendor/bin/phpunit tests/Core/MTProto/ClientOfflineContractTest.php \
    tests/Core/MTProto/Transport/WebProxyBridgeTest.php \
    tests/Core/MTProto/Transport/WebProxyStreamTest.php \
    tests/Core/MTProto/Transport/WebSocketFrameTest.php \
    tests/Core/MTProto/Transport/WebSocketFrameCodecTest.php \
    tests/Core/MTProto/Transport/WebSocketRelayServerTest.php \
    tests/Core/MTProto/Transport/WebSocketObfuscated2LinkTest.php \
    tests/Core/MTProto/Transport/SponsorChannelTest.php
{"tool":"phpunit","result":"passed","tests":90,"passed":89,"assertions":289,"duration_ms":3802,"skipped":1}
EXIT=0

$ php vendor/bin/phpstan analyse --level=5 --no-progress src/Core/MTProto
{"tool":"phpstan","result":"passed","errors":0}
EXIT=0

$ php bin/standalone-smoke.php
  116 lines, every line a "✓" plain-PHP-constructibility proof
  first line  "✓ Ingest\UpdateStored loads"
  last  line "✓ RequireTelegramUserSession constructs plain-PHP + refuses a session-less call"
EXIT=0

$ php bin/scan-credentials.php
credential-guard: clean (5929 files scanned (recursive walk (no git checkout)),
  min run 200, fragment on, history NOT SCANNED (no git checkout at --root))
credential-guard: coverage: .gitignore paths not walked · binary scanned
  (5 file(s), 0 truncated at the prefix) · per-file cap 8388608 B · history depth none
  (history NOT SCANNED (no git checkout at --root); nothing is claimed)
EXIT=0
```

**Named limitation, not hidden:** a linked worktree's `.git` is a FILE, so
`bin/scan-credentials.php:376` (`$isCheckout = is_dir($root.'/.git')`) is false
and the guard degrades to a tree walk with NO history scan. The guard's own
summary line states what it did not reach. The history scan is covered by the
CI guard run on the real checkout, and by the run from the real checkout:
`history scanned (every commit reachable from all; 1203 of 1203 commits present,
object set COMPLETE — not shallow, no object absent)`, EXIT=0, with only the 3
RECEIPTED baseline exposures (2 real SEC-1 blobs in
`docs/verbatim/2026-09-14-nf5-schema-remediation-and-progress-rally.md` — the
SEC-3 purge is OWNER-gated and stays open — plus 1 synthetic MySQL-truncation
probe that is receipted as a false positive).

### Push, mirror and public CI

- Leak-fix chain `5119ccb9, cf6ccac4, ce10ae1e, 3e95b70a, c35e9076, 1e21b943,
  da3b1522, 4834db92, ac0b174a` — all `git merge-base --is-ancestor <sha> origin/main`
  = IN origin/main; merge `5f90890f` and finalize `06b6f77c` IN origin/main.
- GitLab mirror pipelines on `main`: 2551, 2552, 2553, 2555, 2556, 2557, 2558 —
  all SUCCESS (2558 = `ac0b174a`). No mirror failure.
- GitHub Actions at public tip `2ac51a5d0241625c70a9ed51d2de0139f75436c1`:
  `security`, `verify-php`, `regen-gates`, `db-tracks`, `fidelity-audit`,
  `host-install` — ALL SUCCESS.
- `.brain` records in `origin/main`: `.brain/agent-registry.md` (independent
  verifier row, `1e21b943`), the three 2026-10-22 evidence files, and the
  Cycle 29 / Cycle 30 entries in `.brain/verbatim-goals.md`.
