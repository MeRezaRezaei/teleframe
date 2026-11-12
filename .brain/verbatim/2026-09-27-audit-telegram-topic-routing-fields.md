READ-ONLY analysis in the repo /home/me/Documents/projects/teleframe (branch main). Another agent is working in this tree: DO NOT modify/create/delete ANY file, DO NOT run any git command that writes, DO NOT run phpunit / composer verify / test suites. Every bash command MUST be bounded with `timeout -k 5 <secs> <cmd>`. grep, glob and file reads are fine.

You are a sub-agent at LEVEL 2. You do EXACTLY the narrow task below and nothing else. Do NOT re-plan, do NOT widen scope, do NOT spawn further subagents (you are a leaf for this task).

CONTEXT: Commit d88e970c fixed src/Teleframe/Notify/UserScopeTransport.php so MTProto user-scope forum-topic notifications use the declared field `reply_to:flags.0?InputReplyTo` with an `inputReplyToMessage{reply_to_msg_id}` object, instead of sending a bare, undeclared `reply_to_msg_id` on `messages.sendMessage` (which was SILENTLY DROPPED by the codec: no exception, no log, so forum-topic notifications landed in the "General" topic).

YOUR TASK — find any OTHER remaining instance of the same "silent-drop" class of defect, i.e. any OTHER place in src/ that sets a Telegram send parameter in a way that the TL/Bot-API schema does not declare under that name, OR that sets `message_thread_id` / `reply_to_msg_id` on a teleframe send path without honouring the declared nesting, OR that would silently lose a forum-topic routing.

Specifically investigate, and report file:line for every finding:

1. All files in src/Teleframe/Notify/ (there are ~32: NotificationSender.php, BotApiTransport.php, UserScopeTransport.php, NotifyService.php, Topic.php, DialogPeerResolver.php, AmqpNotificationQueue.php, MtProtoDocumentUploader.php, LazyUserScope.php, PendingNotify.php, RateLimitPolicy.php, NotifyCommand.php, etc). For each, determine whether it sets `message_thread_id`, `reply_to_msg_id`, `reply_to`, or any reply/thread field, and whether the value it puts there matches the declared schema shape.
2. The Bot API send path: does anything construct a Bot-API call with `reply_to_message_id` / `message_thread_id` / `reply_parameters`? Check src/Bot/, src/Laravel/Services/, and the sendMessage/sendDocument/sendMedia method definitions. Confirm whether `message_thread_id` is a genuinely declared Bot API field (it is, per src/Schema/schema/methods-botapi.json and the botapi spec in src/Schema/schema/sources/botapi-spec.json) — i.e. is the BOT path correct and NOT part of this bug class?
3. Any OTHER MTProto user-scope / user-account send path in src/ that sends a message and could need topic routing: check src/Core/Services/UserAccountScope.php (its docblock at line 77 mentions a `reply_to_msg_id` option — read it and see whether the option is actually applied to the call, and whether it is applied in a schema-valid way or is the same bare-field bug), src/Teleframe/Control/ (RelayTerminal, RelayFrameDialBridge, AccountRelay — anything that sends), and any other place calling messages.sendMessage / messages.sendMedia.
4. Read the TL declaration to confirm the ground truth, and cite it: `inputReplyToMessage#3bd4b7c2 flags:# reply_to_msg_id:int top_msg_id:flags.0?int ...` (see src/Schema/schema/sources/api.tl:1734 and src/Core/MTProto/TL/Schema/UserScopeSchema.php:254), and the `messages.sendMessage` declaration showing the field is `reply_to:flags.0?InputReplyTo` (not a bare `reply_to_msg_id`) — find its exact file:line. Also find what UserScopeTransport.php's own docblock cites as the sendMessage declaration line (it mentions `schema/sources/api.tl:2495` — verify whether that citation is still ACCURATE, i.e. does api.tl:2495 actually contain the messages.sendMessage declaration? if the file has shifted, that is a stale/false doc claim worth reporting).

KEY GROUND TRUTH for judging "silently dropped": the codec drops any key the declared constructor does not define. A bare `reply_to_msg_id` on `messages.sendMessage` is NOT a declared field, so it is dropped with no error. `top_msg_id` is OPTIONAL (`flags.0?int`) and being unset is a deliberate, documented decision — do NOT report the deliberate `top_msg_id` omission as a bug, but DO report any other undeclared field name.

DELIVERABLE — be concise, evidence-first. For each finding report: `file:line` — what the code does — whether it is a REAL defect (undeclared field / silently dropped) or FALSE-POSITIVE (correctly declared, or a deliberate documented limit). Quote the relevant line(s) verbatim (short). If you find no other real defect, say so plainly and list the paths you checked so the coverage is visible. Do not run any test suite. Do not modify anything.

I'll start by examining the Notify directory and the TL ground truth.

Now let me read the key files in parallel.

Key candidate found. Now let me verify the api.tl citations and check for callers.

`api.tl:2495` citation is accurate. Now checking AppRuntime (the V1.6 path) and the Bot API side.

Checking the uploader's params against the upload declarations — same silent-drop class.

Coverage complete. Findings below.

