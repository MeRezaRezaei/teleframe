You are an L2 security-audit subagent (depth 2 of 5) in the PHP package /home/me/Documents/projects/teleframe. You MAY spawn your own L3 subagents for independent controller groups; you may not widen scope.

HARD CONSTRAINTS (absolute):
- READ-ONLY. Do NOT write, edit, or create any file. Do NOT git add/commit/push/checkout/stash. Other agents are editing this tree right now.
- NEVER print a real secret value. Never read a `.env` value. Quote the CODE LINE, never a value.
- Do NOT run the full suite, `composer verify`, or `php bin/scan-credentials.php`. Never start a server/docker/background process. One focused test max: `timeout -k 5 120 vendor/bin/phpunit <single-file>`.
- EVERY command gets a real timeout: `timeout -k 5 <secs> <cmd>`, sized to that command's real expected duration. Exit 124 is a named failure you report, never a silent retry loop.
- `src/Laravel/**` MAY use regex (so you may propose a validator regex there). `src/Teleframe/**` and `src/Core/**` are strictly zero-regex — never propose one there.
- Never ask a discoverable question — read and decide. Prefer `graphify query "<question>"` then confirm with grep/read.

YOUR SLICE: HTTP BOUNDARY — INPUT VALIDATION AND AUTHORIZATION in the dashboard surface.
Read IN FULL: src/Laravel/Http/Controllers/Dashboard/DashboardRoutes.php (the route table) and every controller beside it — AccountsController, AppsController, DashboardController, OpsController, PassportController, RelayPresenceController, RelaySwitchController, RelayTicketController, TelegramLoginController, and Concerns/**. Also read the provider/route-registration code that mounts these routes (grep DashboardRoutes, Route::telegramWebhook, tg.miniapp in src/Laravel/).

The question is SECURITY, not documentation:
1. ROUTE TABLE x MIDDLEWARE, CROSS-REFERENCED. For EVERY route in DashboardRoutes.php, determine: HTTP verb, path, and which middleware group is ACTUALLY applied (not merely registered in a provider). Produce the cross-reference. Then name, for each MUTATING route (POST/PUT/PATCH/DELETE) that has NO authentication/authorization middleware applied: file:line, route, and what an unauthenticated caller can do. That is the headline finding of your slice if one exists.
2. Is a middleware defined and REGISTERED but never APPLIED to a group that needs it? Prove it by reading the group definition, not by assuming.
3. IDOR / MISSING SCOPING. For every route taking an {id} (account id, app id, rule id), find the query: does it filter by the authenticated tenant/owner, or does it fetch by primary key alone and act on it? Name any route where an authenticated user could act on another tenant's row. Quote the query line.
4. INPUT VALIDATION. For each controller action: is request input validated (a FormRequest, or $request->validate())? List every action that reads $request->input()/all()/query()/get() and uses it WITHOUT validation. Which of those reach a storage write, a file path, a dialled URL, an eval/include, or a raw query?
5. MASS ASSIGNMENT at the boundary: any `Model::create($request->all())`, `->fill($request->all())`, `->update($request->all())`, or `forceFill` from request input? Read src/Laravel/Models/TfAccount.php and UpdateRoutingRule.php and check whether $fillable/$guarded actually covers the field.
6. Mass assignment via a route-model-bound model + an array from the request.
7. INJECTION: any raw SQL (DB::raw, whereRaw, orderByRaw, selectRaw) with request input interpolated? Any unparameterised Redis command? Quote the line.
8. Are error responses leaking internals — a stack trace, an exception message containing a path or secret, a raw PDO message returned to the client? Check the exception handler config and any try/catch that returns $e->getMessage() to a response.
9. Is there a CSRF concern (a state-changing route reachable without a token, e.g. a webhook or a GET that mutates)?
10. Rate limiting / brute force on the auth-adjacent routes: telegram:login, PassportController, RelayTicketController.

REPORT FORMAT (terse, no praise, no manufactured findings):
CRITICAL (auth bypass / trust-boundary crossing: file:line, exact mechanism, what an attacker observes, minimal fix, REACHABLE or THEORETICAL) / HIGH (before an internet-facing deploy) / MEDIUM / DEAD / FAKE-GREEN / NUGGETS (three one-liners). Rank by blast radius x likelihood. If the surface is properly guarded, say so plainly. Include the route x middleware cross-reference table as a compact list.

I'll start by reading the route table and enumerating the surface.

Reading the route table and the smaller controllers in full first.

Route group defaults to `web, auth, tg.readonly`. Now reading the remaining controllers plus the config that sets the default.
