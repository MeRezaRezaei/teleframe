READ-ONLY security re-derivation lane. Repo: /home/me/Documents/projects/teleframe. You are at LEVEL L3 (nested narrow operations agent). You OWES: re-derive ONE claim — that there is an UNSCOPED `/ops` ENDPOINT leaking cross-tenant ERROR DETAIL. You MUST NOT: edit/create/stage/commit/revert/stash/checkout any file, run migrations, run `php artisan teleframe:*`, write to any DB, read `.env` contents, print any real credential, make any real outbound HTTP request, or re-plan/widen scope into other files' concerns. If a command could hang, bound it: `timeout -k 5 <secs> <cmd>` with 10-40s. Exit code 124 is a named failure you must report. On ANY error (429, timeout, network), retry the SAME command ~10s later; never exit early, never declare blocked.

TASK — find the `/ops` endpoint(s) in the dashboard/http layer:
1. Locate the route definition(s) for `/ops` / ops snapshot / ops read model. Likely in `src/Laravel/Http/Controllers/Dashboard/DashboardRoutes.php` or a dedicated routes file, plus `src/Laravel/Http/Controllers/Dashboard/OpsController.php` and `src/Teleframe/Supervisor/OpsReadModel.php` + `OpsSnapshot.php`.
2. Quote the EXACT route definition line(s) with file:line, INCLUDING the full middleware stack (auth? tenant scoping? role gates?).
3. Read the controller action and the read model. Quote the lines showing which query/filters it DOES apply and, critically, which tenant/account scoping filter it OMITS.
4. Determine: can a caller authenticated as user of tenant A read error/exception detail belonging to tenant B? Is it fully anonymous (no auth) or merely cross-tenant (authenticated but unscoped)? These are DIFFERENT severities — be precise.
5. Also check whether any global middleware (e.g. in `src/Laravel/PassportServiceProvider.php`, `src/Laravel/TeleframeServiceProvider.php`, or a `bootstrap`/`routes` file) applies auth globally, which would change the "anonymous" question.

RULES OF EVIDENCE: every claim needs `file:line` and a QUOTED line of code. If you cannot prove the claim, say EXACTLY "COULD NOT RE-DERIVE" and explain what you looked at. Do NOT restate a summary as fact. If the claim is overstated or wrong, say so explicitly and explain why — that is a valued result.

RETURN (concise): a findings list. For each: severity (Critical/High/Medium/Low/Not-a-Finding), file:line, quoted code (short), trigger (what an attacker must do), confidence (High/Medium/Low), and whether auth is required. Then one line: does the "unscoped /ops leaks cross-tenant error detail" claim SURVIVE re-derivation, and precisely what an attacker must do.

I'll start by locating the relevant files.

Found the key files. Reading them now.

Route is inside the authenticated group. Now reading the read model, snapshot, and the config defaults.

Now checking the shipped config default for middleware, the `tg.readonly` middleware, and what actually lands in the DL `error` field.

Now the critical part: what actually goes into the `error` field, and whether any dashboard controller does per-user scoping at all.

The `AccountsController` uses a tenant-scoping trait while `OpsController` does not. Reading the trait to prove scoping exists, and checking for global auth middleware.

Verifying whether the Redis seam is actually bound (this determines whether the leak is live or dormant), and confirming there's no second `/ops` route.

Evidence collection complete. Here are my findings.

## Findings

