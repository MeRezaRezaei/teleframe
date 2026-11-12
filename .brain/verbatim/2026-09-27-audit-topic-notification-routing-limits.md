READ-ONLY analysis in the repo /home/me/Documents/projects/teleframe (branch main). Another agent is working in this tree: DO NOT modify/create/delete any file, DO NOT run any git command that writes, DO NOT run the test suite / phpunit / composer verify. Every bash command must be bounded with `timeout -k 5 <secs> <cmd>`. grep and file reads are fine.

CONTEXT: commit d88e970c fixed `src/Teleframe/Notify/UserScopeTransport.php` so forum-topic notifications use `reply_to:flags.0?InputReplyTo` = `inputReplyToMessage{reply_to_msg_id}` instead of the undeclared bare `reply_to_msg_id`.

A DELIBERATE, SEMANTIC LIMIT was decided: `inputReplyToMessage` also has an OPTIONAL `top_msg_id` field, which is left UNSET. Rationale given in the code: `top_msg_id` names a specific COMMENT INSIDE a topic, whereas the contract is "post IN the topic" (i.e. reply to the topic's root service message). So the implementation cannot target a specific message inside a topic — it can only post into the topic as a top-level topic message.

QUESTIONS TO ANSWER WITH file:line EVIDENCE:

1. Is that `top_msg_id`-left-unset limit documented where an OPERATOR would read it? Look at:
   - the docblock of `replyTo()` in src/Teleframe/Notify/UserScopeTransport.php (does it state the limit, and in plain enough terms?)
   - the class-level docblock of the same file
   - any docblock/comment on the public `send()`/`sendMedia()` methods and on any Notification channel/config that exposes `message_thread_id` to an operator (search src/ for `message_thread_id` and for the Notify module's config/channel classes)
   - docs/ (any file mentioning topics, notify, message_thread_id, thread routing, forum)
   - CHANGELOG.md if it exists
   Report the exact file:line of every place the limit is stated, and judge: is it stated in a place a normal operator would actually read (public API docblock / user-facing docs), or ONLY in a private method's internal docblock / only in the commit message?

2. Does any doc in docs/ or CHANGELOG.md or any docblock now carry a statement that the CODE FALSIFIES? Specifically hunt for claims like "topic routing works", "notifications are routed to topics", "message_thread_id routes to the topic", or similar. Quote any doc claim that the current code does not honour, with file:line. If none exists, say so plainly.

3. Search src/ and docs/ for any OTHER remaining place that sets `message_thread_id` or `reply_to_msg_id` on a teleframe send path that this commit did NOT fix (i.e. an unfixed 4th instance of the same silent-drop class). List file:line for each. Specifically check the notify module's other transports (list files in src/Teleframe/Notify/) and any Bot API send path.

You MAY spawn your own subagents to split further (depth limit 5); they inherit these read-only rules. Be concise, give file:line, and do not run any test suite.

I'll start by reading the key file and searching broadly in parallel.

Now let me read the key files in detail.

Found the operator doc. Let me read it and the rest in parallel, spawning a subagent for Q3.

Now the operator-facing doc and the citation check.

Citation `api.tl:2495` is accurate. Now the remaining doc surfaces.

Now collecting the Q3 subagent.

Both agents done. Answers below.

## 1. Is the `top_msg_id`-left-unset limit documented where an operator reads it?

**No. It exists in exactly one place, and it is a private method's docblock.**

| Location | States the limit? |
|---|---|
| `src/Teleframe/Notify/UserScopeTransport.php:323-325` (`replyTo()`, **private**) | **YES — the only place.** *"`top_msg_id` is deliberately left unset: it names a specific comment inside a topic, and the contract here is 'post in the topic', which is the root reply."* |
| `src/Teleframe/Notify/UserScopeTransport.php:64-72` (class docblock) | No. Documents the `message_thread_id` → `reply_to` mapping and that the bare field was a "SILENT no-op", but **never mentions `top_msg_id`**. |
| `src/Teleframe/Notify/UserScopeTransport.php:188-193` (`call()`), `:228-233` (`sendMessage`), `:256-264` (`sendDocument`) | No. |
| `src/Laravel/config/notify.php:28-68` (the `transport` key comment) | No. Covers both MTProto seams, the loud refusals, and an explicit "NOT PROVEN AGAINST LIVE TELEGRAM" block — yet **never mentions topic routing or the root-reply limit**. |
| `src/Laravel/NotifyServiceProvider.php:457-488` (transport switch) | No. |
| `docs/usage/notify.md` (208 lines, the notify usage doc) | **No transport section at all** — `user_scope` never appears. Only `:121` "routed by LEVEL to the level's topic / forum thread" and `:145-150` the topic table. |
| `docs/usage/integration.md:291-305` (`teleframe.notify.*` table) | **`transport` and `user_scope` keys are missing from the table entirely.** |
| `CHANGELOG.md` (839 lines) | **No entry for `d88e970c` at all**, and no entry for the user-scope notify transport. |

**Verdict: the limit lives only in a private method's internal docblock.** Every surface an operator actually reads — the config file comment where they set `TELEFRAME_NOTIFY_TRANSPORT=user_scope`, the integration config table, the notify usage doc, the changelog — is silent about it.

## 2. Doc claims the code falsifies

Three, all naming the *old bare field* rather than the nested object:

1. **`docs/superpowers/specs/2026-09-27-notify-user-scope-sender-and-rate-limit.md:79`** — *"`UserScopeTransport` maps them to `messages.sendMessage` (`peer`, `message`, **`reply_to_msg_id`**, `entities`)"*. False: the wire field is `reply_to:flags.0?InputReplyTo`; `reply_to_msg_id` is one level down (`api.tl:1734`).
2. **`…notify-user-scope-sender-and-rate-limit.md:210-211`** — *"`message_thread_id` (Bot API forum topic) **becomes `reply_to_msg_id`**"*. Same falsehood, in the spec's own limits section.
3. **`src/Teleframe/Notify/NotificationTransportContract.php:25`** — *"the difference between `chat_id`/`message_thread_id` and MTProto's `peer`/**`reply_to_msg_id`**"*. This is the **interface docblock every transport implementor reads**, and it teaches the exact wrong name the fix removed from the implementation.

**No claim of the form "topic routing works" is falsified.** `docs/usage/integration.md:304` and `src/Laravel/config/notify.php:13,272` ("a forum supergroup maps each level to its own `message_thread_id`") are *Bot API* descriptions and are honoured — `message_thread_id` is a genuinely declared Bot API field (`src/Schema/schema/sources/botapi-spec.json:206-211`, required `false`), and the bot path (`NotifyContext.php:62` → `NotificationSender.php:198` → `BotApiTransport.php:36-39`) is an untouched passthrough. They are **incomplete, not wrong**: they never disclose that under `user_scope` the same `thread_id` becomes a root-reply whose delivery depends on the row pointing at the topic's root service message.

`docs/verbatim-goals.md:1375` claims *"The topic misdelivery is fixed too"* — accurate about the drop, silent about the `top_msg_id` limit.

## 3. Remaining unfixed instances of the same silent-drop class

**One real one, and it is a live API-shaped trap:**

**`src/Core/Services/UserAccountScope.php:77` (docblock) + `:83-90` (code)**
```
77:  @param  array<string, mixed>  $options  Optional settings (entities, reply_to_msg_id, schedule_date)
...
85:      return $this->call('messages.sendMessage', array_merge([...], $options));
```
`$options` is merged **verbatim** onto `messages.sendMessage`, whose declared fields are `peer`, `reply_to:flags.0?InputReplyTo`, `message`, `random_id`, … (`api.tl:2495`) — there is **no** `reply_to_msg_id`. `TLEncoder::encodeObject` iterates only declared fields (`src/Core/MTProto/TL/TLEncoder.php:15,23,30`) and `continue`s on a flag field whose key is absent (`:38`) — no throw, no log. **Identical mechanism, identical outcome.** The same docblock's `entities` and `schedule_date` *are* declared, which makes the one wrong name harder to spot.

Honest scoping: **no in-tree caller triggers it today.** The live forwarder is `src/Teleframe/App/AppRuntime.php:191`, and nothing in `src/` calls `answer()`; `AppRuntime::answer()`'s docblock (`:160-181`) has no `@param $options` to warn callers. But the defect is in the **published API surface** — the same seam `d88e970c` cleaned on the notify side, left behind here.

**Latent, same surface:** `src/Core/Services/UserAccountScope.php:104-112` (`sendMedia`) merges `$options` unfiltered onto `messages.sendMedia`, whose reply field is also `reply_to:flags.0?InputReplyTo` (`api.tl:2496`). Docblock (`:98`) is a bare `@param array<string, mixed> $options` with no field list, so it makes no false claim — lower severity, same unvalidated passthrough. These two are the **only** `messages.send*` call sites in `src/` that merge caller options unfiltered.

**Verified clean (false positives):**
- `src/Teleframe/Backup/TelegramVault.php:190` and `src/Teleframe/Store/TelegramStoreChannel.php:370` — `$scope->sendMessage($peer, $text)`, **no `$options`**, so the trap is not triggered; their media shapes verified field-by-field against `api.tl:36,2756,2758`.
- `src/Teleframe/Control/RelayTerminal.php:119` — pure passthrough of host params; no shipped relay template carries a reply/thread key.
- All 32 files in `src/Teleframe/Notify/` swept: only `UserScopeTransport.php` (now fixed), `NotificationSender.php:198` and `NotifyContext.php:62` (Bot-API-shaped, declared), and `NotificationTransportContract.php:25` (the stale doc above).
- `MtProtoDocumentUploader.php:27,36,79-106` — all upload fields verified declared.

**Citation check:** `UserScopeTransport.php:299`'s reference to `schema/sources/api.tl:2495` is **accurate** — line 2495 is verbatim the `messages.sendMessage#fef48f62` declaration. No stale claim there.
