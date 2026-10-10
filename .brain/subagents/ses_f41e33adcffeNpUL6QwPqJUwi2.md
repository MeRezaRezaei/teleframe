# Subagent report `ses_f41e33adcffeNpUL6QwPqJUwi2`

- agent: `general`
- model: `{"id":"opencode-zen/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f42066417ffeCCWIS4k5rvS4Vt`
- title: Research GramJS DC interception (@general subagent)
- started: 2026-09-20T09:19:11Z
- messages: 17
- tokens in/out/reasoning: 102301/8854/0

---

Investigation complete. Summary of evidence:

## (a) Patch points for DC override
Single choke point: `getDC()` in **`src/lib/gramjs/Utils.ts:182`** hardcodes `zws1..5.web.telegram.org:443` (template `` `zws${id}${download?'-1':''}.web.telegram.org` ``). All connects flow through it: `TelegramClient._initSession` (client/TelegramClient.ts:366), `_switchDC` (:529), `_connectSender` (:605, covers file-download `-1` DCs), and session restore `CallbackSession.load` (sessions/CallbackSession.ts:36). There is no `src/config/` dir; `src/config.ts` only holds `TELEGRAM_API_ID/HASH` (:41-42). In **dist/**, the baked copy lives in the API worker **`dist/worker-CwTDFnsT.js`** (also carries `wss://${ip}:${port}/apiws` and HTTPS `/apiw1` long-poll URLs).

## (b) Runtime config editing viable?
No. No config asset ships (no config.json; `browserconfig.xml` is favicon-only). Worse, the minified worker splits hostnames across a template literal — only `zws1`…`zws5` and `.web.telegram.org` appear as separate fragments, so textual replacement is fragile. Runtime editing of dist/ is not viable; rebuild is required.

## (c) GramJS MTProxy/custom-endpoint
**MTProxy: not supported** — `TelegramClient.ts:265` "TODO add proxy support"; `proxy: undefined` in InitConnection (:279). Transports only TCPAbridged/TCPObfuscated/Http (network/connection/index.ts). **Custom DC endpoint: no flag**, but since addresses come solely from `getDC()`, overriding that function is the whole mechanism (covers auth, main, exported download senders, and test-server mode).

## (d) Recommended interception
Build-time bake: patch `getDC()` (optionally reading a new `TG_DC_HOST` build env, mirroring `vite.config.ts:184` `setViteEnv`) to return your relay host(s), then rebuild dist. Your relay must terminate MTProto-over-WebSocket `wss://…/apiws` (fallback HTTPS `/apiw1`). Session authKeys stay keyed by dcId in IndexedDB (`CallbackSession.getSessionData`), so dcId semantics survive — multi-account/middle-box works per-dcId.

## (5) Runtime config fetch
None. Only MTProto `help.getConfig` (`src/api/gramjs/methods/misc.ts:18`, `TelegramClient.ts:347/771`) — used for limits/dcOptions, never for the connection host.
