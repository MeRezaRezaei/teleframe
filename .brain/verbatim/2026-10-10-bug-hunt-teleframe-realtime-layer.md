You are an L3 read-only bug-hunt subagent. Repo: /home/me/Documents/projects/teleframe (branch main, DIRTY, ~25 other agents editing concurrently).

ABSOLUTE RULES — violating any is a failure:
- NEVER edit/create/stage/commit/revert/stash/checkout any file. NEVER run migrations or `php artisan teleframe:*`. NEVER write to a database. READ ONLY.
- Bound every command: `timeout -k 5 <secs> <cmd>` (10-40s). Exit 124 is a NAMED FAILURE you must report, never a silent retry.
- Do NOT run the full test suite or phpstan (long runs belong to CI). Targeted reads and `php -l` only.

YOUR SLICE: the realtime layer —
`src/Teleframe/Realtime/` (PresenceFeed.php, CentrifugoBridge.php, HttpCentrifugoBridge.php, ChannelNames.php)
`src/Laravel/Realtime/` (UpdateStoredCentrifugoListener.php, UpdateStoredTstoreListener.php)
plus the callers you need to understand them: `src/Teleframe/Control/RelayPresenceController.php`, `src/Laravel/Http/Controllers/Dashboard/RelayPresenceController.php` + `RelaySwitchController.php`, the routes in `src/Laravel/Http/Controllers/Dashboard/DashboardRoutes.php`, `src/Laravel/Services/RelayActiveAccount.php`, and `src/Teleframe/Handler/Update.php` (for how updates are shaped). Also check whether a graphify knowledge graph exists at `graphify-out/` and, if so, prefer `timeout -k 5 20 graphify query "how are realtime presence channels published and subscribed"` over raw grep for orientation.

HUNT FOR REAL DEFECTS in this priority order:

1. `ChannelNames` builds channel names of the form `account:{id}:updates`. Hunt: UNSANITISED id interpolation — can a caller-controlled id containing `:`, whitespace, or a Centrifugo wildcard/syntax character (Centrifugo channel patterns support things like `account:*`) cause (a) a channel-name COLLISION (two distinct accounts mapping to one channel — e.g. id "1" vs id "1:updates:x"), (b) SUBSCRIPTION TO ANOTHER TENANT'S CHANNEL, or (c) a malformed channel that the broker accepts and routes unexpectedly? Construct the exact malicious/accidental id string and show the resulting channel name.

2. MISSING TENANT CHECK ON SUBSCRIBE OR PUBLISH. This is a MULTI-TENANT product (tenant-scoped accounts). Trace every place a channel name or account id comes from a REQUEST (presence endpoint, switch endpoint, feed endpoint) and ask: does anything verify that the caller is allowed to read/subscribe/publish THAT account's channel, or does the id flow straight from the route parameter into a channel name / a publish call? Quote the controller + the route and state precisely what authorisation is (or is not) enforced. If authorisation is enforced elsewhere (middleware, a scope resolver, a policy), say so and cite the file:line — do not report a false positive.

3. TOKEN EXPIRY vs SESSION LIFETIME. Find where a Centrifugo connection/subscription token is minted: does its `exp` (expiry) outlive the authorising session, the user token, or the account scope it was issued for? A token that outlives the session that authorised it is a real security defect. Also check: is the token's payload bound to the channel+user (so it cannot be replayed for another channel), and is `info.user`/`info.channel` set rather than left empty (an empty user id often makes Centrifugo tokens wildcard/privileged)? Quote the token-building code and the `exp`/`ttl` computation.

4. BLOCKING PUBLISH INSIDE A DB TRANSACTION. If the publish (network hop to Centrifugo) happens while a DB transaction / model-save / lock is open, the transaction is held open across the network call — a connection-pool exhaustion and latency defect under load. Trace `UpdateStoredCentrifugoListener` → does the listener fire inside a transaction (look for `DB::transaction`, `afterCommit`, `ShouldHandleEventsAfterCommit`, or a listener registered inside a transaction)? Determine whether the publish is dispatched pre- or post-commit, and whether a slow/broken Centrifugo can roll back or hold the write.

