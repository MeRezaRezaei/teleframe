# Cycle-8 browser E2E evidence — 2026-09-23

Companion to `docs/evidence/2026-09-23-cycle8-stack-up.md` (stack RUNNING,
wire leg proven). This file covers the **browser-visible** half: a real
headless Chromium (Playwright, `chromium-1228` via
`/home/me/.cache/ms-playwright/chromium-1228/chrome-linux64/chrome`, engine
version-matched with `npx playwright --version` = 1.49.2 in the repo's
`/home/me/node_modules`) loading `http://127.0.0.1:8765/tg`.

## Verdict: E2E-FAIL (login screen) — with the precise, honest cause

The infeed stack IS up and the relay IS wire-correct. What fails is the
**browser-auth seam**: a clean browser cannot reach the vault account's chats
because the **served bundle ships no seeded client session**, so the stock
telegram-tt client gates on its built-in **QR/phone login screen**.

- Non-negotiable acceptance of this cycle: *"sees the vault account's chats
  with NO stock QR/phone login screen, and follows an account switch."*
- Observed: **stock QR login screen is exactly what renders.** No chat list,
  `HAS_LOGIN_SCREEN=true`, `HAS_CHAT_LIST=false`. The acceptance is not met.
- This is **not** a "stack down" result. Web `/tg` = 200, relay seated + the
  browser's obfuscated2→WS dial is answered with a fresh DH seat and real
  upstream RPC dispatch (see Wire-leg proof below). The blocker is strictly the
  client-side auth gate, which the current patches (0001–0003, transport-only)
  deliberately do not bypass.

### Console cause chain (reproduced across 2 separate browser runs)

```
[log] [QR] Login screen gate fired — stock LoginManager, no seeded session
[error] TypeError: Failed to fetch        (worker → relay WS obfuscated2 dial, HTTP fallback)
[log] [WARN] - [Using fallback connection]
[log] [ERROR] - [HTTP connection failed attempt: …]
[log] DOM: title="Telegram", hasLoginText(true) QR, chatCandidates=0, avatarCount=0
```

Two headless runs (`/tmp/cycle8-e2e.js` and the post-pump
`/tmp/cycle8-browser-post.js`) both landed on

> **Log in to Telegram by QR Code — Open Telegram on your phone |
> Go to Settings > Devices | Add Device | Point your phone at this screen**

## Browser-visible facts (probe, both runs)

| Probe | value |
| --- | --- |
| GET `http://127.0.0.1:8765/tg` | **200** |
| served bundle | `dist/relay-bootstrap.js` with `TELEGRAM_WEB_LIVE_ENDPOINT` + relay `TELEGRAM_WEB_RELAY_SERVER_KEY` globals |
| `TELEGRAM_WEB_LIVE_ENDPOINT` | `ws://127.0.0.1:8767/apiws` (relay term) |
| relay server key FP (baked / vault) | `682211241910461304` (current; old `7cdc937b…` obsolete) |
| DOM title | `Telegram` |
| HAS_LOGIN_SCREEN | **true** (QR text) |
| HAS_PHONE_LOGIN / CODE | hidden behind QR tab |
| HAS_CHAT_LIST | **false** |
| VISIBLE_CHAT_COUNT | 0 |
| WS dial to relay | opens; obfuscated2 header + DH engaged (see wire proof) |
| account switch endpoint | `POST /teleframe/accounts/1/switch` → **200** `{"ok":true,"account_id":1,"live_endpoint":null}` (authed via given Sanctum token) |

Screenshots saved: `docs/evidence/2026-09-23-cycle8-tg-render.png` and
`docs/evidence/2026-09-23-cycle8-tg-switched.png` (QR render; neither shows a
chat list).
Probe JSON saved: `/tmp/cycle8-probe.json` + `/tmp/cycle8-browser-post.console.log`.

## Wire-leg proof (relay ↔ vault session) — independent, exit 0

Browser-shaped binary-client probe terminating in the **same** relay the
browser dials proves the leg itself is healthy (fresh seats succeed; the EOF
seen above is the idle live-conn staleness documented in cycle-7 evidence):

```
PASS  obfuscated2 header (abridged tag, dc id=1)
PASS  tcp+ws/101 upgrade, Sec-WebSocket-Protocol binary echoed
PASS  DH seated: req_pq_multi → req_DH_params → set_client_DH_params → dh_gen_ok
      server_fp=682211241910461304 ≡ vault RP (relay identity confirmed)
PASS  help.getConfig → config
PASS  updates.getState → updates.state        (pts=…, vault-seated updates gate)
PASS  users.getUsers → user id=1724372757 self=true
PASS  users.getFullUser → users.userFull
PASS  auth.exportLoginToken → auth.loginToken (local terminal answer)
PASS  ping_delay_disconnect → pong
```