## VERDICT: one real defect of the same class remains (`UserAccountScope`), plus one stale doc that re-teaches the bug.

### Ground truth (confirmed)

| Fact | Citation | Status |
|---|---|---|
| `inputReplyToMessage#3bd4b7c2 flags:# reply_to_msg_id:int top_msg_id:flags.0?int …` | `src/Schema/schema/sources/api.tl:1734`; mirrored `src/Core/MTProto/TL/Schema/UserScopeSchema.php:254` | ✅ |
| `messages.sendMessage#fef48f62 … peer:InputPeer reply_to:flags.0?InputReplyTo message:string random_id:long …` — **no** `reply_to_msg_id` | `src/Schema/schema/sources/api.tl:2495`; mirrored `UserScopeSchema.php:450` | ✅ |
| `messages.sendMedia#330e77f … peer:InputPeer reply_to:flags.0?InputReplyTo media:InputMedia …` | `src/Schema/schema/sources/api.tl:2496`; mirrored `UserScopeSchema.php:449` | ✅ |
| Codec ignores undeclared keys: `TLEncoder::encodeObject` iterates only `TLRegistry::signatureOf(...)->fields` (`src/Core/MTProto/TL/TLEncoder.php:15,23,30`); a flag field with the key absent hits `continue // bit clear` at `:38` — no throw, no log. | `:12-42` | ✅ |

**Task item 4 — citation check: `UserScopeTransport.php:299`'s `schema/sources/api.tl:2495` is ACCURATE.** Line 2495 is verbatim the `messages.sendMessage#fef48f62` declaration. No stale claim there; `api.tl:1734` is also accurate.

---

### FINDING 1 — REAL DEFECT (same class, still live): `src/Core/Services/UserAccountScope.php:77` + `:83-90`

```php
77:     * @param  array<string, mixed>  $options  Optional settings (entities, reply_to_msg_id, schedule_date)
...
85:         return $this->call('messages.sendMessage', array_merge([
86:             'peer' => $this->normalizePeer($peer),
87:             'message' => $text,
88:             'random_id' => random_int(1, PHP_INT_MAX),
89:         ], $options));
```

`$options` is merged **verbatim** onto `messages.sendMessage`. The docblock names `reply_to_msg_id` as a supported option — that key is **undeclared** (api.tl:2495), so the codec drops it, `flags.0` is never set, no exception, no log. Identical mechanism and identical outcome to the bug `d88e970c` fixed. `entities` and `schedule_date` in that same docblock *are* declared, so the line is partly right — which makes the one wrong name harder to spot.

`git show --stat d88e970c` = `UserScopeTransport.php` + 3 test files only. `UserAccountScope` was never touched. It is the **only remaining place in `src/` that still documents and accepts the bare name.**

**Reachability (honest scoping):** no in-tree caller passes it today. `src/Teleframe/App/AppRuntime.php:191` is the live forwarder — `$scope->sendMessage($peer, $text, $options)` — and `grep -rn -- '->answer('` returns **only the definition at `AppRuntime.php:175`**, so nothing in `src/` exercises it. `AppRuntime::answer()`'s docblock (`:160-181`) has **no `@param $options` at all** (verified), so nothing warns a caller either. This is a **live API-shaped trap for any host/app that follows the documented contract**, not an in-tree misdelivery today.

### FINDING 2 — REAL DEFECT (same class, latent): `src/Core/Services/UserAccountScope.php:104-112`

```php
104:     public function sendMedia(int|string|array $peer, array $media, string $message = '', array $options = []): array
105:     {
106:         return $this->call('messages.sendMedia', array_merge([
...
111:         ], $options));
```

Same unvalidated passthrough onto `messages.sendMedia`, whose reply field is also `reply_to:flags.0?InputReplyTo` (api.tl:2496). Its docblock (`:98`) is bare `@param array<string, mixed> $options` with no field list, so it makes **no false claim** — lower severity than #1, same unvalidated surface. Together, #1 and #2 are the only `messages.send*` call sites in `src/` that merge caller options unfiltered (all others: `UserAccountScope.php:129` `sendReaction`, `:203` `searchMessages` — options merge onto constructors whose signatures are never topic-bearing).

### FINDING 3 — STALE DOC (false claim, re-teaches the bug): `src/Teleframe/Notify/NotificationTransportContract.php:25`

```php
24:  * place that knows the difference between `chat_id`/`message_thread_id`
25:  * and MTProto's `peer`/`reply_to_msg_id`. An MTProto transport that
```

Names the MTProto field `reply_to_msg_id`. **False** — it is `reply_to:flags.0?InputReplyTo`; `reply_to_msg_id` is one level down (api.tl:1734). No code behaviour, but this is the interface doc every transport implementor reads, and it is the exact wrong name the fix removed from the implementation.

### FINDING 4 — STALE SPEC DOC (not code): `docs/superpowers/specs/2026-09-27-notify-user-scope-sender-and-rate-limit.md:79` and `:211` still say the mapping "becomes `reply_to_msg_id`".

---

### Task item 2 — Bot API path: CORRECT, **not** part of this bug class (FALSE-POSITIVE)

