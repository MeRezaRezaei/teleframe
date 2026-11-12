READ-ONLY SECURITY AUDIT of the Telegram WebApp SPA and the webhook SINK in a PHP repo. ABSOLUTE RULES: NEVER edit/create/write/append/truncate/move/rename/stage/commit/revert/stash/checkout ANY file. NEVER run migrations, NEVER run `php artisan *`, NEVER run composer install/update, NEVER run vendor/bin/phpunit. NEVER write to any database. NEVER make network requests. NEVER read or print `.env` contents or any real credential/session string (config KEYS and env var NAMES are fine, values are not). Wrap EVERY command in `timeout -k 5 <secs> <cmd>` with secs between 10 and 40. Exit code 124 is a NAMED FAILURE you report, never retry silently. Do not touch .git except read-only git. ~25 other agent lanes are editing concurrently, so the tree is dirty and changing under you — expected.

REPO ROOT: /home/me/Documents/projects/teleframe

SLICE 1 — the embedded Telegram Web client (`/tg/{path?}`).
- Read src/Laravel/Http/Controllers/Dashboard/TgController.php IN FULL (433 lines).
- It is routed at `GET <prefix>/tg` inside the DashboardRoutes group (`web`, `auth`, `tg.readonly`) — src/Laravel/Http/Controllers/Dashboard/DashboardRoutes.php line 98.
- It renders a server-side view. Find the view it renders and the layout/stub it uses (look under src/Laravel/resources/views/ and src/Laravel/Stubs/).
- THE KEY QUESTION: TgController is a SERVER-RENDERED VIEW. Does it emit anything UNESCAPED — raw `{!! !!}`, `HtmlString`, `@php echo $x`, unescaped `{{ }}` misuse, inline JS interpolation of a value that came from the database or the request (account label, dc id, live_endpoint, session data)? Laravel's `{{ }}` auto-escapes; `{!! !!}` does not. Grep the view files for `{!!` and for any `json_encode`/`Js::from`/inline `<script>` that interpolates request- or DB-derived values.
  - Named attacker-controlled inputs to hunt: the vault account `label` (set by an authenticated user via POST <prefix>/telegram/start `label` param — src/Laravel/Http/Controllers/Dashboard/TelegramLoginController.php line 52 and line 230), and `teleframe.telegram_web.live_endpoint` (config).
  - This is a STORED XSS candidate: user A sets account label to `<script>...</script>`, then anyone rendering that account in TgController executes it. Trace: can user A's label reach TgController's HTML, and is it escaped at every step? Quote the exact template line.
- Also: does TgController expose the account `session` string, api_hash, or any credential in the HTML? Quote.

SLICE 2 — the webhook SINK (what the webhook ultimately writes).
The controller src/Laravel/Http/Controllers/TelegramWebhookController.php is registered with NO middleware at all via the `Route::telegramWebhook` macro (src/Laravel/Providers/TeleframeServiceProvider.php lines 963-965): `$router->post($uri, TelegramWebhookController::class);`. Its only check is the shared secret, then:
```php
$payload = $request->json()->all();
if (!empty($payload) && isset($payload['update_id'])) {
    TelegramUpdateReceived::dispatch($payload, $botToken);
}
```
Trace the FULL sink path from `TelegramUpdateReceived` to the database. Find the listener(s) and follow into:
- src/Laravel/Events/TelegramUpdateReceived.php
- whatever listens to it (grep the provider + src/ for `TelegramUpdateReceived`)
- then into the Ingest / Mirror layers (src/Teleframe/Ingest/, src/Teleframe/Mirror/, and the Laravel bus/stream listeners under src/Laravel/)
ANSWER WITH QUOTES:
1. REPLAY: is there ANY nonce, timestamp check, `update_id` dedup / UNIQUE constraint, sequence check, or idempotency key? Grep the migrations in src/Laravel/Migrations/ and the mirror models for a unique index on any update_id-ish column. If an attacker captures ONE valid webhook body (they have the secret, or the secret is disabled) and replays it N times: what concretely happens? Duplicate rows in which table(s)? Give the table name and the model. If the insert is an upsert keyed on something, say so and quote it.
2. FORGERY: with a valid secret, can the body write ARBITRARY rows — arbitrary chat_id, arbitrary message text, arbitrary file_reference, arbitrary sender — because the body is trusted as Telegram data with no schema validation? Trace one concrete field (e.g. message text or chat_id or a file path/reference) from `$payload` to the INSERT and quote it. Is there ANY validation of the update shape?
3. BODY SIZE: is there any max-size guard before `$request->json()->all()`? (grep for getContentLength / maxBody / a middleware). Note: the macro registers NO middleware, so confirm nothing bounds it.
4. Does anything in the sink write a filesystem path derived from the payload (e.g. a file_reference or media path)? Name it.

