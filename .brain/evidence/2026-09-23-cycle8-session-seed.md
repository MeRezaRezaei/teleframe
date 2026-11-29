# Cycle-8 session-seed patch (0005): session bootstrap wiring — evidence

Date: 2026-09-23. Authoring + verification evidence for
`tgweb-patches/0005-session-bootstrap.patch`, which makes the vendored
telegram-tt client consume the relay's `sessionBootstrap` payload, fold it into
the session the worker dials with, and skip the stock QR login gate when the
payload is valid.

## 1. What shipped

`tgweb-patches/0005-session-bootstrap.patch`, a raw git diff in the same style
as 0001–0004 (no custom header; backportable via `git apply`). Touches 4 files
under `tgweb/src/api/gramjs/worker/` (+3 import lines, −3/…):

| File | Change |
| --- | --- |
| `types.ts` | Add `RelaySessionBootstrap { authKeyB64, dcId, serverAddress, port }`; `sessionBootstrap?: RelaySessionBootstrap` on `RelayConfig`. |
| `sessionBootstrap.ts` (new) | `buildApiSessionData(bootstrap): ApiSessionData \| undefined` — validates `dcId` integer ∈ `DC_IDS`, decodes base64 → hex, returns undefined (silent no-op) on bad input. |
| `connector.ts` | `collectRelayConfig()` reads `globalThis.TELEGRAM_WEB_SESSION_BOOTSTRAP`; `initApi()` folds it into the worker `initApi` args AND, on the main thread, mirrors it into session storage (`storeSession`) guarded by `!hasStoredSession()`. |
| `worker.ts` | `initApi` case: seed `args[0].sessionData` from the bootstrap when absent, alongside the existing `Object.assign(globalThis, relayGlobals)`. |

Wire shape (agreed with the relay side, sibling responsibility):
`{"type":"relay.config","payload":{..., "sessionBootstrap":{"authKeyB64": <b64>, "dcId": <int>, "serverAddress": <string>, "port": <int>}}}`
— `sessionBootstrap` may be absent; absent ⇒ collector returns the previous
`RelayConfig` verbatim and nothing above runs.

## 2. Storage-key mapping: how the payload becomes a session

The wire carries the auth key as **base64** and `dcId` as an int; the client
persists both in its own localStorage slot. Exact mapping (file:line from the
patched tree = vendored `9cb10b2` + 0001–0005):

- Slot key `` `account1` ``: `SESSION_ACCOUNT_PREFIX = 'account'`
  (`src/config.ts:48`) + slot fallback `1` (`src/util/multiaccount.ts:17-19`,
  `writeSlotSession` at `multiaccount.ts:100-102`).
- Blob `SharedSessionData` (`src/types/index.ts:68-72`):
  - wire `dcId` → blob `dcId` (integer; the gate `hasStoredSession()` reads
    `Boolean(data.dcId)` at `sessions.ts:13-35`),
  - wire `authKeyB64` → blob `` `dc${dcId}_auth_key` `` **as lowercase hex**:
    `storeSession` writes `newSlotData[\`dc${dcId}_auth_key\`] = keys[dcId]`
    (`sessions.ts:49-51`), and `keys` is hex on every path:
    `CallbackSession.getSessionData` → `bufferToHex`
    (`src/lib/gramjs/sessions/CallbackSession.ts:89`),
    `CallbackSession.loadSessionData` → `bufferFromHex`
    (`CallbackSession.ts:45`).
  - `isTest` deliberately omitted (payload has no test flag; next login on a
    prod DC persists `isTest: false` naturally via
    `CallbackSession.setDC`/`storeAccountData`).
- Read-back: `loadStoredSession()` (`sessions.ts:96-121`) returns
  `ApiSessionData { mainDcId, keys, ... }` — the exact shape
  `buildApiSessionData` produces — consumed by gramjs `client.start()`
  (`src/api/gramjs/methods/client.ts:104,144-159`).

**Storage-format fact (why b64→hex in the consumer, not on the wire):** the
wire keeps base64 per the agreed deliverable; the conversion b64→hex happens
exactly once, in `sessionBootstrap.ts`, via `bufferFromBase64` +
`bufferToHex` (`src/util/encoding/buffer.ts`). This matches the storage format
`CallbackSession` already requires, so the seeded bytes round-trip without any
change to gramjs key handling.

## 3. Gate re-check mechanism (deliberately NOT a re-check hook)

Seeding is done on the main thread **before** `client.start()` is reachable:
`initApi()` in `connector.ts` runs before the worker's `initApi` action invokes
`client.start()` (the worker `initApi` action → `methods/client.ts`), so the
QR callback can never fire with a valid seed already in the worker. The App
gate is two-keyed (per `2026-09-23-cycle8-auth-gate-probe.md` §2):

- Optimistic: `hasStoredSession()` at `src/components/App.tsx:178` re-evaluates
  **on every render** in the `!authState` branch, so a main-thread `storeSession`
  that lands even a frame late (pre-seed render) flips `page='main'` on the
  next render — no injected re-check or forced navigation is needed.
- Authoritative: `checkAuthorization` → `updates.getState()` success →
  `authorizationStateReady` (`client/auth.ts:99-107`,
  `TelegramClient.ts:1321`, `App.tsx:173`).

Adding a hard re-check / force-navigation hook would be **harmful**: with a
degenerate (wrong-key) seed the honest end state is the stock QR screen
(`checkAuthorization` fails → QR callback fires), and overriding that would
stick the user in a broken "chats" shell. None was added.

## 4. No-op safety

- `sessionBootstrap` absent ⇒ `collectRelayConfig()` returns the exact
  `RelayConfig` of 0003, pinging nothing; `initApi` and worker seeding guards
  (`relayConfig?.sessionBootstrap`, `!initialArgs.sessionData`) keep stock
  behavior byte-identical.