5. FAILURE SEMANTICS of the publish: is a publish failure swallowed (logged and dropped), does it block the write path, does it throw into the ingest path and lose an update? An update silently lost because a websocket broadcast failed is a real defect — trace what happens.

6. `PresenceFeed` — hunt a shared mutable instance holding per-request/per-account state across invocations, a presence map that never evicts a disconnected account (unbounded growth / stale "online" forever), a race between connect and disconnect, and a feed that can leak one tenant's presence to another.

7. `HttpCentrifugoBridge` / `CentrifugoBridge` — an HTTP call with NO timeout (blocks the ingest path forever if Centrifugo hangs), a non-2xx silently treated as success, a response body read failure, an SSRF-ish or unvalidated base URL from config, credentials logged.

8. Zero-regex violations: `preg_*()` is FORBIDDEN in `src/Teleframe/**`. Report ANY occurrence with file:line.

METHOD — this is the important part:
- For each candidate defect, build a CONCRETE failure scenario with REAL inputs (actual route calls, actual channel names, actual token TTLs).
- Then TRY TO REFUTE it by reading the callers, middleware, config, and route definitions. A candidate that survives an honest refutation attempt is a finding; one that dies is not reported as a defect.
- Report findings as SUSPECTED with explicit confidence (high/medium/low) AND an explicit description of the refutation attempt and why it did or did not kill the bug.
- NEVER invent a defect. Security findings especially: if authorisation IS enforced, that is a RULES OUT with a citation, not a finding.

RETURN: a numbered findings list, each with: severity (critical/major/minor), `file:line`, one-sentence defect, concrete trigger, confidence + refutation attempt. Then a "RULES OUT" section. Quote real code lines (short excerpts) for every finding. Return the findings as your final message text.

I'll start by orienting with the graph and the target files.

Graph exists but is stale (Sep 27); reading live files directly.

`ChannelNames` takes `int` — good. Now the controllers, routes, and any token minting.

No files were written, staged, or reverted. All commands were reads plus `php -l` (all clean). The graph at `graphify-out/` is stale (Sep 27) so I used it only for orientation and read the live files.

# FINDINGS — realtime layer

## 1. MAJOR — Centrifugo publish runs INSIDE an open DB transaction on the bus ingest path
`src/Laravel/MirrorIngesterFactory.php:117` → `src/Teleframe/Ingest/MirrorUpdateIngester.php:41` → `src/Teleframe/Ingest/RoutingEventGateway.php:63` → `src/Laravel/Realtime/UpdateStoredCentrifugoListener.php:46`

```php
// MirrorIngesterFactory.php:117 — the transaction is the ENTRY
$db->transaction(static function () use (...) {
    ...
    $clueReport = self::mergeClueReports($clueReport, $ingester->ingest(...));   // :153
});
```
```php
// MirrorUpdateIngester.php:41 — emit() dispatches SYNCHRONOUSLY, still inside the tx
$emitted = $mode === UpdateRoutingRule::MODE_ACT_ON ? $this->gateway->emit($accountId, $payload, $model, $mode) : false;
```
```php
// RoutingEventGateway.php:63
$this->events?->dispatch(new UpdateStored($model, $accountId));
```

Concrete trigger: a bus entry for an `act_on` peer → `$ingester->ingest()` → `UpdateStored` → the synchronous `Dispatcher` (bound at `TeleframeServiceProvider.php:392`, `$app->make(Dispatcher::class)`) → `UpdateStoredCentrifugoListener::__invoke` → `HttpCentrifugoBridge::publish` → a blocking curl to Centrifugo, executed **while the `$db->transaction` closure is still open on that same connection**. Row locks for every fact the entry wrote are held across the network round-trip. With finding #2 (no curl timeout) a hung Centrifugo holds them indefinitely.

