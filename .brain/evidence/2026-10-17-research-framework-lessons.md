# What mature Telegram libraries got wrong, and the architectural lessons

**Date:** 2026-10-17
**Domain:** Bot API frameworks (python-telegram-bot, aiogram, telegraf, grammY) and MTProto clients (Telethon, Pyrogram, MadelineProto, GramJS, mtcute)
**Framing:** every lesson below is stated as an *architecture* decision a library made and the evidence that the decision leaks. The surface question Teleframe cares about is: if a package promises "the developer writes only their app logic", which of these concerns must the package own so the developer never has to think about them?

**Companion documents — read, not repeated.** Two facts in this document are stated once and owned elsewhere:
- Entity offsets, `file_id` semantics, topics, reactions, UTF-16 as a *protocol* fact → `2026-10-17-research-content-media.md` (52 requirements). This document treats UTF-16 only as an **architectural layering** failure, not as a spec fact.
- FloodWait values, broadcast caps, backoff, ban risk → `2026-10-17-research-limits-bans.md` (58 requirements). This document treats `retry_after` only as an **API-design** failure, not as a limit value.

**Method.** Evidence was already captured on disk in `.firecrawl/` (gitignored). ~45 captures were read for this document: **8 full primary GitHub issue pages**, 5 issue-title indices (`iss-ptb.txt`, `iss-aiogram.txt`, `iss-telegraf.txt`, `iss-grammy.txt`, `iss-telethon.txt`), 4 framework *source* captures (aiogram dispatcher/session/middleware/observer, Telethon base client + MTProto sender + errors), 5 grammY design-doc pages, and the Telegram protocol surface (`botapi.md`, `bot-webhooks.md`, `api/updates`, `api/datacenter`, `mtproto/auth_key`, `api/errors`, `api/offsets`).

**The single most important capture** is `gap/tgbotapi-126.md` — `tdlib/telegram-bot-api` issue #126, *"Idempotence for method calls"*, with the reply from **`levlam`**, a contributor to Telegram's own Bot API server. It is the closest thing to a primary-source statement of the delivery contract that exists, and it is quoted at length in **L1**. Every other framework in this document is a *secondary* account of the same guarantee.

**Sourcing rule used throughout.** A claim is sourced to a capture I read, or it is marked `UNSOURCED` or `UNKNOWN`. Where a library's behaviour is genuinely undocumented I say so rather than guessing. Issue *titles* from the indices are cited as titles — evidence that the report exists and names a failure mode — **not** as proof of the underlying cause.

---

## L1. The wire contract is at-least-once. Telegram's own maintainer says so, says most developers get it wrong, and says the dedup key is `update_id`.

