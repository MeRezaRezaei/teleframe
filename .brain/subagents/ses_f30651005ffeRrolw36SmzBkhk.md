# Subagent report `ses_f30651005ffeRrolw36SmzBkhk`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f36e27097ffedHDUI2jGZocX9t`
- title: Inventory relay-config + vault session (@general subagent)
- started: 2026-09-23T18:50:32Z
- messages: 2
- tokens in/out/reasoning: 47477/353/1107

---

- Emission: src/Laravel/Console/RelayCommand.php::handle()/server handshake emits `relay.config` on dial (0003 config channel); shape `{"type":"relay.config","payload":{...}}` with session bootstrap field `bootstrap` if present.
- SessionData: authKey (bytes), dcId, serverAddress (ip/string), port, salts? (no userId field in src/Core/MTProto/SessionData.php); stored per scope via RelaySessionResolver/RelayFrameDialBridge (vault).
- UserId availability: no in SessionData; relay auth-shim returns fake self userId only in shim answerer context (docs/evidence/2026-09-22-relay-fake-auth-shim.md) — not present on normal vault session.
- Bootstrap JSON map (proposal): {"type":"relay.session.bootstrap","authKeyB64":..., "dcId":..., "serverAddress":..., "port":..., "userId":...} (userId optional/absent if not available).
- Security: WS is obfuscated2 + DH-per-connection, key server-bound (Obfuscated2Codec/WebSocketRelayServer); seeding authKey over that existing encrypted channel is the same trust boundary as relay holding it → no new credential exposure beyond relay.
- Evidence: docs/evidence/2026-09-23-cycle8-relay-session-inventory.md (written); docs/evidence/2026-09-23-cycle8-stack-up.md, docs/evidence/2026-09-22-relay-fake-auth-shim.md, tgweb-patches/0003-relay-config-channel.patch, SessionData.php, RelayCommand.php.