**Refutation attempt:** I grepped `src/` for `ShouldHandleEventsAfterCommit` / `afterCommit` — **zero hits anywhere**. I checked the other dispatch sites: `UpdateIngestor.php:445` and `:475` both dispatch *after* `DB::transaction()` returns, and the event's own docblock at `src/Teleframe/Ingest/Events/UpdateStored.php:10` claims *"Fired after an ingested update's root transaction commits"*. The bus path is the one place that contract is broken. Confidence: **high**.

## 2. MAJOR — `HttpCentrifugoBridge` sets no curl timeout; a hung Centrifugo blocks callers forever
`src/Teleframe/Realtime/HttpCentrifugoBridge.php:16-24`

```php
public function __construct(string $url, string $apikey = '', string $secret = '')
{
    $this->client = new Client($url, $apikey, $secret);   // no setTimeoutOption / setConnectTimeoutOption
}
```

Confirmed in the dependency: `vendor/centrifugal/phpcent/src/Client.php:492-494`
```php
if ($this->timeoutOption) { curl_setopt($ch, CURLOPT_TIMEOUT, $this->timeoutOption); }
```
`$timeoutOption` defaults to unset, so `CURLOPT_TIMEOUT` is never set and curl waits **indefinitely**.

Concrete trigger: Centrifugo accepts the TCP connection then stops responding (half-open, proxy blackhole, scaled-to-zero). `GET <prefix>/accounts/{id}/presence` → `RelayPresenceController.php:52` → `PresenceFeed::announce` → `publish` hangs; the PHP-FPM worker is pinned for the request's lifetime with no upper bound. Combined with finding #1, the same hang pins a DB transaction and its row locks.

**Refutation attempt:** I read `Client::__construct` (line 36) — it takes only `($url, $apikey, $secret)`; timeouts are opt-in via `setTimeoutOption`/`setConnectTimeoutOption` (lines 107-119) and `HttpCentrifugoBridge` calls neither. The `try/catch (Throwable)` in both callers does **not** help — a hang is not a throw. Confidence: **high**.

## 3. MAJOR — No subscribe-side authorisation exists anywhere; any client can subscribe to any tenant's `account:{id}:updates`
`src/Teleframe/Realtime/ChannelNames.php:21-24` (the naming contract) + `src/Laravel/config/teleframe.php:154-158`

```php
'url'    => env('TELEFRAME_CENTRIFUGO_URL', ''),
'apikey' => env('TELEFRAME_CENTRIFUGO_APIKEY', ''),
'secret' => env('TELEFRAME_CENTRIFUGO_SECRET', ''),   // publish-side only
```

The package publishes to `account:{account_id}:updates` but **mints no Centrifugo connection or subscription token anywhere**: I grepped `src/Teleframe/Realtime/`, `src/Laravel/Realtime/` for `jwt|token` (zero hits), grepped all of `src/` + `docs/` for a centrifugo token route (only `src/Laravel/Http/Controllers/Dashboard/DashboardRoutes.php:83-93` — relay ticket/switch, unrelated), and `composer.json` has no `firebase/php-jwt` (only `centrifugal/phpcent: ^6.0`). `docs/usage/integration.md:255` scopes `secret` to *"Only needed if Centrifugo verifies JWT signatures **on publish**."*

Concrete trigger: account ids are sequential auto-increment integers, so `account:7:updates` is trivially enumerable. A browser connects to Centrifugo **anonymically** and calls `subscribe("account:7:updates")`. If the broker is running Centrifugo's stock config (`allow_subscribe_for_client: true`, `allow_subscribe_for_anonymous: true` — both default), the subscribe succeeds and the client receives the victim tenant's message-update payloads (`account_id`, `type`, `id`, `ts` — `UpdateStoredCentrifugoListener.php:38-43`) and presence payloads including `relay_id` (`PresenceFeed.php:43-49`).

