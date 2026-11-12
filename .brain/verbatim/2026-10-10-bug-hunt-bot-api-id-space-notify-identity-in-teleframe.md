You are an L3 read-only bug-hunting subagent. Repo: /home/me/Documents/projects/teleframe (branch main, DIRTY, ~25 other lanes editing concurrently).

ABSOLUTE RULES (violating any is a FAILURE):
- NEVER edit, create, stage, commit, revert, stash, or checkout ANY file. Read-only.
- NEVER run migrations. NEVER run `php artisan teleframe:*`. NEVER write to any database.
- NEVER read `.env` contents.
- Bot tokens and session strings are CREDENTIALS: never print a real one. Redact any credential-looking literal in your report.
- Bound EVERY command with a timeout: `timeout -k 5 <secs> <cmd>` — use 10-40s for reads. Exit code 124 is a NAMED FAILURE to report, never a silent retry.
- Work in /home/me/Documents/projects/teleframe.

YOUR SLUG (two areas):

AREA A — Bot API id-space translation (HIGH VALUE, this is the classic silent-mismatch bug class)
Files: src/Bot/Services/BotClient.php, src/Bot/Services/BotAccountScope.php, src/Bot/Methods/Generated/Bots.php, src/Teleframe/BotMap/BotMap.php, BotEntry.php, BotTransport.php, TokenVault.php, Http/BotMapController.php.

Background you must know: Telegram Bot API and MTProto use DIFFERENT id spaces. Per https://core.telegram.org/api/bots/ids — a bot has an MTProto "dialog id" (peer id) that is a signed 32/64-bit value encoded with an offset: dialog ids for users are <user_id>, for chats <chat_id> - 1000000000000, for channels -(1000000000000 + channel_id). The Bot API's chat_id values are the ORIGINAL user_id/chat_id/-100...channel forms. So a Bot API chat_id and an MTProto peer id are NOT directly comparable: one must be transformed.

Hunt for:
1. A PLACE WHERE A BOT API CHAT ID IS COMPARED, JOINED, OR MATCHED DIRECTLY AGAINST AN MTPROTO PEER ID / SESSION id / account id WITHOUT THE TRANSFORM. This is a silent cross-tenant mismatch: it happens to work for small user ids and silently matches the WRONG entity for large ids or channels. Look in BotMap.php, BotAccountScope.php, BotEntry.php especially — any `===`, `==`, array key lookup, `in_array`, or DB `where` that pairs a Bot API chat id with a peer/session-derived id.
2. THE TRANSFORM ITSELF, if it exists — verify it is correct and applied everywhere it must be (both directions: peer→chat, chat→peer). Check the offset magnitude (1000000000000) and the sign for channels, and whether it is applied to both users and chats.
3. A SIGNED-64-BIT BOT/USER ID THAT OVERFLOWS: PHP `int` is 64-bit signed so most ids fit, BUT check for any id passed through JSON to a JS client (JSON numbers lose precision > 2^53 = 9007199254740992). Look for ids serialized as bare JSON numbers, especially in an HTTP response, a webhook payload, a controller response, or a broadcast/SSE/websocket payload. Also check for `intval`/`(int)`/`float` casts on ids, and for ids compared as strings vs ints inconsistently (`==` loose comparison on large numeric strings is a real PHP footgun: `"12345678901234567" == 12345678901234567` can be true/false unexpectedly — verify strict comparison is used).

AREA B — src/Teleframe/Identity/ + src/Teleframe/Notify/
Identity files: Channels/TelegramMessage.php, Channels/TelegramChannel.php, TlUserBinding.php, TgUser.php, IdentityConfig.php, Bindings.php, HasTelegram.php, HasUserTelegram.php, Guards/TgSessionGuard.php, Guards/TgWebAppGuard.php.
Notify files: SendReceipt.php, NotificationLogger.php, NoShowWatchdog.php, NotificationSender.php, NotificationJob.php, AmqpNotificationQueue.php, SyncNotificationQueue.php, NotificationQueueContract.php, NotifyService.php, BotApiTransport.php, UserScopeTransport.php, Psr3NotifyBridge.php, LazyUserScope.php, DialogPeerResolver.php, NotifyException.php, PendingNotify.php.