METHOD — REFUTE AGGRESSIVELY. Prior waves already verified the webhook secret check itself (it is `hash_equals` and fails closed with 503 when unconfigured) — do NOT re-report that. Try hard to KILL each candidate: is the input reachable? Is there a guard upstream? Is it only reachable by an already-fully-trusted party (then not a vuln — say so)? DISCARD anything you cannot make concrete with a named attacker-controlled input and an exact path from input to sink. NO generic checklist items.

DELIVERABLE (terse):
1. Numbered findings: SEVERITY, file:line, exact QUOTED code, named attacker-controlled input, exact path to sink, CONFIDENCE, explicit REFUTATION ATTEMPT.
2. "RULED OUT" — one line each for what you checked and cleared.
3. Say "no real finding" where a category is clean — do not pad.

I'll start by reading the core files for both slices.

No `{!!` in views. Now find who listens to the event.

While that runs, I'll verify Slice 1 independently.

Verified the webhook macro registration and body-size guard absence directly. Here are results.

---

## SLICE 1 — `/tg` WebApp SPA (TgController)

**NO REAL FINDING — the stored-XSS candidate is refuted end to end.**

### The one attacker-controlled string that reaches the HTML, and why it is safe

Named input: vault account `label`. Confirmed user-settable and unvalidated for content — `src/Laravel/Http/Controllers/Dashboard/TelegramLoginController.php:52`:

```php
'label' => ['nullable', 'string', 'max:255'],
```

`max:255` only; no HTML filtering. It is stored verbatim (`TelegramLoginController.php:230  $account->label = $this->uniqueLabel(...)`), read back raw as `'label' => (string) $account->label` (`AccountsController.php:57`), and rendered at `src/Laravel/resources/views/tg.blade.php:71`:

```blade
<td>{{ $account['label'] }}</td>
```

`{{ }}` — Blade's auto-escaping form. `<script>` in a label renders as literal text. **REFUTATION ATTEMPT, and it failed to produce a bug:** I grepped every Blade file for the unescaped forms and found none.

### The exact greps that cleared it

```
$ rg -n '\{!!' src/Laravel/resources/views/ src/Laravel/Stubs/
(no matches — exit 1)

$ rg -n '@php|json_encode|Js::from|@json|HtmlString|toHtml\(|\{!!' src/Laravel/resources/views/
src/Laravel/resources/views/passport.blade.php:104:  const startUrl = @json($startUrl);
src/Laravel/resources/views/passport.blade.php:105:  const callbackUrl = @json($callbackUrl);
```

`tg.blade.php` has **zero** occurrences of `{!!`, `@php`, `json_encode`, `Js::from`, or `@json`. The two `@json` hits are in `passport.blade.php` (a different controller) and `@json` is the escaping-safe form anyway.

The one inline `<script>` block in `tg.blade.php:185-215` interpolates **nothing** from the request or DB. It reads `button.dataset.switchUrl` / `button.dataset.accountId` back out of `data-` attributes, and `data-switch-url` is built by `route()` (`TgController.php:130-131`), not from user input:

```blade
<button data-switch-url="{{ $account['switch_url'] }}"
```

### The other DB-derived values rendered — all escaped

