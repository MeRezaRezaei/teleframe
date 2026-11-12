You are an L4 read-only bug-hunt child in the Teleframe repo at /home/me/Documents/projects/teleframe (git branch `main`). The working tree is DIRTY and ~25 other agent lanes are actively editing it concurrently. You MUST NOT modify anything.

## ABSOLUTE RULES (violating any of these fails the task)
- NEVER edit, create, write, append, stage, commit, revert, stash, or checkout ANY file. Not even a scratch file, not even a registry row. Read-only means read-only. No `mkdir` of scratch dirs either.
- NEVER run migrations. NEVER run `php artisan teleframe:*`. NEVER write to any database.
- Every command MUST be bounded: `timeout -k 5 <secs> <cmd>` where <secs> is 10-40. Exit code 124 is a NAMED FAILURE you must report.
- You MAY run read-only PHP one-liners (`timeout -k 5 30 php -r '...'`) that only READ files and print.
- Do NOT run `bin/regenerate` or `bin/generate-*.php` in write mode.
- Do NOT run the full test suite or composer verify (long-running; forbidden to block on).

## ESTABLISHED GROUND TRUTH (already verified by parent — trust it)
- MTProto WIRE encodes at layer 227: `src/Core/MTProto/Connection/EncryptedConnection.php:38` → `public const LAYER = 227;`
- Schema CATALOGUE is layer 229. `src/Schema/schema/sources/api_full.tl` = WIRE MIRROR (`// LAYER 227` at line 3039). `src/Schema/schema/sources/api.tl` = catalogue (`// LAYER 229` at line 3117).
- The 227-vs-229 catalogue/wire gap is DOCUMENTED AND INTENTIONAL. NEVER report it as a defect.

## YOUR SLICE (other lanes cover wire-layer drift, crc32/method-ids, and codec/entities — do NOT duplicate those)
**Bot API vs MTProto peer/dialog id-space confusion.**

Per https://core.telegram.org/api/bots/ids these two id spaces OVERLAP numerically but are NOT interchangeable:
- Bot API chat ids encode a DIFFERENT domain. Group/supergroup/channel ids are negative, with the `-100…` prefix for supergroups/channels; users are positive.
- MTProto peers carry `PeerUser` / `PeerChat` / `PeerChannel` with their OWN integer ids plus an `access_hash` (a separate 64-bit field, only meaningful when paired with its peer).
- A Bot API chat id and an MTProto peer id that have the same numeric value are NOT the same peer, and the access_hash semantics have no Bot API equivalent.

Find EVERY place in `src/` where:
(a) a Bot API id and an MTProto peer id are COMPARED, JOINED, MATCHED, or used as a map key against each other WITHOUT the documented transform (e.g. `id * 1_000_000_000_000` / `-1000000000000` style offsets, or `-id - 1000000000000`);
(b) a numeric dialog/chat id is converted between the two spaces WITHOUT an explicit, documented conversion function;
(c) the code implicitly assumes the two spaces coincide because the numbers happen to look alike.

Focus your reading on:
- `src/Teleframe/Identity/` (TgUser, TlUserBinding, Bindings, Guards, Channels)
- `src/Teleframe/Handler/` (Update uprate, HandlerMatcher, UpdateDispatcher, EchoEliminator)
- `src/Teleframe/Ingest/` (UpdateIngestor, UpdateRouter, AccountRouteSeeder, RoutingEventGateway, SelfOriginatedClassifier, Queries/)
- `src/Teleframe/Mirror/`
- `src/Laravel/Services/` (RelayAccountsCatalog, RelayActiveAccount, presence/account switching)
- `src/Bot/`
- anything touching `access_hash`, `peer_id`, `chat_id`, `dialog_id`, `user_id`

Start by grepping for the literal constants and the tell-tale arithmetic, e.g.:
`grep -rn "1000000\|1_000_000\|-100\|access_hash\|accessHash\|peer_id\|peerId\|chat_id\|chatId\|dialog_id\|dialogId" src/ --include=*.php`
and by locating any existing id-conversion helper (search for something like `ChatId`, `toChatId`, `peerToChat`, `chatToPeer`, `botToPeer`, `offset`). If a conversion helper EXISTS, that is important: check whether every suspicious site actually routes through it, or whether some site hand-rolls the arithmetic or skips it.

