# Subagent report `ses_f31b4e761ffeO36UDchj3QodLd`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f36e27097ffedHDUI2jGZocX9t`
- title: Cycle 8 browser-visible E2E (@general subagent)
- started: 2026-09-23T12:43:43Z
- messages: 61
- tokens in/out/reasoning: 316869/28614/47798

---

## Verdict: E2E-FAIL (login screen)

Vault stack is RUNNING and the wire leg is proven, but the browser-visible acceptance — "vault account's chats with NO stock QR/phone login screen" — is **not met**: a clean browser loads `/tg` (200) and dials the relay (obfuscated2 → DH seated → real upstream RPC), yet the **stock QR login gate** renders. No chat list.

- `HAS_LOGIN_SCREEN`=**true** (QR), `HAS_CHAT_LIST`=**false**, `VISIBLE_CHAT_COUNT`=**0**
- Switch: `POST /teleframe/accounts/1/switch` → **200** `{"ok":true,"account_id":1,"live_endpoint":null}`
- Screenshots: `docs/evidence/2026-09-23-cycle8-tg-render.png`, `…-tg-switched.png` (both QR)
- Console dial: obfuscated2→relay WS seats DH (`server_fp=682211241910461304` ≡ vault), then upstream idle EOF → "Invalid encrypted packet" + WS 1006 + HTTP fallback fail → **stock QR login screen**

Cause: shipped bundle (patches 0001–0003, transport-only) ships no seeded client session, so telegram-tt always gates on QR. Honest fix = seed an authorized vault session via the existing `0003 relay-config-channel` + `RelayFrameDialBridge` seam. Evidence written to `docs/evidence/2026-09-23-cycle8-browser-e2e.md`. No commit made. No `src/` changes. Not blocked. Next: seed session or accept QR-as-human-step, then re-probe.**Verdict: E2E-FAIL (login screen)**

Vault stack RUNNING, wire leg proven — but the browser-visible acceptance ("vault chats, NO stock QR/phone login") is **not met**: a clean browser loads `/tg` (200) and the relay dial seats DH, yet the **stock QR login gate renders**. No chat list.

- `HAS_LOGIN_SCREEN`=**true** (QR) · `HAS_CHAT_LIST`=**false** · `VISIBLE_CHAT_COUNT`=**0**
- Switch: `POST /teleframe/accounts/1/switch` → **200** `{"ok":true,"account_id":1,"live_endpoint":null}`
- Screenshots: `docs/evidence/2026-09-23-cycle8-tg-render.png`, `…-tg-switched.png` (both show QR)
- Console dial: obfuscated2→relay WS seats DH (`server_fp=682211241910461304` ≡ vault), then upstream idle EOF → "Invalid encrypted packet" + WS 1006 + HTTP fallback fail → stock QR login screen

Root cause: shipped bundle (patches 0001–0003, transport-only) carries **no seeded client session**, so telegram-tt always gates on QR. Not a stack-down — the seam is client-side auth.

**Next (honest, per evidence doc):** seed an authorized vault session via the existing `0003 relay-config-channel` + `RelayFrameDialBridge` seam, or accept QR as the human-in-browser login step, then re-probe. Full evidence: `docs/evidence/2026-09-23-cycle8-browser-e2e.md`. No commit made; no `src/` changes.