| Line | Value | Source | Form |
|---|---|---|---|
| `tg.blade.php:116` | `$activeLabel` | `RelayActiveAccount` context | `{{ }}` |
| `tg.blade.php:120` | `$liveEndpoint` | `config('teleframe.telegram_web.live_endpoint')` (`TgController.php:409`) | `{{ }}` |
| `tg.blade.php:159` | `$chat['title']` | `tf_chats.title` / `tf_users.*` — **Telegram-controlled** | `{{ }}` |
| `tg.blade.php:168` | `$chat['preview']` | `tf_messages.message` — **Telegram-controlled** | `{{ }}` |
| `tg.blade.php:48` | `$userLabel` | `$request->user()->email` | `{{ }}` |

Lines 159 and 168 are the most interesting: these carry **arbitrary text from any Telegram peer** (any stranger can message the account and put arbitrary bytes in the message preview). They are still `{{ }}`. `TgController::clip()` (`TgController.php:367`) only collapses whitespace and truncates — it does no sanitising, which is correct, because Blade does the escaping and `clip()` is a UX concern, not a security one.

**Note on `live_endpoint`:** it is rendered as visible body text at line 120, not as a URL. There is no `<a href>`, no `fetch()`, no `src=` on it. Even if it contained `javascript:`, there is nowhere for it to execute. Refuted as an XSS sink on both counts.

### Credentials exposure: none

The view receives `has_session` as a **boolean only** — `AccountsController.php:63`:

```php
'has_session' => $account->session !== null && $account->session !== '',
```

Rendered at `tg.blade.php:76`:

```blade
<td>{{ $account['has_session'] ? 'linked' : '-' }}</td>
```

No `session` string, no `api_hash`, no `auth_key` key exists in the payload array at all (`AccountsController.php:55-65` is the complete array). I grepped `tg.blade.php` for `session|api_hash|auth_key` — the only hits are the Blade comment at line 10 and the `has_session` renders at 76/86/87. **Nothing to leak.**

### Tenant scoping holds

`TgController.php:120` uses `scopedAccounts()` (`ConcernsScopesVault.php:39-44`), which filters `owner_type`/`owner_id` from `$request->user()`, and hard-fails closed at `->when($user === null, fn ($q) => $q->whereKey(0))`. Chat reads additionally go through `forAccount()` which re-applies the account scope explicitly (per the `TgController.php:167-169` comment), so a host-wide ambient `teleframe.primary_account_id` cannot widen it. Route is `web` + `auth` + `tg.readonly` (`DashboardRoutes.php:98`).

---

## SLICE 2 — Webhook sink

**The headline result: the webhook has NO database sink. The trace terminates at the event dispatch because nothing in `src/` listens to the event.**

### Finding 1 — INFO (not a vuln): forged updates reach an unvalidated, un-listened event

`src/Laravel/Http/Controllers/TelegramWebhookController.php:61-69`

```php
$payload = $request->json()->all();

if (!empty($payload) && isset($payload['update_id'])) {
```

Attacker-controlled input: the entire JSON body. The only gate is `isset($payload['update_id'])` — no schema validation, no key/type checking. With a valid secret, the body can be any JSON object.

**Why this is NOT a forgery finding: the dispatch target is inert.** Exhaustive search of every registration surface (`Event::listen`, `$events->listen`, `#[Listen]`, `ShouldHandleEvents`, `getSubscribedEvents`, `$listen` arrays, `EventServiceProvider`) in `src/` finds **zero** listeners. The complete registration set in the provider is `TeleframeServiceProvider.php:995, 1001, 1009, 1021` — bound to `UpdateStored`, `UpdateStoredCentrifugoListener`, `UpdateStoredTstoreListener`, `TelegramSessionRevoked`. None is `TelegramUpdateReceived`. There is no wildcard `'*'` listener in `src/Laravel/`.

The only `Event::listen(TelegramUpdateReceived::class, ...)` calls in the repo are in `tests/`, and all are throwaway closures with no DB writes.

