# FIX-FB — relay auth-surface fixes (W-02, W-08, W-10, W-11)

Agent: fb (fix lane). Fixed **in place** in this worktree. Findings source:
`docs/test-reports/2026-09-22-senior-inspection.md` (W-02 HIGH /apiws
authenticates nobody, W-08 MEDIUM relay RSA key size never enforced, W-10
MEDIUM raw TCP leg is a secret-less open proxy, W-11 MEDIUM ticket
get-then-delete TOCTOU). Main tree is read-only — all work lives in the
inspect worktree and ships as its integration diff.

## Harness note (autoload quirk — integrator MUST read)

`vendor/` in this worktree is a symlink to the main tree's vendor, so
`vendor/autoload.php` maps every `MeRezaRezaei\Teleframe\*` prefix to the
MAIN tree src (pre-fix). The worktree `phpunit.xml.dist` boots
`tests/bootstrap.php`, which registers a prepend autoloader pinning the
WORKTREE `src/` + `tests/` ahead of the Composer loader (and marks
`tests/Schema/FixesAutoload.php` already-loaded). The four finding tests also
carry a `setUpBeforeClass` requiring `tests/Schema/FixesAutoload.php` so each
is pin-correct when run standalone. `XDEBUG_MODE=coverage` is required to run
phpunit here (coverage driver is configured in `phpunit.xml.dist`); the
coverage report itself is off by default.

## W-02 — vault /apiws terminal must demand a one-shot relay ticket

Found state: the RFC6455 upgrade performed no caller authentication at all —
any caller could seat the relay's DH handshake and drive non-auth RPC against
the ACTIVE vault scope. Fixes:

- `src/Core/MTProto/Transport/WebSocketRelayServer.php` — new optional ctor
  param `callable(string): ?int|null $ticketValidator`. When set, every socket
  is gated BEFORE the 101 upgrade: `extractTicket()` (Authorization `Bearer`
  header, else `?ticket=` on the request line; string functions only, zero
  regex) feeds the validator; null/1-fail/unknown tickets get
  `HTTP/1.1 401 Unauthorized` and the socket closes. Valid tickets upgrade and
  the granted account id rides through to the answerer as a 6th invoke arg.
- `src/Core/MTProto/Transport/VaultMtprotoAnswerer.php` — 6th invoke arg
  `?int $ticketAccountId`; `__invoke` refuses to start the vault session when
  `$ticketRequired` (default true) and no granted id is present, closing the
  socket before the first DH step or any dispatch.
- `src/Laravel/Console/RelayCommand.php` — the websocket vault terminal wires
  `fn (string $ticket): ?int => app(RelayTicketBroker::class)->redeem($ticket)`
  through the factory's new 6th/7th args; help text + docs describe the ticket
  contract.

## W-08 — relay RSA key size floor (>= 2048 bits)

- `src/Core/MTProto/Crypto/ServerDhHandshake.php` — new `MIN_RELAY_RSA_BITS =
  2048`; `rsa()` refuses any modulus under the floor at first handshake load
  ("at least 2048 bits required").
- `src/Laravel/Console/RelayCommand.php` — vault terminal validates
  `vault_terminal.rsa_key` through `RSA::getLength()` before any listener
  binds, surfacing a clear error + `FAILURE` instead of starting a weak
  terminal. (This also surfaced a pre-existing missing `use` for
  `ServerDhHandshake` in RelayCommand, fixed.)

## W-10 — raw TCP leg is an anonymous open proxy

- `src/Core/MTProto/Transport/RelayServer.php` — new `AcceptToken()` /
  `AUTH_TOKEN_BYTES=64` (HMAC-SHA256 over purpose string
  `teleframe-relay-accept-v1`, hex), `isLoopbackHost()`, optional
  `$acceptSecret` ctor param + PSR-3 logger. `listen()` refuses any
  non-loopback bind without a secret (loud failure, never a silent open
  proxy); `serveOnce()` demands the pre-header acceptance token
  (timing-safe `hash_equals`) before parsing any obfuscated2 header or
  proxying a byte.
- `src/Core/MTProto/Transport/Obfuscated2Codec.php` — docblock warning that the
  codec alone authenticates nobody; listeners must stay loopback-bound or be
  keyed (open-proxy note).
- `src/Laravel/Console/RelayCommand.php` — reads
  `TF_RELAY_TCP_SECRET`/`teleframe.relay.tcp_secret`; refuses an explicit
  non-loopback tcp bind without it (defense in depth alongside
  `RelayServer::listen()`).

## W-11 — ticket redeem get-then-delete TOCTOU

