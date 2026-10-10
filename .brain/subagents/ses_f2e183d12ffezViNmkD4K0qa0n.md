# Subagent report `ses_f2e183d12ffezViNmkD4K0qa0n`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f36e27097ffedHDUI2jGZocX9t`
- title: Rework seed to HTTP peek (@general subagent)
- started: 2026-09-24T05:33:41Z
- messages: 98
- tokens in/out/reasoning: 552046/84182/145

---

Seed transport rework done. The session-bootstrap payload no longer rides a WS TEXT frame — the relay now answers an HTTP PEEK `GET /relay/session-bootstrap` on the websocket listener, so dials are pure MTProto from the first byte.

- `WebSocketRelayServer.php:360` `serveSessionBootstrapHttp()` + shared `reject401()`; non-upgrade requests outside the exact route keep the historical close-no-bytes (stock modes byte-identical).
- `RelayTicketBroker::peekAccountId()` reads without consuming (PEEK ≠ REDEEM); `RelayVaultTerminalFactory::sessionBootstrapFor(int)` resolves any ticket-granted account; `RelayCommand` wires the responder only in vault-terminal+websocket mode.
- Tests: new `RelaySessionBootstrapHttpTest` fork harness + peek/`sessionBootstrapFor`/command-wiring; obsolete frame tests stubbed as REMOVED.

Gate: `composer verify` exit 0 — phpunit 1796/29656, phpstan level-5 clean, smoke pass. Evidence appended to `docs/evidence/2026-09-23-cycle8-session-seed.md`. No commits; `tgweb-patches/` untouched.
