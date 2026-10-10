# Subagent report `ses_f3ba4f7c0ffe5CcPwPyqfmEQBB`

- agent: `general`
- model: `{"id":"opencode/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3cab5949ffekI0UNi8hsGVg15`
- title: Audit RelayFrameDialBridge truth (@general subagent)
- started: 2026-09-21T14:24:55Z
- messages: 6
- tokens in/out/reasoning: 62397/2430/0

---

## BRIDGE_METHODS — `src/Core/MTProto/Transport/RelayFrameDialBridge.php`
- `__construct(EncryptedConnection $connection, SessionData $vaultSession, $scopeResolver)` — bridge.php:63 (conn+session readonly; `$scopeResolver` deliberately NOT readonly)
- `lazy(callable $seatScope): static` — bridge.php:91 (seats placeholder, derives on first use)
- `swapScopeResolver(mixed $resolver): static` — bridge.php:117
- `surface(): EncryptedConnection` — bridge.php:135
- `withFramePump(callable $pump): static` — bridge.php:148
- `pumpFrame(mixed $frame): void` — bridge.php:161
- `lease(): SessionData` — bridge.php:168
- `seated(): EncryptedConnection` (private lazy) — bridge.php:194

## DEFECT_A_SWAP_SCOPE_RESOLVER: fixed (stale-memory)
`$scopeResolver` is not readonly — bridge.php:72 "Deliberately NOT readonly: swapScopeResolver() rewrites it"; assignment bridge.php:130 `$this->scopeResolver = $resolver;`. No fatal.

## DEFECT_B_LEASE: fixed (stale-memory)
lease() bridge.php:174-184 consults the resolver first: callable → `$resolver()` (line 177), object → `->session` (line 179); `$this->vaultSession` is only the fallback when candidate isn't `SessionData` (line 184). Note: object path reads `->session`, not `->client->getSession()`.

## FACTORY_WIRING
`RelayFactory::bridgeFor()` (RelayFactory.php:69) is **unwired in production** — only tests (RelayFactoryTest.php:159,176,199,224), `bin/standalone-smoke.php:536`, and docs. `terminalFor()` (RelayFactory.php:48) **is** wired: `RelayActiveAccount::switchTo()` → RelayActiveAccount.php:47.

## TERMINAL_CLASS
`RelayTerminal` is the OUTBOUND-call terminal (lazy scope → client `call(…)`, RPC result wraps back as INBOUND message; INBOUND passes through) — not a WS frame pump.

## TESTS: PASS — 1 test, 3 assertions
`OK (1 test, 3 assertions)` (tests/Core/MTProto/Transport/RelayFrameDialBridgeTest.php, PHPUnit 12.5.35).

## WIRING_GAP
`bridgeFor()` is the client-in seam but nothing calls it in prod — the missing seam is a WS transport loop (RelayServer/Obfuscated2Codec) whose inbound frames are decoded into `RelayFrameDialBridge::withFramePump()/pumpFrame()` against the lazy `lazy()→scope()` seat, resolving the ActiveAccount ticket first.
