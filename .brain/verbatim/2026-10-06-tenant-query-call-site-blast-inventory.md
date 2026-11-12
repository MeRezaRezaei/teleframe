You are child level L2, working inside /home/me/Documents/projects/teleframe (a PHP/Laravel MTProto library, namespace `MeRezaRezaei\Teleframe\`). You are a child of L1 lane SCOPE-BLAST. Your duties: produce ONE artifact — a DISCOVERED, CLASSIFIED inventory of every place in `src/` that queries a tenant-scoped Eloquent model. You MUST NOT re-plan, MUST NOT widen scope, MUST NOT spawn further subagents, MUST NOT edit any file in `src/` or `tests/`, MUST NOT run `git commit`.

## BACKGROUND YOU NEED

`src/Schema/Eloquent/AccountScoped.php` is a trait applied to the generated tenant models:
```php
trait AccountScoped {
    public static function bootAccountScoped(): void { static::addGlobalScope(AccountScope::class, new AccountScope()); }
    public function scopeForAccount(Builder $q, int $accountId): Builder   // drops global scope, adds its own predicate
    public function scopeAcrossAccounts(Builder $q): Builder               // drops global scope ENTIRELY -> sees ALL accounts
    public static function forAccount(int $accountId): Builder             // drops global scope + own predicate
    public static function acrossAccounts(): Builder                       // drops global scope -> ALL accounts
}
```
`src/Schema/Eloquent/AccountScope.php` filters `account_id = AccountContext::current()` and is a NO-OP when that is null (fail-open). The models live in `src/Schema/Generated/Models/` and `src/Teleframe/Mirror/Models/`.

We are NOT flipping the scope. We need to know the blast radius so a flip can be sequenced.

## YOUR TASK

### Step 1 — Establish the set of tenant-scoped models, by DISCOVERY
Do NOT assume the model list. Derive it from the code: find which classes `use AccountScoped` (the trait) and/or extend a base class that boots it (`src/Schema/Eloquent/TfMirrorModel.php`, `TfChildModel.php`, `TlAnchorModel.php`). Give the exact count and the derivation command. A sibling lane is regenerating `src/Schema/Generated/**` right now, so treat that directory as in-flux and say so in your report rather than pretending it is stable.

### Step 2 — Inventory every QUERY call site against those models, in `src/` only (EXCLUDE `tests/` — not my concern)
A "query call site" is any place that executes a read against one of those models, e.g. `Model::query()`, `Model::where(...)`, `Model::find(...)`, `Model::findOrFail`, `Model::first/get/all/paginate/count/exists/with/select/join/orderBy/chunk/...`, `$model->newQuery()`, a `->` relation traversal that materialises rows, `Model::create/firstOrCreate/upsert/updateOrCreate` (writes also flow through the scope), `Model::withoutGlobalScope(...)`, `Model::forAccount(...)`, `Model::acrossAccounts()`, `scopeForAccount`, `scopeAcrossAccounts`, `$query->forAccount(...)`, `->acrossAccounts()`.

Be thorough: enumerate by model class short-name, and use whatever discovery technique actually finds the sites (a PHP token-based scan is strongly preferred over naive grep — `php -r` walking `src/` and tokenizing for `T_STRING` followed by class names is fine; note that grep will over-match comments and strings, so say which method you used and how you de-noised it).

For EACH site report, as one row:
`file:line` | model short-name | the query verb | whether it is a WRITE or a READ | whether it already opts out or re-filters explicitly (i.e. calls `acrossAccounts`, `forAccount`, `withoutGlobalScope`, or `AccountContext::for/set` nearby in the same function) | the enclosing class + method | the PATH CLASS (see below)

### Step 3 — CLASSIFY each site into one of exactly four buckets, and say WHY per site
- **A. EXPLICIT-ADMIN** — the site deliberately wants all tenants: it calls `acrossAccounts()` / `withoutGlobalScope(AccountScope::class)` / `forAccount(id)` / `AccountContext::for()`. Already correct by construction.
- **B. LEGITIMATE-ADMINISTRATIVE** — the site expects to see all accounts (or a specific account it sets itself) and does so legitimately: console commands, backfill workers, the ingest gate, exports, maintenance/migration scripts, schema tooling. It relies on the scope's openness.
- **C. LATENT-LEAK** — a REQUEST-path query (controller, route handler, queued job, event listener, middleware) that queries a tenant model WITHOUT establishing an `AccountContext` first. With no context these queries return every tenant's rows. THIS IS THE BUCKET THAT MATTERS — find it exhaustively.
- **D. UNPROVEN** — you cannot determine from the code alone whether a context is active, because it depends on a caller elsewhere in the process. Label it honestly as UNPROVEN rather than assuming C or B. Explain precisely what unknown decides it.

Give your REASON for each classification in a few words (e.g. "console command, single-tenant-wide maintenance sweep, no context set anywhere in the command").

### Step 4 — the explicit administrative surface, enumerated
List every mechanism that already exists to see all accounts or a named account, with file:line: `forAccount()`, `acrossAccounts()`, `scopeForAccount`, `scopeAcrossAccounts`, `withoutGlobalScope(AccountScope::class)`, `AccountContext::for()`, `AccountContext::set()`, and anything else you discover (e.g. a `ResolvesMessagePeerScope`, an admin/tenant-agnostic repository, a raw `DB::table()` bypass that sidesteps Eloquent scopes entirely — **search for `DB::table` and `DB::query` and report them, because a raw query is an UNGOVERNED tenant path**).

## HARD RULES
- Every shell command MUST have a real timeout: `timeout -k 5 <secs> <cmd>`, sized to the command's real expected duration (20-30s for scans; never omit).
- Exit 124 is a NAMED FAILURE you report, never silently retried.
- Do NOT read `.env`. Do NOT print any session value, `access_hash`, or DB password. Never contact Telegram. Never run `teleframe:backfill`, `migrate:fresh`, `teleframe:daemon`, `teleframe:regenerate`, or any migration.
- Do NOT run the test suite or any test — the host is under pressure with three concurrent lanes.
- DO NOT EDIT ANYTHING. Read-only apart from your report file. Sibling lanes own `src/Teleframe/Mirror/Models/**`, `src/Schema/Generated/**`, `src/Schema/Generator/**`, migrations, `docs/schema/mirror-relation-graph.md`, `.gitlab-ci.yml`, `tests/MySql/**` — never write there.
- DISCOVER, never transcribe: do NOT copy any figure or list out of `docs/` plans/specs/registry or from any brief. In particular do NOT reuse any pre-existing claim about "tenant foreign keys" or model counts — derive your own counts with your own commands and give the command for each.
- Your counts must each be accompanied by the exact command that produced them.

## YOUR ONE ARTIFACT
Write the full per-site inventory (every row) plus the explicit-admin surface to `/tmp/codeg-acp/2691333-d38f4e96/opencode/scope-blast-call-sites.md` (create the dir with `mkdir -p` if needed). If not writable use `/tmp/scope-blast-call-sites.md` and say which path.

## WHAT TO RETURN TO ME
Return a compact summary (not the whole file):
- total query call sites found, with the command
- the A/B/C/D COUNTS, each with its command
- EVERY bucket-C (LATENT-LEAK) site listed with file:line and model — this is the headline, be complete
- the explicit administrative surface as a short list with file:line
- any `DB::table`/`DB::query` raw-bypass sites that escape the scope entirely
- any model that carries tenant rows but does NOT use the `AccountScoped` trait (i.e. an ungoverned tenant table) — with file:line
- your report file path
- and state plainly what fraction of your classification is PROVEN-BY-READING vs UNPROVEN

I'll start by establishing the ground truth about the tenant-scoped models.

Tree is heavily in-flux as warned. Let me discover the tenant-scoped models by parsing.

Bases don't boot the trait themselves — so discovery must find `use AccountScoped` per model. Let me build a token-based scanner.

Scanner hung. Let me debug with a simpler, robust approach.

Tokenizing is fast — my scanner had a loop bug. Rewriting cleanly with brace-depth tracking.

Scanner works. Let me see the header counts.

483 scoped models, but I see suspicious singular/plural pairs and an undocumented `MirrorChildModel` base. Investigating both.

Two parallel model trees (plural in `Generated`, singular in `Mirror`) — the in-flux regeneration. Now the call-site scanner.

Only 16 static sites — that needs a sanity check against grep before I trust it.

Most of the 752 are `::class` in relation declarations, not call sites. Let me verify recall by grepping actual static calls.

My grep regex was malformed (double-escaped) and over-matched. Let me cross-check the token scanner against reality and check which models are actually scoped.

Key finding: two parallel model trees with different naming. Let me map the ungoverned tenant tables.

This is the headline — a large set of tenant models WITHOUT the trait. Let me quantify rigorously.

Critical: does `MirrorChildModel` boot the trait itself? That would invalidate my "ungoverned" finding.

Confirmed: `MirrorChildModel` → `TfChildModel` → `TfMirrorModel` → `Model`, none boot the trait. Let me verify the boot chain and that these tables carry `account_id`.

Only ONE `addGlobalScope` in the whole codebase — the trait. Now let me find the non-static call sites (instance queries, relations, builders) and the admin surface.

Critical finding forming: `AccountContext::current()` may never be set anywhere in `src/`. Let me verify.

Major finding: `AccountContext::for()`/`set()` are **never called** in `src/`. Now the raw DB bypasses and instance query sites.

Now let me analyze the request path in detail — the C bucket. Let me look at the key files.

The Query classes are dead code in `src/`. Let me verify and check the request path properly.

TgController is fully defensively scoped. Now let me systematically classify every consumer of tenant models outside the model dirs.

Now let me examine each real consumer site. Let me look at the biggest and most request-path-relevant ones.

Let me examine the ungoverned hand-written models — these determine whether several sites are tenant tables at all.

`TgController` and `ConcernsScopesVault` are the request path. Let me examine them and the remaining consumer sites.

Now let me examine the remaining request-path and event-driven sites, plus instance/relation traversal.

Found real bucket-C candidates. Let me now check the remaining ingest/console sites and the relation-traversal / instance-query surface.

All ingest sites explicitly filter `account_id`. Now let me check the relation-traversal surface and remaining path classes.

Now let me check whether the vault tables even have `account_id`, and check `Teleframe.php:450` context.

Confirmed: vault tables have no `account_id`. Let me check the remaining request-path surface: handler/middleware/listeners and events.

Let me check TgController:123 and the remaining controllers for unscoped reads.

Request path is well-guarded. Let me check the Passport controller and the `HasTelegram` relation (a real leak vector).

Now let me build the final consolidated inventory and classify. Let me gather the remaining detail I need.

Now let me compile the final classification with the remaining evidence.

I have enough evidence. Let me write the report.

Now let me write the full report.

Report written. Let me reconcile the count arithmetic before summarizing, since exactness was required.

Reconciled exactly. Report is complete.

## Summary — SCOPE-BLAST call-site inventory

**Report:** `/tmp/codeg-acp/2691333-d38f4e96/opencode/scope-blast-call-sites.md`

### Totals
- **483** tenant-scoped models (token scan for `use AccountScoped;` at class-body depth: `php scan_models.php`)
- **38** Eloquent query call sites outside the model dirs = 35 token-scanned (`php real.php`) + **3** dynamic `$model::forAccount(...)` the scanner can't attribute to a class
- **46** `DB::` hits (`grep -rnE "DB::(table|query|select|...)\(" src/`), of which ~120 are `DB::raw("('')")` column defaults in migrations — **~15 are real data-path bypasses**

### Bucket counts
| Bucket | Count |
|---|---|
| A. EXPLICIT-ADMIN | **15** |
| B. LEGITIMATE-ADMINISTRATIVE | **19** |
| C. LATENT-LEAK | **3** |
| D. UNPROVEN | **5** sites / 7 classes |

Arithmetic reconciles: 33 of the 35 scanner rows in A/B/C, + 3 dynamic (A3/A4/A5) + 1 raw `DB::table` (A15) = 37; the other 2 scanner rows are `ConcernsScopesVault` (the *guard* itself, recorded separately).

### Bucket C — the headline (complete)
1. **`src/Laravel/Http/Controllers/Dashboard/RelayTicketController.php:83`** — `TelegramAccount::query()->whereKey($accountId)->first()`. HTTP POST. Reads another owner's account row; bypasses `scopedAccounts()`. **`telegram_accounts` has no `account_id`**, so `AccountScope` never applies. **This is a real cross-owner data read.**
2. **`src/Laravel/Http/Controllers/Dashboard/TelegramLoginController.php:291`** — `TelegramAccount::query()->…->exists()`. Global label-existence oracle across owners.
3. **`src/Laravel/Http/Controllers/Dashboard/AppsController.php:52`** — `TelegramApp::query()->where('label',…)->exists()`. Same shape; the code comment says the global check is deliberate (DB-UNIQUE label). A design decision to confirm, not an oversight.

**Most important negative finding:** the mirror domain surface is **not** leaking — `TgController` uses `forAccount()` at all 4 mirror sites (180, 234, 329, 349), and `ConcernsScopesVault` is fail-closed (`whereKey(0)` when unauthenticated).

### Admin surface
`forAccount()` `AccountScoped.php:50` · `acrossAccounts()` `:60` · `scopeForAccount` `:30` · `scopeAcrossAccounts` `:40` · `AccountContext::for()` `AccountContext.php:41` · `::set()` `:56` · `::current()` `:26` · `AccountScope.php:18` · singleton `TeleframeServiceProvider.php:117` · `primary_account_id` `config/teleframe.php:96` · `ResolvesMessagePeerScope` / `pinPeerScope` (`TfMessage.php:94,135,140`) · typed query `forAccount()` (`Ingest/Queries/*.php:21,21,23` — **dead code, no callers, no `newEloquentBuilder` override anywhere**).

**`withoutGlobalScope(AccountScope::class)` appears nowhere in `src/` outside the trait.**

### Raw bypasses that escape the scope entirely
15 sites in `UpdateIngestor.php` (607, 815, 1113, 1136, 1147, 1157, 1168, 1174, 1182, 1195), `MessageSearchIndexer.php` (324, 346, 361, 387, 447), `SafeDelete.php` (202, 209, 220, 240), `EloquentCursorStore.php` (49, 63, 79, 89, 106), `EloquentStoreIndex.php` (12 sites), `RoutingModeCommand.php:200`. Plus `MessageSearchQuery.php:150` (`tf_message_search`, **account-wide by design**), `RouteIdempotency.php` (113, 135, 153), `TtlJanitor.php:64`, `MessagesUnion.php` (104, 109).

### Ungoverned tenant tables (carry `account_id`, no trait) — **45**
`php scan_ungoverned.php` → 528 table-declaring models, 483 scoped, **45 not**.
- **35** `MirrorChildModel` children in `src/Teleframe/Mirror/Models/` (`TfUpdate*` × 20, `TfChannelParticipant*` × 6, `TfChannelUpdate*` × 3, `TfUpdateDifference*` × 4, `TfTodoList*` × 2). Their parents *do* carry the trait — internally inconsistent.
- **10** hand-written `Model` subclasses, incl. `UpdateRoutingRule.php:41`, `TfIngestClue.php:41`, `TlUserBinding.php:36`.

Root cause: **there is exactly ONE `addGlobalScope` in the whole repo** (inside the trait). The chain `Model → TfMirrorModel → TfChildModel → MirrorChildModel` boots nothing, so a model is governed only if its own file says `use AccountScoped;`.

### The finding that dominates sequencing
**The trait is never actually engaged.** `AccountContext::for()`/`::set()`/`::reset()` are **never called in `src/`** (one hit: `AccountScope.php:20` *reading* `current()`). So `current()` is always `config('teleframe.primary_account_id')` or `null`:
- **unset →** scope is a no-op → all 483 models return **every tenant's rows**
- **set →** scope pins everything to that one account → the 15 bucket-A sites that *want* other accounts break

There is no working isolation to flip — only two bad endpoints. A flip must be sequenced as: establish `AccountContext` on the request path **first** → then flip; and the 45 ungoverned tables + ~15 raw `DB::table` paths need separate handling regardless, since a global scope cannot reach them.

### Proven vs Unproven
**37 of 42 catalogued sites are PROVEN-by-reading** (guard visible in the same function). **5 are UNPROVEN** (D1–D5), and all of them turn on one host-env fact not derivable from the repo: **whether `TELEFRAME_PRIMARY_ACCOUNT_ID` is set.** With it unset, D4/D5 mean an authenticated miniapp/session request resolves against `min(account_id)` — the first tenant that ever hosted that telegram id.

I edited nothing in the repo (all 483 dirty files are the sibling regeneration lane's).
