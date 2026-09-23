# Round 2 · Read-only weakness inspection — WEB/HTTP + RELAY SURFACE

Branch main @ 5e7e447c. Read-only scan; the only file written is this one.

Scope: Relay/vault terminal, /apiws ticket gate + W-02 re-verification, W-25/W-26
confirmations, ReadOnlyVaultDispatch allow-list, dashboard controllers/middleware,
tgweb skip gate, HTTP-layer secret hygiene.

---

## FINDINGS

### R2-WH-1 · HIGH — ReadOnlyVaultDispatch `help.` prefix allow-lists write RPCs (read-only bypass)

`src/Laravel/Services/ReadOnlyVaultDispatch.php:41-48` prefix-whitelists the whole
`help.` namespace. The Layer-229 catalog (`src/Schema/schema/methods-mtproto.json`,
methods dict) contains six state-changing methods under that prefix, so in a
read-only scope they pass the gate and reach the vault dispatch untouched:

- `help.editUserInfo` (mutates the account's own user info — name/about)
- `help.saveAppLog` (writes data to Telegram servers)
- `help.setBotUpdatesStatus` (bot status write)
- `help.acceptTermsOfService`, `help.hidePromoData`, `help.dismissSuggestion`

This directly violates the class's own stated contract ("Namespaces that also
carry writes are never prefix-whitelisted whole", ReadOnlyVaultDispatch.php:22-24).
Reachability confirmed: `VaultMtprotoAnswerer::answerMethod()` intercepts only
`auth.*`, `users.getUsers`, `account.getAccountTtl`, `account.registerDevice`,
`ping*` locally (VaultMtprotoAnswerer.php:243-267); everything else — including
`help.*` — falls through to `$this->dispatch`, which is
`RelayVaultTerminalFactory::dispatch()` wrapped in `ReadOnlyVaultDispatch`
(RelayVaultTerminalFactory.php:148-152). The scope is live on every dashboard /
`tg.web` request carrying a Laravel user session (`ScopeTelegramReadOnly`), so any
logged-in dashboard user can drive state changes against the vault account the
read-only frame was supposed to forbid. (The sibling prefixes `updates.`,
`contacts.get`, `channels.get`, `photos.get`, `auth.export` contain only read
shapes; `auth.export` is moot anyway since auth methods are answered locally.)

Recommendation: drop `help.` from `READ_ONLY_PREFIXES`; move the genuine read
handles (`help.getConfig`, `help.getNearestDc`, `help.getAppUpdate`, …) into
`READ_ONLY_METHODS` as exact names, and add `READ_ONLY_METHODS`/prefixes to the
schema-audit / unit test that fails on any schema method lacking explicit
read/write classification.

### R2-WH-2 · LOW — Unauthenticated `websocket` leg on a non-loopback bind (open obfuscated2 proxy)

The W-10 TCP-secret refusal covers only the raw-TCP path:
`RelayCommand.php:130-136` guards non-loopback only when `--socket=tcp`. A
`websocket` leg on a non-loopback host with `vault_terminal.enabled=false` binds
an **unauthenticated** RFC6455+obfuscated2 byte-proxy (`WebSocketRelayServer.php:53-119`
— no ticketValidator, no answerer). Default `listen_host` is loopback
(`RelayCommand.php:119`), so this is misconfiguration-driven, but W-10 chose to
refuse the equivalent TCP case, so the websocket path should refuse it too. Once
`vault_terminal.enabled=true` the ticket gate closes this (CLEAN), but the
byte-proxy case has no TLS end-to-end guarantee of keeping the browser in fenced
territory.

Recommendation: mirror the TCP guard for `websocket` — a non-loopback `websocket`
bind must require either `vault_terminal.enabled` (ticket-gated) or an equivalent
accept secret.

### R2-WH-3 · LOW — `messages.getSearch` in the allow-list is not a schema method (read refused in read-only scope)

`ReadOnlyVaultDispatch.php:62` lists `messages.getSearch`, but the catalog's read
primitive is `messages.search` (`methods-mtproto.json`). Under a read-only scope a
legit client `messages.search` is refused with `READONLY_SCOPE_FORBIDDEN`
(fail-closed, not a bypass — availability/UX only). Same class of drift as the
TTL case, which is benign (TTL answered locally).

Recommendation: list the actual `messages.search` (and siblings like
`account.getAccountTTL` precase while here) in `READ_ONLY_METHODS`, and assert
allow-list method names exist in the schema catalog in a unit test.

---

## CLEAN CHECKS (one line each)

- Relay/vault terminal: CLEAN — active context persisted as opaque PSR-16 JSON
  (`RelayActiveAccount.php:71-83`), never a session string (docblock 40-42), lazy
  dial (RelayFactory.php:21-22 / RelaySessionResolver.php:104-108), vault-scoped.
- /apiws ticket gate (W-02 held): CLEAN — WS upgrade validates one-shot ticket via
  Bearer/`?ticket=` then 401 before 101 (WebSocketRelayServer.php:161-180),
  validator = `RelayTicketBroker::redeem` (RelayCommand.php:183), answerer
  `ticketRequired=true` (VaultMtprotoAnswerer.php:93,117-121), mint/account-scoped
  controller (RelayTicketController.php:32-52).
- RSA>=2048: CLEAN — `MIN_RELAY_RSA_BITS=2048` (ServerDhHandshake.php:42,322-328)
  + CLI pre-flight (RelayCommand.php:169-173).
- TCP secret + loopback guard: CLEAN — `TF_RELAY_TCP_SECRET` HMAC-token gate
  (RelayServer.php:111-113) + non-loopback refusal (RelayCommand.php:129-136,
  RelayServer.php:134-139).
- Atomic redemption: CLEAN — Redis GETDEL Lua (RelayTicketBroker.php:40-46),
  honest best-effort fallback elsewhere (115-122).
- W-25 frame caps: CLEAN — WS frame 16MiB cap + "message too big" close
  (WebSocketFrameCodec.php:56,239-240), obfuscated2 stream cap 2MiB
  (VaultMtprotoAnswerer.php:69,472).
- W-26 backup vault: CLEAN — AEAD-sealed manifests (XChaCha20-Poly1305,
  TelegramVault.php:19,208 / VaultCrypto.php:12), restore dirs 0700 (Restorer.php:154,158),
  file chmod 0600 (Restorer.php:74), per-component symlink reject (Restorer.php:121-122).
- Controllers/CSRF: CLEAN — all POST routes (apps/accounts/ticket/switch/presence/
  telegram-login) inside one group with `web`+`auth`+`tg.readonly` and tenant
  scoping (DashboardRoutes.php:50-91, ConcernsScopesVault.php), CSRF via host web
  stack; unauthenticated → 401 / zero rows, never a leak.
- tgweb skip gate (W-05): CLEAN — `bin/build-tgweb.sh` present, handshake
  `markTestSkipped` when `tgweb/dist` absent (TelegramWebControllerTest.php:37-40),
  `/tgweb/` at .gitignore:23.
- `tg.miniapp`: alias registered (TeleframeServiceProvider.php:564); macro
  attaches `tg.readonly` (587-607) and documents caller-attached miniapp — CLEAN.
- Secret hygiene: CLEAN — api_hash masked (AppsController.php:96-104), session
  never returned (AccountsController.php:63 has_session bool), tickets bind
  account id only; no session/api_hash in redirects/errors.

---

## DISPOSITIONS

### R2-WH-2 · BLOCKED (LOW — acceptable by design, no code churn)

- Register severity is LOW and the register itself classifies the exposure as
  misconfiguration-driven: the default `listen_host` is loopback
  (`RelayCommand.php:119`, `127.0.0.1`), so a non-loopback `websocket` bind is
  an explicit opt-in that the operator must set twice (config host + `--socket=websocket`).
- The live-probe evidence (`docs/evidence/2026-09-22-cycle3-e2e.md`,
  `2026-09-22-stack-restart.md`) binds the browser leg ONLY as `ws://127.0.0.1:8767/apiws`
  with vault-terminal enabled — the exact config this finding says stays open —
  which remains fully covered: ticket-gated and loopback-bound.
- The documented non-loopback path is vault-terminal mode (`vault_terminal.enabled`,
  `TF_RELAY_VAULT_TERMINAL`), where the W-02 one-shot ticket gate already closes
  the open-proxy hole that W-10's TCP-secret guard closes for the raw-TCP leg.
- A non-loopback `websocket` bind WITHOUT vault-terminal is a standalone,
  deliberately-unauthenticated browser byte-proxy — equivalent in intent to the
  accepted loopback dev path, just bound wider; it is a separate command scope
  with its own opt-in flags, not a default reachable state.
- The W-10 rule chose to refuse the equivalent TCP case; the websocket case is a
  parallel hardening item, not an active vulnerability — escalate to a follow-up
  (require vault-terminal or a ws secret on non-loopback binds) if a non-loopback
  ws deploy is ever supported, rather than fixing a non-issue now.

### R2-WH-3 · BLOCKED (LOW — being fixed by a separate agent, file already edited)

- `ReadOnlyVaultDispatch.php` already shows in-flight edits by another agent
  (working tree modified, not committed): `messages.search` added to
  `READ_ONLY_METHODS` with a `R2-WH-3` comment, and the `help.*` read shapes
  listed by exact name (`R2-WH-1`). Touching the file now would collide with
  that edit — skipping per instruction. Re-verify at merge.

---

## DISPOSITION

### R2-WH-1 · FIXED — `help.` prefix removed; only exact `help.get*` read shapes listed

`src/Laravel/Services/ReadOnlyVaultDispatch.php`:

- Dropped `'help.'` from `READ_ONLY_PREFIXES` (now only `updates.`,
  `contacts.get`, `channels.get`, `photos.get`, `auth.export`).
- Added all 19 catalog read shapes to `READ_ONLY_METHODS` (exact names,
  verified against `src/Schema/schema/methods-mtproto.json`):
  `help.getAppConfig`, `getAppUpdate`, `getCdnConfig`, `getConfig`,
  `getCountriesList`, `getDeepLinkInfo`, `getInviteText`, `getNearestDc`,
  `getPassportConfig`, `getPeerColors`, `getPeerProfileColors`,
  `getPremiumPromo`, `getPromoData`, `getRecentMeUrls`, `getSupport`,
  `getSupportName`, `getTermsOfServiceUpdate`, `getTimezonesList`,
  `getUserInfo`. The task's example names `help.getTermsOfService` /
  `help.getAppChangelog` do NOT exist in the catalog (real name:
  `help.getTermsOfServiceUpdate`; no changelog method) — omitted.
- The 6 state-mutating methods (`help.editUserInfo`, `saveAppLog`,
  `setBotUpdatesStatus`, `acceptTermsOfService`, `hidePromoData`,
  `dismissSuggestion`) are NOT listed → now refused in read-only scope.
- Docblock updated to state the help-vs-contacts precedent (lines 21-31).

LOW misfiled name: `messages.getSearch` → `messages.search` (real catalog read
primitive, search-only), comment added. `messages.search` is read-only
("Search for messages", params are filters only).

Tests `tests/Laravel/Services/ReadOnlyVaultDispatchTest.php`: new
`test_help_namespace_read_shapes_pass_and_writes_are_refused`
(help.getConfig passes; all 6 writes refused; dispatch untouched) and
`test_messages_search_read_shape_passes_through`. Ran
`vendor/bin/phpunit --do-not-cache-result tests/Laravel/Services/ReadOnlyVaultDispatchTest.php`
→ OK (12 tests, 44 assertions); `php -l` clean on both edited files;
`vendor/bin/phpstan analyse --level 5` → no errors.