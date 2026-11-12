READ-ONLY AUDIT SUBTASK in the PHP repo at /home/me/Documents/projects/teleframe (branch main, DIRTY tree shared with ~25 other agents).

ABSOLUTE RULES (violating any is total failure):
- NEVER edit, create, write, stage, commit, revert, stash, or check out ANY file.
- NEVER run database migrations, NEVER run `php artisan teleframe:*`, NEVER write to any database.
- READ ONLY. Only read commands (ls, cat, sed -n, grep, wc, find, git show, diff).
- BOUND every command: `timeout -k 5 <secs> <cmd>` with secs between 10 and 40. Exit 124 is a NAMED FAILURE to report, not a silent retry.
- Do NOT use `git stash`, `git checkout`, `git restore`, or any write. Do NOT commit.

YOUR SLICE: HTTP/console entry points for the three models in src/Laravel/Models/ — TfAccount.php, TfIngestClue.php, UpdateRoutingRule.php.

DO EXACTLY THIS:

1. Find route definition file(s). Try `grep -rn "Route::" src/Laravel/ | head -100`, and look for DashboardRoutes.php (glob it), plus any route/service-provider that registers routes (src/Laravel/*ServiceProvider*.php, src/Laravel/Http/). Also grep for `->name('` and `{account}` / `{message}` style route params.

2. For EVERY route param that binds to one of these three models ({account}, {accountId}, {tfAccount}, {clue}, {ingestClue}, {rule}, {routingRule}, or any param resolving to TfAccount/TfIngestClue/UpdateRoutingRule), record: route file:line, the full route line, the controller class + method, and how the param is resolved (implicit route model binding by typehint? explicit `Model::find($request->id)`? `$request->route('account')`?).

3. Check whether any of these three models overrides `resolveRouteBinding()`, `resolveRouteBindingQuery()`, `resolveChildRouteBinding()`, `resolveChildRouteBindingQuery()`, `getRouteKeyName()`, or calls `setTable()` / uses a dynamic `$this->table` / `protected $connection` / a per-tenant table name. Quote the exact lines with file:line.

4. For each override found, determine whether it constrains by owner/tenant. Concrete question: for a nested route like `/accounts/{account}/messages/{message}`, could account A's message_id resolve under account B? Look for a `where(...)` on the child query or a missing one.

5. Mass assignment: for TfAccount.php, TfIngestClue.php, UpdateRoutingRule.php report the EXACT `$fillable` array contents (quote with line numbers) and whether `$guarded = []` is used. Note whether `account_id`, `owner_id`, `tenant_id`, `type`, or a discriminator is mass-assignable.

6. Grep for raw query usage on these three tables: `grep -rn "DB::raw\|whereRaw\|selectRaw\|DB::table(\|DB::statement" src/ | head -60` then report any hit that references the tf_accounts / ingest clues / routing rules table and lacks a tenant predicate. Quote with file:line.

7. Grep for construction sites of each model: `grep -rn "new TfAccount\|new TfIngestClue\|new UpdateRoutingRule\|TfAccount::\|TfIngestClue::\|UpdateRoutingRule::" src/ | head -80`. Count how many real construction/write sites each has (i.e. is it ever actually used, or is it dead?). If a model has ZERO construction sites outside its own file, say so explicitly.

8. Report whether any of these three models is actually wired into a live HTTP/console path at all, or whether it is unwired/dead. This is important: a defect on a dead model is SHAPE-BUT-INERT, not REAL-AND-REACHABLE.

RETURN FORMAT (dense, no preamble, no filler):
- A table or list of every route line binding these models: file:line | route | controller:method | resolution mechanism | owner-scoped? (yes/no/partially)
- Every route-binding / table-resolution override found, quoted with file:line, with a verdict on owner scoping
- The exact $fillable/$guarded of each model with line numbers
- Raw-query findings with file:line, or "none found"
- Construction-site counts per model, and the reachability verdict (LIVE / PARTIAL / DEAD)
- Anything that looks like a tenant-escape surface, quoted
Do not pad. Confirmed facts with file:line only.

I'll work through this systematically with bounded read-only commands.

All commands completed within bounds, no timeouts. Findings:

## 1. Routes binding these three models

**NONE.** Zero route params resolve to `TfAccount`, `TfIngestClue`, or `UpdateRoutingRule`.

Every route param in the package (`DashboardRoutes.php:76-93`, `telegramWeb` macro at `TeleframeServiceProvider.php:979-985`) is a scalar `{id}` / `{path?}`:

| file:line | route | controller:method | resolution | owner-scoped |
|---|---|---|---|---|
| `DashboardRoutes.php:76` | `DELETE apps/{id}` | `AppsController::destroy` | scalar `int $id` | n/a (other model) |
| `DashboardRoutes.php:80` | `DELETE accounts/{id}` | `AccountsController::destroy` | `ConcernsScopesVault::scopedAccounts($request)->whereKey($id)` → `TelegramAccount` | yes |
| `DashboardRoutes.php:83` | `POST accounts/{id}/ticket` | `RelayTicketController::store` | same → `TelegramAccount` | yes |
| `DashboardRoutes.php:87` | `GET accounts/{id}/presence` | `RelayPresenceController::show` | same → `TelegramAccount` | yes |
| `DashboardRoutes.php:88` | `POST accounts/{id}/presence/touch` | `RelayPresenceController::touch` | same → `TelegramAccount` | yes |
| `DashboardRoutes.php:93` | `POST accounts/{id}/switch` | `RelaySwitchController::store` | same → `TelegramAccount` | yes |

`grep -rn "TfAccount\|TfIngestClue\|UpdateRoutingRule" src/Laravel/Http/` → **zero hits**. The `{id}` routes hit a *different* model: `TelegramAccount` (`src/Teleframe/Vault/TelegramAccount.php:57`, `$table = 'telegram_accounts'`), owner-scoped at `src/Laravel/Http/Controllers/Dashboard/Concerns/ConcernsScopesVault.php:40-42`.

No implicit route-model binding anywhere: `resolveRouteBinding`, `resolveRouteBindingQuery`, `resolveChildRouteBinding`, `resolveChildRouteBindingQuery`, `getRouteKeyName` → **zero occurrences repo-wide in `src/`**. No `Route::model()` / `Route::bind()` registrations.

## 2. Binding/table-resolution overrides

**NONE** in any of the three. Only static declarations:

- `src/Laravel/Models/TfAccount.php:40` — `protected $table = 'tf_accounts';`
- `src/Laravel/Models/TfIngestClue.php:58` — `protected $table = 'tf_ingest_clues';`
- `src/Laravel/Models/UpdateRoutingRule.php:43` — `protected $table = 'tg_update_routing';`

No `setTable()`, no dynamic `$this->table`, no `protected $connection`, no `addGlobalScope`, no `$booted` other than `TfAccount.php:82-85` (observer registration only). `$guarded = []` is **not used by any of the three** (it only exists in generated mirror models, e.g. `src/Schema/Generated/Models/TfUsersBotInlinePlaceholder.php:28`).

Nested-route cross-tenant question: **moot** — no nested `{account}/{message}` route exists against these tables. The three models have no owner/tenant column at all (no `owner_id`/`owner_type`/`tenant_id`/`user_id` in `src/Laravel/Models/`); `tf_accounts`' PK *is* the Telegram id (`src/Laravel/Migrations/2026_09_22_000100_create_tf_accounts_table.php:25`), so it is an FK target, not a child — documented at `src/Laravel/Migrations/2026_10_04_000700_add_tenant_foreign_keys_to_mirror_tables.php:98-105`.

## 3. Mass assignment (exact)

**TfAccount.php:54-62** — no `$guarded`:
```php
protected $fillable = [ 'id', 'label', 'dc_id', 'port', 'kind', 'session_ref', 'enabled' ];
```
`id` **and** `session_ref` are mass-assignable; `kind` is mass-assignable (the account/bot discriminator).

**TfIngestClue.php:66-72**:
```php
protected $fillable = [ 'account_id', 'bucket', 'table', 'detail', 'seen_at' ];
```
`account_id` mass-assignable; no discriminator column.

**UpdateRoutingRule.php:74-80**:
```php
protected $fillable = [ 'account_id', 'peer_type', 'peer_id', 'mode', 'priority' ];
```
`account_id` mass-assignable; `mode` is the discriminator.

No `owner_id`/`tenant_id` exists on any of the three, so there is nothing owner-shaped to assign.

## 4. Raw-query findings

Only one hit against these three tables:
- `src/Laravel/Console/RoutingModeCommand.php:200` — `DB::table('tg_update_routing')->where('account_id', $accountId)->where('peer_type', …)->where('peer_id', …)` — **has** the account predicate; console-only.

`TfIngestClue` query builder use (`src/Laravel/Console/CluesCommand.php:257, 275, 291`) goes through `scoped()` at `CluesCommand.php:315-326`; `account_id` predicate applies **only when `--account` is passed** — an unscoped run reads every account's clues. Console-only, local-operator surface, not a tenant escape.

## 5. Construction-site counts / reachability

| Model | real write sites | real read sites | test files | verdict |
|---|---|---|---|---|
| `TfAccount` | **0** | `DaemonCommand.php:400`, `Teleframe.php:450` (+ observer in `AccountLifecycleObserver.php:52-62`) | 5 | **PARTIAL (read-only path)** |
| `TfIngestClue` | 3 (`MirrorIngesterFactory.php:492`, `BackfillCommand.php:944`, `IngestGateCommand.php:110`) | `CluesCommand.php:257/275/291` | 1 | **LIVE (console only)** |
| `UpdateRoutingRule` | 3 (`RoutingModeCommand.php:91`, `AccountRouteSeeder.php:61`, `Teleframe.php:164`) | `RoutingModeCommand.php:200`, `UpdateRouter.php`, `UpdateRoutingCache` | 16 | **LIVE (console only)** |

`TfAccount` has **ZERO construction/write sites in `src/`** — `grep` for `TfAccount::create|updateOrCreate|insert|upsert|(new TfAccount)|table('tf_accounts')` returns nothing. Confirmed independently by the repo's own migration doc at `2026_10_04_000700_add_tenant_foreign_keys_to_mirror_tables.php:103`: "nothing in `src/` ever creates a `TfAccount` row". Its `booted()` observer (`TfAccount.php:82-85`) is therefore dead in-package: it fires only for host-populated rows.

## 6. HTTP reachability

All three models are **unwired from HTTP**. Zero references under `src/Laravel/Http/`. Registered providers touch only `UpdateRoutingRule::observe(RoutingSettingsObserver::class)` at `src/Laravel/Providers/TeleframeServiceProvider.php:876`. Console registration is `TeleframeServiceProvider.php:891-916` (`CluesCommand`, `RoutingModeCommand`, `DaemonCommand`, `BackfillCommand`, `IngestGateCommand`).

## Tenant-escape surfaces

None reachable over HTTP. The nearest candidates are all local-console and all already account-scoped or single-account:

- `CluesCommand.php:315-326` — unscoped `tf_ingest_clues` read when `--account` is omitted (console, all accounts visible to the local operator).
- `UpdateRoutingRule` / `TfIngestClue` — `account_id` is mass-assignable, so any future request-driven `fill()` could move a row between accounts. Not currently reachable; no controller touches them.
- `TfAccount` — `id` and `kind` both mass-assignable, and zero write sites exist, so there is no in-repo path to abuse it.

**Bottom line: any defect on these three models is SHAPE-BUT-INERT over HTTP.** The `{id}` dashboard routes are all bound to `TelegramAccount`, which *is* owner-scoped via `ConcernsScopesVault.php:40-42`.
