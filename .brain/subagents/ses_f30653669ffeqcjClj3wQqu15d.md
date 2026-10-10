# Subagent report `ses_f30653669ffeqcjClj3wQqu15d`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f36e27097ffedHDUI2jGZocX9t`
- title: Probe telegram-tt auth gate (@general subagent)
- started: 2026-09-23T18:50:22Z
- messages: 12
- tokens in/out/reasoning: 67062/7917/0

---

Evidence written to `docs/evidence/2026-09-23-cycle8-auth-gate-probe.md`.

- **Storage keys**: session lives as localStorage single JSON blob key `account1` (slot per-DC `dc{n}_auth_key` + `dcId`; `sessions.ts:50`, `multiaccount.ts:100-102`) with legacy `user_auth`/`dc{n}_auth_key` (`config.ts:47-48`, `sessions.ts:65-73`); gramjs `sessions/Memory.ts` is a stub.
- **Gate**: `App.tsx:149-186` — `else if (hasStoredSession()) page='main'` (`:178-180`, sync localStorage read `sessions.ts:13-35`) is the optimistic skip-fallback; authoritative flip is `checkAuthorization`→`authorizationStateReady` (`client/auth.ts:99-107`, `TelegramClient.ts:1321`); QR shows via `authorizationStateWaitQrCode` (`:166-169`).
- **Config-channel**: 0003 rides `initApi` third arg `RelayConfig` (connector.ts:144 → worker.ts:61-67), but 0001-0004 globals arrive via synchronous `dist/relay-bootstrap.js` before the bundle (`index.html:60`) — available on main thread at first render.
- **Seam (a-prime, recommended)**: extend `relay-bootstrap.js` to `localStorage.setItem('account1', {dcId, dc{n}_auth_key,...})` before app boot — zero client reads; worker `loadStoredSession()` picks it up via existing `hasStoredSession()` (`sessions.ts:97`). No ordering blocker.
- **Top blocker risk**: seed's `authKey`/`dcId` mismatch → `checkAuthorization` fails silently → QR returns anyway.