**Refutation attempt that kills it:** I tried to route the body into `UpdateIngestor` (which has real INSERTs) and could not. `UpdateIngestor::ingest()` is reached from `IngestConsumer.php:469/471` via the Redis bus, and its own gate at `UpdateIngestor.php:436` is `$ctor = (string) ($payload['_'] ?? ''); if ($ctor === '') { throw ... }` — a constructor-key check the webhook path never reaches. The handler pipeline consumes `Teleframe\Handler\Update`, built from an already-persisted Model; `UpdateStored` is dispatched *after* the write commits (`UpdateIngestor.php:445`), not before. **There is no edge from the webhook controller to any INSERT.**

### Finding 2 — NO REAL FINDING: replay causes nothing

No `update_id` column exists in any table:

```
$ rg -n "update_id|updateId" src/Laravel/Migrations/ src/Schema/Generated/
(no matches)
```

Idempotency comes from composite primary keys plus upsert, which would converge rather than duplicate — but this is **moot**, because there is no insert to replay into. The event dispatch is the entire sink, and dispatching it N times reaches N host listeners that the host owns, if any.

Worth noting for completeness: `ReplayDedup.php:51` explicitly skips the event path (`if ($update->source === 'event') { return $next($update); }`), so there is no dedup on that route either. Again — no reachable DB write to duplicate.

### Finding 3 — LOW: no body-size guard

Confirmed the macro registers the route bare, `src/Laravel/Providers/TeleframeServiceProvider.php:963-964`:

```php
$router->macro('telegramWebhook', function (string $uri = 'telegram/webhook') use ($router) {
    return $router->post($uri, TelegramWebhookController::class);
```

No middleware array. Grepping the controller and provider for `getContentLength|post_max_size|max:|throttle` yields no guard. `$request->json()->all()` on line 61 parses the whole body with no bound.

**Refutation attempt:** this is bounded upstream by PHP's own `post_max_size`, and the endpoint is behind the shared secret — so the reachable attacker is one who already holds the secret. That downgrades it from DoS to a defence-in-depth note rather than a finding. Reporting it because the guard genuinely is absent at the code level.

### Finding 4 — NO REAL FINDING: no filesystem path from the payload

Nothing in the webhook path writes to disk. `file_reference` appears in `tf_documents`/`tf_photos`/`tf_store` (`2026_09_14_200020_create_tf_documents_tables.php:19`, etc.) but those are written by `MirrorFactWriter` from the MTProto ingest path, which the webhook cannot reach. `UpdateStoredTstoreListener.php:94` sets `'file_reference' => ''` as a literal, not from the payload.

### Advisory (not a vuln in this package): listener failures are silent, webhook still returns 200

`src/Laravel/Events/Concerns/ConcernsDispatchEvent.php:42-53`:

```php
try {
    Event::dispatch($event);
} catch (Throwable $failure) {
    self::reportListenerFailure($event::class, $failure);
}
```

A host listener that throws mid-write is logged and swallowed; the controller still returns `{'ok': true}`. Relevant only to hosts that register their own listener (a documented extension point in `docs/bot-client.md`).

---

## RULED OUT

- **Stored XSS via vault account `label`** — user-controlled, but rendered `{{ }}` at `tg.blade.php:71`; zero `{!!` in any Blade file.
- **XSS via `live_endpoint` config** — rendered as plain text at line 120, never in `href`/`src`/`fetch()`.
- **XSS via Telegram-controlled mirror data** (`tf_messages.message`, chat/user titles) — most attacker-reachable strings on the page; all `{{ }}` at lines 159/168.
- **Inline JS interpolation of DB/request values** — `tg.blade.php:185-215` interpolates nothing; it reads back only `route()`-generated `data-switch-url`.
- **Credential/session/api_hash/auth_key exposure in `/tg` HTML** — `has_session` is a boolean (`AccountsController.php:63`); the payload array has no such key.
- **Cross-tenant read on `/tg`** — `scopedAccounts()` fails closed via `whereKey(0)`; chat reads re-scope through `forAccount()`.
- **Webhook → DB forgery path** — zero listeners on `TelegramUpdateReceived`; no edge from the controller to any INSERT.
- **Webhook replay → duplicate rows** — no `update_id` column exists in any table, and there is no reachable insert to duplicate.
- **Filesystem path written from webhook payload** — no sink reachable; `file_reference` writes come from the MTProto path only.
