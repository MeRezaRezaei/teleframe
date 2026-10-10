# Cycle-8 auth-gate probe: where telegram-tt decides login vs chats

Date: 2026-09-23. Read-only probe of the vendored telegram-tt client in
`tgweb/` (source lives under `tgweb/src/lib/gramjs/`, `tgweb/src/util/`,
`tgweb/src/components/`, `tgweb/src/api/gramjs/`, with relay patches applied
from `tgweb-patches/`). Question: where/how does the client choose "no
session → stock QR/phone login" vs "session → render chats", so a seeded
vault session can skip the login gate.

## 1. Session storage layer — keys (file:line)

The vendored gramjs `sessions/Memory.ts` is a no-op stub
(`tgweb/src/lib/gramjs/sessions/Memory.ts:53-54`, `getAuthKey` returns a
fresh `AuthKey`). The **real** session persistence is telegram-tt's own
localStorage wrapper:

- **Primary slot key**: `` `account1` `` — `SESSION_ACCOUNT_PREFIX = 'account'`
  (`src/config.ts:48`), slot written by `writeSlotSession(slot, data)` →
  `localStorage.setItem(\`${SESSION_ACCOUNT_PREFIX}${slot || 1}\`, ...)`
  (`src/util/multiaccount.ts:100-102`). `ACCOUNT_SLOT` is `undefined` in the
  single-tenant worker → slot falls back to `1` (`multiaccount.ts:17-19`).
  The slot blob is `SharedSessionData`:
  - `dcId` (JsonSerializable: `multiaccount.ts` / `loadSlotSession`
    `src/util/sessions.ts:160-168`, gate reads `Boolean(data.dcId)`),
  - `` `dc${dcId}_auth_key` `` per DC: `storeSession` at
    `src/util/sessions.ts:50` (`newSlotData[\`dc${dcId}_auth_key\`] =
    keys[dcId]`),
  - `isTest`, plus `userId` added on first login
    (`storeAccountData` `multiaccount.ts:85-97`, only persists when `userId`
    present).
- **Legacy key set** (also written when the slot key is used, since
  `!ACCOUNT_SLOT`): `SESSION_LEGACY_USER_KEY = 'user_auth'` (`config.ts:47`)
  holding `{ dcID, id, test }`, plus `'dc'` and `` `dc${dcId}_auth_key` ``
  (`sessions.ts:65-73`). Clear list also references `` `dc${dcId}_hash` ``
  / `` `dc${dcId}_server_salt` `` (`sessions.ts:84-94`).
- **Load path**: `loadStoredSession()` (`sessions.ts:96-121`) first calls
  `hasStoredSession()` (`sessions.ts:97`), then reads the slot and maps
  `dc{n}_auth_key` → `ApiSessionData { mainDcId, keys, isTest }`. This
  `ApiSessionData` is what the worker passes to gramjs
  `client.start()` (`src/api/gramjs/methods/client.ts:104,144-159`).
- **Persist signal**: `CallbackSession._onUpdate` (`CallbackSession.ts:95`,
  fired by `setAuthKey`/`setDC`) → `onSessionUpdate` → `saveSession` action
  (`src/global/actions/api/initial.ts:192`).
- Passcode-encrypted keys live in IndexedDB (`'sessionEncrypted'` etc.,
  `passcode.ts:30-32`) — not relevant unless a passcode is active.

Gate-relevant truth: `hasStoredSession()` (`sessions.ts:13-35`) is a **sync
localStorage read**: slot present with truthy `dcId`, else (legacy) `user_auth`
with `id` + `dcID`.

## 2. The login gate — file:line + condition

- **Decider**: `src/components/App.tsx:149-186`. Order:
  1. `inactiveReason` → inactive screen; `isScreenLocked` → lock
     (`:144-148`);
  2. `authState` (worker-pushed `global.auth.state`) → switch:
     `authorizationStateWaitQrCode` → `page='authQrCode'`
     (`:166-169`), `authorizationStateReady` → `page='main'`
     (`:173-175`). **This is the QR screen the E2E sees.**
  3. else if `hasStoredSession()` → `page='main'` (`:178-180`) — the
     **optimistic pre-worker fallback**;
  4. else → `isMobileOs ? 'authPhoneNumber' : 'authQrCode'`
     (`:183-186`).