**Evidence — the primary source.** `tdlib/telegram-bot-api#126` (*"Idempotence for method calls"*, opened by KnorpelSenf, Apr 2021; `.firecrawl/gap/tgbotapi-126.md`, https://github.com/tdlib/telegram-bot-api/issues/126). The reporter frames the problem exactly as a framework author would have to:

> *"If I repeat processing the update, I might send one message again that I sent before (duplication), and if I don't, then I send one message too few (data loss). Either way, I have to decide between at-least once processing or at-most once processing of the updates."*

`levlam` (Telegram, Bot API server) replies:

> *"Bot API guarantees that an update about the same event will be received with a fixed `update_id` **until its delivery is confirmed**. A very complex update handling system is used in Bot API to achieve this and **it is unlikely that all bot developers will be able to do something similar**. In fact, **most developers ignore even `update_id`, which allows to deduplicate updates**."*

And on whether the same protection could extend to outbound calls:

> *"No, this isn't possible, because these calls can consist from a lot of other calls, which use a lot of other calls, any of which may fail. Telegram clients are able to deduplicate only message sending itself, but incorrect use of this feature can lead to much worse consequences than a very-very rare message duplication."*

**This is the load-bearing finding of the whole document.** Three claims, from the party that wrote the server: (a) exactly-once is **not available**, and the choice is forced; (b) `update_id` is a **stable identity** for the event, held constant until confirmed; (c) most developers never use it. The report was closed *"as completed"* — i.e. the answer is "this is a limit, document it yourself".

**Evidence — the same guarantee, restated by every other party.**
- Telegram `setWebhook` doc (`botapi.md`, https://core.telegram.org/bots/api#setwebhook): *"In case of an unsuccessful request (a request with response HTTP status code different from 2XY), we will repeat the request and give up after a reasonable amount of attempts."* A non-2XX produces a redelivery. Duplicate webhook deliveries are protocol-guaranteed, not a bug.
- Telegram `getUpdates` doc (https://core.telegram.org/bots/api#getupdates): *"In order to avoid getting duplicate updates, recalculate offset after each server response."* — the *client* owns the cursor; nothing deduplicates for you.
- Telegram `getUpdates` doc: *"An update is considered confirmed as soon as getUpdates is called with an offset higher than its update_id."* (verified verbatim in `botapi.md`).
- grammY's reliability page (`.firecrawl/gap/grammy-advanced-reliability.md`, https://grammy.dev/advanced/reliability#webhook): *"the Bot API server will retry delivering updates to your bot if it does not respond with `OK` in time… if you need to prevent processing duplicate updates, you should build your own de-duplication based on `update_id`. **grammY does not do this for you**, but feel free to PR if someone else could profit from this."*

**The lesson.** "Exactly once" is not available on this wire. The only correct architecture is the classic one: *make the consumer idempotent*, not *prevent the duplicate* (microservices.io, `.firecrawl/b-idempotent-consumer.md`: *"a consumer must be idempotent: the outcome of processing the same message repeatedly must be the same as processing the message once… record the IDs of processed messages in the database"*). `levlam`'s own remedy is the same shape: *"If the bot doesn't crash while waiting response for a request to the Bot API, it can store state of the update handling to avoid both issues."* — **store state, and commit it with the effect.**

**Design implication.** Dedup is a *package* responsibility, not an app responsibility, because (a) Telegram's own maintainer says most developers get it wrong, and (b) it only works if the record and the side effect share one transaction. The package must own a durable seen-set keyed on `update_id`, written in the same commit as the handler's effect. The app must **not** be given the option of "no dedup" for inbound updates.

**Trap to design around.** `update_id` is **not monotonic**. Telegram's `Update` doc (`botapi.md`, https://core.telegram.org/bots/api#update): *"If there are no new updates for at least a week, then identifier of the next update will be chosen randomly instead of sequentially."* A naive `if update_id <= last_id: drop` is correct for 99.99% of traffic and silently drops every update after an idle week. Dedup must be a **membership test against a durable set**, not a high-water-mark comparison.

---

## L2. Offset confirmation is bound to the *next fetch*, not to your handler finishing — so concurrency and durability are a single dial.

**Evidence.**
- `getUpdates` doc (verified verbatim): *"An update is considered confirmed as soon as getUpdates is called with an offset higher than its update_id."* Confirmation happens on the **next call**, not on acknowledgement. Incoming updates are retained server-side only *"not… longer than 24 hours"* (`botapi.md`, https://core.telegram.org/bots/api#getting-updates) — the 24h retention makes long-offline recovery lossy by construction.
- aiogram's actual poller (`.firecrawl/aio-1.md`, `Dispatcher._listen_updates`, lines ~235-253): the offset advances *after* `yield update`, and it defaults to `handle_as_tasks: bool = True` in `Dispatcher._polling` — one `asyncio.create_task` per update, unbounded ordering, an optional `tasks_concurrency_limit` semaphore.
- grammY's reliability page, on concurrent mode: *"the next `getUpdates` call is potentially performed before your middleware processes the first update of the current batch. Thus, the update offset is confirmed prematurely. This is the cost of heavy concurrency… if your instance is killed in the right (wrong) moment, it could happen that up to 100 updates cannot be fetched again because Telegram regards them as confirmed. **This leads to data loss.**"* And on sequential mode: *"it may happen that you re-process up to 100 updates that you have seen before… However, _at least once_ processing is guaranteed."* Closing line: *"the price of full concurrency is that neither _at least once_ nor _at most once_ processing can be guaranteed."*
- grammY's runner architecture (`.firecrawl/gap/grammy-plugins-runner.md`, https://grammy.dev/plugins/runner#sink): the sink is a queue; *"Once the sink has space again, the runner will fetch the next batch of updates from the source."* Backpressure is what couples fetching to processing.
- Telethon: the opposite default, documented as an opt-in (`src/telethon-telethon_client_telegrambaseclient.py`): *"By default every incoming update will create a new task, so you can handle several updates in parallel… If set to `True`, incoming updates will be put in a queue and processed sequentially. This means your event handlers **should not** perform long-running operations since new updates are put inside of an **unbounded queue**."*

**The lesson.** There is one knob and it controls two properties at once. Fetch-confirmation-before-commit = loss. Commit-before-fetch = replay. Neither aiogram, nor Telethon, nor PTB, nor grammY ships a setting that makes this correct by default for a production bot; each ships a throughput default and a footnote.

**Design implication.** The package must make the *safe* mode the default and the fast mode an explicit, named opt-in with its guarantee stated in the name (`ORDERING_AT_LEAST_ONCE` / `ORDERING_AT_MOST_ONCE`), and it must never hold the fetch cursor in memory — the cursor is process state that dies on redeploy.

---

## L3. A retry loop that does not advance the cursor cannot escape a poison message. This is a real, still-open failure in a mature framework.

**Evidence.**
- aiogram's `_listen_updates` catches bare `Exception` and `continue`s with backoff (`aio-1.md`, lines ~220-235), resetting nothing and advancing nothing. Open issue titles confirm the consequence: `aiogram/aiogram#1890` — *"Bot API 10.3 RichTextButton causes ClientDecodeError and permanently blocks long polling"*; `#1840` — *"ClientDecodeError on getUpdates: MessageOriginHiddenUser without `sender_user_name` permanently blocks long polling"*. The word that matters is **permanently**: a payload the client cannot decode is re-fetched forever by a loop that never moves.
- Same shape, CPU-side: `#1842` — *"Exponential CPU blowup validating deeply-nested `rich_message.blocks` (DoS via a single incoming update) — regression in 3.29.0"*; `#1925` — *"Indefinite CPU hang / event loop freeze during Update validation on payloads with nested `rich_message`"*. **One incoming update can stop the event loop.**
- Telethon does the opposite and it is instructive: `src/telethon-mtprotosender.py` catches `SecurityError` while unpacking, logs *"Security error while unpacking a received message"*, and `continue`s — **drops the single bad frame and keeps the connection alive**. It only escalates for `InvalidBufferError` with `code == 404` (*"Server does not know about the current auth key; the session may need to be recreated"* → `AuthKeyNotFound`).

**The lesson.** The wire is allowed to hand you something you cannot process. The only correct response is *skip the unit and keep going*, with a metric. A framework that retries a poison unit in place has a liveness bug that only manifests in production, on one unlucky user, forever.

**Design implication.** The package needs three things no framework here has: (1) per-update decode/validation bounded in cost, (2) a poison path that advances the cursor past the bad unit and records it, (3) a loud, countable signal. "Retry the same thing forever" must be impossible by construction.

---

## L4. Entity offsets are UTF-16 code units — and the *architectural* failure is that the offset type is not bound to its text.

> The **fact** (offsets are UTF-16 code units; text 1–4096 and caption 0–1024 as different limits) is established in `2026-10-17-research-content-media.md` R1–R2, R42. This lesson is only about *why four mature libraries shipped the same bug class three times over eight years.*

**Evidence.** Four independent issues, three libraries, spanning 2016→2025.
- `python-telegram-bot#400` (Aug 2016, **full body read**, `.firecrawl/github.com-python-telegram-bot-python-telegram-bot-issues-400.md`): *"telegram servers calculate lengths in 'UTF-16' codepoints, while python clearly doesn't… python sees the family emoji as 8 characters while telegram sees it as 12"*. The reporter proposed three fixes: patch `MessageEntity` offsets, add a conversion utility, or add a custom slicing utility.
- `python-telegram-bot#1732` (Jan 2020, **full body read**): the same class, still open. The reporter: *"As it happens as a conflict between two UTF-16 and UTF-8 encodings it is possible to calculate it manually every time. It is **cumbersome, especially for novices**."* Maintainer `Poolitzer` names the architectural defect exactly: *"I realized the way we deal with non UTF 16 environment is with **encoding the string into a weird format and then decoding the cut out part back**, which makes calculating the actual length of the entity in the string way harder then I thought."* Resolution: **a wiki code snippet**, not a core fix. Maintainer `Bibo-Joshi`: *"maintaining the parse modes supported by Telegram already is not fun"*.
- `python-telegram-bot#4319` (Jun 2024, **full body read**): the bug is now on the **send** side. The reporter *"assumed ptb already handled the unicode -> utf-16 translation"*. Maintainer: *"`MessageEntity` is a pure implementation of the TG definition. As it does not have a direct connection to the text covered by the entity, TG does not adjust the offset or length in any way."* Closed by adding a **standalone helper function** (`adjust_message_entities_for_utf_16`) rather than a type that carries its text.
- `aiogram/aiogram#413` (Sep 2020, **full body read**): `message.parse_entities(False)` returned `🚀H*ello Hello*`. The captured JSON shows the wire shape precisely: `"text":"\ud83d\ude80Hello Hello"` (13 units) with `"entities":[{"offset":2,"length":11}]` — the runtime joins the surrogate pair into one `🚀` (12 chars) while the offsets stay UTF-16-based. Fixed in PR #414 by re-using `MessageEntity.get_text()`'s `utf-16-le` conversion.
- `LonamiWebs/Telethon#4557` (Feb 2025, **full body read**): the maintainer draws the line correctly — *"Telethon does not modify the incoming message entities in any way. Telegram entity offsets don't work on UTF-8, but on UTF-16, which `Message.get_entities_text` handles."* The user's naive `msg.text[offset:offset+length]` sliced two characters late.
- `LonamiWebs/Telethon#4625` (May 2025, **full body read**): `get_entities_text()` still returns wrong spans on some real messages; the reporter suspects *"add_surrogate() and del_surrogate() struggle with custom emojis"*.
- `telegraf#1831` (title): *"The message entities offset and length is wrong when multi entities."*

**The architectural tell in PTB #400.** The proposed fix — and the shape PTB shipped — was a `str` subclass that switches behaviour on a **CPython build flag**:

```python
class TelegramString(str):
    def __init__(self, string):
        super().__init__(string)
        self.utf16string = string.encode('utf-16-le')
    def __getitem__(self, key):
        if sys.maxunicode == 0xffff:      # <-- correctness depends on the interpreter BUILD
            return super().__getitem__(key)
        ...
```

A string type whose *indexing semantics* depend on how the host interpreter was compiled is not a boundary — it is a trap with a compile-time tripwire. The reporter flagged exactly this: *"The behaviour of wide strings… apparently changed as of python 3.3 (it now has a certain behaviour always where before it was a build-flag or something like that), so to support all python versions, we'd probably have to do some sort of **wizardry**."*

**The lesson.** Telegram's `offset`/`length` are **not** indexes into the string your language gave you. They are indexes into its UTF-16 code-unit form. A library that stores `text` in one encoding and hands out offsets for another has created a permanent, silent, data-corrupting API. It is not a bug that gets fixed; it is a **boundary that must be owned in one place**. And the type of the answer matters: an offset that is not intrinsically tied to its text is an unsound type, so every fix that only adds a *function* (PTB 2016, 2020, and 2024 all did this) leaves the unsound field in place for the next developer to reach for.

**Design implication.** The package must decide the encoding at the codec boundary and never let an offset escape without a conversion. **An offset-bearing type that carries its text** — so an offset cannot be applied to the wrong string — is the rule this whole family of bugs is evidence for. Teleframe's `EntityParser` is the right shape; the lesson is that it must be the *only* door, and that no raw `(offset, length, text)` triple should ever be public.

---

## L5. A session credential is a bearer token equal to the account. Libraries tell you this; almost nobody treats it as one.

**Evidence.**
- Telegram, `AUTH_KEY_DUPLICATED` (`official-errors.md`, https://core.telegram.org/api/errors#406-not-acceptable): *"If the client receives an `AUTH_KEY_DUPLICATED` error, the session was already invalidated by the server and the user must generate a new auth key and login again."* No grace period, no re-auth prompt, no recovery — **a hard credential kill**.
- Telethon's session docs (`authsess/telethon-sessions.md`): the session file holds *"to which IP the client should connect, port, authorization key so that messages can be encrypted"* plus the `access_hash` entity cache (because *"Telegram will **not** send their `access_hash`… if it thinks you have already seen them"*). On `StringSession`: *"Think of this as a way to export your authorization key (what's needed to login into your account). **Warning: Keep this string safe!** Anyone with this string can use it to login into your account and do anything they want… it is easier to leak a string than it is to leak a file."*
- Telethon `AuthKeyNotFound` semantics (`src/telethon-telethon_errors_common.py`): it explicitly refuses to self-heal — *"This is not done automatically because it is not possible to know if this issue is temporary or permanent."*

**The lesson.** The auth key **is** the account. A leaked session string is not "a session"; it is a login. Any package that stores sessions in a SQLite file next to the code (Telethon's default: *"an `anon.session` file will be created in the working directory"*) has put a credential in the deploy artifact **by default**. Serverless users hit this immediately: `LonamiWebs/Telethon#4319` — *"Why telethon import sqlite even if using string session? Problem when developing on Vercel."*

**Design implication.** The package must: (1) treat the session string as a secret with the same handling as a password (no plain files in the working tree, no logs, no `.session` in the artifact); (2) make a *portable string* the primary form with a pluggable store behind it, so Redis/Postgres/enclave are the same code path; (3) treat `AUTH_KEY_DUPLICATED` as a **terminal, named, unrecoverable** state that halts that account rather than retrying — retrying a duplicated auth key is how you destroy a user's other sessions.

---

## L6. MTProto cannot be horizontally scaled by sharing a credential. The credential is the singleton — the protocol says so.

**Evidence.**
- Telegram, parallel sessions (`core-datacenter.md`, https://core.telegram.org/api/datacenter#parallel-sessions): *"A single authorization key may be used by **multiple independent MTProto sessions**… The client **must not** open more concurrent sessions towards the home DC than the number specified in **`tmp_sessions`** (which defaults to `1` if the flag is absent), otherwise the server will terminate all sessions with an `AUTH_KEY_DUPLICATED` error, **which will also invalidate the authorization key, forcing the user to log in again**."* And: *"Unlike file transfer sessions, every main session shares the account's full authorization and may receive updates, all sharing the same `pts`/`seq`/`qts` sequence: **each update will be delivered via only one of the currently active sessions, chosen randomly.**"*
- `AUTH_KEY_DUPLICATED` definition (`official-errors.md`): *"only emitted if any of the non-media DC detects that an authorized session is sending requests in parallel from two separate TCP connections, from the same or different IP addresses."* Same or **different IP** — so "it works in dev and prod because they are different hosts" is false by construction.
- Telethon's issue titles are a catalogue of this one fact: `#4321` *"Why are all sessions terminated when running the telethon script?"*; `#4028` *"Telethon terminates all sessions after running code"*; `#4194` *"Session expires too quickly (AuthKeyDuplicatedError)"*; `#4214` *"Strange behaviour with AuthKeyDuplicatedError"*; `#3694` *"Unable to run 2 or more sessions"*; `#1317` *"How to use multiple parallel telegram client with one session?"*; `#4684` *"After successful authorization all devices is lose active telegram sessions and client doesn't work"*; `#4711` *"receive AUTH_KEY_DROP_DUPLICATE_NOSECRET_99 error after login"*.
- Contrast with the Bot API, where the same problem has a different name: `python-telegram-bot#4499` — *"Silence Error while getting Updates: Conflict: terminated by other getUpdates request"* — and `telegraf#2084`, still **open**: *"Feature: Allow optional retry on 409 Conflict during polling (single-instance restart scenario)"*.
- Kafka solved the identical problem in software and named it: static membership / fencing (KIP-345), `.firecrawl/a-kafka-docs.md` (https://kafka.apache.org/43/design/design/#static-membership): *"the client will detect the broker version… and then throws an UnsupportedException. If you accidentally configure duplicate ids for different instances, a **fencing mechanism** on broker side will inform the duplicate client to shutdown immediately."*

**The lesson.** This is the single hardest constraint in the domain, and it cuts in opposite directions for the two halves of the stack:
- **MTProto**: one authorized credential = one main session. Scale-out requires **more accounts, not more processes per account**. You cannot shard one account's updates across N workers on N machines.
- **Bot API**: one token = one long-poller. Scale-out requires the *webhook* path, or a lease.

Every framework here hides this behind a "just run it" default, and the cost is discovered as *"my users all got logged out"* or *"my bot stopped receiving messages after a redeploy"*.

**Design implication.** The package must own a **single-writer lease per account**, held in shared storage (this repo's Redis bus is the natural home), so a second process cannot dial a second main session. On losing the lease it must *stand down*, not fight. The lease must be **durable across restart with a fencing token**, because a redeploy is the exact moment a stale process and a fresh one overlap — which is precisely what `telegraf#2084` is still asking for.

---

## L7. The MTProto update state is a distributed-systems cursor, and the libraries that treat it as a counter get it wrong.

**Evidence.** Telegram's spec (`authsess/api-updates.md`, https://core.telegram.org/api/updates) is explicit that this is a state machine, not a counter:
- *"there is `seq` attribute in `Updates` constructors, and `pts` (with `pts_count`) or `qts` attributes in `Update` constructors. The client must use those attributes values in combination with **locally stored state**."*
- Per-box arithmetic, verbatim: *"If `local_pts + pts_count === pts`, the update can be applied. If `local_pts + pts_count > pts`, the update was already applied, and must be ignored. If `local_pts + pts_count < pts`, there's an update gap that must be filled."*
- There is a **per-box** sequence: *"Updates sequence (seq) → Common message box sequence (pts) → Secondary event sequence (qts) → Channel message box sequence 1 (pts) → Channel message box sequence 2 (pts) → …"*. Each channel/supergroup has its own.
- Gap filling has a **debounce**: *"it may be useful to wait up to 0.5 seconds in this situation, as the missing updates may have been simply reordered by the server."* And a **size limit**: message boxes are *"usually very large, 100000 for channels and 5000000 for the common message box"*; below that, `updates.differenceTooLong` forces a state re-fetch and manual `getMessages` refetch.
- Pagination is stateful: `updates.differenceSlice` returns an **`intermediate_state` which must be saved** and the query repeated with it.
- Triggers for gap recovery include *"Long period without updates: no updates for 15 minutes or longer"* and *"Session loss on the server"*.
- Telethon's issues are the state machine failing in the field: `#4602` — *"Library isn't saving latest seq if at least one pts update wasn't found"*; `#4703` — *"Fatal error handling updates in v1.41.2 (Python 3.13, SQLite session)"*; `#4657` — *"PersistentTimestampInvalidError: Persistent timestamp invalid"*; `#4014` — *"Getting difference for channel updates * caused SessionRevokedError"*.
- The wire tells you when *your* cursor is wrong: `src/telethon-mtprotosender.py` handles `bad_msg_notification` with `error_code` 16/17 (*"Sent msg_id too low or too high… System clock is wrong"*, corrects the time offset), 32 (*"msg_seqno too low, so just pump it up by some 'large' amount"*, `+= 64`), 33 (*"msg_seqno too high"*, `-= 16`). And `new_session_created` resets the salt — the *"Session loss on the server"* trigger.

**The lesson.** Ordering, deduplication, and gap recovery on MTProto are **not** a feature of the library — they are a distributed-systems problem the library *inherits*. Getting it wrong produces silent holes, not errors. Note also the shape of the correct fix in Telethon: **the server is the authority on your cursor**, and a correct client reacts to `bad_msg_notification` rather than assuming its own state is right.

**Design implication.** The package must treat `(account_id, per-box pts/seq)` as **durable, per-scope state written transactionally with the effect**, exactly as it treats `update_id` for the Bot API. A gap is not an error path — it is a *state transition* that must be resolved by `getDifference`, persisted (including `intermediate_state` mid-pagination), and observable. This repo's `BackfillWorker` + quota awareness is the right shape; the lesson is that **the cursor lives next to the data, not in the process**.

---

## L8. One bad handler must not kill the bot — and it does not kill it in the same way twice.

**Evidence.** "Error isolation" is three separate guarantees that frameworks conflate into one `error_handler` hook. The evidence shows each framework failing a different one.
- **(1) The exception must not reach the transport.**
  - *Catch too narrow (Python).* aiogram's `_process_update` catches `except Exception` (`aio-1.md`), not `BaseException`. Corroborating titles: `aiogram#1717` — *"Support for `BaseException` in `error` handler, if it can be handled"*; `#1028` — *"`feed_webhook_update()` in dispatcher.py raises a `CancelledError` causing unhandled updates"*; `#228` — *"'Task exception was never retrieved' prints out when using an Error Handler"* (the error handler itself is the leak).
  - *No catch at all (Node).* `grammY#67` — *"How to prevent bot from crashing in case of some error? Looks like `bot.catch()` doesn't work for me"*; `grammY#269` — *"Error handler via `bot.catch()` does not get called"*; `grammY#171` — *"server crash on sending message to blocked user"*; `telegraf#1572` — *"UnhandledPromiseRejectionWarning: Error: 400: Bad Request: chat not found"*; `telegraf#1709` — *"Bot keep randomly crashing"*; `telegraf#528` — *"UnhandledPromiseRejection for async middlewares"*; `telegraf#536` — *"UnhandledPromiseRejectionWarning: Error: 403: Forbidden: bot was blocked by the user"*.
- **(2) It must not stop the fetch loop.** `python-telegram-bot#4405` — *"[BUG] Application stops polling after an error"* — the loop dies on an error instead of logging and continuing. `telegraf#1270` — *"Avoid script crash when Telegraf catch an unhandled exception"*.
- **(3) It must not corrupt durable state.** `grammY#282` — *"Throwing an error inside the `otherwise` callback of `conversation.waitFor()` doesn't kill/exit the conversation"*.
- **A rate limiter is shared mutable state, and nobody gets it right first try.** `python-telegram-bot#5338` — *"AIORateLimiter: a RetryAfter halt is released early by any concurrent request finishing"*.
- **The isolation boundary leaks across modules.** `aiogram#1149` — *"Error handler registration in the router, responds to errors in other routers"* — a handler registered on one router swallows errors raised in another, so the module you are debugging never sees its own failure.
- **The context object can silently be a different object.** `telegraf#2096` (**open**) — *"`ctx.telegram` is a different Telegram instance than `bot.telegram`, so instrumentation applied at startup silently never runs"*. A wiring mistake that produces **no error at all**, only absent instrumentation.
- **Malformed input is an uncaught exception.** `grammY#871` — *"`http` webhook adapter can throw uncaught exception on malformed / incomplete / empty JSON body"*; `grammY#613` — *"Crashing on calling webhook with empty JSON body"*; `aiogram#1664` — *"Webhook empty formdata response has unexpected format for TG"*.
- **The isolation that does work, at the right layer.** Telethon wraps *every frame* in try/except in its receive loop (`src/telethon-mtprotosender.py`): `TypeNotFoundError` → skip; `SecurityError` → log + skip; then a second try around `_process_message` — *"Unhandled error while processing msgs"* — logged, not propagated. **A single bad frame cannot kill the socket.** That is the pattern worth copying: isolate at the *transport* boundary, where "this unit is bad" is a meaningful statement.

**The lesson.** Three guarantees, one hook. Worse, the two failures that produce **no error message** — a cross-router error handler and a mis-bound context client — are invisible by construction, which makes them the most expensive class of bug in a package whose promise is "you write only your app logic".

**Design implication.** The package must own all three. The pipeline needs a per-update try/catch that (a) logs with the `update_id`, (b) leaves the cursor advanced (the update *was* consumed), (c) records a retryable-vs-terminal classification, and (d) **never** lets an exception escape to the transport. Error handling must be **scoped to the handler's own registration**, never global. And a mis-bound collaborator must fail at construction, not silently at first use.

---

## L9. FloodWait is a *typed, value-carrying* error. Treating it as "an error" is why bots stall.

> The **values** (wait durations, broadcast caps, backoff doctrine) are owned by `2026-10-17-research-limits-bans.md`. This lesson is only about the **API shape**.

**Evidence.**
- Telegram's `ResponseParameters` (`botapi.md`, https://core.telegram.org/bots/api#responseparameters): *"`retry_after` — In case of exceeding flood control, the number of seconds left to wait before the request can be repeated"*. The wait is **in the payload**. Any design that surfaces FloodWait as a bare error discards the one field that matters.
- MTProto: `FLOOD_WAIT_X` and `FLOOD_PREMIUM_WAIT_X` under 420 FLOOD (`official-errors.md`). The premium variant means the limit is *account-tier dependent*, not a fixed rule.
- **FloodWait hits the control plane, not just the data plane.** `LonamiWebs/Telethon#3875` — *"FloodWait Error: A wait of **3600 seconds** is required (caused by `InvokeWithLayerRequest(InitConnectionRequest(GetConfigRequest)))"* — a flood on `initConnection`/`getConfig` stalls the **entire session**, not one send. Also `#3985` (*"A wait of 3540 seconds is required"*), `#4419` (`FLOOD_PREMIUM_WAIT_9` interrupting a file upload), `#3708` (*"FloodWaitError on GetParticipants out of nowhere"* — read paths flood too).
- **Nobody gets this right by default.**
  - aiogram: `aiogram#1875` is **open** — *"optional built-in Bot API rate-limit handling / retry middleware"*. Its poller retries only the *fetch* (`BackoffConfig(min_delay=1.0, max_delay=5.0, factor=1.3, jitter=0.1)` in `aio-1.md`); there is no send-path FloodWait handling in core.
  - Telethon: the threshold is a **silent global** — `flood_sleep_threshold: int = 60` (`src/telethon-telethon_client_telegrambaseclient.py`), documented as *"the threshold below which the library should automatically sleep… If the error was for 21s [with threshold 20], it would `raise FloodWaitError` instead."* `LonamiWebs/Telethon#1711` asks for *"per-request setting of flood_sleep_threshold"* — a known limitation. Below the threshold the sleep is **invisible**; above it the app must handle a 3600s wait.
  - grammY: correct but **opt-in and separate** — the `auto-retry` plugin (`.firecrawl/gap/grammy-plugins-auto-retry.md`) is *"everything you need to handle flood limits, i.e. errors with code 429"*; it retries on `retry_after`, plus 500+ and network errors with *"exponential backoff starting at 3 seconds and capped at one hour"*, with `maxRetryAttempts` / `maxDelaySeconds` / `rethrowInternalServerErrors` / `rethrowHttpErrors`. Not installed by default; it is an API transformer on `bot.api.config`.
  - telegraf: `telegraf#1563` — *"Should handle 429 flood wait errors during polling"*; `#1390` — *"429: Too Many Requests: retry after 73414"*; `#1921` — *"Telegraf failing catching multiple Too Many Requests error using Bun"*.
  - PTB: it *has* `AIORateLimiter`, and it shipped a concurrency bug in it (`#5338`) — the tell is that a rate limiter is shared mutable state.
  - grammY's unit bug is the cautionary tale: `grammY#961` — *"`withRetries` passes a millisecond backoff to `sleep()`, which expects seconds (**1000x too long**)"*.

**The lesson.** FloodWait is not an error, it is a **schedule**. The correct abstraction is a typed exception carrying the delay, plus a **shared, keyed** rate gate (keyed per chat, per method, per account) that the whole process respects — not a per-call `sleep`. And the delay that carries no `retry_after` (500, network) must be handled by a *different* mechanism than the one that does, or you get unit bugs like grammY's.

**Design implication.** The package must ship a keyed rate gate by default, classify `retry_after` into the typed error taxonomy, make the "sleep invisibly below the threshold" choice **explicit and logged** rather than a default, and **unit-test the backoff units** — a 1000× error in a retry path is a total availability outage that no functional test would catch.

---

## L10. Session persistence is where frameworks fail silently — and "persistent" means something different in each.

**Evidence.**
- Telethon's session file conflates **three** distinct things into one blob (`authsess/telethon-sessions.md`): the auth key (credential), the DC endpoint (`ip`, `port` — Telegram's own docs warn *"ip and port may change frequently, based on proxy server load and the user's current location"*, `core-datacenter.md`), and the `access_hash` entity cache (a performance cache that is *required* because Telegram won't resend access hashes).
- The cache causes **hangs, not crashes**: `LonamiWebs/Telethon#4577` — *"Telethon hangs when using a corrupt session file without errors or timeout"*.
- Bot API frameworks treat session state as a key/value blob the app mutates in place, and the results are inconsistent:
  - `aiogram#138` — *"JSONStorage and PickleStorage aren't persistent"* (closed).
  - `telegraf#1372` — *"`session` is prone to race conditions"*; `telegraf#1493` — *"Default scene session data is mutatable within library"*; `telegraf#2055` — *"Session is undefined if no defaultSession is used"* (open); `telegraf#2042` — *"Finishing solving problem with sessions"* (open). **A decade-old design still open in 2026.**
  - The app-visible symptom is identical everywhere: `telegraf#1496` — *"How to remove the need for the user to write `/start` after each code update and bot restart"*; `telegraf#45` — *"Persisting context"*; `python-telegram-bot#4452` — *"How to work with persistent conversation data across multiple processes"*; `python-telegram-bot#5123` — *"Is adding bot persistence enough to run on multiple instances?"*; `python-telegram-bot#5225` — *"Make `ConversationHandler` usable in multi-process deployments"*; `python-telegram-bot#5163` — *"button callback_data Persistence, configurable strings are not persisted"*; `python-telegram-bot#3835` — *"[BUG] Update persistence breaks"*.
  - grammY has been steadily *decomposing* it: `#712` *"plugins: extract sessions to standalone plugin"*, `#446` *"perf: session caching"*, `#707` *"perf: do not write back initial session data if unchanged"*, `#247` *"Add timeouts to sessions"*, `#188` *"feat: Session migrations"*, `#176` *"feat: Multiple sessions"*.
- **Ordering and persistence are the same bug.** `telegraf#1228` — *"async middleware function breaks the expected middleware execution order"*; `telegraf#1888` — *"Message ordering"*; `aiogram#208` — *"Document that registering order of handlers matters"*; `aiogram#1641` — *"Bug: Incorrect Ordering of Registered Handlers in `Scene` Object"*; `aiogram#1335` — *"Filters ignore state changes made within the middleware"*. Registering an `async` middleware is a silent reordering.

**The lesson.** Session persistence is not "save a blob." It is (a) a **credential**, (b) a **cursor**, (c) a **cache**, (d) **per-conversation mutable state** — each needing different durability, different invalidation, and different concurrency control. Frameworks that expose one `session` object get all four wrong in different ways, and the developer's only symptom is *"my bot forgets things"* or *"my bot double-replies"*.

**Design implication.** Separate them explicitly in the package's own vocabulary: **credential store** (secret, replaceable, never mutated), **cursor/state store** (per account, monotonic, transactional with effects), **cache** (disposable, must be safe to lose — and must **fail fast** on corruption, never hang), **app state** (the app's, via a store the package resolves from PSR-16 — this repo's existing choice). Never let one abstraction blur the four.

---

## L11. "Concurrency" is not a boolean. Ordering is per-partition, and a total order is a scalability decision.

**Evidence.**
- grammY's runner exports `sequentialize`, which takes a constraint function returning **a list of identifier strings**: `bot.use(sequentialize((ctx) => { const chat = ctx.chat?.id.toString(); const user = ctx.from?.id.toString(); return [chat, user].filter(...); }))` (`.firecrawl/gap/grammy-plugins-runner.md`). Their framing: *"In a sense, you can therefore specify a graph of dependencies between updates."* *"It needs constant memory (unless you specify infinite concurrency), and it needs (amortized) constant processing time per update."*
- The question it answers is the real requirement: *"Most likely, you want to be guaranteed that messages from the same chat are processed in order. This is useful when installing session middleware, but it also makes sure that your bot does not confuse the order of messages in the same chat."*
- grammY's list of the six problems concurrency creates: *"Are there race conditions? Can we still `await` the middleware stack? We must have this for error handling! What if middleware never resolves for some reason, does this block the bot? Can we process some selected updates in sequence? Can we constrain the server load? Can we process updates on multiple cores?"* — and the architectural admission: *"Consequently, it is not solved by the grammY core package."*
- The queue is a **`DecayingDeque`**: *"The queue also throws out updates that take too long processing, and you can specify a `timeoutHandler`."* Bounded, decaying, self-draining.
- The rest of the domain defaults to **unordered and unbounded**: aiogram `handle_as_tasks=True`; Telethon's `sequential_updates` off by default with an *"unbounded queue"*; aiogram needed a *feature request* for backpressure — `#1658` *"Support batched update processing in polling"*; PTB needed `#3984` — *"Add a way to introspect how many updates are currently being processed concurrently"* (i.e. backpressure is **not observable**), and `#3745` — *"create_task doesn't make concurrent code. Asyncio queues with sequential operations."*
- Real-world symptom: `telegraf#1758` — *"Trying to handle a webhook update on AWS Lambda while another update is running"*; `aiogram#1457` — *"Invalid webhook response given with `handle_in_background=False`"*; `grammY#849` — *"Event `message:successful_payment` works randomly"*.

**The lesson.** A single "process concurrently: yes/no" flag is the wrong abstraction. The real contract is: **total order within a partition key, arbitrary order across partitions, bounded queue, guaranteed drain on shutdown.** Global ordering is a throughput ceiling that frameworks leave implicit and developers discover in production.

**Design implication.** The package must expose an **ordering key** (a function from update → list of partition keys, grammY's `sequentialize` shape generalised), enforce per-key serialization internally, cap global in-flight work, make in-flight depth **observable**, and guarantee drain. Teleframe's Redis consumer group already gives the cross-process half; the missing half is the *intra-batch* ordering guarantee keyed on `(account_id, chat_id)`.

---

## L12. Deployment is the sharpest edge: webhook lifetime, the 24-hour clock, and the single-instance conflict.

**Evidence — what Telegram validates on your webhook endpoint** (`bot-webhooks.md`, https://core.telegram.org/bots/webhooks, verbatim "the short version"):
- **IPv4 only** — *"Supports IPv4, IPv6 is currently not supported for webhooks."*
- **Source allowlist** — *"Accepts incoming POSTs from subnets `149.154.160.0/20` and `91.108.4.0/22`"*.
- **Port allowlist** — **443, 80, 88, 8443 only.** *"Other ports are not supported and will not work."*
- **TLS 1.2+, always** — *"We support any SSL/TLS version TLS1.2 and up… SSLV2/3/TLS1.0/TSL1.1 are NOT supported."* Plain HTTP is impossible.
- **Certificate chain must be complete** — CN/SAN must match the domain; for self-signed you must **upload the public cert** as `certificate`; missing intermediates fail even though *"your browser might not complain"*.
- **Response semantics** — `setWebhook` retries on any non-2XY (`botapi.md`, verified verbatim: *"we will repeat the request and give up after a reasonable amount of attempts."*).
- **`secret_token`** — 1–256 chars, `A-Z a-z 0-9 _ -` only, delivered as `X-Telegram-Bot-Api-Secret-Token`.

**Evidence — what breaks on deploy.**
- **Graceful shutdown is the app's job and mostly isn't done.** `aiogram#591` — *"Polling doesn't stop on receiving SIGTERM in Docker"*; `aiogram#1258` — *"proper way to stop the bot (in webhooking)"*; `aiogram#1635` — *"`_polling` task is not cancelled if `start_polling` wrapped with `asyncio.wait_for`"*; `python-telegram-bot#4172` — *"Applicaiton hangs after AsyncCancelled"*; `telegraf#1989` — *"`await bot.launch()` hangs forever during long polling in latest version"*. grammY's docs prescribe `SIGINT`/`SIGTERM` → `bot.stop()` (`grammy-advanced-reliability.md`), and state the value: *"if you properly stop your bot with `bot.stop`, the update offset will be synced with the Telegram servers by calling `getUpdates` with the correct offset but without processing the update data."* — a clean shutdown **confirms without processing**.
- **A clean shutdown still replays.** `telegraf#851` — *"Processing an update twice when graceful shutdowned"* (closed). The duplicate is not a bug in the shutdown; it is the arithmetic of L2, surfacing in a framework's own tracker.
- **Startup ordering is a race.** `LonamiWebs/Telethon#4721` — *"Race condition: `_user_connected` set after send/recv loops start, causing immediate loop exit in Textual's event loop"* — a connect flag published *after* the loops that read it, so a fresh process can start, race, and die. Note this is Telethon, the most mature MTProto client.
- **The single-instance conflict is the deploy tax.** `telegraf#2084` (**open**): retry on 409 during single-instance restart. `python-telegram-bot#4499` / `#1879` / `#1821`: the 409 is silenced, not solved. `telegraf#779` / `#704`: *"Conflict: terminated by other getUpdates request"*.
- **Starting a poller silently destroys your webhook.** `telegraf#1329` — *"Invoking `bot.launch()` silently deletes webhook registration"*. `telegraf#1624` — *"Webhooks lose their endpoint / URL after running for some time."*
- **Scale-to-zero breaks the timeout budget.** `grammY#745` — *"Bot's first webhook response takes too long"*; `grammY#812` — *"Timeout on vercel Long-running operations"*; `grammY#826` — *"/webhook is not responding, something wrong with hono vercel grammy"*; `aiogram#766` — *"TimeoutWarning: Detected slow response into webhook. (Greater than 55 seconds)"*; `telegraf#807` — *"Deploy to Heroku goes Idle after 30min and doesn't start again with commands"*.
- **Webhook secret verification has been missing in real frameworks.** `aiogram#1024` — *"webhook secret_token is not verified"*; `telegraf#1658` — *"Pass through `secret_token` in webhook launch options"*; `grammY#811` — *"non-secure Telegram webhook's secret comparison"*; `aiogram#1711` — *"Use constant-time comparison in `check_webapp_signature`"*.

**The lesson.** A webhook endpoint is validated by Telegram *before your code runs*, on five axes you cannot negotiate at runtime (IP family, port, TLS version, chain, source subnet). Every framework that exposes webhook registration as `bot.launch()` hides all five. And on restart, three hard rules bite at once: **you must stop polling to free the token**, **a long-polling restart races the old process** (the 409), and **a clean stop still replays** because confirmation is bound to the next fetch.

**Design implication.** The package must (a) ship a preflight validator that checks all five conditions and fails loudly with the specific fix, (b) verify `X-Telegram-Bot-Api-Secret-Token` with a **constant-time** comparison and reject on absence when configured, (c) answer `2xx` **before** doing work — never after — because a slow handler is a redelivery, (d) make polling↔webhook handover explicit and **refuse to silently delete a webhook registration**, (e) implement the single-writer lease from L6 so a redeploy has exactly one dialer, and (f) make the *initialization order* of every internal state publication explicit, because L12's `#4721` is a bug class, not an incident.

---

## L13. MTProto DC migration is a *first-class, permanent* concern, not an error to catch.

**Evidence.**
- Four distinct migration errors exist, all naming a target DC: `FILE_MIGRATE_X`, `PHONE_MIGRATE_X`, `NETWORK_MIGRATE_X`, `USER_MIGRATE_X` (`official-errors.md`), with the rule: *"the error description's string literal contains the number of the data center (instead of the X) to which the repeated query must be sent."*
- `USER_MIGRATE_X` is *involuntary*: *"in the future, during prolonged communication from an unusual location, we may decide that the user's data must be moved to a different DC… the client will then have to establish a connection with the new DC and repeat the query"* (`core-datacenter.md`). **A user on a VPN, or a server whose egress IP moves, will trigger this with no action taken.**
- Crossing a DC requires a **full handshake plus an authorization transfer** — *"encryption keys are not copied between DCs; therefore, the process of establishing an encrypted connection is started from the very beginning for each new DC"*, then `auth.exportAuthorization(dc_id)` in the old DC and import in the new.
- Field evidence that libraries handle this badly: `LonamiWebs/Telethon#3075` — *"SendCodeRequest → PhoneMigrateError → `self._get_dc(new_dc)` → **StopIteration**"* (an exhausted iterator — the migrate path itself crashed); `#3089` — *"File lives in another DC error"*; `#3673` / `#3777` — *"PhoneMigrateError: The phone number… is associated with DC 5"*; `#2719` / `#1661` — *"Ipv6 proxy brokes authorization key for existing session"* (a **network-path change invalidating an auth key**); `#2841` / `#1539` — *"Automatic switching DC for GetBroadcastStatsRequest"*.
- Migration on the auth-key handshake itself: `mtproto/auth_key` — *"If the query is incorrect, the server returns a `-404` error and **the handshake must be restarted** (any subsequent request also returns `-404`, even if it is correct)"*, and the `dh_gen_retry` path requires resending with `retry_id = auth_key_aux_hash` from the previous failed attempt. Telethon: `#3187` — *"-404 errors should be retried during auth key generation"* — and its connect loop does `continue  # keep retrying until we have the auth key` (`src/telethon-mtprotosender.py`).

**The lesson.** A multi-account MTProto product must treat DC migration as **normal operation**, not an exception: the target DC is *data in the error string*, the retry is implicit and must be transparent, and the credential must be re-transferred. A redeploy that changes the egress IP is a **credential event**, not a network detail.

**Design implication.** DC migration must be handled at the connection/scope layer, below the caller's line of sight (this repo's `RelayFrameDialBridge` + `RelaySessionResolver`, with `swapScopeResolver()` for account switching, is the right seam). The error taxonomy must carry the target DC as a typed field. The `-404` rule generalizes: **a handshake error poisons the whole handshake, so the retry must restart the *handshake*, not the request.**

---

## L14. Testing without a real account is the industry norm — and the maintainers' own reflexes show what that hides.

**Evidence — the surfaces that exist.**
- Telegram publishes **canned example updates**: *"We took the liberty to adding a set of example updates. They come in handy when testing your bot, no matter which method of getting updates you might be using"* (`bot-webhooks.md`, https://core.telegram.org/bots/webhooks#testing-your-bot-with-updates).
- MTProto has dedicated **test DCs**: *"10000 has to be added to the DC ID when connecting to the test servers"* (`mtproto/auth_key`); Telethon ships a "Test Servers" doc page (`authsess/telethon-network.md`).
- A **local Bot API server** exists (`botapi.md`, https://core.telegram.org/bots/api#using-a-local-bot-api-server) — `tdlib/telegram-bot-api` — and it changes the contract: *"Use an HTTP URL for the webhook. Use any local IP address for the webhook. Use any port for the webhook. Set `max_webhook_connections` up to 100000."* **Every port/firewall/TLS/source-subnet assumption in L12 disappears under test.**
- **But there is no first-party emulator, and everyone is asking for one.** `grammY#901` (open) — *"End-to-end testing for grammY bots via a Bot API emulator"*; `grammY#903` (open) — *"Proposal: `@grammyjs/testing` — production-grade testing library for grammY bots"*. Two open feature requests, in 2026, from the framework with the best documentation in the domain.
- The local-server path has its own fidelity traps: `aiogram#1708` — *"Support for Webhook on Custom Ports and HTTP with Local API Server"*; `telegraf#1299` — *"tg-bot-api local server webhook domain start with https (**http required**)"*; `telegraf#1183` — *"Protocol 'http:' not supported. Expected 'https:'"*.

**Evidence — two maintainers' reflexes, both captured verbatim.**
- **A maintainer refuses to debug without an offline-reproducible fixture.** `LonamiWebs/Telethon#4625` (`Lonami`, May 2025, full body read): *"I'm surprised that this wasn't reported before. **It would be helpful to include the UTF-8 encoded message and message entities in the issue, so it can be reproduced offline.**"* A second reporter in the same thread added: *"I tried to look for some examples but this is a bit hard to find or replicate. Sadly, the one example I saved is in a laptop in a different city at the moment."* — and, decisively, the scale threshold: *"**you need to extract a massive amount of entities to notice these irregularities.**"*
- **A maintainer refuses a bug report derived from a synthetic test rather than observed behaviour.** `python-telegram-bot#5341` (Aug–Sep 2026, **full body read**, `.firecrawl/github.com-python-telegram-bot-python-telegram-bot-issues-5341.md`). The report was explicitly *"Static-analysis finding based on reading `master`; **not executed here**."* The maintainer asked *"Can you confirm API may return such entities?"*; the reporter asserted yes without checking; the maintainer replied *"It is not. Did you try to perform any kind of a test/check? If so I'd love to see outputs :)"*; the reporter then checked the Bot API spec, found the input was invalid (*"it explicitly forbids overlapping entities — 'Entities can be nested, but must not overlap'"*), and closed the issue. The closing remark is the lesson: `Poolitzer` — *"If someone asks you to check smth, **please don't write a test case. Check if the actual thing does it.**"*

**What a fixture-based suite hides — and it is not a small list.** A canned update has no `update_id` *history*, so it never exercises: the 24-hour retention wall; the *"chosen randomly"* reset after an idle week; a `retry_after`; a non-2XY causing redelivery; a `-404` handshake poison; `AUTH_KEY_DUPLICATED`; `FILE_MIGRATE_X`/`USER_MIGRATE_X`; `updatesTooLong`/`updateChannelTooLong`; `differenceSlice` pagination; `bad_msg_notification` 16/17/32/33; a **second** `getUpdates` caller producing the 409; `message_reaction_count` which is *"grouped and can be sent with delay up to a few minutes"*; `allowed_updates` changes that *"don't affect updates created before the call"*.

**The lesson.** Two independent signals point the same way. (a) Frameworks' test surfaces test **the shape of a message**, not **the behaviour of a protocol over time** — and every lesson in this document is a time-dependent behaviour. (b) When a real report does arrive, the maintainers' first question is *"can you reproduce it offline?"* and the reporter's answer is *"I need a massive amount of data to see it"* — meaning **the class of defect that reaches production is the one a small fixture cannot reproduce**, and the one that gets *filed* may not even exist. A suite built only from synthetic cases therefore tests the space where the bugs are *not*.

**Design implication.** The package's test story must be two-layered and the distinction explicit: (1) **deterministic fixtures** for handler/pipeline logic, including the UTF-16 entity cases from L4 as golden tests; (2) **protocol-behaviour tests** against a fake *transport* (not a fake API) that can be told to redeliver, to stall, to return `retry_after`, to emit a `bad_msg_notification`, to migrate a DC, to present a duplicate auth key, and to run a **scheduled corpus** so that rare geometries are actually hit. Layer 2 is the only one that would have caught L1–L3, L6, L9, L12 and L13 — and no framework in this domain has it. **The package must also ship a fixture *recorder***: a documented way to capture a real update into a committed fixture, which is what Telethon's maintainer asked for and what no framework provides.

---

## L15. A parser that trusts an invariant degrades **silently**, not loudly — and a slice with `start > stop` does not raise.

**Evidence.** `python-telegram-bot#5341` (**full body read**). The reported defect was in `Message._parse_html` (and identically in `_parse_markdown`), which handles *nested* entities specially:

```python
nested_entities = {e: t for (e, t) in sorted_entities
                   if e.offset >= entity.offset
                   and e.offset + e.length <= entity.offset + entity.length
                   and e != entity}
html_text += escape(utf_16_text[last_offset * 2 : (entity.offset - offset) * 2].decode(...)) + insert
last_offset = entity.offset - offset + entity.length
```

The gap slice uses raw UTF-16 offsets. When the next entity starts **before** `last_offset`, the slice becomes `utf_16_text[10:6]`, and the report's key evidence is the language behaviour, not the Telegram behaviour:

> *"**Python slicing with start > stop yields `b""` silently instead of raising**, so no gap text is emitted."*

The reporter's own diagnosis: *"each gets emitted in full, and the inter-entity gap slice degenerates to an empty byte range with `start > stop`. The reconstructed HTML then renders duplicated text… Downstream consumers that re-parse or re-send the produced markup **propagate wrong message content without any error**."*

The overlapping input was **invalid per the Bot API spec** (*"Entities can be nested, but must not overlap"*), so the issue was closed — **but the parser defect is real and reachable by any other geometry that violates the assumed ordering.** The same `start > stop` collapse also produces *skipped* rather than duplicated text *"when `last_offset` overshoots"* (the report's own wording), so the failure is not even a fixed kind of corruption.

**The lesson.** Two separable facts, both architectural:
1. **`start > stop` slices do not raise in most languages.** Any code that computes a span by subtracting two independently-tracked cursors can silently produce an empty or wrong range instead of an error. Every framework here computes spans this way — UTF-16 byte offsets in PTB, surrogate-pair arithmetic in Telethon, partition offsets in grammY's `DecayingDeque`.
2. **The report that found it was not real, and the maintainers' response was the correct one.** The lesson is not "add overlap support"; it is **"do not file, and do not fix, on the strength of a synthetic input that the protocol says cannot occur"** — and, symmetrically, **a fix for an impossible input would have hardened an unreachable branch at the cost of the reachable one.**

**Design implication.** Any offset/cursor arithmetic must **assert its own precondition** (`start <= stop`) and fail loudly with the offending pair, because the host language will not. And where a protocol invariant is documented, the package should **validate at the boundary** (rejecting a malformed entity list with a typed error) rather than in the parser, so an impossible input is caught once, at the door, instead of producing corrupt output downstream. This is also the discipline behind `teleframe:ingest:gate`.

---

## L16. A timeout is **not** a failure: the send result is genuinely ambiguous, so retries cannot be built on the return value.

**Evidence.**
- `python-telegram-bot#1045` (title, closed): *"`bot.send_message()` raises `TimedOut` exception for some messages over quota, but **still delivers them**"*. *(Title-only evidence — I did not read the body, and I could not confirm whether this was a bug report or a documentation request. The title asserts the behaviour plainly and is sufficient to establish that the behaviour was observed and reported.)*
- The mechanism it implies is documented by Telegram: `setWebhook` retries *"after a reasonable amount of attempts"* (L1), so an update may be delivered, the handler may complete, and the response may still fail to arrive.
- The same ambiguity is what makes L1's `levlam` answer *"If the bot **doesn't crash while waiting** response for a request to the Bot API, it can store state of the update handling to avoid both issues"* — the crash-window is precisely the region where the outcome is unknowable.

**The lesson.** This is the sharpest consequence of L1 and it is the one most frameworks hide: **a send call cannot tell you whether the message was delivered.** The client has three states — delivered-and-acknowledged, delivered-and-unacknowledged, not-delivered — and the API exposes only one bit plus a timeout. Therefore **any framework that presents a send as a boolean success is lying about one of the three cases**, and any retry policy keyed on "did it throw?" will double-send in the unacknowledged case.

**Design implication.** The package must treat **every outbound send as at-least-once and expose that in the type or the return value** — e.g. a result that distinguishes *acknowledged* from *unacknowledged* from *rejected*, never a bare `bool`. Where a side effect must not be duplicated, the package must supply the app-side idempotency mechanism (a stable operation key persisted before the call), because the wire will not supply one — Telegram's own maintainer says method-call dedup is impossible (`levlam`, L1).

---

## L17. Polling and webhook are **different transports with different failure modes**. "Works on polling" is not "works on webhook".

**Evidence.**
- `aiogram#1855` (closed): *"Filters/handlers requiring `dispatcher` argument **crash on webhook path (work fine with polling)**"*. One line of code, two transports, two outcomes.
- `aiogram#1028` — *"`feed_webhook_update()` in `dispatcher.py` raises a `CancelledError` causing unhandled updates"* — the webhook entry point has its own error path.
- `aiogram#1664` — *"Webhook empty formdata response has unexpected format for TG"*; `aiogram#1457` — *"Invalid webhook response given with `handle_in_background=False`"*.
- `telegraf#1329` — *"Invoking `bot.launch()` **silently deletes webhook registration**"* — the two modes are mutually exclusive server-side state, not a runtime switch.
- The two also differ on *timing*: a webhook gives you a socket to answer and a deadline to answer it (L12: 55s warning, cold starts, scale-to-zero); a long poll gives you no deadline but hands you the confirmation-vs-processing coupling of L2 instead. **There is no configuration in which one transport's behaviour implies the other's.**

**The lesson.** The webhook and long-poll paths are two implementations of the same contract, and every framework has bugs in one that do not reproduce in the other — because the developer's default is polling, and the deploy target is usually a webhook. The failure appears *after* the code is finished, at deploy time, under a timeout.

**Design implication.** The package must have **one intake contract with two adapters**, tested as such: every intake behaviour (dedup, ordering, error isolation, poison-skip, cursor durability) must have a test on **both** the webhook adapter and the polling adapter. And the *handover* must be explicit — `setWebhook` and `deleteWebhook` must be named operations the app invokes deliberately, never a side effect of starting a poller.

---

## Comparison table

Every cell is either sourced to a capture, or marked **UNKNOWN** (no capture; behaviour not verified), or **OPT-IN** (exists but not default). "Issue-title evidence" means the claim rests on the title of a captured issue in `iss-*.txt`, not on its body.

| Library | dedup | ordering | retry / FloodWait | session persistence | error isolation | deploy-safe |
|---|---|---|---|---|---|---|
| **Telegram Bot API** (the wire itself) | **NONE.** `update_id` is a stable per-event identity held until confirmed, and `levlam` states *"most developers ignore even `update_id`, which allows to deduplicate updates"*. Telegram redelivers webhooks on non-2XY. Official advice: dedup yourself. | **NONE.** `max_connections` 1–100, default 40 → concurrent HTTPS delivery, out of order. | 429 + `ResponseParameters.retry_after` **in the payload**. 409 on concurrent `getUpdates`. | Server-side queue, **24h retention only**. | N/A — Telegram gives up *"after a reasonable amount of attempts"*. | **NO.** Single `getUpdates` caller; 409 on redeploy race; ports/TLS/IP-family hard-gated. |
| **python-telegram-bot** | **NONE.** No dedup layer in core. (Issue-title evidence.) | `#3984` *closed* — asked for concurrency introspection. `#3887` *"Hangs unexpectedly when handling large volume of updates"*. Default parallel ⇒ **unordered** (body: `UNKNOWN`, not read). | **HAS** `AIORateLimiter`; shipped a concurrency bug — `#5338` *"a RetryAfter halt is released early by any concurrent request finishing"*. `#4871` *"Incorrect behaviour of `retries` in `network_retry_loop`"*. | **PARTIAL, async.** `#3835`, `#3877`, `#5163`, `#5102`, `#3971`. Multi-instance is a **question**: `#5123`, `#4452`, `#5225`. | **WEAK, and it leaks scope.** `#4405` *"[BUG] Application stops polling after an error"*. | **NO.** `#4499`/`#1879`/`#1821` 409 silenced. `#3455` *"Unable to gracefully shutdown application when running on webhook"*. `#1045` a `TimedOut` that still delivered (see **L16**). |
| **aiogram** | **NONE.** (Issue-title evidence.) | **UNORDERED BY DEFAULT.** Source-verified: `handle_as_tasks: bool = True`, one `asyncio.create_task` per update; `tasks_concurrency_limit` semaphore. `#1658` batched polling (feature request). | **NONE in core.** `#1875` *"optional built-in Bot API rate-limit handling / retry middleware"* — **still open**. Poller retries only the *fetch*: `BackoffConfig(1.0, 5.0, factor=1.3, jitter=0.1)`. | **OPT-IN + WAS BROKEN.** `#138` *"JSONStorage and PickleStorage aren't persistent"*. Scenes: `#1641` ordering, `#1335` filters ignore middleware state. | **PARTIAL + SCOPE LEAK.** Source-verified `except Exception` (not `BaseException`). `#1717` `BaseException` request. `#1028` `CancelledError`. `#228` error handler itself leaks. **`#1149` an error handler on one router catches errors from another.** | **PARTIAL — and transports diverge.** `#591` SIGTERM. `#1635` polling task not cancelled under `wait_for`; `#1457`, `#1664` webhook-path defects. **`#1855` "crash on webhook path (work fine with polling)" — see L17.** `#1840`/`#1890` a decode error blocks polling **permanently**. |
| **telegraf** | **NONE.** | **OPT-IN / unreliable.** `#1228` *"async middleware function breaks the expected middleware execution order"*; `#1888` *"Message ordering"*. | **OPT-IN / partial.** `#1563` *"Should handle 429 flood wait errors during polling"*; `#1390` *"retry after 73414"*; `#1921` multiple-429 catching. | **BROKEN, decade-long.** `#1372` *"`session` is prone to race conditions"*; `#1493` mutable-by-library; `#2042` *"Finishing solving problem with sessions"* — **open in 2026**. Symptom: `#1496` must `/start` again after every restart. | **WEAK, and the context can be a different object.** `#1572`, `#1709`, `#1757`, `#528`, `#536`, `#1270`. **`#2096` (open) `ctx.telegram` is a different instance than `bot.telegram`, so startup instrumentation silently never runs.** | **NO — and it destroys your webhook.** **`#851` "Processing an update twice when graceful shutdowned".** `#2084` retry-on-409 *"single-instance restart scenario"* — **open**. `#1329` `bot.launch()` *"silently deletes webhook registration"*. `#807` Heroku idle. `#1989` `launch()` hangs forever. |
| **grammY** | **NONE — and explicitly documented as the user's job.** *"grammY does not do this for you, but feel free to PR"* (docs, verbatim). | **BEST-EXPLICIT, concurrent by default in `runner`.** `sequentialize(fn)` → list of partition keys = dependency graph, constant memory. Docs state the trade-off: concurrent ⇒ offset confirmed prematurely ⇒ *"up to 100 updates cannot be fetched again… This leads to data loss"*, and *"neither at least once nor at most once processing can be guaranteed."* Sink is a `DecayingDeque` that discards slow updates. | **BEST-OF, but OPT-IN.** `auto-retry`: 429 via `retry_after`, 500+ and network errors with *"exponential backoff starting at 3 seconds and capped at one hour"*; `maxRetryAttempts` / `maxDelaySeconds` / rethrow flags. **Not installed by default.** Unit bug on record: `#961` *"millisecond backoff to sleep(), which expects seconds (1000x too long)"*. | **EVOLVING, decomposed.** `#712` extract-sessions, `#446` caching, `#707` skip unchanged writeback, `#247` session timeouts, `#188` migrations, `#176` multiple sessions. | **DOCUMENTED, with holes.** *"All errors that should be expected to happen… are all caught"* + *"always `await` all promises"*. But `#67` / `#269` `bot.catch()` not called; `#171` crash on blocked user; `#871` / `#613` uncaught on empty webhook body; `#282` error does not exit a conversation. | **BEST-DOCUMENTED, NOT BEST-IMPLEMENTED.** Docs prescribe SIGINT/SIGTERM → `bot.stop()`, and a clean stop *confirms the offset without processing*. `#745` first webhook response too slow; `#812` Vercel timeout; `#826` webhook not responding on Vercel; `#671` socket hang up on Heroku. |
| **Telethon** | **PROTOCOL-LEVEL, the reference implementation.** `local_pts + pts_count === / > / < pts` → apply / ignore / fill gap. Per-box `pts`, per-channel, plus `seq` and `qts`. Failures are real: `#4602` *"isn't saving latest seq if at least one pts update wasn't found"*; `#4703` *"Fatal error handling updates"*; `#4657` *"Persistent timestamp invalid"*. | **OPT-IN.** Source: `sequential_updates` off by default; docstring: *"every incoming update will create a new task"*. On: *"**unbounded queue**"*, and *"your event handlers should not perform long-running operations"*. | **BEST-OF.** Source: `flood_sleep_threshold: int = 60` (silent below, raise above); `request_retries` covers `ServerError` / `RpcCallFailError` / `FloodWaitError` < threshold / migrate; `auto_reconnect` + `connection_retries`. `429` on the control plane: `#3875`. | **BEST-OF, and honest about it.** `MemorySession` / `SQLiteSession` (default) / `StringSession`, pluggable; holds auth key + DC endpoint + `access_hash` cache. *"Keep this string safe!"* Failure modes: `#4577` *"hangs when using a corrupt session file without errors or timeout"*; `#4319` sqlite breaks Vercel. | **BEST-OF — isolate at the transport.** Source-verified per-frame try/except: `TypeNotFoundError` → skip, `SecurityError` → log + skip, second try around `_process_message` → log. A bad frame cannot kill the socket. `#4228` *"Unhandled exception on `normal_handler`"*; `#4031` user error handling outranks library handling. | **WORST — structurally, and partly Telegram's fault.** `#4321`/`#4028` all sessions terminated; `#4194` `AuthKeyDuplicatedError`; `#3694`/`#1317` parallel sessions; **`#4721` startup race: `_user_connected` published after the send/recv loops start → immediate loop exit**; `#3135` endless reconnection. Cause is protocol (L6). **Archived 2026-02-21.** |
| **Pyrogram** | **UNKNOWN** — `iss-pyrogram.txt` is **0 bytes**; no primary capture. FAQ index (`lib-pyrogram-faq.md`) lists *"Client started, but nothing happens"* and *"Why is the client reacting slowly in supergroups/channels?"*; bodies not captured. | **UNKNOWN** | **UNKNOWN** — FAQ index lists *"How to avoid Flood Waits?"*; body not captured. | **UNKNOWN** — `authsess/pyrogram-sessions.md` is a **404**; only the FAQ index exists. | **UNKNOWN** — FAQ index lists *"Code hangs when calling stop, restart, add/remove handler"*, *"sqlite3.OperationalError: database is locked"*, *"socket.send(), OSError(), TimeoutError(), Connection lost/reset"* — highly suggestive, bodies not captured. | **UNKNOWN** |
| **MadelineProto** | **UNKNOWN** — no capture of any kind. | UNKNOWN | UNKNOWN | UNKNOWN | UNKNOWN | UNKNOWN |
| **GramJS** | **UNKNOWN** — no capture. | UNKNOWN | UNKNOWN | UNKNOWN | UNKNOWN | UNKNOWN |
| **mt-cute** | **UNKNOWN** — no capture. | UNKNOWN | UNKNOWN | UNKNOWN | UNKNOWN | UNKNOWN |

**Honesty notes on this table.**
- MadelineProto, GramJS and mtcute have **zero** captures on disk. `repo-4.md`, `repo-5.md`, `repo-8.md` are all GitHub API `404 Not Found` responses, and no issue/README capture exists for any of the three. Their rows are empty because the evidence is absent, not because the libraries are absent. **I did not guess, and no row should be read as a judgement.**
- Pyrogram has a FAQ *index* only; `iss-pyrogram.txt` is 0 bytes and `authsess/pyrogram-sessions.md` is a 404. Every Pyrogram cell is genuinely unverified.
- **Telethon's row is dated.** The repository was archived by its owner on **2026-02-21** (`github.com-LonamiWebs-Telethon-issues-4557.md` banner, verbatim: *"This repository was archived by the owner on Feb 21, 2026. It is now read-only."*). Its architectural patterns remain the best available reference for MTProto — and that is itself a finding about the cost of that layer — but it no longer receives fixes.
- The single most-cited framework in this document, **grammY**, has **no primary issue captures at all**: `iss-grammy.txt` is a title index only. Its evidence is the framework's own design docs, which are the most authoritative available statement of *intent* but not independent evidence. GrammY *issue* claims above are titles only.
- **telegraf and aiogram cells rest substantially on issue titles.** Titles prove a report exists and names a failure mode; they do not prove root cause. Where a cause is asserted above, it is either quoted from an official Telegram document or source-verified.

---

## Conventions a package should copy so developers do not reinvent them

Named, adoptable, each with the evidence that justifies it. The criterion is exactly: *a framework got it wrong, made it opt-in, or shipped a bug* — which is the definition of "the package must own it."

**Durability and identity**

1. **Durable seen-set on `update_id`, in the same transaction as the effect** — not a high-water mark, not an in-memory LRU, not optional. *(L1 — Telegram's own `"identifier… chosen randomly"` clause kills the high-water mark, and `levlam` says most developers ignore `update_id` entirely.)*
2. **A cursor that is durable state, never process memory.** Cursor and effect commit together. *(L1, L2, L7, L12 — `telegraf#1496` "must `/start` again after every restart" is the cost.)*
3. **Per-account, per-box update state** (`pts`/`seq`, one per channel), written transactionally with the effect. *(L7.)*
4. **Treat the session string as a bearer credential** — secret-handling identical to a password: no file in the working tree, no log, no deploy artifact. String-first with a pluggable store. *(L5 — Telethon's own warning; `Telethon#4319`'s Vercel failure.)*

**Liveness and safety**

5. **A single-writer lease per account, in shared storage, with a fencing token.** On lease loss, stand down — do not dial. *(L6 — Kafka's static membership is the software analogue; `AUTH_KEY_DUPLICATED` is the hard one.)*
6. **`AUTH_KEY_DUPLICATED` and `409` are terminal-and-named, not retryable.** A distinct typed state; halt the account loudly; require human re-auth. *(L6, L12.)*
7. **Cursor-advance-on-failure, not retry-in-place.** A poison unit is skipped and *counted*, never retried forever. *(L3 — `aiogram#1840`/`#1890` "permanently blocks long polling"; Telethon's per-frame skip is the counter-example done right.)*
8. **Bounded-cost decoding, with a validated depth and size budget.** One incoming update must not be able to stop the event loop. *(L3 — `aiogram#1842` "exponential CPU blowup… (DoS via a single incoming update)".)*

**Ordering and concurrency**

9. **An explicit, named delivery-semantics enum** — `AT_LEAST_ONCE` / `AT_MOST_ONCE` — guarantee written into the name, default set to the safe end. *(L2 — grammY's docs state the loss/duplicate trade-off precisely; no framework makes you choose it explicitly.)*
10. **Ordering by partition key, not globally.** An update→list-of-keys function, per-key serialization, bounded global in-flight, guaranteed drain. *(L11 — grammY's `sequentialize`.)*
11. **A bounded, decaying queue with an explicit `timeoutHandler` for work that overruns.** *(L11 — grammY's `DecayingDeque` is the right primitive.)*
12. **Observable in-flight depth**, as a first-class metric, not an incident. *(L11 — PTB needed `#3984`, a feature request, to be able to see it.)*
13. **Initialization order is explicit**: every internal state publication happens before the loop that reads it. *(L12 — `Telethon#4721`'s `_user_connected` race, in the most mature MTProto client.)*

**Errors**

14. **Error isolation at the transport boundary, with a `BaseException`-safe app boundary above it.** One handler's throw must not reach the wire; one bad frame must not reach the app. *(L8.)*
15. **Error handlers are scoped to their own registration**, never global — and a mis-bound collaborator **fails at construction**, never silently at first use. *(L8 — `aiogram#1149`'s cross-router catch; `telegraf#2096`'s `ctx.telegram` being a different object from `bot.telegram`.)*
16. **A typed error taxonomy where the wire's structured fields are the type's fields** — `retry_after`, target DC, `migrate_to_chat_id` — plus a resolver mapping unknown codes to a typed catalog rather than a string. *(L9, L13.)*
17. **Retry that respects `retry_after` verbatim, via a keyed rate gate, never sleeping silently; exponential backoff only for what carries no `retry_after`. Unit-test the backoff units.** *(L9 — grammY#961, a literal 1000× error in a shipped retry path.)*
18. **A keyed rate gate in shared storage, not per-process** — per-process limits are per-process lies when you run two. *(L9 — PTB#5338's `AIORateLimiter` concurrency bug is the tell.)*
19. **Every outbound send reports *acknowledged / unacknowledged / rejected*, never a bare boolean.** *(L16 — `python-telegram-bot#1045`: a `TimedOut` that still delivered.)*

**Correctness invariants**

20. **UTF-16 offsets intrinsic to their text** — an offset type that carries its string, so it cannot be applied to the wrong one. No public `(offset, length, text)` triple. Never two encodings in one object. *(L4 — the same bug burned PTB in 2016, 2020 *and* 2024; three "fixes", each of which added a helper function and left the unsound field in place.)*
21. **Assert the span precondition in cursor arithmetic** (`start <= stop`) and fail loudly with the offending pair. The host language will not: `start > stop` slices return empty, silently. *(L15 — PTB#5341's `utf_16_text[10:6]`.)*
22. **Validate protocol invariants at the boundary, once, with a typed rejection** — rather than in the parser, where an impossible input becomes corrupt output instead of an error. *(L15.)*

**Storage**

23. **Separated stores: credential · cursor/state · cache · app state.** Different durability, different invalidation, different concurrency. Never one `session` object. *(L10 — telegraf's `session` is still an open problem in 2026.)*
24. **A cache that fails fast on corruption and is safe to lose.** A corrupt cache must raise, never hang. *(L10 — `Telethon#4577` "hangs when using a corrupt session file without errors or timeout".)*

**Deployment**

25. **A preflight webhook validator** for all five hard conditions: IPv4, source subnet, port ∈ {443, 80, 88, 8443}, TLS ≥ 1.2, complete chain + uploaded cert for self-signed. Fails with the specific fix. *(L12.)*
26. **Constant-time `X-Telegram-Bot-Api-Secret-Token` comparison; reject on absence when configured.** *(L12 — `aiogram#1024`, `telegraf#1658`, `grammY#811`, `aiogram#1711`.)*
27. **Respond `2xx` to the webhook before doing any work.** Handler time is redelivery pressure. *(L12.)*
28. **SIGTERM/SIGINT → drain, then confirm the cursor without processing** — and accept that the drain replays; dedup from convention 1 is what makes that safe. *(L12 — `telegraf#851` "Processing an update twice when graceful shutdowned".)*
29. **`setWebhook`/`deleteWebhook` are named operations the app invokes deliberately.** Never a side effect of starting a poller. *(L12, L17 — `telegraf#1329` "silently deletes webhook registration".)*
30. **Two adapters, one intake contract, both tested.** Every intake behaviour has a webhook test *and* a polling test. *(L17 — `aiogram#1855` "crash on webhook path (work fine with polling)".)*
31. **DC migration below the caller's line of sight**, as normal operation, target DC carried as a typed field; `-404` restarts the *handshake*, not the request. *(L13 — `Telethon#3075`'s `StopIteration` is the migrate path itself crashing.)*
32. **Derive `allowed_updates` from what is actually registered, and warn loudly on the mismatch.** *(aiogram source `resolve_used_update_types()` — the good implementation; `grammY#107` requested the same.)*

**Testing**

33. **A protocol-behaviour test layer against a fake *transport*, not a fake API** — one that can redeliver, stall, return `retry_after`, emit `bad_msg_notification`, migrate a DC, present a duplicate auth key, and run a **scheduled corpus** so rare geometries are actually hit. Fixtures alone cannot regress-guard any lesson in this document. *(L14 — `grammY#901`/`#903`, both still open in 2026.)*
34. **Ship a fixture recorder, and require provenance on every fixture** — captured-from-production vs. hand-authored, with a rule that a bug report must demonstrate the *actual* behaviour, not a synthetic case. *(L14 — `Lonami`: "include the UTF-8 encoded message … so it can be reproduced offline"; `Poolitzer`: "please don't write a test case. Check if the actual thing does it.")*

---

## What I could not verify

Stated plainly, because a write-up that hides its gaps is worse than useless.

- **MadelineProto, GramJS, mtcute: zero evidence.** No capture of any kind; the three GitHub repo lookups returned 404. Nothing in this document says anything about them, and the table rows are empty on purpose.
- **Pyrogram: index only.** The FAQ *table of contents* was captured; no FAQ body, no issue list (`iss-pyrogram.txt` is 0 bytes), and the sessions doc is a 404 (`authsess/pyrogram-sessions.md`). Every Pyrogram cell is `UNKNOWN`.
- **A named capture that does not exist.** `gh-telethon-utf16.json` is **not a result** — it is a GitHub `422 Unprocessable Entity` (*"The listed users and repositories cannot be searched…"*) because the query used the wrong repo slug, `tdlib/telethon` instead of `LonamiWebs/Telethon`. Nothing in this document rests on it. The Telethon UTF-16 findings come from the two full issue bodies (`#4557`, `#4625`).
- **Captures that are 404s** and were treated as absent, not as evidence: `telegraf-1.md` … `telegraf-4.md`, `telegraf-pkg.md` (all 14 bytes), `gap/grammy-sequentialize.md` (grammY 404 page), `gap-broadcasts.md`, `iss-pyrogram.txt` (0 bytes), `authsess/pyrogram-sessions.md`.
- **No primary grammY *issue* captures exist.** `iss-grammy.txt` is a 334-line title index; the only grammY *bodies* I read are the framework's own design docs (`advanced/reliability`, `plugins/runner`, `plugins/auto-retry`). Those are the most authoritative available statement of *intent*, but they are not independent evidence. GrammY issue claims above are cited as **titles only**.
- **PTB and telegraf rows rest largely on issue titles**, because no primary bodies were captured for those two repos (the four PTB bodies I did read are `#400`, `#1732`, `#4319`, `#5341` — all entity-related). Titles prove a report exists and names a failure mode; they are **not** proof of root cause. Where a cause is asserted above it is either quoted from an official Telegram document or source-verified.
- **L16 rests on one title.** `python-telegram-bot#1045` (*"`bot.send_message()` raises `TimedOut` exception for some messages over quota, but still delivers them"*) — I did not read the body and cannot tell whether it was a bug report or a documentation request. The title asserts the behaviour plainly, which is enough to establish it was observed and reported, and **the lesson (L16) is corroborated independently** by L1's mechanism: Telegram retries on non-2XY, so a delivered-but-unacknowledged send is reachable by construction. But the specific PTB citation is title-only.
- **L15's *generalisation* is mine, not PTB's.** PTB#5341's `start > stop` slice collapse is read directly from the report body (verbatim). The claim that **every framework computes spans by subtracting two independently-tracked cursors** is an architectural inference from code shapes I read in Telethon and grammY, not a cited per-library defect. Treat it as a design rule, not as five bugs.
- **`grammY#961`** (the 1000× backoff bug) is a title only. The claim is that a unit mismatch existed in a shipped retry path; the title states it explicitly and it is **closed**, so the fix shipped. I did not verify current code.
- **I did not verify the `update_id` "random after a week" clause empirically.** It is quoted verbatim from the official `Update` documentation in `botapi.md` (and I re-grepped it to confirm the exact wording). It is among the most consequential lines in this document and it rests on documentation alone.
- **Telethon is archived** (read-only since 2026-02-21). Its "best-of" cells describe a codebase that no longer receives fixes. Its *patterns* are portable; its *behaviour* claims are historical.
