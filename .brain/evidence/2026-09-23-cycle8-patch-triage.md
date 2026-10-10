# Cycle-8 patch triage — 2026-09-23

Triage of uncommitted work from a previous agent whose assigned task was
**session seeding** (make the served browser bundle skip the stock QR gate →
Cycle-8 acceptance: *"sees the vault account's chats with NO stock QR/phone
login screen"*). The agent instead produced an **auth-ticket seam** and left no
evidence. This file determines what the work is, whether it is sound, and
recommends keep/commit vs revert.

## What each change does

| Change | Effect |
| --- | --- |
| `bin/build-tgweb.sh` (M) | Bakes two new runtime globals into `dist/relay-bootstrap.js` — `TELEGRAM_WEB_RELAY_TICKET_URL` and `TELEGRAM_WEB_RELAY_BEARER` — same pattern as the existing `TELEGRAM_WEB_LIVE_ENDPOINT` / `TELEGRAM_WEB_RELAY_SERVER_KEY` (env-conditional `printf` + `relay_js_quote`). |
| `tgweb-patches/0002-relay-server-key.patch` (M) | Only patch-header **index-line** (blob-hash) changes, re-based so 0002 chains into 0003's RSA.ts edit (`…2764712..520fc11`, matching 0003's warm base). No semantic change. |
| `tgweb-patches/0003-relay-config-channel.patch` (M) | Extends the main→worker relay-config channel: `RelayConfig` gains `ticketUrl`/`bearer`; `collectRelayConfig()` reads the two new globals and passes `args[2]`; `worker.ts` seeds them into worker `globalThis`; RSA.ts gains the relay-key-aware `SERVER_KEYS` mapping. |
| `tgweb-patches/0004-relay-ticket-seam.patch` (new) | GramJS-side one-shot ticket mint: `getRelayTicketUrl()` / `getRelayBearer()` / `obtainRelayTicket()` in `src/lib/gramjs/Utils.ts` (same-origin `POST` to the mint URL, Bearer optional, `?ticket=` appended to the WS dial in `PromisedWebSockets.getWebSocketLink`, which is made `async`; `connect()` accordingly awaits). |

## CRITICAL QUESTION — does this seed a client session to skip the QR gate?

**NO.** Nothing in 0001–0004 or the build script writes telegram-tt session
storage, nor pre-populates `authKey` / `dcId` / `userId`, nor touches the app
`LocalDb`. Evidence:

- 0004 touches only `Utils.ts` (ticket helper fns) + `PromisedWebSockets.ts`
  (URL append). Grep for `authKey|dcId|userId|seed|LocalDb|state-auth-key|
  StateKey|session-storage|setAuthKey|saveSession` across `tgweb-patches/`
  returns only `TG_TEST_SESSION` (0001 vite env plumbing, pre-existing) and
  `LocalDb` (0003's `args: [ApiInitialArgs, LocalDb, RelayConfig?]` — the
  **existing** localDb passed through unchanged, not seeded).
- 0003's worker "seed" is `relayGlobals.TELEGRAM_WEB_*` — relay **config**
  globals, not a Telegram session.
- The dirty `tgweb/` src working tree is byte-identical to the four patches
  applied (see apply-check), so nothing else hides there either.

Consequence: even fully green, `HAS_LOGIN_SCREEN=true` and the stock QR gate
still renders. This work does **not** close the Cycle-8 acceptance gap.

## Soundness checklist

- **`bash -n bin/build-tgweb.sh`** → `SYNTAX OK (exit 0)`.
- **Patch application (fresh-source probe)**. tgweb is present (a nested,
  teleframe-ignored git repo at HEAD `9cb10b2 [Build]`). Applied the series on
  a pristine detached worktree of HEAD, using the build script's exact glob
  order:

  ```
  === 0001-getdc-host-override.patch === APPLIED OK
  === 0002-relay-server-key.patch     === APPLIED OK
  === 0003-relay-config-channel.patch === APPLIED OK
  === 0004-relay-ticket-seam.patch    === APPLIED OK
  diff -r --brief src … PRISTINE vs tgweb/src … → SRC IDENTICAL TO DIRTY TREE
  ```

  0002 checked alone against pristine HEAD *fails* (`global.d.ts:18`,
  `vite.config.ts:185`, `RSA.ts:8`) — expected: its context depends on 0001
  (also touching `global.d.ts:18`/`vite.config.ts`) and it chains into 0003's
  RSA edit. Applied in the ordered series (as `build-tgweb.sh` does:
  `for patch in ../tgweb-patches/*.patch`), every patch applies cleanly and the
  result matches the working tree exactly → **reproducible**.
