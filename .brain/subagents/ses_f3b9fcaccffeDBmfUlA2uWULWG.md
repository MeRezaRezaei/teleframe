# Subagent report `ses_f3b9fcaccffeDBmfUlA2uWULWG`

- agent: `general`
- model: `{"id":"opencode/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3cab5949ffekI0UNi8hsGVg15`
- title: Design vault-scope apiws terminal (@general subagent)
- started: 2026-09-21T14:30:34Z
- messages: 21
- tokens in/out/reasoning: 131425/33475/0

---

Design written to `/home/me/Documents/projects/teleframe/docs/superpowers/plans/2026-09-21-vault-apiws-terminal-design.md`.

**APPROACH:** Shape (a) full MTProto answerer — the `/apiws` terminal terminates obfuscated2 **and** the MTProto session via `VaultMtprotoAnswerer` (DH server + `MtprotoServerSession`), dispatching every RPC on the vault `EncryptedConnection` through the RelayMessage onion; `auth.*` answered locally, anonymous auth never forwarded. Rejects (b) vault-key-in-browser and (c) anon-key byte-forward.

**FILES_TOUCHED (new):** `Core/MTProto/Transport/WebSocketObfuscated2Link.php`, `VaultMtprotoAnswerer.php`, `Core/MTProto/Connection/MtprotoServerSession.php`, `Core/MTProto/Crypto/ServerDhHandshake.php`, `Laravel/Services/RelayVaultTerminalFactory.php`, `tgweb-patches/0002-relay-server-key.patch`; (mod) `WebSocketRelayServer.php`, `RelayCommand.php`, `RelayActiveAccount.php`, `Laravel/config/teleframe.php`.

**INSERTION_POINTS:** `WebSocketRelayServer::serveOnce` :138 (answerer seam after `resolveDcId`, before :140 resolver; cipher+lead hoisted from :145–146), decrypt boundary :299/:338/:346 → link; `RelayCommand::handle` :104–107 + `upstreamResolver` :163; `RelayActiveAccount::switchTo` :35; `RelayFactory::bridgeFor` :69 / `terminalFor` :48 consumed by factory.

**RISKS_TOP3:** (1) stock login if `updates.getState` isn't proxied — defeated by vault-proxied auth state. (2) GramJS hardcoded `SERVER_KEYS` rejects relay DH key (`RSA.ts:11`, `Authenticator.ts:74`) — patch 0002 + transcript tests. (3) framing/parity desync (odd server msg_id, batch containers, stale stock auth key) — server-direction session + `-404` re-DH.
