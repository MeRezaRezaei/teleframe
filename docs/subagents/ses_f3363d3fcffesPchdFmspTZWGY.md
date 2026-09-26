# Subagent report `ses_f3363d3fcffesPchdFmspTZWGY`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3cab5949ffekI0UNi8hsGVg15`
- title: Cycle-6 read-only host scoping (@general subagent)
- started: 2026-09-23T04:53:02Z
- messages: 74
- tokens in/out/reasoning: 312856/46450/0

---

Done. Cycle-6 implemented at the HOST boundary.

**Changed files**
- `src/Laravel/Providers/TeleframeServiceProvider.php` — `ReadOnlyScope` singleton; injected into `RelayVaultTerminalFactory`; aliases `tg.readonly`; `telegramWeb` macro attaches it.
- `src/Laravel/Http/Controllers/Dashboard/DashboardRoutes.php` — appends `tg.readonly` to the control group (`switch`/`presence`/`touch`/`ticket`).
- `src/Laravel/Services/ReadOnlyVaultDispatch.php` — missing allow-list methods added; `contacts.*` tightened to read shapes.
- `tests/Laravel/Services/ReadOnlyVaultDispatchTest.php`; `bin/standalone-smoke.php` + `tests/Standalone/PlainPhpLoadTest.php` (lockstep); `docs/handlers.md` §8. Kept pre-existing untracked `ReadOnlyScope.php` / `ScopeTelegramReadOnly.php`.

**Seam** — `Laravel\Services\ReadOnlyVaultDispatch` (invokable `(string,array):array`) wraps the inner closure of `RelayVaultTerminalFactory::dispatch()` when a `ReadOnlyScope` is injected; scope consulted per RPC; refusal = `['_'=>'rpc_error','error_code'=>400,'error_message'=>'READONLY_SCOPE_FORBIDDEN']`. Unmarked scope = zero-cost pass-through (standalone unchanged). Allow-list head: `help.*, updates.*, contacts.get*, channels.get*, photos.get*, auth.export*` prefixes; `users.getUsers, users.getFullUser, messages.getDialogs, getHistory, getMessages, getSearch, getMessageEditData, getMessageReactionsList, getPeerDialogs, getChats, getFullChat, checkChatInvite, contacts.search/resolveUsername/resolvePhone, account.getAccountTtl, getPassword…` — zero regex.

**Flag path** — `tg.readonly` middleware → `ReadOnlyScope::begin()` frame on the shared singleton (guard via injected callable/Auth::check, never a concrete model) → seam consults per RPC; `terminate()` closes the frame.

**Test** — 10 tests/29 assertions: refuses sendMessage, passes getDialogs, default unscoped write passes, contacts writes refused, middleware frames w/ fake auth-resolver + full w/o, factory wraps only when injected.

**Gates** — phpunit `OK (10 tests, 29 assertions)`; stan `[OK] No errors`; smoke exit 0 (49). `composer verify` = 1418 tests, 166 errors + 7 failures — **all 173 pre-existing missing-migration failures** (TfAccountTest, RoutingPeerResolverTest, EntityAggregatorTest, UpdateIngestorTest, Ingest*/Mirror*/MessageMirrorTest, EloquentStoreIndexTest, Pg/Schema dial suites) from deleted `2026_09_14_*`/`2026_09_20_*` migrations plus another wave's un-landed `2026_09_22_000100_create_tf_accounts_table.php`. Not mine.

**Divergence** — `contacts.*` literal spec narrowed to read shapes (`contacts.get*` + 3 exact resolvers) so `contacts.addContact`/`import`/`block` can't ride the namespace; documented.
