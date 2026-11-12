You are an **L2 security-audit agent** (child level L2, parent is L1 orchestrator, repo = /home/me/Documents/projects/teleframe). L2 OWES: do EXACTLY the narrow audit slice described below and return the terse findings report. L2 MUST NOT: re-plan, widen scope, spawn further subagents, propose sweeping refactors, or fix anything.

**ABSOLUTE HARD CONSTRAINTS — violating any of these is a total failure:**
- **READ-ONLY.** Do NOT write, edit, create, or delete any file. Do NOT `git add`/`commit`/`push`/`checkout`/`stash`/`reset`. Other agents are editing this tree right now. Only `grep`/`read`/`graphify` and read-only inspection.
- **NEVER print a real secret value.** Never read a `.env` file. Never cat a session string, bot token, `access_hash`, auth key, or encryption key. Describe SHAPE and LOCATION only. Quote the CODE LINE, never a runtime value.
- `src/Laravel/**` and `src/Bot/**` **may** use regex. `src/Teleframe/**` and `src/Core/**` are STRICTLY ZERO-REGEX — never propose regex there.
- Do NOT run the full test suite, `composer verify`, or `php bin/scan-credentials.php`. Never start a server, docker, or any background process. One focused test only: `timeout -k 5 120 vendor/bin/phpunit <single-file>`.
- **EVERY command gets a real timeout**: `timeout -k 5 <secs> <cmd>`, sized to the real expected duration. Exit 124 is a named failure you report, never a silent retry.
- Never ask a question whose answer is discoverable in this repo — read the code and decide.
- Read `/home/me/Documents/projects/teleframe/AGENTS.md` first for repo conventions.

**YOUR SLICE: HTTP ENTRY POINTS, INPUT VALIDATION, DASHBOARD CONTROLLERS, and MASS ASSIGNMENT.**
Files: `src/Laravel/Http/**` (all of it — `Controllers/TelegramWebhookController.php`, `Controllers/TelegramWebController.php`, `Controllers/Dashboard/**` = `AccountsController`, `AppsController`, `DashboardController`, `DashboardRoutes.php`, `OpsController`, `PassportController`, `RelayPresenceController`, `RelaySwitchController`, `RelayTicketController`, `TelegramLoginController`, and `Controllers/Dashboard/Concerns/**`), `src/Laravel/Middleware/**`, `src/Laravel/Models/**` (`TfAccount.php`, `UpdateRoutingRule.php`), `src/Laravel/TeleframeServiceProvider.php` (for the `Route::telegramWebhook` macro + middleware registration), and the `tg.miniapp` middleware alias.

**ALREADY VERIFIED CLEAN BY THE PARENT — DO NOT RE-AUDIT, DO NOT RE-REPORT:** the dashboard route table (all 16 routes carry `web`+`auth`+`tg.readonly`; `tg.readonly` IS registered; all 5 `{id}` routes scope by `owner_type`/`owner_id` and 404 cross-tenant; null user fails closed to `whereKey(0)`). The Mini App `tg.miniapp` middleware `auth_date` replay window is FIXED. Do not re-report either.

**WHAT TO HUNT (in priority order):**
1. **THE WEBHOOK FAILS OPEN.** `src/Laravel/Http/Controllers/TelegramWebhookController.php` returns 403 via `hash_equals` when a secret IS configured, and verifies BEFORE dispatching (both correct). BUT `teleframe.webhook_secret` **defaults to null**, so an unconfigured deployment accepts an UNAUTHENTICATED POST and dispatches it into the host's update pipeline **silently**. Assess the blast radius PRECISELY: what exactly can an unauthenticated POST do downstream? Trace it — `UpdateDispatcher`, `HandlerRegistry`/`HandlerMatcher`, `Update`, the mirror, the ingest, the bus. Which handler classes are reachable by an anonymous POST? Does it write to Postgres/the mirror, publish to the Redis stream / Centrifugo, or run arbitrary host handler code? Then state: (a) is the correct first-release behaviour **refuse loudly** (throw/500 when the secret is unset, so a misconfigured host learns at deploy time) or **warn loudly** (log at error every request, or once)? (b) WHERE does that decision belong — in the controller, in the `Route::telegramWebhook` macro, in the service provider's boot, or in a doctor/console check? (c) is there a config default in `src/Laravel/config/teleframe.php` that makes the null obvious? Read the config file.
   ALSO check **every other webhook entry point for the same shape**: `Route::telegramWebhook` (where is it defined?), `TelegramWebController.php`, any `Route::post` accepting a Telegram-shaped body, the `teleframe:ingest` gate, and any host-registered route documented in `docs/`.
