You are child level L2, working inside /home/me/Documents/projects/teleframe (a PHP/Laravel MTProto library, namespace `MeRezaRezaei\Teleframe\`). You are a child of L1 lane SCOPE-BLAST. Your duties: produce ONE artifact — a complete, DISCOVERED inventory of every production path that ESTABLISHES an `AccountContext`. You MUST NOT re-plan, MUST NOT widen scope, MUST NOT spawn further subagents, MUST NOT edit any file in `src/` or `tests/`, MUST NOT run `git commit`.

## BACKGROUND YOU NEED

`src/Schema/Eloquent/AccountContext.php` holds an AMBIENT container singleton with the "current account id":

```php
public static function current(): ?int { $i = self::getInstance(); return $i->current ?? self::configDefault(); }
public static function for(int $accountId, callable $cb): mixed   // pushes previous on a stack, sets, runs, restores
public static function set(int $accountId): void
public static function reset(): void
private static function configDefault(): ?int                     // reads config('teleframe.primary_account_id'), null when unbound/empty/0
```

`src/Schema/Eloquent/AccountScope.php` is an Eloquent global scope applied to every generated model via the `AccountScoped` trait:

```php
public function apply(Builder $builder, Model $model): void {
    $accountId = AccountContext::current();
    if ($accountId !== null) { $builder->where($model->qualifyColumn('account_id'), $accountId); }
}
```

So when no context is active the scope adds NO constraint and every query returns ALL tenants' rows. This is the fail-open boundary we are measuring the blast radius of. We are NOT changing it — we are only measuring.

## YOUR TASK — answer these, precisely, with file:line evidence

1. **Every production call site that establishes a context.** Discover them; do not hand-write a list from assumption. Search the whole repo (excluding `vendor/`, and EXCLUDE `tests/` — tests are a separate concern) for every use of `AccountContext::for(`, `AccountContext::set(`, `AccountContext::reset(`, `AccountContext::current(`, `$container->singleton(AccountContext`, `->instance(AccountContext`, `bind(AccountContext`, or any `AccountContext` reference at all. For EACH site report: `file:line`, the enclosing class/method, and whether it is PRODUCER (`for`/`set` = establishes), CONSUMER (`current` = only reads), or RESETTER.

2. **THE HEADLINE QUESTION: is there any HTTP-request middleware or route-pipeline hook that establishes a context?** Search exhaustively for:
   - every class under `src/Laravel/Http/Middleware/`, `src/Laravel/Providers/`, `src/Laravel/TeleframeServiceProvider.php` (and any other `*ServiceProvider.php`) that registers middleware or binds `AccountContext`
   - every `Route::` definition, every `->middleware(` call, every route-group in `src/Laravel/**`
   - every Laravel queue job, every event listener, every console command (`src/Laravel/Console/**`)
   - whether `AccountContext` appears in ANY middleware file at all
   State plainly: **DOES THE HTTP REQUEST PATH ESTABLISH A CONTEXT OR NOT?** If it does not, say so as the first line of your answer. If it does, give the exact file:line of the middleware and how it derives the account id.

3. **Per-entry-point matrix.** Enumerate every Laravel ENTRY POINT class you can discover — every console command in `src/Laravel/Console/`, every controller in `src/Laravel/Http/Controllers/`, every queued job, every event listener, every daemon/worker. For each: `file:line`, its type (console/controller/job/listener/worker), and one of:
   - `SETS-CONTEXT` — the entry point itself calls `AccountContext::for`/`set` before querying
   - `INHERITS` — it queries but never sets; it can only be safe if some outer caller set it (say which, or `UNKNOWN`)
   - `NONE` — it neither sets nor queries
   This matrix is the core artifact. Be exhaustive about the console commands (there are ~17) and the controllers.

4. **The lifecycle hazard.** Because the context is a process-global ambient singleton, note for each SETS-CONTEXT site whether it uses `for()` (scoped, restores) or `set()` (permanent, leaks to the rest of the process — dangerous in a long-lived queue worker or daemon loop that later serves a DIFFERENT account). List every `set()` (non-scoped) site specifically — those are the ones that make "is a context active" a function of history rather than of the call site.

## HARD RULES
- Every shell command MUST have a real timeout: `timeout -k 5 <secs> <cmd>`. Pick secs from the command's real expected duration (grep/find: 20-30; never omit).
- Exit 124 is a NAMED FAILURE you must report, never silently retry.
- Do NOT read `.env`. Do NOT print any session value, `access_hash`, or DB password. Never contact Telegram. Never run `teleframe:backfill`, `migrate:fresh`, `teleframe:daemon`, `teleframe:regenerate`, or any migration.
- Do NOT run the full test suite (the host is under pressure with three concurrent lanes). Do NOT run any test at all.
- Do NOT edit anything. You are read-only apart from writing your report file.
- Sibling lanes are live in `src/Teleframe/Mirror/Models/**`, `src/Schema/Generated/**` and `src/Schema/Generator/**` — read them if you need to, but never write there.
- DISCOVER, never transcribe: do not copy a figure or a list out of any `docs/` plan, spec or registry file. Those describe intent, not reality. If you cite a doc, label it as a doc claim and separately verify against code.
- Zero regex is the house rule in `src/` outside `src/Laravel/`, `src/Schema/`, `src/Bot/` — this applies only if you ever write src code, which you must not. Your greps may use whatever.

## YOUR ONE ARTIFACT
Write your full findings to `/tmp/codeg-acp/2691333-d38f4e96/opencode/scope-blast-context-paths.md`. Create the directory if needed (`mkdir -p`). If that path is not writable, write to `/tmp/scope-blast-context-paths.md` instead and say which path you used.

## WHAT TO RETURN TO ME
Return a compact text summary (not the whole file) containing:
- the one-line ANSWER to the headline question (does the request path establish a context? yes/no + file:line or "NONE FOUND")
- COUNTS, each with the command that produced it: total `AccountContext::` references in `src/`; number of PRODUCER sites; number of `set()` (permanent) sites vs `for()` (scoped) sites; number of entry points in each of the three matrix buckets
- the entry-point matrix as a compact table
- anything that SURPRISED you or contradicts the assumption that middleware exists — call it out explicitly, because a surprising negative is more valuable than a confirming positive
- your report file path

I'll start by verifying the artifact directory, then discover every `AccountContext` reference in `src/`.

Only 7 direct references. That's already surprising. Let me check for aliases/imports and other establishment paths.

The bash `timeout` param is milliseconds — my 30 meant 30ms. Correcting:

`AccountContext` appears in `src/` only 6 times, in 3 real files. Now the critical files and the middleware question.

Zero producers in `src/`. Now the middleware files and the entry-point inventory.

Middleware: **zero** context establishment. Now building the entry-point matrix — checking each for query surface and explicit account filtering.

Key nuance: `forAccount()` is overloaded (trait helper vs Relay). Let me verify the write path and listener surface.

Crucial: ingest threads `account_id` explicitly. Now finding the *actual* fail-open sites — scoped-model queries lacking an explicit filter.

Discovery complete. Writing the artifact.

Report written. Summary:

## HEADLINE

**NO — the HTTP request path does NOT establish a context. NONE FOUND.** `grep -rn "AccountContext\|account_id\|AccountScoped\|AccountScope" src/Laravel/Http/Middleware/` → *no matches in any middleware file*. All 3 middleware files (`RequireTelegramUserSession`, `ScopeTelegramReadOnly`, `VerifyMiniAppInitData`) are silent on tenancy; the only registered aliases are `tg.miniapp`/`tg.readonly`/`tg.auth` (provider `:936,:945,:954`).

## COUNTS (with the command that produced each)

| Metric | Count | Command |
|---|---|---|
| Total `AccountContext` refs in `src/` | **6 lines / 10 token occurrences** | `grep -rn "AccountContext" src/ --include=*.php \| wc -l` |
| **PRODUCER** sites (`for`/`set`) | **0** | `grep -rF 'AccountContext::for(' … ; '…::set(' …` |
| `set()` permanent vs `for()` scoped | **0 vs 0** | same |
| CONSUMER (`current()`) | **1** — `AccountScope.php:20` | `grep -rF 'AccountContext::current('` |
| Container bindings | **1** — provider `:117` (binding, not producer) | `grep -rn 'singleton(AccountContext\|…\|AccountContext::class' src/` |
| Refs outside `src/` (bin/config/routes/db/.github) | **0** | `grep -rn "AccountContext" bin/ config/ database/ routes/ .github/ *.php *.json` |

Matrix buckets: **SETS-CONTEXT = 0** / INHERITS-UNSAFE = **10** / NONE = **31** (42 rows).

## ENTRY-POINT MATRIX (condensed)

| Bucket | Count | Members |
|---|---|---|
| SETS-CONTEXT | **0** | — |
| INHERITS (reaches the 483 scoped models, context never exists) | 10 | console: `IngestCommand`, `Backfill`, `Daemon`, `Poll`, `IngestGate`, `Backup`, `Tstore`, `RoutingMode` · controller: `Dashboard/TgController` · worker: `Daemon/AccountWorker` |
| NONE | 31 | remaining 14 commands, 11 controllers, 6 jobs/listeners/services |

## SURPRISES (the valuable part)

1. **The middleware hypothesis is false, and it inverts the risk model.** Not "one route family lacks middleware" — the context is established *nowhere*. So `AccountScope::apply()` contributes **zero** filtering to production across **483** `AccountScoped` models (265 generated + 218 mirror, counted).
2. **`current()` has a second, nastier failure mode** (`AccountContext.php:28`): with no explicit set, it falls back to host-wide `TELEFRAME_PRIMARY_ACCOUNT_ID`. Unconfigured → fail-open; configured → *silently pins every read of every tenant to one account*, no error, looks like working multi-tenant code.
3. **The compensating control is thorough — no confirmed live leak.** Every scoped-model query I found carries an explicit `account_id` predicate or `forAccount()`. Blast radius is a *latent* hazard for future sites, not a live cross-tenant read.
4. **`forAccount` is triple-overloaded** — trait tenant filter (`AccountScoped.php:50`) vs `RelayFactory::forAccount` (relay session) vs `TeleframeClient::forAccount` (MTProto session). Any grep-based "tenant filter" audit gets two-thirds false positives.
5. **`set()` hazard is latent, not live** — zero `set()` sites means no leak today; but `for()` (safe, `finally`-restored) exists and is unused, so the seam was deliberately routed around.
6. **Tests prove the fail-open, production never exercises it** — 107 refs across 11 test files incl. `AccountScopeFailOpenProofTest.php` (22). Suite can be green while prod establishes nothing.

No `exit 124` occurred. One self-correction: an early call used the bash `timeout` param as 30 (ms, not s) — re-issued correctly, no data from it was relied on.

**Report:** `/tmp/codeg-acp/2691333-d38f4e96/opencode/scope-blast-context-paths.md` (367 lines, 10 sections)