- **Who sets `authState`**: worker `client.start({ initialMethod: 'qrCode',
  ... })` (`src/api/gramjs/methods/client.ts:144-159`). Inside gramjs,
  `TelegramClient.ts:1321` runs `if (await checkAuthorization(this, ...))
  return;` — `checkAuthorization`
  (`src/lib/gramjs/client/auth.ts:99-107`) fires `updates.getState()`; on
  success `authFlow` (QR/phone callbacks) is skipped, then
  `onAuthReady()` → `buildAuthStateUpdate('authorizationStateReady')` →
  `updateAuth(global, ...)` (`src/global/actions/apiUpdaters/initial.ts:140-144`).
- **Bottom line**: "session exists" is **two-keyed**. Optimistic: sync
  `hasStoredSession()` at `App.tsx:178`. Authoritative: `updates.getState()`
  succeeding over the dialed connection, which flips
  `authState = 'authorizationStateReady'` (`App.tsx:173`). Today with no
  stored keys the worker dials, gets nothing saved, and the QR callback
  fires → `authorizationStateWaitQrCode`.

## 3. The relay-config channel (patches 0003 / 0004)

- **0003** `tgweb-patches/0003-relay-config-channel.patch`: relay config rides
  the `initApi` worker message as a **third arg**
  (`RelayConfig = { webLiveEndpoint?, serverKey?, ticketUrl?, bearer? }`;
  hunk in `.../worker/types.ts`). Collected by `collectRelayConfig()` in
  `src/api/gramjs/worker/connector.ts:92-100` reading main-thread globals
  `TELEGRAM_WEB_LIVE_ENDPOINT` / `TELEGRAM_WEB_RELAY_SERVER_KEY` /
  `TELEGRAM_WEB_RELAY_TICKET_URL` / `TELEGRAM_WEB_RELAY_BEARER`; sent as
  `args: [initialArgs, savedLocalDb, collectRelayConfig()]`
  (`connector.ts:144`). Consumed in `worker.ts` `case 'initApi'`:
  `const relay = args[2]` → `Object.assign(globalThis, relayGlobals)`
  (`worker.ts:61-67`), then consumed lazily at dial time —
  `RelayAwareServerKeys.ensureRelayKey()` on every RSA map access
  (`src/lib/gramjs/crypto/RSA.ts`), WS URL via 0001
  `getTelegramWebLiveUrl('ws')` (`src/lib/gramjs/Utils.ts:198-203`).
  So the "channel" is: relay-bootstrap globals → connector → worker globals.
- **0004** `tgweb-patches/0004-relay-ticket-seam.patch`: `obtainRelayTicket()`
  (`src/lib/gramjs/Utils.ts`) POSTs `TELEGRAM_WEB_RELAY_TICKET_URL`
  (→ `/teleframe/accounts/{id}/ticket`), returns `body.ticket`;
  `getWebSocketLink` made async and appends
  `` `&ticket=${encodeURIComponent(ticket)}` `` to the WS URL at
  `connect()` (`PromisedWebSockets.ts`). Ticket is redeemed once per WS
  upgrade by the relay.
- **Main-thread availability (the key timing fact)**: `tgweb/dist/relay-
  bootstrap.js` is a plain `<script>` injected **before** the app bundle in
  `dist/index.html:60` (`<script src="./relay-bootstrap.js"></script>` then
  the module script). It runs **synchronously at page load** and assigns
  `globalThis.TELEGRAM_WEB_LIVE_ENDPOINT` /
  `TELEGRAM_WEB_RELAY_SERVER_KEY` **on the main thread before any React
  render, before any worker `initApi`, before any WS dial.** The main thread
  therefore already has the relay globals when `App.tsx:178` calls the sync
  `hasStoredSession()`.

## 4. Synthesis — the seeding seam

**Recommendation: shape (a)** — extend the relay-bootstrap payload (the same
delivery vehicle patches 0001–0004 already use) with a **session bootstrap
object**, and have `hasStoredSession()`/`loadStoredSession()` fall back to
that payload. NOT a new config-channel round-trip (0003's channel is
main→worker only and arrives at/after `initApi`; shape (a) is available at
first render, which is exactly where the gate runs).

Touch points (exact):

1. **Delivery**: relay side (`bin/build-tgweb.sh` + the thing that writes
   `dist/relay-bootstrap.js`) adds e.g.
   `globalThis.TELEGRAM_WEB_SESSION_BOOTSTRAP = { dcId, isTest, keys: {
   [dcId]: authKey }, userId }` — sourced from the vault session the relay
   holds.
