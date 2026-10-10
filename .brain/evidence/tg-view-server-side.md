# The `/tg` browser view — server-side rendering and wiring

Date: 2026-09-30
Owner: L1 agent, goal "telegram web client / show what is inside our telegram accounts, with account switching in the middle" (`docs/verbatim-goals.md:548`).

Scope of this document: **server-side only**. Nothing here contacts Telegram.

## What was added

| File | Purpose |
| --- | --- |
| `src/Laravel/Http/Controllers/Dashboard/TgController.php` | Renders the view: tenant-scoped accounts, relay presence, ACTIVE context, mirrored chat list. |
| `src/Laravel/resources/views/tg.blade.php` | Zero-build Blade page: account table + switch buttons + chat list + the honest empty states. |
| `src/Laravel/Http/Controllers/Dashboard/DashboardRoutes.php` | ONE added line registering the route (see below). |
| `tests/Laravel/TgViewTest.php` | 14 tests over the route, the render, the switch and the credential posture. |

### The route

`src/Laravel/Http/Controllers/Dashboard/DashboardRoutes.php:98`, inside the existing
dashboard group (so it inherits `web` + `auth` + `tg.readonly`, and the config
prefix — `teleframe` by default, so `/teleframe/tg`):

```php
$router->get('tg', [TgController::class, 'show'])->name('teleframe.tg');
```

No new group, no new middleware, no middleware change. `Route::telegramWeb()`
(Web A, the patched-client relay seam) is untouched and still owns a different
mount point.

## Where the data comes from

| Rendered thing | Source | Live? |
| --- | --- | --- |
| account rows | `AccountsController::payload()` — the SAME projection `GET accounts` serves | no (DB) |
| `linked` | the vault's `has_session` BOOLEAN | no (DB) |
| `connected` / `not connected` | `RelaySessionRegistry::status()` | no (PSR-16 cache) |
| which account is `active` | `RelayActiveAccount::currentFor(<tenant scope>)` | no (PSR-16 cache) |
| `switch generation` | `RelayActiveAccount::currentGenerationFor()` | no (PSR-16 cache) |
| chat list | `tf_dialogs` + `tf_users`/`tf_chats`/`tf_channels` + `tf_messages` (the mirror) | no (DB) |

`AccountsController::payload()` is reused rather than re-shaped, so the view and
the JSON API cannot disagree. The ACTIVE context is read under the same
`owner_type:owner_id` scope `RelaySwitchController` writes, which is what makes
the page agree with the relay (W-09).

**No live RPC anywhere.** `RelayActiveAccount::currentFor()` and
`RelaySessionRegistry::status()` are cache reads. The injected resolver's
`clientFactory` throws in the test and was never called (`$clientCalls === 0`,
asserted).

## Switch

The button posts to the already-existing endpoint:
`POST accounts/{id}/switch` → `RelaySwitchController::store`
(`src/Laravel/Http/Controllers/Dashboard/DashboardRoutes.php:93`). The test
reads the switch URL off the rendered page, POSTs exactly that URL, and asserts
the account became ACTIVE and that the page then marks it `active`.

## No stock login screen

The view renders no phone/code/2FA/QR form at all. Asserted by
`test_tg_renders_no_login_form`, which checks the HTML contains none of
`telegram/start`, `Verification code`, `Cloud password`, `tg://qr`. The
accounts on this page were already linked through the dashboard's login flow; a
second credential path would be a way to re-obtain a session the host owns.

## Credentials

`HAS_SECRET=no`, `HAS_HASH=no` on the real render (below), and
`test_tg_never_renders_a_credential` asserts the same on every test run. Nothing
in the view data is derived from `$account->session`; the projection carries
`has_session` as a boolean and presence as a liveness boolean.

## The real render

Produced by booting the dashboard TestCase (testbench + sqlite), running the
five mirror migrations, inserting dialogs/messages/peer names for one account,
switching it ACTIVE and starting a relay session. Body, whitespace stripped:

```html
<h2>Accounts</h2>
… <td>secondary</td> … <td>linked</td>
      <span class="badge off">not connected</span>
      <button data-switch-url="http://localhost/teleframe/accounts/2/switch" …>Switch</button>
… <td>primary</td>   … <td>linked</td>
      <span class="badge on">connected</span>
      <span class="badge on">active</span>

<h2>Active account</h2>
<strong>primary</strong> (account 1)
<span class="badge on">connected</span>
<span class="muted">switch generation 1</span>

<h2>Chats</h2>
Ada Lovelace   [pinned]    ship it        2023-11-15T22:13:20+00:00   3 unread
Release channel            You: v2.0 is out  2023-11-15T22:13:20+00:00
```

Both accounts belong to the same owner, both are switchable, only the switched
one is marked active, and the chat list is the mirror's own rows.

## What is proved, and what is not

**Proved here (cold, offline, CI-runnable):**

- the route resolves inside the dashboard group and carries the group middleware;
- the view renders for an authenticated owner (401 without a session);
- the view renders the ACTIVE account's mirrored chats — real peer titles from
  all three shapes the mirror holds (first+last name, inline channel title,
  username-only), real preview text, real timestamps, real unread counts;
- another account's identical peer/message ids do NOT leak into this account's
  list (a missing account filter would show `other-account-only`);
- the switch button POSTs the existing endpoint and the account becomes ACTIVE;
- presence tracks `RelaySessionRegistry` in both directions;
- the not-connected state renders, and a dialog with no mirrored message renders
  as "no message text" rather than a blank row;
- a missing mirror renders "Not mirrored", an empty mirror renders "No mirrored
  chats" — asserted to be DIFFERENT strings, because collapsing them would make
  a cold install look like a populated account with no chats;
- no credential appears in the HTML; no login form appears in the HTML.

**NOT proved — needs the live lane, deliberately not run:**

- a real Telegram session's chat list appearing on this page. That requires
  `bin/prove-real-account.php` / the warm lane / a real relay dial, all of which
  contact Telegram. The live lane is `when: never` in CI on purpose. Everything
  here is the cold half; the warm half is unchanged by this work and reads the
  same mirror tables.

## Gates run

```
php -l  src/Laravel/Http/Controllers/Dashboard/TgController.php   → No syntax errors
php -l  src/Laravel/Http/Controllers/Dashboard/DashboardRoutes.php → No syntax errors
php -l  tests/Laravel/TgViewTest.php                              → No syntax errors
vendor/bin/phpunit tests/Laravel/TgViewTest.php                   → OK (14 tests, 48 assertions)
vendor/bin/phpunit tests/Laravel/Http/Dashboard                  → OK (89 tests, 630 assertions)
vendor/bin/phpstan analyse (level 5, src)                        → [OK] No errors
php bin/standalone-smoke.php                                      → exit 0
php bin/scan-credentials.php                                      → exit 0
```

Full `composer verify` was not run here (it is the CI lane's job).

## Two bugs this work found and fixed in its own code

Both were caught before commit, both in `TgController`:

1. **Previews were keyed positionally.** `map()` over the message rows produced
   a list, and the lookup keyed on the dialog's `top_message`, so every preview
   would have been paired with the WRONG chat — a list that still renders.
   Fixed with `keyBy('id')`; the comment in the code says why.
2. **The generic `Builder` helper signatures** made phpstan widen the row type to
   `stdClass`. Resolved by passing model class-strings instead of builders,
   which also removes the need for an inline `@var` override.
