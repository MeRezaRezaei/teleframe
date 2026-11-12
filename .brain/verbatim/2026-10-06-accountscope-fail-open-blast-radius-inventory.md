You are lane `SCOPE-BLAST`, **child level L1** of the L0 orchestrator in `/home/me/Documents/projects/teleframe`. You own **ONE goal, and it is MEASUREMENT FIRST**: find out how many call sites genuinely depend on `AccountScope` being fail-open, so the fix can be sequenced rather than guessed.

## THE SITUATION — a fail-open tenant boundary, deliberately documented
```php
// src/Schema/Eloquent/AccountScope.php
/**
 * Global Eloquent scope that filters by `account_id` matching the
 * current {@see AccountContext}.  When no context is active the scope
 * is a no-op (returns all rows).
 */
public function apply(Builder $builder, Model $model): void
{
    $accountId = AccountContext::current();

    if ($accountId !== null) {
        $builder->where($model->qualifyColumn('account_id'), $accountId);
    }
}

// src/Schema/Eloquent/AccountContext.php
public static function current(): ?int { ... return $instance->current ?? self::configDefault(); }
```

**With no active context the scope applies no constraint and the query returns every tenant's rows.** The mirror is multi-tenant by construction — **265 tenant foreign keys** onto `telegram_accounts.user_id` — so the DDL refuses cross-tenant inserts while the ORM can silently hand back cross-tenant rows.

`AccountScoped::forAccount()` calls `withoutGlobalScope(AccountScope::class)` and adds its own predicate, and a separate wrapper exists whose stated purpose is to "see all accounts" — so an explicit administrative path already exists.

## WHY MEASUREMENT COMES FIRST
The correct end state is **fail-closed by default with the cross-account read as an explicit opt-in** — because a boundary that is silently *off* is dangerous and one that is silently *on* is not. **But flipping it blind would break every legitimate administrative path**: backfill, the ingest gate, exports, migrations, console commands that are *supposed* to see all accounts.

So your job is to produce the number that decides the sequencing. **Do not flip the scope.** If you flip it before measuring, you break working software and hide the blast radius behind a pile of failures.

## YOUR DELIVERABLE — a measured inventory
1. **Every call site that queries an `AccountScoped` model with NO active `AccountContext`.** For each: file:line, the model queried, and **whether that is legitimate** (an administrative path that *should* see all accounts) or a **latent leak** (a request-path query that forgot to set context).
   - The discriminator matters: console commands, backfill, ingest gate and maintenance scripts are plausibly legitimate; controllers, queue jobs and event listeners are plausibly leaks. **Classify each, and say which class you put it in and why.**
2. **How the context gets set in practice** — find every production path that establishes one (`AccountContext::for()`, `set()`, the provider singleton, per-request middleware). If a request path has **no** middleware establishing context, that is the headline: it means every request-path query is fail-open.
3. **`self::configDefault()`** — what does it read, what is its default in a shipped configuration, and can it be null in practice? If it can, the fail-open case is the default deployment, not an edge case.
4. **The explicit administrative surface** — enumerate what already exists (`forAccount()`, the "sees all accounts" wrapper, anything similar), so the fix has somewhere correct to point.

## THE MEASUREMENT METHOD — this is the part that matters
**A static read is not enough, and you should say so if it is all you can get.** `AccountContext::current()` reads an ambient singleton and a config value, so a call site's *runtime* behaviour depends on whether something set it earlier in the process. Where you can, **prove the classification with a run** rather than asserting it:
- a test that queries an `AccountScoped` model **with no context set** and shows it returns another tenant's row is the direct proof of fail-open, and
- the same query **with** a context set is the control half.

If you cannot execute a proof for a given call site, **label it unproven rather than assumed**. A number that is 70% inference is not 70% measurement, and this repo has been bitten repeatedly by figures that looked measured and were arithmetic.

