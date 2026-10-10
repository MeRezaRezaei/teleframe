# Subagent report `ses_f36dd73c3ffeRHYTbxbqBF3i2g`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f36e27097ffedHDUI2jGZocX9t`
- title: Security review MTProto crypto (@general subagent)
- started: 2026-09-22T12:41:19Z
- messages: 34
- tokens in/out/reasoning: 389124/39546/794

---

Security review complete → `.ledger/sec.md`, status line appended. Top 5:

1. **HIGH — /apiws vault terminal is unauthenticated.** Any DH-completing client dispatches arbitrary RPCs on the ACTIVE vault account; only `auth.*` is locally blocked. `VaultMtprotoAnswerer.php:195-202`, `WebSocketRelayServer.php:160`; DH needs no secret — fingerprint is public in resPQ (`ServerDhHandshake.php:126`). Ticket never checked on the socket (`RelayTicketController.php:54`), contradicting `RelayCommand.php:24`.
2. **MED — relay RSA key size unenforced** (`RelayCommand.php:133`, `ServerDhHandshake.php:300`) → factorable key = terminal MITM; require ≥2048.
3. **MED — ACTIVE account is global state** (`RelayActiveAccount.php:34`) — tenant-scoped lookup but global persist (`RelaySwitchController.php:44`); one switch re-points every session (`RelayVaultTerminalFactory.php:72`).
4. **MED — raw TCP leg is a secret-less open proxy** to dc{id}.telegram.org:443 (`RelayServer.php:88`, `Obfuscated2Codec.php:12`).
5. **MED/LOW — redeem TOCTOU** (`RelayTicketBroker.php:63-87`); StreamSocket TLS never verifies peer (`StreamSocket.php:52`); unconstrained WS frame length → relay memory DoS (`WebSocketFrameCodec.php:211`).

Posture: crypto (DH, RSA-PAD, IGE, obfuscated2, SRP, vault AEAD) is spec-correct and secret-handling disciplines hold; the relay surface ships with only a localhost bind + method blocklist between attacker and account takeover.
