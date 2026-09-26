# Subagent report `ses_f371f53edffeTpFKp5cc1C1Fsa`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3cab5949ffekI0UNi8hsGVg15`
- title: Review relay answerer RPC surface (@general subagent)
- started: 2026-09-22T11:29:22Z
- messages: 27
- tokens in/out/reasoning: 125701/25219/21

---

Brief written to `/tmp/relay-shim-brief.md` (107 lines); `/tmp/wave-status.txt` appended. Key findings:

**1. Wiring** — `RelayCommand.php:138-142` builds `VaultMtprotoAnswerer(RelayVaultTerminalFactory::dispatch(), RSA_PEM, logger)` behind `WebSocketRelayServer` when `--socket=websocket` + `vault_terminal.enabled` (or `TF_RELAY_VAULT_TERMINAL`/`TF_RELAY_RSA_KEY`), RSA validated pre-bind (:129-137). Active account seeded via `RelaySwitchController:44-49` → `RelayActiveAccount::switchTo` (PSR-16 + generation bump); re-seat on generation change in `RelayVaultTerminalFactory.php:72-83`.

**2. Cycle** — WS frame: `WebSocketRelayServer.php:156-160` answerer seam → `VaultMtprotoAnswerer::__invoke` (:80) → decode `:157` `MtprotoServerSession::decodeRequest` (:139) / `decodeOne` (:257, TL decode :262) → dispatch `:202` `($this->dispatch)()` → `RelayTerminal.php:119` `$client->call()` → encode `MtprotoServerSession::encodeResponse` (:199) → `VaultMtprotoAnswerer.php:171` wrap → `WebSocketObfuscated2Link::writePlain` (:126) one WS binary frame.

**3. Error path** — not intercepted; forward to real DC; real-DC `rpc_error` throws at `EncryptedConnection.php:340-341` and is swallowed into `rpc_error 500 TELEFRAME_RELAY_FAILED` (`VaultMtprotoAnswerer.php:203-214`). **No proxy fallback exists.** The real blocker: `answerMethod:195-199` answers *every* `auth.*` with `boolTrue` — an invalid response type for the login methods, so the browser can never complete login.

**4. Hooks** — only `answerMethod` (:193-224) plus ping/ack in `serveEncrypted`, a `RelayFilter` onion on the control side, and the ctor seam at `RelayCommand.php:138-142`.

**5. Shim surface** — all in `answerMethod`; QR route = `auth.loginToken`/`auth.loginTokenSuccess{auth.authorization{user}}`; companion = `auth.authorization`; heartbeat = `boolTrue` + `accountDaysTTL`; plus `updates.state` and a fake `user`. One real gap: root-vector results (`users.getUsers`) can't round-trip — `encodeResultObject` requires a registered `_`-constructor (`MtprotoServerSession.php:323-331`), needs a `packVector` branch.

**6. Zero-regex** — all implicated classes already regex-free; shim must match on exact strings/constructor-ids.
