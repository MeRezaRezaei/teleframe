# Subagent report `ses_f3ba4aab5ffeQmxW5P63bpbSkM`

- agent: `general`
- model: `{"id":"opencode/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3cab5949ffekI0UNi8hsGVg15`
- title: Search NM prior relay decisions (@general subagent)
- started: 2026-09-21T14:25:15Z
- messages: 11
- tokens in/out/reasoning: 38007/2935/0

---

**HITS** (id · date · summary)
- `0af728e7` · 2026-09-21 · RelayFrameDialBridge: `swapScopeResolver()` writes a readonly prop (fatal); `lease()` returns `$this->vaultSession` bypassing resolver — breaks shared gate + bridge tests.
- `d46f5945` · 2026-09-21 · Wave-C shape-#2: bridge hosts multi-account swap-scope resolver, zero-I/O, lazy dial, never dial unverified; obfuscated RelayServer + daemon relay console.
- `890232aa` · 2026-09-20 · Endorsed: build-time getDC() patch + patched transport bridging into EncryptedConnection w/ managed vault session, terminating MTProto-over-WebSocket **wss apiws** (browser has no plain TCP). Spec: `2026-09-20-control-layer.md`.
- `9450f8ed` · 2026-09-20 · Wave-1 landed: Obfuscated2Codec/RelayServer, RelayScope/RelaySessionResolver/RelayFactory, RelaySessionRegistry (PSR-16 TTL 300s), `0001-getdc-host-override.patch` (`window.TELEGRAM_WEB_LIVE_ENDPOINT`), `bin/build-tgweb.sh`.
- `a0b7bbe9` · 2026-09-20 · getDC() patch best done build-time reading `TG_DC_HOST` (vite.config.ts:184); keys stay keyed by dcId.
- `893e4ff8` · 2026-09-20 · Server-side `WebSocketRelayServer`/`WebSocketFrameCodec` accept WS/HTTP frames → EncryptedConnection.
- `e91a8981` · 2026-09-20 · Wave-2 checkpoint c8fd1d38; next = Wave C shape #2 (patched-GramJS WS transport).
- `526699f7` · 2026-09-10 · MITM impossible → server-owned sessions + live-mirror backend.

**DECISIONS** — Server owns vault sessions, strings never leave server; ticket (Wave-A) binds tenant account, redeem → account+dc id; bridge seats managed vault `SessionData` behind lazily-dialed `EncryptedConnection`; `swapScopeResolver()` = switch point behind ticket, rebuild never; relay JSON terminal stays design-only; terminal resolver and scope share ONE vault account (`RelayFactory::terminalFor`/`bridgeFor`).

**BLOCKERS_NOTED** — `swapScopeResolver()` readonly-assignment fatal; `lease()` ignores injected resolver (contract violation) — both block shared gate + crash bridge tests.

**PLAN_REFS** — `docs/superpowers/plans/2026-09-20-control-layer.md`, `2026-09-18-telegram-web-client-integration.md`, handoffs `2026-09-20-relay-obfuscated2-fix-handoff.md`, `2026-09-21-*-handoff.md` (wave-d-bake-harness, c7-wave-d).

**GAPS** — Port `8766/apiws` binding not in memory (only in plan/`--socket=websocket`); confirm the relay-loopback pump targets assets; whether rebuild (`bin/build-tgweb.sh`) is inside this wave or separate; Wave E presence/switch UX still pending.
