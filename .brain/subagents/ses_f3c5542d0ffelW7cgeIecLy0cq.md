# Subagent report `ses_f3c5542d0ffelW7cgeIecLy0cq`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3cab5949ffekI0UNi8hsGVg15`
- title: Trace /tg client auth path (@general subagent)
- started: 2026-09-21T11:12:21Z
- messages: 21
- tokens in/out/reasoning: 37386/15562/0

---

Report written to /tmp/orch-waveB/authpath.md; status appended.

**Summary (8 lines):**
1. `/tg` → `TelegramWebController` via macro `TeleframeServiceProvider.php:519-525`; harness `routes/web.php:8-9`, **no middleware**; serves `tgweb/dist` with SPA fallback (`TelegramWebController.php:63-140`).
2. Dist bundle is **stock telegram-tt**: api_id 2421776/hash baked build-time into `worker-CwTDFnsT.js`, `getDC`/`getWebSocketLink` unresolved (patch 0001 not baked) → client dials `wss://zws{N}.web.telegram.org:443/apiws`, own QR/phone login.
3. `/apiws` at :8765 = **404**; `WebSocketRelayServer` (`Core/MTProto/Transport/WebSocketRelayServer.php:40-377`) is a standalone TCP listener; `teleframe:relay --socket=websocket` (`RelayCommand.php:163-172`) is a **pure obfuscated2 byte-proxy to dc{id}.telegram.org** — resolves neither real vault scope nor daemon config; no ticket/RelayContext involved.
4. Real vault scope exists but UNWIRED: `RelaySessionResolver.php:47-124` (DB `telegram_accounts` session → `TeleframeClient::user`) + `RelayFactory::bridgeFor` (`RelayFactory.php:69-77`); used only in tests/`RelayActiveAccount`, no socket exposure. `RelayBridgeController` returns only `seated/dialed:false`.
5. **Cannot as-shipped** — Ana (1724372757) logged-in requires: rebake tgweb with `TELEGRAM_WEB_LIVE_ENDPOINT='wss://127.0.0.1:8765/apiws'`, then build a new `/apiws` server pumping frames into `RelayFrameDialBridge::lazy(fn() => bridgeFor(RelayContext(1,1))->scope())`; step 2 doesn't exist. Opening `/tg` today = direct Telegram + QR login, vault never used.