**Refutation attempt:** I searched for any mitigating surface — token endpoint, Centrifugo namespace/permission config file (`find -iname "*centrifugo*"` outside vendor: only a test file), a `ChannelNames` permission layer, or docs telling the host to require a token. None exist. I cannot prove the operator's *deployment* leaves `allow_subscribe_for_client` at its default, which is why this is not critical. What I can prove is that the package provides **no** mechanism and **no** documented requirement for authenticated subscribe, while publishing per-tenant data onto guessable names. Confidence: **medium** (real exposure is conditional on the host's Centrifugo config, outside this repo).

## 4. MINOR — A failure on the first publish silently cancels the second publish
`src/Laravel/Realtime/UpdateStoredCentrifugoListener.php:45-54`

```php
try {
    $this->bridge->publish(ChannelNames::accountUpdates($accountId), $payload);
    $chatId = $this->chatId($model);
    if ($chatId !== null) {
        $this->bridge->publish(ChannelNames::accountMessages($accountId, $chatId), $payload);
    }
} catch (Throwable $e) { /* logged, dropped */ }
```

Concrete trigger: `account:{id}:updates` returns HTTP 503 (broker restarting); the per-chat `account:{id}:messages:{chatId}` publish is then never attempted, and there is no retry — a chat-scoped subscriber silently stops receiving messages while the general channel recovers on the next update.

**Refutation attempt:** I checked whether the two publishes are in separate `try` blocks or whether a queue/retries them — they are not, and no `ShouldQueue` exists on the listener. Confidence: **high**.

## 5. MINOR — Two incompatible payload shapes share one channel with no discriminator
`PresenceFeed.php:43-49` publishes to the same `account:{id}:updates` as `UpdateStoredCentrifugoListener.php:38-43`.

Presence: `{account_id, online, relay_id, last_seen_at, ts}`. Update: `{account_id, type, id, ts}`. Neither carries a type/event discriminator.

Concrete trigger: a browser subscribed to `account:{id}:updates` that does `$msg.type === 'message' ? ... : msg.online` reads `undefined` on presence frames and `undefined` on `online` for update frames — the two streams are indistinguishable without positional guessing. With `skip_history=false` (phpcent default, `Client.php:147`) reconnect replay mixes both orders.

**Refutation attempt:** I checked both payloads for a hidden discriminator — neither has one, and `ChannelNames` exposes no separate presence channel. Confidence: **high**.

## 6. MINOR — `touch()` fabricates an online session for any account owner
`src/Laravel/Http/Controllers/Dashboard/RelayPresenceController.php:76-82`

```php
if ($registry->status($accountId) !== null) { $registry->touch($accountId); }
else { $registry->start($accountId, 'manual'); }
$this->presenceFeed()?->announce($accountId);
```

Concrete trigger: `POST <prefix>/accounts/{id}/presence/touch` with no relay running → a session with `relay_id = 'manual'` is written → `PresenceFeed` publishes `online: true` on the account's channel. Any consumer treating `online` as "a relay is actually connected" is spoofed by the account's own owner.

**Refutation attempt:** I checked whether `touch()` is gated beyond ownership — it is not; only `ConcernsScopesVault` applies, and this is documented behaviour ("or open a `manual` one"). Scoped to the owning tenant, so severity is minor. Confidence: **medium**.

---

# RULES OUT (candidate died on refutation)

