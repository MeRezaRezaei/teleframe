# Subagent report `ses_f321a9b32ffeYth7CqkWNktEma`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f36e27097ffedHDUI2jGZocX9t`
- title: R2 inspector: web/HTTP surface (@general subagent)
- started: 2026-09-23T10:52:37Z
- messages: 22
- tokens in/out/reasoning: 47436/12007/0

---

2 HIGH, 2 LOW, 0 CRITICAL.

**HIGH R2-WH-1** — ReadOnlyVaultDispatch prefix-allowlists `help.` (src/Laravel/Services/ReadOnlyVaultDispatch.php:41-48), which covers 6 real schema writes reachable via vault dispatch (VaultMtprotoAnswerer only answers auth./users/account locally): `help.editUserInfo`, `help.saveAppLog`, `help.setBotUpdatesStatus`, `help.acceptTermsOfService`, `help.hidePromoData`, `help.dismissSuggestion` → logged-in dashboard user can write through the read-only gate.

**HIGH → actually the only real bypass; infos:** websocket non-loopback bind w/o vault terminal = open obfuscated2 proxy (TCP-secret guard skips it), and `messages.getSearch` is a nonexistent schema name (fail-closed; legit `messages.search` refused). Ticket gate (W-02), RSA≥2048, TCP secret, GETDEL, W-25 caps, W-26 vault, CSRF/middleware, W-05, secret hygiene: all clean. Findings: `.ledger/round2/05-web-http.md`.
