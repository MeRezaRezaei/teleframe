READ-ONLY AUDIT. Repo: /home/me/Documents/projects/teleframe (PHP). Do NOT edit, create, or delete ANY file. Do NOT run git add/commit/checkout/stash. Do NOT run the full test suite or `composer verify`. Every command MUST have a real timeout (e.g. `timeout -k 5 30 <cmd>`). Never read .env, never open a socket, never contact Telegram, never start a server or background process.

CONTEXT — the defect class I am hunting. In `src/Bot/Services/BotClient.php` there used to be a branch that returned `['ok' => true, 'result' => ['_' => 'bot_result', ...]]` (a FABRICATED success) whenever the HTTP response body was empty. Laravel's HTTP client does not throw on 5xx, so a 502 / empty proxy hop / truncated TLS read arrived with an empty body and were reported as a DELIVERED message. It is now fixed (the branch is gated on `$response->successful()`).

YOUR TASK: determine whether the **MTProto send path** has the same class of defect — i.e. any path that returns a plausible "sent"/"ok" result WITHOUT evidence the message was actually sent. Specifically hunt for:
- any branch returning a fabricated/empty/synthetic success shape when a call actually FAILED;
- any empty/catch-all/default branch that manufactures a reply (e.g. `return []`, `return ['ok'=>true]`, `return null` coerced to a success) after a failure;
- any `catch` block that converts a failure into a success-shaped return instead of rethrowing;
- any place a transport swallows an exception and returns normally.

FILES TO AUDIT (read them fully, and follow their call graph one or two hops):
- `src/Teleframe/Notify/UserScopeTransport.php` — especially `dial()` (around line 454-469) which does `return is_array($result) ? $result : [];` inside a try, and `call()` (~line 216-242).
- `src/Teleframe/Notify/LazyUserScope.php`
- `src/Teleframe/Notify/BotApiTransport.php`
- `src/Teleframe/Notify/RateLimitPolicy.php` (does it catch and swallow? does it ever report success for a failed attempt?)
- `src/Teleframe/Notify/NotificationSender.php` (`sendWithReceipt`, `dispatch`, and how `SendReceipt` is built)
- `src/Teleframe/Notify/MtProtoDocumentUploader.php`
- `src/Teleframe/Notify/SendReceipt.php`
- `src/Teleframe/Notify/NotifyService.php` and the queue side (`SyncNotificationQueue.php`, `AmqpNotificationQueue.php`) — does anything ACK a send whose reply was empty/failed?

Then trace what `UserAccountScope::call()` and `Core\MTProto\Client::call()` actually return, and whether they can return a non-array / empty value WITHOUT throwing. That is the crux: is `is_array($result) ? $result : []` in `dial()` reachable with a FAILED-but-not-throwing call, or is it only reachable for a legitimately-empty-but-successful MTProto reply (e.g. an `Updates` object)?

Also check whether anything in the notify chain treats an EMPTY array reply as a delivered send (a queue ack, a receipt marked sent, a "success" log line).

CONSTRAINTS: `src/Teleframe/**` and `src/Core/**` are STRICTLY ZERO-REGEX (`preg_*` banned). Do not suggest adding regex there.

DELIVERABLE — be terse and concrete, no narrative:
1. VERDICT: does the MTProto send path have the same false-green defect? YES / NO / PARTIAL.
2. If YES: the exact `file:line` of the offending branch, the code, and why it is a false green.
3. If NO: the specific `file:line`s you checked that PROVE no fabricated success is possible, quoted.
4. Whether the `is_array($result) ? $result : []` fallback in `UserScopeTransport::dial()` is a real defect or dead/defensive code, and the evidence for that conclusion.
5. Whether an empty reply can be mistaken for a delivered send anywhere in the queue/receipt chain, with `file:line`.
6. Any OTHER genuine false-green you found in this chain, with `file:line`.

Do not fix anything. Report only.

I'll audit these files now.

Now the scope/Client return paths and the rest of the chain.

Now `Client::call()` in Core/MTProto.

## 1. VERDICT

**PARTIAL** — one genuine false green exists, but it is NOT where the task pointed. `is_array($result) ? $result : []` is dead/defensive. The real defect is the **offline fabricated marker** in `Core\MTProto\Client::call()`, which the whole notify chain reports as DELIVERED with no check at all.

## 2. The offending branch (the actual false green)

`src/Core/MTProto/Client.php:299-305`

```php
return [
    '_' => 'rpc_result',
    '_offline' => true,
    'method' => $method,
    'params' => $params,
    'dc_id' => $this->session->dcId,
];
```

Reached at `src/Core/MTProto/Client.php:277-306` when `! $this->isLive()`. **It throws nothing.** `resolveLiveDefault()` (`Client.php:186-195`) reads `config('teleframe.live_mode')`, whose default is `false` (`src/Laravel/config/teleframe.php:87` → `env('TELEFRAME_LIVE', false)`). `TeleframeClient::user()` (`src/Laravel/Services/TeleframeClient.php:150-155`) constructs the `Client` with `live: null`, so a default install is **offline**, and a notify send to an MTProto user scope returns this marker as if it were an `Updates` reply.

`grep -rn "_offline" src/ --include=*.php` outside `Client.php` returns **zero hits** — no layer in `src/Teleframe/**`, `src/Laravel/**` ever inspects it. The `warning` at `Client.php:290-297` goes to `$this->logger`, which is `NullLogger` by default (`Client.php:85`) and is a `warning`, not an exception. So in a default install the send is fabricated **and completely silent**.

This is the same defect class as the BotClient 502 case: nothing was sent, a plausible success shape is returned, and every layer above says delivered.

## 3. Paths that PROVE no other fabricated success exists