Hunt for:
- In Identity: an authorization/guard check that can be bypassed (absent/empty/falsy credential ⇒ allowed through); a `TG_ID`/telegram id accepted from a client request and trusted without verification (that would be an auth bypass); a binding lookup that could match the wrong tenant's user.
- In Notify — THE HEADLINE BUG: a queue push that calls the broker and then CATCHES/keeps the throw as a "backstop", losing the notification. Read AmqpNotificationQueue.php, SyncNotificationQueue.php, NotificationSender.php, NotificationJob.php, PendingNotify.php carefully. Verify: when the broker push FAILS, is the notification actually retried or durably stored, or is it swallowed/lost? If the code calls the broker and catches the throw and keeps it "as a fallback", confirm nothing is dropped when BOTH paths fail — a notification lost on a transient broker error is a real defect.
- In Notify: a failed notification with NO retry and NO dead-letter path; an `AmqpNotificationQueue` that silently falls back to a sync/log path so a broker outage loses notifications invisibly.
- In Notify: any credential leak — a bot token in a log line, exception message, or transport URL query string.

METHOD — this is the part that matters:
- For every candidate, build a CONCRETE failure scenario (exact id values, exact request, exact broker failure).
- Then TRY TO REFUTE it by reading further: is the transform applied at the boundary? Is the comparison guarded by a type/format check? Is the queue push wrapped so the throw is not lost? Is the path reachable?
- Report as CONFIRMED only if you could not refute it; otherwise report as SUSPECTED with confidence and the exact refutation attempt.
- NEVER invent a defect. If a transform DOES exist and is correct, that is a RULES OUT entry, not a finding. Being wrong about "there is no transform" would be an invented defect — so actually READ the code and quote what you found.

BOUNDARIES: other agents cover src/Laravel/Console/, src/Laravel/Providers+Http+Stage, and src/Teleframe/Vault/. Cross-boundary sightings go in one line under "CROSS-BOUNDARY NOTES".

RETURN FORMAT — a numbered findings list. Each finding:
- SEVERITY (critical/high/medium/low) and CONFIDENCE (confirmed/suspected)
- `file:line`
- ONE-SENTENCE defect
- CONCRETE TRIGGER (exact values/ids/request)
- REFUTATION ATTEMPT
- A short REAL QUOTE of the offending code (redact credentials)

Then "RULES OUT" listing what you checked and found CORRECT — be SPECIFIC, e.g. "BotMap.php:120-134 DOES apply the peer→chat transform via X; verified correct for user, chat and channel offsets."

Be rigorous and honest. Fewer, real findings beat many speculative ones.

I'll start by exploring the repository structure and reading the files in my two assigned areas.

Now the Identity area.

Let me verify the credential-leak path in the HTTP client chain.

Let me empirically verify the token-in-exception-message path.

Let me empirically test the DialogPeerResolver id-index for a cross-type collision.

I have enough verified evidence. Let me do a final confirmation of the offline-drop path's reachability.

## FINDINGS

---

### 1. Bot token leaked verbatim in the `BotMapController` HTTP error body
**SEVERITY: high · CONFIDENCE: confirmed (executed)**

`src/Teleframe/BotMap/Http/BotMapController.php:81-83`

A transport failure's exception message — which embeds the full request URL, and the URL *is* where the token lives — is returned raw to the caller in a `502` JSON body. No redaction is applied.

**CONCRETE TRIGGER**
Host registers the documented route (`BotMapController::macro($router)` + `Route::telegramBotApi()`, per `docs/botmap.md:151-158`). Any correct HMAC-signed `POST /telegram/bot-map/support/sendMessage` while Telegram is unreachable (DNS failure, egress firewall, proxy down, VPN flap) returns:

```
HTTP502
{"error":"cURL error 7: Failed to connect to api.telegram.org port 443 ... for https://api.telegram.org/bot123456789:AAHdqTcvCH1vGWJxfSeofSAs0K5PALDsaw/sendMessage"}
```

The token is complete and usable.

