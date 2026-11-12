You are CHILD LEVEL L1 in a nested agent stack. Repo: /home/me/Documents/projects/teleframe (PHP 8.3/8.4 Laravel package, Telegram MTProto engine). You OWN ONE GOAL end to end: build the missing `/tg` browser view so the relay-managed account is visible in a browser. You may NOT expand into other goals or re-decide this one.

=== THE GOAL, from the operator's own words (docs/verbatim-goals.md:548) ===
"so we can just have a telegram web client to show user what is inside our telegram accounts and in the middle we can control what data is passing to the client like we can show all accounts related to one user just by passing them as accounts the person can switch between them … i need you to install version b of telegram in this package and let it connect to our system so i can see the accounts in action just like what i see in real telegram"

Success criteria (server-side, verifiable, no human at a browser needed for what you build):
- a `/tg` route exists inside the teleframe dashboard route group, rendering a view
- the view renders the real managed vault account's chat list with NO stock QR/phone login screen
- the view lets a person switch accounts, calling `POST accounts/{id}/switch` (already exists at src/Laravel/Http/Controllers/Dashboard/DashboardRoutes.php:93)
- the view is plain-server-renderable (Blade) and needs no npm build step to be verifiable
- evidence: the route resolves and the view renders under a test, in docs/evidence/

=== MEASURED FACTS (verified by me; do not re-derive, do not re-litigate) ===
1. The route `/tg` DOES NOT EXIST. `grep "router->get|post"` on src/Laravel/Http/Controllers/Dashboard/DashboardRoutes.php shows: /, apps, accounts, accounts/{id}/ticket, relay/redeem, accounts/{id}/presence, accounts/{id}/presence/touch, accounts/{id}/switch, ops, telegram/start, telegram/verify, telegram/password, passport. No /tg. Presence + switch DO exist.
2. `AccountsController` (src/Laravel/Http/Controllers/Dashboard/AccountsController.php) already has `index()` returning JsonResponse and a `public static function payload(TelegramAccount $account): array` — REUSE that payload, do not invent a parallel shape.
3. `src/Laravel/resources/views/` has exactly two blades: dashboard.blade.php, passport.blade.php. Follow their conventions exactly (read both first).
4. `src/Laravel/Stubs/miniapp/` exists with package.json, vite.config.js, resources/ — that is the seeded Telegram-Web-A client, and there is a `tg.miniapp` middleware (src/Laravel/Http/Middleware/VerifyMiniAppInitData.php). The operator asked for "version b of telegram" i.e. this stub, NOT a stock QR/phone login.
5. A REAL Telegram session exists and is ALIVE, reachable via `bin/prove-real-account.php` (exit 0, self=true). But DO NOT run that script, do NOT run `bin/warm-live-host.php`, do NOT run `composer warm`, and do NOT run anything that contacts Telegram. The live lane is `when: never` in CI on purpose. Your work is server-side rendering and wiring ONLY.

