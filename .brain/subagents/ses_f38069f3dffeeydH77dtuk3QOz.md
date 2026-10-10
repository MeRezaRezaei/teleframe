# Subagent report `ses_f38069f3dffeeydH77dtuk3QOz`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3cab5949ffekI0UNi8hsGVg15`
- title: Item4 browser E2E verification (@general subagent)
- started: 2026-09-22T07:16:44Z
- messages: 8
- tokens in/out/reasoning: 8874/4098/0

---

Done. Both servers were live and PASSed; only the one evidence file was touched.

**Probe-by-probe:**
- `curl /tg` → **200**; `/teleframe/relay/bridge` → **200**, body `{"ok":true,"account_id":1,"dc_id":1,"bridge":"seated","dialed":false}` (exact expected shape).
- `/tg` body greps: `TELEGRAM_WEB_LIVE_ENDPOINT='ws://127.0.0.1:8767/apiws'` → 1 match; `TELEGRAM_WEB_RELAY_SERVER_KEY='8997228313209792419` → 1 match.
- 8767 relay (`ws-vault-probe.php`): exit **0** — `resPQ marker (0x05162463): YES`, `vault fingerprint present: YES`, `PASS: vault /apiws terminal answered DH with the vault RSA key`, fingerprint `7cdc937b43f4e7a3`.

**Server-side PROVEN now:** web 8765 serving the rebuilt bundle (served body == built artifacts), bridge seated, vault-terminal relay answering obfuscated2 DH with the vault resPQ fingerprint. This reproduces the archived PASS exactly; the prior FAIL was purely the stack being down.

**Remains human-in-browser:** `/tg` actually rendering vault chats (criteria 105-108), no stock QR/phone login, the in-page switch-seat UX / account menu, and the optional live-gated `VaultTerminalLiveTest`. Kept listed as browser steps — not curl-provable.

`docs/evidence/2026-09-22-cycle3-e2e.md` rewritten (live results + what-remains), no source changes, no commits; key N and privkey bytes remain redacted. Pre-existing unrelated dirty files untouched.
