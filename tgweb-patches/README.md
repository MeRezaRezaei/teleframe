# tgweb-patches — relay patches for the vendored telegram-web client

Patches in this directory are applied on top of the bare `tgweb/` checkout
(upstream `Ajaxy/telegram-tt`, HEAD `9cb10b2`), by
`bin/build-tgweb.sh`, before `npm run build`. They let the browser client
connect THROUGH this package's relay instead of Telegram's own servers, gated
on an endpoint flag so the default build behaves byte-for-byte like stock.

Owned by W2 (this dir is tracked in the parent repo; `tgweb/` stays
gitignored).

## Patch list

| Patch | What it does |
| --- | --- |
| `0001-getdc-host-override.patch` | Live-endpoint override for the DC selection + connection-address path. When the endpoint flag is set, every DC resolves to the relay endpoint for the chosen transports; when it is unset the stock `zws{N}.web.telegram.org` / `apiws` / `apiw1` behavior is unchanged. |
| `0002-relay-server-key.patch` | Lets the browser client accept the package's relay RSA server key during MTProto master-key auth. When the key flag is set (`TELEGRAM_WEB_RELAY_SERVER_KEY` runtime global, or the build-time bake), the relay key `{fingerprint, n, e}` is merged into GramJS's `SERVER_KEYS` map so `resPQ.serverPublicKeyFingerprints` lookup succeeds; when it is unset the stock Telegram server keys are unchanged. |
| `0003-relay-json-transport.patch` | DOES NOT EXIST as code. See the "JSON relay transport — feasibility design" section below; a JSON wire transport is not implementable within the current client shape, so we document the design instead of shipping a broken patch. |

### 0001 — live-endpoint override (5 source files, minimal)

Flag resolution (highest wins):

1. `globalThis.TELEGRAM_WEB_LIVE_ENDPOINT` — runtime global. On the main
   thread this is `window.TELEGRAM_WEB_LIVE_ENDPOINT`; the code reads
   `globalThis`, so the same gate also works wherever GramJS executes.
2. Build-time bake: env `TELEGRAM_WEB_LIVE_ENDPOINT` (or `TG_DC_HOST`) at
   `vite build` time. `bin/build-tgweb.sh` forwards these into the build env;
   `vite.config.ts` maps them to `TG_TELEGRAM_WEB_LIVE_ENDPOINT`, which is
   statically inlined into BOTH the main bundle and the worker bundle.

Changes:

- `src/lib/gramjs/Utils.ts` — `getDC()` (the single DC choke point,
  `src/lib/gramjs/Utils.ts:182` stock) now returns the relay host/port when
  the flag is set (`parseTelegramWebLiveEndpoint`), and unchanged DCs
  otherwise. Adds exported helpers `getTelegramWebLiveEndpoint()` and
  `getTelegramWebLiveUrl(transportScheme)`. All five `zws{N}` DC ids resolve
  to the one relay endpoint — the relay routes per ticket/account server-side,
  so the `downloadDC`/`-1` distinction is intentionally dropped while relayed.
- `src/lib/gramjs/extensions/PromisedWebSockets.ts` — `getWebSocketLink()`
  (`:81` stock) returns the relay URL verbatim when the flag is set and the
  endpoint is a `ws(s)` target (or a bare hostname → `wss://{host}/apiws`);
  otherwise stock `wss://{host}:{port}/apiws[_test][_premium]`.
- `src/lib/gramjs/extensions/HttpStream.ts` — `HttpStream.getURL()` (`:67`
  stock) same override for the HTTP long-poll transport (`https://{host}/apiw1`
  for a bare hostname; `http(s)` endpoints used verbatim).
- `vite.config.ts` — adds `TG_TELEGRAM_WEB_LIVE_ENDPOINT` to the `setViteEnv`
  block (`:174`) so `import.meta.env.TG_TELEGRAM_WEB_LIVE_ENDPOINT` is a real
  build-time constant.
- `src/@types/global.d.ts` — types the new `ImportMetaEnv` key.

Scheme handling: a `wss://` endpoint only drives the WebSocket transport (the
HTTP fallback keeps its stock URL so it can still reach `apiw1`); an `https://`
endpoint only drives the HTTP transport. This mirrors the existing
dual-transport design where the WS connection is primary
(`TelegramClient.ts:319-334`: `_connection` = `ConnectionTCPObfuscated`,
`_fallbackConnection` = `HttpConnection`).

### 0002 — relay server RSA key (3 source files, minimal)