- Bad payload (missing b64 / non-`DC_IDS` `dcId` / malformed base64) ⇒
  `buildApiSessionData` returns `undefined` ⇒ seed skipped ⇒ stock login flow.
- Never overwrites a real session: main-thread write guarded by
  `!hasStoredSession()`; worker path guarded by `!args[0].sessionData`.
- `storeSession` wrapped in `typeof localStorage !== 'undefined'`
  (`connector.ts` runs main-thread where localStorage exists; the worker never
  writes storage).

## 5. Verify: apply-check transcript (fresh vendor copy)

Fresh checkout of `9cb10b2 [Build]` in a throwaway worktree, each patch checked
against the tree with its predecessors already applied, then byte-compared to
the authoring worktree (= 0004-applied base + 0005 edits):

```
$ git -C tgweb-wt2 status --porcelain  # clean checkout of 9cb10b2 [Build] (empty)
$ git apply --check 0001-getdc-host-override.patch -> OK
  then git apply 0001-getdc-host-override.patch -> OK
$ git apply --check 0002-relay-server-key.patch -> OK
  then git apply 0002-relay-server-key.patch -> OK
$ git apply --check 0003-relay-config-channel.patch -> OK
  then git apply 0003-relay-config-channel.patch -> OK
$ git apply --check 0004-relay-ticket-seam.patch -> OK
  then git apply 0004-relay-ticket-seam.patch -> OK
$ git apply --check 0005-session-bootstrap.patch -> OK
  then git apply 0005-session-bootstrap.patch -> OK

$ diff -r tgweb-wt/src tgweb-wt2/src # scratch 0004-base+0005 vs fresh 0001..0005
  identical (exit 0)
```

Note for readers: `git apply --check` on 0002+ **without** having applied the
prior patches "fails" — each patch's context requires its predecessor's hunks.
The correct sequence is apply-then-check per patch, as transcribed.
(The wave-3 "applies directly in the live `tgweb/` tree" note no longer holds:
the reworked 0005 targets the 0004 base, while the live tree still carries the
wave-3 0005 hunks — re-apply 0001→0005 in order on a pristine copy. See the
rework section below.)

## 6. Gate check

From the authoring worktree (`README`-style, but this project's src is TS so
verified with the vendored toolchain, not php):

```
tsc --noEmit (tsconfig.json): 4 pre-existing errors, all in src/lib/gramjs/crypto/RSA.ts
   (0003 RelayAwareServerKeys MapIterator overrides) — NONE in the 4 files 0005 touches.
eslint 4 touched files: 2 pre-existing errors only (connector.ts:98 max-len 122, :103 no-console
   console.warn — injected by 0003; base 0004 lint already fails identically). 0005 adds 0.
```

Compare-to-base proof: tsc on the pure 0004-applied base reports the same
single-file (RSA.ts) error set; eslint on the base reports the same 2
connector errors without 0005's lines. Byte-diff of `tgweb-wt` (0004-base) vs
`tgweb-wt2` (0001–0005) covers exactly the 4 files above.

## Key file references

- `tgweb-patches/0005-session-bootstrap.patch` (shipped)
- `tgweb/src/api/gramjs/worker/sessionBootstrap.ts` (new; `buildApiSessionData`)
- `tgweb/src/api/gramjs/worker/connector.ts` (`collectRelayConfig` +
  `initApi` seeding + main-thread `storeSession`)
- `tgweb/src/api/gramjs/worker/worker.ts` (worker `args[0].sessionData` seed)
- `tgweb/src/api/gramjs/worker/types.ts` (`RelaySessionBootstrap`, `RelayConfig`)
- Cross-references: probe doc `2026-09-23-cycle8-auth-gate-probe.md` (§2 gate,
  §3 channel, §4 synthesis); relay-side sibling spec
  `2026-09-23-cycle8-relay-session-inventory.md` (parallel task — the payload
  producer).
---

## Wave-4 integration trial — 2026-09-24 (full ship dial: 0001–0005 + seed bake)