## METHOD — mandatory
- For EVERY finding: quote BOTH the source line and the misuse site, with `file:line`.
- REFUTE each suspicion before reporting it. A refuted suspicion goes in RULES OUT with the EVIDENCE that refuted it (the actual line you read, or the grep that came back empty). Do NOT pad with speculation or vague "could be risky" items.
- Distinguish CONFIRMED (you ran/recomputed it and can show the arithmetic/values) from SUSPECTED (static reasoning only). State confidence honestly.
- Note HONESTLY if the repo ALREADY handles a case correctly — that is a valuable RULES OUT entry. The project may well have gotten this right; do not manufacture a defect.
- Be careful about false-positive patterns: an Eloquent model that stores a Bot API chat id in a column explicitly documented as a bot-api chat id is NOT a finding. A `user_id` that is genuinely a Telegram user id used only against MTProto is NOT a finding. Only report where two SPACES are actually conflated.

## RETURN FORMAT (final message, exact structure)
1. `GROUND TRUTH` — what id-space conventions you found already in the code (with file:line), and whether a conversion helper exists.
2. `FINDINGS` — numbered. Each: severity (CRITICAL/HIGH/MEDIUM/LOW), `file:line`, the defect, a CONCRETE trigger (specific values / a sequence of calls), confidence (CONFIRMED vs SUSPECTED), and the refutation check you ran.
3. `RULES OUT` — suspicions REFUTED, each with the concrete evidence that refuted it.

Be rigorous and concise. Real refuted findings beat a long padded list.

I'll start with a bounded sweep for the literal constants and the tell-tale arithmetic.

Found two strong leads. Let me read `BackfillCommand::resolvePeerArgument` carefully.

Let me actually run the resolver's lookup path in-memory to confirm the id-space behavior.

## GROUND TRUTH

**Id-space conventions already present in the code:**

- **MTProto is the single canonical space for every peer-bearing column.** `src/Schema/Eloquent/PeerShapeTool.php:52-84` normalizes the wire ctor (`peerUser`/`peerChat`/`peerChannel` → 1/2/3 + raw id) and is the only bridge. Every ingest/routing writer I traced routes through it (`UpdateRouter.php:167-176`, `UpdateIngestor.php:571,1182-1188`, `SelfOriginatedClassifier.php:60-61`).
- **The Bot-API spelling is explicitly known and explicitly rejected** as a peer id: `RoutingModeCommand.php:186-190` refuses `--peer-id <= 0` with the message "must be a positive Telegram id".
- **A conversion helper EXISTS — but it is local, not shared.** `BackfillCommand.php:441-455` is the *only* `-100`-stripping helper in the tree:
  ```php
  $digits = substr((string) $rawId, 4); // strip '-100'
  if ($rawId < -1000000000 && $digits !== '' && ctype_digit($digits)) { return (int) $digits; }
  ```
  It is applied at `BackfillCommand.php:539` — at the **head of the mirror-lookup closure**, before every DB read and before the peer array is built. No other class has an equivalent. Grep for a shared `ChatId`/`toChatId`/`peerToChat` helper returned only generated Bot-API method stubs (`src/Bot/Methods/Generated/Bots.php:105` etc.) and an unrelated `UpdateStoredCentrifugoListener::chatId()` (a MTProto-attribute reader).

---

## FINDINGS

### 1. `DialogPeerResolver` cannot resolve ANY Bot-API group/channel chat id — no transform exists
**Severity: HIGH** · **Confidence: CONFIRMED (executed)**

`src/Teleframe/Notify/DialogPeerResolver.php:125` looks the caller's chat up in `$index['ids']`, and that index is keyed at `:178` / `:194` by `$found['id']` — the **raw MTProto id off the `users`/`chats` row**, always positive. The `chat_id` it is asked about is a Bot-API id: the class says so itself at `:18-20` ("The notify core's topic rows carry Bot-API chats (int id or `@username`) because that is all a `Topic::define()` row can hold"). The two never meet: there is no `-100` strip and no sign handling anywhere in the class. `:36-38` explicitly *declines* the transform — "Telegram's `-100…` channel-id convention exists, but hardcoding it would be a second guess at a fact the reply already states" — which inverts the problem: the **reply** is the MTProto side (positive), so the *inbound* Bot-API id is what needs converting.