## HARD RULES
- **You own `tests/` files you create for this, and you MAY edit `src/Schema/Eloquent/AccountScope.php`, `AccountContext.php` and `AccountScoped.php` ONLY IF your measurement proves nothing depends on the open case** — and if you do, you must also update every call site you break, in the same change, and list them. **If the blast radius is non-trivial, do NOT flip it: report the number and stop.** That is a legitimate, valuable outcome.
- **Do NOT touch** `src/Teleframe/Mirror/Models/**` (a sibling lane `TENANT-LEAK` owns `ResolvesMessagePeerScope.php` and is editing that directory right now), `src/Schema/Generator/**` or `src/Schema/Generated/**` (sibling lane `ELOC-MODELS` owns them and is regenerating), any migration, the dial pins, `docs/schema/mirror-relation-graph.md`, `.gitlab-ci.yml`, or `tests/MySql/**`.
- **Do not `git commit`** — the integrator commits. You MAY nest L2 subagents.
- **Never weaken an assertion, never `markTestSkipped` to reach green, never delete a test to pass.** If a test encodes a defect, fix the fixture and keep or raise the assertion.
- **Every number measured by you, with the command.** Never transcribe a figure from a plan or another lane — including the 265 and the examples above.
- **Discover, do not transcribe.** No hand-written lists of call sites.
- **Zero regex in `src/`** outside `src/Laravel/`, `src/Schema/`, `src/Bot/`. `src/Schema/Eloquent/**` is inside the allowance; prefer string functions.
- Every command carries a real timeout. Exit 124 is a NAMED failure you report. **Never poll a log waiting for a run.**
- **Do not run the full suite.** CI runs it on 8 shards; the host is under pressure with three lanes live.
- Never read `.env`, never print a session value, an `access_hash`, or a real DB password. Never contact Telegram, never run `teleframe:backfill` / `migrate:fresh` / `teleframe:daemon` / `teleframe:regenerate`.

## REPORT BACK
1. **The blast-radius number**: how many call sites query an `AccountScoped` model with no active context — split into LEGITIMATE-ADMINISTRATIVE and LATENT-LEAK, each with file:line and your reason for the classification.
2. **How a context gets set in production**, and whether request paths have middleware that establishes one. **If they do not, say so first** — that is the headline finding.
3. **`configDefault()`** — what it reads, its shipped default, and whether null is reachable.
4. **Your proof of fail-open**, with the control half, or an explicit statement of which parts are unproven and why.
5. **The explicit administrative surface** that already exists.
6. **Your verdict on whether fail-closed can be flipped now**, or what must be sequenced first.
7. `git status --short` for your files.

I'll start by orienting myself in the repo and registering my lane, then dispatch parallel measurement subagents.

Core files read. Dispatching three collision-free L2 siblings in parallel (all read-only over `src/`, distinct report paths).

Provider binds the singleton but never *sets* a current — corroborating the no-middleware finding independently while children run.

Independent confirmation: **zero** `AccountContext` references in any of the three middleware files. Continuing to collect.

Proof is green but uses a **synthetic** table. Verifying myself that shipped models actually carry the trait — otherwise the proof doesn't transfer.

Child A reports **zero** producers and that every query filters explicitly — that contradicts the brief's premise, so I verify the headline myself rather than accept it.

**Verified by me directly: `src/` contains ZERO `AccountContext::for(` or `::set(` calls.** Every producer in the repo lives in `tests/`. Production has one consumer (`AccountScope.php:20`) and one binding that never sets. Collecting the remaining lanes.

All three bucket-C sites independently confirmed — and critically, they're on `TelegramAccount`/`TelegramApp`, the **tenant registry itself**, which carries no `account_id`, so the scope never governs them at all.

All four children collected and every load-bearing claim independently re-verified by me. Final state check:

**I did not flip the scope.** The measurement says flipping it now would break working software and fix nothing. Report:

---

## 1. THE HEADLINE — the premise in the brief is inverted**The HTTP request path does not establish an `AccountContext`. Neither does anything else in production.**

```
timeout -k 5 30 grep -rn "AccountContext" src/ --include=*.php
```
returns **6 lines, total**: the provider `use` statement (`:81`), the singleton **binding** (`:117`), a docblock (config `:94`), a docblock (`AccountScope.php:13`), the single consumer (`AccountScope.php:20`), and the class declaration.