**1. `/ops` route definition and middleware stack — auth IS present by default**
`src/Laravel/Http/Controllers/Dashboard/DashboardRoutes.php:103`
```php
$router->get('ops', [OpsController::class, 'show'])->name('teleframe.ops.index');
```
It sits inside the group opened at `DashboardRoutes.php:58-68`:
```php
'middleware' => array_values(array_unique([
    ...($middleware ?? Arr::wrap($cfg['middleware'] ?? ['web', 'auth'])),
    'tg.readonly',
])),
```
and the shipped config default is `src/Laravel/config/teleframe.php:193`:
```php
'middleware' => ['web', 'auth'],
```
**Auth required: YES** (host's `auth` guard). Severity: n/a (this is evidence, not a finding). Confidence: **High**.

**2. NO global auth middleware — the group stack is the ONLY gate**
`src/Laravel/Providers/TeleframeServiceProvider.php:951,960` register aliases only (`tg.readonly`, `tg.auth`); no `pushMiddlewareToGroup` / global middleware group. The only anonymous group in the file is the passport login pair (`DashboardRoutes.php:178-186`, `['web']` + throttle), and `/ops` is **not** in it. So `/ops` protection rests entirely on `DashboardRoutes.php:65-68`. Auth required: YES. Confidence: **High**.

**3. OpsController applies NO tenant scoping — this is the real finding**
`src/Laravel/Http/Controllers/Dashboard/OpsController.php:29-32`
```php
public function show(): JsonResponse
{
    return new JsonResponse($this->readModel()->snapshot()->toArray());
}
```
`show()` takes **no `Request`** — it has no access to `$request->user()`, so it *cannot* filter by owner. Contrast the sibling controllers, which all carry the tenant trait (`src/Laravel/Http/Controllers/Dashboard/AccountsController.php:16,20`):
```php
use ConcernsScopesVault;
...
$accounts = $this->scopedAccounts($request)
```
`grep -rln ConcernsScopesVault src/` returns **9** controllers; `OpsController.php` is **not** among them. The scoping primitive exists and is deliberately fail-closed (`Concerns/ConcernsScopesVault.php:32`: `->when($user === null, fn (Builder $q): Builder => $q->whereKey(0))`).
**Severity: Medium.** Auth required: YES. Confidence: **High**.

**4. The read model queries Redis globally, with no account filter**
`src/Teleframe/Supervisor/OpsReadModel.php:197-207`
```php
$raw = $redis->xrevrange(StreamSchema::DL, '+', '-', $this->limit);
...
$rows[] = [
    'id' => (string) $id,
    'reason' => (string) ($fields['reason'] ?? ''),
    'error' => (string) ($fields['error'] ?? ''),
    'account_id' => (int) ($fields['account_id'] ?? 0),
```
Whole-stream `XREVRANGE` over `StreamSchema::DL`, sliced to 50 — no `account_id` predicate exists anywhere in the class. `failingIngest()` (`OpsReadModel.php:151-165`) likewise `HGETALL`s the entire strike hash. **This omission is structural, not an oversight**: the source is Redis, not the DB, so the `ConcernsScopesVault` Eloquent trait could not filter it anyway. Severity: Medium. Confidence: **High**.

**5. The `error` field carries a raw exception message — cross-tenant detail**
`src/Teleframe/Bus/IngestConsumer.php:498`
```php
$this->deadLetter($fields, 'ingest-failed', $e->getMessage());
```
which reaches `OpsSnapshot.php:66` → `'dead_letters' => $this->deadLetters`. So tenant B's exception messages and `account_id`s are readable by any authenticated dashboard user. Confidence: **High**.

**6. Bounded — no stack trace, no message content, no credentials in the projection**
`OpsReadModel.php:201-207` projects only `id/reason/error/account_id/ts`; the DL entry's raw `update` payload (written via `IngestConsumer.php:577` `$fields + $tag`, where `$fields` carries the full Telegram update) is **never** returned by the ops read model. This is information disclosure of operational error strings, not message-content exposure. Severity: **Low** on its own; it is the *same* finding as #3/#4, not an additional one. Confidence: **High**.

**7. Conditional — a host can strip auth**
`DashboardRoutes.php:47` `register(?string $prefix, ?array $middleware)` lets a host call `Teleframe::routes(middleware: [...])` with no `auth`. That would make `/ops` anonymous, but it is a host misconfiguration, not the shipped default. Severity: **Low** (informational). Confidence: **Medium** — I did not find any call site in this repo passing a custom middleware array.

**8. Live only when the package's supervisor provider is registered with Redis**
`src/Laravel/SupervisorServiceProvider.php:76` binds the seam; it resolves to `null` without Redis, degrading to `{"bus": false}` (`OpsReadModel.php:56-62`). So the leak requires the provider installed **and** a working Redis connection. Confidence: **High**.

### Verdict

The claim **SURVIVES, with one correction: it is NOT anonymous.** An attacker must already hold a valid session for the host's `auth` guard (any user — the package ships **no** role or authorization gate, and `/ops` ignores `owner_type`/`owner_id` entirely while its nine sibling controllers honour them) and then `GET /<prefix>/ops` (default `/teleframe/ops`), on a host with the supervisor provider + Redis bound. The response discloses, for **every** account in the installation, the last 50 dead-lettered `account_id`s and their raw exception messages. The "unscoped" half is proven and structural; any framing that calls this an unauthenticated leak is **overstated and would be wrong**.