- **Channel-name injection / collision (your #1).** `ChannelNames::accountUpdates(int $accountId)` is `sprintf('account:%d:updates', $accountId)` (`ChannelNames.php:23`) under `declare(strict_types=1)`. Both call sites pass typed ints — `PresenceFeed::announce(int $accountId)` (`PresenceFeed.php:39`) and `UpdateStoredCentrifugoListener::__invoke`, where `$accountId = $stored->accountId` and `UpdateStored::$accountId` is `public readonly int` (`UpdateStored.php:26-28`). The id is cast from a resolved model key, never from a route param. I grepped every `ChannelNames::` call site in `src/` and `tests/` — five production/test sites, all int-typed. There is no string path into a channel name, so `1:updates:x` cannot produce a collision. The docblock claim at `ChannelNames.php:15-16` is accurate.
- **Missing tenant check on presence/switch (your #2).** `DashboardRoutes.php:87-93` binds both under the group middleware `['web','auth', 'tg.readonly']` (`DashboardRoutes.php:65-68`). Both controllers do `use ConcernsScopesVault;` and resolve `$this->scopedAccounts($request)->whereKey($id)->first()` (`RelayPresenceController.php:45`, `:69`; `RelaySwitchController.php:40`). `ConcernsScopesVault.php:40-42` filters on `owner_type`/`owner_id` from `$request->user()`, and an **unauthenticated request resolves to `whereKey(0)` — zero rows**, not all rows. `$account === null` → 404. The id reaching `announce()` is `(int) $account->getKey()` from the *already-scoped* row, never the raw route param. Tenant isolation holds.
- **Token outliving the session (your #3).** No token exists to outlive anything — see finding #3 for the reframed finding.
- **Publish inside a transaction on the live/curated path.** `UpdateIngestor.php:443-445` dispatches *after* `DB::transaction(...)` returns, and `:461-477` (batch) likewise. Only the bus path in finding #1 is pre-commit.
- **Update silently lost because the broadcast failed (your #5).** No. Both `PresenceFeed.php:53` and `UpdateStoredCentrifugoListener.php:55` catch `Throwable` and log; the row is already committed and is not rolled back or lost. This is deliberate and documented at `UpdateStoredCentrifugoListener.php:19-21`.
- **Non-2xx silently treated as success (your #7).** No. `vendor/centrifugal/phpcent/src/Client.php:525-531` throws on `http_code != 200`, which the `catch (Throwable)` converts to a log line. Failures are visible, just not retried.
- **TLS verification disabled / credentials logged (your #7).** No. `Client.php:25` defaults `private $safety = true;`, so `CURLOPT_SSL_VERIFYPEER/VERIFYHOST` are enabled (`Client.php:502-503`) and `HttpCentrifugoBridge` never calls `setSafety(false)`. `X-API-Key` is set via `getHeaders()` (`Client.php:541-548`) and never logged; neither call site logs the URL, key, or secret. Base URL comes from `config('teleframe.realtime.url')`, set from env by the host — not attacker-controlled, so not SSRF.
- **Shared mutable `PresenceFeed` holding per-request state (your #6).** No. `PresenceFeed` holds only `readonly` `CentrifugoBridge`, `RelaySessionRegistry`, `?LoggerInterface` (`PresenceFeed.php:33-37`) and no instance fields are written by `announce()`. It is a container singleton (`TeleframeServiceProvider.php:605`) but is stateless.
- **Presence map that never evicts a disconnected account / unbounded growth (your #6).** No. Both keys carry a TTL: the session key at `RelaySessionRegistry.php:98` (`$this->ttl`, 300s) **and the index key** at `:234` (`putIndex()` → `$this->cache->set(self::INDEX_KEY, ..., $this->ttl)`). A session expiring without `stop()` leaves a stale id in the index, but the index key itself expires 300s after the last index mutation, and `active()` (`:132-143`) independently filters `status() !== null`. Growth is bounded, stale entries self-heal.
- **Cross-tenant presence leak via `RelaySessionRegistry` (your #6).** No. `status(int $accountId)` is a direct per-id cache read, reached only after the scoped account lookup; there is no `active()`-shaped enumeration on any request-facing path that I found.
- **`preg_*()` in `src/Teleframe/**` (your #8).** Zero occurrences. The only three hits are prose in comments explaining the ban: `src/Teleframe/Ingest/MessageSearchIndexer.php:92`, `src/Teleframe/Store/Backup/PeerTarget.php:32`, `src/Teleframe/Warm/WarmLedger.php:171`.