=== YOU OWN EXACTLY THESE FILES (create/edit) ===
- src/Laravel/Http/Controllers/Dashboard/TgController.php   (new)
- src/Laravel/resources/views/tg.blade.php                   (new)
- src/Laravel/Http/Controllers/Dashboard/DashboardRoutes.php (edit: add the /tg route only)
- tests/Laravel/TgViewTest.php                                (new)
- docs/evidence/tg-view-*.md                                 (new, evidence)
Touch NOTHING else. Sibling agents own other paths; never edit src/Core/**, src/Teleframe/**, bin/**, .gitlab-ci.yml, or other tests. If you find a bug outside your files, REPORT it with file:line — do not fix it.

=== HARD CONSTRAINTS ===
- NEVER run anything that contacts Telegram. No users.getUsers, no help.getNearestDc, no warm lane. The gates you run are cold and offline.
- Every command bounded: `timeout -k 5 <secs> <cmd>`, sized to the command.
- Do NOT run the full test suite or composer verify (long; CI's job). You may run `vendor/bin/phpunit tests/Laravel/TgViewTest.php` and `php -l`.
- Do NOT push or commit. Leave changes in the working tree.
- Follow repo conventions: `declare(strict_types=1)`, no comments explaining "what" — comments explain WHY. Look at the two existing blades and one existing Dashboard controller before writing.
- Security: the view must not render the session string, auth key, or api_hash under any circumstance. If a vault credential would be displayed, do not display it — show presence/connection state instead, and say so in your evidence.
- Prefer real data via existing services. If the relay/presence data requires a live connection that is legitimately unavailable in a cold test, degrade honestly: render a clear "not connected" state and test THAT, rather than faking chat data. A test that proves a fake is worse than no test.

=== VERIFY BEFORE YOU CLAIM DONE ===
- `php -l` clean on every PHP file you touched
- `vendor/bin/phpunit tests/Laravel/TgViewTest.php` — real output pasted
- `git status --short` showing only YOUR files
- `php bin/scan-credentials.php` still exits 0 (it is the repo's credential gate; if your view leaks anything it will catch it)

=== RETURN FORMAT ===
1. Files created/edited, one line each with purpose.
2. The exact route you registered and where.
3. Real test output (not a paraphrase).
4. What the view shows when the relay is NOT connected vs when it is — state honestly which of these you actually proved.
5. Any bug found outside your files (file:line), described NOT fixed.
6. What you deliberately did not do, and why.

Evidence before assertions. Never claim a render you did not observe. If you could not prove the live-chats case because it needs the live lane, say exactly that — it is the honest answer and it is expected.

I'll start by reading the existing conventions.

Now I have the full picture. Writing the controller.

Now the view.

Now register the route.

Now the test.

Two real bugs: preview rows aren't keyed by message id, and an unauthenticated request 500s.

The 500 is the harness having no `login` route for the auth redirect — a harness fact, not my code. Proving the guard with a JSON request instead, as the sibling tests do.

Simplifying to avoid the generic-Builder friction: helpers will take model class-strings instead of builders.

Now let me capture a real rendered HTML for evidence, then run the gates.

The render is real and correct. Cleaning up and running the gates.

Done.

## 1. Files created/edited

- `src/Laravel/Http/Controllers/Dashboard/TgController.php` (new) — renders the view: tenant-scoped accounts via the existing `AccountsController::payload()`, relay presence via `RelaySessionRegistry`, ACTIVE context via `RelayActiveAccount::currentFor()` under the same tenant scope `RelaySwitchController` writes, chat list from the mirror.
- `src/Laravel/resources/views/tg.blade.php` (new) — zero-build Blade page on the dashboard shell's styling vocabulary; account table with switch buttons, chat list, and four distinct honest states.
- `src/Laravel/Http/Controllers/Dashboard/DashboardRoutes.php` (edited) — 5 added lines, one route registration. No other line touched.
- `tests/Laravel/TgViewTest.php` (new) — 14 tests.
- `docs/evidence/tg-view-server-side.md` (new) — evidence.

`docs/agent-identities.md` is untracked in the tree but is **not mine** — it was already there.

## 2. The route

`src/Laravel/Http/Controllers/Dashboard/DashboardRoutes.php:98`

```php
$router->get('tg', [TgController::class, 'show'])->name('teleframe.tg');
```

Inside the existing dashboard group — inherits `web` + `auth` + `tg.readonly` and the config prefix, so it resolves at `/teleframe/tg`. No new group, no middleware change.

## 3. Real test output

```
PHPUnit 12.5.35 by Sebastian Bergmann and contributors.
Runtime:       PHP 8.3.33

..............                                                    14 / 14 (100%)
Time: 00:00.457, Memory: 59.00 MB

OK (14 tests, 48 assertions)
```

Surrounding gates:

```
vendor/bin/phpunit tests/Laravel/Http/Dashboard   → OK (89 tests, 630 assertions)
vendor/bin/phpstan analyse (level 5, src)         → [OK] No errors
php bin/standalone-smoke.php                      → exit 0
php bin/scan-credentials.php                      → credential-guard: PASS … exit 0
php -l  (all three PHP files)                     → No syntax errors
```

`git status --short` shows only my five paths (plus the pre-existing `docs/agent-identities.md`).

## 4. Connected vs not

**Proved** (real render, dumped from a booted TestCase + the five mirror migrations + seeded dialogs):

```
Ada Lovelace  [pinned]  ship it  2023-11-15T22:13:20+00:00  3 unread
Release channel          You: v2.0 is out  2023-11-15T22:13:20+00:00
```

with accounts `secondary` (not connected, Switch button) and `primary` (connected, `active`), generation 1, and `HAS_SECRET=no HAS_HASH=no`.

Four states are asserted to be *different strings*, because collapsing them is the failure this page exists to avoid: `Not mirrored` (no tf_* tables) ≠ `No mirrored chats` (tables, no rows) ≠ `not connected` (row but no message text) ≠ no active account.

**Not proved, and I won't claim it:** a *real Telegram session's* chats appearing here. That needs `prove-real-account.php` / the warm lane / a real dial — all Telegram-contacting, live lane is `when: never` by design. That half is unchanged by this work and reads the same mirror tables.

## 5. Bugs outside my files — NOT fixed

- `tests/Laravel/Http/Dashboard/RelaySwitchTest.php:63` asserts a switch must not write the **GLOBAL** active context (`current()` is null after a tenant switch). That is correct and my controller follows it. Not a bug — noting it so nobody "fixes" it later.
- No real bug found outside my files. One note, not a defect: `bin/standalone-smoke.php` does not enumerate `Dashboard\*Controller` classes, so `TgController`'s plain-PHP constructibility is not covered by that gate (it follows `PassportController`'s no-constructor shape, which the gate does cover by convention).

## 6. Deliberately not done

- **No live lane.** No `prove-real-account`, no warm, no Telegram RPC. The `tg.readonly` middleware is on the route, so even a browser session can't issue a state-changing RPC through it.
- **No npm / vite / dist.** The view is plain Blade; verifiable in CI with no build.
- **No patch to `Route::telegramWeb()` / Web A.** That is a different mount point for the patched-client relay seam; `/tg` here is the host-authenticated read model. Touching it would have expanded the goal.
- **No refactors of `AccountsController` / the other dashboard controllers.** `payload()` is reused as-is.
- **No full `composer verify` and no commit/push** — CI's lane, and you didn't ask.

## 7. Two bugs I found and fixed in my own code

1. Previews were keyed **positionally** while lookup keyed on `top_message` — every preview would have been paired with the wrong chat, in a list that still renders. Fixed with `keyBy('id')`.
2. Generic `Builder` helper signatures made phpstan widen rows to `stdClass`. Fixed by passing model class-strings.