**Trigger:** `Topic::define('backup', Level::Error, '', chat: -1001232026269)` (supergroup id `1232026269`) → `NotifyService.php:229` → `UserScopeTransport.php:259` `'peer' => $this->peer($params['chat_id'])` → `peer()` (`:367-395`, passes the raw int to the resolver) → `DialogPeerResolver::__invoke` → miss → `NotifyException`. Same for every basic group (`-424242`).

Executed against the real class (index built exactly as `index()` builds it, in-memory):

```
777000           => {"_":"inputPeerUser","user_id":777000,"access_hash":"1122334455667788"}
1232026269       => {"_":"inputPeerChannel","channel_id":1232026269,"access_hash":"99887766554433221100"}
424242           => {"_":"inputPeerChat","chat_id":424242}
-1001232026269   => THROWS: cannot resolve the MTProto peer for chat -1001232026269 — no such id is amo…
-424242          => THROWS: cannot resolve the MTProto peer for chat -424242 — no such id is among the …
```

Mitigating: it fails **loud**, so no misdelivery. Users are unaffected and correct — a Bot API user `chat_id` *is* the MTProto user id, so that match is genuinely right, not coincidental.

**Refutation check I ran:** grepped `src/Teleframe/Notify/` for the helper before concluding. `UserScopeTransport::peer()` was the alternative bypass — read in full (`:367-395`); it does no normalisation, only `is_array($chat)` pass-through. Confirmed no transform exists on the path.

---

### 2. The documented workaround for #1 is unrepresentable through the API
**Severity: MEDIUM** · **Confidence: CONFIRMED (static, types are literal)**

`src/Teleframe/Notify/UserScopeTransport.php:373` tells the operator: *"Inject a peer resolver, **or put a ready InputPeer array on the topic row**."* The second option cannot be expressed. `Topic::__construct` types the target `int|string|null` (`src/Teleframe/Notify/Topic.php:29,34`), `PendingNotify::to(int|string $chat, …)` (`:47`), `NotifyContext::__construct(int|string|null $chat = null, …)` (`:21`). `NotificationSender::send()` documents an array `chat` as reachable only "from a direct caller" (`:151-153`). So an operator following that sentence hits a type error, and the only real remedy is the resolver that finding #1 breaks.

---

### 3. The notify resolver's test fixtures encode the conflated premise
**Severity: MEDIUM** · **Confidence: CONFIRMED (static)**

`tests/Notify/PeerResolverSeamTest.php:38` and `tests/Notify/UserScopeTransportReachabilityTest.php:119` are the **only two fixtures in the entire test tree** with a negative `chats` row id:

```php
['_' => 'chat', 'id' => -1001, 'access_hash' => 55555, 'title' => 'alerts'],
```

and `PeerResolverSeamTest.php:71-74` resolves `-1001` through the resolver and asserts it is `inputPeerChannel` with `channel_id === -1001`. Real MTProto never sends that — the repo's own correct fixtures use positive ids (`tests/Backfill/DialogDiscoveryTest.php:27` `id => 100`, `:36` `id => 9`). The fabricated row is what makes the gate go green: it is the only assertion covering a "supergroup", and it passes only because the fake contradicts Telegram. The sibling reachability test never exercises a numeric Bot-API chat at all — its success path is `chat => '@ops'` (`UserScopeTransportReachabilityTest.php:143`).

**Refutation check:** counted every `'chats'` fixture — 37 total; grepped all of them for a negative id and got exactly these two files.

---

### 4. `HistoryIngestContractTest` pins a Bot-API-spelled channel id as "the shape DialogDiscovery produces"
**Severity: LOW (test-only; no production impact)** · **Confidence: CONFIRMED**

`tests/Laravel/Backfill/HistoryIngestContractTest.php:76-79` declares `CHANNEL_PEER` with `channel_id => -1001234567890` under the comment "The peer shape DialogDiscovery produces (DialogDiscovery.php:170-171)" — but `DialogDiscovery.php:171` produces `['_' => 'inputPeerChannel', 'channel_id' => $id, …]` from `$chats[(int) $chat['id']]` (`:138`), a **positive** MTProto id. Line `:221` then asserts `assertSame(-1001234567890, $onTheWire['channel_id'], 'resolution must not rewrite the id')`, against a stub lookup closure that echoes the id straight back.

