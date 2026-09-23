# Relay fake-auth shim — wire proof (2026-09-22)

Evidence for the Cycle-3 server-side blocker: the vault `/apiws` terminal
(`ws://127.0.0.1:8767/apiws`) now answers the browser-shaped client as an
ALREADY-AUTHORIZED vault identity, and the root-`Vector` encode gap that tore
sessions down is fixed. All proven LIVE on the wire, not just in loopback.

## The two defects (pre-fix, relay log + probe evidence)

1. **Root-vector encode gap (session-killing).** A browser's `users.getUsers`
   (self fetch at hydration) dispatched against the vault; the vault returned a
   `Vector<User>` which decoded to a bare PHP list with no `_`;
   `VaultMtprotoAnswerer::answerMethod` threw `RuntimeException` ("must return a
   decoded result array carrying '_'"), propagating out of `serveEncrypted` →
   relay closed the WS → browser fell to HTTP long-poll, stuck at the stock QR.
   Relay log proof (pre-fix): `connection.call users.getUsers phase=done`
   followed by `answerer.closed phase=session exception=RuntimeException`.
2. **`auth.*` → `boolTrue` was invalid.** `auth.exportLoginToken` /
   `auth.importLoginToken` / `auth.signIn` were answered `['_' => 'boolTrue']`
   (an invalid constructor for those methods), so a fresh login could never
   complete and the browser always fell through to the stock QR/phone flow.

## What shipped (working tree, vs HEAD `cb626a17`)

- `src/Core/MTProto/Transport/VaultMtprotoAnswerer.php` — per-method local-answer
  table in `answerMethod` (exact-string `match`, zero-regex, `src/Core`-clean):
  - `auth.exportLoginToken` → `auth.loginToken` {expires, token: 32 random bytes}
  - `auth.importLoginToken` → `preencoded` `auth.loginTokenSuccess` wrapping an
    `auth.authorization` whose user is the fake vault self
  - `auth.importAuthorization` → `preencoded` `auth.authorization` (fake self)
  - `auth.exportAuthorization` → `auth.exportedAuthorization` {id, bytes}
  - `account.registerDevice` → `boolTrue`
  - `account.getAccountTtl` → `accountDaysTTL` {days: 365}
  - `users.getUsers` → `['_' => 'Vector', 'items' => [fakeSelfUser()]]`
  - any other `auth.*` → `boolTrue` (historical guard — the vault never sees an
    auth RPC)
  - everything else → real vault dispatch; a failed dispatch surfaces as a
    `rpc_error` (code/message from the throwable) instead of a hang
  - fake self user: id `1724372757`, `self => true`, minimal hydration shape,
    hand-packed under the BROWSER ctor `user#b1b8cc83` (vendored gramjs layer)
  - `updates.getState` and `help.getConfig` KEEP real vault dispatch (that is
    what makes `checkAuthorization` pass → no QR)
- `src/Core/MTProto/Connection/MtprotoServerSession.php` — `encodeResultObject`
  now handles `'_' => 'Vector'` (hand-packed via `TLSerializer::packVector` +
  per-item `encodeDecodedObject`, honoring an `'_id'` ctor-override splice) and
  `'_' => 'preencoded'` (raw TL body passthrough for nested ctor-id overrides).
- `tests/Core/MTProto/Transport/VaultMtprotoAnswererTest.php` —
  `test_local_auth_table_manufactures_already_authorized_answers` (line 344):
  users.getUsers root-vector decode-back (with a probe-side overlay registering
  `user#b1b8cc83` = the browser id under the identical field list, so the splice
  is exercised, not masked), updates.getState stays dispatched, exportLoginToken
  → loginToken (token bytes), importLoginToken → loginTokenSuccess (fake user),
  registerDevice → boolTrue, getAccountTtl → accountDaysTTL. Helpers:
  `firstQueryBody` 726, `nextEnvelope` 750, `readRpcResult` 796,
  `decodeRpcWithUserCtorOverlay` 822, `rpcRoundTrip` 844, `readProbeLine` 972.

## Gate results (shim scope)

- `vendor/bin/phpunit tests/Core/MTProto/Transport/VaultMtprotoAnswererTest.php`
  → **OK (3 tests, 189 assertions)**
- `composer stan` → `[OK] No errors` (536 analysed)
- `php bin/standalone-smoke.php` → **SMOKE_EXIT=0** (47 checks)
- `composer verify` full-suite: 166 errors + 5 failures, ALL pre-existing
  `FileNotFoundException` / `ShipDialGoldenTest` failures for the deleted
  `src/Laravel/Migrations/*` files already in the tree before this work (git
  status shows `D src/Laravel/Migrations/2026_09_14_*`); nothing attributable to
  the shim. (The migration deletions are an unrelated in-flight tree state —
  not touched.)

## Live wire proof (relay restarted with the shim)

Relay: `php artisan teleframe:relay --socket=websocket` on teleframe-app with
`TF_RELAY_PORT=8767 TF_RELAY_VAULT_TERMINAL=1
TF_RELAY_RSA_KEY=/home/me/Documents/projects/teleframe-app/storage/private/relay-vault-key.pem`.
teleframe-app resolves the package via a composer **path-repo symlink** to
`/home/me/Documents/projects/teleframe`, so the shim is live in the relay.

Probe `/tmp/tg-browser-probe-shim.php` — a genuine obfuscated2→WS→abridged
GramJS-shaped client (engine-built bytes, key fingerprint
`682211241910461304` = vault PEM, LE-read), same connection throughout — exit 0:

```
PASS  obfuscated2 header sent (abridged tag, dc id=1)
PASS  tcp+ws/101 upgrade, Sec-WebSocket-Protocol binary echoed
PASS  DH seated (req_pq_multi -> req_DH_params -> set_client_DH_params -> dh_gen_ok, new_nonce_hash1 verified)
PASS  step a help.getConfig -> config            (gateway config, real dispatch)
PASS  step b updates.getState -> updates.state   (pts=164470 — checkAuthorization gate OPEN)
PASS  step c users.getUsers -> user id=1724372757 self=true   (root Vector<User> round-trips; session NOT torn down)
PASS  step d users.getFullUser -> users.userFull (self profile)
PASS  step f auth.exportLoginToken -> auth.loginToken (expires=…, token=32 bytes)
PASS  step e ping_delay_disconnect -> pong       (ping_id echo ok)
```

Pre-shim, step c killed the session (`answerer.closed` in the relay log); post-
shim the relay log shows `users.getUsers` and `auth.exportLoginToken` answered
by `teleframe.mtproto.answerer.auth.local` (local table) with NO `answerer.closed`
for the new probe runs, and the browser's hydration fetch now decodes. The
`checkAuthorization` chain (help.getConfig → updates.getState → users.getUsers →
users.getFullUser) is the exact sequence the browser runs before it can render
chats; all four legs now pass against the relay with the vault identity.

## What is NOT yet proven

- **Browser-visible render** (`/tg` in the browser showing the vault chats with
  no QR) remains a human-in-browser step: the browser MCP is unavailable in the
  orchestrator session, and subagents do not carry it. The wire-level proof
  above is the deterministic substitute; the next step with browser access is a
  hard re-load (and vendor SW cleanse if the stale service worker interferes)
  of `http://127.0.0.1:8765/tg/` against the restarted relay.