2. **Main-thread read**: `src/util/sessions.ts` — in `hasStoredSession()`
   (line 13) and `loadStoredSession()` (line 96) / the slot-assembly inside,
   after the localStorage checks fail, read
   `(globalThis as { TELEGRAM_WEB_SESSION_BOOTSTRAP?: ApiSessionData }).TELEGRAM_WEB_SESSION_BOOTSTRAP`
   and treat it as session-present / synthesize the `ApiSessionData` shape
   (`mainDcId`, `keys`, `isTest`) that `client.start()` already consumes
   (`src/api/gramjs/methods/client.ts:104,144-159`). Storage key names
   involved: `account1` slot (`dcId`, `dc{n}_auth_key`), legacy `user_auth`.
   Gate function name: `hasStoredSession()`; authoritative flip remains
   `checkAuthorization` → `authorizationStateReady`.
3. **Surface `userId`** if needed (`updateSessionUserId` `sessions.ts:170-174`).

Recommended **fallback design**: gate short-circuits but the worker's
`loadStoredSession()` must also serve the bootstrap payload (it calls
`hasStoredSession()` first at `sessions.ts:97`, so a single shared helper keyed
to the global covers both). Alternative minimum-touch shape (a-prime): seed
**`localStorage['account1']`** directly with the slot JSON before the bundle
runs (relay-bootstrap does `localStorage.setItem('account1', JSON.stringify({dcId, ...})`)
in a try/catch) — zero new read logic, works through the existing
`loadSlotSession`/`hasStoredSession` unchanged. **This is the smallest honest
shape and the one to implement first.**

## Blockers / timing analysis

- **No ordering blocker.** All existing patches deliver via synchronous
  main-thread globals in `relay-bootstrap.js` (`dist/index.html:60`), and the
  gate `App.tsx:178` reads synchronously at first render — strictly after the
  bootstrap script executes. The gate await point is not a blocker.
- **The gate is optimistic, not authoritative.** Seeding only skips the QR
  screen. The real "logged in" still requires `updates.getState()` to succeed
  over the dialed relay connection (`client/auth.ts:99-107`,
  `TelegramClient.ts:1321`). The relay wire leg is proven, so this should pass
  if the vault `authKey`/`dcId` are correct for the account the relay routes.
- **`authKey` must be a raw base64/hex auth key byte blob for the seeded DC**;
  gramjs `AuthKey.setKey` expects the key bytes — a wrong encoding surfaces as
  `checkAuthorization` failure → the QR callback fires anyway (silent fallback,
  not a crash).
- **User data gap**: `updates.getState()` returns state but not the user
  profile; chat rendering also needs `fetchCurrentUser` etc. The seeded path
  must expect the worker to hydrate `me` normally (same as a first login) —
  no extra work, but the first frames after seed will show a loading shell, not
  instantly populated chats.

## Honest risk list after seeding

1. **Wrong/absent `dcId`+`authKey` pair** → QR screen returns (silent), even
   with the wire proven — the seed is degenerate.
2. **`authState` ordering race**: if `authorizationStateWaitQrCode` lands
   before the seed becomes readable (e.g. bootstrap script ordering regresses,
   or a future worker-injected auth via 0003 channel is used *instead* of
   main-thread globals), the switch at `App.tsx:166` wins over the
   `hasStoredSession()` fallback at `:178`.
3. **Multi-account/`ACCOUNT_SLOT`**: if the relay serves slot `>1`, intended
   slot key differs (`account{n}`) and the legacy path requires `id` + `dcID`
   in `user_auth` (`sessions.ts:26`) — trivially seeded too, but must be done
   consistently for slot and legacy, or checked in `checkSessionLocked`.
4. **Passcode screen**: `hasPasscode` branch (`App.tsx:181`) can still show
   lock even with a seeded session if a passcode/`sessionEncrypted` IDB state
   exists.
5. **Auth key format drift** (telegram-tt or gramjs regenerates keys on
   upgrade) — seed becomes stale until first real login rewrites `account1`.
6. **E2E flake**: localStorage injection is process-visible and shared per
   origin; tests must clear the seeded key between runs
   (`clearStoredSession`/`clearStoredLegacySession`, `sessions.ts:76-94`).

Verified leaf evidence (parallel probe):
- storage keys: `config.ts:47-48`, `sessions.ts:13-73,96-121`,
  `multiaccount.ts:100-102`;
- gate: `App.tsx:149-186` (QR `:166-169`, ready `:173-175`,
  hasStoredSession `:178-180`), `sessions.ts:13-35`,
  `client/auth.ts:99-107`, `TelegramClient.ts:1321`;
- config channel: `worker/types.ts` (0003), `connector.ts:92-100,144`,
  `worker.ts:61-67`, `Utils.ts:198-216` (0001/0004),
  `PromisedWebSockets` ticket append (0004), `dist/relay-bootstrap.js`,
  `dist/index.html:60`.