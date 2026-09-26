# Subagent report `ses_f2d33fee4ffe2d3CxDvagcNWJE`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f36e27097ffedHDUI2jGZocX9t`
- title: Audit package auth surface (@general subagent)
- started: 2026-09-24T09:43:00Z
- messages: 8
- tokens in/out/reasoning: 96768/3574/0

---

## A) PACKAGE-ENFORCED-AUTH

- `src/Core/MTProto/Transport/WebSocketRelayServer.php:173-182` — WS upgrade gate: `ticketValidator` redeems a one-shot ticket, else HTTP 401 before the RFC6455 101 (W-02).
- `src/Laravel/Console/RelayCommand.php:190` — wires validator `app(RelayTicketBroker)->redeem`; only for `socket=websocket` (RelayCommand.php:160) with `vault_terminal.enabled`.
- `src/Core/MTProto/Transport/VaultMtprotoAnswerer.php:127-131` — `ticketRequired=true` default: socket without granted account-id dies before DH.
- `VaultMtprotoAnswerer.php:283-309` — auth.* RPCs answered locally, never forwarded to vault (vault can't be logged out / mint tokens via relay).
- `RelayTicketBroker.php:52-77` — ticket stores ONLY `account_id` (no Laravel user); redeem (RelayTicketController.php:54-73) loads the account without any owner check — ticket is the sole post-mint credential.

## B) HOST-DEFERRED

- `DashboardRoutes.php:47-60` — group middleware defaulted from `teleframe.dashboard.middleware` = `['web','auth']` (host's own guard, Horizon-style); host overrides via `Teleframe::routes(middleware: [])`.
- `TeleframeServiceProvider.php:587-594` — `Route::telegramWeb()` attaches only `tg.readonly`; host adds `web/auth/tg.miniapp` itself (config comment 192-194).
- `TelegramWebController.php` — no auth checks; gates are config/bundle-existence + traversal only.
- `ConcernsScopesVault.php:24-43` — tenant filtering uses `$request->user()` (host guard, resolved at call time); unauthenticated → zero rows.
- `ScopeTelegramReadOnly.php:43-63` — reacts to `Auth::check()` via injected resolver (host's guard); `ReadOnlyScope.php:40-42` — host-`begin()`/resolver pin to force read-only.

## C) SEAM-GAPS

1. **Host cannot be the ONLY gate.** The ticket-mint HTTP route is host-guarded, but the socket itself is gated by a package-internal, **account-bound, user-anonymous** bearer ticket (RelayTicketBroker.php:66-70; redeem skips owner check RelayTicketController.php:66). Laravel identity is not carried past the mint — no ticket→Laravel-user binding.
2. **No host policy middleware after the network layer.** The relay is a raw TCP/WSS accept-loop (RelayCommand.php:198-215), not a Laravel middleware stack — the host cannot attach read-only (or any) route middleware after the WS upgrade. ReadOnlyVaultDispatch is package-baked into the default terminal (TeleframeServiceProvider.php:371-376; RelayCommand.php:181-185) behind one global `ReadOnlyScope`, flippable only via the injectable resolver — not per-socket, per-user policy.
3. **Ticket mint vs socket read-only disconnect.** `ScopeTelegramReadOnly` frames the *HTTP* redeem request; the socket's later dispatch runs in the relay process where no request frame exists — a minted ticket grants full (read-write) access regardless of the minting user's scope. Access point for attaching policy: the single `dispatch` closure into `VaultMtprotoAnswerer` only (RelayCommand.php:182).