**REFUTATION ATTEMPT** — I tried three refutations:
1. *"Guzzle redacts it."* Read `vendor/guzzlehttp/psr7/src/Utils.php:594-613` — `redactUriForMessage()` only strips **userinfo**, **query** and **fragment**. The token is in the **path**, which is preserved verbatim. Confirmed by direct execution.
2. *"Maybe the exception is wrapped before it reaches here."* `BotClient::call()` (`src/Bot/Services/BotClient.php:67`) does not catch; the raw `Illuminate\Http\Client\ConnectionException` propagates. Confirmed by executing `BotClient` with a dead proxy — `CLASS: Illuminate\Http\Client\ConnectionException`, token present.
3. *"Maybe `ExceptionRedactor` covers it."* `src/Laravel/Notify/ExceptionRedactor.php` does strip it — **but that class is never invoked on this path.** `BotMapController` is the only Bot-token HTTP surface and does not use it. This is the tell: the package ships a redactor built for exactly this and does not apply it here.

Note `BotClient` itself only raises its own `TelegramException` for a *JSON* error body (line 94-98) — that path is safe. The leak is exclusively the transport-exception path, which is precisely the path an outage takes.

**QUOTE**
```php
} catch (Throwable $e) {
    return new JsonResponse(['error' => $e->getMessage()], 502);
}
```

---

### 2. `DialogPeerResolver` indexes `users` and `chats` into one id map — a numeric collision silently resolves to the wrong entity
**SEVERITY: high · CONFIDENCE: confirmed (executed)**

`src/Teleframe/Notify/DialogPeerResolver.php:171-201`

`index()` writes both collections into a **single flat `$ids` map keyed by the bare integer id**. Telegram's `users` and `chats` id spaces are independent, so the same integer can exist in both. The `chats` loop runs **second** and overwrites the `users` row unconditionally — no collision guard, no type discriminator in the key.

**CONCRETE TRIGGER**
Account dialog list contains user `id=500` (access_hash `111…`) **and** channel `id=500` (access_hash `222…`). A topic row targets chat `500` (a plain positive int — the shape `teleframe.notify.default_chat` / `Topic::define()` documents). Executed result:

```
LOOKUP 500 -> {"_":"inputPeerChannel","channel_id":500,"access_hash":"2222222222222222222"}
EXPECTED   -> inputPeerUser 500, access_hash 1111111111111111111
```

The alert intended for the user is delivered **into the channel**. No exception, no log — a silent cross-entity misdelivery, the exact failure class the module's docblock claims to prevent.

**REFUTATION ATTEMPT** — the docblock at lines 34-38 explicitly claims *"the peer it becomes is decided by the collection the row came from, not by the sign of the number."* That is true **per row** but false **for the map**: the collection decision is made when the `InputPeer` is built, then thrown away by keying on the id alone. I re-read `peerOf()` (lines 224-252) to check whether the constructor survived into the key — it does not; only `['id' => (int) $id, 'peer' => …]` is stored, and `__invoke` (line 125) reads `$index['ids'][$id]` with no type. Could not refute.

The same overwrite affects `$usernames` (lines 183, 199) — a user and a channel sharing a `@name` resolves to whichever was indexed last.

---

### 3. A Bot API `-100…` chat id can never resolve through `DialogPeerResolver` — every supergroup/channel notify on the MTProto transport fails
**SEVERITY: medium · CONFIDENCE: confirmed (executed)**

`src/Teleframe/Notify/DialogPeerResolver.php:125` + `src/Laravel/config/notify.php:22`

`index()` keys on the **Telegram-native** id (positive). `__invoke()` looks up the id **as given**. The shipped config documents `default_chat` as *"forum supergroup id"* — which operators write Bot-API-style (`-100…`), and which is also the only spelling the Bot API accepts.

