L2 read-only bug-hunt lane in /home/me/Documents/projects/teleframe (branch main, DIRTY, ~25 other lanes editing concurrently).

ABSOLUTE RULES: NEVER edit/create/stage/commit/revert/stash/checkout any file. NEVER run migrations or `php artisan teleframe:*`. NEVER write to a database. Only read. Bound every command: `timeout -k 5 <secs> <cmd>` (10-40s for reads); exit 124 is a named failure to report, not a silent retry.

YOUR SUBSYSTEM: the handler substrate and realtime — `src/Teleframe/Handler/` in full (HandlerRegistry, HandlerMatcher, Update, Pipeline, UpdateDispatcher, EchoEliminator, HandlerSink, UpdateStoredHandler, Middleware/, Subscriptions/), `src/Teleframe/Realtime/` (PresenceFeed, CentrifugoBridge, HttpCentrifugoBridge, ChannelNames), `src/Laravel/Realtime/` (UpdateStoredCentrifugoListener), and `src/Teleframe/Message/` (MessageFactory, MessageCompiler, EntityParser, MarkdownEntityParser).

HUNT FOR REAL DEFECTS, in priority order:
1. `HandlerMatcher` is ZERO-REGEX by design — exact / `prefix*` / `*`, first-match + priority. Hunt for the classic bugs: a `prefix*` matching a longer name than intended, `*` swallowing everything including paths it should not, a PRIORITY TIE resolved non-deterministically (config iteration order), and a matcher that can be made to run the WRONG handler for a given update.
2. `Pipeline` is a 26-line onion. Find: a middleware that can short-circuit and leave the handler un-run WITHOUT signalling, an exception that unwinds past a `finally` that should restore state, mutable shared state across invocations (a pipeline object reused concurrently holding per-request state).
3. `UpdateDispatcher` does lazy model hydration. Find: an N+1 (hydrating a message per row in a loop), a null dereference on a partially-hydrated model, and the "handler failures are logged" path — does logging ever SWALLOW an exception that should propagate (the stated rule is "logging never swallows"; verify it)?
4. `EchoEliminator` — the Q2d send-time registry in PSR-16. Find a race where two concurrent sends of the same message both pass the echo check (both are treated as the bot's own echo), or a registry entry that is never removed (unbounded growth), or a stale entry that suppresses a legitimate user message.
5. `EntityParser` — offsets are UTF-16 CODE UNITS (`getUtf16Length()` via `mb_convert_encoding(...,'UTF-16LE')/2`). Hunt: an offset/length applied against a PHP string (UTF-8 bytes) instead of UTF-16 units, an offset landing mid-surrogate-pair, and `mb_substr` being given a UTF-16 length in a UTF-8 string. This class of bug produces SILENTLY WRONG message text.
6. `MessageCompiler`/`MessageFactory`: markdown/entity rendering — find an unescaped HTML injection, an entity offset that can be negative or out of range, and a limit (`MAX_TOKENS`/entity caps) that silently truncates instead of failing.
7. Realtime: `ChannelNames` builds `account:{id}:updates` — find unsanitised id interpolation, a missing tenant check on subscribe/publish, a token whose expiry outlives the authorising session, and any blocking publish inside a DB transaction (which would hold a transaction open across a network hop).
8. Zero-regex violations: `preg_*()` in `src/Teleframe/**` is FORBIDDEN (phpstan disallowedFunctionCalls). Report ANY occurrence with file:line.

METHOD: for each candidate build a concrete failure scenario with real inputs. Report only reachable defects; try to REFUTE each by reading further, and report as SUSPECTED with confidence + refutation attempt.

You MAY nest subagents (children are L3, depth cap 5) — split Handler vs Message/entity vs Realtime. Explicitly encouraged.

RETURN a numbered findings list: severity, `file:line`, one-sentence defect, concrete trigger, confidence + refutation attempt. Then "RULES OUT" for what you checked and found correct. Quote real code. Never invent a defect.

I'll start by mapping my subsystem's files, then fan out nested L3 lanes.

No `preg_*()` in my subsystem (only comments). Fanning out three L3 lanes now.

Registry append would violate my read-only constraint — noting that rather than writing. Now collecting.

Independently confirmed both realtime findings (no ctor timeout, `CURLOPT_TIMEOUT` only set when the option is set — never called). Waiting on the handler lane.

All three L3 lanes collected and I independently re-verified the top claims against the live files (the tree moved under me, so the quoted lines are re-confirmed, not relayed).

# FINDINGS — handler substrate + realtime + message/entity

**#1 CRITICAL — `MessageCompiler` cache key omits `$data`: first caller's rendered plan is served to every later caller.**
`src/Teleframe/Message/MessageCompiler.php:76` + `:166-169`
```php
$key = $this->cacheKey($name);                      // :76  — $name only
$cached = $this->cache->get($key);
if (is_array($cached)) { return MessagePlanValidator::assertPlanValid($cached); }  // $data DISCARDED
...
private function cacheKey(string $name): string { return sha1($this->cacheSalt().'|'.$name); }  // no $data
```
Trigger: `compile('greeting',['name'=>'Ada'])` → "Hello, Ada!"; `compile('greeting',['name'=>'Bob'])` → **"Hello, Ada!"**. Crosses processes too (same `cacheDir`). `$data` is used only on the miss path (`render()` does `extract($data, EXTR_SKIP)` at `:177`). Confidence **high** — proven by execution and re-confirmed by my own read. Refutation attempted: is the key salted elsewhere (no — single key path); is a test covering it (no — every test gets a fresh temp cache dir, so the collision is structurally untestable today); do internal callers save us (partially — `NotificationSender::media()` uses the **uncached** `compileFrom()`, and `StageMiddleware` passes no data, so it does not fire via today's internal callers, but `MessageFactory::message($name,$data)` at `MessageFactory.php:14` documents exactly the broken call).

**#2 CRITICAL — `EchoEliminator` registry key omits the chat, and Telegram `message_id` is per-chat, so a genuine user message is silently dropped.**
`src/Teleframe/Handler/Middleware/EchoEliminator.php:108-122` (re-confirmed by my read)
```php
private function key(int $accountId, string $id): string { return self::KEY.':'.$accountId.':'.$id; }
```
Both `random_id` and `msg_id` land in one namespace keyed on account+id — no chat/peer. `Update::fromMirror()` (`Update.php:179-186`) makes it worse by falling `msg_id` back to the row id, which is per-chat. Trigger: bot's send lands as `msg_id=42` in chat `-1001` → `teleframe.handler.sends:7:42`; a real user in chat `-2002` whose message is also id `42` → `dispatch()` returns `NULL`, **0 handler invocations**, no log, no exception, no dead-letter. Confidence **high**. Refutation attempted: looked for a chat component in the key (none); `onOwn:true` rescues the echo, not the false positive; `random_id` is genuinely account-unique so only the `msg_id` half is affected — but that is the half the event path populates, contradicting the docblock's claim at `Update.php:130-134` that the two sides "agree by construction" (true per-chat, false across chats).

**#3 CRITICAL — `UpdateDispatcher::invoke()` "skip" omits the argument slot instead of skipping it, so every later parameter is filled one position early.**
`src/Teleframe/Handler/UpdateDispatcher.php:241-248` + `:259`
```php
if ($resolved['ok']) { $args[] = $resolved['value']; }
continue;                              // no placeholder for the skipped slot
...
return $handler(...$args);              // positional spread, no named binding
```
Trigger: `on('*', fn (string $text, string $nickname, int $chat_id) => …)` with a frame carrying `text` and `chat_id` but no `nickname` → `-1001` is delivered into `$nickname` (`TypeError` when types differ, **silent wrong value when they match**). Confidence **high**. Refutation attempted: checked for named-argument semantics (it is a list spread — strictly positional); no call shape preserves alignment. The docblock at `:28-31` promises a skip, so the code contradicts its own contract.

**#4 MAJOR — `HandlerMatcher::extractArgs()` passes the `%s` pattern raw to `sscanf`, whose literal space matches *zero* whitespace, so `prefix*`/space patterns over-capture and route the wrong command.**
`src/Teleframe/Handler/HandlerMatcher.php:48-55`
```php
$matched = sscanf($constructor, $pattern, $captured);
return $matched > 0 ? [(string) $captured] : null;
```
Trigger: `on('/start %s', StartHandler)` + `on('/startfoo', FooBotHandler)`; typing `/startfoo` routes to **StartHandler with `arg='foo'`**; FooBotHandler never runs. Also `/start foo bar baz` silently truncates to `foo`. Confidence **high**. Refutation attempted: `sscanf` is the sanctioned mechanism per the docblock, but a zero-regex anchored alternative exists; ordering an exact match first rescues it but reverses the documented registration order.

**#5 MAJOR — `MenuRouter::frame()` re-serialises a space-bearing `arg` into a space-delimited pseudo-constructor, then `HandlerMatcher` truncates it at the first whitespace; the two copies disagree.**
`src/Teleframe/Handler/Keyboard/MenuRouter.php:122-129`
```php
$array['_'] = $arg === '' ? $route : $route.' '.$arg;
$array['keyboard_arg'] = $arg;
```
`CallbackData::assertField()` (`:130`) rejects only `:` and NUL — a space is allowed in the signed arg. Trigger: `Menu::button('Go','menu.home','alpha beta gamma')` → handler on `'menu.home %s'` receives `arg='alpha'` while `keyboard_arg='alpha beta gamma'`. Confidence **high**. Refutation attempted: exact-string registration survives but defeats the `%s` route arg; the defect is specific to whitespace-bearing args.

**#6 MAJOR — Centrifugo publish runs INSIDE an open DB transaction on the bus ingest path.**
`src/Laravel/MirrorIngesterFactory.php:117` → `src/Teleframe/Ingest/MirrorUpdateIngester.php:41` → `src/Teleframe/Ingest/RoutingEventGateway.php:63` → `src/Laravel/Realtime/UpdateStoredCentrifugoListener.php:46`
A bus entry → `ingest()` → `UpdateStored` → synchronous dispatcher → `HttpCentrifugoBridge::publish` → blocking curl **while the `$db->transaction` closure is open on the same connection**, holding row locks across the network hop. Confidence **high**. Refutation attempted: grepped for `ShouldHandleEventsAfterCommit`/`afterCommit` in `src/` — **zero hits**; the other dispatch sites (`UpdateIngestor.php:445`, `:475`) correctly dispatch after commit, and the event docblock claims "fired after commit" — the bus path is the exception.

**#7 MAJOR — `HttpCentrifugoBridge` sets no curl timeout; a hung Centrifugo blocks callers indefinitely (and pins the #6 transaction).**
`src/Teleframe/Realtime/HttpCentrifugoBridge.php:16-24` — **I re-confirmed this myself**:
```php
$this->client = new Client($url, $apikey, $secret);   // no setTimeoutOption / setConnectTimeoutOption
```
and in `vendor/centrifugal/phpcent/src/Client.php:492-494`: `if ($this->timeoutOption) { curl_setopt($ch, CURLOPT_TIMEOUT, ...); }` — the option is **never set**, so curl waits forever. Confidence **high**. Refutation attempted: the `catch (Throwable)` in callers does not help — a hang is not a throw.

**#8 MAJOR — `ReplayDedup::updateId()` is unguarded where the dispatcher guards the same call; the bus intake passes no `ts`, so distinct events collapse.**
`src/Teleframe/Handler/Middleware/ReplayDedup.php:55` vs `UpdateDispatcher.php:499-505` (guarded). `HandlerSink::handle` calls `Update::fromBus($update,(int)$source)` with **no `ts`** (which *is* present in the decoded entry), so `ts` is `''`. Trigger: two genuine `updateUserTyping` events (`user_id`+`chat_id`, no id/ts) in the same chat → **second dropped** inside the 60s window. Confidence **high**. Refutation attempted: verified the disambiguating `ts` exists upstream and is discarded one frame later; event path is correctly exempted.

**#9 MAJOR — `MessagePlanValidator` never bounds-checks `offset+length` against the text; the only such check (`spans()`) is bypassable by the documented template shape.**
`MessagePlanValidator.php:123-166` vs `MarkdownEntityParser.php:181-186`. Trigger: template returns `['text'=>'hi','entities'=>[['_'=>'messageEntityBold','offset'=>0,'length'=>9999]]]` → **passes** `assertPlanValid`, reaching the wire where Telegram rejects the send. Confidence **medium-high**. Refutation attempted: the docblock's "type ONLY" wording defends the narrow scope, but templates are documented to return a structured array and `assertPlanValid` is the sole gate — so "fail at compile time, not send time" does not hold on the main path. Hedged to MAJOR, not higher, because of that wording.

**#10 MAJOR — `spans()` accepts spans that split a UTF-16 surrogate pair (half-emoji entity).**
`MarkdownEntityParser.php:181-186` — bounds check only; no code-point-boundary check. On `'👋 hi'` (5 UTF-16 units), `offset=0,length=1` is accepted (lone high surrogate). Confidence **medium-high** (arithmetic is *correct*; the bug is a missing constraint). Refutation attempted: `getUtf16Length()` itself is correct (verified: `'👋 hi'`→5, `'café 🎉 ok'`→10); no boundary check anywhere; overlap-sorting is interval-only. Hedged because Telegram-side impact untested.

**#11 MINOR — a non-numeric `source` collapses to account `0`, merging every account's echo/dedup namespace.**
`src/Teleframe/Handler/HandlerSink.php:24` — `(int)(string)$source`. **Latent** (shipped callers pass numeric account). Confidence **medium**.

**#12 MINOR — `Handler::id()` is not idempotent for closures.**
`Handler.php:43-54` — `++self::$closureSeq` on every call; docblock claims stability. **Latent** (no production consumer). Confidence **medium**.

**#13 MINOR — `InMemoryCache` reaps lapsed keys only when that exact key is touched; the echo/dedup registries write-and-never-delete, so they grow unbounded on a long-running daemon.**
`InMemoryCache.php:136-143`. Confidence **medium** (TTL is honoured on read; bounded by backend — a Redis PSR-16 expires natively).

**#14 MINOR — the docblock `on('callback_query', …)` example never matches (bus constructor is the raw TL name); the catch-all `'*'` that does work re-enters `MenuRouter`, stopped only by an accidental forward-guard collision.**
`MenuRouter.php:15`, `:122-129`. Confidence **medium** (doc-example mismatch is the high-confidence half).

**#15 MINOR — corrupt cache file: `unserialize()` warning escalates to an exception under a Laravel error handler, defeating the graceful-miss fallback; write is `LOCK_EX` (advisory) not temp+rename.**
`FilesystemCache.php:80`, `:189-192`. Confidence **medium** (Laravel handler escalation inferred, not run inside a booted app).

**#16 MINOR — a `'..'` cache key writes a dotfile that `files()` cannot see, so `clear()`/`flush()` leaks it forever.**
`FilesystemCache.php:202-205`, `:207-221`. Bounded one-file leak; not traversal (`/` and `\` blocked).

**#17 MINOR — a failure on the first publish (updates channel) cancels the second (per-chat) publish; no retry.**
`UpdateStoredCentrifugoListener.php:45-54`. Confidence **high**.

**#18 MINOR — two incompatible payload shapes (presence vs update) share one channel with no discriminator.** `PresenceFeed.php:43-49` / `UpdateStoredCentrifugoListener.php:38-43`. Confidence **high**.

**#19 MINOR (security, conditional) — no subscribe-side authorisation anywhere; no Centrifugo token is minted in-repo, and channels are `account:{sequential-int}:updates`.** `ChannelNames.php:21-24`. Refutation attempted: no token endpoint, no centrifugo config file, no `firebase/php-jwt` in composer. Real exposure is conditional on the host's Centrifugo config (`allow_subscribe_for_client`), outside this repo. Confidence **medium**.

---

# RULES OUT

- **Zero-regex (item 8): CLEAN.** `grep -rn "preg_" src/Teleframe/Handler/ src/Teleframe/Message/ src/Teleframe/Realtime/ src/Laravel/Realtime/` → zero hits in my slice (the only `src/Teleframe` hits are prose comments elsewhere: `MessageSearchIndexer.php:92`, `PeerTarget.php:32`, `WarmLedger.php:171`).
- **"Logging never swallows": VERIFIED CORRECT.** `UpdateDispatcher.php:152-175` logs at `error`, optionally dead-letters, then **unconditionally `throw $e;` at `:174`**. I re-read this myself. Handler exceptions propagate; they are never swallowed.
- **UTF-16-vs-UTF-8 offset applied to message text: NO FINDING.** The Message layer never slices a message string by an entity offset — no `mb_substr`/`substr`/`str_split` on text. Entities travel beside immutable text, so the unit-mismatch and cascading-corruption classes do not apply. `getUtf16Length()` is correct for astral planes and never used as a byte count.
- **Pipeline short-circuit / shared state: CLEAN.** `Pipeline::then()` builds a fresh closure chain per call; the pipeline holds no instance state; both middleware are `readonly` value objects; no `finally`-unwind issue.
- **Priority-tie determinism: CORRECT.** `usort` is stable in PHP 8; `HandlerRegistry::all()` sorts a copy, so match order is stable across calls.
- **`prefix*` and `*` scoping: CORRECT** as specified (prefix doesn't cross namespaces; bare `*` is a deliberate catch-all; empty pattern matches only empty constructor). Routing is otherwise strict — wrong-handler dispatch occurs only via #4/#5.
- **No N+1 / null-deref in lazy hydration: NO FINDING.** `UpdateDispatcher` has no query loop; `forwardKey()` reads only attributes on an already-hydrated model; `eventRowKey()` capability-checks `method_exists($model,'childKey')`.
- **CallbackData 64-byte limit: ENFORCED** (throws on overflow; no silent truncation). MAC covers binds; decode uses `hash_equals`; tampered/rebound tokens → `null`.
- **Channel-name injection/collision: Ruled out.** `ChannelNames::accountUpdates(int $accountId)` is `sprintf('account:%d:updates')` under `strict_types`; all call sites pass typed ints from a resolved model key, never a route string.
- **Missing tenant check on presence/switch: Ruled out.** Routes under `['web','auth','tg.readonly']`; `ConcernsScopesVault` filters by `owner_type`/`owner_id`; unauthenticated → `whereKey(0)` → 404; the id reaching `announce()` is the *already-scoped* row key.
- **Non-2xx silently treated as success: NO** (phpcent throws on `http_code != 200`); **TLS not disabled, credentials not logged;** **update not lost on broadcast failure** (row already committed); **`PresenceFeed` is stateless with TTL'd keys** (no presence leak/unbounded growth); **`compileFrom()` correctly uncached.**
- No command in any lane returned exit 124. No file was created/edited/staged/committed/reverted by any lane; no migration or `php artisan teleframe:*`; no DB writes. All lanes used `/tmp` for probes. **Caveat: the tree was dirty and moving under us (~25 concurrent lanes), so line numbers are re-confirmed against the live files but may drift again.**

**Fix first:** #1 (silent cross-user data leak via cache key), then #2 (silent message suppression), then #3 (argument misalignment) — all three are silent-corruption class with no error surface.