Relay log confirms real upstream dispatch on `help.getConfig`,
`updates.getState`, `help.getFullUser` with
`teleframe.mtproto.connection.call … phase=done`.

## What would make this cycle green (next-owner notes)

1. The browser cannot reach chats from a **clean profile** with the shipped
   bundle. To prove "no stock QR", the served client must be **seeded with an
   existing authorized session** against the relay (LocalDb/gramjs authKey +
   app session). Supporting seams already exist to mirror:
   - `src/Teleframe/Stage/` — stage/registry infra that hydrographs session
     context onto a latent vault scope;
   - `RelayFactory::bridgeFor()` + `RelayFrameDialBridge` — the binary-frame
     seam that can carry a pre-seated encrypted connection to the worker;
   - `tgweb-patches/0003-relay-config-channel.patch` — the main→worker global
     channel that already delivers `TELEGRAM_WEB_RELAY_SERVER_KEY` into the
     GramJS worker at `initApi`; same channel can deliver an authored
     session/seed so LoginManager short-circuits.
2. Alternatively accept the QR screen as the intended async-login seam and
   prove the follow-through with a seeded session saved in browser storage
   (documented as the human-in-browser step in the stack-up doc).

## Processes (unchanged, as-left)

- 8765 web: pid 667848/667817, `php artisan serve` (started above log tail;
  `curl /tg` → 200).
- 8767 relay: pid 1939814, `teleframe:relay --socket=websocket`
  (`TF_RELAY_PORT=8767`, vault terminal, relay RSA key). Pre-existing; not
  restarted.
- `/tmp/cycle8-*` probe + `/tmp/cycle8-browser-*.js` scripts left under `/tmp`.

## Post-seq-fix screenshot forensics (2026-09-23, appended)

`2026-09-23-cycle8-tg-after-seqfix.png` (17:55, 25,350 bytes) was saved after
relay seq_no fix `9e239d4f` (`teleframe:regenerate` re-stamp; no new commit).
File-tool forensics — no image viewing — classify it as **QR-STILL**, matching
the two known QR screenshots. This supersedes nothing above: `grep after-seqfix
docs/evidence/` has zero hits, so no prior md recorded this re-probe
(re-probe dispatch 429'd per cycle notes; an unlogged run nonetheless saved
this PNG).

Decisive probes:

- **Byte pair (all 1400x900 RGB; md5 all differ):** `cmp -l` render vs
  after-seqfix = **24007** differing bytes of 25350 (EOF at 25350), switched
  vs after-seqfix = **23551** (EOF). ~95% of bytes differ — but PNG
  re-compression rewrites bytes for near-identical pixels, so this alone is
  inconclusive and consistent with same-content regeneration.
- **Downscaled 8-colour histogram (`convert -resize 200x129! -colors 8 …`):**
  all three files are ~98% white —
  `render` 25289 / `switched` 25312 / `after-seqfix` 25315 of 25800 px pure
  white; the remaining ~500 px are the identical tiny populations `#A4A4A3`
  (QR tile anti-aliasing, 175–177 px) and `#B1CAE2`/`#5F8EBC` (button/logo
  blue, ~300 px). A chat list (text rows + avatars) would show thousands of
  non-white pixels and row-level entropy; ~400 dark/blue pixels in one block
  is a QR login frame, not a message list.
- **OCR (`tesseract`, exit 0):** after-seqfix and render produce
  **byte-identical text** — `Log in to Telegram by QR Code / Open Telegram on
  your phone / Go to Settings > Devices / Add Device / Point your phone at
  this screen to confirm login`. No usernames, message previews, or chat
  strings. This is the stock QR gate verbatim.

**Verdict: QR-STILL.** After the seq_no fix the browser still lands on the
stock QR login screen (`HAS_LOGIN_SCREEN=true`); the vault account's chat list
is NOT shown. The fix did not close the cycle-8 acceptance. Evidence file:
`docs/evidence/2026-09-23-cycle8-tg-after-seqfix.png`.

## Evidence file + commit order

Commit only this evidence file and the two screenshots under
`docs/evidence/`. No `src/` changes. No commit was made in this run — pending
review.