- `src/Core/MTProto/Connection/EncryptedConnection.php:262-263` — `throw new RuntimeException('... not connected')`, no silent return.
- `EncryptedConnection.php:272-285` — `catch (TelegramException) → throw`, `catch (RuntimeException) → log error + throw`. No swallow.
- `EncryptedConnection.php:844` — the only success return is `return $decoded;` (a decoded `rpc_result`). Strays/transients/`rpc_error` are skipped or raised, never returned as the answer.
- `src/Core/MTProto/Client.php:326-337` — `catch (TelegramException) → throw; catch (RuntimeException) → close() + throw`.
- `src/Teleframe/Notify/UserScopeTransport.php:461-467` — `catch (Throwable) → log error → throw $e`. Never converts failure to a return.
- `src/Teleframe/Notify/NotificationSender.php:216-229` — `catch (Throwable) → log error → throw $throwable`.
- `src/Teleframe/Notify/RateLimitPolicy.php:172-179` — non-rate-limit `catch` rethrows; `190-207` over-cap throws `NotifyException`; exhaustion `230` throws. **No catch converts failure into a success-shaped return.** Its `158` `return $response` is only on the no-exception path.
- `src/Teleframe/Notify/NotificationSender.php:116-125` — `dispatch()` throws `NotifyException` when no transport ("refusing … rather than returning an empty reply that the queue would happily ack").
- `src/Teleframe/Notify/LazyUserScope.php:138-152` — resolver failure → `NotifyException`; `:154-174` non-object / no-`call` → `NotifyException`.
- `src/Teleframe/Notify/UserScopeTransport.php:303-305` — uploader returning non-array/empty → `NotifyException`.
- `src/Teleframe/Notify/MtProtoDocumentUploader.php:155-188` — every read failure throws; `sendPart()` logs and rethrows.
- `src/Teleframe/Notify/NotifyService.php:250-272` — send failure logged then rethrown.
- `src/Teleframe/Notify/BotApiTransport.php:37-40` — pure pass-through, no interception.

## 4. `is_array($result) ? $result : []` (`UserScopeTransport.php:460`)

**Defensive, not reachable with a failed call.** Evidence:
- `UserAccountScope::call()` is declared `: array` (`src/Core/Services/UserAccountScope.php:62`) — PHP enforces it, so `$result` is always an array or a `TypeError`.
- `Client::call()` is also `: array` (`Client.php:270`).
- `EncryptedConnection::call()` is `: array` (`EncryptedConnection.php:260`) and its only return is a decoded `rpc_result`.
- A legitimate MTProto `messages.sendMessage` reply is a non-empty `updates` array; there is no "empty but successful" MTProto send reply to confuse with failure.

So the fallback only fires for a host-injected duck-typed scope (a stub violating the `array` contract) — and in that case `[]` is still just an empty reply with no false-green consequence beyond the offline marker already present. **Note the ordering bug though:** `unset($this->randomIds[...])` at `:458` runs *before* the `is_array` check, so even a coercion-to-`[]` outcome is treated as a DELIVERED send and releases the dedup memo — the same "success clears the memo" logic (`:446-448`) that is only correct for a real delivery.

## 5. Empty/offline reply treated as delivered in the queue/receipt chain

Yes — the receipt and both queues treat *any* non-throwing reply as delivered, and nothing inspects the shape:

- `src/Teleframe/Notify/NotificationSender.php:231-236` — `new SendReceipt(...)` is constructed purely on "did not throw". No emptiness, no `_offline`, no `_` key check.
- `src/Teleframe/Notify/SendReceipt.php:32-40` — `response` stored verbatim; `toArray()` at `:61-67` puts it in a log/metrics context uncritically.
- `src/Teleframe/Notify/NotifyService.php:275-287` — after a non-throwing send, it **unlinks the attachment file**, i.e. destroys the retry artefact. A fabricated/offline send therefore also destroys the evidence needed to retry.
- `src/Teleframe/Notify/AmqpNotificationQueue.php:147-150` — `finally { $this->adapter()->ack($envelope['delivery_tag']); }`. A non-throwing handler acks unconditionally; the offline marker is a non-throwing handler.
- `src/Teleframe/Notify/SyncNotificationQueue.php:30-36` — `enqueue()` returns the job id after the inline handler returns; no throw ⇒ reported as queued/delivered.
- `NotifyService.php:262-269` — the only post-send log is the rate-limit `notice`; there is **no "send delivered" success log line**, so an offline fabrication leaves no positive trace at all.

## 6. Other genuine false greens in this chain

1. **`_offline` marker never surfaced** (the main one) — `src/Core/MTProto/Client.php:299-305` + zero consumers. Fix shape (report only, not applied): `UserScopeTransport::dial()` (or `NotificationSender::dispatch()`) should reject a reply carrying `_offline === true` / a `rpc_result` marker with no `updates`, throwing `NotifyException` so the queue retries and the attachment survives.
2. **`CallMany`/`callBatch` offline fabrication** — `src/Core/MTProto/Client.php:369-387` returns the same `'_' => 'rpc_result', '_offline' => true` stub map for every request. Not in the notify path today, but same class.
3. **`dial()` clears the retry dedup memo before validating the reply** — `UserScopeTransport.php:458` executes before the `is_array` check at `:460`; a coerced `[]` is treated as delivered, so a subsequent retry gets a fresh `random_id` and Telegram will NOT dedup it — the exact duplicate-post scenario the memo exists to prevent (`:396-419`).
4. **`AmqpNotificationQueue::consume()` acks a malformed wire** — `:139-150`: a `NotificationJob::fromArray` hydration failure acks the envelope (documented as intentional, `final` ack on a job that never sent). Noted, not a send-false-green.

Nothing in this chain needs regex; the fix above is pure `isset`/`===` key inspection, which is legal in the zero-regex zones.