MTProto master-key auth (`Authenticator.ts` Step 2) loops
`resPQ.serverPublicKeyFingerprints` and looks each up in GramJS's `SERVER_KEYS`;
a relayed connection presents the package's own RSA key, so the client would
throw `SecurityError 'Step 2 could not find a valid key for fingerprints'`
unless that key is accepted. This patch merges the relay key into the map.

Key resolution (highest wins):

1. `globalThis.TELEGRAM_WEB_RELAY_SERVER_KEY` — runtime global. A single string
   `"fingerprint:n:e"` (colon-separated decimal strings, e.g.
   `"-1234567890123456789:2147483647:65537"`), split on `:` and parsed with
   `BigInt`/`Number` into `{fingerprint, n, e}`. On the main thread this is
   `window.TELEGRAM_WEB_RELAY_SERVER_KEY`; the code reads `globalThis`, so the
   same gate works wherever GramJS executes.
2. Build-time bake: the three env vars `TELEGRAM_WEB_RELAY_SERVER_KEY_FP`,
   `TELEGRAM_WEB_RELAY_SERVER_KEY_N`, `TELEGRAM_WEB_RELAY_SERVER_KEY_E` at
   `vite build` time, all three required together. `vite.config.ts` maps them
   to `TG_TELEGRAM_WEB_RELAY_SERVER_KEY_{FP,N,E}`, statically inlined into the
   bundle via `import.meta.env`.

Changes:

- `src/lib/gramjs/crypto/RSA.ts` — reads the key gate (`getRelayServerKey`) and
  merges the relay key into the `SERVER_KEYS` map (`addRelayServerKey`, wrapping
  the existing `reduce` — the `const` binding is never reassigned). `encrypt()`
  and the `Authenticator.ts` fingerprint lookup then resolve the relay key by
  fingerprint exactly like the stock keys.
- `vite.config.ts` — adds the three keys to the `setViteEnv` block so
  `import.meta.env.TG_TELEGRAM_WEB_RELAY_SERVER_KEY_{FP,N,E}` are real
  build-time constants.
- `src/@types/global.d.ts` — types the three new `ImportMetaEnv` keys.

Fingerprints are SIGNED bigints in this codebase (negative magnitude, matching
GramJS convention) — bake the relay fingerprint as its signed decimal form.

When neither the runtime global nor the bake is set, the map is byte-for-byte
identical to stock and the default build is unchanged. Only the stock
Telegram keys are accepted.

## How to build with them

LIVE GATE — a full dist rebuild requires real Telegram credentials and is NOT
performed in CI or by default:

```bash
# 1. Create credentials at my.telegram.org (the same pair the engine uses is fine).

# 2. Bake the relay endpoint into the bundle AND point it at the relay:
TELEGRAM_API_ID=12345 TELEGRAM_API_HASH=abcdef \
TELEGRAM_WEB_LIVE_ENDPOINT='wss://relay.example.com/apiws' \
./bin/build-tgweb.sh
# TG_DC_HOST='relay.example.com' is accepted as an alias for the bare-host form.

# 3. The built dist/worker-*.js carries the baked endpoint (GramJS runs inside
#    the web worker, so a main-thread window global would NOT reach it — use
#    the bake for relay builds).
```

Runtime-only override (no bake): host the built bundle and set
`window.TELEGRAM_WEB_LIVE_ENDPOINT` before the app boots. This works wherever
the code executes on the main thread; for the worker path rely on the baked
env (`src/api/gramjs/worker/worker.ts` instantiates the client, so
`document`/`window` are not its global scope).

When neither env nor runtime global is set, the bundle is stock Telegram Web A:
all DCs resolve to `zws{N}[.-1].web.telegram.org`, port 443, and transports
build stock `wss://…/apiws` / `https://…/apiw1` URLs.

## Verifying the patches

```bash
git -C tgweb apply --check ../tgweb-patches/0001-getdc-host-override.patch
```

`bin/build-tgweb.sh` runs the same checks (`git apply --check`) before applying
each patch and fails loudly on a mismatch.

## Server-side terminus (LANDED 2026-09-21)

The server-side terminus a patched client's transport terminates into is
LANDED (Wave C shape #2, commit `8c9f1a6e`, extended 2026-09-21 by
`RelayFactory::bridgeFor()`): a relayed vault account's scope is bound to the
client-in seam with zero dialing, zero vault reads at build, and no session
string ever crossing the seam.

- `RelayFactory::terminalFor($ctx)` — OUTBOUND `RelayMessage`s from the
  account's filter onion dispatch through the vault account client; the RPC
  reply comes back as the produced INBOUND message.