- `src/Laravel/Services/RelayTicketBroker.php` — `redeem()` now performs the
  consume as a single atomic Redis Lua GET+DEL script
  (`REDEEM_SCRIPT`, evaluated on the Illuminate `RedisStore` connection —
  native `PhpRedisConnection` or `PredisConnection`), so ticket redemption is
  exactly-once even under concurrency; the historical read-then-delete
  fallback remains best-effort on non-Redis stores (docblock honest about it).
  The old unconditional `forget()` is gone.

## Tests

- New `tests/Core/MTProto/Transport/RelayAuthW02Test.php` (4 tests) — forked
  relay child plays the browser: ticket-less → 401, unknown ticket → 401
  (validator reached), valid `Bearer` → 101 + grant passthrough, valid
  `?ticket=` (request line, the fix for the previously broken query-case) →
  101 + grant passthrough.
- New `tests/Core/MTProto/Crypto/RelayRsaKeyW08Test.php` (3 tests) — 512-bit
  key rejected at load, 2048-bit key drives resPQ, floor constant never drops.
- New `tests/Core/MTProto/Transport/RelayTcpGuardW10Test.php` (6 tests) —
  loopback classification, non-loopback bind refused without secret, loopback
  still serves, deterministic token, token-less connection dropped before
  upstream, correct-token frame round-trip.
- New `tests/Laravel/Services/RelayTicketBrokerW11Test.php` (3 tests) — first
  redeem returns the account, second (and every later) redeem is null, cached
  entry is consumed (array cache, REAL broker + store plumbing).
- `tests/Laravel/Console/RelayCommandTest.php` — pre-existing websocket vault
  wiring test now exercises the new RelayCommand code path (was erroring via
  the missing `ServerDhHandshake` import); fixed alongside the source.
- `tests/Core/MTProto/Transport/VaultMtprotoAnswererTest.php` — W-02 grant
  record + dispatch record now read via a persistent buffer (the old local
  buffer dropped the second line of a probe burst); passes on worktree src.
- All four finding tests pin `tests/Schema/FixesAutoload.php` in
  `setUpBeforeClass` so standalone runs test WORKTREE classes, not the
  symlinked main-tree ones.

## Verification evidence

- `php -l` clean on all 7 touched src files + 7 touched/added test files.
- `grep -rn preg_` over the 5 touched `src/Core` files: 0 hits (zero-regex
  discipline intact).
- `XDEBUG_MODE=coverage vendor/bin/phpstan analyse -c phpstan.neon.dist`:
  `[OK] No errors`. (Fixed 3 phpstan findings introduced in the WIP: dead
  `$lines === []` guard + non-nullable `??` in `extractTicket`, and
  `Redis`/`ClientInterface` instanceof branches that resolve to the Illuminate
  `Connection` wrapper — rewired to `PhpRedisConnection`/`PredisConnection`
  with the wrapper's `eval($script, 1, $key)` signature.)
- `--testsuite Core`: OK, 305 tests / 3036 assertions.
- `--testsuite Laravel`: OK, 180 tests / 685 assertions / 1 pre-existing skip
  (UpdatePollerTest sink-refusal, unrelated).
- Touched-file batch (RelayCommand / VaultMtprotoAnswerer / VaultTerminalLive /
  RelayServer / WebSocketRelayServer / ServerDhHandshake / Obfuscated2 /
  RelayAuthW02 / RelayRsaKeyW08 / RelayTcpGuardW10 / RelayTicketBrokerW11 /
  RelayTicketApi): OK, 35 tests / 200 assertions / 1 skip.
- Full relay surface (4 finding tests + all pre-existing relay/ws/vault tests)
  historically failing standalone on `$ticketValidator` unknown-param now pass
  in isolation.

## File set (contract)

- `src/Laravel/Console/RelayCommand.php`
- `src/Core/MTProto/Transport/WebSocketRelayServer.php`
- `src/Core/MTProto/Transport/VaultMtprotoAnswerer.php`
- `src/Core/MTProto/Crypto/ServerDhHandshake.php`
- `src/Laravel/Services/RelayTicketBroker.php`
- `src/Core/MTProto/Transport/RelayServer.php`
- `src/Core/MTProto/Transport/Obfuscated2Codec.php`

`src/Laravel/Http/Controllers/Dashboard/RelayTicketController.php` was in the
allowed set but needed no change: the HTTP mint/redeem endpoints already exist
and the gate is enforced on the socket path (WebSocketRelayServer +
VaultMtprotoAnswerer + RelayCommand above). Tests touched in this lane:
`tests/Core/MTProto/Transport/RelayAuthW02Test.php`,
`tests/Core/MTProto/Crypto/RelayRsaKeyW08Test.php`,
`tests/Core/MTProto/Transport/RelayTcpGuardW10Test.php`,
`tests/Laravel/Services/RelayTicketBrokerW11Test.php` (all new),
`tests/Laravel/Console/RelayCommandTest.php`,
`tests/Core/MTProto/Transport/VaultMtprotoAnswererTest.php` (fixed in place).