- **Stock build unchanged** (no `TELEGRAM_WEB_RELAY_TICKET_URL`/`BEARER`):
  - Build script: both baked only under `if [ -n "${VAR:-}" ]` — a stock env
    writes neither global.
  - 0003 `collectRelayConfig()`: returns `undefined` when none of
    `webLiveEndpoint|serverKey|ticketUrl` set → no relay config → stock path.
  - 0004 `obtainRelayTicket()`: returns `undefined` when no ticket URL (no
    fetch); `getWebSocketLink` appends `?ticket=` only when `liveUrl` exists.
- **Global-name consistency**: `TELEGRAM_WEB_RELAY_TICKET_URL` /
  `TELEGRAM_WEB_RELAY_BEARER` spelled identically in the build-script bake,
  connector.ts collect, worker.ts seed, and Utils.ts read.
- **Async change safe**: `getWebSocketLink`/`connect` became `async`; every
  caller already awaits (`Connection.ts:95,254`, `MTProtoSender.ts:442,592`).
- **No string/escaping bug**: `relay_js_quote` escapes `\` and `"`; new
  `printf` lines mirror the existing ones; sed anchor unchanged.
- **Live gates**: none run here (needs real credentials / ran relay). Not part
  of this triage.

## Relation to the committed W-02 relay gate

The seam is **not** a dangling client half. The server-side gate exists and is
committed: `src/Core/MTProto/Transport/WebSocketRelayServer.php` validates
`Authorization: Bearer <ticket>` or `?ticket=` at the WS upgrade via a
`$ticketValidator` callback; `Dashboard/RelayTicketController.php` mints via
`Laravel/Services/RelayTicketBroker.php` (one-shot, Redis-backed, bound to an
account id), wired in `DashboardRoutes.php` and `RelayCommand.php`. 0004's mint
+ URL append feeds exactly that validator.

## Recommendation: **(a) KEEP + COMMIT as-is**

Self-contained, reproducible (ordered chain applies cleanly to pristine tgweb
HEAD and reproduces the working tree), stock-default safe, `bash -n` clean, and
it feeds an already-committed server gate — honest, well-scoped incremental
work for the W-02 ticket-gate feature. It is **not** session seeding, so it
does not falsely claim to close Cycle-8. Commit **all four patch units**
(`bin/build-tgweb.sh` + 0002 re-base + 0003 extension + new 0004) as one unit;
the 0002/0003 deltas are re-bases required to keep the series coherent (0002's
modified RSA blob must be 0003's warm base). Do NOT commit the dirty `tgweb/`
tree (teleframe-gitignored build output) and do NOT claim QR-gate closure.

Note for the record: the worktree also holds uncommitted
`docs/evidence/2026-09-23-cycle8-browser-e2e.md` (M) and
`docs/evidence/2026-09-23-cycle8-tg-after-seqfix.png` (??) — evidence-scope,
out of this triage's patch scope.

## Remaining gap to Cycle-8 success

This work does **not** seed a client session, so with it committed the browser
still renders the stock QR/phone login screen (`HAS_LOGIN_SCREEN=true`). Cycle-8
goes green only via real session seeding: pre-populate the served client's
telegram-tt storage (`authKey`/`dcId`/`userId`) for an existing vault account —
e.g. by extending the 0003 main→worker channel (the doc's "same channel can
deliver an authored session/seed") or via `RelayFactory::bridgeFor()` carrying
a pre-seated encrypted connection to the worker. Until then, the acceptance
criterion is unmet and the QR screen is the intended fallback seam.