- `RelayFactory::bridgeFor($ctx)` — the client-in frame-dial seam returns a
  `RelayFrameDialBridge` whose `surface()` is an `EncryptedConnection` lazily
  seated on the SAME vault account scope the onion/terminal resolve
  (`RelayFrameDialBridge::lazy()` derives the connection + `SessionData` from
  the scope client's `getSession()` on first use). A patched client's binary
  frames terminate into it via `pumpFrame()`. Building a bridge never resolves
  the vault, never decodes a session string, and never dials — the socket
  opens lazily on the first RPC.
- Multi-account switching is unchanged in spirit:

  `RelayFrameDialBridge::swapScopeResolver()` = swap the scope resolver behind
  the ticket; the SAME bridge re-seats on the other account on next use.

The live dist rebuild / bake remains an OPT-IN gate (real
`TELEGRAM_API_ID`/`TELEGRAM_API_HASH`), is NOT part of CI, and no dial is ever
claimed without real-harness verification. Zero credentials cross these seams.

## JSON relay transport — feasibility design (instead of patch 0003)

**Decision: implementable as a CODE patch? NO. Documented design below.**
Accuracy beats a fake patch: a JSON transport is not feasible within the
current client transport abstraction, and inventing a wire format is
explicitly against the settled contracts (do NOT invent formats — match what
EXISTS).

Why it is not feasible in scope, with file:line evidence:

1. The client's end-to-end RPC path is **binary MTProto over an obfuscated
   framing**, not JSON:
   - Default connection is `ConnectionTCPObfuscated` (transport-obfuscated
     WebSocket), HTTP long-poll as fallback — `src/lib/gramjs/client/TelegramClient.ts:127-128`.
   - Connections are built from a host/port DC object and handed to a
     `MTProtoSender` — `TelegramClient.ts:319-334` (main), `TelegramClient.ts:604-622` (exported senders).
   - Every transport encodes the auth-key-encrypted MTProto message stream via
     `Connection`/`ObfuscatedConnection` (`src/lib/gramjs/network/connection/Connection.ts:176-211`),
     the obfuscated2 handshake (`TCPObfuscated.ts:39-79`) and the abridged
     packet codec (`TCPAbridged.ts:12-64`). There is no point in this chain
     where a plaintext TL request exists as a JSON-serializable value.
2. **No client-addressable JSON endpoint exists.** The only settled network
   contracts are the account-control surface (Wave A): `POST
   /teleframe/relay/redeem` consumes a ticket once and returns
   `{ok, account_id, dc_id}` — a server-side redeem, not a stream. The Wave-B
   `RelayMessage` value object
   (`src/Teleframe/Control/RelayMessage.php`) is an in-process PHP
   abstraction (outbound/inbound, `withMethod`/`withParams` rewrite,
   `replace` short-circuit), not a wire format. The relay terminus that now
   exists server-side (see "Server-side terminus (LANDED 2026-09-21)")
   terminates BINARY MTProto frames into a vault-seated `EncryptedConnection`
   — it deliberately does NOT add a JSON endpoint.
3. The research ruling for this wave (Wave D) is the **getDC bake + patched
   transport bridging into the package's `EncryptedConnection`** — i.e. the
   client keeps speaking binary MTProto-over-WebSocket and the relay swaps the
   scoped vault session behind the ticket. A `{ticket}` → `{result|update}`
   JSON wire would require (a) inventing method-invoke + update-stream
   contracts the server does not expose, (b) a JSON endpoint the landed
   client-in terminus deliberately does not add (see "Server-side terminus
   (LANDED 2026-09-21)" — it terminates binary MTProto frames, not JSON), and
   (c) a parallel update-delivery path that bypasses the entire
   `difference`/`handleGramJsUpdate` pipeline that the UI depends on
   (`src/api/gramjs/methods/client.ts:131`). All three are out of scope here.

**Design verdict (post-terminus):** the JSON transport design is permanently
shelved. A thin `Connection`/`HttpStream`-style transport speaking a
`RelayMessage` envelope over the relay socket would still require the three
out-of-scope items above, and the terminus that now exists terminates the
client's existing binary MTProto-over-WebSocket path into a vault-seated
`EncryptedConnection` (`RelayTerminal`/`RelayFrameDialBridge` via
`RelayFactory::terminalFor()` + `bridgeFor()`) — so no new wire format is
needed or wanted: patch 0001 + the existing transports terminating into the
landed server terminus remain the correct client contract.