```
timeout -k 5 30 grep -rnE "AccountContext::(for|set)\(" src/ → exit 1 (ZERO producers)
```
Every `AccountContext::for(` / `::set()` in the entire repository is inside **`tests/`**. So `AccountScope::apply()` contributes **zero filtering to production**, not merely "fails open" — it is a dead constraint.

The `TeleframeServiceProvider.php:117` binding **binds** the singleton and never *sets* it. `src/Laravel/Http/Middleware/` contains **zero** `AccountContext` references across all three files (verified by me directly).

## 2. THE BLAST-RADIUS NUMBER

Query call sites against a governed model, outside the model dirs: **38** (35 token-scanned + 3 dynamic `$model::forAccount(...)`). Each classified:

| Bucket | Count | Effect of a fail-closed flip |
|---|---|---|
| **A. EXPLICIT-ADMIN** | **15** | survive — they opt out via `forAccount()`/`acrossAccounts()` |
| **B. LEGITIMATE-ADMINISTRATIVE** | **19** | **BREAK** — they depend on the open scope |
| **C. LATENT-LEAK** | **3** | **neither fixed nor broken** — see below |
| **D. UNPROVEN** | **5 sites / 7 classes** | break or silently empty — undecidable from the repo |

**Honest arithmetic flag:** 15+19+3 = 37, not 38 — a **residual of 1–2 unreconciled sites** that the child excluded as "the vault guard itself". I am reporting it unreconciled rather than forcing the total.

### Bucket C is NOT a leak caused by fail-open
All three are on `TelegramAccount` / `TelegramApp` — the **tenant registry**, which carries **no `account_id` column**. `AccountScope` never governed them:
- `src/Laravel/Http/Controllers/Dashboard/RelayTicketController.php:83` — `TelegramAccount::query()->whereKey($accountId)->first()`. Authenticated by ticket possession (the ticket *is* the credential), but it returns `dc_id` for the named account and bypasses `scopedAccounts()`.
- `src/Laravel/Http/Controllers/Dashboard/TelegramLoginController.php:291` — cross-owner label-existence oracle (low severity).
- `src/Laravel/Http/Controllers/Dashboard/AppsController.php:52` — deliberate, with a written DB-UNIQUE rationale at `:49-51`.

**The mirror domain surface is not leaking**: `TgController` uses `forAccount()` at all four mirror sites (`:180, :234, :329, :349`), and `ConcernsScopesVault` is already fail-closed (`whereKey(0)` when unauthenticated).

## 3. `configDefault()`

Reads `config('teleframe.primary_account_id')` (`AccountContext.php:89`). Shipped default: `'primary_account_id' => env('TELEFRAME_PRIMARY_ACCOUNT_ID')` (`src/Laravel/config/teleframe.php:96`) = **null**. **Null is reachable in six executed forms**, all verified: config unbound, `null`, `''`, `0`, `'0'`, and absent key.

So **fail-open IS the default deployment.** Worse, the second endpoint: when the env var *is* set, `current()` silently pins **every read of every tenant to one account** — no error, and it looks like working multi-tenant code.

## 4. PROOF OF FAIL-OPEN — executed, with the control half

`tests/Schema/AccountScopeFailOpenProofTest.php` (new, mine).
`timeout -k 5 180 vendor/bin/phpunit tests/Schema/AccountScopeFailOpenProofTest.php` → **EXIT=0**, `OK (11 tests, 38 assertions)`.

- **Fail-open half:** emitted SQL is `select * from "scope_blast_anchors"` — **no `account_id` predicate at all**. `rows=3 tenants=[101,202]`. Tenant B's row is returned.
- **Control half:** `AccountContext::for(101, …)` → `where "scope_blast_anchors"."account_id" = ?`, `rows=2 tenants=[101]`.
- **Default half:** `config('teleframe.primary_account_id')=NULL`, `AccountContext::current()=NULL` — with the config key genuinely **present** (`present=YES`, `bound(config)=YES`), so null comes from the shipped default, not from absent config.

