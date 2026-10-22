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