**CONCRETE TRIGGER**
`TELEFRAME_NOTIFY_CHAT=-1001234567890` (channel `1234567890` present in the account's dialogs), transport `user_scope`:
```
chat=-1001234567890 -> THREW: cannot resolve the MTProto peer for chat -1001234567890
                       — no such id is among the account's dialogs
chat=1234567890     -> {"_":"inputPeerChannel","channel_id":1234567890,...}
```
Every `app.*` notification throws on a supergroup — the one deployment shape the config file describes.

**REFUTATION ATTEMPT** — I looked for a compensating transform. `grep -rn '1000000000000' src/` returns **one** hit: `src/Laravel/Console/BackfillCommand.php:450`, a *local closure* scoped to that command, not shared. No transform is applied on the notify path. The docblock (lines 36-38) argues that hardcoding `-100` "would be a second guess at a fact the reply already states" — a defensible design stance, but it means the two id spaces are never reconciled anywhere in the notify module, and the failure is total rather than partial. I also confirmed the *positive* spelling resolves correctly, so the fix is a dual-key index, not a rewrite.

---

### 4. Offline-transport sends are logged and silently dropped — no retry, no dead-letter
**SEVERITY: medium · CONFIDENCE: confirmed (executed)**

`src/Teleframe/Notify/NotifyService.php:298-307`

On the `_offline` marker the handler logs at `error` and **`return`s normally**. A returning handler means the queue driver considers the job **handled**. Under both async drivers the envelope is acked/deleted and the notification is gone — the exact "no retry and no dead-letter" path.

**CONCRETE TRIGGER**
`TELEFRAME_LIVE` unset (`live_mode` defaults to `false`, `src/Laravel/config/teleframe.php:87`) + `transport=user_scope` + an async queue driver. Every `messages.sendMessage` returns the offline marker. Executed against `AmqpNotificationQueue::consume()` with a non-throwing handler:

```
handled=1  acked=1  republished=0  deadlettered=0
```

The job is consumed, never retried, never parked. With the package's default `NullLogger` the `error` line is invisible too, so **nothing at all** records the loss.

**REFUTATION ATTEMPT** — I checked the driver contract first: `AmqpNotificationQueue::consume()` (lines 139-150) republishes/DLs only inside `catch (Throwable $e)`. No throw, no branch. Same for `LaravelQueueNotificationQueue::consume()` (lines 120-127) and `QueuedNotifyJob::handle()`. The comment at lines 284-297 says *"keep the artefact, and say loudly that nothing was sent"* — the keeping and the saying are correct; the **returning instead of throwing** is what defeats the queue. The honest fix is `throw` after logging. Note the module's own stated invariant (`NotificationJob.php:20-21`) is *"the queue's retry/dead-letter owns recovery"* — this path bypasses it.

---

### 5. Bot token reaches PSR-3 logs through the notify failure path
**SEVERITY: medium · CONFIDENCE: confirmed (read + executed)**

`src/Teleframe/Notify/NotifyService.php:259-267`, `src/Teleframe/Notify/NotificationSender.php:217-226`, `src/Teleframe/Notify/NotificationJob.php:124-130`

All three log `'error' => $e->getMessage()` (and/or `'exception' => $e`) for a failed send. For the Bot API transport, a Telegram outage produces the same `ConnectionException` whose message carries the full token URL — verified above.

**CONCRETE TRIGGER**
`transport=bot` (the **default**, `NotifyServiceProvider.php:496`) + Telegram unreachable + any PSR-3 sink (Monolog). One `notify send failed` line writes `.../bot<token>/sendMessage` to disk. With the Bot API transport this is the *default* configuration, so it is not an exotic path.

**REFUTATION ATTEMPT** — I checked whether `NotificationSender` redacts: it does not (line 217-226 logs the raw throwable). `BotApiTransport::describe()` is explicitly *"log-safe label — no token, ever"* (line 41-45), showing the intent — but the **exception**, not the label, carries the token. `ExceptionRedactor` would catch it and is **not** wired into any of these three call sites. Downgraded from high to medium only because it requires a logger sink to be bound and an outage to coincide.

---

## RULES OUT (checked and found correct — specifics)

**Bot API id-space transform (Area A):**
- **`BotMap.php` contains NO id comparison at all.** Read in full (251 lines). It is a `name → entry` registry; the only `===`/`??` comparisons are on `$this->bots[$name]` (a *string bot name*), `isset($this->bots[$name])` (line 71/140), and `$client instanceof BotClient` (line 202). **No chat_id, no peer id, no account id, no DB `where` anywhere in the class.** The classic silent-mismatch shape does not exist here.
- **`BotEntry.php` (131 lines) — no id handling.** Pure passthrough to `BotClient::call()`; keys are the bot *name*. Clean.
- **`BotTransport.php` (41 lines) — no id handling.** One-line delegate to `BotMap::for()`. Clean.
- **`TokenVault.php` (89 lines) — no id handling.** Keys on `tfbintoken:{key}` (a vault key string). The 16-byte salt + `\x00` delimiter framing is verified correct: `retrieve()` rejects blobs `strlen <= 16` and wrong delimiter byte before decrypting. Clean.
- **`BotAccountScope.php` (45 lines) — no id handling.** It extends `UserAccountScope` and only adds `login()`; it passes `bot_auth_token` for auth and nothing id-shaped. Clean.
- **`Bots.php` (980 lines, generated) — no transform needed.** Builders only accumulate a `chat_id` param verbatim (`int|string $chatId()` at lines 105, 249, 407, 565, 667, 751). Correct: this is the Bot API's *own* id space, so passing it through untouched is right.
- **`BotClient.php` (739 lines) — correct strictness.** `sendMessage()` etc. declare `int|string $chatId` and place it in `$params['chat_id']` with no cast, no `intval`, no `==`. There is **no** cross-space comparison in this file at all; it is a Bot-API-only client. The one thing I flagged separately is finding #1 (exception message), not an id bug.

**Transform existence, verified:** `BackfillCommand.php:443-455` **is** a real, correctly-implemented peer→chat direction. I executed the closure against exact values:
```
-1001234567890  => 1234567890   ✓ channel offset stripped
-1000000000001  => 1            ✓ magnitude guard (< -1000000000)
-1001234        => -1001234     ✓ small negative returned UNCHANGED (honest refusal, not mangled)
-999999999999 => 999999999    ✓ basic-group form falls through unchanged
123456789        => 123456789    ✓ user form untouched
```
It is a **local closure inside `handle()`** (not a shared helper), which is why finding #3 exists on the notify path. Correct as written; not reused.

**JSON / 2^53 precision:** I tested PHP's `json_encode` round-trip for `user_id 7771234567`, Bot API channel `-1001234567890`, `access_hash PHP_INT_MAX`, and `2^53` itself — **all round-trip exactly** (PHP int is 64-bit and `json_encode` emits bare ints, which are exact in JSON). Real Telegram ids are ~10 digits, orders of magnitude below 2^53. I grepped for `JSON_BIGINT`/`9007199254740991` (no hits) as evidence nobody considered it — but **it is not needed**. No `intval`/`(int)`/`float` cast is applied to a Telegram id on any HTTP-response path in my files; `AccountsController::payload()` casts `user_id`/`dc_id`/`app_id` to `int` (safe, well under 2^53). **Ruled out.**

**Loose `==` on large numeric strings:** grepped `== $tgId|tgId ==|== $accountId|account_id ==` across `src/`. Every hit in my areas is strict (`!==`) or an identity guard: `PremiumProbe.php:137` `(int) $user['id'] !== $userId`; `RelaySessionRegistry.php:190` `$id !== $accountId`; `Bindings.php:61` `$tgId === null`. Eloquent's `where()` compiles to parameterized SQL (server-side numeric compare), not PHP `==`. **Ruled out.**

**Notify queue — the "swallowed broker push" headline (Area B):** I read all four files specifically hunting this. **It is not present.**
- `AmqpNotificationQueue::enqueue()` (108-115) — bare `$this->adapter()->publish(...)`, **no try/catch**. A broker outage propagates out to the caller. Nothing swallowed.
- `SyncNotificationQueue::enqueue()` (25-32) — no try/catch either.
- `PendingNotify::send()/queue()` (77-89) — no try/catch; the docblock's claim *"nothing silently drops"* holds.
- `NotifyService::enqueue()` (367-397) — validates topic + chat **before** `$this->queue->enqueue($job)`, and the throw is driver-independent.
- Retry/DL accounting is genuinely present and correct: `redeliverOrDeadLetter()` (173-192) republishes at `attempts+1` under the cap and calls `publishDead()` at `RETRY_CAP`, **before** the `finally` ack (149) — so a crashed worker loses nothing. The dead-letter queue is also correctly **bound** to the exchange (`NotifyServiceProvider.php:790-794`) — an unbound DL would silently drop every dead-lettered body, and it is bound.
- `AmqpNotificationQueue` has **no silent sync/log fallback**; the `auto`→`sync` inline fallback lives in the *provider* (`NotifyServiceProvider::fallback()`, 923-951) and **warns once at `warning` level with the reason and the fix** (939-945), is configurable to a hard `throw`, and its reason string is surfaced in the resolved-driver report. Not silent.
- `NoShowWatchdog::emit()` (236-272) logs **and rethrows** — no swallow.
- `LazyUserScope::resolve()` (126-177) — every failure path logs at `error` and throws `NotifyException`. No silent no-op.
- `UserScopeTransport::peer()` (367-392) refuses loudly on a missing resolver **and** validates the resolver's answer carries a `_` constructor key. No guessed peer.
- `DialogPeerResolver::unresolved()` (311-320) throws rather than fabricating an `access_hash` — the intended posture, and the reason finding #3 is "throws" rather than "misdelivers".
- `MtProtoDocumentUploader::read()` (114-156) refuses loudly on missing/dir/unreadable/empty; `sendPart()` logs and rethrows.

**Identity guards (Area B):**
- **`TgWebAppGuard` does not fail open.** I traced every early return (lines 106, 111, 118, 122, 127, 139) — all `return null` (guest), never a bypass. The `tg_id` is **not** client-supplied: it comes from `$validated['id']` where `$validated` is the output of `VerifyMiniAppInitData::validateInitData()` after an HMAC-SHA256 `hash_equals` (`VerifyMiniAppInitData.php:87`). An attacker cannot forge it. The `account_id` request param (line 131) only *scopes the tenant*; it cannot change which tg_id is authenticated, and `TlUserBinding::bindingFor()` still requires an exact `(tl_user_id, account_id)` row match.
- **Freshness is enforced twice and is fail-closed.** `validateInitData()` calls `isFreshEnough()` (line 108) *after* `hash_equals`; `isFreshEnough()` returns **false** on absent/unparseable `auth_date` (line 136-139 — explicitly fail-closed) and rejects `auth_date` in the future beyond 60s skew (line 147). The guard's `isFreshEnough()` (156-164) reads the same static. The docblock's claim that the middleware and guard "agree word for word" is accurate — I read both.
- **No empty/falsy credential passes.** `TgWebAppGuard.php:111` and `TgSessionGuard.php:101/119-137` all return `null` (guest) on a missing/empty/non-numeric identity; `sessionIdentity()` requires `is_int` or `ctype_digit`.
- **No wrong-tenant binding match.** `TlUserBinding::bindingFor()` (174-186) is the single tenancy point and always constrains on **both** `tl_user_id` **and** `account_id` — there is no bare global scan. `resolveAccountId()` falls back to `min(account_id)` deterministically. `HasTelegram::routeNotificationForTelegram()` and `TelegramChannel::bindingFor()` both scope by `user_type`+`user_id`+`account_id`.
- **`passport_fields`/`passport_verified_at` are absent from `$fillable`** (TlUserBinding.php:58-64) and provenance flows only through `recordPassportProvenance()`, which filters to three known type names and stores **names, never values**. No mass-assignable provenance hole.
- `TgUser`/`HasTelegram`/`HasUserTelegram` are plain binding helpers with no guard logic. Clean.

**Misc:** `IdentityConfig::configOrEnv()` treats `false` and `''` as unset (line 82) — correct, avoids a `false`-as-token path. `BotMapController`'s HMAC is `hash_equals` over `bot\nmethod\nbody` (line 70-71) with route params bound into the MAC, and a missing secret returns **500**, never an unauthenticated pass. Its one defect is the error body (finding #1), not the auth.

---

## CROSS-BOUNDARY NOTES

- `src/Laravel/Console/BackfillCommand.php:443-455` holds the **only** correct peer↔chat transform in the codebase, as a local closure inside `handle()`. Findings #2 and #3 are the direct consequence of there being no shared version — extracting it would fix both. (Other agents' lane; noted, not edited.)
- `src/Laravel/Http/Middleware/VerifyMiniAppInitData.php:27-31` reads `TELEGRAM_BOT_TOKEN` via the `env()` helper directly, bypassing config-cache — a deployment footgun, not a credential leak. Outside my lane.
- `src/Laravel/Realtime/UpdateStoredCentrifugoListener.php:25` treats `chat_id`, `peer_id` and `to_id` as interchangeable id sources for a browser channel name (`CHAT_ATTRIBUTES`). Given finding #2's confirmed existence of colliding ids across collections, this is worth a look — but it is a *channel-name* namespace, not a send path, and I did not chase it.