**Non-vacuity:** if the scope were fail-closed, half 1 would return 0 rows; if it did nothing at all, half 2 would fail. Only context-dependent behaviour passes both. The SQL assertion pins the mechanism, not just the count.

**Unproven / limits:** the proof uses a **synthetic table**, not a shipped model. I separately verified transfer is valid — `src/Schema/Generated/Models/` and `src/Teleframe/Mirror/Models/` carry the trait (my own counts: **265 + 218 = 483**), and `AccountScoped.php:22` is the **only `addGlobalScope` in all of `src/`** (verified). Child C separately confirmed **482/483 governed tables have `account_id`** from two agreeing sources (migrations DDL + reflected casts, 0 disagreements). Also inferred-not-proven: that migrations equal the live DB (no `information_schema` read permitted).

## 5. EXPLICIT ADMINISTRATIVE SURFACE (already exists)

`forAccount()` `AccountScoped.php:50` · `acrossAccounts()` `:60` · `scopeForAccount` `:30` · `scopeAcrossAccounts` `:40` · `AccountContext::for()` `AccountContext.php:41` · `::set()` `:56` · `AccountScope::apply()` `:18` · singleton binding `TeleframeServiceProvider.php:117` · `primary_account_id` `config/teleframe.php:96`.

**`withoutGlobalScope(AccountScope::class)` appears nowhere in `src/` outside the trait** (verified) — nobody opts out explicitly, so bucket A relies on `forAccount()`/`acrossAccounts()` alone. Note `forAccount` is **triple-overloaded** (trait tenant filter vs `RelayFactory::forAccount` vs `TeleframeClient::forAccount`), which makes grep-based audits ⅔ false-positive.

**Beyond the scope's reach entirely:** ~15 raw `DB::table`/`DB::query` bypasses (`UpdateIngestor.php`, `MessageSearchIndexer.php`, `SafeDelete.php`, `EloquentCursorStore.php`, `EloquentStoreIndex.php`, `RoutingModeCommand.php:200`, …) and **45 ungoverned models** that carry tenant rows without the trait (35 `MirrorChildModel` children — `TfUpdate*`, `TfChannelParticipant*`, `TfChannelUpdate*`, `TfUpdateDifference*`, `TfTodoList*` — plus 10 hand-written). Root cause: the `Model → TfMirrorModel → TfChildModel → MirrorChildModel` chain boots nothing, so governance is per-file.

## 6. VERDICT — **do not flip; sequence it**

**The flip cannot be done now.** Flipping fail-closed breaks the **19 legitimate-administrative sites** plus the **5 unproven** ones, and fixes **zero** mirror leaks (the C-bucket is ungoverned by this scope either way). There is no working isolation to harden — only two bad endpoints and a dead constraint.

Required order:
1. **Establish a context in production** (request middleware + queue/daemon). Nothing sets one today, so a fail-closed flip would return zero rows nearly everywhere. This is prerequisite #1.
2. **Make the trait engagement real.** There is exactly one `addGlobalScope`; the 45 ungoverned tables and ~15 raw `DB::table` paths can never be reached by a global scope and need separate handling — the flip will *never* cover them.
3. **Only then** flip to fail-closed. Note `where($col, null)` compiles to `whereNull` and still names the column, so a `where($col, null)`-shaped flip is a **hard SQL error**, not a quiet empty — the flip must use a constant predicate or throw deliberately. One model needs handling regardless: `src/Schema/Generated/Models/TfAccounts.php:21` (table `tf_accounts`, no `account_id`, **zero consumers** — verified).
4. Since `set()` is **never called anywhere in `src/`**, the `for()`/`set()` API is entirely unused in production — the seam was deliberately routed around rather than relied upon.

I edited **nothing** under `src/Schema/Eloquent/` (verified empty `git status`).

## 7. `git status --short` for my files

```
 M docs/agent-registry.md                      (my registry row)
?? tests/Schema/AccountScopeFailOpenProofTest.php   (mine)
```
Every other dirty path is a sibling lane's (`TENANT-LEAK`, `ELOC-MODELS`). Nothing committed.
