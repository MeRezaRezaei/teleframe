# Subagent report `ses_f3c4ef52fffe3pt6xtU6lX1oMe`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3cab5949ffekI0UNi8hsGVg15`
- title: tgweb patch + rebake spec (@general subagent)
- started: 2026-09-21T11:19:14Z
- messages: 19
- tokens in/out/reasoning: 52704/16710/0

---

Spec delivered: `/tmp/orch-waveC/rebake.md`, status at `/tmp/orch-waveC/status`.

1. **Patch status: NOT applied.** `tgweb-patches/` has one code patch (`0001-getdc-host-override.patch`, 5 files: Utils.ts getDC override, PromisedWebSockets getWebSocketLink, HttpStream.getURL, vite.config.ts, global.d.ts; live opt-in via `TELEGRAM_WEB_LIVE_ENDPOINT`/`TG_DC_HOST`, runtime `window.TELEGRAM_WEB_LIVE_ENDPOINT` fallback). `git -C tgweb apply --check` = 0 (clean).
2. **Endpoint env name:** `TELEGRAM_WEB_LIVE_ENDPOINT` (build time). `TELEGRAM_API_ID`/`HASH` baked from `env.TELEGRAM_API_ID/HASH` → `import.meta.env.TG_*`; current dist already carries `2421776` + `45570937e7dcee90a0234c3983112e87` in `worker-CwTDFnsT.js`.
3. **Current dist dials public zws** (stock): `zws1..5.web.telegram.org:443` + `wss://${e}:${t}/apiws`, verified in `dist/worker-CwTDFnsT.js`; zero relay strings in dist.
4. **Rebake:** `git -C tgweb apply ../tgweb-patches/0001-*` then `TELEGRAM_API_ID=2421776 TELEGRAM_API_HASH=45570937e7dcee90a0234c3983112e87 TELEGRAM_WEB_LIVE_ENDPOINT='ws://127.0.0.1:8765/apiws' npm run build:production --prefix tgweb` (no `build` script exists — `bin/build-tgweb.sh` is broken; fix to `build:production`). New `dist/worker-*.js` carries the endpoint; controller serves it unmodified.
5. **Flags:** use `ws://` not `wss://` (relay `WebSocketRelayServer` is TLS-less; `wss` fails, and https-served `/tg` makes ws mixed content); relay must run on 8765 (`teleframe:relay --socket=websocket`); that command never sets `defaultDcId` (client writes no DC id → silently dropped); its upstream is still real Telegram, not the vault bridge; CSP already allows via `http:`/`https:` scheme-sources.