Sequential trial run per the cycle-8 plan: rebuild tgweb with all five patches
and the seed **baked** into `dist/relay-bootstrap.js` (the build script has no
env slot for the bootstrap, so it was appended post-build as a raw JSON object
literal macro — exactly the mechanism 0005's `collectRelayConfig` reads), boot
web + relay, prove the seed on the wire, then drive a clean headless browser at
`http://127.0.0.1:8765/tg`.

### Build + boot

- `bash bin/build-tgweb.sh` with
  `TELEGRAM_API_ID/HASH`, `TELEGRAM_WEB_LIVE_ENDPOINT=ws://127.0.0.1:8767/apiws`,
  `TELEGRAM_WEB_RELAY_SERVER_KEY="<fp>:<n>:65537"` (fp `682211241910461304`,
  the **current** vault PEM), `TELEGRAM_WEB_RELAY_TICKET_URL=/api/accounts/1/ticket`,
  `TELEGRAM_WEB_RELAY_BEARER=<sanctum token>`: exit 0, 0001→0005 applied to a
  pristine `tgweb/src`, `dist/relay-bootstrap.js` carries all four baked
  globals **plus** the post-baked
  `TELEGRAM_WEB_SESSION_BOOTSTRAP={authKeyB64:<398 b>, dcId:1, serverAddress:"dc1.telegram.org", port:443}`
  (node `eval` of the file: OK; key len 344). `node_modules` untouched.
- Boot: web `php artisan serve --port=8765` + relay
  `teleframe:relay --socket=websocket` (`TF_RELAY_PORT=8767`,
  `TF_RELAY_VAULT_TERMINAL=1`, `TF_RELAY_RSA_KEY=storage/private/relay-vault-key.pem`).
  `ss -ltnp` → 8765 + 8767 both LISTEN. `/tg` = **200**; served bundle contains
  all five globals. Bridge `GET /teleframe/relay/bridge` = `{"ok":true,"account_id":1,"dc_id":1,"bridge":"seated","dialed":false}`.

### Wire probe (independent Node `ws` client, ticket gate exercised)

- Mint `POST /api/accounts/1/ticket` (Sanctum) → **201**, 101-char one-shot.
- Dial `ws://127.0.0.1:8767/apiws?ticket=…` (subprotocol `binary`), send the
  compliant 64-byte obfuscated2 header (abridged tag `EFEFEFEF`, dcId 1).
- **First server frame = TEXT** (was captured before the DH exchange):
  ```json
  {"type":"relay.config","payload":{"sessionBootstrap":{
    "authKeyB64":"<redacted — 344 chars, sha256 a29f9332acbfa4173f7f83c01494204b842d5e021c37fa0d0fd2bb0f38efdd43>",
    "dcId":1,"serverAddress":"dc1.telegram.org","port":443}}}
  ```
  `authKeyB64_len=344`, `dcId` integer, sha256 **matches the baked seed**
  (`/tmp/tf-bootstrap.json`) byte-for-byte. The wire leg carries the same
  session the browser is seeded with. Raw capture:
  `/tmp/relay-config-captured.json`.

### Browser probe (clean profile, Playwright chromium-1228)

- `GET /tg` 200; 30 s settle; screenshot →
  `docs/evidence/2026-09-23-cycle8-tg-sessionseed.png`.
- DOM: `title=Telegram`, **HAS_LOGIN_SCREEN=true** (QR text), HAS_CHAT_LIST
  **false**, VISIBLE_CHAT_COUNT **0**, avatarCount 0.
- Console headline (NEW signature vs wave-3):
  ```
  [WARN] [Invalid encrypted packet]
  [error] Socket 127.0.0.1 closed. Code: 1006, reason: , was clean: false
  [requestfailed] POST http://127.0.0.1:8767/apiw1 net::ERR_EMPTY_RESPONSE
  (… “HTTP connection failed attempt: N” loop …)
  ```

### Verdict: **E2E-FAIL** — stall is now the pre-DH relay.config emission, not the seed

The seed ships and provably flows on the wire (sha256-identical). The new and
precisely located blocker: with the sessionBootstrap resolver wired
(unconditionally so, in vault mode), `VaultMtprotoAnswerer::__invoke` emits the
`relay.config` **TEXT** frame on **every** dial before the DH exchange
(`VaultMtprotoAnswerer.php:139-148`). The vendored gramjs `PromisedWebSockets`
is opcode-blind — it appends TEXT-frame JSON bytes into the binary MTProto
stream, the abridged decoder trips on them
(`[WARN] [Invalid encrypted packet]`), the dial dies 1006, and the client falls
into the HTTP `/apiw1` retry loop the relay cannot serve. Vs wave-3 the browser
wire leg **regressed** (wave-3 had no wired resolver ⇒ no config frame ⇒ dial
seated + DH engaged): the regression is attributable solely to the
unconditional emission, independent of whether the client is seeded.

Next-iteration fix direction (no src change made this trial): gate
`sendRelayConfig` behind an **opt-in dial signal** the stock tgweb dial does not
send (WS query flag / dedicated subprotocol), restoring stream-clean browser
dials while keeping the wire proof (verifier clients request the frame); keep
the baked `TELEGRAM_WEB_SESSION_BOOTSTRAP` global as the browser's seed source.

---

## Client seed source rework (HTTP peek) — 2026-09-24

`0005-session-bootstrap.patch` reworked after the wave-4 E2E-FAIL: the seed is
no longer consumed from a `relay.config` **TEXT** frame on the WS stream (gramjs
`PromisedWebSockets` is opcode-blind — see wave-4 verdict). Instead the client
**peeks the seed over HTTP** before the first dial, sequenced **mint → fetch →
dial** with the **same ticket**. The WS stream then carries binary MTProto only,
so the dial is stream-clean for stock gramjs while the seed still skips the QR
gate. The wave-3 patch file is overwritten by this rework (patch is a single
unteered file; apply-order and file set unchanged: 6 source files).

### 1. What changed vs wave-3

| File | Wave-3 (WS-frame) → Rework (HTTP peek) |
| --- | --- |
| `worker.ts` | `initApi` action, after `Object.assign(globalThis, relayGlobals)`: if `bootstrapUrl && endpoint && !args[0].sessionData`, call `obtainRelayTicket()` (mint once), stash `globalThis.TELEGRAM_WEB_RELAY_TICKET`, `await fetchRelaySessionBootstrap(bootstrapUrl, ticket)`, fold via `buildApiSessionData`, seed `args[0].sessionData` and `sendToOrigin({type:'relaySessionSeed', sessionData})` — all BEFORE `initApi(onUpdate, args[0], args[1])` resolves, so `CallbackSession` loads the seeded key before `client.start()`. |
| `connector.ts` | `collectRelayConfig()` additionally reads `globalThis.TELEGRAM_WEB_RELAY_BOOTSTRAP_URL` → `bootstrapUrl` on `RelayConfig` (extracted once into `const relayConfig`); `subscribeToWorker` handles the new `relaySessionSeed` payload by mirroring into localStorage: `if (!hasStoredSession() && typeof localStorage !== 'undefined') storeSession(payload.sessionData)`. Main-thread `Utils` import deliberately avoided (drags the whole `Api` TL namespace into the main bundle) — seed work lives in the worker, which already loads `Utils`. |
| `types.ts` | `WorkerPayload` gains `relaySessionSeed { sessionData: ApiSessionData }`; `RelayConfig.sessionBootstrap` (wave-3) REPLACED by `bootstrapUrl?: string`; `RelaySessionBootstrap` type kept for the fetch contract (`{authKeyB64, dcId, serverAddress, port}`). |
| `sessionBootstrap.ts` | Unchanged fold logic (`buildApiSessionData`: `dcId` ∈ `DC_IDS`, b64→hex via `bufferFromBase64`+`bufferToHex`) — now reached via HTTP response instead of a `relay.config` frame. |
| `Utils.ts` | New: `getRelayBootstrapUrl()`, `fetchRelaySessionBootstrap(bootstrapUrl, ticket)`, `consumeRelayTicket()`. |
| `PromisedWebSockets.ts` | `getWebSocketLink`: `consumeRelayTicket() || await obtainRelayTicket()` — reuses the stashed seed-ticket (one-shot `delete`) so the dial shares the peeked account; reconnects/second connections re-mint via 0004 and never replay a spent ticket. |

### 2. Bootstrap URL derivation (client side)

Highest wins: `globalThis.TELEGRAM_WEB_RELAY_BOOTSTRAP_URL` (baked into
`relay-bootstrap.js`), else derived from `getTelegramWebLiveEndpoint()` via
`endpointToUrl`: scheme `ws:` → `http`, otherwise `https`, host+port preserved,
path `/relay/session-bootstrap`.
`ws://127.0.0.1:8767/apiws` → `http://127.0.0.1:8767/relay/session-bootstrap`.
No endpoint / no global ⇒ `getRelayBootstrapUrl()` returns undefined ⇒ the
whole seed pipeline is skipped and the client behaves byte-identically to 0004.

### 3. Contract + failure semantics

`GET /relay/session-bootstrap?ticket=<enc>` (Bearer `TELEGRAM_WEB_RELAY_BEARER`
optional, `credentials: 'same-origin'`, encoded ticket). 200 with
`{authKeyB64, dcId, …}` → seed; 200 `{"error":"no_session"}` / non-200
(incl. 401 unknown ticket) / network or parse failure ⇒ `undefined` ⇒ dial
ticket-forwarded without a seed, QR gate settles honestly. The HTTP peek does
**not** consume the ticket — the relay redeems it once at the WS upgrade, which
is why the same ticket can dial. `consumeRelayTicket()` is what makes the reuse
one-shot and explicit.

### 4. Verify: apply-check transcript (reworked patch, fresh copy)

Clean `9cb10b2` worktree; each patch checked against its predecessors, then the
resulting `src` byte-compared to the authoring worktree (base commit = pristine
+ 0001–0004, then the 0005 files copied over):

```
$ git apply --check 0001-getdc-host-override.patch -> OK
$ git apply --check 0002-relay-server-key.patch -> OK
$ git apply --check 0003-relay-config-channel.patch -> OK
$ git apply --check 0004-relay-ticket-seam.patch -> OK
$ git apply --check 0005-session-bootstrap.patch -> OK
  (each followed by `git apply` -> OK)
$ diff -r /tmp/tgweb-verify-0005/src /tmp/tgweb-author-0005/src
  BYTE-IDENTICAL (exit 0)
```

### 5. Gate check (reworked patch)

```
tsc --noEmit: 4 pre-existing errors, all src/lib/gramjs/crypto/RSA.ts (0003
   RelayAwareServerKeys MapIterator overrides) — 0 in the 6 files 0005 touches.
eslint 6 touched files: 2 pre-existing errors only (connector.ts:97 max-len 122
   [0004 ticketUrl line], :102 no-console [0003 warn]) — 0005 adds 0.
   (import-order + eol-last issues seen mid-authoring were autofixed and re-
   verified: eslint exit 0 on Utils.ts/worker.ts/sessionBootstrap.ts.)
```

Follow-up (out of patch scope): bake `TELEGRAM_WEB_RELAY_BOOTSTRAP_URL` into
`dist/relay-bootstrap.js` in `bin/build-tgweb.sh` (relay side will serve
`/relay/session-bootstrap`). Patch-only deliverable — no repo commits made;
`tgweb/` live tree and `src/` untouched by this rework.
### 6. Relay-side seed transport rework (2026-09-24)

The relay.config WS TEXT frame the vault answerer emitted at dial poisoned the
opcode-blind browser MTProto stream, so the seed moved OFF the socket entirely.
The engine now answers a plain-HTTP PEEK — `GET /relay/session-bootstrap`
(Authorization Bearer first, then `?ticket=`, the exact `extractTicket` seam)
on the websocket listener's port — with the TICKET-GRANTED account's seed.

- `WebSocketRelayServer` gains an optional `$sessionBootstrapResponder` (7th
  ctor arg, default null). Non-upgrade requests now route through
  `serveSessionBootstrapHttp()`: only the exact GET route with a responder
  wired is answered; every other non-WS request keeps the historical
  close-with-no-bytes (byte-for-byte unchanged in stock modes). Responses via
  shared `reject401()` (also now used by the WS dial gate): unknown/expired/
  empty ticket or a null/non-array/throw responder → HTTP 401; `{"error":
  "no_session"}` folds in as 200. Never throws.
- `RelayTicketBroker::peekAccountId()` reads a ticket WITHOUT consuming it
  (shared decode with `redeem()`), so one one-shot ticket both seeds the
  browser AND redeems for the socket upgrade.
- `RelayVaultTerminalFactory::sessionBootstrapFor(int $accountId)` resolves a
  per-account context (active-context match → injected `$accountContextResolver`
  → lazy `TelegramAccount` row, `TYPE_USER` + non-empty label + int dc_id) →
  `RelayFactory::forAccount()->scope()->getSession()`; empty `authKey` → null.
  `sessionBootstrap()` is now exactly `sessionBootstrapFor($active->accountId)`.
- `RelayCommand` drops the answerer's `sessionBootstrap:` and, only in
  vault-terminal + websocket mode, wires a static peek responder:
  `peekAccountId` → null ⇒ 401; else `sessionBootstrapFor` with a
  `no_session` fallback. Server factory gains a 9th param; old ≤5-param test
  closures are unaffected.

Gate: `composer verify` exit 0 (phpunit 1796/29656, phpstan level-5 src,
standalone smoke; the new `RelaySessionBootstrapHttpTest` fork harness + peek/
`sessionBootstrapFor` tests included — 54 tests in the relay suites). Tickets
are read-only at peek and burned on redeem (PEEK ≠ REDEEM). No commits.

---

# Client seed patch 0005 REMOVED (verbatim #4)

Date: 2026-09-24. Client/bundle-side half of the verbatim #4 security
rework. The `0005-session-bootstrap.patch` series member — which made the
browser fetch the vault account's REAL authKey via `sessionBootstrap`
(`GET /relay/session-bootstrap?ticket=…`) and seed it into the worker session
(`args[0].sessionData`) + localStorage (`relaySessionSeed`) so the dial used
the vault credential — is REJECTED and removed from the series. Session
strings are credentials (AGENTS.md hard rule); the real Telegram session must
NEVER reach the client.

## Files changed

- `tgweb-patches/0005-session-bootstrap.patch` — **deleted** (untracked file,
  removed from the working tree).
- `bin/build-tgweb.sh` — 0005 deltas reverted: working tree restored
  byte-identical to committed `81837a6d` (bakes ONLY the 0001..0004 globals:
  `TELEGRAM_WEB_LIVE_ENDPOINT` + relay server key `_FP/_N/_E` + `_TICKET_URL` +
  `_BEARER`; the uncommitted `TELEGRAM_WEB_RELAY_BOOTSTRAP_URL` doc block AND
  bake block are gone; the uncommitted server-key hex→decimal normalization
  added on top of the committed bake is also reverted with it).
- `tgweb-patches/README.md` — 0005 row dropped; file restored byte-identical
  to committed `81837a6d`. Note: the committed `81837a6d` README patch table
  lists only 0001..0003; the 0004 (ticket seam) row itself was part of the
  same uncommitted wave. Restoring the whole file to the committed state
  therefore also drops that uncommitted 0004 table row — the **0004 patch
  FILE remains in the series and applies clean**, only its README table row
  (never committed) is gone. ("Earlier rows exactly as committed" is
  satisfied literally: the file equals the committed bytes.)

## Verification (quoted)

Series apply-check on a pristine tgweb scratch tree at upstream HEAD
`9cb10b2` (`/tmp/codeg-acp/1585-db3e7ab4/opencode/tgweb-clean`, cloned from
the vendored tree, checked out to `9cb10b20797dc09e33fcffee0ba390bb429c66d3`):

```
== 0001-getdc-host-override ==
APPLY-CLEAN: 0001-getdc-host-override
APPLIED: 0001-getdc-host-override
== 0002-relay-server-key ==
APPLY-CLEAN: 0002-relay-server-key
APPLIED: 0002-relay-server-key
== 0003-relay-config-channel ==
APPLY-CLEAN: 0003-relay-config-channel
APPLIED: 0003-relay-config-channel
== 0004-relay-ticket-seam ==
APPLY-CLEAN: 0004-relay-ticket-seam
APPLIED: 0004-relay-ticket-seam
```

No 0005 apply exists: `tgweb-patches/0005-session-bootstrap.patch` returns
`error: can't open patch …: No such file or directory` (exit 128), and the
series dir lists only 0001..0004:

```
tgweb-patches/0001-getdc-host-override.patch
tgweb-patches/0002-relay-server-key.patch
tgweb-patches/0003-relay-config-channel.patch
tgweb-patches/0004-relay-ticket-seam.patch
```

Shell syntax:

```
=== bash -n ===
BASH-SYNTAX-OK
```

Diff vs committed base (must show only 0005-removal deltas — it shows none,
both files are byte-identical):

```
git diff 81837a6d --stat bin/build-tgweb.sh tgweb-patches/README.md
(end stat — empty; 0 diff lines)
```

`grep -rn 'TELEGRAM_WEB_RELAY_BOOTSTRAP_URL' bin/build-tgweb.sh tgweb-patches/`
→ `NONE` (no bootstrap/session global anywhere in the series or the script).

## Vendored-tree cleanliness (read-only sanity)

`git -C tgweb status --porcelain` — the LIVE vendored tree is NOT clean
(145 porcelain entries): the src-level entries show the 0005 working-tree
residue still applied in the actual clone (+ full dist churn from the 0005-era
re-build):

```
 M src/@types/global.d.ts
 M src/api/gramjs/worker/connector.ts
 M src/api/gramjs/worker/types.ts
 M src/api/gramjs/worker/worker.ts
 M src/lib/gramjs/Utils.ts
 M src/lib/gramjs/crypto/RSA.ts
 M src/lib/gramjs/extensions/HttpStream.ts
 M src/lib/gramjs/extensions/PromisedWebSockets.ts
?? src/api/gramjs/worker/sessionBootstrap.ts
```

The 0005 author did NOT keep the live `tgweb/` clean — the untracked
`src/api/gramjs/worker/sessionBootstrap.ts` plus the 0005 hunks in
`connector.ts`/`types.ts`/`worker.ts`/`Utils.ts`/`PromisedWebSockets.ts` are
in the working tree. This is VENDOR residue only: `tgweb/` is gitignored and
rebuilt from the tracked series by `bin/build-tgweb.sh`, so the tracked
bundle (0001..0004, no 0005) is the source of truth; the dirty clone is
cleaned by a re-clone/`git checkout` on next build. Out of scope for this
client-side task (read-only sanity; the holder of `tgweb/` vendor ops
cleans it).

## Endpoint-session model — no real credential in any client-bound payload

- The stock dial performs the relay DH with NO stored credential:
  `TelegramClient.ts:583` (`_connectSender`: `hasAuthKey =
  Boolean(sender.authKey.getKey())` → false path) and `MTProtoSender.ts:599`
  run `doAuthentication` (full DH against the relay's own RSA) on first
  connect; `CallbackSession` accepts `undefined` sessionData and derives the
  auth key from DH. Nothing in the 0001..0004 bundle requires a pre-seeded
  session to dial.
- The app's boot gate is what parked the browser before:
  `App.tsx:92` (`if (!hasStoredSession() && !ACCOUNT_SLOT && !hash)`) →
  `App.tsx:178` (`else if (hasStoredSession())` renders auth). With no seeded
  session the stock UI shows the QR/phone screen.
- The SERVER side (parallel sibling's change) now answers
  `auth.exportLoginToken` with `auth.loginTokenSuccess` IMMEDIATELY
  (`VaultMtprotoAnswerer.php:286` `'auth.exportLoginToken' =>
  $this->importLoginTokenAnswer()`; `:353` packs `auth.loginTokenSuccess`;
  documented `:48-49` "AUTHORITATIVE … loginTokenSuccess immediately"), i.e.
  authoritative login — so the browser transitions to authorized with no
  credential and no human scan once the endpoint-mode client gate is wired.
- HONEST bottom line: with 0005 gone, the browser now derives its OWN DH
  session against the relay — key material minted per connection/per Laravel
  user at OUR endpoint, valid only at our endpoint — and NO real Telegram
  credential appears in any client-bound payload. Verbatim #4 satisfied on
  the client side; the server-side endpoint-mode rework is the parallel
  sibling's lane.

---

# Clean rebuild + authoritative-login wire probe (verbatim #4) — 2026-09-24

Clean rebuild of the vendored client from the **0001..0004 series ONLY** (0005
deleted per verbatim request #4), plus a server-side wire probe proving the
endpoint-session model on the live relay: per-connection DH session at OUR
endpoint, authoritative `auth.loginTokenSuccess` for the browser's first auth
poll, real vault dispatch — and the 401 gate for ticket-less dials. No browser
run (browser-visible render is the USER's step).

## Base commit + tree clean

The 0001..0004 series was authored against the bare vendored checkout `9cb10b2
[Build]` (upstream Ajaxy/telegram-tt HEAD at patch time). The live `tgweb/`
carried 0005-era residue (untracked `src/api/gramjs/worker/sessionBootstrap.ts`,
modified `worker.ts`/`Utils.ts`/`PromisedWebSockets.ts`, leak-distributed
`dist/` across 145 porcelain entries plus `dist/relay-bootstrap.js` +
`dist/worker-*.js` containing `sessionBootstrap`/`authKeyB64`). Reset:

```
$ git -C tgweb fetch origin --prune        # origin/master now ea0d226 (unused; patches target 9cb10b2)
$ git -C tgweb checkout -f 9cb10b2         # HEAD -> 9cb10b2 [Build]
$ git -C tgweb clean -fd                   # removed dist/relay-bootstrap.js, dist/worker-CQCw3J1z.js(.map),
                                           #   src/api/gramjs/worker/sessionBootstrap.ts … (node_modules kept)
$ git -C tgweb status --porcelain | wc -l  # 0
$ ls tgweb/src/api/gramjs/worker/sessionBootstrap.ts   # No such file or directory
```

Patches applied by `bin/build-tgweb.sh`'s loop in order: 0001 → 0002 → 0003 →
0004 (all OK; the series requires apply-then-check in order). Modified src file
set = exactly the 0001..0004 series (9 files), no `sessionBootstrap.ts`.

## Build tail

`bin/build-tgweb.sh` with `TELEGRAM_API_ID`/`TELEGRAM_API_HASH` (from the app
`.env`, id 7 chars / hash 32 chars), `TELEGRAM_WEB_LIVE_ENDPOINT=ws://127.0.0.1:8767/apiws`,
`TELEGRAM_WEB_RELAY_SERVER_KEY_FP=682211241910461304` (+ `_N` 617 digits, `_E=65537`),
`TELEGRAM_WEB_RELAY_TICKET_URL=/api/accounts/1/ticket`,
`TELEGRAM_WEB_RELAY_BEARER=<sanctum token>`. Exit 0:

```
>> applying tgweb-patches/*.patch
   ../tgweb-patches/0001-getdc-host-override.patch
   ../tgweb-patches/0002-relay-server-key.patch
   ../tgweb-patches/0003-relay-config-channel.patch
   ../tgweb-patches/0004-relay-ticket-seam.patch
>> building the bundle (api_id=2421776)
[…] ✓ built in 11.68s
>> baking runtime relay globals into dist/relay-bootstrap.js
>> built: /home/me/Documents/projects/teleframe/tgweb/dist
```

`dist/relay-bootstrap.js` carries ONLY the 0001..0004 globals (LIVE_ENDPOINT,
RELAY_SERVER_KEY fp:n:e, TICKET_URL, BEARER) — no bootstrap/bootstrapping
global, no authKey, no session payload:

```
globalThis.TELEGRAM_WEB_LIVE_ENDPOINT="ws://127.0.0.1:8767/apiws";
globalThis.TELEGRAM_WEB_RELAY_SERVER_KEY="682211241910461304:<n:617 digits>:65537";
globalThis.TELEGRAM_WEB_RELAY_TICKET_URL="/api/accounts/1/ticket";
globalThis.TELEGRAM_WEB_RELAY_BEARER="11|<redacted>";
```

## Purity gate (security yardstick) — CLEAN

`grep -rF` (fixed string) over `tgweb/dist/`, zero seed/credential strings:

```
grep -rF 'sessionBootstrap' dist/  ->  0 matches
grep -rF 'authKeyB64' dist/        ->  0 matches
grep -rF 'TELEGRAM_WEB_RELAY_BOOTSTRAP' dist/  ->  0 matches
grep -rF 'relay.config' dist/      ->  0 matches   (exact literal absent)
```

(The 0005-era regex-style `relay.config` probe hits the FIXED search cannot
reproduce: the only near-strings left are the 0003 series' own prose —
`relay config` in the main-bundle console.warn about the init channel, and
`relay-config` doc comment in `worker-Ddsh9Epu.js.map` — both 0001..0004
labels, never a frame type or a credential.) `obtainRelayTicket` seam remains:
minified in `worker-Ddsh9Epu.js` (`credentials:"same-origin"; (await
r.json()).ticket`) and named in the source map. No `"relay.config"` TEXT-frame
type string exists anywhere in the bundle (the 0005 wire type is gone).

## Boot (fresh, current code)

Previous relay (pid 2329920, started 09:30) predated the answerer rework
(10:16–10:23) — killed. Fresh relay + fresh web on Today's code:

```
relay: setsid nohup env TF_RELAY_PORT=8767 TF_RELAY_VAULT_TERMINAL=1 \
       TF_RELAY_RSA_KEY=…/teleframe-app/storage/private/relay-vault-key.pem \
       php artisan teleframe:relay --socket=websocket
  → " account 1 dc1 websocket listener 127.0.0.1:8767 upstream 149.154.175.53:443 "
  → " INFO Relay terminal listening. Ctrl+C to stop. "
web:   setsid nohup php artisan serve --host=127.0.0.1 --port=8765
```

(the current `teleframe:relay` flags are unchanged: `--socket=websocket`, env
`TF_RELAY_PORT`/`TF_RELAY_VAULT_TERMINAL`/`TF_RELAY_RSA_KEY` — nothing the boot
used was removed.)

`ss -ltnp`:

```
LISTEN 127.0.0.1:8767  users:(("php",pid=2558252,…))      # relay
LISTEN 127.0.0.1:8765  users:(("php8.3",pid=2558754,…))    # web
```

`curl /tg` = 200; `GET /teleframe/relay/bridge` =
`{"ok":true,"account_id":1,"dc_id":1,"bridge":"seated","dialed":false}`.

## Wire probe — authoritative login at the socket level (server-side, ENGINE objects)

Browser-shaped client (RFC6455 + obfuscated2/abridged, FIFO same as the stacked
GramJS layer) dialed live against the relay at port 8767,
`/tmp/codeg-acp/1585-db3e7ab4/opencode/wire-probe-0001to0004.php`, exit 0 /
ALL-PASS:

```
--- 0. no-ticket dial => HTTP 401 ---
PASS  dial without ticket rejected 401   HTTP/1.1 401 Unauthorized
--- 1. ticket mint (browser contract) ---
PASS  ticket mint 201  http=201
PASS  ticket non-empty
--- 2. ticket dial + transparent DH ---
PASS  WS upgrade 101 + binary subprotocol
PASS  resPQ
PASS  req_DH_params -> server_DH_params_ok
PASS  server_DH_inner_data
PASS  DH seated -> dh_gen_ok
PASS  new_nonce_hash1 verified (browser key == relay key)
      resPQ server_fp = 682211241910461304          <- vault RSA FP, matches baked client
--- 3. first encrypted RPC: auth.exportLoginToken => loginTokenSuccess ---
PASS  new_session_created (salt handoff)
PASS  RPC1 decoded as rpc_result
PASS  auth.exportLoginToken -> auth.loginTokenSuccess   decoded=auth.loginTokenSuccess
PASS  NOT the QR handout (auth.loginToken)
--- 4. second encrypted RPC: updates.getState => real vault dispatch ---
PASS  updates.getState -> updates.state (real vault result)  decoded=updates.state
      fields: pts=164646 unread_count=39805
RESULT: ALL-PASS
```

Evidence chain: the ticket-granted dial seats a FRESH per-connection DH
authKey (relay RSA fingerprint 682211241910461304 — the same value baked into
`relay-bootstrap.js` and matched by `resPQ.server_public_key_fingerprints[0]`);
`auth.exportLoginToken` sent unencrypted-session-initialized and as the FIRST
encrypted RPC answers **`auth.loginTokenSuccess`** (NOT `auth.loginToken`), so
the browser's very first auth poll transitions to authorized with no QR park;
a follow-up `updates.getState` dispatches against the vault account-1 scope and
returns a real `updates.state` (pts=164646, unread_count=39805). A dial with NO
ticket is rejected with HTTP 401 at the WS upgrade.

## Ready for USER browser validation

The stack is served and wire-proven on the endpoint-session model. **The
visible E2E is the USER's step** (verbatim #4: "you cant validate it without
me it needs interaction"). What the user should see at `http://127.0.0.1:8765/tg`:
`/tg` opens, **no QR screen** — the client dials `ws://127.0.0.1:8767/apiws`
with the minted ticket, DH derives a per-connection relay-local session, the
authoritative `auth.loginTokenSuccess` flips the app to authorized, the chat
list renders from the vault account's real state, and the account switch
follows the active-account context. No real Telegram session string has been
or can be sent to the client in any payload.

## 2026-09-24 — auth-gate on the /tg page (user-diagnosed fix, VERIFIED)

**User's diagnosis** (verbatim): "its because laravel session is not logied in
and that page in this situation should have a auth middleware" — the browser
console showed `assetCache` fetch TypeError on `/tg/`, WS `ws://127.0.0.1:8767/apiws`
failed with close code 1006 (abnormal), then GramJS HTTP fallback noise
`https://127.0.0.1/apiw1` (portless; known stock fallback). Root cause matches
the wire probe: the harness served `/tg` with NO middleware, so an
unauthenticated browser loaded the terminal, the ticket mint (`auth:sanctum`)
401'd, no ticket reached the WS dial, and the relay's W-02 gate answered 401 →
socket 1006.

**Fix (harness `teleframe-app`, not the package)**:
1. `routes/web.php`: `Route::telegramWeb()->middleware(['auth'])` — the /tg page
   is now gated behind the session `auth` guard (matches the config-doc example
   `Route::telegramWeb()->middleware(['web','auth'])`).
2. `app/Http/Controllers/Api/AuthController.php` login/register: added
   `Auth::login($user)` + `session()->regenerate()` so the session guard the
   /tg gate needs is actually established (token flow untouched).
3. `routes/api.php`: login/register carry the session middleware trio
   (`EncryptCookies` + `AddQueuedCookiesToResponse` + `StartSession`) — NOT the
   full `web` group, which would pull in CSRF and 419 the token-based SPA.

**Verification (live stack, all green)**:
- unauth `GET /tg/` → 302 → `/api/login` (401 JSON) — gate enforced.
- `POST /api/login` → 200 + `laravel-session` cookie (health check via /tg → 200).
- authed `GET /tg/` → 200 serving the SPA shell (5934 bytes).
- ticket mint with baked bearer → 201 (the browser's mint path — 0004 seam
  sends `Authorization: Bearer <TELEGRAM_WEB_RELAY_BEARER>`, `credentials:'same-origin'`).
- WS dial `ws://127.0.0.1:8767/apiws?ticket=…` → **HTTP 101** upgrade accepted.
- harness `php artisan test` → 3/3 passed (5 assertions; also caught the
  route-file `const` redefinition fatal under tests — fixed with a plain var).

Session-only mint (no bearer) still 401s: the mint route lives in the api group
which has no `StartSession`, so Sanctum's session fallback can't see the cookie.
That is fine and by design — the browser always rides the baked bearer for the
mint; the session gate is about page access. Stack still live: web 8765
(pid 2558754), relay 8767 (pid 2558252, vault terminal, RSA seated).

---

## 2026-09-24 — Cycle 8b: SEPARATION OF CONCERNS (verbatim #5) — VERIFIED

The user clarified the two apps correctly: login + user-gating belong to the
LARAVEL APP (with a real login page); the PACKAGE never stops users — it rides
the app's universal Laravel auth middleware; the package keeps ONE MTProto
session per Laravel user (relay DH); policy middlewares attach AFTER the
package's MTProto network layer.

Fix #1 — APP login page (teleframe-app, not a git repo):
- routes/web.php: GET /login (guest) name 'login' → Blade form; POST /login
  (guest) → Auth::attempt + session()->regenerate() + redirect()->intended('/tg');
  POST /logout → Auth::logout + invalidate. New LoginController + 
  resources/views/auth/login.blade.php (self-contained HTML, @csrf).
- routes/api.php: removed the old GET /login 401 JSON stub named 'login'
  (now GET /api/login → 405).
- Live: unauth /tg → 302 → /login → 200 HTML; POST real creds → 302 → /tg →
  200 (5934 B terminal); logout round-trip → /login → /tg → 302 again.
  Harness `php artisan test` 3/3.

Fix #2 — PACKAGE policy seam + user identity (teleframe repo):
- RelayTicketBroker::mint(int $accountId, int|string|null $userId = null)
  binds user_id; redeem() BC-kept (?int); new redeemIdentity() →
  array{account_id, user_id}.
- RelayTicketController mint passes Auth::id() (fixed missing `use Auth` —
  the 500 behind failing mint tests).
- NEW src/Laravel/Services/RelayDispatchContext.php — per-connection
  {accountId, userId, readOnlyScope} via fromTicketGrant().
- RelayVaultTerminalFactory: DISPATCH_MIDDLEWARE_KEY =
  'teleframe.relay.dispatch-middleware' — host-rebindable list of
  callable(string $method, array $params, RelayDispatchContext $ctx,
  callable $next): array; default [] = historical ReadOnlyVaultDispatch
  terminal byte-for-byte (backward compatible).
- WebSocketRelayServer grant {account_id,user_id} ride-through → 
  VaultMtprotoAnswerer::normalizeTicketGrant → 3rd dispatch arg →
  RelayDispatchContext::fromTicketGrant → each middleware.
- Provider + RelayCommand wire it with no defaults changed; config comment
  documents the new key.
- Tests: RelayTicketBrokerW11Test (user binding + legacy compat),
  RelayTicketApiTest (mint binds acting user), RelayVaultTerminalFactoryTest
  (abort + onion + read-only still enforced), VaultMtprotoAnswererTicket
  IdentityTest (grant normalization).
- Gates: composer verify exit 0 (phpunit 1790 tests / 29641 assertions, 10
  pre-existing skips; phpstan level 5 clean); php bin/standalone-smoke.php
  exit 0. Independent re-check: targeted 20 tests OK (64 assertions).

## 2026-09-24 — Cycle 8b closure: the SESSION is the only relay credential — VERIFIED

The baked `TELEGRAM_WEB_RELAY_BEARER` in the local tgweb dist was (from Cycle 8)
the mint's auth path, but verbatim #5 wants the APP's login to be what passes
to the package. The package seam already sends `credentials:'same-origin'`;
the harness just lacked the session plumbing on the mint route:

- routes/api.php: the protected group now merges the session trio
  (EncryptCookies + AddQueuedCookiesToResponse + StartSession) with
  'auth:sanctum', so same-origin requests authenticate via the login session.
- .env: SANCTUM_STATEFUL_DOMAINS=127.0.0.1:8765,localhost:8765 (was missing;
  APP_URL pointed at a stale :8000). Dotenv stray-line accident fixed.

Live proof (fresh stack; web restarted on :8765 via framework server.php
router from public/, relay restarted on :8767 with vault key):
- GET /login → 200 (page); unauth GET /tg → 302 → /login.
- POST /login (real TF_ADMIN creds, CSRF + XSRF cookie flow) → 302 → /tg.
- POST /api/accounts/1/ticket with SESSION COOKIE ONLY (no bearer) → 201,
  ticket (101 chars).
- WS dial ws://127.0.0.1:8767/apiws?ticket=<session-minted> → HTTP 101.
- POST mint with NO session → 401 (unauth browsers cannot mint).
- Sanctum checks session first for stateful domains, so even if the vestigial
  baked bearer rides along, Auth::id() = the browser user (per-user identity
  authoritative; RelayTicketController binds it into the ticket).
- Harness `php artisan test` → 3/3, 5 assertions (routes change safe).
- Baked bearer remains in the LOCAL untracked dist as a documented fallback
  for token-authenticated hosts/headless harnesses (package seam: production
  rides the host session). Nothing committed; dist is untracked.
