You are lane `v11a-topic-wire`, a READ-ONLY measurement scout for an audit in the repo /home/me/Documents/projects/teleframe (PHP/Laravel MTProto package). Do NOT edit any file. Do NOT run the full test suite. No git add/commit/push. Wrap every command: `timeout -k 5 <secs> <cmd>`.

GOAL: prove, against HEAD, whether "topic-per-log-level" ACTUALLY delivers to the right Telegram topic on BOTH transports, by checking the wire fields the code sends against the protocol declarations that exist IN THIS REPO.

REQUIREMENT (operator verbatim 2026-09-24): "so it can use different topics as different predefined log levels so things are more managed".

FILES: src/Teleframe/Notify/Topic.php, src/Teleframe/Notify/Level.php, src/Teleframe/Notify/BotApiTransport.php, src/Teleframe/Notify/UserScopeTransport.php, src/Teleframe/Notify/NotificationSender.php, src/Teleframe/Notify/NotifyContext.php, src/Teleframe/Notify/DialogPeerResolver.php, and the topic registry seed config src/Laravel/config/notify.php ('topics' rows).

PROTOCOL GROUND TRUTH available locally — use it, do not rely on memory:
- MTProto schema mirror: src/Schema/schema/methods-mtproto.json and src/Schema/schema/sources/*.tl ; grep for `inputReplyToMessage`, `inputReplyTo`, `reply_to` and `top_msg_id`, `reply_to_msg_id`, `reply_to_peer_id`, `msg_id` / `peer` in those files.
- Bot API schema: src/Schema/schema/methods-botapi.json — grep `message_thread_id`, `sendMessage`, `sendDocument`, `reply_to_message_id`.

MEASURE AND ANSWER with file:line or pasted command output:
1. On the MTProto path: which exact constructor and fields are used to address a forum topic? Cite the constructor name and each field with its declared type/flags in the repo's TL/methods json. Then verify: does the code send `InputReplyToMessage` (the declared type of `reply_to:flags.0?InputReplyTo` in messages.sendMessage) or a bare legacy field that the schema does NOT declare on that method? A field silently dropped by the encoder (flags 0, no error) is the defect class to hunt for. Quote the send call site.
2. Same check on the Bot API path: is `message_thread_id` the field used for forum topics, and is it present on every send the module makes (text send AND document send AND any edit)? List every send call site in the two transports with the topic field it passes, or the fact that it passes none.
3. TOPIC REGISTRY: how do the 8 PSR-3 levels map to thread ids 1..8? Is the mapping resolved from config, or hardcoded? Is a per-topic throttle (`throttle_per_hour`) enforced? What happens when a level's topic row is missing or its chat is unconfigured — loud or silent?
4. TARGET KINDS: the operator said it can be "inside a channel using a bot or inside bot session or inside a supergroup managing by the bot". Prove which target kinds are actually reachable on each transport, from config → binding → wire. For a channel (broadcast) target on the MTProto path: does the resolver produce an InputPeerChannel, and does a user account need join/permission? Cite the code and name what is NOT proven.
5. ANY DEFECT provable by reading: a topic field sent that the schema does not declare (silent drop), a topic silently ignored on one transport, a level whose topic resolves to General, a throttle never consulted. Name each with file:line and how to demonstrate.

RULES: verify against the repo's own schema, not memory. Distinguish "the schema declares X" from "the code sends X". Do not run anything that touches a real Telegram account; there are no credentials here anyway. Evidence-dense markdown.

RETURN FORMAT:
## Topic/wire audit
### Findings (numbered: claim → VERDICT HOLDS/REFUTED/PARTIAL/UNPROVEN → file:line or pasted command → why)
### Frictions found
### Commands run (exact, with output)

I'll start by mapping the Notify module and the protocol ground truth in parallel.

This delegated task was interrupted before completion and is now being resumed. Re-read the original task from the earlier messages in this session, assess what has already been done (partial work may exist on disk), continue from where it stopped, and finish the ORIGINAL task. Do not take on any new work beyond that original scope.
Context on why the run was interrupted / resumed: Parent session HTTP 400 canceled the child mid-run; the topic/wire measurement must be finished for the v11-audit evidence file.

Resuming. I have the wire/schema proof chain; let me close the remaining gaps (null-`reply_to` encode, Bot API null param, throttle seed reachability, target-kind reachability bounds, and what the existing tests pin).

All evidence gathered. Here is the audit.

---

# Topic/wire audit

**Repo:** `/home/me/Documents/projects/teleframe` · **HEAD:** `ddd95817a1ab7d9e243487a0d8791f142c9ce32f` · **Mode:** read-only, no credentials, no network, no files edited.

**Which schema file is authoritative — settled first, because three of the code comments get it wrong.** The encoder does *not* read `methods-mtproto.json`. It reads the vendored wire mirror:

`src/Core/MTProto/TL/TLRegistry.php:239`
```php
public const MIRROR_FILES = ['api_full.tl', 'mtproto_full.tl'];
```

`src/Core/MTProto/TL/TLRegistry.php:202-214` states the layer truth plainly (mirror is layer-229 content, wire advertises 227, gap deliberate). So every "what will be encoded" claim must be checked against `src/Schema/schema/sources/api_full.tl`, with `methods-mtproto.json` used as the catalogue cross-check.

---

## Findings

### 1. MTProto topic addressing uses the declared constructor and the declared field name — **VERDICT: HOLDS**

`messages.sendMessage#fef48f62` declares **`reply_to:flags.0?InputReplyTo`** and has **no** `reply_to_msg_id` field.

`src/Schema/schema/methods-mtproto.json:22309` (entry), the `reply_to` param:
```json
{ "name": "reply_to", "type": "InputReplyTo", "flag_word": "flags", "bit": 0,
  "description": "If set, indicates that the message should be sent in reply to the specified message or story. <br>Also used to quote other messages." }
```

The **wire mirror** — the one the encoder loads — `src/Schema/schema/sources/api_full.tl:2439`:
```
messages.sendMessage#fef48f62 flags:# no_webpage:flags.1?true silent:flags.5?true ... peer:InputPeer reply_to:flags.0?InputReplyTo message:string random_id:long reply_markup:flags.2?ReplyMarkup entities:flags.3?Vector<MessageEntity> ... = Updates;
```

The nested constructor the code must use, `api_full.tl:1731`:
```
inputReplyToMessage#3bd4b7c2 flags:# reply_to_msg_id:int top_msg_id:flags.0?int reply_to_peer_id:flags.1?InputPeer quote_text:flags.2?string quote_entities:flags.3?Vector<MessageEntity> quote_offset:flags.4?int monoforum_peer_id:flags.5?InputPeer todo_item_id:flags.6?int poll_option:flags.7?bytes = InputReplyTo;
```

Runtime dump of what `TLRegistry` actually serves (not what a .tl file says):
```
=== TLRegistry signature for messages.sendMessage (reply_to field) ===
  peer         type=InputPeer              flagWord=NULL bit=NULL
  reply_to     type=InputReplyTo           flagWord='flags' bit=0
  message      type=string                 flagWord=NULL bit=NULL
  random_id    type=long                   flagWord=NULL bit=NULL
  entities     type=Vector<MessageEntity>  flagWord='flags' bit=3

=== TLRegistry signature for inputReplyToMessage ===
  flags              type=#              flagWord=NULL bit=NULL
  reply_to_msg_id    type=int            flagWord=NULL bit=NULL
  top_msg_id         type=int            flagWord='flags' bit=0
  reply_to_peer_id   type=InputPeer      flagWord='flags' bit=1
  ...
inputReplyToMessage id = 0x3bd4b7c2
messages.sendMessage  id = 0xfef48f62
messages.sendMedia    id = 0x330e77f
```

**The send call site** — `src/Teleframe/Notify/UserScopeTransport.php:256-276`:
```php
private function sendMessage(object $scope, array $params): array
{
    $wire = [
        'peer' => $this->peer($params['chat_id'] ?? null),
        'message' => (string) ($params['text'] ?? ''),
        'random_id' => $this->randomId($params),
    ];

    $thread = $params['message_thread_id'] ?? null;
    $replyTo = $this->replyTo($thread);
    if ($replyTo !== null) {
        $wire['reply_to'] = $replyTo;
    }
    ...
    return $this->dial($scope, 'messages.sendMessage', $params, $wire);
}
```

**The constructor builder** — `src/Teleframe/Notify/UserScopeTransport.php:351-358`:
```php
private function replyTo(mixed $thread): ?array
{
    if (! is_int($thread) || $thread <= 0) {
        return null;
    }

    return ['_' => 'inputReplyToMessage', 'reply_to_msg_id' => $thread];
}
```

**Byte-level proof that the topic reaches the wire:**
```
=== A) CURRENT code shape: reply_to = inputReplyToMessage{reply_to_msg_id:3} ===
  bytes=44  flags=1  flagsBit0(reply_to)=SET
  reply_to present? YES -> inputReplyToMessage{reply_to_msg_id=3}
```

---

### 2. The "silently dropped field" defect class is real, and the fix is real — **VERDICT: HOLDS (defect confirmed as a class, confirmed fixed in HEAD)**

**The mechanism, from the encoder itself.** `src/Core/MTProto/TL/TLEncoder.php:30-52` walks `$fields` — the fields `TLRegistry::signatureOf()` returned — and never looks at `$args` keys outside that list. There is no leftover/unknown-key check anywhere:

```php
foreach ($fields as $field) {
    $fieldName = $field['name'];
    ...
    if (!array_key_exists($fieldName, $args)) {
        throw new RuntimeException("TLEncoder: missing field '{$fieldName}' for {$constructor}");
    }
    $bin .= self::encodeValue($fieldType, $args[$fieldName]);
}
```

Flag bits are computed in the same declared-field loop (`TLEncoder.php:23-29`), so an **undeclared** key cannot even set its bit.

**Proof — the old shape is a byte-identical no-op:**
```
=== B) THE OLD/BROKEN shape: bare top-level reply_to_msg_id (undeclared on this method) ===
  bytes=32  flags=0  flagsBit0(reply_to)=CLEAR
  reply_to present? NO
  reply_to_msg_id present? NO -- SILENTLY DROPPED
  threw an exception? NO (encodeObject returned normally)
  B is byte-identical to a no-reply send? YES (identical to omitting the topic entirely)
```

That is exactly the defect the brief asks to hunt: a notification aimed at forum topic 3 arriving in General, with every layer reporting success. HEAD does not have it.

**Independently pinned by a committed test, run green at HEAD:**
```
$ vendor/bin/phpunit tests/Notify/UserScopeTopicWireTest.php
PHPUnit 12.5.35 by Sebastian Bergmann and contributors.
Runtime: PHP 8.3.33
.......                                                             7 / 7 (100%)
OK (7 tests, 33 assertions)
```
`tests/Notify/UserScopeTopicWireTest.php:76` asserts the registry declares `reply_to` and knows **no** `reply_to_msg_id` on `sendMessage`; `:182` asserts no field the transport sends is undeclared; `:212` pins the old shape as a silent no-op.

---

### 3. The attachment path carries the topic too — **VERDICT: HOLDS**

`messages.sendMedia#330e77f` declares the identical `reply_to:flags.0?InputReplyTo` (`api_full.tl:2440`; runtime dump confirms `reply_to type=InputReplyTo flagWord='flags' bit=0`).

`src/Teleframe/Notify/UserScopeTransport.php:307-313`:
```php
return $this->dial($scope, 'messages.sendMedia', $params, [
    'peer' => $this->peer($params['chat_id'] ?? null),
    'reply_to' => $this->replyTo($params['message_thread_id'] ?? null),
    'media' => $media,
    'message' => (string) ($params['caption'] ?? ''),
    'random_id' => $this->randomId($params),
]);
```
Note this branch passes `reply_to` **unconditionally**, including `null` — unlike `sendMessage`, which guards at `:266`. That asymmetry is benign, and proven benign:
```
=== E) sendDocument path with reply_to => null (thread 0 / absent) ===
  flags=0 bit0=CLEAR reply_to=ABSENT (null tolerated -> General)
  encoded OK? yes, no exception

=== C) sendMedia with reply_to (attachment path) ===
sendMedia: flags=1 flagsBit0=SET reply_to=inputReplyToMessage{reply_to_msg_id=5}
```
(`TLEncoder.php:37-40` skips a flag-guarded field whose value is `null` — `continue`, no throw.)

---

### 4. Bot API: `message_thread_id` is the right field and is on every send the module makes — **VERDICT: HOLDS** (one residue UNPROVEN)

Declared on both methods, `src/Schema/schema/methods-botapi.json`:
```
=== sendMessage ===   required: ['chat_id', 'text']
   - message_thread_id type= int required= False desc= Unique identifier for the target message thread (topic) of a forum; for forum supergroups
=== sendDocument ===  required: ['chat_id', 'document']
   - message_thread_id type= int required= False desc= Unique identifier for the target message thread (topic) of a forum; for forum supergroups
```

**Every send call site, and the topic field each passes** (exhaustive — `grep` for all dispatch points in `src/Teleframe/Notify/`):

| # | Site | Method | Topic field passed |
|---|---|---|---|
| 1 | `NotificationSender.php:206` | `sendDocument` | `message_thread_id` — built at `:198` |
| 2 | `NotificationSender.php:214` | `sendMessage` | `message_thread_id` — built at `:198` |
| 3 | `UserScopeTransport.php:275` | `messages.sendMessage` | `reply_to` → `inputReplyToMessage` |
| 4 | `UserScopeTransport.php:307` | `messages.sendMedia` | `reply_to` → `inputReplyToMessage` |
| 5 | `BotApiTransport.php:68` | *passthrough* | params verbatim, incl. `message_thread_id` |
| 6 | `BotApiTransport.php:163` | *multipart passthrough* | `$fields = $params` (`:121`), only `mime` unset (`:124`) |

The two params are built **once**, before the branch, so both Bot API sends are structurally guaranteed to carry it — `NotificationSender.php:196-199`:
```php
$params = [
    'chat_id' => $chat,
    'message_thread_id' => $threadId,
];
```

**Edits: vacuous.** There are no `editMessage*` call sites in the module at all — grep for `edit` in `src/Teleframe/Notify/*.php` returns comment prose only. For the record the schema agrees that would be wrong anyway: `editMessageText` and `editMessageCaption` declare `chat_id` + `message_id` and **no** `message_thread_id`.

**UNPROVEN residue:** the key is always present, even when `null`. `src/Bot/Services/BotClient.php:67` does `$request->asJson()->post($url, $params)`, so a topic-less send ships `"message_thread_id":null` in the JSON body. Whether Telegram tolerates an explicit null for an optional int is **not decidable from this repo** — there is no schema artifact for it and no live call to make. Not a proven defect.

---

### 5. The 8 PSR-3 levels → thread ids 1..8 is **hardcoded twice**, config wins — **VERDICT: PARTIAL**

**Source A — code constants**, `src/Teleframe/Notify/Topic.php:43-50`:
```php
new self('app.debug', Level::Debug, 'debug-level logging (forum thread 1)', null, 1),
new self('app.info', Level::Info, 'info-level logging (forum thread 2)', null, 2),
new self('app.notice', Level::Notice, 'notice-level logging (forum thread 3)', null, 3),
new self('app.warning', Level::Warning, 'warning-level logging (forum thread 4)', null, 4),
new self('app.error', Level::Error, 'error-level logging (forum thread 5)', null, 5),
new self('app.critical', Level::Critical, 'critical-level logging (forum thread 6)', null, 6),
new self('app.alert', Level::Alert, 'alert-level logging (forum thread 7)', null, 7),
new self('app.emergency', Level::Emergency, 'emergency-level logging (forum thread 8)', null, 8),
```

**Source B — config seeds**, `src/Laravel/config/notify.php:289-296`:
```php
['name' => 'app.debug', 'level' => 'debug', 'thread_id' => 1],
['name' => 'app.info', 'level' => 'info', 'thread_id' => 2],
...
['name' => 'app.emergency', 'level' => 'emergency', 'thread_id' => 8],
```

**Merge, config over code** — `src/Laravel/NotifyServiceProvider.php:256-269` starts from `Topic::defaults()` and `define()`s each config row over it. So in a Laravel host **config is authoritative**; the `Topic.php` copy is dead there and live for a plain-PHP host.

**Resolution chain, config → binding → wire:**
`Level::defaultTopic()` (`Level.php:52-55`) → `'app.'.$level` → `NotifyService::log()` picks the topic at `:128-130` → registry row → `threadId()` (`Topic.php:126-129`) → written into the job target at `NotifyService.php:476` → re-read at `:330` (`targetThread($job) ?? $def->threadId()`) → `NotificationSender.php:193` → `$params['message_thread_id']` → transport.

Not hardcoded *in the routing sense* — it is config-resolved — but the shipped value is duplicated with no single source of truth, and a host that edits only one of the two gets a silent difference between its Laravel and plain-PHP paths.

---

### 6. The per-topic throttle is enforced **in code but never reached from the shipped config** — **VERDICT: PARTIAL (this is a defect)**

`src/Teleframe/Notify/NotifyService.php:601-619`, verbatim:
```php
// 3. the topic's own hourly budget: the row's throttle_per_hour is
//    the operator's decision, the table's topic_budget row is the
//    premium-raised ceiling — the lower of the two governs.
$budget = $def->throttlePerHour();
if ($budget !== null && $budget > 0) {
    $key = 'topic:'.$topic;
    $count = $this->hits($key, 3600, $now) + 1;
    $ceiling = min($budget, $this->checker->checkRate($count, $status, 'topic_budget')->effective());

    if ($count > $ceiling) {
        $this->applyRateVerdict(CapabilityCheckResult::refuse(...));
    }

    $this->record($key, $now);
}
```

**The defect:** the `topic_budget` consultation is *inside* the `throttlePerHour !== null` guard. Neither source of seed rows supplies one:

- `src/Laravel/config/notify.php:289-299` — all 11 rows carry only `name` / `level` / `thread_id`. **No `throttle_per_hour` key anywhere.**
- `src/Teleframe/Notify/Topic.php:43-53` — `new self(...)` calls stop at the 5th argument (`$threadId`); `$throttlePerHour` defaults to `null` (`Topic.php:36`).

⇒ With the shipped configuration, **`$budget` is `null` for every topic, so no per-topic hourly budget is enforced at all** — neither the operator's row nor the capability-table's `topic_budget` (`CapabilityTable.php:121`, `base => 60 msg/h × 4.5 premium`), because that is only read on line 608 inside the guard. What *does* fire is `send_rate` (30/s) at `:590` and `per_chat_rate` (1/s) at `:596`.

**How to demonstrate the fix in one step:** add `'throttle_per_hour' => N` to any config row and the branch activates. `tests/Notify/NotifyCapabilityGuardrailTest.php:208-225` already does exactly that (`define('app.info', …, '@ops', 2, throttlePerHour: 2)`) and asserts refusal — so the mechanism is proven; only the default is inert.

---

### 7. Missing topic row / unconfigured chat → **loud, not silent** — **VERDICT: HOLDS**

Four independent gates, all `NotifyException`:

- `NotifyService.php:199-201` (direct send) — `throw new NotifyException('unknown topic "'.$topic.'"');`
- `NotifyService.php:279-281` (queue consumer) — same
- `NotifyService.php:455-457` (enqueue) — same
- `NotifyService.php:205-206`, `292-294`, `461-463` — `'… no target chat on the topic row or the send'`

Note `Topic::resolve()` (`Topic.php:77-80`) *is* total and returns a synthetic row for an unknown name — but it is **not** on the send path. The loud gate is the `isset($rows[$topic])` checks above. The totality exists so plain-PHP construction cannot throw; delivery still refuses.

---

### 8. Target kinds reachable per transport — **VERDICT: Bot API HOLDS / MTProto PARTIAL**

**Bot API path — all three operator-named kinds reachable.** `chat_id` is declared `int`, described as *"Unique identifier for the target chat or username of the target bot, supergroup or channel"* (`methods-botapi.json`, `sendMessage.params`). `BotApiTransport` is a verbatim passthrough (`:68`, `:163`), so whatever kind the config names goes out unchanged. The transport itself is the "bot session". Telegram-side membership/admin requirements are **UNPROVEN here** — no artifact in this repo declares them, and I made no live call.

**MTProto path — a channel (broadcast) target does produce an `InputPeerChannel`.** `src/Teleframe/Notify/DialogPeerResolver.php:224-252`:
```php
if ($collection === 'user') {
    return $usableHash
        ? ['id' => (int) $id, 'peer' => InputPeer::user((int) $id, $hash)]
        : null;
}

return [
    'id' => (int) $id,
    'peer' => $usableHash
        ? InputPeer::channel((int) $id, $hash)
        : InputPeer::chat((int) $id),
];
```
All three constructors are declared in the wire mirror — `api_full.tl:14-16`:
```
inputPeerChat#35a95cb9 chat_id:long = InputPeer;
inputPeerUser#dde8a54c user_id:long access_hash:long = InputPeer;
inputPeerChannel#27bcbbfc channel_id:long access_hash:long = InputPeer;
```
**But there is a hard reachability bound:** the peer only resolves if the chat appears in **one** `messages.getDialogs` page — `DialogPeerResolver.php:149-158` with `dialog_limit` defaulting to **200** (`src/Laravel/config/notify.php:75`). Outside that window the send throws `NotifyException` (`:127-130`). So a broadcast channel the account has joined but which sits beyond the first 200 dialogs is **unreachable** unless the operator raises the limit.

**Named as NOT proven:**
- Whether a *user* account may post in a broadcast channel, and with what rights. `messages.sendMessage`'s declared error set (`methods-mtproto.json`) contains `CHANNEL_PRIVATE`, `CHAT_ADMIN_REQUIRED`, `USER_BANNED_IN_CHANNEL`, `CHANNEL_INVALID` — these establish that Telegram *can* refuse a user send, not which role suffices. The module contains no permission probe and `CapabilityTable` has no membership row.
- `messages.getDialogs` returning the channel's `access_hash` for a broadcast channel at all (the resolver only accepts `access_hash !== 0`).
- That the resolver's memoised hash stays valid — `DialogPeerResolver.php:56-62` states the hashes go stale on some events, which surfaces as a Telegram-side `PEER_ID_INVALID`, not a misdelivery.

---

### 9. The two transports diverge on the same config row when the target is **not a forum** — **VERDICT: PARTIAL (provable, unguarded)**

`UserScopeTransport.php:351-358` casts the Bot API thread id straight into `reply_to_msg_id`. There is no root-service-message lookup anywhere in `src/Teleframe/Notify/` — the int is used verbatim as a **message id**:

```
=== F) flat (non-forum) chat + thread_id 1..8 ===
  flat chat + thread 5 -> reply_to=inputReplyToMessage{reply_to_msg_id=5}
  => MTProto REPLIES TO MESSAGE 5 in that chat; the Bot API would not accept a thread id there
```

So for a flat supergroup / private chat / channel, `thread_id = 5` means "General, ignore the topic" on Bot API and "reply to message 5" on MTProto. The comment at `:337-339` (*"For a forum supergroup the topic id IS the id of the topic's root service message"*) is the load-bearing assumption, and **no code verifies it or resolves the root id**.

Not a silent drop — the message is delivered — but a silent *misdelivery* class the module never guards, and it is reachable from the shipped seed rows, which carry `thread_id` on all 8 level topics with no forum-ness check.

---

### 10. The fix's own reasoning cites the wrong schema file — **VERDICT: HOLDS (minor)**

`UserScopeTransport.php:322-323` cites `schema/sources/api.tl:2495` as the declaration that justifies the fix. The encoder loads `api_full.tl` (`TLRegistry.php:239`). Both happen to agree here — `api.tl:2495` and `api_full.tl:2439` both declare `reply_to:flags.0?InputReplyTo` — so the conclusion survives, but the citation points at the catalogue rather than the artefact the claim is about, in a comment whose entire purpose is to prove what the encoder will do.

The same mislabel is baked into every assertion message in `tests/Notify/UserScopeTopicWireTest.php` (`:78`, `:82`, `:92`, `:93`, `:171` all say `api.tl:NNNN`), so a future layer re-snapshot will make the tests' own diagnostics lie.

---

### 11. The fix comment claims four `InputReplyTo` variants; the shipped registry has three — **VERDICT: HOLDS (minor)**

`UserScopeTransport.php:334-345` enumerates four variants "in the shipped schema", including:
```
- `inputReplyToEphemeralMessage#4119b95e id:int` — an ephemeral-chat
  service id, not a topic.
```

`api_full.tl:1731-1733` — the mirror the encoder actually loads — declares only three:
```
inputReplyToMessage#3bd4b7c2 ...
inputReplyToStory#5881323a ...
inputReplyToMonoForum#69d66c45 ...
```
(`inputReplyToEphemeralMessage` appears only in `api.tl:1737`, the catalogue the encoder does not read.)

Runtime confirmation:
```
inputReplyToEphemeralMessage: InvalidArgumentException -- TLRegistry: unknown constructor 'inputReplyToEphemeralMessage'
```

Behaviourally harmless — the variant actually chosen, `inputReplyToMessage`, exists in both files. But it is a false claim about the shipped registry, sitting in the comment that justifies the whole fix.

---

### 12. Budgets are checked at enqueue and at direct send, not in the queue consumer — **VERDICT: UNPROVEN (minor, flagged not asserted)**

`guardBudgets` has exactly two call sites — `NotifyService.php:229` (direct `send()`) and `:465` (`enqueue()`). It is **not** called in `handle()` (`:273-402`). Every producer routes through one of the two, so normal traffic is counted once; but a job replayed from the dead-letter stream would re-send with no budget check. No artifact in the repo shows a DL replay path that bypasses `enqueue()`, so I am not calling this a defect.

---

## Frictions found

1. **Duplicated source of truth for the level→thread mapping.** `Topic.php:43-50` and `notify.php:289-296` both hardcode 1..8. A host editing one gets divergent behaviour between its Laravel and plain-PHP paths, with nothing warning. The merge order (`NotifyServiceProvider.php:256-269`) is config-wins, but the code copy is never reconciled against it.
2. **A shipped enforcement branch is dead by default.** The per-topic hourly budget — the operator's explicit "so things are more managed" control — is gated on a config key no shipped row sets, and the capability-table ceiling it was meant to be clamped by is inside the same gate (`NotifyService.php:604-619`). Out of the box there is no per-topic hourly limit at all. The row exists in the CLI table (`teleframe:notify topics`, `NotifyCommand.php:121`) and is honoured by nothing.
3. **Reasoning that justifies a fix cites the wrong artifact.** Findings 10 and 11 combined: the comment that documents *why* the nested-constructor shape is required points at `api.tl` (catalogue) rather than `api_full.tl` (the mirror the encoder loads), and enumerates a variant set that the shipped registry does not have. The fix is correct; its stated derivation is not checkable against the thing it is about.
4. **The "topic id == root service message id" equivalence is assumed, never resolved.** Finding 9. A host with a non-forum supergroup configured, or with forum ids that do not coincide with root message ids, gets a reply-to-nothing-shaped send that succeeds.
5. **No test pins the 1..8 mapping end-to-end.** The *transports* are well covered (`UserScopeTopicWireTest`, 7 green; `UserScopeSenderTest:97` asserts Bot API params never leak onto the MTProto wire). The level→thread *seeding* is covered only incidentally — `NotifyServiceProviderTest:100` (thread 2) and `ExceptionReporterWiringTest:138` (thread 5). A mapping that drifted to 1..8 permuted would not be caught by any assertion naming a level.

---

## Commands run

```bash
$ timeout -k 5 30 git -C /home/me/Documents/projects/teleframe rev-parse HEAD
ddd95817a1ab7d9e243487a0d8791f142c9ce32f

$ timeout -k 5 30 grep -n "messages.sendMessage\|^inputReplyTo\|messages.sendMedia" src/Schema/schema/sources/*.tl
src/Schema/schema/sources/api_full.tl:1731:inputReplyToMessage#3bd4b7c2 flags:# reply_to_msg_id:int top_msg_id:flags.0?int reply_to_peer_id:flags.1?InputPeer quote_text:flags.2?string quote_entities:flags.3?Vector<MessageEntity> quote_offset:flags.4?int monoforum_peer_id:flags.5?InputPeer todo_item_id:flags.6?int poll_option:flags.7?bytes = InputReplyTo;
src/Schema/schema/sources/api_full.tl:1732:inputReplyToStory#5881323a peer:InputPeer story_id:int = InputReplyTo;
src/Schema/schema/sources/api_full.tl:1733:inputReplyToMonoForum#69d66c45 monoforum_peer_id:InputPeer = InputReplyTo;
src/Schema/schema/sources/api_full.tl:2439:messages.sendMessage#fef48f62 flags:# ... peer:InputPeer reply_to:flags.0?InputReplyTo message:string random_id:long reply_markup:flags.2?ReplyMarkup entities:flags.3?Vector<MessageEntity> ... = Updates;
src/Schema/schema/sources/api_full.tl:2440:messages.sendMedia#330e77f flags:# ... peer:InputPeer reply_to:flags.0?InputReplyTo media:InputMedia message:string random_id:long ... = Updates;
src/Schema/schema/sources/api.tl:1734:inputReplyToMessage#3bd4b7c2 ...
src/Schema/schema/sources/api.tl:1737:inputReplyToEphemeralMessage#4119b95e id:int = InputReplyTo;
src/Schema/schema/sources/api.tl:2495:messages.sendMessage#fef48f62 ...
src/Schema/schema/sources/api.tl:2496:messages.sendMedia#330e77f ...

$ timeout -k 5 60 sed -n '22309,22480p' src/Schema/schema/methods-mtproto.json
        "messages.sendMessage": {
            "id": "0xfef48f62",
            ...
                { "name": "reply_to", "type": "InputReplyTo", "flag_word": "flags", "bit": 0, ... }
            "return": "Updates",
            "errors": [ ... CHANNEL_PRIVATE, CHAT_ADMIN_REQUIRED, USER_BANNED_IN_CHANNEL, CHAT_WRITE_FORBIDDEN, TOPIC_DELETED, TOPIC_CLOSED, ... ]

$ timeout -k 5 60 python3 -c "... methods-botapi.json param dump ..."
=== sendMessage ===   required: ['chat_id', 'text']
   - chat_id type= int required= True desc= Unique identifier for the target chat or username of the target bot, supergroup or channel
   - message_thread_id type= int required= False desc= Unique identifier for the target message thread (topic) of a forum; for forum supergroups
   - text type= string required= True
=== sendDocument ===  required: ['chat_id', 'document']
   - message_thread_id type= int required= False desc= Unique identifier for the target message thread (topic) of a forum; for forum supergroups
=== editMessageText ===
   - chat_id / message_id / text        (NO message_thread_id declared)
=== editMessageCaption ===
   - chat_id / message_id / caption     (NO message_thread_id declared)
=== sendChatAction ===
   - message_thread_id type= int required= False

$ timeout -k 5 60 python3 -c "... sendMessage declared error set ..."
  CHANNEL_PRIVATE
  CHAT_ADMIN_REQUIRED
  CHAT_WRITE_FORBIDDEN
  USER_BANNED_IN_CHANNEL
  CHANNEL_INVALID
  PEER_ID_INVALID
  TOPIC_DELETED
  TOPIC_CLOSED
  CHAT_RESTRICTED
  SEND_AS_PEER_INVALID

$ timeout -k 5 30 grep -n "MIRROR_FILES" src/Core/MTProto/TL/TLRegistry.php
239:    public const MIRROR_FILES = ['api_full.tl', 'mtproto_full.tl'];

$ timeout -k 5 30 grep -n "^inputPeerChannel\|^inputPeerChat\|^inputPeerUser" src/Schema/schema/sources/api_full.tl
14:inputPeerChat#35a95cb9 chat_id:long = InputPeer;
15:inputPeerUser#dde8a54c user_id:long access_hash:long = InputPeer;
16:inputPeerChannel#27bcbbfc channel_id:long access_hash:long = InputPeer;

$ timeout -k 5 120 php probe.php     # TLEncoder/TLRegistry/TLDecoder round trips
=== TLRegistry signature for messages.sendMessage (reply_to field) ===
  peer         type=InputPeer              flagWord=NULL bit=NULL
  reply_to     type=InputReplyTo           flagWord='flags' bit=0
  message      type=string                 flagWord=NULL bit=NULL
  random_id    type=long                   flagWord=NULL bit=NULL
  entities     type=Vector<MessageEntity>  flagWord='flags' bit=3
=== TLRegistry signature for inputReplyToMessage ===
  flags              type=#              flagWord=NULL bit=NULL
  reply_to_msg_id    type=int            flagWord=NULL bit=NULL
  top_msg_id         type=int            flagWord='flags' bit=0
  reply_to_peer_id   type=InputPeer      flagWord='flags' bit=1
  quote_text         type=string         flagWord='flags' bit=2
  quote_entities     type=Vector<MessageEntity> flagWord='flags' bit=3
  quote_offset       type=int            flagWord='flags' bit=4
  monoforum_peer_id  type=InputPeer      flagWord='flags' bit=5
  todo_item_id       type=int            flagWord='flags' bit=6
  poll_option        type=bytes           flagWord='flags' bit=7
=== sendMedia reply_to ===
  reply_to     type=InputReplyTo           flagWord='flags' bit=0
  media        type=InputMedia             flagWord=NULL bit=NULL
  message      type=string                 flagWord=NULL bit=NULL

=== A) CURRENT code shape: reply_to = inputReplyToMessage{reply_to_msg_id:3} ===
  bytes=44  flags=1  flagsBit0(reply_to)=SET
  reply_to present? YES -> inputReplyToMessage{reply_to_msg_id=3}

=== B) THE OLD/BROKEN shape: bare top-level reply_to_msg_id (undeclared on this method) ===
  bytes=32  flags=0  flagsBit0(reply_to)=CLEAR
  reply_to present? NO
  reply_to_msg_id present? NO -- SILENTLY DROPPED
  threw an exception? NO (encodeObject returned normally)
  B is byte-identical to a no-reply send? YES (identical to omitting the topic entirely)

$ timeout -k 5 120 php probeC.php
sendMedia: flags=1 flagsBit0=SET reply_to=inputReplyToMessage{reply_to_msg_id=5}
inputReplyToMessage id = 0x3bd4b7c2
messages.sendMessage  id = 0xfef48f62
messages.sendMedia    id = 0x330e77f
inputPeerChannel      id = 0x27bcbbfc
inputReplyToEphemeralMessage: InvalidArgumentException -- TLRegistry: unknown constructor 'inputReplyToEphemeralMessage'

$ timeout -k 5 120 php probeD.php
=== E) sendDocument path with reply_to => null (thread 0 / absent) ===
  flags=0 bit0=CLEAR reply_to=ABSENT (null tolerated -> General)
  encoded OK? yes, no exception

=== F) flat (non-forum) chat + thread_id 1..8 ===
  flat chat + thread 5 -> reply_to=inputReplyToMessage{reply_to_msg_id=5}
  => MTProto REPLIES TO MESSAGE 5 in that chat; the Bot API would not accept a thread id there

$ timeout -k 5 180 vendor/bin/phpunit tests/Notify/UserScopeTopicWireTest.php
PHPUnit 12.5.35 by Sebastian Bergmann and contributors.
Runtime: PHP 8.3.33
Configuration: /home/me/Documents/projects/teleframe/phpunit.xml.dist
.......                                                             7 / 7 (100%)
Time: 00:00.031, Memory: 36.50 MB
OK (7 tests, 33 assertions)

$ timeout -k 5 60 grep -rn "policy)(\|->call(\|scope->call(" src/Teleframe/Notify/
src/Teleframe/Notify/MtProtoDocumentUploader.php:172:            $this->scope->scope()->call($method, $params);
src/Teleframe/Notify/NotificationSender.php:124:        return $this->transport->call($method, $params);
src/Teleframe/Notify/NotificationSender.php:206:                $response = ($this->policy)('sendDocument', $params);
src/Teleframe/Notify/NotificationSender.php:214:                $response = ($this->policy)('sendMessage', $params);
src/Teleframe/Notify/BotApiTransport.php:68:        return $this->bot->call($method, $params);
src/Teleframe/Notify/DialogPeerResolver.php:152:            $dialogs = $scope->call('messages.getDialogs', [ ... ]);
src/Teleframe/Notify/UserScopeTransport.php:457:            $result = $scope->call($method, $wire);

$ timeout -k 5 60 grep -rn "message_thread_id" tests/
tests/Notify/ExceptionReporterWiringTest.php:138:            self::assertSame(5, $bot->calls[0]['params']['message_thread_id'], 'app.error thread');
tests/Notify/UserScopeSenderTest.php:97:            self::assertArrayNotHasKey('message_thread_id', $params, 'bot-api params never leak onto the wire');
tests/Notify/UserScopeSenderTest.php:323:            self::assertSame(3, $bot->calls[0]['params']['message_thread_id']);
tests/Notify/PendingNotifyNotifyServiceTest.php:223:            self::assertSame(2, $params['message_thread_id']);
tests/Notify/UserScopeTopicWireTest.php:336:            $params['message_thread_id'] = $thread;
tests/Notify/NotifyServiceProviderTest.php:100:            self::assertSame(2, $bot->calls[0]['params']['message_thread_id']);

$ timeout -k 5 60 grep -n "guardBudgets" src/Teleframe/Notify/NotifyService.php
71:     *                                        = per-process counters (see guardBudgets()).
186:     *   5. `guardBudgets()` — send_rate / per_chat_rate / topic_budget.
229:        $this->guardBudgets($topic, $def, $status);
465:        $this->guardBudgets($topic, $def, PremiumStatus::fromBool($premium));
584:    private function guardBudgets(string $topic, Topic $def, PremiumStatus $status): void

$ timeout -k 5 30 sed -n '601,620p' src/Teleframe/Notify/NotifyService.php
        $budget = $def->throttlePerHour();
        if ($budget !== null && $budget > 0) {
            $key = 'topic:'.$topic;
            $count = $this->hits($key, 3600, $now) + 1;
            $ceiling = min($budget, $this->checker->checkRate($count, $status, 'topic_budget')->effective());
            ...

$ timeout -k 5 30 grep -n "topic_budget" src/Teleframe/Notify/CapabilityTable.php
121:        'topic_budget' => ['feature' => 'topic_budget', 'base' => 60, 'unit' => 'msg/h', 'premiumMultiplier' => 4.5],

$ timeout -k 5 60 grep -rn "throttlePerHour\|throttle_per_hour" src/ tests/
src/Laravel/NotifyServiceProvider.php:267:                    throttlePerHour: isset($row['throttle_per_hour']) ? (int) $row['throttle_per_hour'] : ($row['throttle'] ?? null),
src/Teleframe/Notify/Topic.php:36/69/71/131/151
src/Teleframe/Notify/NotifyCommand.php:121:            $this->table(['name','level','description','chat','thread_id','throttle_per_hour'], ...)
src/Teleframe/Notify/NotifyService.php:604:            $budget = $def->throttlePerHour();
tests/Notify/NotifyCapabilityGuardrailTest.php:208:            $registry = Topic::defaults()->define('app.info', Level::Info, '', '@ops', 2, throttlePerHour: 2);

$ timeout -k 5 30 sed -n '69,90p' src/Laravel/config/notify.php
    'transport' => env('TELEFRAME_NOTIFY_TRANSPORT', 'bot'),
    'user_scope' => [
        /* How many dialogs the peer resolver reads when it needs an
           access_hash. A topic row's chat must be inside this window; raise
           it for an account with a long dialog list. */
        'dialog_limit' => (int) env('TELEFRAME_NOTIFY_USER_SCOPE_DIALOG_LIMIT', 200),
    ],

$ timeout -k 5 30 grep -n "asJson\|public function call" src/Bot/Services/BotClient.php
43:    public function call(string $method, array $params = []): array
67:        $response = $request->asJson()->post($url, $params);
```

Probe scripts written to `/tmp/codeg-acp/43502-fcbd5506/opencode/tf/` (outside the workspace). No file in the repo was created, modified, or deleted; no git write command was run; no network call left the machine.