Production is the opposite: `BackfillCommand.php:539` `$peerId = $mtprotoPeerId($peerId);` rewrites it to `1232026269` before every DB read and before `:570` builds the peer. So the test's stated invariant contradicts the shipped code, and it can never catch a regression in the `-100` handling it appears to guard. **No production defect here** — the defect is that the guard is wired to a stub that bypasses the transform.

---

## RULES OUT

- **`BackfillCommand::mirrorPeerLookup` — correct.** `:441-455` is the transform; `:539` applies it as the closure's first statement, ahead of the `tf_dialogs` / `tf_chats` / `tf_users_access_hash` reads and ahead of peer construction at `:570`/`:588`/`:612`, so `channel_id` on the wire is positive. I read `:480-620` in full specifically to find an ordering hole; there is none.
- **`RoutingModeCommand` — correct.** `:186-190` rejects any `--peer-id <= 0`, so a Bot-API `-100…` or `-chat` id can never be written into `tg_update_routing.peer_id`. Its `peer_type` 1/2/3 vocabulary is documented in the option help at `:39`.
- **`tg_update_routing.peer_id` / `tf_dialogs.peer_id` / `tf_messages.peer_id` — single space.** Every writer I found derives the pair from the wire ctor via `PeerShapeTool::normalize` (`UpdateRouter.php:173`, `UpdateIngestor.php:571,1182,1188`, `SelfOriginatedClassifier.php:61`, `MirrorIngesterFactory.php:363`). No Bot API source feeds them.
- **Bot API webhook cannot poison the mirror.** `TelegramWebhookController.php:63-69` accepts a Bot-API payload only when `update_id` is present, then dispatches `TelegramUpdateReceived`. Grepping every `TelegramUpdateReceived` consumer in `src/` returned only the event class and `EventDispatcherSink.php:33` (which *produces* it). No `src/` listener writes a webhook payload into a `tf_*` peer column.
- **`Identity/TlUserBinding::tl_user_id` — correct.** Documented as "Stable telegram bigint identity" (`TlUserBinding.php:32`); a Bot API user `chat_id` is by Telegram's design the same number, so `Bindings.php:152-153` matching is genuinely correct, not a coincidence. Its `user_id` is a Laravel PK, never a Telegram id (`:30`).
- **`DialogPeerResolver::peerOf` — correct.** `:240-251` drops a user row with no usable hash rather than sending `access_hash "0"`, and picks `inputPeerChannel` vs `inputPeerChat` from **the collection the row came from**, never the sign of the id (`:211-219`). That is the right discriminator and it is already stated.
- **`UserScopeTransport` never fabricates a peer.** `:382-393` throws unless the resolver returns a non-empty array carrying a `_` constructor key; `:372-380` throws when no resolver is bound.
- **`PeerTarget` / `TelegramVault` / store-backup config — single space.** `TelegramVault.php:157,168,667` takes ids from MTProto `chats` rows and feeds `channel_id` (`:690`); `PeerTarget::inputPeer()` (`PeerTarget.php:88-89`) is `channel_id` + `access_hash`. `config/store-backup.php:130-132` documents `access_hash` as "the access hash that goes with peer_id above" — MTProto pairing, no Bot API domain.
- **Centrifugo per-chat channel — single space.** `UpdateStoredCentrifugoListener.php:25` reads `['chat_id','peer_id','to_id']` off mirror models; all three are MTProto TL fields (`TfUpdateChat.php:13`, `TfUpdatePeer`, `Photo.to_id`). `ChannelNames::accountMessages()` (`:27`) only stringifies it.
- **`Menu` / `CallbackData` / `MenuRouter` — single space by declaration.** `Menu::render()` (`:104-114`) returns a Bot API `inline_keyboard` and binds `$bindChatId` from the host; `MenuRouter.php:61` decodes `$callback['message']['chat']['id']` — Bot API on both sides, symmetric HMAC binding.
- **`RoutingPeerResolver` — single space.** `:63` resolves `tg_update_routing.peer_id` against `tf_users.id` / `tf_chats.id`; all MTProto.
- **No shared conversion helper was missed.** Grep for `toChatId|chatId|toPeer|peerToChat|chatToPeer|botToPeer|normalizeChatId|encodeChatId|decodeChatId` and for `1000000000000|1_000_000_000_000|1000000000` across all of `src/` returned only generated Bot-API method stubs and `BackfillCommand.php:450`. Finding #1 is a genuinely absent helper, not a bypassed one.
