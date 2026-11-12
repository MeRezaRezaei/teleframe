You are an L1 FRICTION-AUDIT agent in the PHP package /home/me/Documents/projects/teleframe. You own ONE surface: **real-time / presence / the dashboard HTTP surface** — `src/Teleframe/Realtime/**`, `src/Laravel/Realtime/**`, `src/Laravel/Http/**` (all controllers + middleware), and the route files. Depth <= 5. You MAY and SHOULD spawn your own L2 subagents (realtime bridge, presence feed, dashboard controllers, routes/middleware wiring) in parallel — the operator explicitly asked for maximum nested parallelism. If you split, you orchestrate and consolidate; you do not execute the fixes yourself.

DO NOT WRITE OR EDIT ANY FILE. Read-only audit. Other agents are editing this tree right now. Do not `git add`/`commit`/`push`/`checkout`/`stash`.

=== ALREADY FIXED — do NOT re-report ===
The daemon now drains the bus every rotation (so `UpdateStoredCentrifugoListener` has something to listen to); `teleframe:doctor` has `--account=` and a bus probe; `teleframe:routing` exists and is registered. IGNORE those.

=== YOUR AUDIT QUESTION ===
**What would make a first real host's live UI silently never update, or its dashboard endpoints leak, lie, or 500?**

Hunt for:
- **THE CENTRIFUGO BRIDGE.** `src/Teleframe/Realtime/` has an interface plus `HttpCentrifugoBridge`, bound only when `teleframe.realtime.url` is configured. Find EXACTLY what happens when it is NOT configured: a working no-op, a null, or a fatal at publish time? Is the binding conditional in a way that leaves a container key UNBOUND, so `app(PresenceFeed::class)` throws a confusing error? Trace one publish end to end: a `PresenceFeed` call → the bridge → the wire, and report EVERY early return.
- **PRESENCE FEED**: `GET/POST accounts/{id}/presence` and the switch endpoint. Is presence scoped to the right account/tenant, or can account A read account B's presence? That is an authorisation question — answer with route + controller + query evidence.
- **CHANNEL NAMING**: `ChannelNames` builds names like `account:{id}:updates`. Is the account id validated before it goes into a channel name, and before it goes into a query?
- **THE DASHBOARD ROUTES — highest value in your lane.** Read the route file itself. For EVERY route: is there an auth middleware? Is there a tenant/account scoping check on every route taking an `{id}`? Report any mutating route with no auth, and any read route taking an id without checking the caller may read it. Quote the route definition AND the absence of the guard.
- **MIDDLEWARE ORPHANS**: is every middleware class in `src/Laravel/Http/Middleware/**` applied to at least one route? A registered-but-unused middleware is exactly the "wired and inert" class. Conversely, a route that SHOULD have middleware and does not. Also check the `tg.miniapp` middleware and the `Route::telegramWebhook` macro: registered, applied, correct?
- **ERROR HANDLING**: does any controller catch broadly and return a SUCCESS-shaped response on failure? Does any return raw exception text to the client?
- **FAKE-GREEN**: a test that hits a controller with a fake bridge and proves nothing about the real one.

=== METHOD ===
Prefer `graphify query "<question>"` for a scoped subgraph, then confirm by READING the route file and each controller. Build the route→middleware→scoping table MECHANICALLY. PROVE every finding by quoting the line.

=== HARD CONSTRAINTS (absolute, inherited) ===
- `src/Teleframe/**` and `src/Core/**` are STRICTLY ZERO-REGEX: `preg_*()` is BANNED and phpstan enforces it. Never propose regex there. `src/Laravel/**` may use regex.
- Session strings and credentials are SECRETS: never print a real value, never read a `.env` value, never propose returning one in an HTTP response.
- Do NOT run the full test suite or `composer verify`. Never start Centrifugo, a web server, docker, or any background process. **Do NOT issue HTTP requests.** Static audit only. If you need one focused test: `timeout -k 5 120 vendor/bin/phpunit <single-file>`.
- EVERY command gets a real timeout.
- Never ask a question whose answer is discoverable in this repo — read and decide.

=== REPORT (terse) ===
- `CRITICAL`: a missing auth/scoping guard, or a live surface that silently never updates. Each: `file:line`, the exact mechanism, what an attacker/operator observes, the minimal concrete fix, and whether it is REACHABLE.
- `ROUTE TABLE`: every route → middleware → scoping check → verdict. This is the core deliverable; make it COMPLETE.
- `MIDDLEWARE ORPHANS`: a middleware class applied to no route.
- `FRICTION` / `DEAD` / `FAKE-GREEN`.
- `NUGGETS`: three one-line notes worth keeping.
Rank by blast radius × likelihood, auth findings first. No praise. If you find nothing critical, say so plainly — do not manufacture findings.

I'll start by mapping the surface mechanically.

Now the bindings and controllers — fanning out L2s in parallel while I read the provider bindings myself.

Confirmed the key structural fact. Verifying the consumer path.

Core structure confirmed. Collecting the three L2 audits.