`message_thread_id` is a **genuinely declared** Bot API field — `src/Schema/schema/sources/botapi-spec.json:206-211` under `sendMessage` (`botapi-spec.json:180`), `"required": false`. Generated catalog confirms all four relevant methods carry it:

```
sendMessage      -> thread: True | reply_parameters: True | reply_to_message_id: False
sendDocument     -> thread: True | reply_parameters: True
sendPhoto        -> thread: True | reply_parameters: True
sendMediaGroup   -> thread: True | reply_parameters: True
```

Chain is intact and unfiltered: `NotifyContext.php:62` `'message_thread_id' => $this->threadId` → `NotificationSender.php:198` → `BotApiTransport.php:36-39` (untouched passthrough to `BotClient::call()`). Bot API is HTTP JSON with no registry, so there is no codec to drop anything. **Clean.**

*Low-severity asymmetry, honestly flagged, not the same class:* `NotificationSender.php:198` always includes the key even when `$threadId` is `null`, so a flat-channel send puts `message_thread_id: null` in the JSON body. `UserScopeTransport::replyTo()` (`:331`) explicitly guards with `is_int($thread) && $thread > 0` and omits the key. Telegram treats JSON `null` as absent for optional fields, so I do **not** call this a defect — but it is an unvalidated value on the wire, not a declared-shape guarantee.

### Task item 1 — `src/Teleframe/Notify/` full sweep (34 files)

| File | Verdict |
|---|---|
| `UserScopeTransport.php:242,245,287,335` | ✅ fixed; `['_' => 'inputReplyToMessage', 'reply_to_msg_id' => $thread]` nested correctly, `is_int`/`>0` guard |
| `NotificationSender.php:198` | ✅ Bot-API-shaped only (see item 2) |
| `NotifyContext.php:62` | ✅ Bot-API-shaped only |
| `Topic.php:35,43-50,126,150` | ✅ stores `threadId` internally; never touches a wire param |
| `PendingNotify.php:47-55,128` | ✅ routes `thread_id` into the target array, no wire field |
| `NotifyService.php:249,334` | ✅ same — internal `thread_id` key |
| `NotificationJob.php:17,36` | ✅ docblock/annotation only |
| `NotificationTransportContract.php:25` | ❌ **Finding 3** (doc) |
| `MtProtoDocumentUploader.php:79-106` | ✅ verified against `api.tl:2756` (`file_id`,`file_part`,`bytes`), `:2758` (+`file_total_parts`), `:36` (`file`,`mime_type`,`attributes`), `:27` (`id`,`parts`,`name`,`md5_checksum`) — all declared |
| `RateLimitPolicy.php:145,157` | ✅ pure passthrough, no param munging |
| `LazyUserScope.php:171` | ✅ scope proxy only, no params |
| `DialogPeerResolver.php:257-259` | ✅ peer resolution only, no send params |
| `BotApiTransport.php:36-39` | ✅ untouched passthrough |
| All 20 others (`AmqpNotificationQueue`, `AttachmentFile`, `CapabilityCheck`, `CapabilityTable`, `FacadeSupport`, `HtmlAttachment`, `Level`, `MessageSegmenter`, `NoShowWatchdog`, `NotifyCommand`, `NotifyException`, `PendingNotify`(console-adjacent), `PremiumProbe`, `PremiumStatus`, `Psr3NotifyBridge`, `RateLimitOutcome`, `SendReceipt`, `SyncNotificationQueue`, `WatchAlert`, `WatchState`) | ✅ zero occurrences of `reply*` / `thread*` wire fields |

### Task item 3 — other MTProto send paths: all clean

- `src/Teleframe/Control/RelayTerminal.php:119` — `$client->call($message->method, $message->params)`. Pure passthrough of host-supplied relay params; **no shipped relay param template** carries a reply/thread key (grep of `src/Laravel/config/` + `src/Teleframe/Control/` → only prose in `config/notify.php:13,272`). `RelayFrameDialBridge` / `AccountRelay` are dial/scope seams with no send params. ✅
- `src/Teleframe/Backup/TelegramVault.php:190` — `$scope->sendMessage($peer, $text)`, **no `$options`** → the Finding-1 trap is not triggered. `:175-184` `sendMedia` builds `inputMediaUploadedDocument` with `file`/`mime_type`/`attributes`/`force_file` — all declared (`api.tl:36`, `force_file:flags.4?true`). ✅
- `src/Teleframe/Store/TelegramStoreChannel.php:370` — `$scope->sendMessage($peer, $text)`, no `$options`. ✅ `:352,365` media identical to Vault. ✅ `:326-341` `upload.saveBigFilePart` uses `file_total_parts` with a correct inline comment citing `api.tl:2758`. ✅
- `src/Teleframe/Identity/Channels/TelegramChannel.php:188` — `BotClient::sendMessage()` (Bot API). ✅

**No in-tree call site currently misdelivers.** The defect is in the published API surface (`UserAccountScope::sendMessage`/`sendMedia` `$options` + its docblock), which is the same seam the fix removed from `UserScopeTransport` and was left behind on.

**No files were modified; no test suite was run.**