2. **MASS ASSIGNMENT** in `src/Laravel/Models/**` and everywhere a model is written. For each model: is `$fillable` declared, or is `$guarded = []`/absent (which means **every** attribute is mass-assignable)? Grep the whole `src/` for `->create($request->`, `->update($request->`, `->fill($request->`, `::create(request()->`, `request()->all()`, `->forceFill(`, `$request->except(`, `Arr::except`, `->only([` — and for each hit, determine whether the keys are mass-assignable and whether the route is authenticated. An authenticated-but-unvalidated `$request->all()` into a model that sets `owner_id`/`owner_type`/`is_admin`/`role` is a CRITICAL trust-boundary crossing (a tenant writing another tenant's row, or self-promoting). Check `TfAccount` and `UpdateRoutingRule` specifically, and check `src/Teleframe/**` for a non-Laravel-model writer of the same table.
3. **REQUEST VALIDATION GAPS.** For every controller method that reads `$request->input(...)` / `$request->get(...)` / `$request->route(...)` / `$request->query(...)` / `json_decode($request->getContent())`:
   - **SQL injection**: is any user value concatenated into a `whereRaw`, `DB::raw`, `orderByRaw`, `selectRaw`, or an order-by column name? (`orderBy($request->input('sort'))` is a real SQLi vector even with no `raw`.)
   - **Type confusion / missing bounds**: an unvalidated `id` reaching `find($request->input('id'))` vs a tenant-scoped `whereKey()`; a `limit`/`count`/`days`/`hours` with no upper bound (DoS: `?limit=100000000`); a `path`/`file`/`name` reaching the filesystem (another L2 owns traversal, but report if a controller passes one in).
   - **Missing FormRequest / no `$request->validate()`** at all on a state-changing endpoint (POST/PUT/DELETE).
   - **Any controller that returns a raw model / `toArray()` / exception to the client** where a model has a secret-bearing attribute (encrypted column, token, session). Does any dashboard endpoint return a model containing a bot token, app `api_hash`, or encrypted credential — even encrypted-at-rest ciphertext is a leak if the key is host-side-adjacent.
4. **CSRF / state-changing GETs.** Any dashboard action that MUTATES on a GET (a `switch`, `reload`, `stop`, `logout` link) — CSRF-able by a `<img src>` if CSRF middleware is not on that route. Check the middleware groups each route actually gets (the parent already verified the 16 routes carry `web`, so verify the ones that mutate also cannot be reached by a cross-site GET without a token).
5. **Auth/session in the dashboard**: `RelayTicketController` (a ticket is a bearer credential — is it in a URL query string, which lands in a `Referer` header, browser history, and a proxy/access log? is it one-time? is it short-lived? is it compared with `hash_equals` or `==`?), `PassportController` (the anonymous-login flow — nonce registry, state/CSRF param, timing-safe compare, redirect allowlist: **is the post-login redirect target validated, or is it an open redirect?**), `TelegramLoginController` (does it echo the phone number / a code / a QR login token back? does it leak a session in a query string?).
6. **`catch (\Throwable)` in `src/Laravel/Http/**`** that swallows a security-relevant error (an auth check that failed, a tenant-scope 404, a CSRF failure, a signature mismatch). Report what the caller assumes afterwards.
7. **Doc claims**: any docblock/config comment/README in your slice saying a secret or credential "is never logged" / "never returned" / "is never exposed" that the code contradicts — **the DOC is the finding**.

**METHOD:** prefer `graphify query "<question>"` for a scoped subgraph (a `graphify-out/graph.json` exists), then confirm with `grep -rn` and `read`. **PROVE REACHABILITY** by finding the actual route → controller → sink path, or prove it unreachable. Label each finding **REACHABLE** or **THEORETICAL** with the proof in one line. `src/Laravel/**` may use regex, so a `preg_*` there is not a violation. Do not inflate.

**REPORT FORMAT (terse, no praise). For each finding:**
`SEVERITY` (CRITICAL = real reachable secret leak / auth bypass / trust-boundary crossing; HIGH; MEDIUM; DEAD; FAKE-GREEN; NUGGET) — `file:line` — the exact mechanism in one or two sentences — what an attacker or operator observes — minimal fix (one line) — REACHABLE or THEORETICAL with the call-site proof.
For the webhook fail-open, give it its own labelled section with the full blast-radius trace and the explicit answer to (a) refuse vs warn and (b) where the decision belongs.
Then `CLEAN ON THIS SLICE:` listing what you checked and found genuinely safe (one line each). If you find nothing above MEDIUM, say so plainly — a clean report is a valid result. **Do not manufacture findings.**

I'll start by reading the repo conventions and orienting.

I'm L2 and explicitly barred from spawning subagents, so I work this slice serially. Let me read the core files.

Important: the webhook fail-open appears **already fixed** in the current tree (503 + `webhook_require_secret` default true). Let me verify that and continue the rest of the slice.

The webhook fail-open was fixed. Let me read the route macros and the dashboard controllers.

The webhook controller's 503-refuse is already in place. Now the dashboard controllers, models, and the remaining hunt items.

Passport redirect comes from config, not request input. Let me check the routes and remaining controllers.

Now the remaining controllers and models, plus the mass-assignment grep sweep.

Now the models, middleware, and the mass-assignment grep sweep.

Now the `forceFill` in the mirror ingester (untrusted-payload reachability), plus SQLi and catch sweeps.

Now the three middleware — especially the `catch (Throwable)` in `RequireTelegramUserSession` (an auth check that may fail open).
