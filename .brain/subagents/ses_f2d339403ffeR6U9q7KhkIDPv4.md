# Subagent report `ses_f2d339403ffeR6U9q7KhkIDPv4`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f36e27097ffedHDUI2jGZocX9t`
- title: Audit MTProto policy seam (@general subagent)
- started: 2026-09-24T09:43:27Z
- messages: 9
- tokens in/out/reasoning: 38254/3759/0

---

## A) NETWORK-LAYER-BOUNDARY

- **WS terminal hands off**: `WebSocketRelayServer::serveOnce()` ends the network layer at line 210-219 — after RFC6455 handshake + ticket gate + obfuscated2 header parse, the parsed plaintext duplex (`$client, $cipher, $lead, $dcId, $protocol, $ticketAccountId`) is handed to the `$answerer` callable (line 216). Everything transport-level (DH handshake, session) lives in `VaultMtprotoAnswerer` (`__invoke` line 125, `serveEncrypted` line 223).
- **Dispatch point**: `VaultMtprotoAnswerer::answerMethod()` line 312 — `($this->dispatch)($method, $params)`. The real Telegram call happens via `RelayTerminal::defaultExecutor()` line 119: `$client->call($message->method, $message->params)`.

## B) EXISTING-SEAMS

- **Constructor callables**: `WebSocketRelayServer` `$answerer` (ctr-arg 5, line 102) + `$ticketValidator` (line 103) — injectable via `RelayCommand::serverFactory` (RelayCommand.php:84-86). `VaultMtprotoAnswerer` `$dispatch` + `$ticketRequired` (line 99-103). `RelayTerminal` `$scopeResolver`/`$executor` (line 47-53); `RelaySessionResolver` `$vaultLoader`/`$clientFactory` (line 39-45); `ReadOnlyScope` `?callable $resolver` (line 40, host pin).
- **Read-only already delivered**: `RelayVaultTerminalFactory::dispatch()` wraps `$inner` in `ReadOnlyVaultDispatch` when a `ReadOnlyScope` is injected (line 148-152). Provider auto-injects a shared `ReadOnlyScope` singleton (TeleframeServiceProvider.php:360, 371-376). `ScopeTelegramReadOnly` middleware (`?callable $authResolver`) frames it per Laravel-user request.
- **Bind-key pattern**: `teleclient.backfill.scope-resolver` / `.ingester` (BackfillCommand.php:47,50), `teleclient.backup.vault-factory` (BackupCommand.php:35), `teleclient.ingest.mirror-ingester` (DaemonCommand.php:82).
- **Ticket**: bound to `account_id` ONLY — `RelayTicketBroker::mint(int $accountId)` stores `{account_id, consumed}` (line 66-70); `redeem()` returns `?int` (line 90); validator at RelayCommand.php:190 maps ticket→account. No Laravel user in the payload.

## C) POLICY-SEAM-GAP

Read-only is per-**request-frame bool**, not per-Laravel-**user** identity, and it's the *only* policy shape. For user-scoped policy the gap is identity: the ticket gate carries no `user_id`, so the dispatch chain (`answerMethod` line 312) has no caller identity to key a policy on. The provider hard-wires `$vaultFactory->dispatch()` (RelayCommand.php:182) with **no host middleware/array registration point** in the container or config (`relay.*` has only `vault_terminal.enabled/rsa_key`, config lines 233-236).

Smallest concrete seam: the existing `dispatch()` wrap point is already the pattern — a **host-rebindable per-dispatch middleware list on `RelayVaultTerminalFactory`** (extending the `ReadOnlyVaultDispatch` wrapper slot), plus **user identity flowing ticket→`ticketAccountId`→dispatch** so the policy is keyed per Laravel user.
